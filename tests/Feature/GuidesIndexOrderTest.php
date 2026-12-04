<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CoveKind;
use App\Enums\Market;
use App\Enums\PublishStatus;
use App\Models\DailyPickSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The `/guides` shelf, sorted on when each article was last checked (owner,
 * 2026-12-04), with that date on the card. Was newest published first.
 */
class GuidesIndexOrderTest extends TestCase
{
    use RefreshDatabase;

    private function article(string $slug, string $published, ?string $checked, CoveKind $kind = CoveKind::Advice): void
    {
        DailyPickSet::create([
            'market' => Market::BeNl->value,
            'kind' => $kind->value,
            'slug' => $slug,
            'theme_title' => $slug,
            'theme_slug' => $slug,
            'theme_blurb' => 'Waar het over gaat.',
            'body' => 'Een alinea.',
            'status' => PublishStatus::Published->value,
            'published_at' => $published,
            'last_checked_at' => $checked,
        ]);
    }

    #[Test]
    public function the_most_recently_checked_article_comes_first_and_never_checked_last(): void
    {
        // Published long ago, checked this week: it rises to the top.
        $this->article('kerstmarkten', '2026-09-15', '2026-12-04 10:00:00', CoveKind::Seasonal);
        $this->article('koksmes', '2026-11-24', '2026-11-24 10:00:00', CoveKind::Guide);
        $this->article('keurmerk', '2026-09-07', '2026-09-07 10:00:00');
        // Never checked: last, the newest of those first.
        $this->article('oud-nooit', '2026-08-31', null);
        $this->article('nieuwer-nooit', '2026-09-05', null);

        $this->get('/be-nl/guides')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Guides/Index')
                ->has('guides', 5)
                ->where('guides.0.title', 'kerstmarkten')
                ->where('guides.0.updatedAt', '2026-12-04')
                ->where('guides.1.title', 'koksmes')
                ->where('guides.2.title', 'keurmerk')
                ->where('guides.3.title', 'nieuwer-nooit')
                ->where('guides.3.updatedAt', null)
                ->where('guides.4.title', 'oud-nooit')
            );
    }
}
