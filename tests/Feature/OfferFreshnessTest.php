<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\IdentityKind;
use App\Enums\Market;
use App\Jobs\RecheckShownOffers;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\Catalogue\OfferFreshness;
use App\Services\Seo\StructuredData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Concerns\ConfiguresBol;
use Tests\TestCase;

/** Offers of live shops are asked about again, and not promised when nobody asked (docs/features/offer-freshness.md). */
class OfferFreshnessTest extends TestCase
{
    use ConfiguresBol, RefreshDatabase;

    private const EAN = '4006381333931';

    private const PERSON = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->configureBol();
        Redis::del('bc:ratelimit:offer-recheck:pages', 'bc:ratelimit:offer-recheck:nightly');
    }

    #[Test]
    public function a_page_shows_what_is_stored_and_its_check_finds_it_sold_out(): void
    {
        $this->bolSays(null);
        $group = $this->group();
        $offer = $this->offer($group);
        $similar = ProductGroup::factory()->create(['market' => Market::NlNl, 'title' => 'Murdoku 2', 'category' => 'Puzzels', 'in_stock' => true, 'worth_showing' => true, 'min_price' => 1400, 'image_url' => 'https://x.test/2.jpg']);

        // The page itself asks nobody.
        $this->page($group)->assertOk()->assertInertia(fn ($p) => $p->missing('liveCheck')->where('product.minPrice', 1324)->etc());
        Http::assertNothingSent();

        $check = $this->check($group)->json('props.liveCheck');

        $this->assertFalse($check['product']['inStock']);
        $this->assertFalse($check['offers'][0]['isBuyable']);
        $this->assertSame([$similar->id], array_column($check['similar'], 'id'));

        $offer->refresh();
        $this->assertNull($offer->price);
        $this->assertSame(1324, $offer->previous_price);
        // What only the search knew stays: the answer carries no brand.
        $this->assertSame('Denksport', $offer->brand);
        $this->assertSame('https://x.test/big.jpg', $offer->image_url);
    }

    #[Test]
    public function a_new_price_is_stored_and_sent(): void
    {
        $this->bolSays(15.99);
        $group = $this->group();
        $this->offer($group);

        $check = $this->check($group)->json('props.liveCheck');

        $this->assertSame(1599, $check['product']['minPrice']);
        $this->assertTrue($check['product']['inStock']);
        $this->assertNull($check['offers'][0]['checkedOn']);
        $this->assertSame([], $check['similar']);
        $this->assertSame(1599, $group->fresh()->min_price);
    }

    #[Test]
    public function an_offer_is_asked_about_once_in_six_hours(): void
    {
        $this->bolSays(13.24);
        $group = $this->group();
        $this->offer($group);

        $this->check($group);
        $this->check($group);

        $this->assertSame(1, $this->asked());
        // Nothing changed, so no write to the offer, and yet it counts as checked: the page asks nothing more.
        $this->page($group)->assertInertia(fn ($p) => $p->where('liveCheck', null)->etc());
    }

    #[Test]
    public function a_crawler_and_a_silent_shop_change_nothing(): void
    {
        Http::fake(['login.bol.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 300]), 'api.bol.com/*' => Http::response([], 404)]);
        $group = $this->group();
        $offer = $this->offer($group);

        $this->check($group, 'Mozilla/5.0 (compatible; GPTBot/1.2)');
        Http::assertNothingSent();

        $this->assertTrue($this->check($group)->json('props.liveCheck.product.inStock'));
        $this->assertSame(1324, $offer->fresh()->price);
        $this->assertDatabaseCount('offer_checks', 0);
    }

    #[Test]
    public function a_live_offer_nobody_confirmed_for_a_week_is_not_called_in_stock(): void
    {
        $group = $this->group();
        $offer = $this->offer($group);

        $this->page($group)->assertInertia(fn ($p) => $p->where('offers.0.checkedOn', fn ($day) => is_string($day) && $day !== '')->etc());

        $data = $this->markup($group, $offer);
        $this->assertSame('13.24', $data['offers']['lowPrice']);
        $this->assertArrayNotHasKey('availability', $data['offers']);
        $this->assertArrayNotHasKey('availability', $data['offers']['offers'][0]);
        $this->assertArrayNotHasKey('availability', StructuredData::productSnippets([$group], Market::NlNl)[0]['offers']);

        app(OfferFreshness::class)->record([$offer->id]);

        $this->assertSame('https://schema.org/InStock', $this->markup($group, $offer)['offers']['availability']);
        $this->assertSame('https://schema.org/InStock', StructuredData::productSnippets([$group], Market::NlNl)[0]['offers']['availability']);
    }

    #[Test]
    public function a_feed_offer_is_always_confirmed(): void
    {
        $group = $this->group();
        $offer = $this->offer($group, ['source' => 'awin']);

        $this->assertSame([], app(OfferFreshness::class)->unconfirmed([$offer]));
        $this->assertSame([$group->id => true], app(OfferFreshness::class)->confirmedGroups([$group->id]));
    }

    #[Test]
    public function the_nightly_run_asks_about_products_on_lists_and_leaves_the_rest(): void
    {
        $this->bolSays(null);
        $listed = $this->group();
        $this->offer($listed);
        WishlistItem::factory()->for(Wishlist::factory())->create(['group_id' => $listed->id]);

        $other = $this->group('9783742310026');
        $this->offer($other, ['external_id' => '2', 'ean' => '9783742310026']);

        app()->call([new RecheckShownOffers, 'handle']);

        $this->assertSame(1, $this->asked());
        $this->assertFalse($listed->fresh()->in_stock);
        $this->assertTrue($other->fresh()->in_stock);

        // Checked tonight already: a second run asks nothing.
        app()->call([new RecheckShownOffers, 'handle']);
        $this->assertSame(1, $this->asked());
    }

    private function markup(ProductGroup $group, Product $offer): array
    {
        return StructuredData::product($group, [$offer], Market::NlNl, 'https://x.test', app(OfferFreshness::class)->unconfirmed([$offer]));
    }

    private function asked(): int
    {
        return Http::recorded(fn (Request $r): bool => str_contains($r->url(), 'api.bol.com'))->count();
    }

    private function bolSays(?float $price): void
    {
        Http::fake([
            'login.bol.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 300]),
            'api.bol.com/*' => Http::response(array_filter([
                'bolProductId' => '1', 'ean' => self::EAN, 'title' => 'Murdoku 1', 'url' => 'https://www.bol.com/nl/p/murdoku/1/',
                'image' => ['url' => 'https://x.test/small.jpg'], 'offer' => $price === null ? null : ['price' => $price],
            ])),
        ]);
    }

    private function group(string $ean = self::EAN): ProductGroup
    {
        return ProductGroup::factory()->create([
            'market' => Market::NlNl, 'identity_kind' => IdentityKind::Ean, 'identity_key' => $ean,
            'title' => 'Murdoku 1', 'category' => 'Puzzels', 'brand' => 'Denksport',
            'min_price' => 1324, 'max_price' => 1324, 'merchant_count' => 1, 'in_stock' => true,
        ]);
    }

    /** Stored a month ago and not looked at since. */
    private function offer(ProductGroup $group, array $with = []): Product
    {
        return Product::query()->create([
            'source' => 'bol', 'external_id' => '1', 'market' => Market::NlNl->value, 'group_id' => $group->id,
            'title' => 'Murdoku 1', 'brand' => 'Denksport', 'merchant_category' => 'Puzzels', 'price' => 1324, 'first_price' => 1324, 'currency' => 'EUR',
            'image_url' => 'https://x.test/big.jpg', 'affiliate_url' => 'https://www.bol.com/nl/p/murdoku/1/',
            'availability' => 'in_stock', 'ean' => self::EAN, 'status' => 'active',
            'identity_key' => $group->identity_key, 'identity_kind' => 'ean',
            'first_seen_at' => now()->subMonth(), 'last_seen_at' => now()->subMonth(), ...$with,
        ]);
    }

    private function page(ProductGroup $group, string $userAgent = self::PERSON): TestResponse
    {
        return $this->withHeader('User-Agent', $userAgent)->get("/nl-nl/p/{$group->id}/{$group->slug}");
    }

    /** The request the page's JavaScript makes for the deferred check. */
    private function check(ProductGroup $group, string $userAgent = self::PERSON): TestResponse
    {
        $version = $this->page($group, $userAgent)->viewData('page')['version'];

        return $this->withHeader('User-Agent', $userAgent)->get("/nl-nl/p/{$group->id}/{$group->slug}", [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $version,
            'X-Inertia-Partial-Component' => 'Product',
            'X-Inertia-Partial-Data' => 'liveCheck',
        ])->assertOk();
    }
}
