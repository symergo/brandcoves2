<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CoveKind;
use App\Enums\RecipientType;
use App\Models\DailyPick;
use App\Models\DailyPickSet;
use App\Models\Wishlist;
use App\Services\Gift\FrontPagePairs;
use App\Services\Gift\TasteCards;
use App\Services\Guides\CoveMarkup;
use App\Services\Search\AmazonEvent;
use App\Services\Seo\PageMeta;
use App\Services\Social\MyPeople;
use App\Support\CurrentMarket;
use App\Support\Owner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /** How many of each the band shows; the rest is one click away on its own page. */
    private const MINE_SHOWN = 6;

    /**
     * Six rows beside the Daily card, about its height; three of them Dailies
     * (owner, 2026-11-07: "mix the latest 3 daily coves with the latest 3
     * other coves").
     */
    private const LATEST_SHOWN = 6;

    private const LATEST_DAILIES = 3;

    public function __invoke(Request $request, CurrentMarket $current, MyPeople $people): Response
    {
        /*
         * No catalogue counters.
         *
         * They were scaffolding — three COUNT(*) queries per homepage request,
         * on the largest table we have, to render a stat row that told a
         * shopper how big our warehouse is. Removed with the section that
         * displayed them; see the note in `Home.tsx`.
         */
        /*
         * The home page had no PageMeta at all, so it shipped with no meta
         * description and no og:title — the one page most likely to be linked
         * from outside was the one whose social card had no words on it.
         */
        app(PageMeta::class)->set(
            title: __('site.home.title'),
            description: __('site.home.seo_description'),
            canonical: url($current->url()),
        )->social(
            // A shared link says what the front page says (2026-10-04):
            // "GiftCoves - het sociale cadeaunetwerk", which is what the
            // default card beside it shows, and the hero's subtitle. The
            // search listing above keeps its keywords.
            title: __('site.og.default_title'),
            description: __('site.home.hero_subtitle'),
        );

        return Inertia::render('Home', [
            /*
             * Today's Cove, on the front page.
             *
             * The thing that makes someone come back tomorrow should not be one
             * click deep. A visitor who lands on the home page and sees a dated
             * edition with real finds learns that this site changes; one who
             * sees a search box learns it is a search engine.
             */
            'today' => $today = $this->today($current),

            /*
             * The newest Coves we wrote (owner, 2026-11-07: "put the latest
             * coves on the frontpage"): the three Dailies before today's and
             * the three newest other Coves (guides, advice, gift ideas, shop
             * and brand pages), mixed newest first. Today's Daily is the card
             * beside the list. This brings back a list of Coves, which the
             * 2026-09-29 redesign had swapped for one card per kind; that was
             * a random shelf, this one is what changed lately, so a returning
             * visitor sees something new and a crawler finds new pages from
             * the front page.
             */
            'latest' => $this->latest($current, $today['date'] ?? null),

            /*
             * Yours, when you are signed in (owner, 2026-11-07): the Coves you
             * changed last and your people, nearest date first. Null for a
             * visitor, which is also what keeps this page in the anonymous page
             * cache: that cache only serves requests nobody is signed in to, so
             * a personal answer never reaches somebody else.
             */
            'mine' => $this->mine($request, $current, $people),

            /*
             * Three pairs of This or that to play in the hero (2026-12-29),
             * the same for everybody that day; see FrontPagePairs.
             */
            'pairs' => app(TasteCards::class)->rounds(app(FrontPagePairs::class)->for($current->get())),

            // Who a gift can be for, as Find a gift asks it.
            'relationships' => RecipientType::options(),

            // Absolute, for the share buttons: a page rendered on the server
            // has no window to read the host from.
            'origin' => url($current->url()),

            // An Amazon sales event under the hero while it runs (AmazonEvent).
            'amazonEvent' => AmazonEvent::current($current->get()),

            /*
             * The vouchers, featured (owner, 2026-12-26: "put the voucher
             * feature on homepage"). Null on a market that has no vouchers
             * yet, so the band never links to a 404.
             */
            'vouchers' => in_array($current->get()->value, (array) config('giftcoves.vouchers.markets'), true)
                ? ['url' => $current->url('vouchers'), 'make' => $current->url('vouchers/new')]
                : null,

            /*
             * No list wizard since the 2026-09-26 redesign. It was mounted here
             * on 2026-09-13; the new page asks one thing (Create a Cove) and
             * the wizard is where that button leads, on My Coves.
             */

            /*
             * No lists of Coves since 2026-09-29: the band is one card per kind
             * of Cove, drawn by the page from its own links (owner). The random
             * shelf ('coves') and the newest Community Coves ('collected') went
             * with the lists they fed.
             */
        ]);
    }

    /**
     * Your own Coves, last changed first, and your people.
     *
     * Only lists you own: a list somebody shared with you is on Mijn Coves,
     * where it is marked as theirs. The people are My people's rows, in its
     * order (nearest birthday or occasion first), so the two pages agree.
     *
     * @return array{coves: list<array<string, mixed>>, people: list<array<string, mixed>>}|null
     */
    private function mine(Request $request, CurrentMarket $current, MyPeople $people): ?array
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        $owner = Owner::fromRequest($request);
        $language = $current->get()->language();

        /*
         * Whatever market they were made in (2026-11-15). This filtered on the
         * market of the page until then, so somebody whose lists were made on
         * /nl-nl saw an empty band on /be-nl while My Coves listed them all. A
         * list belongs to a person, not to a market (docs/features/wishlists.md).
         */
        $coves = $owner->scope(Wishlist::query())
            ->with(['items' => fn ($q) => $q->whereNotNull('snapshot_image_url')->latest('created_at')->limit(4)])
            ->withCount('items')
            ->latest('updated_at')
            ->limit(self::MINE_SHOWN)
            ->get()
            ->map(fn (Wishlist $list) => [
                'id' => $list->id,
                'title' => $list->displayTitle($language),
                'kind' => $list->kind->value,
                'count' => $list->items_count,
                'covers' => $list->items->pluck('snapshot_image_url')->all(),
                'url' => $current->url("lists/{$list->id}"),
            ])
            ->values()
            ->all();

        return [
            'coves' => $coves,
            'people' => array_slice($people->for($user, $current), 0, self::MINE_SHOWN),
        ];
    }

    /**
     * The newest published Coves other than the Daily, with a picture each.
     *
     * The picture is the first product on the Cove when it has one, else the
     * drawing (`scene`) an advice article carries, else none and the card shows
     * its kind's icon. One query for the Coves and one for their first picks.
     *
     * @return list<array<string, mixed>>
     */
    private function latest(CurrentMarket $current, ?string $todayDate): array
    {
        $market = $current->get();
        $picks = ['picks' => fn ($q) => $q->orderBy('rank')->with('group:id,image_url,in_stock')];
        $columns = ['id', 'kind', 'slug', 'drop_date', 'theme_title', 'theme_blurb', 'scene', 'published_at'];

        /*
         * The three Dailies before today's: today's own is the card beside
         * this list, and showing it twice would spend a row on a repeat.
         */
        $dailies = DailyPickSet::query()
            ->forMarket($market)
            ->daily()
            ->published()
            ->whereNotNull('slug')
            ->when($todayDate !== null, fn ($q) => $q->where('drop_date', '<', $todayDate))
            ->with($picks)
            ->orderByDesc('drop_date')
            ->limit(self::LATEST_DAILIES)
            ->get($columns);

        $others = DailyPickSet::query()
            ->forMarket($market)
            ->published()
            ->where('kind', '!=', CoveKind::Daily->value)
            ->whereNotNull('slug')
            ->with($picks)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(self::LATEST_SHOWN - $dailies->count())
            ->get($columns);

        /*
         * Mixed by date, newest first: a Daily by the day it is for, anything
         * else by when it went live. Short of Dailies (a new market), the
         * other kinds fill the six; the reverse is not needed, a market with
         * Dailies has had other Coves for longer.
         */
        return $dailies->concat($others)
            ->sortByDesc(fn (DailyPickSet $cove) => $cove->kind === CoveKind::Daily
                ? $cove->drop_date?->endOfDay()->getTimestamp()
                : $cove->published_at?->getTimestamp())
            ->map(function (DailyPickSet $cove) use ($current, $market): array {
                $image = $cove->picks
                    ->first(fn (DailyPick $pick) => $pick->group?->image_url !== null && $pick->group->in_stock)
                    ?->group->image_url;

                return [
                    'id' => $cove->id,
                    'kind' => match (true) {
                        $cove->kind === CoveKind::Daily => 'daily',
                        $cove->kind->isGiftColumn() => 'gift',
                        $cove->kind === CoveKind::Shop, $cove->kind === CoveKind::Brand => 'brand',
                        default => 'guide',
                    },
                    'title' => $cove->theme_title,
                    'intro' => app(CoveMarkup::class)->plain((string) $cove->theme_blurb),
                    'image' => $image,
                    'scene' => $image === null ? $cove->scene?->value : null,
                    'url' => $current->url($cove->kind->path((string) $cove->slug, $market)),
                ];
            })
            ->values()
            ->all();
    }

    /** @return array<string, mixed>|null */
    private function today(CurrentMarket $current): ?array
    {
        $edition = DailyPickSet::query()
            ->forMarket($current->get())
            // daily(), and not for tidiness: a persona has no drop date, and
            // Postgres sorts DESC with NULLS FIRST — so without this the newest
            // gift persona is served as today's edition, on the front page.
            ->daily()
            ->published()
            ->with(['picks.group'])
            ->orderByDesc('drop_date')
            ->first();

        if ($edition === null) {
            return null;
        }

        return [
            'theme' => $edition->theme_title,
            'blurb' => $edition->theme_blurb,
            'date' => $edition->drop_date->toDateString(),
            'label' => $edition->drop_date->format('j M'),
            'url' => $current->get()->covePath(),
            // A few, not all: the front page is an invitation to the edition,
            // not a copy of it.
            'finds' => $edition->picks
                // In stock, like everywhere else: the front page is the first
                // thing a visitor sees, and an unbuyable product is a worse
                // first impression than one fewer card.
                ->filter(fn (DailyPick $pick) => $pick->group !== null && $pick->group->in_stock)
                ->take(4)
                ->map(fn (DailyPick $pick) => [
                    'id' => $pick->group->id,
                    'title' => $pick->group->displayTitle(),
                    'image' => $pick->group->image_url,
                    'price' => $pick->group->min_price,
                    'url' => $current->url("p/{$pick->group->id}/{$pick->group->slug}"),
                ])
                ->values()
                ->all(),
        ];
    }
}
