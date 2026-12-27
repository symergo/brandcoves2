<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Interest;
use App\Enums\Market;
use App\Enums\Preference;
use App\Enums\ProductStatus;
use App\Models\PriceAlert;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\RestockAlert;
use App\Services\Alerts\AlertEligibility;
use App\Services\Amazon\AmazonMatches;
use App\Services\Catalogue\OfferFreshness;
use App\Services\Catalogue\OfferRecheck;
use App\Services\Catalogue\ProductDescription;
use App\Services\Catalogue\ProductSignals;
use App\Services\Catalogue\ProductTitle;
use App\Services\Catalogue\SimilarInStock;
use App\Services\Gift\GiftLandingLinks;
use App\Services\Images\ImageProxy;
use App\Services\Images\ShopImageSizes;
use App\Services\Seo\Alternates;
use App\Services\Seo\BrandLinker;
use App\Services\Seo\Indexing;
use App\Services\Seo\PageMeta;
use App\Services\Seo\SocialCard;
use App\Services\Seo\StructuredData;
use App\Support\CurrentMarket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProductController extends Controller
{
    /**
     * The `{market}` route parameter is consumed by SetMarket middleware, but
     * the router still passes it positionally — so it has to be accepted here
     * even though CurrentMarket is what the method actually uses.
     */
    public function __invoke(CurrentMarket $current, string $market, string $group, ?string $slug = null): Response|RedirectResponse
    {
        $productGroup = ProductGroup::query()
            ->forMarket($current->get())
            ->find((int) $group);

        if ($productGroup === null) {
            throw new NotFoundHttpException;
        }

        // Merged into another product (GroupMerger): the old id is kept so
        // shared links, bookmarks and indexed URLs land on the product it is
        // now part of. Permanent, so search engines move their signals over.
        if ($productGroup->merged_into_id !== null) {
            $winner = $productGroup->followMerge();

            if ($winner->id !== $productGroup->id) {
                return redirect()->to($current->url("p/{$winner->id}/{$winner->slug}"), 301);
            }
        }

        // The slug is decoration; the id is identity. A stale slug from an old
        // link or a retitled product redirects rather than 404s, so shared and
        // indexed links keep working after an upstream title change.
        if ($slug !== $productGroup->slug) {
            return redirect()->to($current->url("p/{$productGroup->id}/{$productGroup->slug}"), 301);
        }

        /*
         * The Amazon row, asked for by the page's own JavaScript after it is shown
         * (2026-11-23). Only a browser that runs the page asks, so a scraper that
         * fetches the HTML alone queues no Amazon lookup and spends no credit: one
         * fetching thousands of product pages an hour from residential proxies had
         * spent the day's 1,000 lookups by 01:06. Answered here, before the offers
         * and the rest of the page are worked out.
         */
        if ((string) request()->header('X-Inertia-Partial-Data') === 'amazonLink') {
            return Inertia::render('Product', ['amazonLink' => fn (): ?array => $this->amazonLink($productGroup, $current)]);
        }

        /*
         * Is it still for sale, and at this price? Asked by the page's own JavaScript after it is
         * shown, for the same reason as the Amazon row above: the page never waits for a shop, and
         * something that only fetches the HTML causes no request to one. See
         * docs/features/offer-freshness.md.
         */
        if ((string) request()->header('X-Inertia-Partial-Data') === 'liveCheck') {
            return Inertia::render('Product', ['liveCheck' => fn (): ?array => $this->liveCheck($productGroup, $current)]);
        }

        $offers = $this->offers($productGroup);
        $unconfirmed = app(OfferFreshness::class)->unconfirmed($offers);

        $this->seo($productGroup, $offers->all(), $unconfirmed, $current);

        return Inertia::render('Product', [
            'product' => [
                'id' => $productGroup->id,
                /*
                 * The cleaned heading, not the stored title.
                 *
                 * `product_groups.title` is whichever cheapest in-stock offer
                 * won the last regrouping, so it arrives shouting, or missing
                 * its own brand, or both — 18,593 and 38,495 rows respectively
                 * on production. The stored string stays as the feed sent it,
                 * because search indexing and the slug want the merchant's own
                 * words; only what a person reads is cleaned.
                 */
                'title' => $productGroup->heading(),
                // The heading the page shows: a written display title, or the
                // feed title cut to what the product is. `title` stays the
                // full one, printed small under it and used for the tab.
                'shortTitle' => $productGroup->shortHeading(),
                'brand' => $productGroup->brand,
                /*
                 * Null when the brand has no page of its own — which is most of
                 * them, since `pageworthy()` wants three products. Resolved
                 * through BrandLinker rather than slugified here, so the link
                 * cannot point at a 404 or at a slug the nightly refresh has
                 * since rewritten.
                 */
                'brandUrl' => app(BrandLinker::class)->url($productGroup->brand, $current->get()),
                'image' => $productGroup->image_url,
                // The resized WebP copies (srcset) of the same picture, or null
                // for the shop's URL as it is. docs/features/image-proxy.md.
                'imageToken' => app(ImageProxy::class)->token($productGroup->image_url),
                // The shop's own picture per width, for the srcset while the proxy is
                // off (ShopImageSizes, 2026-10-25). Null where the server takes no size.
                'imageSizes' => ShopImageSizes::for($productGroup->image_url),
                'category' => $productGroup->category,
                ...$this->figures($productGroup),
                'identityKind' => $productGroup->identity_kind?->value,
                // Only shown when it is a real barcode — the title-fallback key
                // is an internal string and would mean nothing to a shopper.
                'ean' => $productGroup->identity_kind?->value === 'ean' ? $productGroup->identity_key : null,
            ],
            'offers' => $this->presentOffers($offers, $unconfirmed),

            // What the product is a gift for and which way its taste goes, as
            // an editor tagged it (owner, 2026-09-30: show them on the page).
            'giftTags' => $this->giftTags($productGroup, $current),

            /*
             * The long description, quoted from whichever shop supplies the
             * fullest one.
             *
             * Read from the offers already loaded above — `products
             * .description` has been ingested and search-weighted all along and
             * was simply never rendered. No extra query, and no fetch: see
             * ProductDescription for why a live call to bol at render time is
             * the wrong shape for the most-crawled page on the site.
             */
            'description' => ProductDescription::pick($offers, $productGroup->title, $current->get()->language())?->toArray(),

            // People and Coves around the product: saved by, found in, where
            // next. See ProductSignals and docs/features/product-signals.md.
            'signals' => app(ProductSignals::class)->for($productGroup, $current),
            'alert' => $this->alertState($productGroup),

            /*
             * "Bekijk op Amazon" (2026-11-23): the same product on Amazon, by its
             * matched ASIN, shown among the offers without a price. Deferred: the
             * browser asks for it after the page is shown (see the top of this
             * method), and that request is what queues an unmatched barcode
             * (docs/features/amazon-links.md). Only for a barcode on a market with
             * an Amazon storefront, so other pages make no follow-up request.
             */
            'amazonLink' => $productGroup->identity_kind?->value === 'ean' && app(AmazonMatches::class)->storefront($current->get()) !== null
                ? Inertia::defer(fn (): ?array => $this->amazonLink($productGroup, $current), 'amazonLink')
                : null,

            // Only where there is something to ask or something else to suggest, so other pages
            // make no follow-up request. A group of its own: a slow shop must not hold up Amazon's row.
            'liveCheck' => app(OfferRecheck::class)->isDue($offers) || $this->isSoldOut($offers)
                ? Inertia::defer(fn (): ?array => $this->liveCheck($productGroup, $current), 'liveCheck')
                : null,
        ]);
    }

    /** @return Collection<int, Product> the active offers, buyable and cheapest first */
    private function offers(ProductGroup $group): Collection
    {
        return $group->offers()
            ->with('merchant')
            ->where('status', ProductStatus::Active->value)
            ->orderByRaw("(availability = 'in_stock') DESC")
            ->orderByRaw('price ASC NULLS LAST')
            ->orderBy('id')
            ->get();
    }

    /**
     * What a check can change about the product itself.
     *
     * @return array<string, mixed>
     */
    private function figures(ProductGroup $group): array
    {
        return [
            'minPrice' => $group->min_price,
            'maxPrice' => $group->max_price,
            'previousPrice' => $group->previous_price,
            'discountPercent' => $group->discountPercent(),
            'inStock' => $group->in_stock,
            'merchantCount' => $group->merchant_count,
        ];
    }

    /** @param Collection<int, Product> $offers */
    private function isSoldOut(Collection $offers): bool
    {
        return ! $offers->contains(fn (Product $offer): bool => $offer->availability->isBuyable());
    }

    /**
     * Ask the live shops about this product and send what the page should now show.
     *
     * @return array{product: array<string, mixed>, offers: list<array<string, mixed>>, similar: list<array<string, mixed>>}|null
     */
    private function liveCheck(ProductGroup $group, CurrentMarket $current): ?array
    {
        app(OfferRecheck::class)->forPage($group, request()->userAgent(), request()->ip());

        $group->refresh();
        $offers = $this->offers($group);

        return [
            'product' => $this->figures($group),
            'offers' => $this->presentOffers($offers, app(OfferFreshness::class)->unconfirmed($offers)),
            'similar' => $this->isSoldOut($offers) ? app(SimilarInStock::class)->for($group, $current) : [],
        ];
    }

    /**
     * The Amazon row for this product, queuing its match when it has none yet.
     *
     * @return array{url: string, host: string, icon: string, title: string}|null
     */
    private function amazonLink(ProductGroup $group, CurrentMarket $current): ?array
    {
        $matches = app(AmazonMatches::class);
        $matches->queueMissing($current->get(), [$group], request()->userAgent());

        return $matches->offer($current->get(), $group);
    }

    /**
     * Whether this product can carry an alert, and whether it already does.
     *
     * `excluded` is sent so the button can say which shops are *not* watched.
     * Silently narrowing what "alert me when it drops" means would be a lie the
     * shopper only discovers when a drop passes them by.
     *
     * @return array<string, mixed>
     */
    private function alertState(ProductGroup $group): array
    {
        $eligibility = app(AlertEligibility::class);
        $user = request()->user();

        return [
            'eligible' => $eligibility->isEligible($group),
            'excluded' => $eligibility->excludedSources($group),
            'requiresAccount' => $user === null,
            'price' => $user !== null && PriceAlert::query()
                ->where('group_id', $group->id)
                ->where('user_id', $user->id)
                ->exists(),
            'restock' => $user !== null && RestockAlert::query()
                ->where('group_id', $group->id)
                ->where('user_id', $user->id)
                ->exists(),
        ];
    }

    /**
     * Page metadata and structured data.
     *
     * The description leads with the price and the seller count because that is
     * both what we uniquely know and what earns the click from a listing.
     *
     * @param  list<Product>  $offers
     * @param  array<int, Carbon>  $unconfirmed  from OfferFreshness
     */
    private function seo(ProductGroup $group, array $offers, array $unconfirmed, CurrentMarket $current): void
    {
        $market = $current->get();
        $url = url($current->url("p/{$group->id}/{$group->slug}"));

        $heading = $group->heading();

        /*
         * Three shapes, because two of them lead with the price and there is
         * not always one.
         *
         * `seo_single` used to be the fallback for both "one seller" and "no
         * price", and it interpolated an empty string into the price slot —
         * "Foo from , with the price history" shipped on every unpriced group.
         * Leading with the price is deliberate: PageMeta truncates at 155 and
         * `:title` can be 250 characters on its own, so a description that
         * opened with the title lost the only number worth reading.
         */
        $description = match (true) {
            $group->min_price !== null && $group->merchant_count > 1 => __('site.product.seo_compare', [
                'title' => $heading,
                'price' => $this->money($group->min_price, $market),
                'count' => $group->merchant_count,
            ]),
            $group->min_price !== null => __('site.product.seo_single', [
                'title' => $heading,
                'price' => $this->money($group->min_price, $market),
            ]),
            default => __('site.product.seo_unpriced', ['title' => $heading]),
        };

        $meta = app(PageMeta::class);

        $meta->set(
            // The listing title, not the heading and not the stored string: cut
            // to what a search result shows, and carrying the shop count. See
            // App\Services\Catalogue\ProductTitle.
            title: ProductTitle::listing($group),
            description: $description,
            /*
             * Our card, not the merchant's photograph.
             *
             * A photo says nothing about the offer, arrives in whatever shape
             * the feed happened to store, and raises a per-source question we
             * would rather not answer one source at a time — an Amazon-sourced
             * group may not have its imagery reused at all (invariant 6). The
             * rendered card carries the title, the shop count and the price,
             * which is the part worth putting in a timeline.
             */
            image: SocialCard::versioned(url($current->url("og/p/{$group->id}.png"))),
            canonical: $url,
            /*
             * A product nobody stocks is a thin page; keep it out of the index
             * but keep following its links.
             *
             * "Nobody stocks" means no *buyable* offer, not no offer row. The
             * list above is every active row, out-of-stock included, so a
             * group whose shops had all sold out still rendered `index` with
             * no price on the page and no AggregateOffer in its markup — the
             * soft-404 shape the sitemap's `presentable()` filter exists to
             * keep crawlers away from, reached by the front door instead.
             */
            // Indexable whether or not an offer is buyable today (owner's
            // decision, 2026-09-12); a product that comes back in stock is
            // then already known to the index. One exception since
            // 2026-11-15, the English market: App\Services\Seo\Indexing.
            robots: $robots = Indexing::product($group, $offers),
        );

        // From the row in hand, not from the path: resolving by path re-fetches
        // this group before finding its siblings. One query instead of two, on
        // the page a crawler asks for most.
        // A page that asks to be left out of the index claims no twins either.
        $meta->setAlternates(
            $robots === null
                ? app(Alternates::class)->forProducts([$group->id => $group->identity_key])[$group->id] ?? []
                : [],
        );

        $meta->addJsonLd(StructuredData::product($group, $offers, $market, $url, $unconfirmed));
        $meta->addJsonLd(StructuredData::breadcrumbs([
            ['name' => 'GiftCoves', 'url' => url($current->url())],
            ['name' => __('site.search.title'), 'url' => url($current->url('search'))],
            ['name' => $heading, 'url' => $url],
        ]));
    }

    private function money(int $cents, Market $market): string
    {
        return Number::currency($cents / 100, $market->currency(), $market->hrefLang());
    }

    /**
     * Every shop selling this product, cheapest first.
     *
     * This table is the product. Everything else on the page exists to give it
     * context.
     *
     * @param  Collection<int, Product>  $offers
     * @return list<array<string, mixed>>
     */
    /**
     * The product's interests and taste poles, in the visitor's language.
     *
     * Only an editor's tags (`gift_tags`), not the crowd's: a label printed on
     * the page is a statement about the product, and the crowd's signal is too
     * noisy for that. Each one opens Find a gift with that answer filled in
     * (`/gift?interest=` or `?vibe=`), so a click is a gift search (owner,
     * 2026-09-30) rather than a word search.
     *
     * @return array{interests: list<array{value: string, label: string, url: string}>, vibes: list<array{value: string, label: string, url: string}>}
     */
    private function giftTags(ProductGroup $group, CurrentMarket $current): array
    {
        $interests = [];
        $vibes = [];

        foreach ($group->giftTags() as $tag) {
            [$kind, $value] = array_pad(explode(':', $tag, 2), 2, '');

            if ($kind === 'interest' && ($interest = Interest::tryFrom($value)) !== null) {
                $interests[] = [
                    'value' => $interest->value,
                    'label' => $interest->label(),
                    'url' => $current->url('gift').'?interest='.$interest->value,
                ];
            }

            if ($kind === 'preference' && ($pole = Preference::tryFrom($value)) !== null) {
                $vibes[] = ['value' => $pole->value, 'label' => $pole->label(), 'url' => $current->url('gift').'?vibe='.$pole->value];
            }
        }

        return [
            'interests' => $interests,
            'vibes' => $vibes,
            // The gift landing pages it belongs on, from the same editor's tags (2026-11-24).
            'pages' => $interests === [] ? [] : app(GiftLandingLinks::class)->forProduct($current->get(), $group->giftTags()),
        ];
    }

    /** @param array<int, Carbon> $unconfirmed from OfferFreshness */
    private function presentOffers(Collection $offers, array $unconfirmed): array
    {
        return $offers
            ->map(fn (Product $offer) => [
                'id' => $offer->id,
                'merchant' => $offer->merchant?->displayName() ?? $offer->source->label(),
                'merchantLogo' => $offer->merchant?->faviconUrl(),
                'price' => $offer->price,
                'currency' => $offer->currency,
                'availability' => $offer->availability->value,
                'isBuyable' => $offer->availability->isBuyable(),
                // The day a shop last confirmed it, when that is too long ago to say "in stock".
                'checkedOn' => isset($unconfirmed[$offer->id]) ? $unconfirmed[$offer->id]->locale(app()->getLocale())->isoFormat('LL') : null,
                'title' => $offer->title,
                // Our redirector for most sources; a direct anchor where the
                // programme requires an unobscured link (Amazon). Null when the
                // stored URL is unsafe, so the view renders no link at all.
                'url' => $offer->outboundUrl(),
                'direct' => $offer->source->requiresDirectLink(),
                // Direct links bypass the redirector, so the click is reported
                // by the browser instead.
                'beacon' => $offer->source->requiresDirectLink()
                    ? route('click.beacon', ['market' => $offer->market->value])
                    : null,
                // Amazon requires an "as of" note: the price may have moved
                // since it was fetched.
                'needsPriceTimestamp' => $offer->source->requiresPriceTimestamp(),
            ])
            ->filter(fn (array $offer) => $offer['url'] !== null)
            ->values()
            ->all();
    }

    /*
     * The 90-day price chart used to be built here.
     *
     * Removed from the product page on request. `price_history` itself went
     * later (2026-09-12): an offer now carries `first_price`, `price` and
     * `previous_price` on its own row instead of a table of daily samples, and
     * the group's discount reference reads `previous_price` directly rather
     * than a 30-day median. What is gone is the chart and the per-page query
     * behind it, which fetched ninety rows for every render of the
     * most-crawled page type on the site.
     *
     * The compliance rule the chart carried has not gone anywhere. Sources that
     * disallow price tracking are still filtered where the discount reference is
     * computed, in `ProductGrouper::recomputeAggregates()` — one gate covering
     * every reader of `previous_price` instead of one covering the chart alone.
     * See docs/features/amazon-compliance.md.
     */
}
