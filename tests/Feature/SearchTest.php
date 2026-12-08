<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Availability;
use App\Enums\Market;
use App\Enums\ProductStatus;
use App\Enums\Source;
use App\Jobs\GroupProducts;
use App\Jobs\IngestFeed;
use App\Models\Feed;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\SearchLog;
use App\Services\Search\SearchQuery;
use App\Services\Search\SearchService;
use App\Services\Seo\StructuredData;
use App\Support\SearchUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Search operates on physical products, not offers. A shopper must see one card
 * per product with every shop's price beneath it — not eleven near-identical
 * cards, which is what a search engine pointed at a feed produces.
 */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $feed = Feed::firstOrCreate(
            ['source' => Source::Awin, 'external_feed_id' => '18755', 'market' => Market::BeNl],
            [
                'label' => 'Test advertiser',
                'enabled' => true,
                'column_map' => ['url' => base_path('tests/Fixtures/awin-sample.csv')],
            ],
        );

        IngestFeed::dispatchSync($feed->id);
        GroupProducts::dispatchSync(Market::BeNl);
    }

    /**
     * A search by a person: the log wants the session cookie a crawler never
     * carries (see SearchLogTest), so the helper sends one.
     */
    private function search(array $params = []): TestResponse
    {
        return $this->withCookie((string) config('session.cookie'), 'a-visitor')
            ->get('/be-nl/search?'.http_build_query($params));
    }

    /**
     * A search typed in the box of a page already open: an Inertia visit, the
     * only kind the log counts (a page load of a search address is how the
     * crawler of 2026-12-07 searched; see SearchLogTest).
     */
    private function typed(array $params): TestResponse
    {
        $version = (string) $this->search()->viewData('page')['version'];

        return $this->withCookie((string) config('session.cookie'), 'a-visitor')
            ->get('/be-nl/search?'.http_build_query($params), ['X-Inertia' => 'true', 'X-Inertia-Version' => $version])
            ->assertOk();
    }

    #[Test]
    public function it_returns_one_card_per_product_not_per_offer(): void
    {
        // Two shops sell the Sony at different prices. That must be ONE result
        // showing two offers, not two results.
        $this->search(['q' => 'koptelefoon'])
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('results.items', 1)
                ->where('results.items.0.merchantCount', 2)
                ->where('results.items.0.offerCount', 2)
                // Cheapest across shops, in cents.
                ->where('results.items.0.minPrice', 32999)
            );
    }

    #[Test]
    public function full_text_search_is_stemmed_per_market(): void
    {
        // Dutch stemming: the catalogue says "Koptelefoon", the shopper may
        // type either form.
        $this->search(['q' => 'koptelefoons'])
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('results.items', 1));
    }

    /**
     * The threshold reaches Postgres, and search behaves as if it had.
     *
     * `<%` compares against `pg_trgm.word_similarity_threshold` and nothing the
     * query can say. That threshold used to be spelled as an extra
     * `word_similarity(?, title) >= 0.45` clause, which no index could answer and
     * which cost a sequential scan of product_groups five times per search page —
     * measured at 13-21s on staging. Removing it moved the number onto the
     * session, so if AppServiceProvider ever stops setting it, search silently
     * narrows to Postgres' 0.6 default and nothing else fails.
     *
     * "kopltelefon" is the guard: it scores 0.500 against "Sony WH-1000XM5
     * Draadloze Koptelefoon", so it matches at 0.45 and does not at 0.6. It is
     * also not a word any dictionary stems, so full text cannot quietly cover for
     * the trigram branch and make this pass for the wrong reason. "koptelefon",
     * the typo this file used to test, is stemmed by the Dutch dictionary into a
     * full-text match, so it passed with the trigram branch removed; it was
     * dropped on 2026-09-14 for that reason.
     */
    #[Test]
    public function a_typo_below_the_postgres_default_threshold_still_finds_the_product(): void
    {
        $this->assertSame(
            (float) config('giftcoves.search.trigram_threshold'),
            (float) DB::scalar('SHOW pg_trgm.word_similarity_threshold'),
            'The trigram threshold is not reaching the Postgres session.',
        );

        $this->search(['q' => 'kopltelefon'])
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('results.items', 1));
    }

    /**
     * The fuzzy match is the typo net, and it runs only when the words find
     * less than `search.fuzzy_below` products (2026-10-25: 1.7-3.3s of a
     * search on production, against 8-110ms for the words).
     *
     * "Gizmi" is one letter off "gizmo": word_similarity 0.5, above the 0.45
     * threshold, and no stemmer turns one into the other, so only the fuzzy
     * match can find it.
     */
    #[Test]
    public function the_fuzzy_match_joins_only_when_the_words_find_too_little(): void
    {
        $this->productsSharingAWord();
        $this->describedProduct('gizmi', 'Gizmi bureaulamp', 'Een lamp.');

        $titles = fn (): array => array_column(
            $this->search(['q' => 'gizmo'])->assertOk()->viewData('page')['props']['results']['items'],
            'title',
        );

        // Three products by their words, a page of two: no fuzzy match.
        config(['giftcoves.search.fuzzy_below' => 2]);
        $this->assertNotContains('Gizmi bureaulamp', $titles());
        $this->assertCount(3, $titles());

        // Three is under a page of 24: the fuzzy match finds the near miss.
        Cache::flush();
        config(['giftcoves.search.fuzzy_below' => 24]);
        $this->assertContains('Gizmi bureaulamp', $titles());
    }

    /**
     * The capped word count stops reading offers early (2026-12-07).
     *
     * A UNION reads every row of its branches before the outer LIMIT applies,
     * so without a limit on the offers branch a common word ("USB", "Pop")
     * read every matching offer in every market and the search hit the 20 s
     * web ceiling on production. The count's offers branch carries its own
     * LIMIT; the results query does not (it ranks all of them).
     */
    #[Test]
    public function the_capped_word_count_limits_the_offers_branch(): void
    {
        $this->productsSharingAWord();

        $sql = [];
        DB::listen(function ($q) use (&$sql) {
            if (str_contains($q->sql, 'search_vector @@')) {
                $sql[] = $q->sql;
            }
        });

        $this->search(['q' => 'gizmo'])->assertOk();

        $counts = array_filter($sql, fn (string $s): bool => str_starts_with($s, 'select count(*)'));
        $this->assertNotEmpty($counts);
        foreach ($counts as $s) {
            // 25 offers per product counted: "... limit 500) union ... limit 20) as m".
            $this->assertMatchesRegularExpression('/search_vector @@ .*? limit (\d+)\) union .* limit (\d+)\) as "m"$/s', $s);
            preg_match('/search_vector @@ .*? limit (\d+)\) union .* limit (\d+)\) as "m"$/s', $s, $m);
            $this->assertSame(min((int) $m[2] * 25, 3000), (int) $m[1]);
        }

        // The results read at most `search.offer_scan_limit` offers too.
        $results = array_filter($sql, fn (string $s): bool => str_contains($s, 'as "shop"'));
        $this->assertNotEmpty($results);
        foreach ($results as $s) {
            $this->assertMatchesRegularExpression('/search_vector @@ websearch_to_tsquery\(bc_text_config\(\?\), \?\) limit 3000\) union/', $s);
        }
    }

    /**
     * Facets are cached, and the key is narrow enough to be honest.
     *
     * They are computed from market, term and in-stock only — ignoring the active
     * filters, so the sidebar cannot erase its own options — which is exactly
     * what makes every filter, sort and page variant of one term share a result
     * worth caching. The risk that buys is a key too coarse to tell two searches
     * apart, which would serve one term's sidebar under another's.
     */
    #[Test]
    public function two_terms_do_not_share_a_facet_cache_entry(): void
    {
        $headphones = $this->search(['q' => 'koptelefoon'])
            ->assertOk()
            ->viewData('page')['props']['facets'];

        $earbuds = $this->search(['q' => 'oordopjes'])
            ->assertOk()
            ->viewData('page')['props']['facets'];

        $this->assertSame(['Sony'], array_column($headphones['brands'], 'value'));
        $this->assertSame(['Nedis'], array_column($earbuds['brands'], 'value'));
    }

    #[Test]
    public function a_word_only_in_the_description_finds_the_product(): void
    {
        /*
         * "bridge" appears in the fixture's description of the Philips Hue
         * starter kit and in no title anywhere. Before descriptions entered the
         * search vector this query returned nothing at all — every fact a
         * merchant stated about a product but left out of the title was
         * unfindable.
         */
        $this->search(['q' => 'bridge'])
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('results.items', 1)
                ->where('results.items.0.brand', 'Philips')
            );
    }

    #[Test]
    public function a_title_match_outranks_a_description_match(): void
    {
        /*
         * The whole reason description sits at weight D.
         *
         * Two different products, one word: the dishwasher has it in its title,
         * the detergent only in its description. Both are legitimate results and
         * the order between them is the entire point — a description mention is
         * weak evidence, so it belongs behind a title that leads with the word.
         *
         * Worth knowing WHY this passes, because it is not the tsvector weights
         * doing it. Ranking never reads them: orderByRelevance() sorts on
         * word_similarity() against the group title, and a product matched only
         * through its description scores near zero there. The weights and the
         * sort happen to agree, which is lucky rather than designed — if the
         * sort ever moves to ts_rank(), this test is what proves the ordering
         * survived the move.
         */
        $this->describedProduct('dishwasher', 'Bosch Serie 6 Vaatwasser', 'Zuinig en stil apparaat.');
        $this->describedProduct('detergent', 'Bosch Finish Reinigingstabletten', 'Geschikt voor elke vaatwasser.');

        $items = $this->search(['q' => 'vaatwasser'])
            ->assertOk()
            ->viewData('page')['props']['results']['items'];

        $this->assertSame(
            ['Bosch Serie 6 Vaatwasser', 'Bosch Finish Reinigingstabletten'],
            array_column($items, 'title'),
        );
    }

    #[Test]
    public function only_the_first_2000_characters_of_a_description_are_indexed(): void
    {
        /*
         * The cap is real, not decorative. It matches the one BolConnector
         * already applies at its own boundary, so a single verbose Awin
         * advertiser cannot contribute ten times more index than bol does for
         * the same product.
         *
         * The marker word sits past character 2000 in one description and at the
         * front of the other, so the pair fails in opposite directions if the
         * truncation is ever dropped or applied too aggressively.
         */
        $this->describedProduct(
            'buried',
            'Tefal Koekenpan 24 cm',
            str_repeat('vulling ', 300).'kwartelei',
        );
        $this->describedProduct('upfront', 'Tefal Steelpan 16 cm', 'kwartelei en meer.');

        $items = $this->search(['q' => 'kwartelei'])
            ->assertOk()
            ->viewData('page')['props']['results']['items'];

        $this->assertSame(['Tefal Steelpan 16 cm'], array_column($items, 'title'));
    }

    /**
     * One product, one offer, its own group — built directly rather than through
     * the fixture feed so that adding a case here cannot shift the counts the
     * other tests in this file assert on.
     */
    private function describedProduct(string $key, string $title, string $description): void
    {
        $merchant = Merchant::firstOrCreate(
            ['source' => Source::Awin->value, 'external_id' => 'descshop'],
            ['name' => 'Descshop BE'],
        );

        $group = ProductGroup::create([
            'market' => Market::BeNl->value,
            'identity_key' => "desc-{$key}",
            'identity_kind' => 'title',
            'title' => $title,
            'slug' => "desc-{$key}",
            'brand' => 'Testmerk',
            'category' => 'Keuken',
            // Not decoration: storedQuery() requires an image, on the grounds
            // that a card without one is not worth showing.
            'image_url' => "https://example.test/desc-{$key}.jpg",
            'min_price' => 4900,
            'max_price' => 4900,
            'offer_count' => 1,
            'merchant_count' => 1,
            'in_stock' => true,
        ]);

        Product::create([
            'source' => Source::Awin->value,
            'external_id' => "desc-{$key}",
            'market' => Market::BeNl->value,
            'merchant_id' => $merchant->id,
            'group_id' => $group->id,
            'title' => $title,
            'description' => $description,
            'brand' => 'Testmerk',
            'merchant_category' => 'Keuken',
            'price' => 4900,
            'affiliate_url' => "https://example.test/desc-{$key}",
            'availability' => Availability::InStock->value,
            'status' => ProductStatus::Active->value,
        ]);
    }

    #[Test]
    public function a_barcode_is_treated_as_an_exact_identity(): void
    {
        // Scanned or pasted. Not a text query — an exact unique-index hit,
        // which is what makes the barcode scanner nearly free.
        $this->search(['q' => '4006381333931'])
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('results.items', 1)
                ->where('results.items.0.merchantCount', 2)
            );
    }

    #[Test]
    public function it_can_show_only_products_available_from_several_shops(): void
    {
        // A bare /search lists nothing since 2026-09-13 (it is the landing);
        // an explicit sort is an ask and lists the whole catalogue.
        $all = count($this->search(['sort' => 'newest'])->viewData('page')['props']['results']['items']);
        $comparable = count($this->search(['comparable' => '1'])->viewData('page')['props']['results']['items']);

        $this->assertGreaterThan($comparable, $all, 'the filter must actually narrow the set');
        $this->assertSame(3, $comparable, 'Sony, Philips and Nedis are each sold by two shops');
    }

    /** The first five results as products in the page's structured data (owner, 2026-11-15). */
    #[Test]
    public function the_first_five_results_are_marked_up_as_products(): void
    {
        $response = $this->search(['sort' => 'newest'])->assertOk();
        $items = $response->viewData('page')['props']['results']['items'];
        $this->assertNotEmpty($items);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', (string) $response->getContent(), $m);
        $nodes = array_map(fn (string $json) => json_decode($json, true), $m[1]);

        // One list, not loose products: a page with a Product of its own says it is about that product.
        $this->assertSame([], array_filter($nodes, fn ($node) => ($node['@type'] ?? null) === 'Product'));
        $lists = array_values(array_filter($nodes, fn ($node) => ($node['@type'] ?? null) === 'ItemList'));
        $this->assertCount(1, $lists);
        $this->assertSame(range(1, count($lists[0]['itemListElement'])), array_column($lists[0]['itemListElement'], 'position'));
        $products = array_column($lists[0]['itemListElement'], 'item');
        $this->assertSame(['Product'], array_values(array_unique(array_column($products, '@type'))));

        // In the order of the page, each pointing at its own product page with the price its card shows.
        // (The test catalogue is smaller than five; the cap is checked on its own below.)
        $this->assertCount(min(5, count($items)), $products);
        foreach ($products as $i => $product) {
            $this->assertStringContainsString("/p/{$items[$i]['id']}/", $product['url']);
            $this->assertSame(number_format($items[$i]['minPrice'] / 100, 2, '.', ''), $product['offers']['lowPrice']);
            $this->assertSame('EUR', $product['offers']['priceCurrency']);
        }

        // Never more than five, and a product nobody sells is named without an offer.
        $seven = [];
        foreach (range(1, 7) as $n) {
            $seven[] = (new ProductGroup)->forceFill([
                'id' => $n, 'market' => Market::BeNl, 'slug' => "ding-{$n}", 'title' => "Ding {$n}",
                'in_stock' => $n !== 2, 'min_price' => 1000 * $n, 'max_price' => 1500 * $n, 'offer_count' => $n,
            ]);
        }
        $snippets = StructuredData::productSnippets($seven, Market::BeNl);
        $this->assertCount(5, $snippets);
        $this->assertSame('10.00', $snippets[0]['offers']['lowPrice']);
        $this->assertArrayNotHasKey('offers', $snippets[1]);

        // A guide's list of every pick: the entries we have a product for become that product.
        $list = StructuredData::itemList([['name' => 'Ding 1', 'url' => $snippets[0]['url'], 'image' => null], ['name' => 'Iets anders', 'url' => 'https://example.test/x', 'image' => null]], 'Gids', 'https://example.test/gids');
        $merged = StructuredData::withProducts($list, $snippets)['itemListElement'];
        $this->assertSame('Product', $merged[0]['item']['@type']);
        $this->assertSame('Iets anders', $merged[1]['name']);
    }

    #[Test]
    public function cheapest_first_sorts_on_the_lowest_offer(): void
    {
        $response = $this->search(['sort' => 'price_asc'])->assertOk();
        $prices = array_column($response->viewData('page')['props']['results']['items'], 'minPrice');

        $sorted = $prices;
        sort($sorted);
        $this->assertSame($sorted, $prices);
    }

    #[Test]
    public function out_of_stock_products_are_hidden_by_default(): void
    {
        // An unbuyable price is not an offer.
        ProductGroup::query()->update(['in_stock' => false]);

        $this->search(['q' => 'koptelefoon'])
            ->assertInertia(fn ($page) => $page->has('results.items', 0));

        $this->search(['q' => 'koptelefoon', 'in_stock' => '0'])
            ->assertInertia(fn ($page) => $page->has('results.items', 1));
    }

    #[Test]
    public function an_empty_result_distinguishes_filters_from_a_bad_term(): void
    {
        // Two very different messages: "try another word" vs "remove a filter".
        $this->search(['q' => 'zzzznotathing'])
            ->assertInertia(fn ($page) => $page->where('emptyBecauseOfFilters', false));

        $this->search(['q' => 'koptelefoon', 'min' => '99999'])
            ->assertInertia(fn ($page) => $page->where('emptyBecauseOfFilters', true));
    }

    #[Test]
    public function facets_do_not_erase_their_own_options(): void
    {
        // Selecting a brand must not make every other brand vanish from the
        // list, or the filter panel becomes a one-way door. With a term:
        // without one the counts would cover the whole catalogue, and are not
        // made at all (2026-10-25, see the next test).
        $response = $this->search(['q' => 'sony or philips', 'brand' => ['Sony']])->assertOk();
        $brands = array_column($response->viewData('page')['props']['facets']['brands'], 'value');

        $this->assertContains('Sony', $brands);
        $this->assertContains('Philips', $brands, 'other brands must remain selectable');
    }

    /**
     * Never counted over a whole market (2026-10-25): without a term the
     * counts ran over every product of the market, 38-55 s for a small
     * brand's page on production. A brand page counts its brand's products;
     * a search with neither a term nor a brand page gets no counts.
     */
    #[Test]
    public function the_filter_counts_never_cover_the_whole_market(): void
    {
        $search = app(SearchService::class);

        $brandPage = (new SearchQuery(market: Market::BeNl, logged: false))->withBrands(['Philips'], liveTerm: 'Philips');
        $this->assertTrue($brandPage->isBrandScope());
        $this->assertSame(['Philips'], array_column($search->search($brandPage, askShops: false)->facets()['brands'], 'value'));

        $noTerm = new SearchQuery(market: Market::BeNl, brands: ['Sony'], sort: 'price_asc', logged: false);
        $this->assertFalse($noTerm->isBrandScope());
        $this->assertSame(['brands' => [], 'merchants' => []], $search->search($noTerm, askShops: false)->facets());
    }

    #[Test]
    public function the_results_offer_their_own_vocabulary_as_further_searches(): void
    {
        /*
         * What sits above the grid now that the statistics are gone. Two
         * products sharing a word, because ResultTerms ignores anything
         * appearing once — and the fixture holds one product per phrase, which
         * is exactly the case that floor exists to reject.
         */
        $merchant = Merchant::firstOrCreate(
            ['source' => Source::Awin->value, 'external_id' => 'termshop'],
            ['name' => 'Termshop BE'],
        );

        foreach ([
            'Draadloze ruisonderdrukkende oordopjes',
            'Draadloze ruisonderdrukkende koptelefoon',
        ] as $i => $title) {
            $group = ProductGroup::create([
                'market' => Market::BeNl->value,
                'identity_key' => "terms-{$i}",
                'identity_kind' => 'title',
                'title' => $title,
                'slug' => "terms-{$i}",
                'brand' => 'Testmerk',
                'category' => 'Audio',
                'image_url' => "https://example.test/terms-{$i}.jpg",
                'min_price' => 4900,
                'max_price' => 4900,
                'offer_count' => 1,
                'merchant_count' => 1,
                'in_stock' => true,
            ]);

            Product::create([
                'source' => Source::Awin->value,
                'external_id' => "terms-{$i}",
                'market' => Market::BeNl->value,
                'merchant_id' => $merchant->id,
                'group_id' => $group->id,
                'title' => $title,
                'brand' => 'Testmerk',
                'merchant_category' => 'Audio',
                'price' => 4900,
                'affiliate_url' => "https://example.test/terms-{$i}",
                'availability' => Availability::InStock->value,
                'status' => ProductStatus::Active->value,
            ]);
        }

        $terms = array_column(
            $this->search(['q' => 'ruisonderdrukkende'])->assertOk()->viewData('page')['props']['terms'],
            'url',
            'term',
        );

        /*
         * The word is ADDED to the query, not swapped in for it.
         *
         * These used to carry the bare word — `?q=Draadloze` — on the reasoning
         * that the bare word is the whole category. That was wrong about what
         * the click means: somebody reading "Draadloze" under a page of
         * noise-cancelling results is refining, not restarting, and a fresh
         * search throws away the word they typed. Widening is what the search
         * box is for.
         */
        $this->assertSame(
            SearchUrl::for(Market::BeNl, 'ruisonderdrukkende Draadloze'),
            $terms['Draadloze'] ?? null,
        );

        // The query's own word is not offered back — the reader has just typed
        // it, and adding it again would change nothing.
        $this->assertArrayNotHasKey('ruisonderdrukkende', $terms);

        // Nothing on a filtered variant. It is noindex anyway, and one block of
        // links repeated across every facet combination is a doorway page.
        $this->assertSame([], $this->search(['q' => 'ruisonderdrukkende', 'brand' => ['Testmerk']])
            ->viewData('page')['props']['terms']);
    }

    #[Test]
    public function every_search_is_logged_for_the_guide_builder(): void
    {
        $this->typed(['q' => 'koptelefoon']);

        $this->assertDatabaseHas('search_log', ['query' => 'koptelefoon', 'market' => 'be-nl']);
    }

    #[Test]
    public function a_zero_result_search_is_logged_as_a_content_gap(): void
    {
        // The most valuable rows in the table: real demand we cannot serve.
        $this->typed(['q' => 'espressomachine']);

        $row = SearchLog::query()->where('query', 'espressomachine')->first();

        $this->assertNotNull($row);
        $this->assertSame(0, $row->result_count);
        $this->assertSame(1, $row->zero_result_count);
    }

    #[Test]
    public function repeat_searches_within_an_hour_are_one_row(): void
    {
        $this->typed(['q' => 'koptelefoon']);
        $this->typed(['q' => 'Koptelefoon']);
        $this->typed(['q' => '  koptelefoon  ']);

        // Normalised and bucketed by hour, otherwise the volume that justifies
        // a buying guide is split across near-identical rows.
        $this->assertSame(1, SearchLog::query()->where('query', 'koptelefoon')->count());
        $this->assertSame(3, SearchLog::query()->where('query', 'koptelefoon')->value('search_count'));
    }

    #[Test]
    public function the_product_page_lists_every_shop_cheapest_first(): void
    {
        $group = ProductGroup::query()->where('identity_key', '4006381333931')->firstOrFail();

        $this->get("/be-nl/p/{$group->id}/{$group->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('offers', 2)
                ->where('offers.0.price', 32999)
                ->where('offers.1.price', 34900)
                ->where('product.merchantCount', 2)
                // Only shown when it is a real barcode.
                ->where('product.ean', '4006381333931')
            );
    }

    #[Test]
    public function a_stale_slug_redirects_instead_of_404ing(): void
    {
        $group = ProductGroup::query()->firstOrFail();

        // Old shared and indexed links must keep working after a retitle.
        $this->get("/be-nl/p/{$group->id}/an-old-slug")
            ->assertRedirect("/be-nl/p/{$group->id}/{$group->slug}");
    }

    #[Test]
    public function a_product_from_another_market_is_not_found(): void
    {
        $group = ProductGroup::query()->firstOrFail();

        // Market scoping is the rule the whole schema is built around: a be-nl
        // price must never surface under /es.
        $this->get("/es/p/{$group->id}/{$group->slug}")->assertNotFound();
    }

    /**
     * Picking a shop in the by-store view leaves one lane, not five.
     *
     * The group filter deliberately keeps a product whose offer at ANY selected
     * shop matches — the shopper is asking "who has this at Coolblue", so the
     * Krefel price stays on the card as a comparison. The lane view then split
     * those same groups by merchant and gave the unselected shops columns of
     * their own, so deselecting Krefel left Krefel on screen.
     *
     * The Sony is the guard: both shops sell it, so a lane query that ignores
     * the filter cannot help but produce a Krefel lane.
     */
    #[Test]
    public function the_by_store_view_shows_only_the_shops_that_were_selected(): void
    {
        $coolblue = Merchant::query()->where('name', 'Coolblue')->firstOrFail();

        $lanes = $this->search(['view' => 'store', 'merchant' => [$coolblue->id]])
            ->assertOk()
            ->viewData('page')['props']['lanes'];

        $this->assertSame(['Coolblue'], array_column($lanes, 'shop'));
        $this->assertNotEmpty($lanes[0]['items']);

        // Each row opens that shop (owner, 2026-11-07): Coolblue's own offer,
        // by its own affiliate link, never our redirector, with the click
        // reported by the beacon.
        foreach ($lanes[0]['items'] as $row) {
            $offer = Product::query()->findOrFail($row['shop']['offerId']);

            $this->assertSame($coolblue->id, $offer->merchant_id);
            $this->assertSame($offer->affiliate_url, $row['shop']['url']);
            $this->assertStringNotContainsString('/go/', $row['shop']['url']);
            $this->assertSame($offer->price, $row['shop']['price']);
            $this->assertTrue($row['shop']['direct']);
            $this->assertNotNull($row['shop']['beacon']);
        }
    }

    #[Test]
    public function a_card_opens_its_cheapest_shop_directly(): void
    {
        // Owner, 2026-11-07: the whole card is "Koop bij …", the cheapest
        // shop's own affiliate link, never our redirector; "Bekijk alle
        // aanbiedingen" under it is our product page.
        // The Sony: two shops, the cheapest at 329.99.
        $items = $this->search(['q' => 'koptelefoon'])->assertOk()->viewData('page')['props']['results']['items'];

        $this->assertNotEmpty($items);

        foreach ($items as $card) {
            $cheapest = Product::query()
                ->where('group_id', $card['id'])
                ->where('status', 'active')
                ->whereNotNull('price')
                ->orderBy('price')
                ->orderBy('id')
                ->first();

            $this->assertNotNull($card['buy']);
            $this->assertSame($cheapest->id, $card['buy']['offerId']);
            $this->assertSame($cheapest->affiliate_url, $card['buy']['url']);
            $this->assertStringNotContainsString('/go/', $card['buy']['url']);
            $this->assertSame($cheapest->merchant->displayName(), $card['buy']['shop']);
        }
    }

    /**
     * Three products that share a word, so there is a related term at all.
     *
     * The shared fixture cannot produce one: `ResultTerms` drops any word
     * occurring once, and no search over that feed returns two groups with a
     * word in common outside the query itself. Built here rather than added to
     * the feed so the counts every other test in this file asserts on do not
     * move.
     */
    private function productsSharingAWord(): void
    {
        foreach (['hoofdtelefoon', 'oordopjes', 'speaker'] as $i => $kind) {
            $this->describedProduct(
                "gizmo-{$i}",
                "Gizmo ruisonderdrukkende {$kind}",
                'Ruisonderdrukkende audio.',
            );
        }
    }

    /**
     * A related-term pill narrows the search without changing the view.
     *
     * These links were `?q=` and nothing else, so clicking one from the
     * by-store view answered the narrower question back in the grid. Sort went
     * the same way. `withTerm()` already states the rule the whole page follows
     * — the visitor chose the sort and the view, and a pill is not them
     * changing their mind about either.
     */
    #[Test]
    public function a_related_term_keeps_the_view_and_the_sort(): void
    {
        $this->productsSharingAWord();

        $terms = $this->search(['q' => 'gizmo', 'view' => 'store', 'sort' => 'price_asc'])
            ->assertOk()
            ->viewData('page')['props']['terms'];

        $this->assertNotEmpty($terms, 'no related terms to assert on');

        foreach ($terms as $item) {
            parse_str((string) parse_url($item['url'], PHP_URL_QUERY), $params);

            $this->assertSame('store', $params['view'] ?? null);
            $this->assertSame('price_asc', $params['sort'] ?? null);
            // The term is in the path now: /be-nl/zoek/gizmo-<word>.
            $this->assertStringStartsWith('/be-nl/zoek/gizmo-', (string) parse_url($item['url'], PHP_URL_PATH));
        }
    }

    #[Test]
    public function a_related_term_carries_no_view_when_none_was_chosen(): void
    {
        $this->productsSharingAWord();

        $terms = $this->search(['q' => 'gizmo'])
            ->assertOk()
            ->viewData('page')['props']['terms'];

        $this->assertNotEmpty($terms);

        foreach ($terms as $item) {
            parse_str((string) parse_url($item['url'], PHP_URL_QUERY), $params);

            // The defaults stay out of the URL, so the commonest link is still
            // just `?q=`.
            $this->assertArrayNotHasKey('view', $params);
            $this->assertArrayNotHasKey('sort', $params);
        }
    }

    /**
     * Each lane carries its shop's mark.
     *
     * The lane payload used to be keyed by merchant name, which could not say
     * anything else about the shop. It is a list of records now precisely so
     * the column header can show a logo, and `faviconUrl()` derives one from
     * the merchant's domain when no `logo_url` was stored.
     */
    #[Test]
    public function each_lane_carries_the_shops_mark(): void
    {
        $lanes = $this->search(['view' => 'store'])
            ->assertOk()
            ->viewData('page')['props']['lanes'];

        foreach ($lanes as $lane) {
            $this->assertArrayHasKey('logo', $lane);
        }

        $logos = array_filter(array_column($lanes, 'logo'));
        $this->assertNotEmpty($logos, 'no lane offered a mark at all');

        // Never the affiliate network's icon: Awin's mark on every column
        // identifies nothing, on the view whose job is telling shops apart.
        foreach ($logos as $logo) {
            $this->assertStringNotContainsStringIgnoringCase('awin', $logo);
        }
    }

    #[Test]
    public function the_by_store_view_shows_every_shop_when_none_is_selected(): void
    {
        $lanes = $this->search(['view' => 'store'])
            ->assertOk()
            ->viewData('page')['props']['lanes'];

        // The narrowing above must be the filter doing its job, not the lane
        // query having quietly lost the other shop for some other reason.
        $shops = array_column($lanes, 'shop');
        sort($shops);
        $this->assertSame(['Coolblue', 'Krefel'], $shops);
    }
}
