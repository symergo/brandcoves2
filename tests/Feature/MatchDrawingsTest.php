<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CoveScene;
use App\Models\DailyPickSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * `bc:match-drawings`: the board gamer had a game controller (owner, 2026-12-29).
 */
class MatchDrawingsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_board_gamer_gets_a_board_game(): void
    {
        $gamer = $this->cove('persona', 'de-bordspeler', CoveScene::Gaming);
        $video = $this->cove('persona', 'de-gamer', CoveScene::Gaming);
        $guide = $this->cove('guide', 'cadeau-voor-hardloper', null);
        $other = $this->cove('persona', 'iemand-anders', CoveScene::Cat);

        // Only a report until it is told to write.
        $this->artisan('bc:match-drawings')->expectsOutputToContain('Would change 2')->assertSuccessful();
        $this->assertSame(CoveScene::Gaming, $gamer->refresh()->scene);

        $this->artisan('bc:match-drawings', ['--write' => true])->expectsOutputToContain('Changed 2, refused 0')->assertSuccessful();

        $this->assertSame(CoveScene::BoardGames, $gamer->refresh()->scene);
        $this->assertSame(CoveScene::Gaming, $video->refresh()->scene);
        $this->assertSame(CoveScene::Running, $guide->refresh()->scene);
        $this->assertSame(CoveScene::Cat, $other->refresh()->scene);

        $this->artisan('bc:match-drawings', ['--write' => true])->expectsOutputToContain('Changed 0')->assertSuccessful();
    }

    #[Test]
    public function every_address_has_one_drawing_and_it_exists(): void
    {
        $drawings = require resource_path('content/cove-drawings.php');
        $slugs = array_merge(...array_values($drawings));

        $this->assertSame($slugs, array_unique($slugs), 'An address with two drawings gets whichever comes last.');
        $this->assertSame([], array_diff(array_keys($drawings), CoveScene::values()));
    }

    private function cove(string $kind, string $slug, ?CoveScene $scene): DailyPickSet
    {
        return DailyPickSet::create([
            'market' => 'be-nl',
            'kind' => $kind,
            'slug' => $slug,
            'theme_title' => $slug,
            'theme_slug' => $slug,
            'status' => 'published',
            'published_at' => '2026-08-20',
            'scene' => $scene?->value,
        ]);
    }
}
