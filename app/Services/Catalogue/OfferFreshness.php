<?php

declare(strict_types=1);

namespace App\Services\Catalogue;

use App\Enums\Availability;
use App\Enums\ProductStatus;
use App\Enums\Source;
use App\Models\Product;
use App\Support\ChangedRowsUpsert;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * When did a shop last confirm this offer, and is that recent enough to promise it?
 *
 * Only live sources (bol, eBay, Tradedoubler) need the question: their offers are stored when
 * a search finds them and nothing sweeps them afterwards. A feed offer that disappears from its
 * feed is retired by ingestion, so it always counts as confirmed.
 *
 * `products.last_seen_at` alone cannot answer it, because it moves only when an offer CHANGES
 * ({@see ChangedRowsUpsert}). `offer_checks` records the checks that changed nothing;
 * the later of the two is the answer. See docs/features/offer-freshness.md.
 */
final class OfferFreshness
{
    /** Record that a shop just answered for these offers. @param list<int> $productIds */
    public function record(array $productIds): void
    {
        if ($productIds === []) {
            return;
        }

        DB::table('offer_checks')->upsert(
            array_map(fn (int $id): array => ['product_id' => $id, 'checked_at' => now()], array_values(array_unique($productIds))),
            ['product_id'],
            ['checked_at'],
        );
    }

    /**
     * The same for rows just written by OfferUpserter, which knows their keys and not their ids.
     *
     * A check under an hour old is left alone: a popular search returns the same offers over and
     * over, and an hour more or less changes no decision made here.
     *
     * @param  list<array<string, mixed>>  $rows  each with source, market and external_id
     */
    public function recordRows(array $rows): void
    {
        $byShop = [];
        foreach ($rows as $row) {
            $byShop[$row['source'].'|'.$row['market']][] = (string) $row['external_id'];
        }

        foreach ($byShop as $shop => $externalIds) {
            [$source, $market] = explode('|', $shop, 2);
            $marks = implode(',', array_fill(0, count($externalIds), '?'));

            DB::statement(
                "INSERT INTO offer_checks (product_id, checked_at)
                 SELECT id, ? FROM products WHERE source = ? AND market = ? AND external_id IN ({$marks})
                 ON CONFLICT (product_id) DO UPDATE SET checked_at = excluded.checked_at
                 WHERE offer_checks.checked_at < excluded.checked_at - interval '1 hour'",
                [now(), $source, $market, ...$externalIds],
            );
        }
    }

    /**
     * Last confirmation per live offer. Feed offers are absent: the question is not theirs.
     *
     * @param  iterable<Product>  $offers
     * @return array<int, Carbon>
     */
    public function checkedAt(iterable $offers): array
    {
        $dates = [];
        foreach ($offers as $offer) {
            if ($offer->source->isLive()) {
                $dates[$offer->id] = Carbon::parse($offer->last_seen_at);
            }
        }

        if ($dates === []) {
            return [];
        }

        foreach (DB::table('offer_checks')->whereIn('product_id', array_keys($dates))->pluck('checked_at', 'product_id') as $id => $at) {
            $dates[$id] = $dates[$id]->max(Carbon::parse($at));
        }

        return $dates;
    }

    /**
     * The offers nobody confirmed lately, with the day somebody last did.
     *
     * @param  iterable<Product>  $offers
     * @return array<int, Carbon>
     */
    public function unconfirmed(iterable $offers): array
    {
        $cutoff = self::cutoff();

        return array_filter($this->checkedAt($offers), fn (Carbon $at): bool => $at->lt($cutoff));
    }

    /**
     * Which of these products have a buyable offer that was confirmed lately.
     *
     * @param  list<int>  $groupIds
     * @return array<int, true>
     */
    public function confirmedGroups(array $groupIds): array
    {
        if ($groupIds === []) {
            return [];
        }

        $live = array_values(array_map(fn (Source $s) => $s->value, array_filter(Source::cases(), fn (Source $s) => $s->isLive())));

        return DB::table('products')
            ->leftJoin('offer_checks', 'offer_checks.product_id', '=', 'products.id')
            ->whereIn('products.group_id', $groupIds)
            ->where('products.status', ProductStatus::Active->value)
            ->whereIn('products.availability', [Availability::InStock->value, Availability::Preorder->value])
            ->where(fn (Builder $q) => $q
                ->whereNotIn('products.source', $live)
                ->orWhere('products.last_seen_at', '>=', self::cutoff())
                ->orWhere('offer_checks.checked_at', '>=', self::cutoff()))
            ->distinct()
            ->pluck('products.group_id')
            ->mapWithKeys(fn ($id): array => [(int) $id => true])
            ->all();
    }

    private static function cutoff(): Carbon
    {
        return now()->subDays((int) config('giftcoves.recheck.promise_days', 7));
    }
}
