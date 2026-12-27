<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\Market;
use App\Enums\ProductStatus;
use App\Enums\Source;
use App\Jobs\Concerns\RunsOneAtATime;
use App\Models\Product;
use App\Services\Catalogue\OfferRecheck;
use App\Services\Connectors\ConnectorRegistry;
use App\Services\Connectors\RateLimiter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Every night: ask the live shops about the products we put in front of people ourselves,
 * those on a list and those in a Cove.
 *
 * About 6,200 offers on 2026-12-27, out of 4.6 million stored: checking everything daily is not
 * possible within bol's limits, so the rest is checked when somebody opens its page (OfferRecheck).
 *
 * Works in slices of a few minutes and queues the next one from the last offer it reached, so a
 * redeploy loses a slice and not the night, and the batch workers get other jobs in between.
 * See docs/features/offer-freshness.md.
 */
#[Queue('batch')]
class RecheckShownOffers implements ShouldQueue
{
    use Queueable, RunsOneAtATime;

    public int $timeout = 600;

    /** Seconds of asking per slice. */
    private const SLICE = 240;

    /** No slice starts later than this after the first, so the night's work never becomes the day's. */
    private const HOURS = 5;

    /** Checked this recently (by a search, a page, a list alert): skip it tonight. */
    private const RECENT_HOURS = 20;

    /** Silence from this many offers in a row means the shop is down or refusing us, not that they are odd. */
    private const SILENT = 10;

    public function __construct(private readonly int $afterId = 0, private readonly ?int $startedAt = null) {}

    protected function overlapKey(): string
    {
        return 'all';
    }

    public function handle(OfferRecheck $recheck, ConnectorRegistry $registry): void
    {
        $startedAt = $this->startedAt ?? time();

        if (time() - $startedAt > self::HOURS * 3600) {
            Log::warning('Nightly offer recheck ran out of time', ['after_id' => $this->afterId]);

            return;
        }

        $deadline = microtime(true) + self::SLICE;
        $pace = new RateLimiter('offer-recheck:nightly', (float) config('giftcoves.recheck.nightly_per_second', 2.0), 1);
        $sources = array_map(fn (Source $s): string => $s->value, $registry->liveSources());
        $silent = [];
        $lastId = $this->afterId;
        $asked = $answered = 0;
        $changed = [];
        $more = false;

        foreach ($this->offers($sources)->lazyById(200) as $offer) {
            if (microtime(true) >= $deadline) {
                $more = true;

                break;
            }

            $lastId = $offer->id;
            $source = $offer->source->value;

            if (($silent[$source] ?? 0) >= self::SILENT || $recheck->connectorFor($offer) === null) {
                continue;
            }

            $pace->block();
            $asked++;
            $result = $recheck->ask($offer);

            // An offer without a barcode is never answered for by bol and says nothing about bol.
            $silent[$source] = $result === null && $offer->ean !== null ? ($silent[$source] ?? 0) + 1 : 0;
            $answered += $result === null ? 0 : 1;

            if ($result === true) {
                $changed[$offer->market->value][] = (int) $offer->group_id;
            }
        }

        foreach ($changed as $market => $groupIds) {
            $recheck->recompute(Market::from($market), $groupIds);
        }

        Log::info('Nightly offer recheck slice', [
            'asked' => $asked,
            'answered' => $answered,
            'changed' => array_sum(array_map('count', $changed)),
            'silent_sources' => array_keys(array_filter($silent, fn (int $n): bool => $n >= self::SILENT)),
            'more' => $more,
        ]);

        if ($more) {
            // Delayed, so this copy has let go of its lock before the next one asks for it.
            self::dispatch($lastId, $startedAt)->delay(15);
        }
    }

    /**
     * @param  list<string>  $sources
     * @return Builder<Product>
     */
    private function offers(array $sources): Builder
    {
        $recent = now()->subHours(self::RECENT_HOURS);

        return Product::query()
            ->select(['id', 'source', 'external_id', 'ean', 'market', 'group_id', 'currency'])
            ->where('id', '>', $this->afterId)
            ->whereIn('source', $sources)
            ->where('status', ProductStatus::Active->value)
            ->whereIn('group_id', DB::table('wishlist_items')->whereNotNull('group_id')->select('group_id')
                ->union(DB::table('cove_plan_items')->whereNotNull('group_id')->select('group_id'))
                ->union(DB::table('daily_picks')->whereNotNull('group_id')->select('group_id')))
            ->where('last_seen_at', '<', $recent)
            ->whereNotExists(fn ($q) => $q->from('offer_checks')
                ->whereColumn('offer_checks.product_id', 'products.id')
                ->where('checked_at', '>=', $recent));
    }
}
