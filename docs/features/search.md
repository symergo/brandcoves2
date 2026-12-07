---
name: Search & offer comparison
area: Search
status: Active
date_added: 2026-08-07
---

# Search & offer comparison

Postgres does the searching. No Elasticsearch, no Meilisearch — one fewer service to run, back up
and keep in sync, and the catalogue is well within what Postgres handles comfortably.

## Two mechanisms, because they fail differently

### 1. Full-text — ranked term matching

`products.search_vector` is a **stored generated column**, so the vector is computed once at write
time rather than on every search.

```
setweight(title,       'A')   -- a term in the title outranks
setweight(brand,       'B')   -- the same term in the brand, which outranks
setweight(category,    'C')   -- the same term in a merchant's category string, which outranks
setweight(description, 'D')   -- the same term mentioned somewhere in the copy
```

Two things this had to get right:

- **Stemming is language-specific.** A Dutch stemmer will not reduce `chaussures` to `chaussure`.
  `bc_text_config(market)` maps the market to `dutch` / `french` / `spanish` / `english`.
- **`unaccent()` is declared STABLE, not IMMUTABLE**, so Postgres refuses it in a generated column or
  an index. Pinning the dictionary explicitly (`bc_unaccent()`) makes the call genuinely immutable.
  Without this, `creme` cannot match `crème` — not optional in a catalogue spanning three languages.

Offers are indexed rather than groups: offers carry per-merchant titles and categories, so indexing
them gives better recall than the group's single denormalised title.

> **Careful:** `bc_search_vector()` is baked into a stored generated column. Changing that function
> does **not** rewrite existing rows. That needs an explicit backfill migration.

#### Descriptions, at weight D

Added 2026-08-10 by `2026_08_10_000500_add_description_to_the_search_vector`. `products.description`
had been written on every ingest since the catalogue existed and read by nothing — so every fact a
merchant stated about a product but left out of the title was unfindable. In the test fixture alone,
"ruisonderdrukking" appears in two descriptions and no title.

**D is the right weight, and the ranking does not actually read it.** Postgres' multipliers are
A=1.0, B=0.4, C=0.2, D=0.1, so a description mention is worth a tenth of a title mention — the
correct ratio. But `SearchService::orderByRelevance()` sorts on `word_similarity()` against the
*group's* title, not on `ts_rank`, because the vector lives on offers and ranking through it would
mean a correlated subquery per row. That works in our favour: a product matched only through its
description scores near zero on title similarity and lands at the back by construction. The weights
and the sort agree here by luck rather than design, which is why
`a_title_match_outranks_a_description_match` exists — it is what will catch the ordering breaking if
the sort ever moves to `ts_rank`.

**What got worse, deliberately.** Recall went up, so common words in descriptions ("draadloos",
"garantie") now match products they did not before. Result counts rise and the tail of a long result
set is weaker. That is the trade, not a side effect.

**The description is truncated to 2000 characters** in SQL, matching the cap
`BolConnector::description()` already applies at its own boundary. Without it one verbose Awin
advertiser contributes ten times more index than bol does for the same product. Applied in the
function rather than per connector so it also covers rows already in the table.

**Why the migration drops and re-adds the column.** Postgres 16 cannot alter a generation expression
— `ALTER COLUMN … SET EXPRESSION` arrived in 17 — so the column has to go and come back. That is not
a workaround with a cost attached; it *is* the backfill, and it is the answer to the warning above.
Re-adding recomputes the vector for every existing row, which `CREATE OR REPLACE FUNCTION` alone
never would. The price is an ACCESS EXCLUSIVE lock for a table rewrite plus a GIN rebuild — seconds
at tens of thousands of offers per market. Past a few million this wants revisiting as a second
column plus `CREATE INDEX CONCURRENTLY` and a switch.

### 2. Trigram — typo tolerance

**Query with the `<%` (word_similarity) operator, not `%`.**

`%` uses `similarity()`, which compares **whole strings**. Measured against a real product title:

| | score |
|---|---|
| `similarity('blutooth koptelefon', 'Draadloze Bluetooth Koptelefoon met ruisonderdrukking')` | **0.298** |
| `word_similarity(...)` same pair | **0.696** |

Postgres' default `similarity_threshold` is 0.3, so the whole-string comparison lands *just* under it
and a perfectly reasonable typo returns nothing. `word_similarity()` asks the question actually meant
— does this query match some run of words *inside* the title — and the same `gin_trgm_ops` index
serves both operators, so this is a query-side fix, not an indexing one.

`config('giftcoves.search.trigram_threshold')` is **0.45**: below Postgres' 0.6 word-similarity
default so single misspelled words still match, but not so low that unrelated products leak in.
Still the starting value: it was chosen with two rows in the table and has not been re-tuned against
the real catalogue.

**The threshold is a session setting, not a WHERE clause.** `AppServiceProvider` issues `SET
pg_trgm.word_similarity_threshold` on every Postgres connection, because `<%` compares against that
GUC and nothing the query can say. See the section below for why that matters more than it looks.

**Only when the words find less than a page (2026-10-25).** On production, with 1.6 million be-nl
groups, the fuzzy title match took 1.7–3.3 s per term, against 8–110 ms for the word match. The
trigram index hands back about 27,000 candidates for a two-word term like "handschoenen leer", and
Postgres re-checks every one. It ran twice per new term, for the results and the filter counts,
so it was most of a search's time. Now `SearchService::needsFuzzy()` first asks the word branches
for up to `search.fuzzy_below` (24, one page) ids, and the fuzzy title branch joins the union only
when they find fewer. A typo finds next to nothing by words and still gets the net
(`kopltelefon` above); a correctly spelled term already fills a page and loses only a weak tail that
ranked last anyway. The fuzzy match on the *written* title (`display_title`) always runs: it covers
few rows and costs ~30 ms. Guarded by
`SearchTest::the_fuzzy_match_joins_only_when_the_words_find_too_little`.

**The count stops reading offers early (2026-12-07).** That count is a UNION, and a UNION reads every
row of its branches before the outer LIMIT applies. A common word matches offers in every market
("usb": 166,000 offers in the 11 GB `products` table), and each was fetched only to be dropped for its
market. On production "USB" (nl-nl) took 25.6 s and "Pop" (be-fr) over 30 s, past the 20 s web
ceiling, so those searches failed. The count's offers branch now has its own LIMIT of 25 offers per
product counted (600 for a page of 24): 0.15 s and 1.0 s, same count. The margin covers products sold
by many shops; if it is ever too small, the count comes out low and the cost is an unneeded fuzzy
match or shop fetch, never a wrong result.

The results (and the filter counts, which read the same match) stop too, at `search.offer_scan_limit`
(3,000 offers in the market; owner's OK, 2026-12-07). With only the count capped, "Pop" still failed on
production: its result list read every offer with the word before ranking them. 3,000 offers were
read in 1.4 s in be-fr and 7.8 s cold in nl-nl, where fewer of the word's offers are in the market. The
cost: a word that common is ranked from the first 3,000 matching offers the index returns, not from
all of them; that still fills far more pages than anybody reads, and ordinary terms match fewer offers
than the cap and are unchanged. Guarded by `SearchTest::the_capped_word_count_limits_the_offers_branch`.

## Why the text predicate is shaped the way it is

**Rewritten 2026-08-16.** Search on staging measured **13–21s per query**; it is now well under a
second. Nothing about *which* results come back changed — the fix was entirely in how the same
question is asked. The four causes compounded, and no one of them was sufficient on its own.

Measured on staging before the change, and the shape of the evidence is worth keeping:

| Request | Before |
|---|---|
| `/be-nl/search?q=lego` | 13.4s |
| `/be-nl/search?q=zzzqqxnothing` (no results at all) | 10.8s |
| `/be-nl/search?q=1234567890128` (a GTIN — skips the text predicate) | **0.46s** |
| `/be-nl/search` (no term) | 0.82s |

The GTIN row is the one that localises the problem: it still calls the live connectors and still
renders the whole Inertia page, and it is fast. A zero-result query costing 10.8s says the same thing
from the other side — the time was spent *finding nothing*.

### 1. The tsquery config came from the row

`websearch_to_tsquery(bc_text_config(products.market), ?)` derives the dictionary from the scanned
row's own column. An index scan computes its search key **once** and then descends the index, so the
query-side operand has to be constant for the scan. This one is not: you would need the row in hand to
build the key you were going to use to find the row. Postgres therefore demotes it from `Index Cond`
to `Filter` and parses a fresh tsquery **per row**.

```
websearch_to_tsquery(bc_text_config(p.market), 'lego')   →  Filter, 23086 rows removed    820ms
websearch_to_tsquery(bc_text_config($1), 'lego')         →  Bitmap Index Scan               9ms
```

`bc_text_config` being `IMMUTABLE` does not help — immutability governs constant-folding, not whether
an expression references the scanned row. Binding the market as a parameter is enough, and it keeps
the language map in SQL: a PHP copy of it is a second source of truth that can disagree with the
generated column.

### 2. The threshold was written as a function call

`word_similarity(?, title) >= 0.45` is an ordinary function call in a comparison. No index answers it,
so it forces a sequential scan on its own. It existed only because `<%` reads its cutoff from a
session GUC defaulting to 0.6 while we want 0.45 — so the threshold moved to the session and the
clause was deleted. `<%` alone is now both indexable and correct.

### 3. One unindexable branch in an `OR` poisons all of them

`A OR B OR C` needs an index path for **every** branch before Postgres can union the bitmaps. One
branch without one means every row gets visited regardless — at which point the indexes the other
branches could have used buy nothing. The isolated trigram clause was a 30ms Bitmap Index Scan; the
identical clause inside the `OR` was part of a `Seq Scan … Filter`. The index was not disabled by the
`OR`, it was made pointless by its neighbours.

Fixing 1 and 2 is **not sufficient**, and this is the trap: a correlated `EXISTS` can never be a
bitmap branch, so the `OR` would still have forced the scan. The predicate is therefore a `UNION` of
two *uncorrelated* id selects — one per index — which is what lets each side use its own and lets the
result be hashed once instead of probed per row.

`applyTextMatch()` keeps its original signature so `facets()` can still apply it to a different base
query; the branches live in a subquery precisely so this stays a predicate rather than becoming a
pipeline every caller has to thread.

### 4. It all ran five times per page

`->paginate()` is two queries (a `count(*)` and the page), and `facets()` rebuilt the same predicate
three more times — brands, merchants, price. 13.4s ÷ 5 ≈ 2.7s each, and `view=store` adds a sixth via
`storeLanes()`, which measured +2.9s. That arithmetic closing is what confirmed the model.

Facets are now cached on `SearchQuery::facetCacheKey()` — market, term and in-stock only, because
those are the only inputs that reach them. They deliberately ignore the active filters so the sidebar
cannot erase its own options, which is exactly what makes every brand, price, sort and page variant of
one term share an entry. The cost is a sidebar that can trail the grid by `facet_cache_ttl`, since a
search folds live offers in and moves `merchant_count`.

### What this cost elsewhere

Lowering the session threshold to 0.45 widens **every** `<%` in the codebase, not just search's.
Nothing re-checks against `trigram_threshold_strict` any more. Its readers (Discover's anchor
lookup, and `RelatedSearchQuery::for()`, removed 2026-09-05) are gone, and the key in
`config/giftcoves.php` is unread.

The `word_similarity()` calls in `ORDER BY` — `SearchService::orderByRelevance()` and
`LadderSelector` — are unaffected. The GUC sets the operator's cutoff, never the function's return
value, so all ranking is untouched.

`SearchTest::a_typo_below_the_postgres_default_threshold_still_finds_the_product` is the regression
guard. It asserts the GUC arrived *and* searches `kopltelefon`, which scores 0.500 against the Sony
title: it matches at 0.45, misses at 0.6, and is not a word any dictionary stems, so full text cannot
quietly cover for the trigram branch and pass it for the wrong reason. The older typo test scores
0.818 and would pass either way.

## Offer comparison

Built in Phase 2:

- Merges the stored index (Awin, ingested hourly) with a live bol query, Redis-cached for `live_cache_ttl` (six hours since 2026-10-25, 15 min before).
- Live results are grouped into the stored graph **on the fly** — an incoming bol offer with a
  matching EAN joins an existing group and immediately becomes comparable.
- Results render as **group cards**: *"from €X · 3 offers across 2 stores"*.
- `store_lane_cap` = 8 per merchant in the "by store" view, so one recently-ingested merchant with a
  huge feed cannot monopolise every slot.

### Live shops: three rules for speed (owner, 2026-10-25)

For every live source a market has (`ConnectorRegistry::liveFor()`), not bol by name:

1. **No fuzzy match once a live shop answered.** `needsFuzzy()` returns false while
   `bc:search:shops-answered:{market}:{term}` is set (for `live_cache_ttl`, only when the shops
   answered with something, stored or shown live) **and the word match finds at least 6 products** (`SearchService::FUZZY_AFTER_SHOPS_BELOW`; at least one until the owner set 6 the same evening, after "houten tolletje" dropped from 24 results to 4).
   A thin term used to pay for both the shop wait (up to 3 s) and the fuzzy match (2–3 s); the fuzzy
   match's near misses are not worth it once the shop supplied real products. If the shops find
   nothing, the fuzzy match runs as before, so a typo still finds its product. The "at least one"
   came the same evening, from production: a shop's own search returns products whose titles need
   not contain the word, so its answer can leave the word match empty, and "kabouterlamp" went from
   24 fuzzy results to none, cached for 12 hours. The count is redone after the shops' products are
   stored. Guarded by `when_the_shops_answer_matches_no_words_the_fuzzy_match_still_runs`. "Thin" itself is now the capped word-match count (`isThin()`), not the
   id list, so a thin term's search is computed once per request instead of before and after the
   shop's answer. With filters on, the id list still decides.
2. **The queued fetch merges instead of retiring** (`foldLiveIntoResults()`). It used to retire the
   term's cached results every time, so the next visitor recomputed the whole search, also when the
   shop added nothing (a term took 0.5 s on its first view and 4.4 s on its second). Now: nothing new
   → nothing retired. Something new → the term is retired (so sorted and filtered views pick it up)
   and the plain list, with the new products appended, plus the old filter counts, are written
   straight under the new generation, so the plain page is not recomputed. A brand page's job still
   retires as before.
3. **No live call for a crawler, except a search engine.** The search and brand pages pass
   `askShops: Crawlers::mayAskShops(user agent)`. A crawler walking new terms cost a live API call
   and a queued job per page, for nobody; it now sees what is stored. Google and Bing are the
   exception (owner, the same day, after asking about SEO): what they see is what they index, and on
   a term little is stored for they would see an indexable empty page (a "soft 404") where a person
   sees the shop's products. The session-cookie half of the search-log test is deliberately not used:
   a person arriving from Google has no cookie on their first request and must still get the shop's
   products.

Covered by `SearchThinLiveTest` (rules 1 and 3) and `SearchLiveQueueTest` (rule 2).

### While a search waits (owner, 2026-10-25)

**A person no longer waits for the live shops.** On a thin search the request used to ask the shops
itself (up to `inline_live_timeout`, 3 s) before the page rendered. Now `search(deferThin: true)`
returns the stored results at once with `SearchResult::deferredShops` set (the shop names; the marker
is not taken), and the controller adds `live` as an Inertia **deferred prop**. The browser requests
it straight after the page is shown; that follow-up request runs the ordinary thin path (takes the
marker, asks the shops, folds, skips the fuzzy match if they answered) and returns the results, how
many products were added, and a worded notice (`search.live_added`, plural on the server).
- **Found online, shown first** (owner, the same day; first built at the bottom). `Search.tsx` puts
  the added products above the ones already shown. "We kijken ook bij bol.com…" and then "20
  producten van bol.com, eBay toegevoegd" are said in the one line under the search bar (the same
  `SearchStatus` that says "Even zoeken…"), laid over the margin so nothing moves, and the notice
  goes after six seconds (owner, the same evening; first a line above the grid). That pushes the shown cards down once, a layout shift the owner
  accepted: it only happens on a thin search, with few cards to push. An empty first page shows
  placeholder cards instead of "nothing found" while the shops are asked.
- **The by-store view too.** Its lanes come from their own query (`storeLanes()`), not from the
  results, so at first the shops' products never reached it and a store view that started empty
  stayed empty (found by the owner). The follow-up now sends the lanes again when the view is
  `store`, and the page puts the shops with products found online first, as in the grid.
- **A search engine gets the whole page in one response** (`deferThin` is false for Google and
  Bing): what it sees is what it indexes, and the SSR HTML holds everything.
- **Logged once.** The follow-up runs the search again; it uses `SearchQuery::unlogged()`.
- **The follow-up computes only `live`.** It returns right after the stored search (which says what
  the page showed, from the id cache the first request filled), before the Coves row, the related
  words, the filter counts, the signals per card and the page copy: Inertia merges `live` into the
  page on screen, so the rest would be computed and thrown away. Guarded by
  `the_follow_up_computes_only_the_live_answer` (a CoveMatches fake that must not be called; a query
  count would not do, the extras are partly cached by then).
- A term asked within the window (`live_cache_ttl`) defers nothing: its answer is already stored.

**While the page itself loads** (`Components/SearchWait.tsx`): after 300 ms placeholder cards
replace the old results, and one line appears under the search bar: "Even zoeken…", then from 1 s
funny lines about how the search is going that name real shops ("Even rondneuzen bij Coolblue…",
"Zoekkabouters rennen van bol.com naar Krefel…"), every 2.5 s. Owner's choices, the same day:
- **Under the search bar, moving nothing.** The line is laid over the margin under the bar
  (`absolute`), so it appears and disappears without shifting the page. One line, truncated; every
  line was checked to fit a 360 px phone with the real shop names.
- **Funny, with shops, not tips.** Tips about the page came first and were replaced. The shops are
  the market's biggest by offers (`WaitShops`: a 1% `TABLESAMPLE`, about 1 s on be-nl, cached a
  day), so the names are the shops the search really looks through.
- **Random.** Lines and shops are shuffled for every search; no line repeats before all have
  been shown. Only "Even zoeken…" is announced to screen readers.

**The gift-search reading is one sentence** (`SearchController::intentSentence()`): "We geven je
cadeau-ideeën met douchegel voor je partner." instead of "We lezen dit als" over chips. The person
is the word typed, with "je"; the words go in as typed, because a plural cannot be made reliably for
any word in four languages. The chips that removed one piece each are gone; "Zoek toch gewoon op
deze woorden" stays.

Covered by `SearchThinLiveTest`.

### The shop filter means two different things, and the by-store view needs both

**Fixed 2026-08-30.** Selecting a shop left the other shops' lanes on screen.

`storedQuery()` applies the merchant filter as an `EXISTS` over offers, which selects **groups**: a
product qualifies when *any* of its offers is from a selected shop. That is deliberate and stays —
the shopper is asking "who has this at Coolblue", not "which products are Coolblue-exclusive", so
the Krefel price stays on the card as the comparison the site exists to make.

`storeLanes()` then took those group ids and split **every** offer on them by merchant. The
qualifying groups drag all of their other offers along, and each of those became a lane, so a shopper
who deselected Krefel still got a Krefel column. The filter has to be applied a second time inside
the lane query, where it means "which shops get a column" rather than "which products qualify".

It is the same predicate reading differently by view: in the grid an unselected shop's offer is a
number on a card the visitor asked for; in lanes it is a whole shop they said no to.

The `PARTITION BY` cap runs after the narrowing, so a filtered view still shows up to
`store_lane_cap` per remaining shop rather than a share of it.

### The lane rows show the discount

**Fixed 2026-08-30.** `discountPercent` was on the payload — lanes and the grid are both built by
`SearchController::card()` — but the lane row is a bespoke compact `<li>`, not a `ProductCard`, and
simply never rendered it. The same result looked full-price in one view and reduced in the other.

It renders as a bare `−20%` trailing the price rather than the grid's badge over the image: the lane
is 224px wide and its thumbnail 56px, which leaves room for a suffix and none for a badge or a second
line. The visible text drops the translated ":percent% off" wording because it does not fit, so the
full phrase is carried on `aria-label` — otherwise a screen reader reads a price followed by an
unexplained negative number. The sign is U+2212, matching the Daily Cove and Discover, not a hyphen.

Making it visible surfaced a second thing: **a saving under one percent floored to `0` and rendered
as `−0%`**, a badge that claims nothing while looking exactly like one that claims something.
`ProductGroup::discountPercent()` now returns null there — the floor is still right, it is the zero
that was not a discount. Discover already carried a client-side `> 0` guard for this, which was the
symptom being patched where it showed rather than where it came from. `EditionPresenter` keeps a
guard of its own because it reads the `daily_picks.discount_percent` column the builder wrote, so it
still meets zeros stored before the fix.

### The lane headers carry the shop's mark

`storeLanes()` returns a list of `{merchant, groups}` rather than a name-keyed map, so the column
header can show a logo — and because two merchants from different sources are allowed to share a
display name, which a map would silently merge into one lane.

`Merchant::faviconUrl()` supplies it: `logo_url` when one was stored, otherwise a favicon guessed
from the merchant's own domain, and **never** the affiliate network's icon — Awin's mark on every
column identifies nothing, on the one view whose job is telling shops apart. Because the guess is
only a guess, the client hides the image `onError` rather than checking first; the name alone reads
as a shop, an empty box reads as a broken one. Measured on dev, two of five shops resolve a mark.

The header also **lost its product count**. The lane is capped at `store_lane_cap`, so a shop with
four hundred matches and one with exactly eight both said "8" — a number that described the cap
rather than the shop.

### The rail folds, and gets out of the way entirely in the by-store view

> Since 2026-09-26 neither view has a rail: the filters sit behind one Filters button in both, as they
> did in the by-store view below. See [Filters behind a button](#filters-behind-a-button-coves-above-and-what-others-keep-2026-09-26).

Brand and shop are up to 15 options each, so the two lists are thirty rows above the switches. Each
`Facet` is now collapsible, open by default — a filter nobody can see is a filter nobody uses — with
the count of its active options on the header, so a folded list cannot quietly hold something that is
changing the results. The open/closed state is not persisted: a remembered collapse would greet the
next search with a rail folded shut for reasons that no longer apply.

### The by-store view has no rail at all: the shops are the control

Every other view is a rail plus a grid, and the grid reflows — take 16rem off it and the cards get
narrower. Lanes do not reflow: they are fixed-width columns that scroll sideways, so the rail costs a
whole shop's column on precisely the view built to hold shops side by side. Measured at a 1440px
viewport, the results area goes from 832px beside the rail to 1128px without it.

Widening it exposed an older bug in the strip. A grid item's default `min-width: auto` is its
content's intrinsic width, and the strip's content is every column laid end to end — so the track
grew to hold all of them, the strip never became narrower than its contents, and its `overflow-x-auto`
had nothing to scroll. **The body scrolled sideways instead**, `document.body.scrollWidth` 1204 on a
390px viewport. `min-w-0` on the results section is the fix.

So this view drops the rail and gets **`ShopChips`** instead: a row of pills above the lane strip, one
per shop, each carrying the same mark as the column it governs. The chip and the column are the same
object a few pixels apart, so "drop this shop" is one click on the thing you want rid of rather than
a hunt through a checkbox list that looks nothing like it.

**Three chip states, not two.** "Shown because nothing is filtered" and "shown because you picked
it" are both true of a column but they are not the same claim, and drawing them alike made the
resting page a row of seven solid pills — a lot of ink to say *no filter is applied*, and it left
`All shops` no way to look like the state it is. So only a deliberate choice is solid: at rest the
shops sit quiet and readable and `All shops` is the one filled chip.

**Why a chip still counts as active when nothing is selected.** The underlying filter is a multi-select that
means *nothing* when empty, and an empty filter shows every shop. Drawn literally that is a row of
hollow chips directly above the evidence that all of them are on. So the chips render what is true of
the page, not what is in the query string. That makes the first click ambiguous and it resolves the
way the row reads: clicking a shop while everything is shown means **only this one**, not "all except
this one" — which would have to write every other shop into the URL and would silently exclude any
shop that appears later. Deselecting the last one returns to all, so no sequence of clicks can empty
the strip through this control alone. `All shops` is a chip rather than a "clear" link because it is
the same kind of thing as its neighbours: one of the row's mutually reachable states.

Everything that is *not* the shop axis — brand and the two switches — sits behind a **popover** at the
right of the same row, because none of it belongs to this view in particular. A popover and not a
block: opened as a block it pushed the whole lane strip down the page, so reading a filter cost you
sight of the thing you were filtering. Measured, the lanes now move 0px when it opens.
`FilterPanel` is shared with the rail so both render one definition, and `showShops` is false here —
a shop facet in the popover would be a second control for the state the chips already own.

**On a phone the two views share one arrangement** (owner's ask, 2026-09-14). The by-store view
used to open on a phone with the title first and a small round "Filters" button beside the chips,
opening the popover, while the grid view opened with the full-width "Filters and sort" bar above
the title, opening a sheet: the same two things in two places, and switching views moved them. Below
`lg` both views now show the bar above the title and open the sheet (with `showShops` false in the
by-store view, since the chips under the title own the shops); the popover is `lg`-only. The
popover is a desktop idiom in any case: it exists so the lane strip does not move, and on a phone
the sheet covers the strip whatever it does.

### Shop names lose the country suffix

Feeds name an advertiser per country, so the catalogue holds `Coolblue BE`, `DreamLand BE`,
`Action BE-NL`. That suffix is the network's bookkeeping — which advertiser account the offers came
from — not part of the shop's name, and it tells the visitor something they already know: they chose
the market in the switcher and every price on the page is in its currency. Repeated down a row of
chips and again across every lane header it is noise, and it costs real width in a 224px column where
the name is already truncating.

`Merchant::displayName()` trims it, with `Merchant::withoutCountrySuffix()` as a static form for the
surfaces that read a name off a join (`$offer->merchantName` on the brand and wishlist pages) rather
than a hydrated model — otherwise the same shop is "Coolblue" in one list and "Coolblue BE" in the
next. Only a **trailing standalone two-letter code** goes, optionally bracketed and optionally a pair
joined by a hyphen; anything longer is a word and stays, so `bol.com` and `Bakker Hillegom` are
untouched, and a merchant whose entire name is a code keeps it rather than rendering as a blank
header.

Applied to the chips, the lane headers, the rail's shop facet, the product page's offer rows, the
brand and wishlist live offers, and the shops index. **Not** applied to `merchants.name` itself —
that keeps the feed's spelling, because it identifies the advertiser account when a feed is being
debugged — nor to `Api\CatalogueController` or `StructuredData`, which are data contracts rather than
menus.

### A related-term pill narrows the search without changing the view

The term pills under the search box were linked as `?q=` and nothing else, so clicking one from the
by-store view answered the narrower question back in the grid, and a chosen sort went the same way.
`SearchQuery::withTerm()` already states the rule — *filters, sort and view survive, because the
visitor chose those* — and `toArray()` already knows which of them are worth putting in a URL, so the
link is built from that pair rather than a second hand-rolled parameter list that would drift from
them. There are no filters to carry in practice: `terms()` returns nothing once any are set.

### Brand does not fold

`Facet` takes a `collapsible` prop, and brand passes `false`. It is the list a shopper actually came
to the rail for, and a control one click away from invisible is a worse default for it than a long
list is. The fold earns its place on shop, where the question is often already answered.

### The lanes are cards

Stacked as bare bordered rows under a hairline heading, nothing said where one shop ended and the
next began except the gap between them — and on a strip that scrolls sideways, the reader loses which
column they are in. Each lane is now one surface: rounded, bordered, with the shop's name and mark
banded across the top on `bg-cream`, and the rows inside divided by a hairline rather than boxed
individually (inside a card that already has an edge, a border per row is three nested outlines in
224px). The price took the weight and the title gave it up, because in a column of one shop's stock
the price is the thing being compared. No new colours — all existing palette tokens.

### What the live half is actually asked

**Changed 2026-08-11.** The live sources used to fire on `$query->term`, which meant they never fired
on a brand page — that page filters and does not search. They now fire on `$query->liveTerm()`, which
defaults to the term and which a brand page sets to the brand's name, because none of these APIs
takes a brand filter. See [brand-pages.md](brand-pages.md) for the whole mechanism, including
`BrandAttribution`, which fills in the brand bol never sends and without which those offers would be
stored and then hidden.

Two things changed for the search page as a side effect:

- **The fold is throttled** to once per (market, live term) per `live_cache_ttl`, keyed on
  `SearchQuery::liveCacheKey()`. The connector was already answering from its own cache; the upsert
  and the three grouping statements ran every time regardless. The offers stay folded long after the
  marker expires, so a throttled request renders the same page. Since 2026-09-27 the fetch and the
  fold run in a queued job; see "The live shops are asked in the background" below.
- **A source that may not be mirrored is no longer written.** `Source::allowsCatalogueStorage()`
  splits the live connectors, and Amazon's offers come back on `SearchResult::$liveOffers` for the
  page to render live. The rule was documented as enforced and was not enforced anywhere — nothing
  was deciding what to hand `OfferUpserter`.

## Above the grid: the vocabulary, not the statistics

**Changed 2026-08-10.** A results page used to open with four paragraphs read off the results — how
many products, across how many shop listings, the price range, how many were below their 30-day
median, how many were sold by more than one shop. Every clause was checkable and the whole block was
a description of the grid printed directly above the grid. On a phone it was most of a screen between
the shopper and the first card.

What is there now is one row of chips (buttons, not links, since 2026-09-05 — see
[crawlers-and-the-search-log.md](crawlers-and-the-search-log.md)): the words that recur across the
titles on the page, each adding itself to the query — `?q=koptelefoon` plus `over-ear` becomes
`?q=koptelefoon over-ear`.

- **Extracted, never generated.** `App\Services\Seo\ResultTerms` counts words in the titles the page
  actually holds. Asking a model for "related keywords" invents plausible words the page does not
  contain — keyword stuffing *and* a lie about the contents. The reasoning, and every exclusion rule,
  is below, under [What the row excludes, and how a phrase is
  built](#what-the-row-excludes-and-how-a-phrase-is-built).
- **Added to the query, not swapped in for it.** *Changed 2026-08-11.* The link used to carry the
  bare word, so that `over-ear` reached the whole category. That was wrong about what the click
  means: somebody reading "over-ear" under a page of headphones is refining, not restarting, and a
  fresh search discards the word they typed. Because the next page's suggestions are read off the
  titles that survived, every one of them is a word the result set can still answer — the path
  narrows and cannot dead-end. Widening is what the search box is for.
- **Empty on thin variants** — filtered or paginated (`SearchController::isThin()`). Those were
  `noindex` until 2026-09-12. They are indexable now and canonicalise to the bare term, and the row
  stays off them because one block of internal links repeated across dozens of near-identical URLs
  is the doorway-page pattern.

The brand page carries the identical row, narrowing the brand page itself rather than leaving for a
search, with the brand name passed as the query so it cannot list itself. It pays for the resulting
URL space in two ways a search page does not have to — see
[brand-pages.md](brand-pages.md#what-the-accumulation-costs-and-where-it-is-paid).

The long copy *below* the grid is untouched and still carries the page's facts. Below, not above:
several hundred words between a shopper and the first product is a worse page for them, and Google
has said for years that it is a worse page for it too.

### What the row excludes, and how a phrase is built

Excluded, each for its own reason:

- **The query's own words**, or the brand on a brand page. Echoing "bluetooth" at someone who searched
  for "bluetooth" is filler, and on a brand page it is a link back to the page you are on.
- **Per-language stopwords.** Without them the list is "de, met, voor". *Reworked 2026-08-16* — the
  list used to be chosen by the *market* (`STOPWORDS[$market->language()]`), while product titles are
  whatever the feed wrote. A Belgian feed is full of "Wireless Bluetooth Headphones with Noise
  Cancelling", so on `be-nl` the English function words were never filtered and "and", "with" and
  "for" were among the most frequent words on the page. Every language's list now applies at once;
  they are disjoint enough that unioning them costs nothing real.
- **Anything under three characters, and pure numbers.** Model numbers and capacities are not
  vocabulary; they are what makes a list look machine-made.
- **Anything appearing in only one title.** A word in one of 24 listings does not characterise the
  page — it is how a page of headphones ends up described with the word "keukenmachine".

Each title contributes a word at most once, or twelve near-identical listings for one product make
that product's model name the page's defining vocabulary.

**A chip can be a phrase, not just a word.** *Reworked 2026-08-16*, because "noise" and "cancelling"
as two chips is one idea chopped in half, and clicking either narrows the page by half a concept.
Adjacent pairs are counted alongside single words, and a phrase **absorbs** its own words once it
accounts for 60% of their occurrences. Three rules keep that from inventing language:

- A stopword, a number or a short token **breaks the run**, so "Headphones with Case" never yields
  "headphones case" — a phrase the page does not contain is exactly the invented vocabulary this
  class exists to avoid.
- **Phrases may not overlap.** "draadloze koptelefoon" and "koptelefoon model" share a word and are
  one idea chained; the strongest wins and the rest is dropped.
- **A brand is a stopword.** A title is overwhelmingly "Brand Attribute Noun", so without this the
  strongest phrase on a page is routinely the brand plus whatever follows it — "Aurex draadloze",
  which nobody would type. Brands already have their own filter and their own pages.

One consequence worth knowing when reading the tests: the query's own words break a run too, so
searching "koptelefoon" yields "draadloze" as a word while the *brand* page for the same products
yields "draadloze koptelefoon" as a phrase. Both are right — the difference is which word is already
on the page you are standing on.

`extract()` no longer takes a `Market`. It took one only to pick the stopword list, and picking one
was the bug.

### The results line says nothing when there is no term — 2026-09-04

The small line beside the sort control reads *Results for "koptelefoon"* once something has been
searched for, and until now read **"Browse the catalogue"** when nothing had. That was a label on a
grid of products, above a grid of products — the same fault as the four statistics paragraphs this
section replaced, at one line instead of five.

The `<p>` still renders, empty. It is `aria-live="polite"`, and a live region has to be in the
document before its content changes or the first search is announced to nobody — the same reason the
`role="status"` paragraph higher up the page is rendered empty rather than unmounted. `search.browse`
was deleted from all four language files with it.

## The order of the filter rail

> Since 2026-09-26 neither view has a rail: the filters sit behind one Filters button in both, as they
> did in the by-store view below. See [Filters behind a button](#filters-behind-a-button-coves-above-and-what-others-keep-2026-09-26).

*Changed 2026-08-16.* Brand first, then shop, then the two switches — discounted, and in-stock last.

The rail used to open on three switches, with the brand and shop lists below them. On a phone the
rail is a collapsible panel, so those switches were the whole of it until you scrolled: the two
controls a shopper actually reaches for were the two they could not see. The switches only trim a set
the facets have already chosen, so they belong after it.

**"Available from several shops" is gone from the rail.** It asked the shopper to think in the
schema's terms — `merchant_count > 1` is an artefact of how many feeds happen to carry a product, not
a property of the product — and the answer is already on every card that has it. `comparable=1` still
works as a query parameter and `SearchService` still honours it (`SearchTest` covers it), so existing
links are unaffected; there is simply no longer a control that sets it.

## A query in flight says so

Every visit that replaces the result set — Enter, the Search button, a filter, the sort, a page —
raises a 2px beam that sweeps back and forth along the bottom edge of the search input, inside the
border, until the visit lands.

Why it exists at all, given Inertia already draws a progress bar: that one is pinned to the top of
the *window*, and a filter clicked from halfway down a long results page happens off-screen. The page
meanwhile still shows the previous results, so there is nothing at the point of interaction to say
the control did anything — and a control that looks like it did nothing gets clicked again.

Decisions worth keeping:

- **A scanner sweep, not a progress bar.** The beam is `animation-direction: alternate` with an
  `ease-in-out` timing function, so it decelerates into each turn and comes back the way it went. A
  loop that vanishes off one edge and reappears at the other reads as a conveyor belt; this reads as
  a head passing over the field, which is the same idiom as the barcode scanner sitting next to it.
- **Faded at both ends, not a hard-edged block.** A solid rectangle sliding back and forth looks like
  an object being dragged. A `from-transparent via-accent to-transparent` gradient has no edges, and
  the identical motion then reads as light.
- **The travel distance and the beam width are one decision.** `w-1/4` in the markup and
  `translateX(300%)` in the `scan` keyframes multiply out to exactly the track width. Change one
  without the other and the beam either overshoots the field or never reaches the corner.
- **Indeterminate, never a percentage.** Nothing reports how far along a query is. A synthetic bar
  that crawls to 90% and waits is a worse lie than no number, and a sweep makes no claim about
  progress at all — only about work.
- **Every visit, one flag.** `go()` owns the `onStart`/`onFinish` callbacks, so filters, sort and
  pagination all get the beam and no call site can forget it. `preserveState: true` is what makes it
  work — the component survives the visit, so the same instance that raised the flag lowers it.
- **Absolutely positioned.** Reserving 2px of layout would shift the whole results grid on every
  interaction — more disruption than the thing being reported.
- **Dimmed, not disabled.** A disabled submit button drops keyboard focus mid-search. The extra click
  it would have swallowed is harmless: Inertia cancels the in-flight visit and starts the new one.
- **`prefers-reduced-motion` gets a still bar, not nothing.** The message is "working"; motion carries
  it for everyone else, and here the mere presence has to. The override is unlayered CSS so it beats
  the Tailwind utility, which lives in a cascade layer.
- The beam is `aria-hidden`; a `role="status"` region carries `search.searching` in words. It is
  rendered empty rather than unmounted — a live region must exist *before* its content changes for a
  screen reader to announce it.

## `search_log` buckets per hour

One row per query per hour, upserted on `(query_hash, hour_bucket)`.

It was **daily** for a few hours on 2026-09-05, to shrink the trigram scan that
drew the related-search chips: hourly meant a term searched round the clock held
up to 2,160 rows inside the ninety days that scan read. Then the chips were
removed outright and the scan with them, so the reason to coarsen the bucket
disappeared and the finer resolution — the one that is a one-way door, since days
never come back apart into hours — was restored.

> **The rows folded during that deploy stay folded.** The migration summed each
> day's hours into one row, forward-only, so history before 2026-09-05 is
> day-resolution and everything after it is hourly. Nothing reads the intra-day
> shape today — `TopicMiner` sums over a rolling window, the rest use the bucket
> as a date cutoff — so this is a gap in a signal nobody consumes rather than a
> defect. The column is named `hour_bucket` and means it again.

`search_log_query_trgm_idx` was dropped in the same change. Nothing queries
`search_log` by similarity any more, and a GIN index on a table written on every
search is not free.

## Bounds on the public route (2026-09-06)

- **`/search` is throttled at 60 a minute per client.** `/list-search` had that ceiling from the
  start, with the reason written beside it — the live half of a search costs real requests to bol
  and Amazon, and the Amazon one cannot be cached. The public route had none, so an anonymous loop
  over `?q=<random>` could spend the PA-API quota and write a `search_log` row per term.
- **`page` is capped at `SearchQuery::MAX_PAGE` (200).** `?page=500000` was a deep OFFSET over the
  whole match set. Nothing a person scrolls to lives past two hundred pages.
- **`SearchQuery::$discountedOnly` defaults to `false`.** It defaulted to `true`, which no caller
  wanted: the request parser reads the box explicitly and all seven internal callers overrode it
  with a comment saying the default was wrong. The eighth to forget would have silently searched
  only discounted products.

## Files

- `database/migrations/2026_08_07_000700_add_search_indexes.php`
- `database/migrations/2026_09_05_000100_search_log_buckets_by_day.php` (superseded)
- `database/migrations/2026_09_05_000200_the_related_search_chips_come_out.php`
- `config/giftcoves.php` (`search.*`)
- `resources/js/Pages/Search.tsx` (the box, its scanner beam, the term chips)
- `app/Services/Seo/ResultTerms.php` (what the term chips are built from)
- `app/Models/SearchLog.php` (the hourly upsert)
- `resources/css/app.css` (`--animate-scan`)

## Verification

```sql
-- language-aware stemming
SELECT title FROM products
WHERE search_vector @@ to_tsquery(bc_text_config(market), 'koptelefoon');

-- accent folding: finds "réduction"
SELECT title FROM products
WHERE search_vector @@ to_tsquery(bc_text_config(market), 'reduction');

-- typo tolerance: use <%, not %
SELECT title, word_similarity('koptelefon', title) FROM products
WHERE 'koptelefon' <% title;
```

All three verified passing 2026-08-07 against a two-row fixture.

## The box follows the query (2026-09-06)

Every visit made by `go()` keeps the page mounted (`preserveState`), so the search field, seeded
once from `q`, never saw a second query: narrow by a vocabulary chip and the heading and the grid
showed the narrowed query while the box still held the words typed before it — and Enter then
searched the stale text, quietly throwing the narrowing away. The field resyncs on every `q`.

`preserveScroll` is now off for a page change only. It was on for every visit, so page two
arrived with the viewport parked at the bottom of page one, past every card it had brought.

## Facets are computed only when a page asks (2026-09-06)

`SearchService::search()` computed the three facet aggregates for every call. Seven of its eight
callers — the board, a shared list's suggestion box, the list picker, curation, the retrievers,
the recent-searches refresh — read only the groups. `SearchResult::facets()` now resolves a
closure on first read; the search and brand pages, the two with a filter rail, are the only
readers. Two indexes were added for the sorts under a market filter, `product_groups
(market, min_price)` and `(market, first_seen_at)`; see
`2026_09_06_000700_indexes_for_the_hot_paths`.

## Two facet queries instead of four, and no list-count line (2026-10-25)

On 2026-10-25 production kept dropping out ("no available server") because pages took 40–60 s and
missed the health check. The load was crawlers walking `/{market}/zoek/{term}`: about 1,800
search pages an hour, nearly every one a term nobody had asked for before, so the id and facet
caches never hit. `pg_stat_statements` showed each fresh term costing about 3 s of Postgres:
result ids 0.73 s, shop counts 0.63 s, brand counts 0.55 s, price range 0.51 s, and the list-count
line above the results 0.48 s, all but the first re-running the full-text and trigram match.

- **The price range is gone.** No page drew it; `facets.price` was dead weight.
- **The line "“koffie” staat op 3 lijsten" is gone**, with `SearchSignals` (owner, 2026-10-25). The
  per-card line ("Op de lijsten van 14 mensen") stays: it reads the page's ids, not the catalogue.
- **Brands and shops are one statement.** `countFacets()` puts the match in a `MATERIALIZED` CTE that
  both counts read, so it runs once, and returns both as one `UNION ALL`.

From five heavy queries per fresh term to two. Keeping the crawlers off these pages is the other
half of the fix: Cloudflare in front of giftcoves.com (docs/deployment.md).

## Filters are a sheet on a phone (2026-09-06)

> Since 2026-09-26 neither view has a rail: the filters sit behind one Filters button in both, as they
> did in the by-store view below. See [Filters behind a button](#filters-behind-a-button-coves-above-and-what-others-keep-2026-09-26).

Below `lg` the rail — sort, view, shops, brands, price and the Amazon fallback — was a collapsed
disclosure that pushed every result down when opened. It is a full-screen sheet now, on the search
and brand pages both, with "show results" one press away, so the grid stays where it was. The
search-help link under the box came back on 2026-09-06 and went again on 2026-09-07 at the owner's
request; the page is linked from the footer, the popular-searches page and the search landing's tool
cards.

## Before a search there are no products (2026-09-13)

`/search` with no term used to be a catalogue grid, the same for everybody, led by whatever had the
most shops. For a day it was a grid seeded from the visitor's lists: the brands and categories of
what they saved, then the words of the saved titles matched against the offers' search vectors,
with the live shops asked on the way. The owner measured it as very slow (a sixty-word OR query
matched half the catalogue and was scored row by row, 22 seconds on the dev catalogue) and, more
to the point, decided that a page with no question on it should not answer with products at all.
All of that is gone: `SavedTaste`, `SearchService::similarTo()`, the inline live pull and the
queued one, their strings and their tests.

The landing is `SearchLanding` (PHP and TSX): the searches people made lately, from the same
`RecentSearches` cache the home page reads; the brands on the visitor's own lists, most saved
first, as chips (folded to the brand page's slug, so two spellings of one brand are one chip);
and the site's other ways of finding something — asking others, a shared wish list others add to,
a gift list for somebody, and the search tips — as cards the page builds itself. Each section
drops out when it has nothing, so a stranger on a quiet market sees the tools alone.

A brand chip goes to the brand page when this market has one, and otherwise to the search
filtered on the brand, with every spelling the visitor's lists carry. The chips used to be built
by slugifying the name and trusting the page to exist, and on 2026-09-13 one saved "AIR&ME"
product produced a chip to `/brand/airme` and a 404: a brand page needs three products in the
market (`BrandStat::pageworthy()`), and a brand somebody saved one thing of is exactly the kind
that has none. The chips now go through `BrandLinker`, the same check every other brand link on
the site makes. The fallback is a search rather than a missing chip because the visitor saved
something of that brand, and a search on it shows them that something.

A saved brand is a chip only in a market that sells it. Lists are per market and people browse
across them: on 2026-09-14 the owner had Melitta, Scanpart and Teltonika saved on be-nl and
opened the landing on en, where none of the three is sold, so each chip went to a brand search
that found nothing. `SearchLanding::soldHere()` keeps the slugs with a product in the current
market that the search would show (a price and an image, the floor `SearchService` puts under
every result), whichever market the product was saved in, and the fallback search carries the
spellings this market stores rather than the ones the list holds ("JBL" saved on be-nl, "jbl"
sold on en; the search filters on `brand` as stored). The chip is the site's own suggestion, and
a suggestion that answers with nothing is worse than no chip.

The controller renders it for the bare landing only: no term, no filter, the grid view, page one.
`SearchResult::none()` gives everything downstream that reads a result (the presenter, the
empty-state copy, the SEO) one shape with nothing in it, and the page shows the landing in place
of the sidebar and the grid. A term or a filter is a search and gets the grid as before.

## Filters for who, what they love and the occasion (2026-09-26)

Roadmap step 4, part 3. `?for=father`, `?interest=cooking`, `?occasion=christmas` narrow a search
to products tagged for them, by an editor (`gift_tags`) or by enough different people's lists
(`crowd_tags`, [list-signals.md](list-signals.md)). Several values of one kind are *either*
(`?interest[]=cooking&interest[]=coffee`); kinds combine with *and*. Values outside the gift
vocabulary are dropped when the request is read, so a filter can never be a string nothing is
tagged with.

- **SQL**: one `gift_tags ?| … OR crowd_tags ?| …` per kind (the operator, not the function
  `jsonb_exists_any()`, which no index serves; see [speed.md](speed.md)) in
  `SearchService::storedQuery()`, so the grid and the by-store lanes both obey it. A watched search
  does not carry these filters (it stores the term and the price filters only). Both columns have a GIN index. The facet counts deliberately ignore it, like every other
  filter.
- **Canonical**: the bare term, as for every filtered search ([search-urls.md](search-urls.md)).
  The phrases these filters stand for ("gifts for dad who cooks") belong to the gift landing pages
  ([gift-landing-pages.md](gift-landing-pages.md)), not to a filtered search competing with them.
- **Chips**: each active filter shows above the results with the search without it.
- **No term needed**: `/be-nl/search?for=father&interest=cooking` is a search. It is the link a
  landing page offers under its products ("search everything tagged for them"), since the page
  shows the engine's best 24 and the search shows the lot, with sorting and the other filters.
- **Not in the box.** A gift sentence typed into the search box is still read by the intent parser
  and answered by the suggestion engine ([intent-search.md](intent-search.md)); these filters are
  for links.

## Filters behind a button, Coves above, and what others keep (2026-09-26)

The owner's request of 2026-09-26, four parts.

**1. The filters are behind one button, and the results take the whole width.** The grid view had
a 16rem rail beside the results on a desktop; the by-store view already had its filters behind a
Filters button with a popover, because lanes cannot give up a column. Both views now work the way the
by-store one did: a **Filters** button with a count opens a popover on a desktop (floating, so the
results never move) and a full-screen sheet on a phone ("Show results" closes it; Escape and a press
outside close the popover). Sort and view are in the same panel. Every filter that is on shows as a
**chip** above the results, with its own ×: brand, shop, price from and up to, discounted only,
out of stock too, several shops, and the gift filters (?for=, ?interest=, ?occasion=), which used to
have their own "Only gifts" row. With two or more, "Clear all filters" follows. The number on the
button is the number of chips, so a closed panel never hides why a search looks the way it does. The
by-store view leaves shop chips out of that row: its `ShopChips` row is the same state, drawn as the
shops. Grid columns: 2, 3 from `sm`, 4 from `lg`, 5 from `xl`. The owner's rule is that content takes
the full width when nothing belongs in a right column; the rail was that column.

**2. Coves above the products.** `App\Services\Search\CoveMatches` finds the Coves the term matches:
editorial Coves of every kind (daily, persona, guide, seasonal, advice, shop, brand) and Community
Coves (published lists), this market only, published only (a Community Cove hidden by an admin is
out, and one with fewer than three visible things is skipped, as in the Gift Finder). Postgres full
text in the market's language (`bc_text_config`, the product search's stemming): an editorial Cove's
title at weight A and blurb at B, ranked by `ts_rank`; a Community Cove by its **public title only**,
never the list's own title or description, which are private (community-coves.md), most saved first.
Up to six, with two places kept for Community Coves when there are any, so six editorial matches do
not hide that people made something too. Each card: the kind ("Buying guide", "Community Cove"), the
title, and the first pick's picture (a Community Cove's first product picture). One row that scrolls
sideways when it does not fit, and "All Coves" to `/coves`, the only Cove listing there is (there is
no Cove search page). Cached per market and term for ten minutes. No index on these columns: a
market holds hundreds of Coves, so a scan costs milliseconds. Page one only, and not for a gift
sentence, whose words are a brief rather than a subject. No AI.

**3. What other people keep.** Under each product card, one small line, worded on the server
because the client's `t()` has no plurals: "Op de lijstjes van 14 mensen · In 3 Coves".
`ProductSignals::forResults()` answers it for the whole page in **two queries** (people per product,
Coves per product). Above the results, one line about the term: "Mensen hebben 38 producten met
"koffie" op hun lijstjes" (`App\Services\Search\SearchSignals`; **removed 2026-10-25**, see "Two facet
queries instead of four"), counted over distinct products and
distinct people across every product whose words match the term in this market, whatever filters
are on (the line is about the words, not the filtered page), cached ten minutes per term. The how
sits behind an info icon.
- **People, not lists**, as on the product page: one person with three lists is one; an anonymous
  visitor's list counts; an unaccepted suggestion does not.
- **A threshold for both**, per card and for the line: `list_signals.min_owners`
  (`ProductSignals::searchThreshold()`), the setting the owner named. It is 5 unless
  `GIFT_MIN_OWNERS` lowers it, and production runs it at 1 for now (crowd-picks.md). **Not yet the
  same as the product page:** its "Saved by N" still reads `product_signals.saved_threshold` (5),
  so while `GIFT_MIN_OWNERS=1` a product can say "On 2 people's lists" in search and nothing on its
  own page. Left for the owner to decide whether they should be one setting.
- **Never claims, never who** (invariant 4). No claim column is read; only counts leave the database.
- "In N Coves" counts editorial Coves, as the product page does; Community Coves are not in that
  count yet (they are in the Coves row above).

**4. Amazon in the toolbar.** The hand-off moved from the foot of the rail to the right end of the
toolbar, as a compact pill: the same server-built, tagged link, `rel="sponsored noopener nofollow"`,
the storefront's host named. Still only with a term, still not in `en`/`es`, still in the middle of
the page instead when nothing was found (amazon-search-cta.md). Nothing from Amazon is stored or
shown as a product (invariant 6).

Tests: `SearchCovesAndSignalsTest` (the Coves row: market, published, matching, public title only,
page one; the per-card line and the summary: threshold in people, pending suggestions, claims
changing nothing and never reaching the page; the filter props the button and chips are drawn from).

## The live shops are asked in the background (2026-09-27)

**What changed.** A search or brand page used to ask bol, eBay and Tradedoubler inside the request
whenever the live marker (`liveCacheKey()`, one per market and live term per `live_cache_ttl`) was
free: one connector after the other, each `Http::timeout(8)->retry(2, 200)`, then the upsert and the
regroup, and only then the page. Now the request still takes the marker with the same `Cache::add`,
and the one that wins it dispatches `App\Jobs\PullLiveSearch` and renders at once from what is
stored. The job asks the shops, stores and groups their offers (`SearchService::foldLive()`), and the
next view shows them.

**Why.** A term the marker had not seen cost the visitor several seconds on a bad day, 24+ on a
worst one, and brand pages pass the brand's name as the live term, so a crawler walking the brand
pages paid it once per brand. The work did not need to happen before the page: the offers stay in
the catalogue for every later view anyway.

**Except when the stored results are thin (owner's decision, the same day).** A term only bol knew
showed no bol products on its first view, and the owner ruled that out. So when a request claims the
marker and the stored catalogue has fewer results than one page (`inline_live_below`, 24), the
request asks the shops itself and renders with their products:

- **All shops at once.** Each connector describes its search (`PooledSearch::searchRequest()`,
  returning a `LiveRequest`) instead of sending it, and `SearchService::askNow()` sends them together
  through `Http::pool`. The wait is the slowest shop's, not the sum. The connector's own cache, rate
  limiter and status handling (a 429 backs off, a 401 drops the token) still apply; only the sending
  moved. A connector without `PooledSearch` (a test stand-in, Amazon later) is asked the ordinary way.
- **Bounded.** `inline_live_timeout` (3 s) per shop, connect and total, and no retry. A token fetch
  on the way uses the same 3 s. The ordinary path stays at 8 s with two retries, for the job.
- **A shop that times out or fails** leaves the stored results on the page, and the request still
  queues `PullLiveSearch`, so the next view has what that shop would have said.
- **The count costs nothing extra.** It is the cached id list `page()` reads next anyway. After the
  fold the term's generation is bumped, so the page reads the list afresh once, with the new offers.
- **Brand pages follow the same rule**: a brand with fewer than a page of stored products asks bol
  inline for the brand's name.
- **A search that already fills a page** renders at once and leaves the shops to the job, since they
  can only add to a full page.

**What a visitor sees differently.** A thin search waits up to about 3 s on its first view, once per
`live_cache_ttl` per term (fifteen minutes then; six hours since 2026-10-25, when the page also
stopped waiting: see "While a search waits"), and shows the shops' products straight away. A full one never waits;
anything the shops add shows from the next view.

The details that matter:

- **One fetch per window, as before.** The marker is still taken in the request, so a burst of
  identical searches dispatches one job. The job is also `ShouldBeUnique` on the same key, for the
  moment between two requests reading an empty marker.
- **Amazon is untouched.** A source that may not be stored (`allowsCatalogueStorage()` false; no
  Amazon connector exists yet) is still asked inside the request, because it must be fetched at
  render and a job could leave nothing behind (invariant 6).
- **Two callers still wait**, with `search(..., waitForLive: true)`: curation in the admin
  (`CurationSearch`) and the editorial API's product lookup (`ProductLookup::pullLive()`). A person
  is waiting on exactly that answer, the volume is tiny, and neither is reachable by a crawler.
- **When the job finishes it retires the term's cached results** (every filter and sort of it, and
  of a brand page and its sub-searches), whether the shops answered anything or not. See the term
  generation below. For a day this was a two-minute "pending" marker that kept the id cache from
  being written while the job was queued; the generation made it redundant and it is gone.
- **One try, 90 s timeout.** A retry is more requests to a shop that just refused; the next search
  after the marker expires asks again anyway.

### Pasted links in the list picker

`GET /list-search` with a pasted bol or eBay link used to import it in the request: for bol, bol's
API through `BolPageImport`; for eBay, `fetchById` and an upsert. It now resolves with
`useConnectors: false`: a product we hold comes back as itself, and one we do not comes back as a
link to add as it is. Adding it saves the item as `pending` and queues `ReadItemLink`, which runs the
same `LinkRouter` with the connectors and links the item to its product while the list page polls
(`Lists/Show`), the path every other shop's link already took. The difference a person sees: a bol
link we did not hold used to show as a product card in the panel; now it is added as a link and
turns into the product a few seconds later.

## Search results are cached as ids (2026-09-27)

Designed on 2026-09-01 and deferred then; built as designed.

**What.** The ordered group ids of one search are cached for `results_cache_ttl` (43200 s, twelve
hours) under `SearchQuery::resultsCacheKey()`: market, the term lowercased, every filter, in-stock
and the sort, plus the generation numbers below. Not the page, the view or `logged`, because none of
them changes which products match or their order. A page is a slice of the list plus one
primary-key lookup (`SearchService::page()`). The by-store view reads the same list.

**Why.** Every page, sort and filter change ran the four-branch text union twice (the count and the
page), and the audit saw a 3 s Inertia visit right after the same page had loaded in full. An
Inertia visit and a full load parse the same query string into the same `SearchQuery`, so they share
the key; `SearchLiveQueueTest` holds that.

**Why ids and not pages.** Prices, stock and offer counts are read fresh on every view, so the
cheapest-offer and discount badges are exactly as right as before (invariant 7). The side effects of
a search still run on every view: `SearchLog::record()` (the demand signal) and the live marker.
Nothing from Amazon is in the list, because nothing from Amazon is stored.

### At most 25 per shop, and no total (owner's decisions, 2026-09-27)

**25 per shop.** The list keeps at most `results_per_shop` (25) products per shop, in ranking order.
A product counts toward the shop behind its best offer (`product_groups.best_offer_id`): the shop
whose price the card leads with and where a click goes. A product several shops sell counts once,
for that shop, rather than against every seller, which would crowd out the small shops the cap is
there to make room for. The list is built from the first `results_scan_limit` (3000) ranked matches,
read as id and shop in one query (the shop is a subselect on `best_offer_id`) and capped in PHP. The
bound only stops a one-letter search reading the whole catalogue; 25 per shop reaches it only with
over a hundred shops in one result. A product with no best offer recorded has no shop to count
against and is not capped.

**No total.** Nothing counts the matches: no `count(*)`, and no total in the cache. The page gets
`results.empty`, `results.currentPage`, `results.hasMore` and the items; the previous/next buttons
read `hasMore`, and the label says "Page 3", never "of 12", and no number or word stands in for how
many there are. The same on brand pages. Where a total used to feed something else:

- `:count` in the editable copy of a search page renders empty (`SearchContext`). On a brand page it
  is the brand's product count from `brand_stats`, which is not this search, and so is the Entity
  Cove header's `total`.
- `SearchLog::record()` gets the length of the capped list. Zero is what matters there (a content
  gap); past zero it is a floor, and nothing public prints it.
- The thin rule above reads the same length.
- `SearchResult::isEmpty()` asks whether the list is empty, not whether this page is.

The cache entry is a plain list of ints. An entry in the old shape (with a total) is read as a miss.

### Twelve hours, retired by generation numbers (owner's decision, 2026-09-27)

It shipped with a ten-minute expiry. The owner asked for twelve hours and results that are never
stale by more than seconds, which works because the list only changes at a few known moments. Every
key carries **generation numbers** (`App\Services\Search\SearchGenerations`): plain ints kept in
the cache forever. Bumping one makes every key built with the old number unreachable at once; the
old entries expire unread. Nothing is searched for or deleted, and there is no race: a request that
read the old number and writes late writes under a key nobody asks for any more.

| Generation | Key | Bumped by | Retires |
|---|---|---|---|
| market | `bc:search:gen:{market}` | end of `GroupProducts` (the twice-daily catalogue update); `bc:withdraw-source --write`; an editor's merge (`GroupMerger`) or split (`GroupSplitter`) | every search and facet entry of the market |
| term | `bc:search:termgen:{market}:{sha1(term)}` | `PullLiveSearch` finishing (found offers or not, failed or not); `search(..., waitForLive: true)` after its fold | every filter and sort of that term |
| brand | `bc:search:brandgen:{market}:{sha1(spellings)}` | the same, for a brand page's fetch | the brand page and its sub-searches (`?q=` on a brand page asks no shop, so the term generation alone would miss them) |

A key carries the generation of the term, of the live term when it differs (a brand page asks the
shops for the brand's name), and of the brands. The facet key carries the market and term
generations, so the sidebar and the grid are retired together; `facet_cache_ttl` is twelve hours
too.

Why these are all the moments that matter: the stored query reads `product_groups` (price, stock,
image, brand, merchant count, tags) and, for the shop filter, `products.status`. Those change when
grouping runs, when a source is withdrawn, when an editor merges or splits, and when a live fetch
folds offers in.

What is still not covered, and waits for the next grouping (at most about twelve hours):

- A single product added outside a search: a pasted eBay link that `ReadItemLink` imported, or the
  editors' bol browser extension (`BolPageImport`). It is on its product page and on the list at
  once; it joins search results at the next grouping.
- Tag changes between groupings: an editor's `gift_tags`, or the nightly crowd tags. They only
  matter to the `?for=`, `?interest=` and `?occasion=` filters.
- A product that went out of stock between groupings keeps its slot; its card shows the stock read
  fresh. This was true of the uncached page too, because stock reaches `product_groups` only at
  grouping.

Only arrays of ints and booleans are cached. The cache store refuses to rebuild objects
(`serializable_classes` is false), so a cached model or collection comes back broken.

`brandLinks()` still reads the facet brands, and that costs nothing extra: the page renders the
facets anyway and `SearchResult::facets()` resolves once.

Tests: `SearchShopCapTest` (a shop's 26th product onwards is left out and the ranking is kept; the
page carries no total and pages by `hasMore`), `SearchThinLiveTest` (a term with nothing stored shows
bol's products on the first response and queues nothing; a full page renders without asking and
queues the fetch; a timed-out shop leaves the stored results and queues the fetch),
`SearchLiveQueueTest` (a miss renders without asking the shop and dispatches once; the job's
offers show on the next view; a waiting caller gets them in the same call; page two runs no text
search; an Inertia visit reuses what a full load cached; grouping a market makes its next search
miss and leaves another market cached; a finished live fetch shows its offers in every variant of
that term and leaves another term cached), `PastedLinkTest` (a bol link we do not hold makes no
request in `/list-search`).

## See also

- [crawlers-and-the-search-log.md](crawlers-and-the-search-log.md) — the four layers that keep a crawler from adding a pill

## The by-store view: hide shops, no chip row; no active-word pills (2026-10-25)

Owner's requests, the same day:

- **No shop chip row above the columns.** It filtered the search by shop through the URL. Instead a
  shop is **hidden**: with the × on its column header, or by unticking it under "Zichtbare winkels",
  first in the Filters menu in this view. "1 winkel verborgen · Alle winkels tonen" above the columns
  brings them back. Hiding is not a search filter: the search, its URL and the grid view are
  unchanged; the columns are left out in the browser. The hidden shops (by name) are kept in this
  browser's `localStorage` (`bc:search:hidden-shops`), read after mounting and inside try/catch, so
  a shop hidden once stays out of the way on the next search, and a blocked storage only means
  nothing stays hidden.
- **The green pills of the words narrowing a search are gone** (`activeTerms`, prop and server
  code). The search box holds the words; the pills that add a word stay. The brand page keeps its
  own row. `SearchPillsTest` now guards that the prop is gone.

## The filter counts never cover a whole market (2026-10-25)

Profiling brand pages on production: Samsung 1.4 s on a first view (0.07 s cached), but
anker-solix **38.8 s** and even-realities **55.0 s**, almost all of it the filter counts. A brand
page has no term, and the counts ignore the filters (so a chosen brand does not erase its
neighbours), the brand included: they ran over every product of the market, 1.6 million on be-nl,
whenever a live fetch had retired the page's cache.

- **A brand page counts its brand's products** (`SearchQuery::isBrandScope()`: no term, brands
  set, and a live term, which only a brand page has; a brand chosen in the Filters menu has none).
  The brands are part of the facet cache key and of its generations then. Measured on production:
  20 ms for even-realities (index `product_groups_market_brand_idx`).
- **No term and no brand page: no counts** (a sorted catalogue, a brand filter without a term). A
  filter list drawn from the whole catalogue says nothing and cost close to a minute.
- With a term nothing changes: the counts still ignore the filters, as `facets_do_not_erase_their_
  own_options` checks (now with a term). Guarded by `the_filter_counts_never_cover_the_whole_market`.

## Stale while revalidate (owner, 2026-10-25)

"The cache should never be refreshed live, always after showing the stale one." The result ids and
the filter counts used to live under keys that carried the generations: a catalogue update (twice a
day), a merge or a shop's answer changed the key, and the next visitor found nothing and paid for
the whole search, seconds with the fuzzy match.

Now each entry lives at a fixed slot (`SearchQuery::resultsCacheSlot()`, `facetCacheSlot()`) as
`{value, gen, at}`, kept 14 days (`SearchService::KEEP_STALE`).
`SearchService::staleWhileRevalidate()`:
- **current** (same generation, younger than `results_cache_ttl` / `facet_cache_ttl`): returned;
- **outdated**: returned all the same, and `RefreshSearchCache` (unique per slot) recomputes it on
  the queue;
- **missing**: computed now, the one case somebody waits (nothing to show);
- **`fresh`**: computed now regardless, only for the request that has just stored the shops'
  products and exists to show them (the thin follow-up, the admin's `waitForLive`).

Only a request that may ask the shops (a person, Google, Bing) queues a refresh; another crawler
gets the old list for nothing. **A queue, not `Cache::flexible()`** (which recomputes after the
response in the same PHP worker): after a catalogue update every visited term is outdated at once,
and the queue works them off one at a time instead of as many parallel searches as visitors, which
is what took the site down that morning. Showing an old list is safe: it is ids, and the cards are
read fresh on every view, so price, stock and discount are always current; a product merged away
is simply left out. The background job's merge (`mergeIntoCachedResults()`) writes the merged plain
list as current at the new generation; its variants show their old list and refresh in the
background. Guarded by `SearchLiveQueueTest::an_outdated_list_is_shown_and_recomputed_in_the_background`.

## The Filters menu's lists come from the result list (owner, 2026-10-25)

The filter "counts" were never shown: `facetsWithoutCounts()` strips them, and they only chose and
ordered the fifteen brands and shops in the Filters menu. They cost a query of their own over every
product the term matched, and a cache entry of their own. Now `SearchService::facets()` reads them
off the cached result list of `SearchQuery::facetBase()`: the same words and stock setting without
the filters (so a chosen brand does not erase its neighbours), and on a brand page its brand. That
is the plain search a visitor lands on, so its list is usually cached already; the count is one
small query over at most `results_scan_limit` ids (`= ANY(?::bigint[])`). `facet_cache_ttl` and the
facet cache slot are gone; the lists follow the result list's stale-while-revalidate.

The difference: the brands and shops among the products the search shows (at most
`results_per_shop` per shop), rather than among every match. For a menu of the fifteen most common,
the same names; and the merged list after a shop's answer now includes its brands at once.

`live_cache_ttl` went from 15 minutes to six hours the same day (owner): a term's bol and eBay prices
are refreshed at most four times a day, 24 times fewer API calls and jobs, and a card's price can be
up to six hours behind the shop's (the click lands on the current one).

## Twenty boxes a page, and the view and Filters buttons beside the title (owner, 2026-11-07)

**A page is twenty boxes, the ads included.** `search.per_page` went from 24 to 20, and when the grid
carries the Amazon card (`amazonSearch` is set and the view is the grid) the controller asks
`SearchService::search()` for 19 products (`perPage:`), so the card is the twentieth box rather than
a twenty-first. The live follow-up (`liveUpdate()`) asks for the same size as the page on screen.
The by-store view has no such card and pages by twenty. Gift searches show 20 suggestions
(`GIFT_RESULTS`). Twenty fills whole rows at 2, 4 and 5 columns (24 left four empty tiles at 5);
at 3 columns the last row has one gap.

`fuzzy_below` and `inline_live_below` mean "fewer than one page" and moved to 20 with it: the fuzzy
title match now tops up a search that finds under 20, and a thin search waits for the shops below 20.

**Filters and the view moved up beside the bell.** The Filters button sat at the start of the pills'
row; it is now in the title row, left of "Hou me op de hoogte", and the view (Raster / Per winkel),
which was the second control inside the Filters panel, is a button of its own to its left. All three
are the same shape: an icon on a phone, icon and word from `sm` up. The view button names the view it
switches to, with that view's icon (`grid`, `lanes` in ToolIcon). The Filters popover now hangs from
the button's right edge, because the button sits at the right of the page. The pills' row is only
drawn when there are pills. Tests: `SearchShopCapTest::the_page_carries_no_total_and_pages_by_whether_more_follow`
(19 + the card, page 2, the by-store view), `SearchThinLiveTest`, `SearchLiveQueueTest`.

## A wider page, wider shop columns (owner, 2026-11-07)

"Maak de pagina breder zodat de winkel kolommen op de zoekpagina ook breder worden." The search page
is 1536px wide instead of the site's 1152px, header and footer with it so the edges line up
(`width` in `SiteLayout`). First the search page only; later the same day every page ("adjust the
page width for all pages, not just search"), with the three full-width bars (`AddingToBar`,
`ContributeBar`, `MarketBar`) aligned to it. Running text keeps its own measure (`max-w-2xl` on
article bodies, measured at 672px on guides), so a wider page widens grids and columns, not prose. The columns
grow too, since the page alone would only have shown more of the same 256px columns: 240px on a
phone, 288px from `sm`, 320px from `xl`. At 1680px that is four whole columns and part of a fifth.
The grid view keeps five cards a row, each wider.

## The shop columns link straight to the shop (owner, 2026-11-07)

"Link the products on the winkel view directly to the shop (affiliate link)", then "don't use
clickouts (not allowed by amazon), it should be clear that a link goes to the store", then "don't
mention the store each time".

- **A row opens that shop**, not our product page: its own affiliate URL as a plain anchor, in a new
  tab, `rel="sponsored noopener nofollow"`, never through our `/go/{offer}` redirector. The URL is
  checked on the server first (`hasSafeAffiliateUrl()`, https only: invariant 5, which the
  redirector used to apply), and the click is reported by the browser through the beacon
  (`click.beacon`), the path Amazon's direct links already used. A row whose URL fails the check is
  left out (`SearchController::laneCard`).
- **The shop's own price**, not the cheapest of all shops: the link goes to this shop, so its price is
  the one that applies. The discount badge shows only when this price is the one it is about.
- **Where it goes, said once:** the column header reads "Links naar coolblue.be" (the shop's domain
  from its deep link; the affiliate URL is a network's address, awin1.com, and says nothing). Each
  row carries only a mark: a white circle with a black shopping bag (`ToolIcon` `shop`) before the
  price, like the save button beside it, turning red when the row is pointed at (owner, the same
  day: "zet het voor de prijs en maak het wit zwart als het niet geklikt is"). It replaced a small ↗ the same day ("vervang de
  pijlen door iets aantrekkelijker"); a solid red circle under the save button was tried first and
  read as two buttons crowding the row.
- **Amazon.** It never has a column (invariant 6), so nothing here links to it. Its one link on the
  page, "Vergelijk prijzen voor … op Amazon", already met the Associates rules and is unchanged: a
  direct amazon URL carrying only the term and our tag, no redirect or shortener, no Amazon price,
  `sponsored nofollow`, and the Associates statement in the footer.

The save button stays on every row.

## The product card opens the cheapest shop (owner, 2026-11-07)

On the search page and the brand pages (the two that draw `ProductCard`; Coves and gift ideas have
cards of their own), owner's design after a short discussion:

- **The whole card is "Koop bij …"**: the cheapest offer's own affiliate link as a plain anchor, in a
  new tab, `sponsored noopener nofollow`, never through `/go/`, the click reported by the beacon.
  The cheapest, because the card shows the lowest price, so the shop named is the one that price is
  at. `CheapestOffer::attach()` finds it for a whole page in one query (DISTINCT ON the group, by
  price then id, https links only, `hasSafeAffiliateUrl()` again on each); a product without a safe
  link keeps the old card, which opens our product page.
- **Under the card, a link of its own:** "Bekijk alle aanbiedingen (4)", or "Bekijk het product"
  with one offer, to our product page. Outside the card's link (a link in a link is invalid and taps
  unpredictably on a phone), above its stretched area, 44px tall.
- **The price line:** the price and the shop it is at ("€ 57,49 bol.com"), the same at rest and on
  hover. A swap to "Koop bij bol.com" on hover was built and taken out the same day ("don't change on
  hover"); the link's spoken name still says "Koop bij …".
- **Gone from the card, at the owner's word the same day:** "vanaf" before the price, "x
  aanbiedingen · bij x winkels" (the bottom link carries the count) and "Op de lijst van … mensen"
  (the "In … Coves" half of that line stays).

## A slider above the shop columns (owner, 2026-11-07)

"On the store view: make the UX better (maybe add a slider above the columns that facilitates the
sliding?)". The columns scroll sideways, and the only way along with a mouse was the thin native
scrollbar under them, a screen down on a long column. `LaneScroller` puts a bar above them: an arrow
either side that moves one column (the first column's width plus the gap), and between them a range
slider whose thumb is as wide as the part of the row in view ("the slider should be proportional to
the visible part of the screen", the same day: four of six columns in view is a thumb two thirds of
the track). Drag the thumb, or press the track to jump there. Drawn, since a range input cannot size
its thumb, with what the range input gave kept: `role="slider"` with its value, and the arrow keys,
Page Up/Down, Home and End. The arrows grey out at the ends, with an 8px
margin because snapping leaves the columns 4px off the edge. The bar shows only when the columns do
not all fit, and the native scrollbar is hidden; a swipe on a phone or trackpad still scrolls.

## No "Coves hierover" row (owner, 2026-11-07)

"Remove the coves hierover section." The row of small Cove cards above the products is gone, with
what fed it: `CoveMatches` (one lookup per first page of every search) and `SearchCoves`, which
nothing else used. The search page's `coves` and `covesUrl` props went too. The cards keep "In …
Coves" under the price where a product is in one. `SearchThinLiveTest` used that lookup to prove the
live follow-up computes nothing else; it now checks the follow-up's answer holds no results and no
filters.

## The copy under the results, back in four languages, with links (owner, 2026-11-07)

On production only Spanish still had copy under the results: the Dutch, English and French blocks
shipped in September had been taken out in /admin, so a Belgian or Dutch results page carried no
words of its own. Migration `2026_11_07_000300_search_copy_with_links` writes a new version for those
three languages, and only where a language has no blocks (an editor's are never overwritten).

**Why this copy and not more.** A results page is mostly product names any shop also shows, so the
copy's job is to make each URL its own: nearly every sentence is the page's facts (price range, number
of offers, brands, what is reduced), each block hidden when its fact is missing. Headings are the
questions people type ("Prijzen voor …", "… het goedkoopst kopen"). About 150 to 200 words: long
fixed text repeated over thousands of URLs is what search engines now treat as scaled content (the
September copy was 18 blocks, mostly fixed). No general gift advice (the guides do that, and two
pages on one subject compete), no FAQ markup (no rich results for this kind of site since 2023), no
AI text per term, no "the best …" claims. Thin and filtered variants still get none (`isThin()`).

**Links rather than words** (the owner's ask): `:brand_links` to brand pages, `:term_links` to
narrower searches, the new `:guide_links` to our guides and gift-idea pages about the term (its block
drops out when none match), and `:gift_finder_link` and `:guides_link`. Phrased to work whether the
term is singular or plural ("Bij deze zoekopdracht vind je producten van …", "Prijzen voor …"), and a
heading now starts with a capital (`BlockSections::flatten()`), since one that opens with the term
read as "koffie vergelijken".

## "Vergelijk met Amazon" beside the title (owner, 2026-11-07)

The Amazon comparison had a row of its own above the results ("Vergelijk prijzen voor lenovo op
Amazon · www.amazon.com.be →"). It is now the first of the buttons beside the title, before the view
switch, in their shape: Amazon's mark on a phone, mark and "Vergelijk met Amazon" from `sm` up
(`search.amazon_compare_with`). Still a plain anchor to the tagged Amazon search, never through `/go/`,
`sponsored nofollow`, in a new tab. The card in the grid and the link on an empty result are unchanged.

## A banner above the products (owner, 2026-11-22)

The button beside the title became a banner directly above the products: "Bekijk :term ook op
Amazon →" (`search.amazon_banner`), with Amazon's mark at its right. Two links: the sentence opens the
tagged search, the mark the storefront's tagged front page (`AmazonSearchLink::$homeUrl`, sent as
`amazonSearch.home`; `search.amazon_home` is its label for a screen reader). Belgium goes to
amazon.com.be and the Netherlands to amazon.nl, as before; `en` and `es` have no tag and get nothing.
The card in the grid stays (owner's choice over one link per page), so a results page carries two
Amazon links. Not on an empty result, which keeps its own button, and not on a gift search, which gets
no Amazon link from the server.

What it cost, said before it was built: the banner is 48px above the first product, about a tenth of
a phone's first screen, and it puts a competitor in the most-seen spot before our own offers.

The mark is Amazon's favicon, loaded from Amazon's site, not a copy of the Amazon logo: the
Associates trademark rules allow the logo only in the forms Amazon supplies (owner chose the favicon
over the official "Available at Amazon" badge).
