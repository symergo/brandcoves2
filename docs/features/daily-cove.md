---
name: The Daily Cove
area: Discovery / Content
status: Active
date_added: 2026-08-08
---

# The Daily Cove

**Daily Picks and buying guides, merged into one daily edition written as an article.**

Supersedes the separate Phase 5 (Daily Picks) and Phase 6 (buying guides).

## Why merge them

Kept apart, each has a hole the other fills:

- **Daily Picks alone gives no reason to come back.** Novelty wears off in about a week. A daily
  product feed is something people visit twice.
- **Buying guides alone have no audience on publish day.** They are pure evergreen SEO — real value,
  but a guide published to nobody takes months to earn its first visit, and nothing about them makes
  anyone return.

Together: the guide gets a daily audience the day it drops and evergreen traffic forever after; the
picks get a permanent, indexable home instead of scrolling into nothing.

## The shape: one article a day

### The editorial, with the products inside it

A theme, then prose, and each product rendered under the paragraph that names it with a
`[[product:N]]` token; whatever the prose does not name keeps the grid below. `EditionPresenter`
does the pairing through `App\Services\Editorial\ProseCards`. Why the page stopped being an article
followed by a grid, and the rules the pairing follows, are in
[product-cards-in-prose.md](product-cards-in-prose.md).

### The featured guide

Each edition points at one article Cove, `daily_pick_sets.featured_cove_id`: the market's most
recently published guide, seasonal guide or advice article (`EditionBuilder::featured()`). The
edition no longer builds a guide. Topics are still mined from what people searched on the site
(`RefreshTopicQueue` runs `TopicMiner::mine()` and seeds the seasonal topics every morning, see below), but each
guide is its own Cove, planned, curated and built through the planner; see
[cove-planner.md](cove-planner.md).

This is where the SEO value lives. Every edition has a permanent URL, so the archive is a growing
corpus of indexed pages. Ninety days in, that is ninety pages per market that did not exist before.

### The address

`/{market}/tips/{slug}` — `/nl-nl/tips/de-laatste-vakantiedag`.

One word for every market. `tips` reads in all four languages the site is written in, and it is short
enough not to dominate the path. See `Market::coveSegment()`.

It used to be `/daily/`, which was worse: a path segment is read by a person deciding whether to
click and by a search engine deciding what the page is about, and "daily" did neither job outside
`/en`. The site's own name for the section — The Daily Cove — is not the answer either, because
nobody searches for "cove". The brand keeps the page, the heading and the newsletter.

Between those two it was localised per market — `cadeautips`, `idees-cadeaux`, `gift-tips`,
`ideas-regalo` — for about two hours on 2026-09-03. That version optimised harder for search and paid
for it in every other way: four strings to keep in step, a route pattern that had to admit all of
them, a rule about one market's word appearing in another's URL, and `CoveKind::path()` needing the
market passed through a dozen call sites. Collapsed to one word deliberately and **early**, while the
URLs were hours old and barely crawled. The same decision a month later would have meant abandoning a
real archive rather than an afternoon's worth of it.

Two words were considered and rejected. `cadeau-van-de-dag` for length — seventeen characters in
every archived URL to say what the slug and the page already say. `gift-ideas` because it is the
persona shelf.

### Three names for one page

The page has three names and they are deliberately not the same string:

| | what it is | example |
|---|---|---|
| `h1` | the edition's editorial name | De laatste vakantiedag |
| `og:title` | the same — a social card is not a search result | De laatste vakantiedag |
| `<title>` | the name plus a phrase people type | De laatste vakantiedag — cadeautips · GiftCoves |

Collapsing them is the trade everyone assumes they have to make: keep the writing and rank for
nothing, or stuff in keywords and sound like every affiliate site. It is a false choice. The tags are
separate mechanisms — `<title>` comes from the React page's `<Head>`, `og:title` from `PageMeta` —
so the writing keeps its voice *and* the search result carries the keyword.

`site.daily.seo_title` holds the pattern, per market, because it is copy. The brand suffix is
appended by the Inertia title callback and is not repeated in the string.

**The slug follows the headline, and is not separately keyword-stuffed.** That is a decision, not an
omission. The address already reads `/nl-nl/tips/…`, so a slug carrying the same words gives
`/tips/cadeautips-de-laatste-vakantiedag` — the keyword twice, adjacently, which is the
clearest over-optimisation signal there is. The slug instead inherits whatever the headline gained.

**No mood titles (owner, 2026-11-25: "Dont use mood titles").** The title names the products, two
or three categories as people search them ("Schetsboeken, aquarelverf en tekentablets", not
"Slecht tekenen, met plezier"), or the day's real name when it has one ("Moederdag", "Black
Friday", "Winterzonnewende", not "Voor je moeder", "Echt goedkoper", "De langste nacht"). The voice
moved to the blurb and the article. That day all 64 rotation themes, 26 named days and the fallback
list were renamed in the four languages (`site.daily.day_themes`, `.observances`, `.themes`), with
the 536 draft plans from that date on and that day's four editions. The archive followed the same
evening (owner: "Yes"): 195 editions by the same map, and 47 one-off mood titles the writer or a
session had made up ("Griezelig bakken", "Where the small things live") renamed one by one after
their search phrase. Titles that were already a day's name or a product ("Werelddierendag", "LEGO
voor volwassenen") stayed. Slugs are never rewritten, so no address changed. The
writer's naming prompt (`EditionBuilder::theme()`) says the same. When the title already holds the
search phrase, the `<title>` is the title alone, so "Tekentablet: Schetsboeken, aquarelverf en
tekentablets" does not happen (`DailyCoveController::titleSays()`). Titles stay under about 55
characters so they fit a search result.

**A rotation day is named after its own finds (2026-11-25, the same evening).** Owner: "The daily
Christmas gifts, gift sets and wrapping paper doesnt match the products". The theme copy names the
theme's three search words, but the finds are whichever of them the catalogue had that day: baby toys
and a toothbrush gift set under "wrapping paper", no watercolour under "aquarelverf". So a rotation
day (an evergreen `Observance`) is titled by the model from its finds (`EditionBuilder::nameTheFinds()`,
one call per market per day under the `daily_picks` cap): two or three categories that are in the
list, never one that is not. The copy is the fallback with the model off. A named day keeps its
name, which is true whatever was found. The search phrase now comes over by theme key
(`theme-drawing`) as well as by title, since the title varies. The archive had the copy's titles for
a few hours: 162 editions whose title named a product they did not hold were retitled one by one
from their products that evening, by hand.

The naming call's ceiling is 400 tokens, not the ~15 a title needs: the model may think before it
answers, and thinking counts against the ceiling. At 100, be-fr's answer was cut off on its first
morning (2026-11-26), and the day fell back to "Cadeaux de Noël, coffrets et papier cadeau" over
baby sets and slippers. That edition was retitled by hand.

**A thin day is topped up from Amazon (2026-11-25).** Fewer than six finds on the theme: the rest
comes from Amazon's search on the day's words, shown as Amazon cards without a price, in be-nl,
be-fr and nl-nl only. Details and limits: amazon-compliance.md, "Amazon on a thin Daily".

The rule before that, kept for the record: the theme prompt required the title to **name something
concrete** — the occasion, the room, the category, or who it is for. "The last day of the holidays"
names a mood; "the last day of the school holidays" names a thing. Both are honest and only one is
findable. The prompt also forbids stuffing in "gift", "present" or "buy", because the page and its
address already say that.

**Three addressing rules, all load-bearing:**

- **The dated form redirects to the named one.** `/{segment}/2026-08-29` → `/{segment}/{slug}`, 301.
  Registered *before* the slug route, or `2026-08-29` is swallowed as a perfectly valid slug.
- **Everything under `/daily/` is kept forever** and redirects in **one hop** to its final address —
  not via the new dated form. Those URLs are indexed and sit in three months of digest emails, and a
  redirect chain costs link equity.
- **Every retired spelling still resolves.** The routes are declared once under a `{market}` prefix
  and the pattern admits the current word plus `Market::HISTORICAL_SEGMENTS`; anything that is not
  the current word is a 301, not a 404. That list is not per-market on purpose —
  `/es/cadeautips/...` was never a valid address, but redirecting it costs nothing and is one fewer
  rule to hold.

Two traps worth knowing if you touch this. `CoveKind::path()` takes the market as a **required**
argument — a leftover from when the segment varied by market, kept because it makes the dependency
explicit if it ever varies again. And Laravel binds controller arguments **by position, not by
name** — the segment and legacy dated routes carry different parameter lists, so they are two
methods rather than one with an optional parameter. Sharing a signature hands `$date` the segment,
which 404s a URL whose route is registered and whose regex matches.

### The archive: every edition in one list (2026-10-02)

`/{market}/tips/archive` lists every published Daily of the market, newest first, grouped by month,
thirty to a page, each card with the edition's first four pictures, its date, title and blurb.
Today's edition is the first card, with the "Cove van vandaag" badge. `DailyArchiveController`,
page `Daily/Archive`.

**Why it exists.** The owner asked for an archive of all daily Coves. Until
then the column had no index: `/tips` is today's edition, and the past ones were reachable only
through the six cards in its rail or by their own address. The sitemap lists the archive too, so
crawlers reach editions older than the rail's six.

**Which link goes where** (settled the same day, after a first version sent the menu to the
archive; the owner: "they should link to the cove of the day and mention the archive where
logical"):

- A link **named after the column** ("Cove van de dag" in the Discover menu, the home page's Coves
  card, the 404 page, the tile in My Coves) opens **today's edition**.
- A link that means **all of them** opens the archive, labelled "Alle Coves van de dag"
  (`coves.daily_all`, which until then read "Lees de editie van vandaag"): the daily band on
  `/coves`, the "more Coves" band under an edition (`CoveRail`) and "Alle edities" on Discover.
- **Today's edition mentions the archive** where a reader would look for it: beside the
  "Cove van de dag · date" line at the top of every edition, and under today's Cove on the home
  page, next to "Bekijk de vondsten van vandaag".

**One word, `archive`, in every market**, like `tips` itself: it reads in all four languages and
sits under a segment that is already English. The route is declared **before** the edition slug
route, or `archive` would be read as an edition's name; a retired segment (`cadeautips/archive`)
301s to `tips/archive` in one hop. Only `published()` editions appear, which keeps tomorrow's out.
Each page is its own canonical, because page two lists other editions than page one.
`DailyCoveTest::the_archive_lists_every_published_edition_newest_first` covers it.

## The column beside the article

Three cards, from `lg` up, stacking under the article below it. The article keeps
its `max-w-2xl` measure — prose past roughly 70 characters a line is harder to
read — and the column uses the space that cap was already leaving empty.

**The whole edition body goes in the left column, not just the prose** — and
that is what lets the rail stay a rail. When the column held the header and the
editorial alone, the split was balanced on the assumption that the writing would
always run long enough to reach past the cards beside it. It does not: the
29 Aug 2026 edition published with `editorial` empty, because nothing had
written it yet, so the column ended a few lines under the headline while the
sticky rail ran on for another eight hundred pixels — and the finds grid,
sitting outside the two-column grid, waited below all of it. The page read as a
headline, a void, and then the products.

With the finds and the guide inside the column it is the taller of the two
whatever the copy does, which is the way round that cannot leave a hole. Only
the cards for the recent editions and the subscribe box under them stay full width,
below both columns — see [cove-rail.md](cove-rail.md), which is where the archive strip that used to
run across the bottom of this page went.

**Biggest drops right now.** "Newest highest discounts" is two orderings that
fight: the deepest discount in the catalogue may be a month old, and the newest
may be 4% off. Sorted by discount *within* a fortnight's recency window, so the
column is both fresh and worth looking at rather than a stale hall of fame. Every
figure is against our own previous price, never a shop's crossed-out price — the
same rule the badges and the brand pages hold to, and the reason a saving shown
here can be defended.

## Six finds, three across

`picks.per_day` is **6** because the grid is three wide and stops at two rows.
Seven left one card alone on a third row, which reads as a product that failed
to load rather than as the end of the list — the count is a layout fact before
it is an editorial one.

Three is what the column can hold. Sharing the container with a 20rem rail
leaves a card at 240px, and the price and the save control need 184px on the row
they share; four across was measured at 175px a card, which does not fit, and
buying the width back by moving the grid outside the column would cost the rail
the article beside it. Two across below `lg`. The grid slices to six as well as
configuring to six, because editions built when the count was 7 are still in the
archive, and a plan can carry live Amazon items on top of its catalogue picks.

Products the editorial *names* are not in this grid — they render as figures
inside the prose, under the paragraph that is about them — so a well-written
edition shows fewer than six cards here. That is the intended trade: the grid is
what the article did not get to.

**Thumbs, not faces.** The two reactions render 👍 and 👎; they were 🤯 and 😐.
Read at a glance beside a price, "is this any good" carries where "did this
astonish you" did not. `Reaction`'s case names and the `mindblown_count` /
`meh_count` columns keep the old vocabulary deliberately — renaming them is a
data migration across `pick_reactions` and two counters for a change nobody can
see, and `Reaction::emoji()` is the one place the two spellings have to meet.

### The theme fills the page, and the curator's picks are not trimmed — 2026-09-04/05

Until now the theme was **a bias, not a filter**: themed finds led, and every slot they did not fill
was topped up from the general surprise pool, ordered by `surprise_score` across the whole market.
The argument for it was that a page that did not appear is worse than one where two of six finds are
off-theme.

That is a fair trade at two of six and a different thing entirely at four of six, which is what
nl-nl published on 4 September 2026. The plan was a home-gym theme with a five-product shortlist and
45 matching products in the market; the edition carried two dumbbells and then a party game, a
children's laptop, a pizza peel and a set of skate wheels — the four highest-scoring oddities in the
catalogue that morning. A reader who opened an article about home gyms found four things with no
relation to it, which does not read as serendipity. It reads as a page assembled by nobody.

**Two rules were doing this together, and both changed.**

1. `spread()` allowed **one product per category** and applied that to the curated shortlist as
   well. The feed's categories are leaf labels, so a themed day is one or two of them: the curator's
   five products were three *Dumbbells* and two *Hometrainer*, and three of the five were dropped
   before the engine added anything. **Curated products are now the trim's `lead`** — on the page
   whatever it decides, in the curator's order. Their categories still count as spent, so the engine
   does not pile a fourth dumbbell onto a shortlist already three deep in them, but nothing a person
   chose is discarded by a ranking rule. Curation exists to override the engine's judgement, and
   "one per category" *is* the engine's judgement.
2. Everything `spread()` could not fill from the theme came from the general pool. Now the trim
   **backfills from the remaining themed candidates** instead, so a Cove returns what its own theme
   can carry, however short that is.

Together they turn the gym edition into the curator's three dumbbell sets, their two exercise bikes,
and one more gym product — instead of one dumbbell set, one bike and four strangers.

Worth knowing if you are reproducing this: the first fault needs a **rich** candidate pool to appear
at all. `spread()` ends with a backfill pass, so on a thin day the products its variety pass skipped
came straight back and the shortlist survived by accident. It only lost products when the page filled
before the backfill ran — which is exactly what a market-wide surprise pool guarantees.

**The pool survives as the floor that keeps the column publishing at all**, and the threshold is
`picks.minimum` — the same number the builder refuses to publish under. Below it there is no edition,
so an off-theme find is the difference between a padded page and no page, which is the one trade
where padding wins. That floor is load-bearing rather than theoretical: the observance calendar's
queries are **Dutch**, deliberately (`config/observances.php` says so), so on an unplanned day in
`en` or `es` the themed lane matches nothing at all and the whole edition is the pool.

**Superseded for Dailies on 2026-09-27:** a themed Daily is no longer padded at all, because the
padded page published under World Tourism Day with nobody having looked. See
[An uncurated day reads its theme strictly](#an-uncurated-day-reads-its-theme-strictly-2026-09-27).
The floor still holds for gift personas.

**Gift personas too**, since 2026-09-05 — `SurpriseSelector` fills both. The reason is sharper
there than on a Tuesday: a persona page is titled after a person, so a high-scoring stranger under
*The herbalist* is not serendipity, it is a page that does not know who it is about. Buying guides
are unaffected; they use `LadderSelector`, which never had a surprise lane.

Locked plans are unaffected — they never reached the selector. Nor is the guide side: `LadderSelector`
already treated the shortlist as an untrimmed lead and spent its one-per-brand rule around it, which
is where the shape of the fix came from.

### An uncurated day reads its theme strictly (2026-09-27)

Nobody curated the Dailies for 25 to 28 September 2026. `bc:plan-coves` had drafted a plan for each
day (search words only, no shortlist), and the 06:00 build filled them from those words. On World
Tourism Day ("Werelddag van het toerisme", words `koffer`, `reisadapter`, `nekkussen`) be-nl
published a tablet car holder, a suitcase, a Nanoleaf light kit, **a vibrator**, a STANLEY
gereedschapkoffer and IRWIN gatenzagen "in koffer". nl-nl got a travel adapter and a travel iron,
then two DeWalt drill sets, a laser level and a Littlest Pet Shop set.

Two things let them through. The themed lane matched on `products.search_vector`, which carries
the **description**: the vibrator, the light kit and the car holder mention a suitcase somewhere
in theirs. And a word match cannot tell a suitcase from a tool case or from the case a drill is
sold in. The ranking then made it worse: the lane is ordered by surprise score, and the strangest
product that mentions "koffer" is never a suitcase.

**The rule, in `App\Services\Cove\ThemeRelevance`** (a pure class; `ThemeRelevanceTest` holds the
real titles):

| Rule | Why | Stops |
|---|---|---|
| Only the **title and the category** count, never the description | A description names everything the product is near: where it fits, what it comes in. The title and the category say what it *is* | the vibrator, the light kit, the car holder |
| A match right after `in`, `met`, `incl.`, `inclusief` (two words back) does not count | "in koffer" is the packaging; the product is a hole saw | IRWIN gatenzagen, the DeWalt sets, "microscoop met koffer" |
| A compound counts when the word is its **last** part (Dutch puts the kind of thing last), unless its first part is on a short list of trades that borrow the noun: tools, storage, toys and crafts, beauty | a reiskoffer and a handbagagekoffer are suitcases; a gereedschapskoffer, dokterskoffer or knutselkoffer is lexically a koffer too, and no spelling rule tells them apart, so they are named | STANLEY gereedschapkoffer, toy doctor's cases, a kofferdiepvriezer (the word is first, not last) |
| A word under four letters never ends a compound, and counts **in the category only** | "pet" ends "trompet"; in a title it is as often the English word or a PET bottle | a pet-hair vacuum on hat day |
| A **category** match ranks above a title-only match, surprise within each | the category is the feed's statement, the title the seller's advert. Title-only "koffer" still admits a fireproof document case and a toy, and those outscore everything filed under Reiskoffer | the long tail of odd title matches |

Checked against the local be-nl catalogue: World Tourism Day now draws a roof box and five
suitcases filed under Reiskoffer; before the category rule it was a fireproof case, a camera case, a
toy, packing cubes, luggage labels and a travel plug.

**Being wrong in the strict direction is the cheap way round.** A real suitcase the rule misses is
one candidate fewer among dozens; a tool case it lets through is a page that looks assembled by
nobody. The list of trades is the part most likely to need a line added; add it with the title that
needed it.

Where it applies: the engine's own picks on a **Daily**, whether the day has a plan or not, and so
also the suggestions the curation screen and `bc:plan-coves` make for one. It does not apply to:

- **Curated products** (`cove_plan_items`). Curation overrides the engine, and this is the engine's
  judgement. A person who puts a tool case on a travel day meant it.
- **Gift personas.** They use the same selector with the old full-text match. A persona is built on
  demand from a plan a person approved; the Daily is the one kind that publishes at 09:00 whether
  anybody looked or not. Worth revisiting if a persona ever shows the same failure.

**No padding under a theme, either.** The general pool used to fill a Daily that its theme could
not carry to `picks.minimum` (above). A themed Daily is now never padded: short of the minimum
nothing publishes, the plan for the day says so, and the column keeps showing the last edition. A
Daily with no search words at all still takes the pool, because it makes no claim to be about
anything. **The cost is deliberate and large for some markets:** the calendar's words are Dutch, so
an uncurated day in `en`, `fr` or `es` usually matches nothing and publishes nothing. Those markets
now publish a Daily only when somebody curates or writes one.

The database side only narrows (`title` or `category` `ILIKE` each word, which the title's trigram
index serves) and over-fetches ten times the page, because the tool cases and toys it lets through
outscore the real matches; the class decides.

### No more strangers on a themed day (2026-10-04)

nl-nl's uncurated "Iets warms" of 2 Oct 2026 (words waterkoker, thermosbeker, chocolademelk)
published a MEDION freezer between five kettles; the writer itself called it the odd one out. The
owner asked whether Dailies still pick "surprise" products. Three causes, three fixes:

- **A feed filed the freezer under the category Waterkoker**, and `ThemeRelevance` ranked a category
  match above everything. There is now a stronger tier, **title and category both**
  (`ThemeRelevance::BOTH`), ahead of category alone and title alone. A product both name cannot be
  a filing mistake; a mis-filed one now only fills a page the real matches cannot.
- **Nothing asked whether the product is a gift.** `SurpriseSelector` now reads `giftable()` on
  every lane (themed, full-text and the fallback pool), so the 82,942 products the category rule
  judged not a gift stay off unattended Dailies. Not `worthShowing()`: that one keeps exactly those
  categories. It also drops what is over the €500 gift ceiling, which a curator can still pick.
- **The writing instructions in code still said "a daily column about unusual products"** and
  "points at the odd thing at the back of the shelf". Production's override (owner, 2026-09-01)
  already says "products that fit the topic of today"; `Defaults::DAILY_SYSTEM` and `THEME_SYSTEM`
  now say the same, so a fresh database and the never-overridden title slot no longer ask for
  curiosities.

Within a tier the order is still `surprise_score`, which on a themed day means "the less common
of the on-theme products". `ThemeRelevanceTest::a_product_filed_under_the_theme_ranks_below_one_whose_title_agrees`
pins the freezer.

### One size of a product, never each of them (2026-10-02)

Shops list every size and colour of a product as its own product, with its own barcode, so the
catalogue holds "Alwero Sloffen Basic Mono Naturel 37/38", "39/40" and "41/42" as three. On 2 Oct
2026 the "Naar binnen" (going indoors) theme matched only slippers. The one-per-category rule gave
up after one, and its backfill then filled be-nl with the same Sonic slippers three times and be-fr
with three sizes of one Alwero slipper.

`App\Services\Cove\VariantKey` gives the sizes and colours of one product one key: the title
without size and colour words, without the numbers that are sizes (37/38, "maat 42", "500 ml"), cut
to its first five words. Other numbers stay, because "iPhone 15" is not "iPhone 16".
`SurpriseSelector::spread()` takes one product per key in both passes, the backfill included. The
category rule is a preference the backfill may give up; this one is not, because a shorter page
reads better than a page that shows one thing three times. The curator's shortlist is still kept
whole, but its keys count as taken. Tests: `VariantKeyTest`, and
`DailyCoveTest::a_cove_shows_one_size_of_a_product_not_each_of_them`.

### No prose, no page (2026-09-27)

The same morning be-nl published **with no editorial at all**: the writer was called, nothing usable
came back, `editorial_source` was stored as `none`, and the page went out as a headline over six
products. Nothing anywhere said so.

`EditionBuilder::build()` now **holds** a Daily whose editorial came back empty, whatever the reason:
AI switched off, the day's cap spent, a refusal, a timeout, or an answer with no editorial in it.
Held means:

- **Nothing is written.** No edition row for a new day; an edition that already published (an
  earlier build of the same day) is left exactly as it was, so a rebuild that fails never trades
  real prose for none. The same rule `refreshCopy()` holds for guides.
- **The site shows the last published edition.** The front page and `/tips` already ask for "the
  latest published Daily", which is how they behave on a fresh deploy with none; `SendCoveDigest`
  looks for the day's edition and sends nothing without one.
- **The owner is told.** The plan for the day (approved, or the draft `bc:plan-coves` made) gets
  `last_build_failed_at` and a `last_build_note` saying why, which the planner shows on the state
  badge and the calendar shows as "not published". The next build that works clears it.

An **authored plan is never held**: its prose is on the plan, and `editorial()` returns it without
asking the model. That is the way to publish a Daily with AI off.

Why not publish bare and flag it: the column is an article, and a list with a title is the version
of it that a reader arriving from search judges the site by. A day with no new edition costs one
morning; a bare one sits in the archive under a permanent URL.

`picks.require_editorial` (`DAILY_REQUIRE_EDITORIAL`, default on) turns the hold off, for a machine
where the model is deliberately off and a bare page is wanted anyway. Production should leave it on.

**Not diagnosed:** why be-nl's writer returned nothing on 27 September. The job log and the
`ai_usage` rows for `daily_picks` that morning are the place to look: a spent cap, an error, and an
answer cut off at `maxTokens` (2200, for six paragraphs) all end the same way, and the hold now
covers all three.

### Only what you can buy

An edition is built once and served all day, and forever after in the archive.
Nothing re-checked stock at render, so a pick that sold out at eleven carried on
being presented as an ordinary buyable product — price, shop count and a save
button — for the rest of its life. The finds are now filtered on `in_stock` at
render, on the Cove, on the front page's four, and in the digest email, where an
out-of-stock pick is counted into "and more on the page" rather than named.

**Hidden here, dimmed in a guide** — the opposite treatment, deliberately. A
guide is a ranked list whose copy names each entry, so removing number three
breaks the writing; `GuideController` marks it unavailable instead. A Cove's
finds are a set, and one fewer card costs nothing. The prose keeps its link
either way: a product page for something out of stock is a real page, with the
price history and the restock alert on it.

### Why percentage alone is the wrong ranking

Shipped on percentage alone, the column filled with silicone phone cases. A €25
previous price down to €4.70 is an honest 81%, and a useless thing to put beside an
article. The percentage was never the problem; what it was applied to was.

Four filters, in `giftcoves.deals`, each removing one kind of junk:

| Rule | Removes |
|---|---|
| `min_price` €20 | Cheap things whose percentage says more about the price point than the offer |
| `min_saving` €10 | Big percentages hiding small money |
| `comparable()` | A previous price from one shop — that is the shop's opinion, and a discount against it is its marketing |
| `worthShowing()` | Printer cartridges, beside gift writing on a gift site. Not `giftable()`: a deal is a deal at any price, and a heavily discounted expensive thing is the best row this column can carry. See [giftability.md](giftability.md) |

Then **one product per brand**, over-fetching ten times the limit so the cap does
not leave the column short. Six covers from one maker is one fact repeated six
times — the same reasoning as taking one feed per advertiser rather than the six
largest feeds.

The result on the live catalogue went from four phone cases in the top six to a
robot vacuum at €599 → €299. `DailyDealsTest` pins each rule, because thresholds
rot silently as a catalogue changes and nothing on the page would look wrong.

### The subscription card had no copy at all

`cove.subscribe_*` resolved to nothing, in all four languages, because a second
`'cove' => [...]` block — the Gift Cove, added months later — silently replaced
the first. PHP takes the last value for a duplicate array key and says nothing.
The Gift Cove block is now `gift_cove`, and
`no_language_file_declares_a_top_level_key_twice` fails the build if it happens
again.

## The price guess, and its removal

The edition opened with a game: one product with its price hidden, a few tries, feedback in bands,
then a shareable emoji grid. Removed in August 2026 at the owner's request.

Recorded because the removal cost two specific things, and anything proposed to replace it should be
measured against them rather than against a blank page:

- **The return reason.** Streaks were the only mechanism that made yesterday's visit predict today's.
  Novelty alone wears off in about a week; a daily product feed is something people visit twice.
- **The share artefact.** A row of squares is a *score*, not a link-beg — no spoiler, so posting it
  costs the poster nothing, and the same puzzle for everyone that day makes a posted result a
  conversation. The subscription email and the archive now carry the whole return loop by themselves.

Gone with it: `ChallengeController`, `PriceHunt`, `GuessBand`, `ChallengeAttempt`, the
`POST /{market}/daily/{date}/guess` route, the builder's compliance-gated subject selection, the
`challenge` key on the editorial API, the puzzle flag on the home page and in the digest email, and
the `daily.hunt_*` copy in four languages.

**The schema is still there, deliberately.** `challenge_attempts`, and `daily_pick_sets.challenge_*`.
Migrations here are forward-only and non-backwards-compatible changes go through expand/contract, so
dropping the tables in the same deploy that removed the code would leave a rollback facing a schema
the previous image cannot read. The drop is a separate, later migration; nothing writes to them now.

## The calendar: a theme for every day

An edition that opens with "Today's picks" and nothing else gives nobody a reason to return, so
**every date of the year resolves to a theme**. Two mechanisms, deliberately unlike each other:

| | Named days (`config/observances.php`) | Evergreen themes (`config/cove_themes.php`) |
|---|---|---|
| Count | ~100 | ~54 |
| What it claims | A fact about the date | Nothing about the date |
| Failure mode | Wrong in public, once a year, forever | None — "the desk reset" is true on any Tuesday |
| Copy | Hand-written, checked | Hand-written, seasonal |

`ObservanceCalendar::themeFor()` returns the named day if there is one and falls through to
`ThemeRotation` otherwise. `on()` still answers the narrower "is this a *named* day?", for the places
where only a named day should count — nobody is counting down to the desk reset. `upcoming()`, which
listed the named days ahead for a "coming up" strip, was removed on 2026-09-14: the strip was never
built and nothing called it.

### Where the named days come from, and where they do not

**Not the UN international-day list.** It is the obvious source for filling 365 slots and it is the
wrong one: a large share of it is atrocity remembrance and disease awareness — Holocaust Memorial
Day, the Srebrenica genocide, victims of enforced disappearances, World AIDS Day. Real dates, and not
shopping occasions. Putting "today's finds" under a genocide remembrance banner is the kind of
mistake that ends up in a screenshot.

The list is drawn from the commercial and playful calendars instead — food days, fandom days, hobby
days, retail moments. One test decides an entry: *would a reader be pleased, rather than appalled, to
be sold something today?*

### How a date gets an evergreen theme

`ThemeRotation` shuffles the themes eligible for the month with a seed of (year, month, market), then
hands them out by day of month. Consequences worth knowing:

- **Deterministic.** The same date always yields the same theme, so a plan drafted in January still
  matches the edition built in June. `bc:plan-coves` would otherwise describe editions that never
  appear.
- **No repeat inside a month**, because the eligible pool is always longer than any month. A test
  asserts this — add a seasonal theme while removing an all-year one and that is what tells you.
- **Markets diverge.** The market is in the seed, so five markets do not run one identical calendar.
- Sorting is by `hash(seed, key)` rather than a seeded `shuffle()`, because `mt_srand`'s sequence is
  not guaranteed stable across PHP versions and this ordering has to survive an upgrade.

### Seasonal run-ups

A month tag is too coarse for the thing that actually sells: the weeks *before* an event. Nobody buys
a Halloween costume on 31 October, and the first warm weekend in May is when a paddling pool stops
being a silly idea. So a theme may carry a `window` of `MM-DD` dates (wrapping the year end if `to`
precedes `from`), and while the window is open its themes take roughly **one day in three** —
enough that the season is unmistakable, not so much that the site becomes a costume shop for a
fortnight. Named days still win outright, so 31 October is Halloween and not its trailer.

Windows in place: early summer, poolside, barbecue season, holiday packing, back to school,
pre-Halloween, autumn indoors, the Sinterklaas run-up (`be-nl`/`nl-nl` only), gift season, and the
January reset.

The slot decision is `hash(seed, day) % 3`, not `day % 3` — modulo on the day number would put the
seasonal slots on identical dates in every market and every year, which reads as a pattern the second
time you look.

### Copy, and what may be missing

Titles are mandatory in all five markets: `Observance::title()` falls back market language → English
→ **null**, and a theme with no title is simply not a theme, which the builder already handles. The
one-line blurb is optional and deliberately does **not** fall back to English — a Dutch heading with
an English sentence under it looks broken in a way a missing sentence does not. `LocalisationTest`
exempts exactly that one key shape and nothing else.

`fr` and `es` currently carry titles only. The AI editorial pass fills the prose; with `AI_ENABLED=false`
a theme runs with a title and no blurb, which is correct rather than broken. (An edition with no
*editorial* is a different matter: it is held, see [No prose, no page](#no-prose-no-page-2026-09-27).)

An evergreen theme is passed to the model as "today's angle … this is NOT a named day", because told
"the occasion: cosy" a model writes "today we celebrate cosiness" and invents a holiday.

## Curation: the products are chosen first

Since 2026-08-29 a plan carries an **ordered shortlist with a reason per product**, curated on its
own screen before the article is written, and the writer is told to cover it. This replaced
`cove_plans.pinned_group_ids` — a jsonb array of ids edited through an `ILIKE` dropdown that could
only see what had already been ingested.

The three things it changed here:

- **`finds()` reads `cove_plan_items`**, in the curator's rank order, instead of the pinned array.
  Curated products still lead and are still exempt from the 90-day repeat memory, for the unchanged
  reason: the point of curation is to override a score, so a pick the ranker could veto would not be
  curation.
- **`pick_mode` decides what the engine may add.** `open` tops the edition up to `picks.per_day`, from the theme alone, read strictly and never padded (above);
  `locked` publishes exactly the shortlist, in order, with `spread()` skipped so the variety trim
  cannot reorder a hand-built list. The publish floor is now `picks.minimum` in config rather than a
  literal 3, so the curation screen can warn about a short locked plan before the morning build
  (06:40 since 2026-09-28).
- **The editorial prompt is handed the shortlist and its notes.** Every edition, curated or not, is
  told to write about every product in its own paragraph; what curation adds is the order and the
  reason each product is on the list. That rule used to flip — see
  [product-cards-in-prose.md](product-cards-in-prose.md) for why it stopped.

The full reasoning is in [cove-curation.md](cove-curation.md).

## The other kind of Cove

A **gift persona** is the same object with no date — built by this builder, from a plan curated on
the same screen, and served at `/{market}/gift-ideas/{slug}`. `daily_pick_sets.drop_date` is
therefore nullable, which introduced the one trap worth knowing about before touching any query in
this feature: Postgres sorts `ORDER BY drop_date DESC` **NULLS FIRST**, so every listing that means
"the daily column" now has to say `->daily()`. See [gift-personas.md](gift-personas.md).

## Compliance

Prices shown in an edition follow the ordinary rules: a source that requires a live re-fetch and
prohibits retained pricing is never displayed from storage. See
[amazon-compliance.md](amazon-compliance.md).

The game used to add a stricter constraint — its subject had to be a product whose price could be
*frozen* for twelve hours and then scored against — and `Source::allowsPriceTracking()` gated
selection for it. That gate is gone with the game; the general rule is unchanged.

## AI

The theme line and the edition's editorial are the AI-touched parts of a Daily, written in the
nightly `BuildDailyEdition` job under the `daily_picks` cap. Guide copy is written when the guide
itself is built (`BuildCove`, `PublishDueCoves` or `bc:refresh-guide-copy`) under `guide_copy`.
With `AI_ENABLED=false` themes fall back to the curated rotation and guides to `GuideWriter`'s
template copy. **A Daily does not publish bare**, since 2026-09-27: with the model off (or capped,
or failing) only an authored plan publishes, and an unwritten day is held with a note on its plan
([No prose, no page](#no-prose-no-page-2026-09-27)). The site still works: it shows the last
edition. Choosing the picks involves no model at all. See [ai-invariant.md](ai-invariant.md).

**Prose written by an author beats all of it.** A `cove_plans` row may carry the edition's editorial,
and when it does the builder uses it verbatim and skips the model entirely — not as a seed to
rewrite, not as a fallback. It lives on the plan rather than the edition because the edition's copy
is an output that every rebuild overwrites, and an author's words have to survive that. Written
through [the editorial API](editorial-api.md), a Cove therefore costs nothing in AI spend at all.

### Getting the prose back: `bc:refresh-guide-copy`

An edition is rebuilt every day, so a theme written during an AI outage is replaced by the next
morning's run. **A guide is not.** It is written once at publication and nothing revisited it, so a
guide built while the model was unreachable kept its template copy permanently, and no symptom on the
page said so: it renders, it simply has no editorial in it.

That was not hypothetical. Until `AiClient` stopped reading the answer out of `content[0]` — a
`thinking` block on any prompt long enough to warrant one — every guide fell back to the template
while the usage table showed successful calls, real token counts and zero errors.

`bc:refresh-guide-copy` re-attempts the prose. Daily at 04:40, eight guides a run, which clears a
backlog inside a fortnight without competing with the 06:00 editions for the day's budget. It also
serves as the monthly freshness pass the build plan calls for, since that is the same operation on a
different trigger.

Three rules it holds to:

- **The shortlist is never re-chosen.** Only the words change. Re-picking products would reorder a
  page Google has already indexed, and the new copy would describe a guide nobody ranked.
- **Existing copy is never traded for the template.** `EditionBuilder::refreshCopy()` asks whether
  the writer's answer `isFromModel()`, and a run that could not reach one leaves the guide exactly as
  it was. Without that, every capped run would quietly strip prose from good guides.
- **The cap is checked per guide, not once up front.** Other features share the day's budget. Running
  on past it makes one failed call per remaining guide, each logged as if the model had let us down.

Guides with no editorial at all are served before stale ones. A stale but real paragraph is in far
better shape than none, and the cap means a run usually cannot have both.

## Schema

- `daily_pick_sets` — theme, editorial, `featured_cove_id` (the article this edition points at;
  replaced `guide_id`, dropped 2026-09-06), `kind` + nullable `drop_date`/`slug` (see gift
  personas), and the disused `challenge_*` columns above
- `daily_picks` — the finds, with their reaction counts
- `challenge_attempts` — disused; awaiting the contract migration
- `guide_topics` — the mined and seasonal topic queue. `guides` and `guide_items` were dropped by
  `2026_09_06_000100_the_guides_tables_retire`; a guide is now a `daily_pick_sets` row of kind guide
- `cove_plans` — the plan, with `kind` and `pick_mode`
- `cove_plan_items` — the curated shortlist, ordered, each with the reason it is there

## Status

Active. Editions build nightly and publish at the configured drop time.

---

## The build was being retried to death, and only on the big markets

Fixed 2026-09-01. `/be-nl/daily` had answered **404 on production since the market launched**, while
`/en/daily` and `/nl-nl/daily` served normally. There was no error page, no alert and no obviously
broken job — the edition simply did not exist.

`config/queue.php` shipped Laravel's stock `retry_after` of **90 seconds**. Every long job in
`app/Jobs/` declares its own `$timeout` well above that — `BuildDailyEdition` 900s, `IngestFeed`
3600s. Redis does not abort a job when `retry_after` elapses; it decides the worker died and releases
the job to somebody else, while the original keeps working. The attempt counter climbs underneath it,
and `$tries = 2` is spent after two releases. Horizon's own log is the whole story:

```
06:00:01 App\Jobs\BuildDailyEdition ..... RUNNING
06:01:32 App\Jobs\BuildDailyEdition ..... RUNNING     <- released at 90s, re-reserved
06:03:04 App\Jobs\BuildDailyEdition ..... RUNNING     <- and again
06:03:04 App\Jobs\BuildDailyEdition ..... 5.44ms FAIL <- MaxAttemptsExceeded
```

**Why only some markets.** The build scans the market's catalogue. `en` holds 16k product groups and
finishes in about 2m25s — over the 90s line, but its first attempt still completed and deleted the
job before the retries could kill it. `be-nl` holds 114k and `be-fr` 101k; those never won that race,
and failed every single morning. Which is why the symptom read as "the Belgian markets have no daily
column" rather than as a queue setting.

It was never only the Cove. `IngestFeed`, `GroupProducts`, `RefreshBrandStats` and `ScoreSerendipity`
fill `failed_jobs` with the same exception for the same reason — every job on this queue that walks
the catalogue.

`retry_after` is now **3900** (`IngestFeed`'s 3600 plus headroom).
[tests/Unit/QueueRetryAfterTest.php](../../tests/Unit/QueueRetryAfterTest.php) reads every
`$timeout` out of `app/Jobs/` and fails if any of them reaches it, because the next break will arrive
via a different file: somebody raises a timeout to give a growing catalogue room, and breaks a queue
setting they never opened.

The accepted cost: a job orphaned by a worker that really did die now waits 65 minutes for its retry.
Everything here is scheduled daily and idempotent, so a late retry is cheap — a guaranteed daily
failure was not.

**Since 2026-09-28 the 3900 applies only to the slow queues.** Horizon runs four supervisors, and
the Daily builds on `editorial`, read through the `redis-long` connection (3900 s); visitor jobs on
`default` are read through `redis` with 180 s, so a visitor job orphaned by a dead worker is retried
in three minutes rather than an hour. `QueueRetryAfterTest` now checks each job against the
connection that reads its own queue. The build itself moved from 06:00 to 06:40, after the editorial
automation, and is `ShouldBeUnique` per market and day. See [speed.md](speed.md), "Background work".

**Still open.** `nl-nl` hit the real 900s timeout on 2026-09-01 (`15m 1s FAIL`), so the build itself
is getting slow as the catalogue grows; raising `retry_after` stops the retry storm but does not make
that job finish. And `es` genuinely has no catalogue — `Edition skipped: not enough finds
{"market":"es","found":0}` — so `/es/daily` is a correct 404 until that market has products.

## Stored prose and cached lists (2026-09-27)

The edition's prose is rendered with its links when the edition is built and stored in
`daily_pick_sets.rendered_prose`; the page reads it instead of rebuilding the link allowlist per
view. An edit made outside the builder shows at once (the stored value carries a fingerprint of the
text and falls back to a live render). The lists that name today's edition (`/coves`, Discover,
the rail) cache for minutes, are forgotten when an edition is built, and never outlive the drop
time. Why each piece is shaped that way: [speed.md](speed.md), "Cove pages".

## The topic mining left the build job (2026-11-14)

be-nl had no Daily Cove on 12, 13 and 14 November and be-fr none on 13 and 14, with nothing on the
plan to say why. `BuildDailyEdition` mined the search log before it built: one product count per
searched topic (`TopicMiner::availableProducts()`). On a catalogue grown to 1.6 million be-nl groups
each count took 48 to 318 seconds (Postgres slow-query log, 14 November), the job spent its whole
900 seconds counting and was killed before the build began. A job killed by its timeout writes
neither an edition nor `last_build_note`, which is why the plans showed nothing. It is the failure of
August again (see `TopicMinerSupplyTest`), reached by a different road.

- **The build no longer mines.** `BuildDailyEdition` builds and nothing else. The edition never read
  the topic queue; it only waited for it.
- **`RefreshTopicQueue` is on the schedule**, one market every twelve minutes from 08:15 UTC, after
  the builds and the publishing. It seeds the seasonal topics first, then mines, and logs
  `Topic queue refreshed`. It is the same job the "Refresh queue" button dispatches.
- **The count itself is fast again.** Measured on production the same day (5.8 million products):
  `SELECT DISTINCT group_id ... LIMIT 30` made Postgres walk the whole `products_group_id_price_index`
  with the text match as a filter, never touching the text index. A common word finished in 0.6s; a
  rare one ("bofix", 143 matching products) was cancelled after 120 seconds, and topics are mostly
  rare words. The DISTINCT now sits outside the LIMIT, and for this statement the planner is kept off
  sequential and b-tree scans (`SET LOCAL enable_seqscan / enable_indexscan = off`), which leaves the
  bitmap scan of the text index: no match 4ms, "bofix" 0.5s, "lego" 0.8s, "zwart" 1.4s.
- **And one count cannot take minutes.** Each runs under a 30-second statement timeout. One that runs
  out keeps the number the topic already had, or counts as enough (30) for a new topic, and logs
  `Topic supply count ran out of time`.

## New opening and ending (2026-12-29)

See [all-coves.md](all-coves.md), "The Coves pages in the poster look".
