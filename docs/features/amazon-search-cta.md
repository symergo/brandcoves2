---
name: The Amazon search hand-off
area: Search / Affiliate
status: Removed (2026-12-04)
date_added: 2026-08-30
---

# The Amazon search hand-off

**Removed on 2026-12-04 (owner: "verwijder de algemene amazon zoeklinks").** No page offers an Amazon
search any more: the banner above the results, the card in the grid and the button on an empty page (search and
brand pages), and the barcode search under a product are gone, and the search grid holds 20 products again (no
slot kept for the card). The `[[amazon:term|label]]` token in Coves now renders its label as plain text (51
articles carried it, e.g. the Black Friday on Amazon pages). What stays: Amazon's own product cards and column
(`amazon`, by ASIN), the "Bekijk op Amazon" row on a product page (`amazonLink`), the Amazon storefronts on the
shops page and `[[shop:]]` links to Amazon. `SearchController`/`BrandController` still send `amazonSearch`, but
the pages only use its host and icon for those product cards. The text below is the history.

One link, in the search page's toolbar and on every product page with a barcode: **run this same search on
Amazon**. Tagged, so the click is attributed.

- Service: [`App\Services\Search\AmazonSearchLink`](../../app/Services/Search/AmazonSearchLink.php)
- Component: [`AmazonSearchCta.tsx`](../../resources/js/Components/AmazonSearchCta.tsx)
- Config: `giftcoves.amazon_search.markets` in [config/giftcoves.php](../../config/giftcoves.php)
- Tests: [`AmazonSearchLinkTest`](../../tests/Unit/AmazonSearchLinkTest.php),
  [`AmazonSearchCtaTest`](../../tests/Feature/AmazonSearchCtaTest.php)

## Why link to a shop we do not carry

Because the shopper opens that tab anyway. A results page with four offers has not answered *"am I
sure this is the best price"* — Amazon is the check they run next, and until now they ran it from
their own address bar, retyping the term, on a visit we neither saw nor earned from. The link turns
an invisible departure into an attributed one and carries the query they already typed.

It is also the only Amazon surface that does not run into invariant 6. That invariant forbids
*mirroring* — storing title, price, image or availability. A search URL holds none of that, and we
never request it, so nothing is fetched, parsed or stored. The whole feature is one anchor.

## The tags, and why the storefronts differ from `AmazonLocale`

| Market | Storefront | Tag | Env override |
|---|---|---|---|
| `nl-nl` | `www.amazon.nl` | none since 2026-11-30 (was `giftcoves-21`) | `AMAZON_TAG_NL` |
| `be-nl` | `www.amazon.com.be` | none since 2026-11-30 (was `giftcoves05-21`) | `AMAZON_TAG_BE` |
| `be-fr` | `www.amazon.com.be` | none since 2026-11-30 (was `giftcoves05-21`) | `AMAZON_TAG_BE` |
| `en`, `es` | — | — | no link |

**amazon.nl untagged (owner, 2026-11-30: "Remove amazon tag for amazon.nl").** The default in
`config/giftcoves.php` is now empty and neither Coolify nor the admin held a value, so every amazon.nl
link (search hand-off, the amazon.nl entry on the shops pages, `[[amazon:]]` and shop links in Coves)
goes out without `tag=` and earns nothing; the Amazon event banner on nl-nl shows nothing, since it
requires a tag. To bring a tag back: `AMAZON_TAG_NL` in Coolify or Admin › Shop and affiliate keys,
no code change.

**amazon.com.be untagged too (owner, 2026-11-30: "Also remove belgian associate tag").** Same
change for be-nl and be-fr (`AMAZON_TAG_BE`). Since then no market carries an Amazon tag: every
Amazon link on the site is untagged, the footer's Amazon Associates statement shows on no market
(`amazonAssociate` is false everywhere), and no Amazon event banner shows. The links themselves stay.

`AmazonLocale::primaryFor()` sends Belgian visitors to **`amazon.nl`**, because it is the deeper
catalogue and a Belgian shopper is usually better served by it. This table sends them to
**`amazon.com.be`** instead, and the disagreement is deliberate: an Associates tag is issued per
marketplace. A `.be` tag on an `amazon.nl` URL is not an error Amazon reports — the page loads, the
visitor buys, and the commission goes nowhere. Attribution decides the host here; catalogue depth
decides it there.

`be-fr` shares the `.com.be` storefront with `be-nl` because Amazon serves that marketplace in both
languages from one host, and there is no separate French-Belgian tag to route to.

**A market with no tag gets no link.** `en` and `es` are absent from the config rather than empty.
An untagged Amazon link is the failure mode that looks exactly like a working one, so a visible
absence is the safer default — and adding a market later is a config line, not a code change.

Since 2026-09-14 both tags can also be set in `/admin` under the affiliate settings, which overrides
the env value; see [affiliate-settings.md](affiliate-settings.md).

## Why the URL is built on the server

The tag is the whole point of the link, and a URL assembled in the browser would be missing it with
nothing in the rendered page to show that. `AmazonSearchCta` therefore receives a finished `{host,
url}` or `null`, and never composes one. `null` is the normal answer in two of five markets.

## `/s?k=`, not `?s=`

`/s` is the search **path**; `k` is the keyword **parameter**. They read as one thing in a URL —
`amazon.nl/s?k=koptelefoon` — and they are not. As a query parameter, `s` is Amazon's *sort* key
(`s=price-asc-rank`), so `/s?s=koptelefoon` sorts by a value that does not exist, over no query, and
answers with an empty page. `k` replaced the older `field-keywords`, which still redirects.

The term goes through `http_build_query` with RFC3986 encoding. A raw `&` in a search term — "Procter
& Gamble" — would otherwise end the `k` parameter and leave `tag` as a value on a key Amazon ignores:
a working page, zero attribution.

## The product page searches the barcode, not the title

The EAN is the only string that means the *same product* on the other side. A title search returns
the accessories, the refill and the previous generation; a barcode either finds this exact item or
finds nothing, and finding nothing is a truthful answer.

So the link is absent on a group whose identity is a folded brand-and-title key rather than a
barcode — the same condition that hides the barcode line above it, and a large share of the
catalogue. A link that quietly searches for something else is worse than no link.

## The mark, and why it is Amazon's favicon

The CTA carries the storefront's own favicon — `https://www.amazon.nl/favicon.ico` — which is the
same idiom offer rows already use for every shop (`Merchant::faviconUrl()`). Amazon's file, served by
Amazon: nothing of theirs is copied into our `public/`, which keeps this well clear of reproducing a
trademark, and there is no asset of ours to keep in sync when they change it.

A favicon URL is a convention rather than a guarantee, so the `<img>` hides itself on error instead
of reserving a placeholder box. A missing icon costs 24px of alignment; a broken-image glyph in the
middle of a button costs the click.

## Placement

- **Search:** since 2026-09-26, the right end of the toolbar above the results, opposite the
  Filters button, as a compact pill (`AmazonSearchCta` with `compact`: the same tagged URL, `rel`,
  favicon and host, one row high). It used to sit at the foot of the filter rail; the rail went away
  when the filters moved behind a button ([search.md](search.md#filters-behind-a-button-coves-above-and-what-others-keep-2026-09-26)),
  and the owner asked for it "in the same area". It is still an alternative to the whole page, not
  to any product on it, so it sits with the page's controls and never among the cards, where it
  would compete with the offers we do carry. Both views show it now, the by-store view included.
  Only when the URL carries a term. Since 2026-09-12 the page before anything is typed gets no
  link at all: `SearchController` sends null, so neither the rail nor the empty state can offer
  the bare storefront under "try searching on Amazon". The generic label was removed with it.
- **Brand:** the same place in the same rail, searching the brand plus whatever term chips are
  narrowing the page — a visitor who has clicked down to "Sony koptelefoon" hands that across rather
  than starting again at "Sony".
- **Product:** directly under the barcode it searches for, below the buy buttons.

**On a page that found nothing**, search and brand both move it into the empty state, in the middle
of the screen, and drop the copy in the toolbar (search) or the rail (brand) — two identical accent buttons on one view is one of
them being ignored. A dead end is where this link is worth most: we found nothing, the shopper's
question is still open, and the next thing they do is try the shop we do not carry. Shown even when
the emptiness is our own filters' doing, where "clear the filters" is the better answer and sits
above it.

Both render `rel="sponsored noopener nofollow"` in a new tab, the same as every other outbound
affiliate link on the site.

**And every page of these markets carries Amazon's own disclosure in the footer**, in the market's
language, since 2026-09-18. The programme requires that wording where the links are, and the links
are not only here: a Cove's prose can carry an `[[amazon:]]` one. Markets with no tag show neither
the link nor the sentence. See [amazon-compliance.md](amazon-compliance.md#required-disclosures).

**It is drawn as loudly as our own buttons** — accent fill, the shop's mark, an arrow — because a
quiet version does not get the click, and the click is the whole point. As a bordered note in the
rail it read as a footnote *about* Amazon rather than a way to go there, and the shopper still left
through their address bar: the outcome the link exists to replace. The cost is real and accepted, it
competes with our own primary actions on the same screen. It is placed where that competition does
least damage rather than toned down.

## Not gated on `AMAZON_ENABLED`

That flag governs the PA-API connector, which needs credentials and is still Phase 8. This needs
neither, so tying it to that flag would leave a shipped feature switched off waiting on an unrelated
one. The config lives at `giftcoves.amazon_search`, outside `connectors.amazon`, to make that
independence visible rather than a thing you have to read the code to discover.

## On a phone: under the first products (2026-10-05)

The owner found the search page crowded on a phone: under the title sat the watch button, Filters,
this Amazon button and the narrowing pills, four rows before the first product. On a phone the
button now sits after the first four products (two rows), or after the last when there are fewer,
as the same button with Amazon's logo, as wide as the screen, and a short label, "Ook op Amazon zoeken", so it is
one row on any phone. From `sm` up it stays in the toolbar, where there is room. Same link, same
`rel="sponsored"`. It is an alternative to the page, so on a phone it comes after the page has
had its say.

The same change put the watch button as a bell beside the title and Filters and the pills on one
row that scrolls sideways (`Search.tsx`, `WatchSearch` `compact`). The pills' old row was 36px
high around 40px buttons, which cut every pill off at the bottom on a phone.

## A card in the grid (2026-10-05, later the same day)

The owner then asked for the Amazon search as a product card. `AmazonSearchCard` is the size and
shape of a product card, Amazon's favicon in the picture slot, "Zoek :term ook op Amazon" as its
title and the storefront's host under it, the whole card one tagged `sponsored` link. It takes the
3rd, 4th, 5th or 6th tile (owner: "randomly"), or follows the last product when there are fewer, on
every width. The tile is drawn from the term, not from `Math.random()`: the page renders on the
server and again in the browser, and two draws would move the card as the page wakes up, so it
differs between searches and holds still within one. It is the only Amazon link on a page with
results: the toolbar button and the phone's button under the products both went, so
Amazon is not offered twice. It shows no Amazon product, only the way to search there (invariant 6).
The empty-results page keeps its own large Amazon card.

## And the button above the results again (2026-10-05)

The owner then asked for the button back "as before", beside the card: "Vergelijk prijzen voor :term
op Amazon" with Amazon's logo, on the row above the results that also carries ""term" staat op 2
lijsten" (left) when there is one. On a phone the label drops the term ("Vergelijk prijzen op
Amazon"): the full sentence was cut off mid-word, and the term is the title right above. So a page
with results now has the button above them and the card in the grid. The same change removed the
info icon beside the lists line.

