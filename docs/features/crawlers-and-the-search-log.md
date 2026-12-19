---
name: Crawlers and the search log
area: Search / SEO
status: Active
date_added: 2026-09-08
---

# Crawlers and the search log

**How a crawler is kept from adding a pill.** Four layers, each catching what the one before
lets through, all landed between 2026-09-05 and 2026-09-08.

## The problem

`search_log` is the site's demand signal. It decides which buying guides get written
(`TopicMiner`) and what the popular-searches page prints (`SearchTermStats`). Until 2026-09-05 it
also drew the related-search chips. Every row in it is supposed to be a person wanting something.

Until 2026-09-05 the term chips above a result set were anchors that *narrowed* the query by
adding a word: `watch`, then `watch Smartwatch`, then `watch Smartwatch 44mm`. A crawler followed
every one, each landing logged a brand-new term, and the related-search chips drawn from the log
then linked to those terms, so the crawler had more to follow. On 2026-09-08 the production table
held 1.14 million rows and 963 thousand of them were strings such as "koptelefoon sound draadloze
uur hoofdtelefoon hoofdtelefoons earpads hoge dichtheid drivers bluetooth blue true core code
speelduur". Ten thousand a day were still arriving three days after the chips went, from crawlers
revisiting URLs they already knew.

## Layer 1: the chips are buttons

[Search.tsx](../../resources/js/Pages/Search.tsx) renders each term chip as a `<button>` that
calls `router.get()` with the server's own narrowing URL. A button navigates for a visitor and does
not exist for a crawler: there is no `href` to follow and nothing in the sitemap. The narrowing rule
itself stays on the server (`SearchController::terms()`, and `BrandController::terms()` on a brand
page), so the client never rebuilds a URL. This is what stopped the *supply* of new combinations. It
could not stop the ones already indexed.

## Layer 2: a named crawler is not logged

[`App\Support\Crawlers::looksLikeOne()`](../../app/Support/Crawlers.php) is a name match on the
user agent: the generic words (`bot`, `crawl`, `spider`, `fetch`, `preview`, `headless`) plus the
crawlers seen in this site's logs, and an empty user agent, which is a script rather than a
browser. `SearchQuery::fromRequest()` sets `logged` to false when it matches, and
`SearchService::search()` then skips `SearchLog::record()`. A name match, not a DNS
verification: nobody spoofs Googlebot to keep a search out of a statistics table.

## Layer 3: no cookie, no log

A crawler that does not announce itself still keeps no cookies. The same `fromAPerson()` check
requires the request to carry this site's session cookie (`config('session.cookie')`), which a
browser has from its second request onward. The price is a person's very first search after
landing from elsewhere, which is not a pattern yet; every search they make after it counts. This is
the layer that makes the guarantee unconditional: a crawler can identify itself however it likes
and still cannot write a row.

`SearchLogTest` holds the rules. `a_crawler_search_is_not_logged` sends no session cookie, so it
passes on this layer alone; the user-agent match in layer 2 has no test of its own until that test
sends the cookie.

## Layer 4: the log refuses what nobody types

`SearchLog::record()` drops a query over sixty characters or more than six words
(`SearchLog::MAX_LENGTH`, `MAX_WORDS`). Sixty because a pasted URL or a run of title fragments is
longer and a real question is not; six because "cadeau voor mijn moeder van 70" is six and the
minted strings start at seven. The migration
`2026_09_08_000100_the_search_log_forgets_the_long_terms` went further on what was already there
and deleted every row of more than one word: the two- to six-word steps of the crawler's walk look
exactly like queries, so the owner chose to keep the single words, the one shape no crawler minted,
and let the log fill again with what people type under the rules above.

This layer is a floor under the other three: it holds even for a request that somehow passes them,
and it is what cleaned up the past.

## What is left at read time

`SearchTermStats::publishable()` still applies the stop list, the spec pattern, the minimum
length, the volume floor and the zero-result exclusion before anything is printed; see
[popular-searches.md](popular-searches.md). Those rules are about what is *publishable*, which is a
different question from what is *demand*, and they stay because a real person types "pro" too.

## What to watch

- `select count(*) from search_log where length(query) > 60` on production should stay at zero
  after the deploy. If it climbs, something is calling `SearchLog::record()` without going through
  `SearchQuery::fromRequest()`.
- The daily row count should fall to the order of a few hundred. Before the fix it was tens of
  thousands, almost all of them crawler steps.
- A new crawler that keeps cookies would be the first thing to defeat layer 3. None seen so far.

## Files

- `resources/js/Pages/Search.tsx` — the chips as buttons
- `app/Support/Crawlers.php` — the user-agent match
- `app/Services/Search/SearchQuery.php` — `fromAPerson()`, the two request tests
- `app/Models/SearchLog.php` — `MAX_LENGTH`, `MAX_WORDS`, `worthLogging()`
- `database/migrations/2026_09_08_000100_the_search_log_forgets_the_long_terms.php`
- `tests/Feature/SearchLogTest.php`

## See also

- [popular-searches.md](popular-searches.md) — the read-time rules and the page they protect
- [search.md](search.md) — the vocabulary row the chips come from
- [seo.md](seo.md) — which search URLs are indexable at all

## Four crawlers are limited by name (2026-11-13, Amzn-SearchBot added 2026-11-14)

Amazonbot, SemrushBot, ExaSearchBot and Amzn-SearchBot made most of the search requests while
gift-idea pages for people timed out, and none of them is a search engine people find the site
through. `App\Http\Middleware\LimitHeavyCrawlers` refuses them search pages (403) and gives each
ten other pages a minute, counted per crawler name because they come from many addresses (429 with
`Retry-After` above that). `robots.txt` carries the same rules in a group of their own and is always
served. To add one: a line in `LimitHeavyCrawlers::CRAWLERS`; robots.txt follows from it.

## AI crawlers kept off search pages (owner, 2026-11-22)

In an hour sampled on 2026-11-22, 94% of the 9,242 requests were crawlers: GPTBot 2,431, ClaudeBot
1,943, meta-externalagent 1,407, Reflectionbot 1,041, Bing 482, KakaoBot 447. Most of it was search
pages for long terms pasted together from product titles, which are never cached and cost seconds of
database time each: 71 searches took over 5 s, two timed out at 30 s, and the server sat at a load of
4.5 to 5 on 6 cores.

GPTBot, ClaudeBot, meta-externalagent, Reflectionbot and KakaoBot are now refused search pages (403)
and have a robots.txt group saying so, but unlike the four above they are **not** slowed down
anywhere else and get no Crawl-delay: product, brand, guide and gift pages are what an AI assistant
can cite, and a search page is only a list of those. Google and Bing are on neither list. To add one:
a line in `LimitHeavyCrawlers::SEARCH_ONLY`.

`meta-webindexer` joined them on 2026-11-23 (owner): Meta's index for Meta AI search made 573 search
requests in 20 minutes, the slowest at 17 s, once meta-externalagent was refused. Facebook and
WhatsApp link previews come from `facebookexternalhit`, which is on neither list.

`Claude-SearchBot`, Anthropic's crawler for Claude's web search, joined them the same evening
(owner): 348 of the 609 search requests in 20 minutes, 1.5 s each at the median, with long terms
pasted together from product titles. The `claudebot` entry does not match its name. Kept off search
pages only, so its answers can still cite the product, brand and guide pages.

`OAI-SearchBot`, OpenAI's crawler for ChatGPT search, joined them on 2026-11-27 (owner). From 17:00
to 23:00 UTC it ran about 6,100 searches over 3 s each (about 8.5 hours of database time, 30 of them
cut off at 30 s), terms of 13-20 shuffled product-title words, about 8 a minute from 74.7.x.x. It
followed the links between a search page's market versions, so Dutch terms were searched in `en`.
`gptbot` does not match its name: GPTBot is OpenAI's training crawler, a separate agent.

### Meta's crawlers lose product pages too (owner, 2026-11-27)

In about two hours on the morning of 2026-11-27, meta-externalagent made 1,134 of the origin's 7,301
requests, 1,000 of them product pages, from 243 Meta addresses (2a03:2880:…). Cloudflare passes it
as a declared bot, so the out-of-Europe challenge does not stop it. Both Meta crawlers moved from
`SEARCH_ONLY` to `LimitHeavyCrawlers::NO_PRODUCTS`: 403 on search and product pages, no cap
elsewhere, with a robots.txt group of their own. `facebookexternalhit` (link previews) is still on no
list. Applebot was asked about and left alone: it made 89 requests in the same two hours, and it is
what feeds Siri, Spotlight and Safari suggestions.

## Search and shop clicks from outside Europe are challenged (owner, 2026-11-23)

From 06:00 UTC on 2026-11-23 a scraper posing as Windows Chrome followed the site's own links:
search, product page, `/go`. 3,427 requests in 40 minutes from 3,084 IPs (residential proxies:
Bangladesh, the US, Singapore, Pakistan...), about 27 times the usual rate. Its short, unfamiliar
terms each started a live search (3 to 24 s a page, 453 over 3 s), and its `/go` clicks reach the
affiliate networks as clicks nobody made. A user-agent rule cannot see it and a per-IP rate limit
cannot either, since most IPs send one request.

The tell that looked best, a Referer from this site with no cookie, is useless here: an anonymous
visitor gets no cookie at all on purpose (CacheAnonymousPage), so that rule would refuse every real
first visit. Location is what is left: 86% of its search and `/go` requests came from outside Europe.

So a Cloudflare custom rule on the giftcoves.com zone (the fourth, after the data-centre challenge)
gives a **Managed Challenge** to requests outside Europe (`ip.src.continent ne "EU"`) whose path
contains `/go/`, `/zoek`, `/recherche`, `/search` or `/buscar`, except verified bots
(`cf.client.bot`, so Google and Bing pass). Product, guide and gift pages stay open everywhere. A
person outside Europe usually passes it without seeing anything, at worst after a second or two.
It lives in Cloudflare only, not in this repo: Security > WAF > Custom rules.


## The heavy crawlers off product pages too (owner, 2026-11-23)

"Stop all bots from amazon from searching or opening product pages", then "also block semrush and
exa". All four of `LimitHeavyCrawlers::CRAWLERS` (Amazonbot, Amzn-SearchBot, SemrushBot,
ExaSearchBot) keep their rules (no search pages, ten other pages a minute) and are also refused
product pages (`/{market}/p/…`, 403). Their robots.txt group says `Disallow: /*/p/`. In the 24
hours before, only Amazonbot of the two Amazon crawlers was seen (75 requests). Search engines and
the AI crawlers are not affected.

Amzn-User, the agent Amazon's assistant (Alexa+, Rufus) uses to fetch a page a person asked about,
joined the list on 2026-11-23 after it reached a search page (owner: "stop all bots from amazon").
So did a catch-all on `amzn-`, so a later Amazon agent with that prefix is refused before it is
first seen. Both in `LimitHeavyCrawlers::CRAWLERS`, so search and product pages answer 403 and
robots.txt names them.

### The challenge moved to "outside western EU", product pages included (owner, 2026-11-24)

The next night a scraper came from inside Europe: 1,673 residential IPs, one to three requests
each, no JavaScript (not one Inertia follow-up), Chrome 152-154 user agents, mostly France, Spain,
the UK and Germany. About 1,000 of 1,500 searches in the sampled window, and thousands of product
pages an hour, which also spent the day's Amazon lookups (since then the Amazon row loads in a
follow-up only a browser makes, docs/features/amazon-links.md).

The fourth custom rule now challenges search, `/go/` and product (`/p/`) pages for every country
except the 14 western EU members: AT BE DE DK ES FI FR GR IE IT LU NL PT SE. Verified bots still
pass. The owner chose to exclude all western EU countries, knowing most of this scraper's traffic
came from inside that set (France, Spain, Germany, Italy), so the rule reaches its UK, Swiss,
Norwegian and eastern-EU share; the Amazon credits were protected by the follow-up instead.

### DotBot joins the heavy crawlers (owner, 2026-11-24)

Moz's link-index crawler for SEO tools made 573 requests on 2026-11-24, 163 of them search pages.
Nobody finds the site through it, and bstore blocks it already. It is in
`LimitHeavyCrawlers::CRAWLERS` now: search and product pages answer 403, other pages ten a minute,
and robots.txt names it. The same day showed where the rest of the search load comes from: 940 of
969 full search pages were crawlers (Bingbot 270, Applebot 245, DotBot 163), 1,825 s of server time
against 66 s for people. Bing and Apple are search engines people use and stay open.

### An interactive challenge outside Europe (owner, 2026-11-26)

A scraper with one "Mac Chrome" user agent passed the managed challenges: 2,018 requests in 74
minutes from 195 US addresses, 1,099 of them search pages and 523 product pages, 177 of the 282
slow searches. A managed challenge lets a browser through without a click when it looks real, and
this one does. So search, product and `/go/` pages now ask for an **Interactive Challenge** (a
click) outside Europe (`ip.src.continent ne "EU"`), verified bots excepted (`cf.client.bot`, so
Google and Bing pass). It sits above the western-EU rule. A real visitor outside Europe clicks once.

The free plan allows five custom rules, so the "WordPress probes" block rule went to make room
(owner's choice): GiftCoves has no WordPress and answers those paths with a fast 404. Its last
definition, to restore it:

```
(http.request.uri.path in {"/wp-login.php" "/xmlrpc.php"}) or starts_with(http.request.uri.path, "/wp-admin") or starts_with(http.request.uri.path, "/wp-content") or starts_with(http.request.uri.path, "/wp-includes")
```
action `block`.

### MJ12bot joins the heavy crawlers (owner, 2026-11-26)

Majestic's link-index crawler, the same kind as DotBot: 458 requests in 74 minutes on the evening of
2026-11-26, 30 of them search pages over 2 s each. In `LimitHeavyCrawlers::CRAWLERS`, with the same
rules: 403 on search and product pages, ten other pages a minute, named in robots.txt.

## The text links got the chips' four-word stop (2026-11-25)

The 2026-11-13 stop (`SearchController::PILLS_UNTIL`) covered the chips above the grid, not the same
words linked in the copy below it (`:term_links`, `App\Services\Pages\Placeholders\TermLinks`). Every
page still linked six searches one word longer, up to eight words: about 1,300 reachable pages per
four-word search, and each with its language twins. In the seven hours after the 2026-11-24 deploy a
crawler on residential proxies (one Chrome 153 on Windows user agent, thousands of IPs in FR, ES, DE, IT,
PT, at most five requests each) asked for 1,530 pages of 5-8 words: 4,004 s of the 4,825 s spent on
search. `TermLinks` now links nothing narrower once the term has four words.

The crawler keeps the addresses it collected, so a Cloudflare rule on giftcoves.com challenges search
pages for visitors outside Belgium and the Netherlands, verified bots excepted (owner, same day).

Test: `PlaceholderFunctionTest::narrower_search_links_stop_at_the_chips_four_words`.

## Challenged search pages and Inertia clicks (2026-12-08)

The 2026-11-29 rule challenges search pages with a path or query over 40 characters for everyone. The
owner clicked a recent-search card on /be-nl/search and nothing happened: all three cards were long
product titles, the Inertia visit got Cloudflare's 403 challenge page (`cf-mitigated: challenge`), and
Inertia put that page in its error dialog, where it cannot be solved. Two fixes:

- `resources/js/app.tsx`: on an `httpException` for a GET visit whose response is a Cloudflare challenge,
  load the address as a normal page instead, so the visitor sees the challenge and lands where they clicked.
  This also covers long terms typed in the search box.
- `RecentSearches::refresh()` leaves out terms whose search address is longer than 40 characters
  (`MAX_URL_PART`), before taking three, so the band never links into the challenge.

Test: `RecentSearchesTest::a_term_whose_address_cloudflare_challenges_is_left_out`.

## Layer 5: only searches made inside the site are logged (owner, 2026-12-08)

On 2026-12-07 the log went from a handful of rows a day to 4,572, and to 15,598 on 2026-12-08: terms
built from product titles and brand names ("comfydo wooltime easy rose", "acavallo"), and they filled
the recent-searches band. The crawler keeps cookies (so layer 3 no longer stops it), passes
Cloudflare's challenge, uses a normal Chrome user agent, and loads `/zoek/<words>` addresses directly
as pages. A person searches inside the site: the search box, a link or a filter on a page already
open is an Inertia visit (`X-Inertia: true`). `SearchQuery::fromAPerson()` now also requires that
header, and ignores Inertia prefetches (`Purpose: prefetch`). The cost: a search page opened from
Google or a shared link is not counted; that is a landing, not a search typed here.

Test: `SearchLogTest::a_page_load_of_a_search_address_is_not_logged`; the logging tests in
`SearchTest` and `SearchThinLiveTest` now search the way a person does (`typed()`).
`SearchThinLiveTest::a_term_that_fills_a_page_renders_without_asking_and_queues_the_fetch` already
failed before this change (20 items, expects 19).

## Page loads of long terms search the first three words (2026-12-12)

Layer 5 kept the crawler out of the log, but its searches still ran: 23 a day hit the database's
statement timeout, all page loads of four or five product-title words. `SearchController::PAGE_LOAD_WORDS`:
a search page loaded directly (no `X-Inertia: true`) with more than three words is redirected to the
search for its first three, unless the visitor is Google or Bing, or the words read as a gift question
(`GiftIntentParser`), which is long on purpose and linked from Instagram and mail. Typing in the search
box is an Inertia visit and keeps every word. GiftCoves runs on FrankenPHP (Caddy), so there is no
`.htaccess`; an edge rule in Cloudflare would need one of the five custom-rule slots, all in use.

Test: `SearchLongTermsTest::a_page_load_of_four_words_or_more_searches_the_first_three`.

## A few search page loads at once (owner, 2026-12-19)

**What happened.** On the morning of 2026-12-19, a scraper made about 4,000 of the roughly 7,900
requests GiftCoves got in an hour. Each one was a direct load of a search page such as
`/en/search/tp-link-archer-wlan`.

How it worked:
- **Browser:** it claimed to be desktop Chrome 156 on Linux, kept cookies, and sent Referer
  `https://giftcoves.com/`.
- **Addresses:** hundreds of home internet connections, mostly in the US, GB and CA, with some in NL.
- **Terms:** one to three words built from product titles, so the three-word cut above never
  applies to it.
- **Cloudflare:** it passes the challenges (the requests arrive through Cloudflare with a Cf-Ray).
  Because it spreads over so many addresses, the per-address rate limit never fills.
- **New visitor every time:** new `anonymous_identities` rows followed its searches one for one,
  about 3,900 at 09:00 UTC against about 500 in a quiet hour. It never sends `bc_visitor` back, so a
  limit per session would not fill either.

**The cost.** Each search took about 2 s of database time. The database ran at 240% CPU and the
server at a load of about 5 on 6 cores.

**The fix.** `LimitSearchPageLoads` sits on both search routes and caps what this path can cost,
whoever is behind it. A direct search page load holds one of `search.page_load_slots` cache locks
(default 1; Redis in production) until the page is rendered. If every slot is taken, the request
waits up to `search.page_load_wait_ms` (2 s). After that it gets a short 503 page in the visitor's
language, with `Retry-After: 30`, `no-store` and `noindex`.

**Not limited:**
- Inertia visits, which covers searches typed inside the site and the page's own follow-up requests.
- Google and Bing.
- Signed-in users.
- Any visitor who sends `bc_visitor` back.

Who can still see the 503: a first-time visitor who opens a search link from outside the site
while the scraper is running.

**Each slot is a lock with a 60 s expiry,** so a request that dies holding one frees it on its own.
To widen the cap without a deploy, set `SEARCH_PAGE_LOAD_SLOTS` on the app in Coolify.

Test: `tests/Feature/SearchPageLoadLimitTest.php`.
