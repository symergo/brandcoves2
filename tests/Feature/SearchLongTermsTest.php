<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Availability;
use App\Enums\Market;
use App\Enums\ProductStatus;
use App\Enums\Source;
use App\Http\Controllers\SearchController;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Support\SearchUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The pills add a word to the term, and the next page offers pills again:
 * crawlers followed them to terms of twenty words (2026-11-13). The chain
 * ends at four words, and what was already collected is answered cheaply.
 */
class SearchLongTermsTest extends TestCase
{
    use RefreshDatabase;

    private const LONG = 'draadloze ruisonderdrukkende bluetooth sport oordopjes zwart waterdicht lichtgewicht oplaadcase';

    protected function setUp(): void
    {
        parent::setUp();

        $merchant = Merchant::firstOrCreate(
            ['source' => Source::Awin->value, 'external_id' => 'longshop'],
            ['name' => 'Longshop BE'],
        );

        foreach ([
            'Draadloze ruisonderdrukkende bluetooth sport oordopjes zwart waterdicht lichtgewicht oplaadcase',
            'Draadloze ruisonderdrukkende bluetooth sport koptelefoon zwart waterdicht lichtgewicht oplaadcase',
        ] as $i => $title) {
            $group = ProductGroup::create([
                'market' => Market::BeNl->value,
                'identity_key' => "long-{$i}",
                'identity_kind' => 'title',
                'title' => $title,
                'slug' => "long-{$i}",
                'brand' => 'Testmerk',
                'category' => 'Audio',
                'image_url' => "https://example.test/long-{$i}.jpg",
                'min_price' => 4900,
                'max_price' => 4900,
                'offer_count' => 1,
                'merchant_count' => 1,
                'in_stock' => true,
            ]);

            Product::create([
                'source' => Source::Awin->value,
                'external_id' => "long-{$i}",
                'market' => Market::BeNl->value,
                'merchant_id' => $merchant->id,
                'group_id' => $group->id,
                'title' => $title,
                'brand' => 'Testmerk',
                'merchant_category' => 'Audio',
                'price' => 4900,
                'affiliate_url' => "https://example.test/long-{$i}",
                'availability' => Availability::InStock->value,
                'status' => ProductStatus::Active->value,
            ]);
        }
    }

    /**
     * A person typing in the search box of a page already open: an Inertia visit
     * (a page load of a long term is shortened, PAGE_LOAD_WORDS). Read through
     * `page()`, which takes the props from the JSON instead of the view.
     */
    private function asAVisitor(string $term): TestResponse
    {
        $this->withCookie((string) config('session.cookie'), 'a-visitor');
        $version = (string) $this->get('/be-nl/search')->viewData('page')['version'];

        return $this->get('/be-nl/search?'.http_build_query(['q' => $term]), ['X-Inertia' => 'true', 'X-Inertia-Version' => $version]);
    }

    /** @return array<string, mixed> the page's props, from an Inertia JSON response */
    private static function props(TestResponse $response): array
    {
        return $response->json('props');
    }

    #[Test]
    public function the_pills_stop_at_four_words(): void
    {
        $this->assertNotSame([], self::props($this->asAVisitor('draadloze ruisonderdrukkende bluetooth')->assertOk())['terms']);

        $four = self::props($this->asAVisitor('draadloze ruisonderdrukkende bluetooth sport')->assertOk());

        $this->assertSame(SearchController::PILLS_UNTIL, 4);
        $this->assertSame([], $four['terms']);
        // The page itself still answers
        $this->assertNotSame([], $four['results']['items']);
    }

    #[Test]
    public function a_term_longer_than_a_question_is_not_indexed(): void
    {
        config(['giftcoves.robots_allow' => true]);

        // What a search engine is shown: the page as asked, in one response.
        $google = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
        $this->withHeader('User-Agent', $google)->get('/be-nl/search?'.http_build_query(['q' => 'draadloze ruisonderdrukkende bluetooth sport oordopjes zwart']))
            ->assertOk()->assertDontSee('noindex', false);
        $this->withHeader('User-Agent', $google)->get('/be-nl/search?'.http_build_query(['q' => 'draadloze ruisonderdrukkende bluetooth sport oordopjes zwart waterdicht']))
            ->assertOk()->assertSee('noindex, follow', false);
    }

    #[Test]
    public function a_very_long_term_is_not_searched_for_a_crawler(): void
    {
        $short = SearchUrl::for(Market::BeNl, 'draadloze ruisonderdrukkende bluetooth sport');

        // A browser name without the site's cookie: the crawler that hides its name
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/145.0.0.0 Safari/537.36')
            ->get(SearchUrl::for(Market::BeNl, self::LONG))->assertRedirect($short);

        // One that says what it is (Applebot: GPTBot, the example until 2026-11-22, is now refused search pages outright)
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15 (Applebot/0.1; +http://www.apple.com/go/applebot)')
            ->get('/be-nl/search?'.http_build_query(['q' => self::LONG]))->assertRedirect($short);

        // Eight words loaded directly: no longer the eight-word rule, but the three-word one (2026-12-12)
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/145.0.0.0 Safari/537.36')
            ->get('/be-nl/search?'.http_build_query(['q' => 'draadloze ruisonderdrukkende bluetooth sport oordopjes zwart waterdicht lichtgewicht']))
            ->assertRedirect(SearchUrl::for(Market::BeNl, 'draadloze ruisonderdrukkende bluetooth'));
    }

    /**
     * The crawler of 2026-12-07 to -12: cookies, a browser name, Cloudflare's
     * challenge passed, and every search a page load of four or five words.
     */
    #[Test]
    public function a_page_load_of_four_words_or_more_searches_the_first_three(): void
    {
        $crawler = $this->withCookie((string) config('session.cookie'), 'it-keeps-cookies')
            ->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36');

        $crawler->get(SearchUrl::for(Market::BeNl, 'unfairground speed guitar buttons'))
            ->assertRedirect(SearchUrl::for(Market::BeNl, 'unfairground speed guitar'));

        // Three words loaded directly are searched as asked.
        $crawler->get(SearchUrl::for(Market::BeNl, 'draadloze ruisonderdrukkende bluetooth'))->assertOk();
    }

    #[Test]
    public function a_person_on_the_site_and_a_search_engine_are_searched_as_asked(): void
    {
        $this->assertSame(self::LONG, self::props($this->asAVisitor(self::LONG)->assertOk())['q']);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
            ->get('/be-nl/search?'.http_build_query(['q' => self::LONG]))->assertOk();
    }
}
