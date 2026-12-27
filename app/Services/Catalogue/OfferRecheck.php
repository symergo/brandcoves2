<?php

declare(strict_types=1);

namespace App\Services\Catalogue;

use App\Enums\Market;
use App\Enums\ProductStatus;
use App\Enums\Source;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Services\Connectors\ConnectorRegistry;
use App\Services\Connectors\LiveConnector;
use App\Services\Connectors\Offer;
use App\Services\Connectors\RateLimiter;
use App\Services\Identity\Gtin;
use App\Services\Identity\IdentityResolver;
use App\Services\Ingestion\OfferUpserter;
use App\Services\Ingestion\ProductGrouper;
use App\Support\Crawlers;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter as VisitorLimiter;
use Throwable;

/**
 * Ask the shop what an offer we already hold costs now, and whether it is still for sale.
 *
 * Writes the price and the stock (and a barcode where there was none) and nothing else, unlike {@see OfferUpserter}. A shop's answer about
 * one product carries less than the search that found it: no brand (search fills it in from the
 * catalogue) and another picture size. Writing all of it would blank brands and swap pictures on every
 * check. The narrow write also leaves the stored search text alone.
 *
 * "No answer" is never "gone": the row then stays as it was. See docs/features/offer-freshness.md.
 */
class OfferRecheck
{
    /** Offers asked about for one page view: a product rarely has more than one live shop. */
    private const PER_PAGE = 3;

    /** Seconds after which a shop counts as slow, and how long pages then stop asking it. */
    private const SLOW_SECONDS = 4.0;

    private const PAUSE_SECONDS = 60;

    /** How soon an offer whose shop did not answer may be asked about again by a page. */
    private const RETRY_SECONDS = 900;

    /** Checks one visitor's address may cause per minute. */
    private const PER_VISITOR = 30;

    public function __construct(
        private readonly ConnectorRegistry $registry,
        private readonly OfferFreshness $freshness,
        private readonly ProductGrouper $grouper,
    ) {}

    /** The connector that can be asked about this offer now, or null. */
    public function connectorFor(Product $offer): ?LiveConnector
    {
        $connector = $offer->source->isLive() ? $this->registry->live($offer->source) : null;

        return $connector !== null && $connector->supports($offer->market) && ! $connector->isCoolingDown() ? $connector : null;
    }

    /**
     * Ask, and store the answer.
     *
     * @return bool|null null when the shop gave no answer, otherwise whether price or stock changed.
     *                   The caller recomputes the product group, so a batch can do that once.
     */
    public function ask(Product $offer): ?bool
    {
        $connector = $this->connectorFor($offer);

        if ($connector === null) {
            return null;
        }

        try {
            $answer = $connector->refresh($offer->external_id, $offer->ean, $offer->market);
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        // Another currency is another marketplace's price, not this offer's.
        if ($answer === null || ($answer->price !== null && $answer->currency !== $offer->currency)) {
            return null;
        }

        $this->freshness->record([$offer->id]);
        $this->learnBarcode($offer, $answer);

        /*
         * The WHERE makes "nothing changed" no write at all. The two price dates follow the
         * same rule as OfferUpserter: they move only when the price does.
         */
        return DB::update(
            'UPDATE products SET
                previous_price = CASE WHEN price IS DISTINCT FROM ?::int THEN price ELSE previous_price END,
                price_changed_at = CASE WHEN price IS DISTINCT FROM ?::int THEN ?::timestamptz ELSE price_changed_at END,
                first_price = COALESCE(first_price, ?::int),
                price = ?::int, reference_price = ?::int, availability = ?,
                last_seen_at = ?, updated_at = ?
             WHERE id = ? AND (price, reference_price, availability) IS DISTINCT FROM (?::int, ?::int, ?::varchar)',
            [
                $answer->price, $answer->price, now(), $answer->price,
                $answer->price, $answer->referencePrice, $answer->availability->value,
                now(), now(),
                $offer->id, $answer->price, $answer->referencePrice, $answer->availability->value,
            ],
        ) > 0;
    }

    /**
     * A barcode the stored offer lacked. eBay's search leaves it out and its item detail has it; with
     * it the next grouping joins the listing to the same product at other shops. Only ever filled in:
     * a barcode we have is the product's identity and is not replaced from here.
     */
    private function learnBarcode(Product $offer, Offer $answer): void
    {
        $ean = $offer->ean === null ? Gtin::normalise($answer->ean) : null;
        $identity = $ean === null ? null : IdentityResolver::resolve($ean, null, $answer->title);

        if ($identity !== null) {
            DB::table('products')->where('id', $offer->id)->whereNull('ean')->update([
                'ean' => $ean,
                'identity_key' => $identity->key,
                'identity_kind' => $identity->kind->value,
            ]);
        }
    }

    /** @param list<int> $groupIds */
    public function recompute(Market $market, array $groupIds): void
    {
        $this->grouper->recomputeGroups($market, $groupIds);
    }

    /**
     * The check a visitor's browser asks for once the page is shown.
     *
     * @return bool whether anything on the page changed
     */
    public function forPage(ProductGroup $group, ?string $userAgent, ?string $ip): bool
    {
        if (! config('giftcoves.recheck.on_page') || Crawlers::looksLikeOne($userAgent)) {
            return false;
        }

        $changed = false;

        foreach ($this->due($group) as $offer) {
            if ($this->connectorFor($offer) === null || Cache::has($this->pauseKey($offer->source))) {
                continue;
            }

            if (VisitorLimiter::tooManyAttempts($visitor = 'offer-recheck:'.$ip, self::PER_VISITOR) || ! $this->pageBudget()->attempt()) {
                break;
            }

            // add() and not put(): of two people opening the page at once, one asks.
            if (! Cache::add($asked = 'offer-recheck:asked:'.$offer->id, true, $this->pageSeconds())) {
                continue;
            }

            VisitorLimiter::hit($visitor);

            $started = microtime(true);
            $answer = $this->ask($offer);

            // A shop that is down takes its full timeout per page, each holding a web worker. Leave it alone a while.
            if (microtime(true) - $started > self::SLOW_SECONDS) {
                Cache::put($this->pauseKey($offer->source), true, self::PAUSE_SECONDS);
            }

            if ($answer === null) {
                Cache::put($asked, true, self::RETRY_SECONDS);
            }

            $changed = $changed || $answer === true;
        }

        if ($changed) {
            $this->recompute($group->market, [$group->id]);
        }

        return $changed;
    }

    /**
     * Whether a page has an offer worth asking about, so other pages send no second request.
     *
     * @param  iterable<Product>  $offers
     */
    public function isDue(iterable $offers): bool
    {
        if (! config('giftcoves.recheck.on_page')) {
            return false;
        }

        $since = now()->subSeconds($this->pageSeconds());

        foreach ($this->freshness->checkedAt($offers) as $at) {
            if ($at->lt($since)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<Product> */
    private function due(ProductGroup $group): array
    {
        $offers = $group->offers()->where('status', ProductStatus::Active->value)
            ->orderByRaw("(availability = 'in_stock') DESC")->orderByRaw('price ASC NULLS LAST')->orderBy('id')
            ->get();

        $since = now()->subSeconds($this->pageSeconds());
        $old = array_filter($this->freshness->checkedAt($offers), fn ($at): bool => $at->lt($since));

        return $offers->filter(fn (Product $o): bool => isset($old[$o->id]))->take(self::PER_PAGE)->values()->all();
    }

    private function pageSeconds(): int
    {
        return 3600 * (int) config('giftcoves.recheck.page_after_hours', 6);
    }

    /** All pages together, so a scraper that runs JavaScript cannot use up a shop's allowance. */
    private function pageBudget(): RateLimiter
    {
        return new RateLimiter('offer-recheck:pages', (float) config('giftcoves.recheck.page_per_second', 2.0), 4);
    }

    private function pauseKey(Source $source): string
    {
        return 'offer-recheck:pause:'.$source->value;
    }
}
