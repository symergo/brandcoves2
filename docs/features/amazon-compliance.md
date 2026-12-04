---
name: Amazon Associates compliance
area: Core / Legal
status: Active — enforced in code; no Amazon API connector; tagged Amazon search links live in nl-nl and both be-*; page import stores ASIN decisions since 2026-09-14
date_added: 2026-08-07
---

# Amazon Associates compliance

Every feature audited against the Amazon Associates Programme Operating
Agreement and the Product Advertising API License Agreement.

> **Read this before building anything that touches Amazon data.**
>
> **And verify it.** These agreements change, differ by marketplace (amazon.nl,
> .fr, .es, .de each have their own local terms), and this audit reflects the
> rules as understood at the time of writing, not legal advice. The items marked
> **VERIFY** are ones where the exact wording materially changes what we may
> build, and should be checked against the current agreement text before Phase 8.
>
> The stake is real: a violation costs the Associates account, and with it every
> Amazon link on the site retroactively.

**Getting the account in the first place is a separate problem, and it has a
plan.** This document governs what may be built *once* Amazon has approved us.
Approval itself means showing Amazon a content property rather than an affiliate
directory, in English, and the `en` market is Dutch-titled and price-led today.
[../showcase-mode.md](../showcase-mode.md) is an archived, unstarted plan for
turning `/en/` into that — filed in `docs/` rather than here because no code was
written. Read it before designing anything in that direction; the research in it
(what the `en` catalogue actually contains, and which seams the change goes
through) is the expensive part.

## The line: storage is fine, *tracking as a feature* is not

The distinction that matters most here, and the one easiest to get wrong in
either direction:

> **Amazon prices may be stored. A price-tracking feature may not be offered.**

Recording a price is not the restricted act. Building a product on top of that
record — a price chart, a "cheapest it has ever been" claim, a price-drop alert
— is. So the gate sits on the **read** side, not the write side:

| | Stored? | Shown as a tracking feature? |
|---|---|---|
| Awin, bol | yes | yes |
| Amazon | **yes** | **no** |

`Source::allowsPriceStorage()` is true everywhere. `allowsPriceTracking()` is
false for Amazon and gates the discount badge (`ProductGrouper` takes a
group's `previous_price` from trackable sources only) and price-drop alerts.
The sparkline and the "typical price" claim it once also gated are gone: the
chart left the product page, and `price_history` was dropped on 2026-09-12.

This also means internal uses of stored Amazon prices remain available —
detecting that a feed moved, or spotting a merchant with a permanently inflated
reference price — because none of those are a visitor-facing feature.

## An exception was made on 2026-09-14, and here is exactly how far it goes

The browser extension (see [page-import.md](page-import.md)) stores an Amazon
page's **title, description, image URL, category and EAN/UPC** in
`amazon_products`. That is mirroring, which is restriction 3 below, and it was
asked for directly by the owner — who also drew the line: **not the price, yet.**

Worth being precise about what did and did not move, because the next person to
read this will be deciding whether to go further.

| | Before | Now |
|---|---|---|
| ASIN, brand, category, classification | stored | stored |
| Title | stored as *input to a decision*, never rendered | stored, same intent |
| Description, image URL | **not stored** | **stored** |
| EAN / UPC | no way to obtain one | stored when the page prints one |
| Price, availability | not stored | **still not stored** |
| Anything in `products` / search / email | never | **still never** |

`Source::allowsCatalogueStorage()` is still `false` and the nine call sites
gated on it are untouched, so none of this reaches search, offer comparison, a
chart, a wishlist or an email. `AmazonComplianceTest::the_capability_matrix_is_what_the_policy_says`
asserts that gate directly rather than trusting it.

Price is held back for a reason worth keeping: it is the field bound to the
24-hour refresh rule, and the one a person acts on and is wrong about. It is not
read by the scraper, not accepted by the validator, and has no column — three
refusals rather than one. Adding one is a decision about this document, not a
schema change.

**The barcode is what this buys:** a way to fill `amazon_products.identity_key`,
the bridge to a product group. How often a page prints one, and what uses it,
is in [page-import.md](page-import.md#the-barcode-is-the-point).

## The other restrictions that shape the product

| # | Restriction | What it constrains |
|---|---|---|
| 1 | No price-tracking feature | Sparkline, price alerts, historical claims |
| 2 | No Associates links or product content in email | Alerts, digests, shared-list mails |
| 3 | No mirroring the catalogue | Storing Amazon products in our search index — and see the exception above, which stores page content in `amazon_products` but still nothing in the index |
| 4 | Displayed prices need an "as of" time and a disclaimer | Bare price display |
| 5 | Links must go to Amazon, unobscured | Aggressive redirect/cloaking patterns |

Restrictions 1 and 2 together are why **price alerts are not offered on Amazon
offers**, which is what prompted this audit — an alert is price tracking with an
email attached, so it collides with both.

## Feature-by-feature

| Feature | Amazon | Awin / bol | How it is enforced |
|---|---|---|---|
| **Search & offer comparison** | ✅ live only | ✅ | `allowsCatalogueStorage()`, in `SearchService::pullLiveResults()` — Amazon offers are never upserted into `products` |
| **Cheapest-offer comparison** | ✅ at render | ✅ | Amazon prices come from a live fetch, never a stored aggregate |
| **Price recording** | ✅ stored | ✅ | `allowsPriceStorage()` — true everywhere; storage is not the restricted act |
| **Price history / sparkline** | n/a | n/a | Gone: the chart was removed and `price_history` dropped on 2026-09-12 — see [ingestion.md](ingestion.md#three-prices-instead-of-a-history-2026-09-12) |
| **"Previously €X" / discount badge** | ❌ not shown | ✅ | `ProductGrouper::recomputeAggregates()` takes `previous_price` from trackable sources only |
| **Price-drop alerts** | ❌ | ✅ | `allowsPriceAlerts()` — the alert button is not offered |
| **Back-in-stock alerts** | ❌ | ✅ | Same. Availability is pricing data under the 24-hour rule |
| **Wishlists** | ⚠️ decision only | ✅ | Store the ASIN; title and image at render from `amazon_products` (since 2026-12-04, see amazon-links.md), never a price |
| **Wishlist daily refresh** | ❌ no email | ✅ | Refresh is fine; notifying by email is not |
| **Daily Picks** | ⚠️ decision only | ✅ | Already designed this way: persist the ASIN plus scoring metadata, re-fetch live, hide on failure |
| **Daily Picks email digest** | ❌ exclude | ✅ | Digest must contain no Amazon items at all |
| **Buying guides** | ⚠️ live prices | ✅ | An Amazon item in a guide needs its price fetched at render, not baked into the page |
| **Gift Whisperer** | ⚠️ live only | ✅ | Scoring may use live data; the giftable index may not store Amazon rows |
| **Barcode scanner** | ✅ live lookup | ✅ | A live lookup by EAN is exactly the permitted pattern |
| **A pasted link on a list** | ⚠️ ASIN lookup only | ✅ | `LinkRouter`: an Amazon link is never fetched, not even a short link. The ASIN is looked up in `amazon_products`; a mapped group becomes the item, otherwise the item stays as typed and nothing from Amazon is stored. See [pasted-links.md](pasted-links.md) |
| **Outbound links** | ✅ direct anchor | ✅ via redirector | `requiresDirectLink()` — see below |
| **"Bekijk op Amazon"** (2026-11-23) | ✅ ASIN only, no price | n/a | `amazon_matches` holds storefront, barcode, ASIN, date; a direct tagged `/dp/ASIN` link on product pages and search cards. See [amazon-links.md](amazon-links.md) |
| **Price "as of" disclaimer** | ✅ shown | n/a | `requiresPriceTimestamp()` |
| **Search-result caching** | ⚠️ 15 min | ✅ | `maxPriceAgeSeconds()` — well inside the 24-hour limit |

## Outbound links: two paths, one per source

**Resolved — Amazon links are direct anchors.** Amazon requires Associates links
to be unobscured, so its offers never touch the redirector.

| Source | Link | Click recorded by |
|---|---|---|
| Awin, bol | `/{market}/go/{offer}` → 302 | Server, in the redirector |
| **Amazon** | **direct `<a href>` to amazon.xx** | `navigator.sendBeacon` on mousedown |

`Source::requiresDirectLink()` decides, and `Product::outboundUrl()` returns the
right one. Three things make this safe rather than merely different:

- **The redirector refuses a direct-link source outright** (404). A hand-built
  or cached `/go/` URL must not quietly still work — that is exactly how the
  requirement gets violated months later by someone who did not know about it.
- **`outboundUrl()` returns null when the stored URL is unsafe**, so the view
  renders no link at all. The redirector normally performs the scheme check;
  on the direct path there is nothing between us and the browser.
- **The beacon is fire-and-forget.** It fires on mousedown so it is queued
  before the browser starts unloading, uses `sendBeacon` because a normal fetch
  usually dies with the page, and returns 204. A failure loses one analytics row
  rather than a sale.

The beacon route is CSRF-exempt, deliberately: `sendBeacon` cannot set headers.
It writes an analytics row and nothing else, is rate-limited, and the worst a
forged request can do is skew a click count.

**Trade-off accepted:** beacon-recorded clicks are less reliable than redirector
ones — ad blockers and privacy settings drop some. Amazon click counts will
therefore under-report relative to Awin and bol. Events carry `via: beacon` so
the two are never compared as if they were the same measurement.

### A third path: Amazon named inside an article

Editorial prose mentions Amazon constantly — it is the shop the reader checks
next whatever we do. Those mentions were flat text while the search page beside
them carried a tagged hand-off, so `CoveMarkup` grew a token for it:

```
[[amazon:draadloze koptelefoon|op Amazon]]
```

It resolves through `AmazonSearchLink`, the same class behind the search
sidebar, and therefore inherits the two rules that matter without restating
them. Four properties, each load-bearing:

- **It is a search URL, never a deep link to an ASIN.** Invariant 6 says we do
  not mirror Amazon's catalogue, and a hand-written ASIN in an article is a
  product claim with no price, no stock and nothing to re-check it. It also
  keeps this clear of `requiresPriceTimestamp()` — there is no price on the page
  to timestamp.
- **A market with no Associates tag gets no link.** `AmazonSearchLink::for()`
  returns null, the token degrades to its label, and the sentence still reads.
  `en` and `es` have no tag issued, so they carry no Amazon links at all —
  which is a visible absence rather than traffic sent under nobody's tag. This
  is what implements "Amazon links in the Dutch and Belgian markets only"
  without a market list in the content.
- **`rel="sponsored nofollow noopener"`, and a new tab.** `nofollow` alone no
  longer says what an affiliate link is, and an editorial link a search engine
  cannot distinguish from a paid one is what costs a site its rankings.
- **The model is never told the token exists.** `promptContract()` omits it
  deliberately — see the note there. Which sentences carry a commercial
  hand-off is an editorial judgement, and not one to delegate to something also
  being asked to sound helpful. Authored Coves use it; generated ones do not.

The affiliate disclosure requirement below applies to these pages exactly as it
does to an offer table.

## Rules that bind us even with Amazon disabled

Two apply to how the code is *built*, not to what runs today, and are far
cheaper to honour now than to retrofit:

- **Email must be source-aware.** Every mail we send has to filter its contents
  by `allowsEmail()`. Building the alert system Amazon-blind and adding a filter
  later means auditing every template.
- **Discount references must be source-aware.** An offer carries its own
  `previous_price`, and `ProductGrouper` reads it from trackable sources only,
  so an Amazon price can never become the "previously" figure on a badge.

## Required disclosures

- **Affiliate disclosure** on every page carrying affiliate links. Present in
  the footer and beneath the offer table.
- **Amazon-specific wording** is mandated and differs per marketplace; the
  English form is "As an Amazon Associate I earn from qualifying purchases."
  Since 2026-09-18 it is `site.footer.amazon`, written in all four languages and
  rendered in the footer of **every page of a market that has an Associates
  tag**. The terms pages keep their own copy in Dutch and English
  (`resources/legal/{nl,en}/terms.md`).

  It moved because the terms page was the only place it appeared, and `be-fr`
  has carried tagged Amazon links since the CTA shipped while its terms page
  falls back to English ([legal-pages.md](legal-pages.md)) — so a French reader
  never met the statement at all. The footer is also simply where it belongs:
  the programme wants the disclosure with the links, and an Amazon link is not
  only on the search page, because a Cove's prose can carry one
  ([amazon-search-cta.md](amazon-search-cta.md)).

  Gated on the tag rather than shown everywhere: `en` and `es` have none, show
  no Amazon link anywhere, and a disclosure about links that are not there reads
  as boilerplate. `HandleInertiaRequests` shares the fact as `amazonAssociate`;
  `AmazonSearchCtaTest` pins both halves, and that every language has the line.
- **Price timestamp and disclaimer** next to any Amazon price
  (`requiresPriceTimestamp()`), stating the price may have changed.

## What changed in the code because of this audit

1. `Source` gained `allowsPriceStorage()`, `allowsPriceTracking()`,
   `allowsPriceAlerts()`, `allowsEmail()`, `requiresDirectLink()`,
   `requiresPriceTimestamp()` and `maxPriceAgeSeconds()` alongside the
   existing `allowsCatalogueStorage()`.
2. `ProductGrouper` takes a group's previous price from trackable sources only, so an Amazon price never becomes a discount reference.
3. Alert buttons are only offered where `allowsPriceAlerts()`.
4. Mailables filter their contents through `allowsEmail()`.
5. Tests assert each of the above, so an Amazon offer cannot drive a discount
   badge or an alert by accident.

## Email: the link is not the only restriction

The question that comes up every time someone designs a digest: *if we do not
link to Amazon, can we include the product?*

**No.** There are two separate rules and dropping the link clears only one.

| | What it restricts | Does linking to our own page help? |
|---|---|---|
| Associates Operating Agreement | Special Links in email | Yes — no Associates link, no breach of this one |
| PA-API licence | *Product Advertising Content* — titles, images, prices, review data from Amazon's APIs — displayed anywhere but your site or app | **No.** The restriction is on the content, not the destination |

So an email carrying an Amazon product's title, image and price breaches the
second rule even when every link points at giftcoves.com. That is why
`Source::allowsEmail()` is documented as *"product data **or** links"* rather
than just links.

### What this means for the Cove digest

The email is the edition's own prose with Amazon filtered out of it, and the
filter lives in one place. Until 2026-09-09 it was a teaser instead — one
paragraph, four finds, one link — on the argument that a digest with nothing to
filter cannot be got wrong later. That is still true, and it cost the reader
the article: the mail read as cut off next to the page it pointed at. The
filter is `DigestBuilder::mayName()`, it is tested, and a second template
inherits it by construction. See [cove-subscriptions.md](cove-subscriptions.md).

The rule that makes it safe has to be stated as a rule:

> The email may name a product only when we hold that name from a **non-Amazon**
> source — an Awin feed, bol, or our own editorial. An Amazon-only item is left
> out of the price list, and its token in the prose becomes the writer's own
> words with no link.

A title lifted from PA-API is Product Advertising Content wherever it appears,
and putting it next to a compliant link does not launder it. Our own sentence
about the product is ours, and is sent.

### Links go to the product page, not to Amazon

```
/{market}/p/{id}/{slug}
```

Every link in the email is to our own site, where the Amazon offer is fetched
live and is licensed to appear. Earlier the link was a barcode search,
`/search?q={ean}`, on the belief that the search page pulled Amazon live and so
showed the fuller comparison; it does not, and a search for a number showed one
result under a heading made of that number. The compliance argument never
rested on which of our pages the link opened, only on the link being ours.

> Terms change and the EU Associates Programme differs from the US one. Read
> the current agreement for the locales in use before the first send. This
> document records reasoning, not legal advice.

## Across locales

The same ASIN is the same physical product on every Amazon storefront. That
single fact splits the data cleanly in two, and the split is what the schema
encodes:

| | Where it lives | Why |
|---|---|---|
| **The decision** — ASIN, giftability, surprise score, category | `amazon_products`, **one row, no market column** | A property of the product, not the storefront. Ours, and expensive to derive. |
| **What a shopper reads** — price, availability | Nowhere. Fetched live per locale at render | Mirroring is not permitted, and these genuinely differ per storefront. Description and image URL are the exception above: stored by the page import since 2026-09-14, read by nothing yet |

**Classification runs once per ASIN.** Doing it per locale would spend five
times the compute to produce five answers that ought to be identical — and
would not be, because the classifier reads the title and the title is
translated. `classified_locale` records which storefront's title was used, so a
surprising verdict is traceable.

### Every locale is offered; only one of them competes

A visitor in any market can select any locale. Someone who reads French and
lives in Belgium may still want the German price, and hiding it is us guessing
on their behalf about something they can see for themselves.

But **only the primary locale's price may enter the comparison**
(`AmazonLocale::isComparableIn()`). A foreign price carries foreign tax and
cross-border shipping; letting it win "cheapest" would beat a local offer the
shopper can actually act on. That is exactly the failure market-scoped identity
exists to prevent, so a foreign locale is always a labelled extra — *"also on
amazon.de for €40"* — and never a row in the offer table.

Belgium is the awkward case and the reason `primaryFor()` is a method rather
than a flat map: `amazon.com.be` exists but is thin, so `be-nl` defaults to
`amazon.nl` and `be-fr` to `amazon.fr`. The selector lets a visitor disagree.

`seen_in_locales` orders the tabs and is explicitly **a hint, not a fact** —
refreshed on a schedule, while the price is always fetched live. A stale entry
therefore costs one empty tab, never a wrong number.

## Other programmes

**bol** permits caching within its terms and has no equivalent email
restriction, but its rate limits are strict — see
[ingestion.md](ingestion.md).

**Awin** rules are per-advertiser rather than network-wide. Some advertisers
prohibit price comparison or restrict voucher content. Worth capturing per feed
if a merchant objects; nothing enforces it today.

## Amazon on a thin Daily (2026-11-25)

Owner: "Use amazon as well to find gifts for the coves for thin db". When the catalogue has fewer
than `picks.per_day` (6) finds on a Daily's theme, `EditionBuilder::amazonFinds()` fills the rest
from ASIN Data API's search on the day's own words (at most two words a day per market), through
`AmazonSearch::results()`: the same search, the same saved answer and the same 100-a-day budget as
the search page's Amazon section. The pick keeps only the ASIN (`daily_picks.amazon_asin`); the page
reads title and picture from `amazon_products` (`AmazonSearch::saved()`) and shows them under "Ook op
Amazon" as the search page's Amazon card: our tagged link, sponsored, no price, no save button.

- Markets with a storefront only: be-nl, be-fr (amazon.com.be), nl-nl (amazon.nl), and en on
  amazon.de in English since the same evening (below). es gets nothing.
- Never on a day with no find of our own: the article is written about our finds, and a page of only
  Amazon cards would be Amazon's page under our name.
- The article does not name Amazon picks: they have no product group, so no `[[product:]]` token
  resolves to them; they are cards below the article.
- Off switch: `DAILY_AMAZON_TOP_UP=false`.

## Amazon in the shops list (2026-11-25)

Owner: "Amazon sites staan niet tussen winkels", then "Amazon is not 1 shop, every locale has one".
`/{market}/shops` lists our merchants, and Amazon is none, so `ShopsController::withAmazon()` adds
every European storefront in `giftcoves.amazon_shops` (amazon.com.be, .nl, .de, .fr, .es, .it, .pl,
.se, .co.uk), each as a shop of its own, on every market, in name order with the rest. A storefront
carries our tag where any market's `amazon_search` entry holds one for that host (.com.be and .nl
today), else it links untagged; on en every link asks for English (`language=en_GB`). Each links to
the storefront's home page, `rel="sponsored nofollow"`, in a new tab, never through our redirector. No shop
Cove and no search filter behind them: those are for shops whose offers we hold. Test:
`ShopCovesTest::every_amazon_storefront_is_a_shop_of_its_own`.

## en on amazon.de and amazon.fr, in English, untagged (2026-11-25)

Owner: "use for en also the en version of amazon.de and amazon.fr", then "Use without tag. I'll add
them later". `amazon_search.markets.en` is amazon.de with `language=en_GB` on every link and search;
amazon.fr (also `en_GB`) is listed under `also`, which is where its tag is held. Searches, product
links, barcode matches and a thin Daily use amazon.de, the larger catalogue; one storefront per
market is what the code assumes in about eight places, and splitting en by visitor country would
also split its cached pages.

**This reverses an old rule:** a storefront without a tag used to show no link at all ("no link
beats an untracked one"). Now an empty tag sends the link untagged, which works and earns nothing,
until `AMAZON_TAG_DE` / `AMAZON_TAG_FR` are set in Coolify or in the admin's Affiliate settings. The
footer's Associates statement still needs a tag (`amazonAssociate`), because "we earn" is not true
before then. Barcode lookups (`LookUpAmazonMatches`) now also run for en's products on amazon.de,
inside the same daily cap.
