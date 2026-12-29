<?php

declare(strict_types=1);

namespace App\Services\Gift;

use App\Enums\CoveKind;
use App\Enums\Market;
use App\Models\DailyPick;
use App\Models\DailyPickSet;
use App\Models\ProductGroup;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The three pairs of This or that on the home page (docs/features/homepage.md).
 *
 * ## Only products a Cove already holds
 *
 * The game draws at random from the whole catalogue. The front page may not:
 * it is the first thing a stranger sees, so it takes only what a published
 * Daily or gift Cove picked, and never anything erotic.
 *
 * ## The same three for everybody, all day
 *
 * Ordered by a hash of the date and the product, not at random: somebody who
 * sends the page to a friend is talking about the same pairs, and tomorrow
 * there are three new ones.
 */
final class FrontPagePairs
{
    /** Three are played; two are spare, for a pair whose picture the shop took down (HeroPairs). */
    public const PAIRS = 5;

    /** Recent Coves read, per kind: enough for variety, few enough for one small query. */
    private const COVES = 24;

    /** Fewer products than this from the gift Coves, and the Dailies fill up. */
    private const ENOUGH = 24;

    /** Cents. Above it a pair is about money, not about taste. */
    private const MAX_PRICE = 15000;

    /** The dearer one of a pair at most this many times the other. */
    private const MAX_RATIO = 2.5;

    /** Seconds. The ids only; stock is read again with the products. */
    private const TTL = 3600;

    /** @return list<list<ProductGroup>> */
    public function for(Market $market, ?CarbonInterface $day = null): array
    {
        $seed = ($day ?? now())->toDateString();

        $ids = Cache::remember(
            "bc:front-page-pairs:v2:{$market->value}:{$seed}",
            self::TTL,
            fn (): array => $this->pairs($this->candidates($market), $seed),
        );

        $products = ProductGroup::query()
            ->presentable()
            ->whereIn('id', array_merge([], ...$ids))
            ->get(['id', 'market', 'title', 'display_title', 'brand', 'image_url', 'min_price'])
            ->keyBy('id');

        $pairs = [];

        foreach ($ids as [$a, $b]) {
            if ($products->has($a) && $products->has($b)) {
                $pairs[] = [$products[$a], $products[$b]];
            }
        }

        return $pairs;
    }

    /** @return Collection<int, ProductGroup> */
    private function candidates(Market $market): Collection
    {
        // Gift Coves first: their picks were chosen as presents. A Daily may
        // be about irons.
        $gifts = $this->picked($market, [CoveKind::Persona, CoveKind::Occasion]);

        return $gifts->count() >= self::ENOUGH
            ? $gifts
            : $gifts->concat($this->picked($market, [CoveKind::Daily]))->unique('id');
    }

    /**
     * @param  list<CoveKind>  $kinds
     * @return Collection<int, ProductGroup>
     */
    private function picked(Market $market, array $kinds): Collection
    {
        $sets = DailyPickSet::query()
            ->forMarket($market)
            ->published()
            ->whereIn('kind', array_map(fn (CoveKind $kind) => $kind->value, $kinds))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(self::COVES)
            ->pluck('id');

        return SuggestionEngine::withoutAdult(ProductGroup::query())
            ->forMarket($market)
            ->giftable()
            ->presentable()
            ->whereBetween('min_price', [(int) config('giftcoves.gift.min_price'), self::MAX_PRICE])
            ->whereIn('id', DailyPick::query()->whereIn('set_id', $sets)->whereNotNull('group_id')->select('group_id'))
            ->get(['id', 'category', 'min_price'])
            ->toBase();
    }

    /**
     * @param  Collection<int, ProductGroup>  $candidates
     * @return list<array{0: int, 1: int}>
     */
    private function pairs(Collection $candidates, string $seed): array
    {
        $left = $candidates
            ->sortBy(fn (ProductGroup $group) => hash('xxh3', $seed.':'.$group->id))
            ->values()
            ->all();

        $pairs = [];

        while (count($pairs) < self::PAIRS && count($left) >= 2) {
            $first = array_shift($left);

            foreach ($left as $key => $other) {
                // Two irons are no choice between two gifts.
                if ($first->category !== null && $first->category === $other->category) {
                    continue;
                }

                if (max($first->min_price, $other->min_price) > self::MAX_RATIO * min($first->min_price, $other->min_price)) {
                    continue;
                }

                $pairs[] = [$first->id, $other->id];
                unset($left[$key]);
                $left = array_values($left);

                break;
            }
        }

        return $pairs;
    }
}
