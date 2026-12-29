<?php

declare(strict_types=1);

namespace App\Services\Gift;

use App\Enums\Interest;
use App\Enums\Preference;
use App\Models\ProductGroup;
use App\Services\Charts\ChartDemand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Retrieve → filter → score → diversify → explain.
 *
 * One pipeline, two audiences. The brief may describe another person (the Gift
 * Whisperer) or the person holding the keyboard (building your own list), and
 * everything here is identical for both except the weights — which live in a
 * {@see SuggestionProfile} rather than in this class for that reason.
 *
 * The brief may also carry a typed query, in which case this is a *search
 * driven by a brief*: the angle queries and the person's own words retrieve
 * together, and the budget and `avoid` filters bind to both. That is what stops
 * "no alcohol" holding on the suggestions page and quietly not holding the
 * moment somebody uses the search box.
 *
 * Eight suggestions out of a catalogue of tens of thousands, in under 100 ms, on
 * a request that must never cost an AI call. Everything expensive or
 * non-deterministic happened earlier: giftability was classified after the last
 * ingest, and the interest → query map was widened overnight. This class is
 * pure retrieval and arithmetic.
 *
 * ## The stage that matters most is the last one
 *
 * Without diversification the top four are near-duplicates, because whatever
 * scores well scores well *for the same reasons* — four Bluetooth speakers at
 * four price points is a worse answer than a speaker, a cookbook, a plant pot
 * and a board game, even though the four speakers score higher individually.
 * Maximal Marginal Relevance is what turns a ranked list into a set of
 * suggestions. See {@see diversify()}.
 */
class SuggestionEngine
{
    /**
     * How many candidates to score.
     *
     * Enough that MMR has real choices to make; small enough that scoring stays
     * in the noise. Below roughly 150 the diversification stage runs out of
     * distinct categories to reach for and starts returning the duplicates it
     * exists to prevent.
     */
    private const CANDIDATE_POOL = 300;

    /** Matching offers read by the text search per pool; see pool(). */
    private const TEXT_CAP = 20000;

    /** Inferred (auto-tagged) candidates read per pool; see pool(). */
    private const INFERRED_CAP = 3000;

    /**
     * Erotic categories and titles, kept out of every brief that does not ask for `adult`
     * (2026-11-24, see pool()). Case-insensitive POSIX regexes, in the four languages the
     * feeds use. "Sexy" alone is not on the list (Sexy Hair is a hair care brand), nor "lubricant" (bike-chain
     * oil) or "anaal" (part of "kanaal").
     */
    private const ADULT_CATEGORY = 'vibrator|dildo|masturbat|sex ?toy|seks|penispomp|erotisch|erotiek|érotique|erotic|bondage|fetish|bdsm|strap-?on|cockring|penisring|glijmiddel|koppelspeelgoed|plug anal|anal plug';

    /**
     * Categories nobody under 18 is given (2026-11-25, tagging review): televisions and
     * projectors, knives, power tools, motorcycle gear, alcohol and bar glasses, network
     * and security gear, large appliances, lingerie, tobacco. From production's own
     * category names; ADULTS_ONLY_EXCEPT spares the toy versions ("Speelgoedgereedschapsset",
     * "Speelgoedwapen"). Like the adult filter, a category and not a tag, so it holds for
     * the products nobody has judged.
     */
    private const ADULTS_ONLY_CATEGORY = '^televisie|^tv &|home cinema-set|ensemble home cin|^homecinema|^beamer|vidéoprojecteur|^soundbar|récepteur tv|zakmes|messenset|^couteau|à couteaux|jeu de couteaux|messenslijper|messenblok|kettingzaag|tronçonneuse|zaag|boormachine|boorhamer|schroefmachine|slijpmachine|perceuse|^motor(helm|jas|laarzen|kleding| communicatie)|moto\M|wijn|^bier|bierglas|bierpul|whisky|cocktail|alcoholtest|sterke drank|spiritueux|likeur|beveiligingscamera|surveillance|^netwerk|router|kvm-switch|serverbehuizing|vaatwas|^wasmachine$|^koelkast|barmodel koelkast|pizzaoven|vriezer|kookplaat|afzuigkap|lingerie|vaginale|sigaret|\mvape\M|tabak|tattoo machine';

    private const ADULTS_ONLY_EXCEPT = 'speelgoed|jouet|kinder|enfant|bébé|baby|\mkids?\M|\mtoys?\M';

    private const ADULT_TITLE = 'vibrator|dildo|masturbat|sex ?toy|seksspeeltje|erotisch|érotique|erotic|bondage|fetish|bdsm|strap-?on|cockring|penisring|glijmiddel|pocket pussy|kunstvagina|sexy lingerie|lingerie sexy|body ?stocking|netkous|facesitting|tepelklem|nipple clamp';

    /**
     * Leave out what is erotic by tag, category or title.
     *
     * Public since 2026-12-29: This or that and the home page's three pairs
     * draw products without a brief, and need the same rule. Only for a query
     * that is already narrow; see isAdult() for the other case.
     *
     * @param  Builder<ProductGroup>  $groups
     * @return Builder<ProductGroup>
     */
    public static function withoutAdult(Builder $groups): Builder
    {
        foreach (['gift_tags', 'auto_tags', 'crowd_tags'] as $column) {
            $groups->whereRaw("not (coalesce(product_groups.{$column}, '[]'::jsonb) ?? 'interest:adult')");
        }

        return $groups->whereRaw("coalesce(product_groups.category, '') !~* ?", [self::ADULT_CATEGORY])
            ->whereRaw('product_groups.title !~* ?', [self::ADULT_TITLE]);
    }

    /**
     * The same rule for a product already read, for a caller that draws from a
     * whole market. In SQL the two patterns ran over every giftable row there:
     * 6 s against 0.07 s on one percent of the table, and past the 20 s limit
     * on /en (production, 2026-12-29). Needs the columns title, category and
     * the three tag columns.
     */
    public static function isAdult(ProductGroup $group): bool
    {
        return in_array('interest:adult', [...$group->giftTags(), ...$group->autoTags(), ...$group->crowdTags()], true)
            || preg_match('/'.self::ADULT_CATEGORY.'/iu', (string) $group->category) === 1
            || preg_match('/'.self::ADULT_TITLE.'/iu', (string) $group->title) === 1;
    }

    /** Angle queries per retrieval. Beyond this the tsquery stops being selective. */
    private const MAX_QUERIES = 24;

    /**
     * Share of the candidate pool reserved for products that are actually
     * selling.
     *
     * A correction, not a preference. A bestseller pulled from a retailer's
     * chart is sold by that retailer alone, and for as long as the pool was
     * ordered by `merchant_count` it sorted last and fell off the end of a
     * 300-row cut however well it answered the brief. The ordering is gone
     * (see below) and this stays: a chart product can still lose a newest-first
     * cut simply by having been in the catalogue a while, and the things people
     * demonstrably buy should not be systematically absent from gift
     * suggestions with nothing in the output to show it.
     */
    private const DEMAND_POOL_SHARE = 0.16;

    /**
     * Products people shopping for someone like this picked, added to the
     * pool when retrieval missed them: at most this many, strongest first.
     * A proven gift whose title shares no word with the brief is still an
     * answer, and it still passes every filter the pool applies.
     */
    private const CROWD_POOL = 40;

    /**
     * The columns a candidate is read with: every one a caller of this engine
     * reads (the scorer, the cards, and EditionBuilder, which keeps
     * `surprise_breakdown` with a persona's picks), and not `display_vector`,
     * a search index column no PHP ever reads, fetched 300 times a board.
     *
     * A column added to `product_groups` later is absent from suggestions
     * until it is named here, and reads as null rather than failing, so add
     * it here when a caller of suggest() needs it.
     */
    private const POOL_COLUMNS = [
        'id', 'market', 'identity_key', 'identity_kind', 'title', 'slug', 'brand',
        'image_url', 'category', 'best_offer_id', 'offer_count', 'merchant_count',
        'min_price', 'max_price', 'previous_price', 'in_stock', 'giftable',
        'giftable_reason', 'surprise_score', 'surprise_breakdown', 'first_seen_at',
        'created_at', 'updated_at', 'worth_showing', 'display_title', 'gift_tags',
        'crowd_tags', 'auto_tags', 'merged_into_id',
    ];

    private ?HasEverything $hasEverythingWords = null;

    public function __construct(
        private readonly AngleMap $angles,
        private readonly ChartDemand $demand,
        private readonly CrowdPicks $crowdPicks,
        private readonly GiftFeedback $feedback,
    ) {}

    /** @return list<Suggestion> */
    public function suggest(TasteBrief $brief): array
    {
        [$scored, $brief, $profile] = $this->scored($brief);

        return $this->pick($scored, $brief, $profile);
    }

    /**
     * Two boards at once: the one `suggest()` gives, and the one it would
     * give with those picks excluded. "Four more" needs both (the board on
     * screen, to remember it, and the next one) and used to run the whole
     * engine twice for them.
     *
     * Both are picked from one scored pool. The only difference from two
     * runs is at the pool's far end: a second retrieval, with four more ids
     * excluded, could reach up to four candidates past the 300th, newest
     * first. Those would rarely place and the price was a full second run.
     *
     * @return array{0: list<Suggestion>, 1: list<Suggestion>}
     */
    public function suggestTwo(TasteBrief $brief): array
    {
        [$scored, $brief, $profile] = $this->scored($brief);

        $first = $this->pick($scored, $brief, $profile);
        $shown = array_map(fn (Suggestion $pick) => $pick->group->id, $first);

        $rest = $scored
            ->reject(fn (Suggestion $pick) => in_array($pick->group->id, $shown, true))
            ->values();

        return [$first, $this->pick($rest, $brief, $profile)];
    }

    /**
     * @param  Collection<int, Suggestion>  $scored
     * @return list<Suggestion>
     */
    private function pick(Collection $scored, TasteBrief $brief, SuggestionProfile $profile): array
    {
        if ($brief->hasEverything) {
            return $this->usedUpFirst($scored, $brief->limit, $profile);
        }

        return $this->diversify($scored, $brief->limit, $profile);
    }

    /**
     * Every candidate for the brief, scored and best first, with the brief as
     * the person's thumbs left it.
     *
     * @return array{0: Collection<int, Suggestion>, 1: TasteBrief, 2: SuggestionProfile}
     */
    private function scored(TasteBrief $brief): array
    {
        $profile = $brief->profile();

        /*
         * What the owner's thumbs said about ideas for this saved person
         * (docs/features/find-a-gift.md, "Thumbs up, thumbs down"). A thumb
         * down is final for them: excluded before retrieval, like a past
         * gift, so it cannot come back on any board, today or next year.
         */
        $person = $brief->recipientId === null
            ? PersonFeedback::none()
            : $this->feedback->forRecipient($brief->recipientId);

        if ($person->disliked !== []) {
            $brief = $brief->excluding($person->disliked);
        }

        $slots = $this->slots($brief);
        $queries = $this->flatten($slots);

        $candidates = $this->retrieve($brief, $slots);

        if ($candidates->isEmpty() && $queries !== [] && ! $brief->taggedOnly) {
            // Nothing matched the interests. Falling back to a budget-and-taste
            // browse is better than an empty page: the person told us who they
            // are shopping for, and "we found nothing" wastes that.
            //
            // Not for a landing page (taggedOnly, 2026-11-27). There the browse is
            // a page titled "darts for a partner" showing a coat and a laptop
            // charger, and it is the slowest query the engine has: every giftable
            // product in the budget band, about 240,000 in be-fr or be-nl at
            // €50-100, read and regex-filtered in 11-13 s. The planner already
            // threw the result away (it counts matched interests only), and its
            // be-fr run ran out of its hour on these. The page says "nothing
            // fit" and offers the other budgets instead.
            $candidates = $this->retrieve($brief, []);
        }

        // What people shopping for someone like this picked (crowd-picks.md).
        // Nothing until five different people agree, so usually nothing yet.
        $crowd = $this->crowdPicks->forBrief($brief);
        $candidates = $this->withCrowdPicks($candidates, $brief, $crowd);

        $matches = $this->matches($brief, $queries, $candidates->pluck('id')->all());

        // Everybody's thumbs, once enough different people agree (CrowdVotes).
        $votes = $this->feedback->crowd($candidates->pluck('id')->map(fn ($id) => (int) $id)->all(), $brief->relationship, $brief->market);

        $scored = $candidates
            ->map(fn (ProductGroup $group) => $this->score(
                $group,
                $brief,
                $slots,
                $matches[$group->id] ?? [],
                $profile,
                $crowd[$group->id] ?? null,
                $person,
                $votes[$group->id] ?? 0.0,
            ))
            ->sortByDesc(fn (Suggestion $pick) => $pick->score)
            ->values();

        return [$scored, $brief, $profile];
    }

    /**
     * For someone who has everything: what gets used up or done first, and
     * other things only to fill the seats those leave.
     *
     * A preference rather than a filter, so a thin market still answers; but
     * a strict one, not a score bonus. A bonus is weighed against price and
     * surprise and loses to a well-priced gadget, which is the one present
     * this person does not need. See docs/features/has-everything.md.
     *
     * @param  Collection<int, Suggestion>  $scored
     * @return list<Suggestion>
     */
    private function usedUpFirst(Collection $scored, int $limit, SuggestionProfile $profile): array
    {
        [$usedUp, $kept] = $scored->partition(fn (Suggestion $pick) => $pick->consumable);

        $picked = $this->diversify($usedUp->values(), $limit, $profile);

        if (count($picked) < $limit) {
            $picked = [...$picked, ...$this->diversify($kept->values(), $limit - count($picked), $profile)];
        }

        return $picked;
    }

    /** The has-everything word lists, read once per engine. */
    private function hasEverythingWords(): HasEverything
    {
        return $this->hasEverythingWords ??= app(HasEverything::class);
    }

    /**
     * What to retrieve on, grouped by what it answers.
     *
     * A typed query goes **first**, as a slot of its own ahead of every
     * interest. Someone who wrote "espresso tamper" has told us precisely what
     * they want, and burying that under a guess derived from "coffee" is the
     * fastest way to make a search box feel broken. Slot position drives
     * `interestFit()`, so first place here is also the strongest scoring
     * position.
     *
     * Capped at MAX_QUERIES in slot order, so a brief with eight interests
     * still retrieves on the first ones the person thought of.
     *
     * @return list<array{interest: string, queries: list<string>}>
     */
    private function slots(TasteBrief $brief): array
    {
        $slots = $this->angles->queriesByInterest($brief->market, $brief->interests);

        if ($brief->query !== null) {
            $typed = $brief->query;

            $slots = array_values(array_filter(array_map(
                fn (array $slot) => [
                    'interest' => $slot['interest'],
                    'queries' => array_values(array_filter($slot['queries'], fn (string $q) => $q !== $typed)),
                ],
                $slots,
            ), fn (array $slot) => $slot['queries'] !== []));

            array_unshift($slots, ['interest' => $typed, 'queries' => [$typed]]);
        }

        /*
         * Someone who has everything: the things that get used up or done
         * retrieve first, behind a typed query and ahead of any interest.
         * The slot names no interest (''), so a card never shows it as one.
         * Capped at twelve words when interests follow, or it would take the
         * whole MAX_QUERIES budget and the interests would retrieve nothing.
         */
        if ($brief->hasEverything) {
            $words = $this->hasEverythingWords()->searchWords($brief->market);
            $slot = ['interest' => '', 'queries' => $brief->interests === [] ? $words : array_slice($words, 0, 12)];

            if ($brief->query !== null) {
                array_splice($slots, 1, 0, [$slot]);
            } else {
                array_unshift($slots, $slot);
            }
        }

        $budget = self::MAX_QUERIES;
        $capped = [];

        foreach ($slots as $slot) {
            if ($budget <= 0) {
                break;
            }

            $queries = array_slice($slot['queries'], 0, $budget);
            $budget -= count($queries);
            $capped[] = ['interest' => $slot['interest'], 'queries' => $queries];
        }

        return $capped;
    }

    /**
     * @param  list<array{interest: string, queries: list<string>}>  $slots
     * @return list<string>
     */
    private function flatten(array $slots): array
    {
        return array_merge([], ...array_map(fn (array $slot) => $slot['queries'], $slots));
    }

    /**
     * Which queries each candidate answers, and how squarely.
     *
     * Asked of Postgres rather than decided in PHP, and that is the fix for a
     * bug that was invisible in every test and visible on every brief with two
     * interests. Retrieval matches on stems — "schilderen" finds a product
     * whose title says "schilder" — but the scorer used to look for the query
     * text literally in the title, so the products the search had just found
     * for the first interest scored **zero** on interest fit, while a product
     * whose title happened to spell a second-interest query out in full
     * ("bluetooth speaker") scored top marks. The scorer now credits exactly
     * what the search matched, by the same tsquery against the same vector.
     *
     * Two strengths. A match in the title, brand or category (weights A-C) is
     * 1.0; a match only in the description (weight D) is 0.5, because a games
     * console whose blurb mentions painting is not a painting present, and
     * the description is where feeds put everything they could think of.
     *
     * One query over the candidate ids and the terms, tsqueries parsed once in
     * a CTE; 300 groups × 24 terms is a few milliseconds.
     *
     * @param  list<string>  $queries
     * @param  list<int>  $ids
     * @return array<int, array<int, float>> group id => [query index => strength]
     */
    private function matches(TasteBrief $brief, array $queries, array $ids): array
    {
        if ($queries === [] || $ids === []) {
            return [];
        }

        $rows = DB::select(
            <<<'SQL'
            WITH q AS (
                SELECT t.idx, websearch_to_tsquery(bc_text_config(?), t.term) AS tsq
                FROM unnest(?::text[]) WITH ORDINALITY AS t(term, idx)
            )
            SELECT p.group_id, q.idx,
                   bool_or(ts_filter(p.search_vector, '{a,b,c}') @@ q.tsq) AS strong
            FROM products p
            JOIN q ON p.search_vector @@ q.tsq
            WHERE p.market = ?
              AND p.status = 'active'
              AND p.group_id = ANY(?::bigint[])
            GROUP BY p.group_id, q.idx
            SQL,
            [
                $brief->market->value,
                $this->pgTextArray($queries),
                $brief->market->value,
                '{'.implode(',', array_map('intval', $ids)).'}',
            ],
        );

        $matches = [];

        foreach ($rows as $row) {
            // WITH ORDINALITY counts from one; the query list from zero.
            $matches[(int) $row->group_id][(int) $row->idx - 1] = $row->strong ? 1.0 : 0.5;
        }

        return $matches;
    }

    /** A Postgres text[] literal, every element quoted so commas and quotes in user text survive. */
    private function pgTextArray(array $values): string
    {
        return '{'.implode(',', array_map(
            fn (string $v) => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $v).'"',
            $values,
        )).'}';
    }

    /**
     * Candidate groups: giftable, presentable, in budget, not excluded.
     *
     * One query. The angle queries are folded into a single `websearch_to_tsquery`
     * with OR rather than a subquery per term — twenty EXISTS clauses against a
     * table this size is the difference between 40 ms and four seconds.
     *
     * @param  list<string>  $queries
     * @return Collection<int, ProductGroup>
     */
    /**
     * How many shops sell a thing is not how good a present it is.
     *
     * The pool used to be ordered by `merchant_count`, on the reasoning that a
     * product you can price against a second shop is one you can act on. That
     * is true of a comparison site and false of a gift: the owner's call,
     * 2026-09-14, is that it does not matter, and the ordering was doing real
     * damage — a Bluetooth speaker is sold by nine shops and a set of brushes
     * by one, so entire interests were being cut before they were ever scored.
     *
     * Newest first instead, with the id as the tiebreaker so the cut is stable
     * across a board and the "four more" that follows it. It favours fresh
     * stock, which is at least a fact about the present rather than about its
     * distribution, and `surprise` already argues the other way for rarity
     * where rarity is the point.
     */
    private function retrieve(TasteBrief $brief, array $slots): Collection
    {
        $queries = $this->flatten($slots);

        if (count($slots) < 2) {
            $pool = $this->judgedFirst($this->pool($brief, $queries), $brief->interests)
                ->orderByDesc('first_seen_at')
                ->orderByDesc('id')
                ->limit(self::CANDIDATE_POOL)
                ->get();

            return $this->withDemandCoverage($pool, $brief, $queries);
        }

        /*
         * One share of the pool per interest.
         *
         * Asked for "painting and technique" over a single OR'd query, all
         * 300 candidate rows came back technique and painting never reached
         * the scorer at all — measured on staging, 2026-09-14, with 57
         * giftable painting products sitting in the catalogue the whole time.
         * Spreading the *board* cannot fix that, because by then the
         * candidates are already gone.
         *
         * So each slot retrieves its own share. A slot that cannot fill it
         * simply returns less; nothing is reserved and nothing is wasted.
         */
        $share = (int) ceil(self::CANDIDATE_POOL / count($slots));

        /** @var Collection<int, ProductGroup> $pool */
        $pool = new Collection;

        foreach ($slots as $slot) {
            $pool = $pool->concat(
                $this->judgedFirst($this->pool($brief, $slot['queries'], $slot['interest']), [$slot['interest']])
                    ->orderByDesc('first_seen_at')
                    ->orderByDesc('id')
                    ->limit($share)
                    ->get()
                    ->all()
            );
        }

        return $this->withDemandCoverage($pool->unique('id')->values(), $brief, $queries);
    }

    /**
     * The filters every candidate must pass, whichever ordering finds it.
     *
     * Extracted so the demand slice runs through exactly the same gauntlet as
     * the main pool. A second query with its own copy of these conditions is how
     * "no alcohol" ends up holding on one path and not the other.
     *
     * @param  list<string>  $queries
     * @param  string|null  $interest  the slot this pool is for; null means every interest asked
     * @return Builder<ProductGroup>
     */
    private function pool(TasteBrief $brief, array $queries, ?string $interest = null)
    {
        $groups = ProductGroup::query()
            ->select(array_map(fn (string $column) => 'product_groups.'.$column, self::POOL_COLUMNS))
            ->forMarket($brief->market)
            ->giftable()
            ->presentable()
            ->where('min_price', '>=', $brief->floor())
            ->where('min_price', '<=', $brief->ceiling());

        if ($brief->excludeGroupIds !== []) {
            $groups->whereNotIn('id', $brief->excludeGroupIds);
        }

        /*
         * "Avoid" is a hard filter, never a penalty.
         *
         * Someone who wrote "no alcohol" or "she is allergic to wool" is not
         * expressing a preference to be weighed against price — a single
         * violation makes the whole page untrustworthy. ILIKE rather than FTS
         * because the exclusion has to catch the word wherever it sits,
         * including inside a Dutch compound.
         */
        foreach ($brief->avoidWords() as $avoid) {
            $avoid = trim($avoid);

            if ($avoid !== '') {
                $groups->where('title', 'not ilike', '%'.$this->escapeLike($avoid).'%');
            }
        }

        /*
         * A whole interest to leave out ("not gaming", learned by taste
         * discovery), excluded by the tag and never by the title: see
         * TasteBrief::avoidedInterests(). The crowd's tags count as well as
         * the editors', since a product five people saved for gaming is a
         * gaming product to somebody who does not want one.
         */
        $avoidedTags = array_map(fn (string $i) => GiftTags::interest($i), $brief->avoidedInterests());

        if ($avoidedTags !== []) {
            $groups->whereRaw('not jsonb_exists_any(product_groups.gift_tags, ?::text[])', [$this->pgTextArray($avoidedTags)])
                ->whereRaw('not jsonb_exists_any(product_groups.crowd_tags, ?::text[])', [$this->pgTextArray($avoidedTags)]);
        }

        /*
         * For him or for her (Gender, 2026-09-29): a product an editor tagged
         * for the other one is left out. Only a tag counts; an untagged product
         * suits both, which is most of them.
         */
        if (($gender = $brief->gender()) !== null) {
            $groups->whereRaw('not jsonb_exists(product_groups.gift_tags, ?)', [GiftTags::gender($gender->other()->value)])
                // And what its title says is for the other: "Dames" or
                // "Heren" (TitleGender, owner 2026-09-30).
                ->whereRaw('not '.TitleGender::sql($gender->other()));
        }

        /*
         * Adult products only when the brief asks for them (2026-11-24, owner: "Do 1 to
         * 3" after the tagging review). The review found a masturbator and a strap-on on
         * the page for a child who likes relaxing, an erotic gift set on the child's sweets
         * page and erotic lingerie on the child's fishing page, and the same products on the
         * teacher's, grandparent's and colleague's pages. They got there three ways: judged
         * `wellness` without `interest:adult` (judged before that value existed), untagged
         * and found by a word ("visnet"), and filed under an unrelated category ("Drysuit").
         * So a product is adult when any of its tags says so, or its category or title is
         * erotic, and it stays out of every brief that did not ask for `adult`.
         */
        if (! in_array('adult', array_map(fn (string $i) => mb_strtolower(trim($i)), $brief->interests), true)) {
            self::withoutAdult($groups);
        }

        /*
         * A child's landing page takes only products somebody judged right for a child
         * (2026-11-25, tagging review): tagged `recipient:child`, `interest:kids` or an
         * age band up to 12, by an editor or by the crowd. The page for "a child who
         * likes technology" showed televisions and network switches, because retrieval
         * is by interest and the recipient was only five points of the score. Find a
         * gift keeps the score: its giver can read the results and refine, a stored
         * page cannot.
         */
        if ($brief->taggedOnly && $brief->relationship === 'child') {
            // `recipient:child` is "their child, who may be forty" (gift-tags.md), so it
            // counts only when no age tag says 13 or older: production had a €508 VR
            // headset and a men's tracksuit tagged child with teen and adult ages only.
            $young = $this->pgTextArray(GiftTags::YOUNG_CHILD);
            $older = $this->pgTextArray(GiftTags::OLDER_THAN_CHILD);
            $groups->where(fn ($q) => $q
                ->whereRaw("jsonb_exists_any(coalesce(product_groups.gift_tags, '[]'::jsonb), ?::text[])", [$young])
                ->orWhereRaw("jsonb_exists_any(coalesce(product_groups.crowd_tags, '[]'::jsonb), ?::text[])", [$young])
                ->orWhereRaw("(coalesce(product_groups.gift_tags, '[]'::jsonb) ?? 'recipient:child' and not jsonb_exists_any(coalesce(product_groups.gift_tags, '[]'::jsonb), ?::text[]))", [$older]));
        }

        /*
         * Nothing for adults only in a brief for somebody under 18: a child's landing
         * page, or Find a gift with an age up to 17 (2026-11-25). Tagged `age:18+` by an
         * editor or the crowd, or filed under ADULTS_ONLY_CATEGORY. Not for a brief that
         * only says "child", which may be a grown-up son (gift-tags.md).
         */
        if (($brief->taggedOnly && $brief->relationship === 'child')
            || in_array($brief->ageBand, ['0-2', '3-5', '6-9', '10-12', '13-17'], true)) {
            $adultsOnly = GiftTags::age(GiftTags::ADULTS_ONLY);

            foreach (['gift_tags', 'crowd_tags'] as $column) {
                $groups->whereRaw("not (coalesce(product_groups.{$column}, '[]'::jsonb) ?? ?)", [$adultsOnly]);
            }

            $groups->where(fn ($q) => $q
                ->whereRaw("coalesce(product_groups.category, '') !~* ?", [self::ADULTS_ONLY_CATEGORY])
                ->orWhereRaw('product_groups.category ~* ?', [self::ADULTS_ONLY_EXCEPT]));
        }

        if ($queries !== []) {
            $tsquery = implode(' OR ', array_map(fn (string $q) => trim($q), $queries));

            /*
             * The tags an editor gave a product are the other way in.
             *
             * "coffee" retrieves on the angle queries, and it also retrieves
             * anything tagged `interest:coffee` — a product an editor decided
             * is a coffee present, whatever its title says. Retrieval is an
             * OR of the two because a tag is an editor's decision and a text
             * match is a guess, and the decision must not need the guess to
             * agree. Both branches are indexed: the tsquery on the offers'
             * vector, the tags on their GIN index. How the two are combined is
             * what lets them use those indexes; see below.
             */
            // Scoped to the slot when retrieval is per interest, or every
            // interest asked when it is one pool: a slot that also dragged in
            // the tagged products of other interests would hand its share to
            // them.
            $wanted = $interest === null ? $brief->interests : [$interest];

            $tags = array_map(
                fn (string $interest) => GiftTags::interest($interest),
                array_values(array_filter($wanted, fn (string $i) => Interest::tryFrom(mb_strtolower(trim($i))) !== null)),
            );

            /*
             * The market is bound, not read from products.market.
             *
             * Same reason as in SearchService, where this cost a 90x difference
             * on the same rows: a tsquery built from the scanned row's own column
             * is not constant for the scan, so it cannot be an index condition
             * and Postgres falls back to parsing a fresh tsquery per row. The
             * pool is already `forMarket($brief->market)` and offers only ever
             * join a group in their own market (invariant 2), so binding it
             * selects exactly the same rows — and it doubles as the explicit
             * filter that makes that reasoning checkable.
             */
            $market = $brief->market->value;

            $byText = DB::table('products')
                ->select('group_id')
                /*
                 * Written so the market and status indexes cannot be used
                 * (2026-11-24), as in SearchService::wordMatch(). With them,
                 * Postgres ANDs the word index with the market index, which
                 * names every active offer in the market, before it can stop
                 * at the cap: the 23 words of "wie alles al heeft" in be-nl ran
                 * past 60 s on production and the page answered 500. On the
                 * word index alone, checking market and status per row, the
                 * same query stopped at the cap in 2.8 s from a cold cache.
                 */
                ->whereRaw("(products.market::text || '') = ?", [$market])
                ->whereRaw("(products.status::text || '') = 'active'")
                ->whereNotNull('group_id')
                ->whereRaw(
                    'search_vector @@ websearch_to_tsquery(bc_text_config(?), ?)',
                    [$market, $tsquery]
                )
                /*
                 * Capped, without an order (2026-11-16). An interest's words
                 * can match hundreds of thousands of offers ("oordopjes":
                 * 634,000 in be-nl), and checking every one took up to 55
                 * seconds; in the markets with few tags, where the text is
                 * still the way in, pages kept answering 500. Without an
                 * order Postgres stops at the cap. A rare word is under it
                 * and loses nothing; a common one keeps more than enough
                 * candidates for a pool of 300.
                 */
                ->limit(self::TEXT_CAP);

            /*
             * Candidate ids first, as a UNION, not an OR on the group row
             * (2026-09-27).
             *
             * This read `EXISTS (an offer matches the text) OR
             * jsonb_exists_any(gift_tags, ...) OR jsonb_exists_any(crowd_tags,
             * ...)` and measured 267-504 ms on production. Two things kept it
             * off the indexes, the same two SearchService::applyTextMatch()
             * describes:
             *
             * 1. `jsonb_exists_any()` is the function behind the `?|` operator,
             *    and a GIN index serves operators, not functions: the two tag
             *    indexes had been scanned zero times, ever. The operator is
             *    written `??|` because a bare `?` is a placeholder to PDO, which
             *    turns `??` back into a single `?` before Postgres sees it.
             * 2. A correlated EXISTS cannot be a bitmap branch, and an OR is only
             *    indexable when every branch is, so the whole predicate fell
             *    back to reading every giftable group and probing its offers.
             *
             * As independent SELECTs each uses its own index
             * (`products_search_vector_idx`, `product_groups_gift_tags_idx`,
             * `product_groups_crowd_tags_gin`) and the union is hashed once.
             * The rows that qualify are the same: an offer only ever belongs to
             * a group in its own market (invariant 2), and the pool is already
             * this market's.
             */
            /*
             * Tags first (owner, 2026-11-15): when every interest asked has
             * enough tagged products to fill the pool, the text search is
             * left out and the tagged products are the candidates.
             *
             * The text search was the way in when almost nothing was tagged.
             * Since the whole-catalogue pass of 2026-09-28 nearly every
             * giftable product carries an editor's verdict on its interests,
             * and the guess had become the expensive half: measured on
             * production, be-nl "music", the angle words ("oordopjes",
             * "draagbare speaker") matched 634,000 offers, 160,000 data pages
             * were read to check them, and the query took 39 to 55 seconds,
             * past the 30 a web request gets. The same interest by tag: 4,559
             * products in 27 ms. An interest with few tagged products, or a
             * free-text one with no tag at all, still searches the text.
             */
            // A landing page takes tagged products only (TasteBrief::$taggedOnly).
            $candidates = $brief->taggedOnly || (count($tags) === count($wanted) && $this->enoughTagged($brief->market->value, $tags))
                ? null
                : $byText;

            if ($candidates === null && $tags === []) {
                // Tagged only, and no interest the vocabulary knows: nothing qualifies.
                return $groups->whereRaw('false');
            }

            if ($tags !== []) {
                $array = $this->pgTextArray($tags);

                $byTag = DB::table('product_groups')
                    ->select('id')
                    ->where('market', $market)
                    ->whereRaw('gift_tags ??| ?::text[]', [$array]);

                $candidates = $candidates === null ? $byTag : $candidates->union($byTag);

                // What people's lists taught the catalogue (CountListSignals).
                $candidates->union(DB::table('product_groups')
                    ->select('id')
                    ->where('market', $market)
                    ->whereRaw('crowd_tags ??| ?::text[]', [$array]));

                /*
                 * What the product's category implies, for the products nobody
                 * judged (AutoTagger, 2026-11-16). Capped, and deliberately
                 * without an order: 423,000 records carry an inferred
                 * `interest:music` in be-nl, and reading them all to keep the
                 * newest 300 took 8 to 20 seconds a page the morning after
                 * the first run. Inferred products are filler behind the
                 * judged ones (judgedFirst()), so any few thousand will do,
                 * and without an order Postgres stops reading at the cap.
                 */
                $candidates->union(DB::table('product_groups')
                    ->select('id')
                    ->where('market', $market)
                    ->whereRaw('auto_tags ??| ?::text[]', [$array])
                    ->limit(self::INFERRED_CAP));
            }

            $byText = $candidates;

            /*
             * `= ANY(ARRAY(...))`, not `IN (...)` (2026-11-15).
             *
             * Measured on production that day, nl-nl, "cooking": with IN,
             * Postgres expected 104,000 candidate ids where there were 16,000,
             * so it hash-joined them against every giftable group in the price
             * band, and read all 788,000 of those to keep 11,000. 9.7 seconds
             * warm, 13.4 cold. As an array the ids are worked out once and the
             * groups are fetched by primary key: 2.3 seconds, what is left
             * being the text search itself. Same rows either way.
             *
             * It is what made PlanGiftLandingPages run out of its half hour:
             * about 400 of these per market.
             */
            $groups->whereRaw(
                'product_groups.id = any(array('.$byText->toSql().'))',
                $byText->getBindings(),
            );
        }

        // Comparable products first: a suggestion the shopper can price against
        // a second shop is a suggestion they can act on. Applied by the caller,
        // because the demand slice orders itself differently.
        return $groups;
    }

    /**
     * Judged products into the pool before inferred ones (2026-11-16).
     *
     * The pool is the newest 300 candidates. The night the automatic tags
     * arrived, 418,000 books carried `interest:reading` by inference and the
     * newest 300 of those were textbooks: "gifts for a friend who loves
     * reading" opened on "Cardiopulmonary Bypass and Mechanical Support",
     * with the judged gift books never reaching the scorer. The score
     * already weighs an inferred tag lower, but a product that is not in the
     * pool is never scored. So: an editor's tag first, then the crowd's,
     * then everything else (inferred tags and text matches), each newest
     * first. Inferred products still fill a pool the judged ones cannot.
     *
     * @param  Builder<ProductGroup>  $pool
     * @param  list<string>  $interests
     * @return Builder<ProductGroup>
     */
    private function judgedFirst(Builder $pool, array $interests): Builder
    {
        $tags = array_map(
            fn (string $interest) => GiftTags::interest($interest),
            array_values(array_filter($interests, fn (string $i) => Interest::tryFrom(mb_strtolower(trim($i))) !== null)),
        );

        if ($tags === []) {
            return $pool;
        }

        $array = $this->pgTextArray($tags);

        return $pool->orderByRaw(
            'case when product_groups.gift_tags ??| ?::text[] then 0 when product_groups.crowd_tags ??| ?::text[] then 1 else 2 end',
            [$array, $array],
        );
    }

    /**
     * Whether each of these interest tags has enough tagged products, giftable
     * and in stock, to fill the candidate pool on its own.
     *
     * Counted to the minimum and no further, and kept an hour: tagging moves
     * by batches, not by the minute. `giftcoves.gift.tags_first_minimum`; zero
     * switches tags-first off and every search reads the text again.
     *
     * @param  list<string>  $tags
     */
    private function enoughTagged(string $market, array $tags): bool
    {
        $minimum = (int) config('giftcoves.gift.tags_first_minimum', self::CANDIDATE_POOL);

        if ($minimum <= 0 || $tags === []) {
            return false;
        }

        foreach ($tags as $tag) {
            $count = Cache::remember(
                "bc:gift:tagged:v2:{$market}:{$tag}:{$minimum}",
                3600,
                function () use ($market, $tag, $minimum): int {
                    $total = 0;

                    // Judged, then inferred from the category: both fill a pool. One
                    // lookup per column, so each can use that column's own index.
                    foreach (['gift_tags', 'auto_tags'] as $column) {
                        $total += DB::query()->fromSub(
                            DB::table('product_groups')
                                ->select('id')
                                ->where('market', $market)
                                ->where('giftable', true)
                                ->where('in_stock', true)
                                ->whereRaw("{$column} ??| ?::text[]", [$this->pgTextArray([$tag])])
                                ->limit($minimum),
                            'tagged',
                        )->count();

                        if ($total >= $minimum) {
                            break;
                        }
                    }

                    return $total;
                },
            );

            if ($count < $minimum) {
                return false;
            }
        }

        return true;
    }

    /**
     * Top up the pool with products that are actually selling.
     *
     * Runs only when the main pool is full — a short pool has already returned
     * everything that matches, so there is nothing to have been crowded out. The
     * slice passes the identical filters and is deduplicated against what is
     * already there, so this can add candidates and can never replace or reorder
     * them.
     *
     * Scoring is untouched by this. A chart product that reaches the pool still
     * has to earn its place on interest, budget and taste like everything else.
     *
     * @param  Collection<int, ProductGroup>  $pool
     * @param  list<string>  $queries
     * @return Collection<int, ProductGroup>
     */
    private function withDemandCoverage(Collection $pool, TasteBrief $brief, array $queries): Collection
    {
        if ($pool->count() < self::CANDIDATE_POOL) {
            return $pool;
        }

        $slice = (int) round(self::CANDIDATE_POOL * self::DEMAND_POOL_SHARE);

        $chartIds = $this->demand->topGroupIds($brief->market, self::CANDIDATE_POOL);

        if ($chartIds === [] || $slice < 1) {
            return $pool;
        }

        $missing = array_values(array_diff($chartIds, $pool->pluck('id')->all()));

        if ($missing === []) {
            return $pool;
        }

        $extra = $this->pool($brief, $queries)
            ->whereIn('id', array_slice($missing, 0, $slice))
            ->get();

        return $pool->concat($extra);
    }

    /**
     * Add the crowd's picks that retrieval did not find.
     *
     * Through the same `pool()` filters as everything else, so budget, avoid,
     * exclusions and giftability hold for them too; added, never replacing.
     *
     * @param  Collection<int, ProductGroup>  $pool
     * @param  array<int, CrowdPick>  $crowd
     * @return Collection<int, ProductGroup>
     */
    private function withCrowdPicks(Collection $pool, TasteBrief $brief, array $crowd): Collection
    {
        if ($crowd === []) {
            return $pool;
        }

        $missing = array_slice(array_values(array_diff(array_keys($crowd), $pool->pluck('id')->all())), 0, self::CROWD_POOL);

        if ($missing === []) {
            return $pool;
        }

        return $pool->concat($this->pool($brief, [])->whereIn('id', $missing)->get())->values();
    }

    /**
     * Weighted score out of 100, with every contribution recorded.
     *
     * @param  list<array{interest: string, queries: list<string>}>  $slots
     * @param  array<int, float>  $matches  query index => strength, from {@see matches()}
     */
    private function score(
        ProductGroup $group,
        TasteBrief $brief,
        array $slots,
        array $matches,
        SuggestionProfile $profile,
        ?CrowdPick $crowdPick = null,
        ?PersonFeedback $person = null,
        float $crowdVotes = 0.0,
    ): Suggestion {
        $haystack = mb_strtolower($group->title.' '.($group->category ?? ''));

        // The strongest match per slot, and the terms that matched, in slot
        // order — so `primaryInterest` is a term from the interest that won.
        $strengths = [];
        $matched = [];
        $interests = [];
        $index = 0;

        $tags = $group->giftTags();
        $crowd = $group->crowdTags();
        $crowdWeight = (float) config('giftcoves.list_signals.weight', 0.75);
        $auto = $group->autoTags();
        $autoWeight = (float) config('giftcoves.auto_tags.weight', 0.6);

        foreach ($slots as $slotIndex => $slot) {
            /*
             * An editor's tag is a match at full strength, ahead of any
             * text: `interest:coffee` on the product and "coffee" in the
             * brief is the strongest evidence this engine ever gets, and it
             * needs no word in the title to agree.
             */
            if (in_array(GiftTags::interest($slot['interest']), $tags, true)) {
                $strengths[$slotIndex] = 1.0;
                $matched[] = $slot['interest'];
            } elseif (in_array(GiftTags::interest($slot['interest']), $crowd, true)) {
                /*
                 * Enough different people's lists for this interest hold it:
                 * strong evidence, a little below an editor's word, who looked
                 * at the product. See docs/features/list-signals.md.
                 */
                $strengths[$slotIndex] = $crowdWeight;
                $matched[] = $slot['interest'];
            } elseif (in_array(GiftTags::interest($slot['interest']), $auto, true)) {
                /*
                 * Nobody judged this product; most judged products in its
                 * category carry the interest (AutoTagger). Below the crowd,
                 * which is about this very product, and well below an
                 * editor: a judged product goes first, an inferred one fills
                 * the page behind it.
                 */
                $strengths[$slotIndex] = $autoWeight;
                $matched[] = $slot['interest'];
            }

            foreach ($slot['queries'] as $query) {
                if (isset($matches[$index])) {
                    $strengths[$slotIndex] = max($strengths[$slotIndex] ?? 0.0, $matches[$index]);
                    $matched[] = $query;
                }

                $index++;
            }

            // The interest itself, not the angle query that found it: the card
            // says "cooking", never "cast iron pan". A typed query is its own
            // slot and names no interest, so it drops out here.
            if (isset($strengths[$slotIndex]) && $slot['interest'] !== '') {
                $interests[] = $slot['interest'];
            }
        }

        $breakdown = [
            'interest_fit' => $this->interestFit($strengths, count($slots)) * $profile->weight('interest_fit', 40),
            'budget_fit' => $profile->budgetFit($group->min_price, $brief->ceiling()) * $profile->weight('budget_fit', 20),
            'surprise' => $this->surprise($group) * $profile->weight('surprise', 20),
            /*
             * Which way their taste goes: the pairs of opposites. Since
             * 2026-09-29 the only taste question, carrying the feel as well:
             * the owner removed "how should it feel" (practical, playful,
             * beautiful) and "what matters" (sustainable, local, handmade)
             * everywhere, and the feel's weight moved here (config).
             */
            'preference' => $this->preferenceFit($haystack, $brief, $tags, $auto) * $profile->weight('preference', 15),
            /*
             * Five since 2026-09-14, from zero. It was zero because the
             * catalogue was too thin in seasonal goods for title words to
             * carry weight; an editor's `occasion:` tag is not a title word.
             * The text fallback rides along at the same weight, which is
             * small enough that "kerst" in a novelty title cannot outrank a
             * real present.
             */
            'occasion' => $this->occasionFit($haystack, $brief, $tags, $crowd, $crowdWeight) * $profile->weight('occasion', 0),
            /*
             * Who the present is for, from an editor's tag only.
             *
             * `recipient:mother` on a product and "mother" in the brief is a
             * fact about the present nothing in a title can say, so there is
             * no text fallback here. Small: it decides between two good
             * answers, it does not choose one. Zero for `for_myself`, where
             * there is no other person to be for.
             */
            'recipient_fit' => $this->recipientFit($brief, $tags, $crowd, $crowdWeight) * $profile->weight('recipient_fit', 0),
            /*
             * Zero by default, and zero for `for_someone` on purpose.
             *
             * Buying for another person is the case `surprise()` exists for —
             * "something stocked by every shop is something they have already
             * been shown". Rewarding demand here would pull directly against
             * that and turn the Whisperer into a chart. Your own wishlist is the
             * opposite question: nobody wants a surprising kettle, they want the
             * good one, so `for_myself` carries a small weight.
             *
             * This is the difference SuggestionProfile exists to hold.
             */
            'demand' => $this->demand->score($brief->market, $group->id) * $profile->weight('demand', 0),
            /*
             * People shopping for someone like this kept it on their lists.
             *
             * Only ever a lift: no count is no evidence against, since most
             * good presents are on nobody's list yet. The weight is in the
             * profile; see docs/features/crowd-picks.md.
             */
            'crowd' => ($crowdPick?->strength ?? 0.0) * $profile->weight('crowd', 0),
            /*
             * The owner's thumbs for this saved person: like what they
             * liked, -1..1 (PersonFeedback). Can go below zero, a little:
             * a thumb down costs its neighbours half what a thumb up gives.
             */
            'feedback' => ($person?->affinity($group) ?? 0.0) * $profile->weight('feedback', 0),
            /*
             * Everybody's thumbs, -1..1, zero until enough different people
             * voted on this product (CrowdVotes). A net "no" is halved there.
             */
            'crowd_votes' => $crowdVotes * $profile->weight('crowd_votes', 0),
        ];

        return new Suggestion(
            group: $group,
            score: array_sum($breakdown),
            breakdown: $breakdown,
            matchedQueries: $matched,
            primaryInterest: $matched[0] ?? null,
            matchedInterests: array_values(array_unique($interests)),
            matchedTastes: $this->matchedTastes($haystack, $brief, $tags),
            crowd: $crowdPick,
            // Only asked for a has-everything brief; false says nothing otherwise.
            consumable: $brief->hasEverything && $this->hasEverythingWords()->matches($group->title, $group->category),
        );
    }

    /**
     * How squarely this answers what the person likes: half the best single
     * interest it answers, half how much of the whole brief it covers.
     *
     * Each interest is a slot with a weight: the first interest someone
     * thinks of is worth 1.0, the last 0.5, spread evenly between. Under the
     * old per-query position, "schilderen" followed by "techniek" put the
     * first tech query at 0.94 of the painting one — close enough for a
     * speaker at the budget's sweet spot to beat every paint set on price
     * alone. At 0.5 the second interest is a real second.
     *
     * The blend is the owner's ask (2026-09-14) that matching be vectorial: a
     * product answering three of four interests should beat one answering
     * only the first, and until now it did not — the best slot decided and
     * every extra match added a fixed crumb. Coverage is the weighted share of
     * the brief's slots the product answers, so with four interests (weights
     * 1.0, 0.83, 0.67, 0.5) a product answering the first alone scores
     * 0.5·1.0 + 0.5·0.33 = 0.67, one answering the first two 0.81, one
     * answering the last three 0.75, and one answering all four 1.0: more of
     * the brief wins, and the first interest still weighs most among equals.
     * A single-interest brief is unchanged at 1.0.
     *
     * The strength per slot is the match quality: 1.0 for an editor's tag or
     * a title, brand or category match, 0.5 for a description-only one.
     *
     * @param  array<int, float>  $strengths  slot index => strongest match
     */
    private function interestFit(array $strengths, int $slotCount): float
    {
        if ($slotCount === 0 || $strengths === []) {
            return 0.0;
        }

        $weight = fn (int $slotIndex): float => $slotCount === 1 ? 1.0 : 1.0 - (0.5 * $slotIndex / ($slotCount - 1));

        $best = 0.0;
        $covered = 0.0;
        $total = 0.0;

        for ($i = 0; $i < $slotCount; $i++) {
            $total += $weight($i);

            if (isset($strengths[$i])) {
                $scored = $weight($i) * $strengths[$i];
                $best = max($best, $scored);
                $covered += $scored;
            }
        }

        return min(1.0, 0.5 * $best + 0.5 * ($covered / $total));
    }

    /**
     * How unlikely the person is to have seen this already.
     *
     * Uses the precomputed `surprise_score` when Phase 5 has filled it in. Until
     * then, a deliberately crude proxy: something stocked by every shop is
     * something they have already been shown. It is a weak signal and it is
     * weighted as one — but a neutral constant would let the most-stocked
     * bestseller win every tie, which is exactly the failure this whole feature
     * exists to avoid.
     */
    private function surprise(ProductGroup $group): float
    {
        if ($group->surprise_score !== null) {
            return max(0.0, min(1.0, $group->surprise_score / 100));
        }

        return match (true) {
            $group->merchant_count >= 4 => 0.2,
            $group->merchant_count === 3 => 0.4,
            $group->merchant_count === 2 => 0.6,
            default => 0.7,
        };
    }

    /**
     * The taste the brief named that this product actually sits at.
     *
     * The question {@see preferenceFit()} scores, asked one pole at a time so
     * the card can name which one landed rather than report that something
     * did. An editor's tag counts first and a title word second, the order of
     * trust it uses. A pole the brief did not ask for is never reported: the card is
     * about the overlap, not about the product.
     *
     * @param  list<string>  $tags
     * @return list<array{kind: string, value: string}>
     */
    private function matchedTastes(string $haystack, TasteBrief $brief, array $tags): array
    {
        $fits = [];

        foreach ($brief->preferences as $pole) {
            $keywords = Preference::tryFrom($pole)?->keywords() ?? [];

            if (in_array(GiftTags::preference($pole), $tags, true) || $this->mentions($haystack, $keywords)) {
                $fits[] = ['kind' => 'preference', 'value' => $pole];
            }
        }

        return $fits;
    }

    /** @param list<string> $needles */
    private function mentions(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * How close a product is to the taste the brief described.
     *
     * Several poles may be asked for and any one of them matching is a
     * match: they are one taste, not a list of requirements. An editor's
     * `preference:` tag beats a title word, for the reason every tag does:
     * a feed says "eiken"
     * by accident and an editor says `preference:natural` on purpose.
     *
     * The opposite pole is not scored against the product. A person who
     * asked for "cosy" and is shown something sleek has been shown a present
     * that is merely not what they said, and the rest of the brief is a
     * better judge of it than this signal is.
     *
     * A pole the AutoTagger passed on from the product's category (only the
     * factual pairs, Manual/Powered and Natural/Technical, since 2026-11-26) counts
     * between the two: more than silence, less than an editor's word or the title's.
     *
     * @param  list<string>  $tags
     * @param  list<string>  $auto
     */
    private function preferenceFit(string $haystack, TasteBrief $brief, array $tags = [], array $auto = []): float
    {
        if ($brief->preferences === []) {
            // Unasked is not unmet. Same neutral 0.5 every skipped question
            // scores, so a brief that leaves this out is not quietly ranked
            // against one that answered it.
            return 0.5;
        }

        foreach ($brief->preferences as $preference) {
            if (in_array(GiftTags::preference($preference), $tags, true)) {
                return 1.0;
            }

            foreach ((Preference::tryFrom($preference)?->keywords() ?? []) as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return 1.0;
                }
            }
        }

        foreach ($brief->preferences as $preference) {
            if (in_array(GiftTags::preference($preference), $auto, true)) {
                // 0.76 at the default weight of 0.6: the gap between silence and a match, scaled.
                return 0.4 + 0.6 * (float) config('giftcoves.auto_tags.weight', 0.6);
            }
        }

        // Weak evidence: most feeds never describe a look at
        // all, so silence is not a "no".
        return 0.4;
    }

    /**
     * Words a product carries when it suits a particular occasion.
     *
     * Occasions are free text — the wizard offers a few and accepts anything —
     * so this is keyed on the ones people actually type, matched as substrings
     * for the same reason the giftability classifier is: Dutch and German write
     * compounds closed, and `\bkerst\b` matches none of `kerstcadeau`,
     * `kerstpakket` or `Weihnachtsgeschenk`.
     *
     * @var array<string, list<string>>
     */
    private const OCCASION_MARKERS = [
        'birthday' => ['verjaardag', 'birthday', 'anniversaire', 'cumpleanos'],
        'christmas' => ['kerst', 'christmas', 'noel', 'navidad', 'weihnacht', 'sinterklaas'],
        'wedding' => ['bruiloft', 'huwelijk', 'wedding', 'mariage', 'boda'],
        'newborn' => ['baby', 'geboorte', 'newborn', 'naissance', 'kraamcadeau'],
        'housewarming' => ['housewarming', 'nieuwe woning', 'inhuizing', 'hogar'],
        'anniversary' => ['jubileum', 'anniversary', 'aniversario'],
        'thanks' => ['bedankt', 'thank', 'merci', 'gracias'],

        /*
         * The keys `EventType` uses, so the two vocabularies agree.
         *
         * They are still two systems — this matches `recipients.occasion`,
         * which is free text, while `EventType` sits on the list — and that is
         * precisely why the overlap is written out. An occasion typed on one
         * side and chosen on the other should score the same, and `baby` /
         * `newborn` and `thank_you` / `thanks` are the same occasion under two
         * spellings. An unlisted key falls through to matching itself, which is
         * weak rather than broken, so this is about quality and not correctness.
         */
        'baby' => ['baby', 'geboorte', 'newborn', 'naissance', 'kraamcadeau'],
        'thank_you' => ['bedankt', 'thank', 'merci', 'gracias'],
        'graduation' => ['geslaagd', 'diploma', 'graduation', 'abschluss', 'graduacion'],
        'retirement' => ['pensioen', 'retirement', 'retraite', 'jubilacion'],
        'farewell' => ['afscheid', 'farewell', 'leaving', 'despedida'],
        'valentines' => ['valentijn', 'valentine', 'valentin'],
        'mothers_day' => ['moederdag', 'mother', 'maman', 'madre'],
        'fathers_day' => ['vaderdag', 'father', 'papa', 'padre'],
    ];

    /**
     * Does this product suit the occasion?
     *
     * Weighted at **zero by default**, and that is the point rather than an
     * oversight. `occasion` was collected by the wizard, carried through the
     * brief and read by nothing for the whole of Phase 4 — a field that looks
     * like an input and does nothing is worse than an absent one, because the
     * person answering believes it changed the result.
     *
     * So it is scored, and given a weight only where it earns one. A profile can
     * raise it; the catalogue is currently too thin in seasonal goods for it to
     * carry real weight without becoming noise, and claiming otherwise would be
     * the "plausible wrong answer" failure the discovery docs warn about.
     */
    private function occasionFit(string $haystack, TasteBrief $brief, array $tags = [], array $crowd = [], float $crowdWeight = 0.75): float
    {
        if ($brief->occasion === null || $brief->occasion === '') {
            // An unanswered question scores 0.5, not 0 — "does not apply" is not
            // "scores badly", and every step after the first is skippable.
            return 0.5;
        }

        $occasion = mb_strtolower($brief->occasion);

        // An editor said so; no need to find the word in the title.
        if (in_array(GiftTags::occasion($occasion), $tags, true)) {
            return 1.0;
        }

        // People's lists for this occasion hold it; see list-signals.md.
        if (in_array(GiftTags::occasion($occasion), $crowd, true)) {
            return $crowdWeight;
        }

        $markers = self::OCCASION_MARKERS[$occasion] ?? [$occasion];

        foreach ($markers as $marker) {
            if (str_contains($haystack, $marker)) {
                return 1.0;
            }
        }

        // Absence is weak evidence: most good presents are not labelled with the
        // occasion they suit, and a real penalty would rank the whole catalogue
        // below a handful of novelty items with "kerst" in the title.
        return 0.45;
    }

    /**
     * Whether an editor tagged this product for the person the brief
     * describes: who they are to the giver, and how old they are.
     *
     * The relationship is free text, folded to lower case and compared as
     * it is: "mother" meets `recipient:mother`, "my mum" meets nothing. The
     * age band is one of the fixed groups the wizard offers, the same
     * strings an editor tags with, so "13-17" meets `age:13-17` and a stored
     * value from before the groups existed meets nothing. Nothing recognised
     * scores neutral rather than badly, the same rule every skipped question
     * follows. One signal for the two because they answer one
     * question, "is this for them", and a product tagged for a teenager
     * given to a teenager is as right as one tagged for a mother given to a
     * mother.
     *
     * @param  list<string>  $tags
     */
    private function recipientFit(TasteBrief $brief, array $tags, array $crowd = [], float $crowdWeight = 0.75): float
    {
        $asked = [];

        if ($brief->relationship !== null && trim($brief->relationship) !== '') {
            $asked[GiftTags::RECIPIENT] = GiftTags::recipient($brief->relationship);
        }

        if ($brief->ageBand !== null && in_array($brief->ageBand, GiftTags::AGE_BANDS, true)) {
            $asked[GiftTags::AGE] = GiftTags::age($brief->ageBand);
        }

        if ($asked === []) {
            return 0.5;
        }

        foreach ($asked as $tag) {
            if (in_array($tag, $tags, true)) {
                return 1.0;
            }
        }

        // People's lists for this kind of person hold it. Only ever a lift:
        // a crowd tag for somebody else is no evidence against, because a
        // product can suit many people and the crowd only says who it suited.
        foreach ($asked as $tag) {
            if (in_array($tag, $crowd, true)) {
                return $crowdWeight;
            }
        }

        // A product tagged for somebody else, or some other age, is weak
        // evidence against; an untagged one is no evidence at all.
        foreach (array_keys($asked) as $vocabulary) {
            if (array_filter($tags, fn (string $t) => str_starts_with($t, $vocabulary.':')) !== []) {
                return 0.45;
            }
        }

        return 0.5;
    }

    /**
     * Maximal Marginal Relevance.
     *
     * Greedy: take the best remaining candidate by
     * `λ·score − (1−λ)·maxPenalty`. λ = 0.65 favours relevance while still
     * breaking up clusters.
     *
     * ## The share, which runs before the penalty
     *
     * Similarity spreads a board across *categories*, which is not the same
     * as spreading it across what the person told us. Someone who said
     * "painting and cycling" can be shown a brush, an easel, a palette knife
     * and a canvas — four categories, one interest, and half the brief
     * ignored (owner's report, 2026-09-14). Scaling the penalty could not fix
     * that: two products of the same interest are already near-identical to
     * the similarity term, so the interest a board opens on keeps winning by
     * raw score long after it has said everything it has to say.
     *
     * So each interest gets a share of the board — `limit ÷ interests with
     * candidates`, rounded up — and while any interest is still under its
     * share, only those are eligible. When every interest has had its share,
     * or nothing eligible is left, the whole pool opens again and the ranking
     * finishes the board. An interest with two good products and a share of
     * four therefore gives its spare seats back rather than holding them.
     *
     * This is the difference between a ranked list and a set of suggestions. It
     * is tested directly — the top picks must be near-duplicates *without* it
     * and not *with* it, because a diversifier that quietly stops working looks
     * exactly like one that works.
     *
     * @param  Collection<int, Suggestion>  $scored
     * @return list<Suggestion>
     */
    private function diversify(Collection $scored, int $limit, SuggestionProfile $profile): array
    {
        $lambda = $profile->mmrLambda;
        $pool = $scored->all();
        $picked = [];

        // The fair share of the board per interest, counted over the
        // interests that actually have candidates rather than the ones that
        // were asked for: an interest the catalogue cannot answer should not
        // reserve seats nothing can fill.
        $interests = $scored
            ->map(fn (Suggestion $pick) => $this->interestOf($pick))
            ->filter()
            ->unique()
            ->count();
        $share = max(1, (int) ceil($limit / max(1, $interests)));

        /** @var array<string, int> $taken interest => picks so far */
        $taken = [];

        /*
         * Each candidate's penalty is kept and raised as picks are made, and
         * each title is cut into words once (2026-11-15).
         *
         * The loop used to work the penalty out from nothing on every round:
         * every candidate against every pick so far, cutting both titles into
         * words each time. For 300 candidates and 24 picks that is 83,000
         * comparisons and 166,000 regex splits, 1.5 to 2 seconds of a gift
         * page's build, measured. The penalty is a maximum over the picks, so
         * raising it by the newest pick alone gives the same number: 7,200
         * comparisons, the same picks in the same order.
         */
        $penalties = [];
        $words = [];

        foreach ($pool as $index => $candidate) {
            $penalties[$index] = 0.0;
            $words[$index] = $this->titleWords($candidate->group->title);
        }

        while (count($picked) < $limit && $pool !== []) {
            $bestIndex = null;
            $bestValue = -INF;

            // Under-share interests first; if none of them can still field a
            // candidate, everything is eligible again.
            $eligible = array_filter(
                $pool,
                fn (Suggestion $candidate) => $this->interestOf($candidate) !== null
                    && ($taken[$this->interestOf($candidate)] ?? 0) < $share,
            );

            foreach (($eligible !== [] ? $eligible : $pool) as $index => $candidate) {
                // Scores are out of 100 and similarity is 0-1, so the penalty is
                // scaled to the same range or it would never bite.
                $value = ($lambda * $candidate->score) - ((1 - $lambda) * $penalties[$index] * 100);

                if ($value > $bestValue) {
                    $bestValue = $value;
                    $bestIndex = $index;
                }
            }

            if ($bestIndex === null) {
                break;
            }

            $chosen = $pool[$bestIndex];
            $picked[] = $chosen;
            $interest = $this->interestOf($chosen);

            if ($interest !== null) {
                $taken[$interest] = ($taken[$interest] ?? 0) + 1;
            }

            unset($pool[$bestIndex]);

            // How like the newest pick each remaining candidate is.
            foreach ($pool as $index => $candidate) {
                $penalties[$index] = max($penalties[$index], $this->similarity($candidate, $chosen, $words[$index], $words[$bestIndex]));
            }
        }

        return $picked;
    }

    /**
     * The interest a suggestion counts against its share.
     *
     * `primaryInterest` is the first *term* that matched, which is the
     * interest's name only when an editor tagged the product and the angle
     * query the text matched otherwise — "airfryer", "powerbank". Sharing the
     * board out over those spreads it across queries and leaves the interests
     * as lopsided as before, which is exactly what it looked like on staging
     * before this was fixed: seven of eight from one interest. The slot is
     * the thing the person actually named.
     */
    private function interestOf(Suggestion $pick): ?string
    {
        return $pick->matchedInterests[0] ?? null;
    }

    /**
     * How alike two suggestions are, 0 to 1.
     *
     * Category and brand dominate because they are what a person actually
     * notices — two headphones from different brands still read as "you showed
     * me headphones twice". Title overlap catches the rest, and matters most
     * where the feed's category field is empty, which is often.
     *
     * @param  list<string>  $wordsA  the title's words, from {@see self::titleWords()}
     * @param  list<string>  $wordsB
     */
    private function similarity(Suggestion $a, Suggestion $b, array $wordsA, array $wordsB): float
    {
        $score = 0.0;

        if ($a->group->category !== null && $a->group->category === $b->group->category) {
            $score += 0.6;
        }

        if ($a->group->brand !== null && $a->group->brand === $b->group->brand) {
            $score += 0.2;
        }

        $score += 0.4 * $this->titleOverlap($wordsA, $wordsB);

        return min(1.0, $score);
    }

    /**
     * A title as its distinct words of three letters or more.
     *
     * @return list<string>
     */
    private function titleWords(string $title): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($title), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // Two-letter tokens are model numbers and noise words; they make
        // unrelated products look similar.
        return array_values(array_unique(array_filter($words, fn (string $w) => mb_strlen($w) > 2)));
    }

    /**
     * @param  list<string>  $a  distinct words
     * @param  list<string>  $b  distinct words
     */
    private function titleOverlap(array $a, array $b): float
    {
        if ($a === [] || $b === []) {
            return 0.0;
        }

        $shared = count(array_intersect($a, $b));

        // Jaccard, so a long title cannot look similar to everything just by
        // containing more words. Both lists are distinct, so the union is the
        // two sizes less what they share.
        return $shared / (count($a) + count($b) - $shared);
    }

    /** LIKE wildcards inside user text are literal characters, not operators. */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }
}
