<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Market;
use App\Models\ProductGroup;
use App\Models\SearchLog;
use App\Services\Search\RecentSearches;
use App\Services\Search\SearchQuery;
use App\Services\Search\SearchResult;
use App\Services\Search\SearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The recent-searches band on /search (2026-12-08).
 *
 * The owner clicked a card and nothing happened: all three Belgian cards were
 * long product titles ("kumd verwarmd kussen autostoel verwarmingskussen"),
 * and Cloudflare challenges every search address with a path or query over
 * 40 characters. Such a card is left out, and the next term takes its place.
 */
class RecentSearchesTest extends TestCase
{
    use RefreshDatabase;

    private function logged(string $query, int $hoursAgo): void
    {
        SearchLog::create([
            'query' => $query,
            'query_hash' => hash('sha256', $query.$hoursAgo),
            'market' => Market::BeNl->value,
            'hour_bucket' => Carbon::now()->startOfHour()->subHours($hoursAgo),
            'search_count' => 1,
            'result_count' => 5,
        ]);
    }

    #[Test]
    public function a_term_whose_address_cloudflare_challenges_is_left_out(): void
    {
        $this->logged('kumd verwarmd kussen autostoel verwarmingskussen', 0);
        $this->logged('fingerpoppin screen protector film', 1);
        $this->logged('lego', 2);
        $this->logged('koptelefoon', 3);

        $group = ProductGroup::factory()->create(['market' => Market::BeNl, 'image_url' => 'https://example.test/a.jpg']);

        $search = $this->mock(SearchService::class);
        $search->shouldReceive('search')->andReturnUsing(fn (SearchQuery $query) => new SearchResult(
            groups: new Paginator([$group], 20),
            query: $query,
            liveOffersAdded: 0,
            facets: [],
        ));

        $rows = app(RecentSearches::class)->refresh(Market::BeNl);

        $this->assertSame(['lego', 'koptelefoon'], array_column($rows, 'term'));

        foreach ($rows as $row) {
            $this->assertLessThanOrEqual(40, strlen((string) parse_url($row['url'], PHP_URL_PATH)));
        }
    }
}
