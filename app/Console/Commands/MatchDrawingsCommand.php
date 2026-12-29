<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\CoveScene;
use App\Enums\Market;
use App\Models\CovePlan;
use App\Models\DailyPickSet;
use App\Services\Cove\CoveCaches;
use Illuminate\Console\Command;

/**
 * Give every Cove the drawing that belongs to its subject
 * (`resources/content/cove-drawings.php`, 2026-12-29).
 *
 * The board gamer carried a game controller, and seventy pages the default,
 * because their drawing did not exist when they were written. Adding a scene
 * does not reach them: the API's `scene` is only copied to a page when it is
 * built again. This writes the plan and the page together, without a rebuild.
 *
 * A command and not a migration: migrations run while the previous release still
 * answers, and that release cannot cast a scene it does not know.
 *
 * A dry run unless `--write`. Running it twice changes nothing the second time.
 */
class MatchDrawingsCommand extends Command
{
    protected $signature = 'bc:match-drawings {--write : Store the drawings. Without this it only reports}';

    protected $description = 'Put the drawing that belongs to its subject on every Cove';

    public function handle(): int
    {
        /** @var array<string, list<string>> $drawings */
        $drawings = require resource_path('content/cove-drawings.php');
        $write = (bool) $this->option('write');
        $changed = 0;
        $refused = 0;

        foreach ($drawings as $key => $slugs) {
            $scene = CoveScene::from($key);

            foreach ([CovePlan::class, DailyPickSet::class] as $model) {
                $rows = $model::query()
                    ->whereIn('slug', $slugs)
                    ->where(fn ($q) => $q->whereNull('scene')->orWhere('scene', '!=', $scene->value))
                    ->get(['id', 'market', 'kind', 'slug', 'scene']);

                foreach ($rows as $row) {
                    if (! in_array($scene, CoveScene::forKind($row->kind), true)) {
                        $this->warn("{$row->market->value}/{$row->slug}: a {$row->kind->value} cannot be drawn as `{$key}`");
                        $refused++;

                        continue;
                    }

                    $this->line(sprintf('%s #%d %s/%s: %s -> %s', class_basename($model), $row->id, $row->market->value, $row->slug, $row->scene?->value ?? '-', $key));
                    $changed++;

                    if ($write) {
                        // Past the model: the page did not change, so neither do its dates.
                        $model::query()->whereKey($row->id)->toBase()->update(['scene' => $scene->value]);
                    }
                }
            }
        }

        if ($write && $changed > 0) {
            foreach (Market::cases() as $market) {
                CoveCaches::forgetMarket($market);
            }
        }

        $this->info(($write ? 'Changed ' : 'Would change ').$changed.', refused '.$refused.'.');

        return self::SUCCESS;
    }
}
