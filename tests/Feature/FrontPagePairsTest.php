<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CoveKind;
use App\Enums\Market;
use App\Enums\PublishStatus;
use App\Models\DailyPickSet;
use App\Models\ProductGroup;
use App\Services\Gift\FrontPagePairs;
use App\Services\Gift\TasteDeck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The three pairs of This or that on the home page, and the kind of person the
 * home page hands to Find a gift. See docs/features/homepage.md.
 */
class FrontPagePairsTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $extra */
    private function product(string $title, string $category, int $price = 3000, array $extra = []): ProductGroup
    {
        return ProductGroup::factory()->forMarket(Market::BeNl)->priced($price)
            ->create(['title' => $title, 'category' => $category, ...$extra]);
    }

    /** @param list<ProductGroup> $products */
    private function cove(array $products, PublishStatus $status = PublishStatus::Published): void
    {
        $set = DailyPickSet::create([
            'market' => Market::BeNl,
            'kind' => CoveKind::Persona,
            'slug' => 'cove-'.uniqid(),
            'theme_title' => 'Voor de kok',
            'theme_slug' => 'voor-de-kok-'.uniqid(),
            'status' => $status,
            'published_at' => now()->subHour(),
        ]);

        foreach ($products as $i => $product) {
            $set->picks()->create(['group_id' => $product->id, 'rank' => $i + 1, 'slug' => $product->slug.'-'.$product->id]);
        }
    }

    /** @return list<int> */
    private function shown(?string $day = null): array
    {
        $pairs = app(FrontPagePairs::class)->for(Market::BeNl, $day ? now()->parse($day) : null);

        return array_map(fn (ProductGroup $group) => $group->id, array_merge([], ...$pairs));
    }

    #[Test]
    public function the_pairs_come_from_published_coves_and_never_hold_anything_erotic(): void
    {
        $good = array_map(fn (int $i) => $this->product("Cadeau {$i}", "Soort {$i}"), range(1, 6));
        $adult = $this->product('Vibrator roze', 'Verzorging');
        $tagged = $this->product('Iets', 'Anders', 3000, ['gift_tags' => ['interest:adult']]);
        $draft = $this->product('Nog niet klaar', 'Concept');
        $loose = $this->product('In geen enkele Cove', 'Los');
        $this->cove([...$good, $adult, $tagged]);
        $this->cove([$draft], PublishStatus::Draft);

        // Over a fortnight, so that no lucky order hides one.
        foreach (range(1, 14) as $day) {
            $ids = $this->shown(sprintf('2027-01-%02d', $day));
            $this->assertCount(6, $ids);
            $this->assertEmpty(array_intersect($ids, [$adult->id, $tagged->id, $draft->id, $loose->id]));
        }
    }

    #[Test]
    public function everybody_gets_the_same_pairs_and_tomorrow_brings_others(): void
    {
        $this->cove(array_map(fn (int $i) => $this->product("Cadeau {$i}", "Soort {$i}"), range(1, 20)));

        $today = $this->shown('2027-01-10');
        cache()->flush();

        $this->assertSame($today, $this->shown('2027-01-10'));
        $this->assertNotSame($today, $this->shown('2027-01-11'));
    }

    #[Test]
    public function a_pair_is_two_kinds_of_thing_at_a_comparable_price(): void
    {
        $this->cove([
            $this->product('Strijkijzer A', 'Strijkijzers', 4000),
            $this->product('Strijkijzer B', 'Strijkijzers', 4000),
            $this->product('Sleutelhanger', 'Hangers', 1000),
        ]);

        // Same category, or four times the price: no pair, and the page draws its picture instead.
        $this->assertSame([], $this->shown());
        $this->get('/be-nl')->assertOk()->assertInertia(fn ($page) => $page->component('Home')->where('pairs', []));
    }

    #[Test]
    public function the_game_itself_never_draws_anything_erotic_either(): void
    {
        $fine = $this->product('Koffiemolen', 'Koffie', 3000, ['gift_tags' => ['interest:coffee']]);
        $adult = $this->product('Vibrator roze', 'Verzorging', 3000, ['gift_tags' => ['interest:coffee']]);

        $byCategory = $this->product('Setje roze', 'Érotique', 3000, ['gift_tags' => ['interest:coffee']]);
        $byTag = $this->product('Iets', 'Koffie', 3000, ['gift_tags' => ['interest:coffee'], 'auto_tags' => ['interest:adult']]);

        DB::enableQueryLog();
        $pool = json_encode(app(TasteDeck::class)->buildPool(Market::BeNl), JSON_THROW_ON_ERROR);

        $this->assertStringContainsString("\"id\":{$fine->id},", $pool);
        foreach ([$adult, $byCategory, $byTag] as $kept) {
            $this->assertStringNotContainsString("\"id\":{$kept->id},", $pool);
        }

        // Not in the query: over a whole market the patterns took /en past the
        // database's 20 s limit (2026-12-29).
        $this->assertStringNotContainsString('!~*', json_encode(DB::getQueryLog(), JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function find_a_gift_opens_on_the_person_the_home_page_named(): void
    {
        $this->get('/be-nl/gift?relationship=mother')->assertInertia(fn ($page) => $page->where('startKind', 'mother'));
        $this->get('/be-nl/gift?relationship=nonsense')->assertInertia(fn ($page) => $page->where('startKind', null));
    }
}
