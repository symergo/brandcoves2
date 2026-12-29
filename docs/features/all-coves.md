# All Coves

`/{market}/coves` — every Cove a market has published, in one page, grouped by the shape it takes.

Added 2026-08-29.

## The gap

When this page was added a Cove came in four shapes, each with an index of its own (a seventh kind,
Brand, now lives on the brand pages; see [cove-entities.md](cove-entities.md)):

| Kind | Index | What it is |
|---|---|---|
| `daily` | `/tips` | One edition every morning, addressed by date |
| `persona` | `/gift-ideas` | A shelf built around a person, permanent |
| `guide`, `seasonal`, `advice` | `/guides` | Buying advice and guides — "Shop Smarter" |
| `shop` | `/shops` | What a shop is like to buy from ([shop-coves.md](shop-coves.md)) |

Nothing held all of them. The word the site is named after pointed at four different rooms — three
archives and a hub explaining three of them — and a reader who had worked out that "Cove" is one
thing with several shapes had no page that showed the shape of the whole thing.

`/gift-ideas` made it worse by being in no menu at all. It shipped, it was in the sitemap, and it was
reachable from no page on the site.

## Bands, not a stream

A market publishes an edition every morning and a persona every few weeks. Anything sorted purely by
date is therefore the daily column with occasional strangers in it — the exact opposite of an
overview, and the reader would have to scroll past a month of editions to discover that personas
exist at all.

So: one band per kind, in the order the Discover menu lists them, each capped and each ending in a
link to the index that owns it.

**Two bands are not Coves at all.** Brand Coves lists `brand_stats` and Shop Coves falls back to
listing merchants — because the header calls those sections Coves, and an overview that silently
omitted two of the six entries above it would be an overview of something else. The shop band
*prefers* the writing: once a market has Shop Coves it lists those, and the directory of company
names is the fallback for a market where none has been written yet.

Brands come from `brand_stats` rather than a `distinct brand` over the catalogue, for the reason
that table exists: a brand's identity is its slug, feeds disagree about punctuation, and
"Audio-Technica" and "Audio Technica" are one brand with two spellings.

**Capped, because the value here is range.** Twelve per band (eight editions — they arrive daily and
would otherwise be the page), matching `DiscoverCoveController::COVES` and for the reason stated
there: more than a taste, fewer than an archive. Sixty of each would be three archives stapled
together, and this page would be a fourth index competing with three that already work.

**An empty kind drops its band** rather than heading nothing. The same rule the Discover hub applies
to today's edition: an empty shelf is worse than no shelf, and a market that has published no
personas yet should not be told it has a persona section.

**Editions link by slug, not by date.** `CoveKind::path()` takes "whatever addresses it" and its
docblock says a `Y-m-d` for a Daily — but `/tips/{date}` 301s onto `/tips/{slug}`, so linking by
date would send every click on this page through a redirect. The cards under the Daily Cove already
link by slug.

**A persona carries no date.** On purpose: it never stops being current, which is why it has no
`drop_date` in the first place, and printing its publication date would invite a reader to treat an
old one as stale.

## Why `/coves`

`/coves/subscribe`, `/coves/confirm/{token}` and `/coves/unsubscribe/{token}` already live under this
prefix — which is precisely why personas are at `/gift-ideas` and not here. This route is safe beside
them because it is the literal segment and **not** a `{slug}` catch-all. Adding one later would
shadow all three the first time somebody named a Cove "subscribe".

## The homepage's "All Coves" now means it

`home.coves_all` reads "All Coves" and pointed at `/guides`, so the front page promised the whole
shelf and delivered a third of it. It points here now. Two links reading the same words and landing
in different places is the drift this codebase keeps writing about.

## Community Coves, the last band (2026-09-26)

Lists other visitors published ([community-coves.md](community-coves.md)) get a band of their own,
the newest twelve, **after** everything the site wrote: this page is first the shelf of what we made,
and the band's own line says these come from other people. It links to `/coves/community`, which
has them all, newest or most saved first. That index sits under `/coves` as a literal segment, with
the slug a level below it, so the rule above (never a `/coves/{slug}` catch-all) still holds.

## Sitemap

*(Not since 2026-11-07: the sitemap lists Daily Coves, personas, guides and the latest searches only. See [seo.md](seo.md#sitemaps).)*

Listed at priority 0.5 — lower than any index it links to, because it holds no text of its own and a
crawler that finds the archives through it has found the better page. It is listed for the internal
links: it is the only node connecting the daily column, the persona shelf and the article archive to
each other.

## Files

- `app/Http/Controllers/CovesController.php`
- `app/Models/BrandStat.php`, `app/Models/Merchant.php` — the two bands that are not `DailyPickSet`s
- `resources/js/Pages/Coves/Index.tsx`
- `routes/web.php` — `GET /{market}/coves`, name `coves`
- `app/Http/Controllers/SitemapController.php`
- `lang/*/site.php` — `coves`, `nav.smart`, `nav.gift_coves`, `nav.all_coves`, `nav.hint_*`
- `tests/Feature/AllCovesTest.php`

## See also

- [navigation.md](navigation.md#the-menu-names-the-cove-types-2026-08-29) — the Discover menu that
  leads here, and why it now names kinds rather than surfaces
- [cove-curation.md](cove-curation.md) — where a Cove comes from
- [daily-cove.md](daily-cove.md) — the edition archive this page samples

## Cached (2026-09-27)

Every section of `/coves` is cached per market for ten minutes (`bc:coves:{market}`), forgotten when
a Cove is published and never kept past the Daily's drop time. A newly published Community Cove can
take up to ten minutes to reach this band. See [speed.md](speed.md), "Cove pages".

## The Coves pages in the poster look (2026-12-29)

/coves (`Pages/Coves/Index.tsx`): seven bands of the same card ran to 5,248 px on a phone and read as one list; it is now 3,154 px. The newest Daily leads with a large picture and the only filled button. It is labelled "Cove van de dag" with its date, not "today", because a morning without an edition leaves yesterday's there. Each kind has a shape: people and occasions are picture tiles, advice is rows, brands are only names, and shops and community share a row when both exist. Fewer show per kind on a phone, always with a link to all of them. What a kind is moved behind its (i). The kind icons stay in the row of jump links and are gone from the headings.

Daily edition (`Pages/Daily/Edition.tsx`): the opening spans both columns. It has the date as a calendar leaf, the theme at home-page headline size, Share and Save, and every product in one row (`FindsStrip`) to scan and save before reading. The row is left out when the article names no products, because the grid below is then the same list. Product cards in the article keep the picture on the left at every width.

The morning-mail signup moved from the very bottom to directly after the article. The old reason still holds: only somebody who has just read one knows tomorrow's is worth an inbox slot. On a phone, though, the rail and six more editions stood in between. Beside it are a second share button and a leaf for tomorrow with a link to the previous edition; an older edition shows the newest one there instead. "Previous" only appears when it really is the edition before, which can be known for the seven newest. The heading "De vondsten van vandaag" became "In deze Cove" or "Ook in deze Cove", since the page is also read weeks later.

Archive (`Pages/Daily/Archive.tsx`): the newest edition is twice as wide, dates are leaves, and the today badge matches Home. Still no intro line (owner, 2026-10-03).

Persona (`Pages/GiftIdeas/Persona.tsx`): the same opening and product cards, plus a share button it did not have. Still no dates, thumbs or signup, on purpose.

New components: `CoveFinds` (row, figure, card), `DayLeaf` (calendar leaf with a date, and `isoDay` for the server's "20 Aug 2026"), `NextCoves` (rows under a Daily or persona). Guides still use `MoreCoves`.

The leaf for tomorrow only shows on today's own edition: a failed morning must not keep promising one. `CoveRail`'s Geschenk Cove box is a white card with an outlined button.
