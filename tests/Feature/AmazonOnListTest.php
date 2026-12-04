<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ListKind;
use App\Enums\Market;
use App\Enums\Source;
use App\Models\AmazonProduct;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Amazon's products can be kept on a list (owner, 2026-12-04). The item holds only
 * the ASIN; its title and picture come from `amazon_products`, its link is the
 * product's page on the list's storefront.
 */
class AmazonOnListTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_amazon_product_is_saved_by_its_asin_and_shown_from_amazon_products(): void
    {
        config(['giftcoves.amazon_search.markets.be-nl' => ['host' => 'www.amazon.com.be', 'tag' => '', 'language' => '']]);

        AmazonProduct::query()->create([
            'asin' => 'B0TESTASIN',
            'classified_title' => 'Draadloze koptelefoon',
            'image_url' => 'https://m.media-amazon.com/images/I/test.jpg',
        ]);

        $user = User::factory()->create();
        $list = Wishlist::factory()->create([
            'owner_user_id' => $user->id,
            'kind' => ListKind::Mine,
            'title' => 'Verjaardag',
            'market' => Market::BeNl,
        ]);

        // What the Save button on an Amazon card sends.
        $this->actingAs($user)->postJson('/be-nl/list-items', [
            'wishlist_id' => $list->id,
            'source' => 'amazon',
            'external_id' => 'B0TESTASIN',
            'title' => 'Draadloze koptelefoon',
            'image_url' => 'https://m.media-amazon.com/images/I/test.jpg',
        ])->assertOk();

        $item = WishlistItem::query()->where('wishlist_id', $list->id)->firstOrFail();

        // Only the decision is stored: no title, picture or price of Amazon's on the item.
        $this->assertSame(Source::Amazon, $item->source);
        $this->assertSame('B0TESTASIN', $item->external_id);
        $this->assertNull($item->snapshot_image_url);
        $this->assertNull($item->snapshot_price);

        $this->actingAs($user)->get("/be-nl/lists/{$list->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('items.0.title', 'Draadloze koptelefoon')
                ->where('items.0.image', 'https://m.media-amazon.com/images/I/test.jpg')
                ->where('items.0.externalUrl', 'https://www.amazon.com.be/dp/B0TESTASIN')
                ->where('items.0.buyUrl', 'https://www.amazon.com.be/dp/B0TESTASIN')
                ->where('items.0.manual', false)
            );
    }
}
