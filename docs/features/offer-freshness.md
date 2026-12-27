---
feature: Offer freshness
area: Catalogue / SEO
status: active
date_added: 2026-12-27
---

# Offer freshness

Bol, eBay and Tradedoubler offers are stored when a search finds them. Nothing asked about them again,
except for watched products, so a product that sold out stayed "in stock" at its old price.

Measured on 2026-12-27 on 200 stored bol offers for nl-nl that we called in stock:

| | random (139) | hyped toys and cards (59) |
|---|---:|---:|
| sold out at bol | 25 (18%) | 19 (32%) |

Of 114 random ones still for sale, 44 had another price and 25 were more than 10% off. Two offers got no answer.

About 4.6 million bol offers are stored and our bucket allows at most ~690,000 requests a day, so
checking everything daily is impossible. Four things together instead:

1. **When a page is opened** (`OfferRecheck::forPage()`). The page shows what is stored. Its JavaScript
   then asks for the deferred prop `liveCheck`, and the answer replaces the price, the offers and the stock.
2. **Every night** (`RecheckShownOffers`, 01:30): offers on lists and in Coves, about 6,200, at two a second.
3. **Sold out is said plainly**: "Uitverkocht bij bol.com" in the price's place, the restock alert, and up to
   four similar products in stock (`SimilarInStock`).
4. **No promise without a check**: a live offer nobody confirmed for 7 days shows "Prijs gecontroleerd op …"
   instead of "Op voorraad", and the structured data leaves `availability` out. The price stays in.

## Decisions

- **Only price and stock are written**, plus a barcode where the offer had none (eBay's search leaves it out). A shop's answer about one product has no brand (search fills it in from
  the catalogue) and another picture size. Storing it whole would blank brands. `RefreshWishlistedProducts`
  did exactly that until this change and now uses the same narrow write.
- **`offer_checks` is a table of its own.** `products.last_seen_at` moves only when an offer changes, so it cannot
  say "checked, nothing changed". The last confirmation is the later of the two. Every write by `OfferUpserter`
  outside a feed run counts as a check, so searches keep offers fresh too.
- **Feed offers are never "unconfirmed".** Ingestion retires what a feed drops.
- **No answer is not "gone".** The row stays; after 7 days the page stops promising stock.
- **Bol sends no price for a sold-out product**, so the stored price becomes empty, as it does from a search.

## Limits on the page check (`giftcoves.recheck`)

- An offer is asked about at most once per 6 hours, 15 minutes after a missing answer; three offers per page.
- All pages together take 2 requests a second, one address 30 a minute.
- Known crawlers cause no request, and something that only fetches the HTML never asks.
- A shop that takes over 4 seconds is left alone for a minute, because each wait holds a web worker.
- A refused or failed check shows nothing (`app.tsx`, `visiting`). Production throttles product pages for visitors
  outside the Benelux with a 429, and Inertia would otherwise put its error dialog over a page that loaded fine.
- `OFFER_RECHECK_ON_PAGE=false` turns the page check off.

## The nightly run

Slices of four minutes, each queueing the next from the last offer reached, so a redeploy loses one slice. It
skips what was checked in the last 20 hours. Ten silent answers in a row from a shop skip that shop for the
rest of the slice. It stops five hours after it started.

Clicks do not decide what is checked: 755,579 were logged in 30 days on 597,981 different products, which looks
like crawlers rather than people.

## After the first deploy

`offer_checks` starts empty, so every live offer unchanged for a week loses its "in stock" until it is checked.
That is intended: nobody knows whether those are in stock.

Tests: `tests/Feature/OfferFreshnessTest.php`.
