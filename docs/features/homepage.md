---
name: The homepage
area: Core / Frontend
status: Active
date_added: 2026-08-10
---

# The homepage

## Play, send, come back (2026-12-29, the page as it is now)

Owner: "redesign giftcoves. make it more attractive and give it a better user experience so people
come back often and share the tools with friends". The old page was eight blocks of equal weight
(5,264 px on a phone), asked for a new Cove three times, and showed neither This or that nor
anything to send to somebody. Top to bottom now (`Pages/Home.tsx`):

1. **Hero.** The owner's title and subtitle, unchanged, and the search card. Beside them, instead of
   the drawing, **three pairs of This or that to play** (`HeroPairs`): doing something says more
   than a drawing. "Kies verder" continues the game at round 4, see
   [taste-discovery.md](taste-discovery.md). Signed in with a birthday within 30 days, the headline
   names that person and the button opens Find a gift for them.
2. **Voor jou**, signed in only.
3. **Voor wie zoek je iets?** One tap per relation, to `/gift?relationship=mother`.
4. **Stuur ze iets** (`SendSomething`): voucher, drawing names, wish list, group gift. All four
   are only finished when somebody else opens a link. Replaces the Secret Friend band, the vouchers
   band and the three entry cards. "Tip een vriend" shares the tool itself.
5. **Today**: the Daily and the morning mail; the four newest Coves; "Wie is er binnenkort jarig?"
   to `/people`. A birthday is the return reason that belongs to a gift site, and the reminder
   mails already existed; nothing on the page led to them.
6. **From anywhere** and one line on where products and the commission come from.

**Calmer, the same evening** (owner: "the black background on the sharing does not look right", "the whole
page looks a bit messy"). The hero is the only coloured band; everything under it is on the page's cream,
with one distance between sections, one heading size and one card. Drawings are straight, not tilted.
The ten relations are a full grid (2 or 5 across). The four things to send are whole-card links, with
one "Tip een vriend" for the section instead of four. The newest Coves are rows in one card beside the
Daily; the birthday card and the morning mail stand side by side under them. The dark table is only for
the vouchers' own pages.

**The pairs** (`FrontPagePairs`): only products a published gift Cove holds (Dailies fill up below
24), never anything erotic, at most EUR 150, two different categories, the dearer at most 2.5 times the
other. The same for everybody that day, new ones tomorrow. Five are sent and three played: a shop
can take a picture down before its feed says so, and a pair with a dead picture is skipped. No
pairs (a market with few Coves) means the old drawing. No prices on them: with prices the question
becomes which one is worth more. "None of both" under a pair (2026-12-30) is an answer too, and
travels on to the game; somebody who liked none of the three gets no "Your choices" and nothing to share.

**Not done on purpose:** the daily price game stays gone (owner, August 2026); no streaks or points.
Everything below is the log of earlier pages.

**Since 2026-09-26: seven sections in the owner's order** (the repositioning in
[../strategy.md](../strategy.md), section 6): the hero, three ways in, "From anywhere", Coves,
Daily, trust, and "Start your first Cove". The sections below that are a dated log; everything
before 2026-09-26 describes a page that has since been replaced.

## The page answers three questions (2026-09-26)

What is this, why should I care, what can I do now. Nothing else. The owner's structure, top to
bottom (`Pages/Home.tsx`):

1. **Hero.** Since 2026-10-03 a small line naming the category, **"Het sociale cadeaunetwerk"** (en
   "The social gift network"), over the headline **"Cadeaus geven en krijgen. Samen."** (en "Give
   and get the right gift. The social way.", fr "Offrir et recevoir. Ensemble.", es "Regalar y
   recibir. Juntos."), then a subtitle, **"Hou bij wat je zelf wil, deel, kies en geef samen wat een ander
   blij maakt. Minder gokken, meer 'hoe wist je dát?'"** (the owner's combination of three
   proposals plus "geef samen"), then the two buttons; the drawing beside the whole block, at the
   height of the title, which went one size down for it. Settled with the owner over several
   rounds: humour was liked but did not cover the site; "perfect gift" was dropped as a promise
   every gift site makes; "sociaal" was kept in English and in the category line only, because
   "op de sociale manier" reads as "being kind" in Dutch, where "samen" says it; four points under
   the headline (own list, choosing together, daily ideas, drawing names) were left out at the
   owner's word, and the pitch paragraph went with them. Before: "Find things worth giving, getting
   and sharing." with the pitch under it, and **Create a Cove** and **Find gifts** (to `/gift`; "Explore Coves" to `/coves` until the
   owner swapped it on 2026-09-28) beside the drawing; across the full width
   underneath, until 2026-09-27, a row of three verbs ("Zoek alles · Voeg alles toe · Deel alles",
   briefly "Zoek · Verzamel · Deel" with links). The owner removed it the same day: the search card
   right under the hero and "Van overal" below say the same with something to press.
2. **Three ways in**, one per audience: a gift (Find a gift, `/gift`), a wish list (Create my Cove),
   browsing (`/coves`).
3. **From anywhere.** Each of the four lines links to where it is done (owner, 2026-09-27): pasting a link and adding a photo to My Coves, where the + on every list card opens the add panel; scanning to `/scan`; searching to `/search`. Paste a link, scan it, search it, or, when it is not sold online, take a photo and add it (the picture icon, added 2026-09-27 at the owner's request; four items, so the row is 2 or 4 columns, never 3); the sources named generically ("Big online
   shops · Independent makers · The shop round the corner"), never other companies' names
   (owner's decision: Amazon's terms restrict the use of its name and marks).
4. **Coves**: one card per kind of Cove since 2026-09-29 (owner: "remove the cove lists, put cards
   to the different cove types instead"). The six entries of the Discover menu, with its names and
   icons: Cove van de dag, Verrassingscove, Cadeaus per type, Slim kopen, Community Coves, Merken &
   winkels; one per row on a phone, where two side by side split "Verrassingscove" mid-word. Until
   then the band was six Coves drawn at random (held an hour per market), followed by a band of the
   newest Community Coves ("Wat anderen verzamelen"). Both lists went, and the controller no longer
   sends `coves` or `collected`.
5. **Daily**: today's Cove and the signup. The owner first put it after the Coves on purpose;
   **since 2026-10-02 it sits right under the three ways in** (owner: "zet cove van de dag op home
   net onder 'gewoon rondkijken'", the third of those cards), so it now comes third, before From
   anywhere and the Coves cards. The numbering above is the original order.
6. **Trust, short**: where products come from, and that a commission never changes the price.
7. **Start your first Cove**, the page's first question asked again at the end.

**6 and 7 side by side since 2026-09-27** (owner: "sections on the homepage with no content on the right"): two cards in one row, trust left and the last call to action right, stacked on a phone. Each was a short block on the left of an empty width. The morning-email card (`CoveSubscribe`, also on the daily Cove) went the same way: text left, form right.

**The title and meta description, rewritten 2026-10-03** (owner: "update the site title and
meta"). `home.title` serves the browser tab, the search listing and the social card at once (the
hero has its own headline), so it carries the brand. Both led with wish lists only ("GiftCoves
verlanglijsten: cadeaus geven en ontvangen aan de beste prijs"), from before the gift finder, the
gift-idea pages and the Cove van de dag existed. A first rewrite led with price comparison; the
owner turned that down the same day ("remove the price comparison aspect, focus on the tools to
build lists, collaborate, inspire"). So they now name **verlanglijsten, cadeau-ideeën en samen
geven**, and the description says what you do: make lists from any shop, choose a gift
together, draw names, find ideas per person. A third pass the same day added the **giving
community** (owner: "add idea of the 'giving community'"): the title says "samen geven" (en: "a
giving community") and the description ends on a community of givers who inspire each other.
Prices are not mentioned.
Kept under about 65 characters for the title and 155 for the description, the length a results
page shows before it cuts.

**Create a Cove works without an account** (owner's decision, 2026-09-26): it opens
`/lists?new=mine`, which an anonymous visitor can use; asking for an account first would put a form
on the first step of the growth loop. `HomePageTest` holds that.

**What left the page, and why.** The list wizard: it is where "Create a Cove" leads, so the page
stopped repeating the next page (and the controller stopped building its props). Recently viewed:
a convenience for a returning visitor, not an answer to the three questions. The search card left
too and came back under the hero the same day, at the owner's call (see the last section).

**Two places say less than the owner's draft, on purpose, until the thing exists.** The browsing
card and the Coves heading do not promise "Coves created by the community" or "what other people
are collecting": there were no public lists yet (roadmap step 6). They exist since later the same
day ([community-coves.md](community-coves.md)), and the copy has not been switched yet: that is
still to do, with the owner's wording.

### The drawing

**2026-12-29:** redrawn in the style of the Cove drawings, with a heart on its tag and no circles
behind it ([cove-scenes.md](cove-scenes.md)). Before that:

**Since 2026-10-05 the hero shows a wrapped present** (`Components/HeroGift.tsx`): a white box, a
brick-red lid and a peach bow on blush and peach circles, on the coral band, as in the Koraal
proposal the owner chose (see design-system.md, Koraal). The owner asked for it in place of the
line drawing below, which was removed. What follows is that drawing's history.

`Components/SharedCoveIllustration.tsx` (removed 2026-10-05), chosen by the owner from five sketches on 2026-09-26 (the
approval page: https://claude.ai/artifact/LAztQwdixhgaG8qLbBxSuK). A web shop, something handmade
and the shop round the corner drift into one cove, become a gift, and go out the back to two
people: from anywhere, into a Cove, to the people who matter. Same language as every drawing on
the site (one stroke, `currentColor`, the accent only as a wash, the logo's orange buoy in the
cove's mouth). `HomeIllustration` is no longer used on this page, and was deleted in the clean-up
the same day, with `CoveIllustration` and `ListIllustration`, which nothing drew any more.

The icons in the hero's bottom line are `ToolIcon` glyphs added for it: `link`, `barcode`,
`picture`, `people`.

## The pitch says who it is for, and that includes you

Rewritten 2026-08-15 with the rename to GiftCoves. It read *"You don't know what you want. / You
know who it's for."* — a good line for a site about finding things, and one that quietly says this
place is for buying for **other** people. Half the product argues otherwise: `wishlists.kind` is
`mine` or `for_someone`, `SuggestionProfile` carries a whole `for_myself` shape whose budget curve
exists precisely because *"nobody thinks their own €12 wish is thoughtless"*
([gifting-lenses.md](gifting-lenses.md)), and the receiver lens is the other half of the gifting
model.

So the headline names both — *"Something worth giving. / Yourself included."* — and the two CTAs
split the same way: **Find a gift** next to **Something for yourself**. The second is the one that
was missing; a visitor shopping for themselves previously had to read past a page telling them it
was for somebody else.

The intro names the tools rather than only the search, because the tools are what a visitor cannot
guess is here: lists, sharing, group giving, Secret Friend, the quiz. It stops at naming them. The
[Gift Cove](gifting-lenses.md) hub exists to explain them, and repeating that explanation on the
front page is how both pages get longer and neither gets read.

### The intro leads with the list, not with the search — 2026-08-16

It used to open *"GiftCoves searches bol, Amazon and hundreds of shops at once"*: a description of
the machinery, and one that positions the site as a price comparison engine. That is a category
where the visitor already has a habit, and we are not the shop they compare against.

It now opens with what the visitor makes — *"GiftCoves is where you make your wish lists and your
gift lists"* — and then what they do with it: share, club together on a group gift, run a Secret
Friend. The search is still directly under the paragraph as a box you can type into, which argues
for itself better than a sentence about it does.

The paragraph opens on the promise — *"Find and give the best gifts, to other people and to
yourself"* — and only then names the tools, one per clause: lists, sharing, a group gift, a
[Secret Friend](secret-santa.md), the [quiz](list-quiz.md). That sentence closed the paragraph in the
first draft and was moved to the front, because a paragraph that opens on *how* is asking to be
skipped by anyone who has not yet been told *what for*.

**Only the product name for the santa feature.** A draft of this rewrite carried *"a Secret Friend
or secret santa"* — the generic term alongside ours, on the theory that *secret santa* is what people
search for. It is not worth it on the front page: it puts two names for one feature in a sentence
whose job is to be scanned, and the recognition it buys belongs to the surfaces built for it
(`home.seo_description`, the santa pages, the page templates), not to the pitch. `nav.santa` — `Geheime
Vriend`, `Ami Secret`, `Amigo invisible` — is the one name the whole product uses, so it is the one
here.

The Dutch says *"organiseer een Geheime Vriend-**sessie**"* where the other three markets say only
the product name. *Organiseer een Geheime Vriend* reads in Dutch as organising a **person**; the
extra noun makes it the event you organise. Written as one hyphenated compound, not three loose
words — a proper name plus a noun is `Geheime Vriend-sessie` in Dutch, and the loose form is an
anglicism. Only `home.intro` carries it: `nav.santa` and every other santa surface stay
`Geheime Vriend`, because the feature is not called that, only this one sentence needs the verb to
land.

`home.seo_description` is unchanged and still leads with the search: it is read on a results page by
someone who has never heard of us, where "searches bol, Amazon and hundreds of shops" is the part
that distinguishes us from every other list site. The two keys are separate for exactly this reason —
see the note above them in `lang/en/site.php`.

The Dutch second headline moved with it, from *"Jezelf inbegrepen."* to *"Ook aan jezelf."*
*Inbegrepen* is the language of what a price covers; the line is the end of a sentence about
**giving**, and *aan jezelf* carries the same verb as the paragraph under it. The other three markets
keep *"Yourself included." / "À vous aussi." / "También para ti."*, which never had that problem.

### And then it was deleted — 2026-09-03

Everything above this line is history now. `home.intro` is gone, along with `home.search_label` and
`home.gifting_lists_hint`, in a pass over the whole site for text that repeats what is already on
screen.

The paragraph was three sentences and seventy words, and every tool it named — lists, sharing, a
group gift, a Secret Friend — is a card in the Organise band a screen below, each with its own line
saying what it is. So it was an index of the page written above the page, and it sat in the one
position that costs the most: between the headline and the search field, pushing the box a
paragraph further down the first screen. The reasoning that put it there was sound and is left
above deliberately — *the tools are what a visitor cannot guess is here* is still true. The cards
say it, and they say it where a visitor can act on it.

The headline and the two CTAs are untouched, and so is `home.seo_description`, which is read by
somebody who has never seen the site and is the one place the pitch still has to be a sentence.

**`home.search_label` went for a different reason: it had become a lie.** It was the search field's
`aria-label`, reading *"Search for a product or a brand"*, while the placeholder beside it had been
rewritten to *"Search for a gift or scan a barcode"* — so a screen reader announced one field and
everyone else saw another. Two strings for one control drift apart the moment one of them is
edited; the field now labels itself with its placeholder, as the search page's already did.

**The placeholder only offers the scan where the scanner is** (owner's report, 2026-09-14).
`ScanButton` is `md:hidden` — a laptop webcam pointed at a shelf is a party trick — so on a desktop
the field was promising a scanner with no button anywhere on the page. `home.search_placeholder_plain`
is the default, which is what SSR renders and what anybody without JavaScript keeps, and
`SearchCard` swaps in the scanning wording after mount when `(max-width: 767.98px)` matches, the
same breakpoint the button hides at. It listens for changes too, so turning a phone sideways takes
the offer away with the button. Promise and control appear together or not at all.

**`home.gifting_lists_hint`** was the zero-state line under the Lists card: *"Keep things for
yourself or share them with others"*, under a card called **Lists**. The card showed its count when
there was one and nothing when there was not — until the band intros went too, below.

### The four band intros went as well — 2026-09-04

`home.organise_intro`, `discover_cove.intro` on the homepage, `home.personas_intro` and
`home.coves_intro`. Each was one sentence between a band's heading and its cards, and each was doing
the same job the cards under it were already doing at greater length: *"Somewhere to keep what you
want, what you are getting other people, and what several of you are buying together"* is the
Organise band's five card titles rewritten as a list.

They cost more than their words. Five bands each opening heading-sentence-cards is a rhythm that
teaches a reader to skip, and on a phone the sentence is two or three lines above the first thing
they can tap. The heading names the band; the cards say what each one is; the sentence in between
had to invent a reason to exist, and what it invented was a summary.

`discover_cove.intro` and `home.coves_intro` still exist — `/discover-cove` opens with the first and
uses the second over its own articles band, and there the sentence sits under an `h1` rather than
between a heading and the cards it describes, with no five-band rhythm around it. Only the two keys
nothing else rendered, `home.organise_intro` and `home.personas_intro`, were deleted.

**The hero's search-help link went with them.** `search_help.link` — *"What can I search for?"* —
sat under the search form, offering to explain a disappointment nobody had had yet: on the front page
that question is answered by typing, and the hero exists to get somebody into the box. The link stays
on `/search`, where it arrives after a result set, and it is now in the footer of every page under a
shorter name. See [search-help.md](search-help.md).

**One card needed a line as a result.** *My lists* was the only card in the Organise band with no
hint of its own when the visitor has no lists yet — it had been leaning on the band intro. It now
carries `home.organise_mine_hint` in that state, the same count-or-description shape the Secret
Friend card uses, and it says the part a first-time visitor is actually unsure about: the list is
private until they send somebody the link.

## What it does not end on: catalogue counters

Removed 2026-08-10. The page used to close with three stat tiles — products indexed, groups with
more than one offer, guides published — and, when the catalogue was empty, a panel reading
"The catalogue is empty. Run a feed ingestion to populate it:" above `php artisan bc:ingest`.

Both were scaffolding, and honest scaffolding: real counts rather than placeholders, put there while
ingestion was being built so the page could not lie about how empty the catalogue was. They did that
job and then kept running long after there was anyone left to lie to.

To a visitor they are a boast about our warehouse. **"57,911 products" says nothing about whether we
have the one they want**, and a page that ends on inventory size ends on us rather than on them. The
empty state was worse: an artisan command, on the front page, telling a shopper to run something on
a server they do not have.

The numbers that survive on this page are the ones that belong to the **visitor** — their lists,
their people, their Secret Santa groups — or to a **Cove**, in its monthly search volume. Those are
reasons to click. A total is not.

It also cost three `COUNT(*)` queries per homepage request, two of them across `product_groups`,
which is the largest table we have. The controller no longer computes them.

## The bands that stayed, and why they are in this order

*(Order superseded 2026-09-13; see the last sections.)*

- **Today's Cove first.** The thing that makes someone return tomorrow should not be one click deep.
  A visitor who lands here and sees a dated edition with real finds learns that this site changes;
  one who sees a search box learns it is a search engine.
- **The gifting band, with counts where the visitor already has something.** "3 lists" is a reason
  to click; "Make a list" is not, once the lists exist. Anonymous-first, exactly like the lists
  themselves — someone who saved a product before signing up sees it here.
- **The Coves archive last.** The evergreen half. It earns traffic over years, and the front page is
  where a first-time visitor learns the archive exists at all.

## What people have been searching for: three, not six

*(The band was removed 2026-09-13; see "A search card where Recently searched was".)*

Changed 2026-08-15. The band under the pitch shows **three** terms, in one row at `lg` and stacked
below it.

Six wrapped to a second row and turned a glance at what other people are looking for into a block of
the front page competing with the editorial under it. Three is a sample; six starts to read as a
ranking, which is a claim this band does not make and cannot support — the terms are recent, not
popular.

No two-column step in the grid: with three cards it would always leave one orphan on its own row, and
each card carries four 40px thumbnails with nowhere to shrink to in a narrow column.

`RecentSearches::TERMS` is the single source and the read side slices to it as well as the write
side. Without that, lowering the number would keep showing the old count for up to 75 minutes after a
deploy, because the band is served from a cache the hourly job writes.

## The drawing beside the pitch

*History: this section describes `HomeIllustration`, the hero until 2026-09-26. The current
drawing is under "The drawing" above.*

Added 2026-08-15. The hero is a two-column band above `md`: the headline, the paragraph and the
search box on the left, and one large drawing on the right.

It is the **only** illustration on the site that contains the logo. `CoveIllustration` and
`ListIllustration` are scenes *about* a surface, drawn in one stroke weight and `currentColor` with
the accent used only as a translucent wash. `HomeIllustration` speaks that same language — it has to,
sitting two bands above both of them, because two illustration styles on one page reads as two
websites — and then puts the real mark inside it, in its real colours, moored in the mouth of a
headland that is the logo's own arc scaled from r=15 to r=60. The tile does not take `currentColor`:
a recoloured logo is not the logo.

Two decisions worth keeping:

- **Beside the headline below `md`, never stacked.** On a phone the drawing stacked above or
  below the pitch costs roughly a screen of height and pushes the search field, the one thing
  the page wants pressed, under the fold. It was hidden there until 2026-09-08, when the owner
  asked for it back: it is the one place the mark appears at size, and a first screen without it
  is a page of words. It now sits beside the three-line headline at 128px (160px from `sm`), which
  costs no height, and the headline wraps the same three lines in the narrower column. From `md`
  it is the full-size drawing beside the whole pitch, as before. A redrawn phone version in the
  icon's composition was tried on 2026-09-08 and taken out within the hour; the owner preferred
  the scene itself, a size up.
- **One object in the bay, not a group.** At this size a crowd of small shapes turns into texture and
  the mark stops being the first thing the eye finds.

A rejected version replaced all seven card illustrations with a `CoveMark` tile — the logo with one
element swapped per section. It is a coherent system and it was the wrong trade here: the section
cards want to show *what a surface does*, which a drawing can and a recoloured logo cannot, and seven
near-identical tiles down one page is a pattern rather than a set of signposts. The mark earns its
place once, at the top, at size.

## On a phone the two card bands lie on their side

Measured 2026-08-30 at iPhone 13 width, against the running app. The page was **4,792px — 5.7
screens** — and `Organiseer` (1,318px) plus `Ontdek` (1,228px) were **54% of it**: nine cards at
226px each, 96px of that artwork, stacked one per row. Roughly three screens of navigation before a
phone reader reached a single product.

The desktop card is right and is unchanged: illustration on top, at size, five and four across. It
is only the one-column stack that fails, because the thing that makes the card work wide — a large
drawing leading each one — is exactly what makes nine of them unreadable tall.

So below `sm` the card is a **row**: the drawing at `h-12 w-16` on the left, title and hint on the
right. 226px becomes 102px, and the page 3,692px — 4.4 screens. The SVGs keep their `160x116`
viewBox and default `preserveAspectRatio`, so the smaller box letterboxes them rather than squashing
them; nothing about the drawings themselves changed.

**`sm:gap-0` is not decoration.** The row needs `gap-4`, and a `gap` set without a breakpoint reset
survives into the `sm:flex-col` card and stacks on top of its `sm:mt-4`. That silently added 16px to
every desktop card — caught by measuring the desktop layout before and after, not by looking at it.

Two smaller phone fixes in the same pass:

- **The search field wrapped.** Three controls on one 390px line left the input about 200px wide, so
  it clipped its own placeholder mid-word — "Koptelefoon, koffiem…" — and the example that tells a
  visitor what the box accepts was the half cut off. The field now takes its own line below `sm`,
  the scanner and submit share the next, and the submit grows to fill.
- **The intro is `text-lg` only from `sm`.** At phone width it ran to seven lines of near-heading
  type and took the first screen by itself, which is the same failure the drawing was hidden to
  avoid — see above.

## Making a list, from the Organise band — 2026-09-01

*(The band and its button went on 2026-09-13; the kind-first reasoning now lives in the list
wizard.)*

The band was five cards and every one of them was a **door into lists that already exist**: my
lists, shared with me, group lists, Secret Friend, the occasion. Nothing on the front page made one.
Every route to a new list ran through a product first — search, save, and the list appears
underneath — which works for somebody who already knows what they want and not at all for somebody
starting a birthday.

So the band now opens with a **Make a new list** button, between its heading and the cards.

**It asks which kind before it goes anywhere.** The three kinds differ in who may claim, who may
vote and who sees the money ([list-taxonomy.md](list-taxonomy.md)), and none of that is recoverable
from the words *new list*. Choosing is free at this moment and awkward afterwards: somebody who
picks wrong finds out weeks later, when the mechanism they wanted is not on the page. The list
wizard reached the same conclusion for its first step, and since 2026-09-12 the chooser here **is
that step's cards**: the same three label-only cards, the same *Who is it for?* heading, and the
same three sentences behind the same info icon (`wizard.kind_hint`, `wizard.kind_*_body`). Until
then the home page had its own smaller cards with a sentence printed under each label and its own
set of copy (`lists.new_*_body`, now deleted). Two surfaces asking one question should look like
one question: somebody who has met the wizard on the Gift Cove page recognises this at a glance,
and somebody who meets this first finds the wizard already familiar. It also brings the chooser in
line with the site rule that explanations sit behind an info icon and labels stay on the surface.

Later the same day the chooser gained a **fourth card, Secret Friend**, at the owner's request. It
is not a list kind — a group with a draw — but it is the fourth thing somebody pressing *make a
new list* may have meant. It deep-links to `?new=santa` like the other three: the wizard makes a
group since the same day (see [list-surfaces.md](list-surfaces.md)). Its sentence in the info tip
is `santa.subtitle`. Two columns from `sm` and four from `lg`, because four cards in three columns
leaves a widow.

**Each choice is a link to `?new=<kind>`, not a second create form.** `Lists/Index` already reads
that parameter to open the list wizard with the kind answered (a one-screen form until 2026-09-07); it was added so the Gift Cove's cards could land
on the thing they had just described. There is one `POST /lists` and one `ListMaker`, and this is a
shortcut into them rather than a parallel path that can drift.

**A disclosure, not a floating menu.** On a phone the band sits near the top of the second screen,
and a popover anchored under the button has nowhere to go but over the cards it is standing above.
A menu that covers what you were about to read is worse than one that moves it down. Escape closes
it.

**Outlined, not filled.** The accent button on this page is the search. Organise is not where the
page asks to be pressed first, and two filled buttons one screen apart is a page with no primary
action.

`lists.make_new` is a separate key from `lists.new_list`, and longer on purpose: on `/lists` the
button sits under a heading that already says *lists*, and here it has to say what it makes.

## A second phone pass — 2026-09-01

Measured at iPhone 13 width against the running app, after the pass described above. No overflow
either time; this was about how much of the screen the page spends on nothing.

- **The headline is `text-3xl` below `sm`.** Two sentences on two lines is the whole shape of it —
  that is what the `<br />` is for. At 36px in a 358px column *both* wrapped, so the reader got
  three ragged lines instead of two whole thoughts. At 30px the English is two lines again. Dutch
  stays at three (*"Iets wat het geven waard is."* is 28 characters and needs about 24px to fit,
  which is not a headline) — but 12px shorter per line, and the step to `text-4xl` now waits for
  `sm` with `text-5xl` from `lg`, so the desktop hero is unchanged.
- **`mt-14` between bands became `mt-10 sm:mt-14`.** 56px is read at arm's length on a desktop and
  at 20cm on a phone, where it is a seventh of the screen; five of those gaps is most of a screenful
  spent on nothing, on the device with the least of it. 40px is still comfortably more than the
  16px between cards *inside* a band, which is what keeps a band a band.
- **The Today card is `p-5` and the Cove cards `p-4`** below `sm`, both back to their old padding
  from `sm` up. 20px on every side of a card that is already the full width of the phone is the
  content column paying twice.

Together with the headline, 4,324px → 4,200px on `be-nl` and 3,258px → 3,114px on `en`. Small, and
the kind of thing that only shows up measured — `node scripts/shots.mjs home` prints the page height
and the overflow report, which is the half that matters.

## The band that was pushing the page sideways — 2026-09-01

Found by running `scripts/shots.mjs`'s overflow report against **production** rather than the local
app, immediately after the phone pass above shipped. Recently searched was **1,103px wide in a
390px viewport** on `en`, 823 on `nl-nl`, 653 on `be-nl`, 463 on `be-fr`. Only `es` was clean, and
only because it has no search history yet.

Two defaults, and either one alone is enough to break it:

- The `<ul>` was a bare `grid`, so the implicit column is `auto`, which sizes to **max-content**.
- A grid item's `min-width` is `auto`, which resolves to **its own content's minimum**.

Between them the row grew to fit *"bluetooth tracker koptelefoon draadloze…"* at full length, and
the `truncate` on the term never had a width to truncate against — it was doing nothing at all. The
fix is `grid-cols-1` on the list (Tailwind emits `repeat(1, minmax(0,1fr))`, which caps the track)
and `min-w-0` on the `<li>` (which lets the item shrink inside it). Verified by injecting exactly
those two rules into the live page before writing them: 1,103px → 390px, and the term truncates to
one 20px line instead of wrapping.

**The reason it survived a mobile pass that was otherwise measured.** The band is served from a
cache `RefreshRecentSearches` writes, and it is conditional on that cache having something in it. A
development database with no search history renders no band, so `node scripts/shots.mjs home`
reported a clean 390/390 page every time it was run — correctly, for the page it was looking at. The
overflow report is only as good as the data behind the page. Where a band is conditional on
production-shaped data, check it against production.

## Files

- `resources/js/Pages/Home.tsx`
- `resources/js/Components/HeroGift.tsx` — the hero drawing (a wrapped present, since 2026-10-05)
- `app/Http/Controllers/HomeController.php`
- `lang/*/site.php` — the `home.*` block

## See also

- [navigation.md](navigation.md) — the header, and why editorial leads it
- [daily-cove.md](daily-cove.md) — the edition this page opens with
- [brand-mark.md](brand-mark.md) — the mark, its palette, and everywhere else it appears
- [search-help.md](search-help.md) — linked from the footer on every page
- [list-taxonomy.md](list-taxonomy.md) — the three kinds the new-list button asks you to choose between

## The Discover band gained a fourth card

*(The Discover band left the front page on 2026-09-13.)*

2026-08-16. Ask others sits beside Daily, Surprise and the Coves, because it is a way of *finding*
something rather than a tool for keeping track of what you already chose.

Its sentence comes from `ask.nav_hint` — the same key the Discover hub uses — so the two pages
describing it cannot drift. That is also why `what` is now spelled out per entry in the band rather
than derived from the card's key: three of the four live under `discover_cove.*` and this one does
not, and inventing a fourth `discover_cove` key would be a second copy of a sentence that already
exists.

## The Organise band gained a registry card

The registry is a wish list with an occasion and a date on it, so the card links to that list rather
than to a surface of its own — there is not one, and inventing a URL for what is really a panel on
your own list is how two names for one page start.

It shows the **soonest upcoming** registry, not the newest: a registry is a date people are buying
towards, and last summer's wedding is not the list anybody is still adding to. Past dates are
excluded outright; an occasion with no date still counts, and loses to one that is actually
happening on a day.

**No claim state, ever.** This is the owner's own front page, so the card says what the list is
*for* and never how much of it has been bought — the exact surface where a helpful "2 of 8 bought"
would be added by somebody who had not read invariant #4. `HomeRegistryTest::the_card_carries_no_claim_state`
is the guard.

## The gift personas were on every shelf except the front page

Added 2026-09-01. `HomeController::coves()` selects `->articles()` — guide, seasonal and advice — so
a gift persona appeared at `/gift-ideas`, on `/coves`, in the sitemap and in the hreflang set, and
nowhere a first-time visitor would meet one. Not a regression: the band had never existed. On a
market whose only other Coves are advice articles, that made the front page read as a
consumer-rights blog.

**Its own band, above the articles one.** The articles band promises "long reads around a theme" and
prints a monthly search volume on each card; a persona is neither — it is a person to shop for, it
has no search volume, and it is drawn rather than described. Folding them in would have meant the
band could no longer say what its cards are with one name. Placing it *above* is the argument: the page has just
asked who the visitor is shopping for, and a persona answers that question where a buying guide
answers a different one.

Three, not six — the grid is three wide and this page already carries five sections, so one full row
says the shelf exists and "All gift ideas" carries the rest. Ordered by `published_at` like the shelf
itself, which is stamped once at first build and never refreshed by a rebuild; anything else would
reshuffle the front page whenever a persona's products were refreshed, which is movement no reader
could account for. The band does not render on a market with no personas.

The copy is the shelf's copy, in all four locales. Two headings for one thing that read differently
is how a visitor ends up unsure whether they are the same page.

`GiftPersonaTest::a_persona_is_never_served_as_todays_edition` had to be tightened for this. It
asserted `assertDontSee('De kruidenliefhebber')` on `/be-nl`, which was a fine proxy for the NULLS
FIRST trap while the front page showed no personas at all, and became wrong the day it grew a band
for them — a whole-page string search cannot tell the band from the trap. It now asserts the props:
not `today.theme`, and present in `personas`.

## The Coves band shows every shape a Cove takes (2026-09-08)

The band under "Coves" listed the six newest articles, which was the whole archive when it was
written. By September a market had personas, brand and shop Coves too, and a day that published
fourteen advice pieces turned the band into an advice column: the owner looked for the personas
under "Coves" and found none. `HomeController::coves()` now walks the kinds round-robin, persona,
article, brand, shop, newest first within each, six cards in all, and names the kind on the card
(`home.cove_kind_*`). The three personas the persona band above already carries are skipped, so the
same card is not on the page twice. A market with one kind still gets six of that kind.

## The discovery band names the personas (2026-09-08)

The band under "Ontdek" listed Daily, Surprise, the guides and Ask, and not the shape built
around a person. It now carries a fifth card to `/gift-ideas`, shown only once the market has a
persona, the rule the Discover hub already applied. `CoveIllustration` gained a `persona` scene: a
person with a gift beside them rather than in their hands, because the present is what this site
adds to who somebody is. Five cards wrap to three columns below `xl`.

## The persona band left the front page (2026-09-08)

The band above, added 2026-09-01, is gone at the owner's word. By the time it went the front page
named the persona shelf three times: the Discover band's fifth card, this band's three drawn
cards under "Cadeau-ideeën, per type", and the Coves band, which since the morning of the same
day mixes personas in with the articles, brands and shops. The band's job, meeting a first-time
visitor with a person to shop for, is done by the Coves band now, which no longer skips the
personas the band used to carry. `HomeController::personas()` sent three rows for the Discover
card until that band went too (2026-09-13, below); the method is gone. `home.personas_heading`
and `home.personas_all` were removed from the four language files; the shelf keeps its own copy
under `gift_ideas`.

## The pitch says what you make here (2026-09-13)

The hero now reads, in the owner's words: *"Give better. Get what you actually want."* — *"Create a
wishlist from anything you find online or offline. Share it with the people who buy gifts for
you."* ("én offline" added the same day: the barcode scanner is what makes the offline half true.) — two
buttons, **Create my wishlist** (the list form on My Lists, `?new=mine`) and **Find a gift** (the
Find a gift page, where the header entry of that name goes). A line under the buttons, *Search
anything · Scan a barcode · Keep it all in one place*, lasted a few hours: the owner took it out
the same day, once the search card below (next section) carried the field and the camera. The
sentence is `home.intro`, the key deleted on 2026-09-03 and reused.

The search field that sat under the headline went with it. It had replaced the Gift Finder button
and taught the site's second job on its first screen; the pitch now says the first job, the header
carries the search on every page, and the search card two bands down keeps the camera one tap from
the first screen. Everything below the hero is unchanged. The Dutch second line is *"Krijg wat je
écht wilt."*

## A search card where "Recently searched" was (2026-09-13)

The band of three recent searches is gone, at the owner's request, and a search card sits in its
place: a heading, one line, the field, the camera and the button. The band showed other people's
searches as pictures, rendered nothing in development or on a market without search history, and
answered a question nobody arrives with. The card asks the one they do, and it is the same
`SearchCard` that now opens the Find a gift page, so the two cannot drift apart the way the hero's
field and the search page's own once did. `home.recent_heading` went with the band;
`RecentSearches` still serves the search landing. The hero above keeps its two buttons.

## Today's Cove and its signup sit under the search card (2026-09-13)

At the owner's request the order after the hero is now: the search card, Today's Cove, the email
signup, then the Organise and Discover bands, then the Coves archive. The edition and the signup
had drifted below the two card bands, a screen and a half down on a phone, which contradicted the
rule this document already stated: the thing that makes somebody return tomorrow should not be
that deep. The search card answers the visitor who knows what they want; the edition answers the
one who does not, and the signup keeps them. Nothing inside the bands changed.

## The list wizard where the Organise band was (2026-09-13)

At the owner's request the Organise band is gone and the list wizard sits in its place, under the
heading "Make a new list" (`lists.make_new`, the words the band's own button carried). The band was
a heading, that button unfolding four kinds, and five cards into lists that already exist, with
counts and a registry card. The wizard those four kinds led to lives on My Lists and the Gift Cove;
the front page now mounts the same component, fed by the same `WizardOffer`, so making a list is
one step from the pitch that promised it. The cards into existing lists are where the header's
Make a list entry already goes.

With the band went `HomeController::gifting()` and `registry()`, the `home.organise_*` and
`home.gifting_*` copy in four languages, and `HomeRegistryTest`, whose subject was the registry
card. The section "The Organise band gained a registry card" above describes a card that no longer
exists; the invariant it cites (#4, no claim state on the owner's front page) still binds anything
that returns there. `HomeListWizardTest` pins that the front page feeds the wizard what My Lists
feeds it.

## The Discover band goes; the Coves band becomes a shelf of other Coves (2026-09-13)

At the owner's request the Discover band, five signposts to the Daily Cove, Surprise, the guides,
the personas and Ask, is gone from the front page; the header's Find a gift entry and the page it
opens carry those. The Coves band under it is now **More Coves**: ten published Coves of any kind but
the dailies, drawn at random and held for an hour per market, as rows rather than cards, each naming
its kind. It replaced six cards drawn round-robin from four lanes, and for an afternoon the ten
newest; the owner asked for a random pick, and asked that the page not say so. A heading like "More
Coves" is an invitation, "random" is an admission.

Three decisions worth keeping. **Dailies stay out**: one appears every day, so any list of ten would
be a week of editions with the writing pushed off the end, and they have Today's Cove above and
their own archive (`home.cove_kind_daily` stays, harmless). **The draw is cached**, an hour per
market, so a visitor who reloads sees the same shelf and the page does not pay for `ORDER BY
random()` on every hit; an hour is short enough that the shelf differs between visits on different
days, which is the point of drawing at random. **No dates on the rows**: a date implies an order the
list does not have. Blurbs are flattened to their labels the way the archive does it. `personas` no
longer reaches the page: the persona shelf's only remaining door here was the Discover card. The
order after the hero is: search card, the list wizard, Today's Cove, signup, what you looked at,
More Coves.

## A smaller drawing, and the search card back under the hero (2026-09-26)

Owner's call. The hero's drawing took the wider of the two columns (1 : 1.25) and read as the
page's subject; the words now get the wider column (1.4 : 1) and the drawing is capped at `max-w-sm`.
And `SearchCard` (field plus the barcode camera on a phone; Discover carried it too until its
rebuild the same day, so the home page is now its only user) sits
directly under the hero: somebody who arrives knowing what they want should not have to find the
header's search first.

## What others collect (2026-09-26)

The owner: "add what others collect". The home page left out other people's collections while public
lists did not exist; Community Coves do now (community-coves.md). A band **"Wat anderen verzamelen"**
sits under "Coves om te ontdekken": the six newest Community Coves as the same small cards the Find a
gift results use, with "Alle Community Coves →". It is drawn only when a market has at least one,
per the owner's no-empty-blocks rule. The "Gewoon rondkijken?" card now says "Ontdek Coves vol
ideeën, en wat anderen verzamelen." (`HomeController` sends `collected` from
`CommunityCoves::newest()`.)

## An Amazon sales event under the hero (2026-10-06)

The owner: "zet de Amazon Prime Days in de kijker onder de hero (met affiliate links)", on the
Dutch and Belgian markets, French included. Under the search card, while the event runs, a card
with Amazon's own banner and a short text links to the event page with the market's Associates
tag, marked sponsored (`rel="sponsored nofollow"` and the words "Gesponsorde link").

Configured, not coded (`giftcoves.amazon_events`, read by `App\Services\Search\AmazonEvent`): a
window in Belgian time and, per market, the event page's path and banner. The storefront and tag
are `amazon_search`'s, so a market without a tag (`en`, `es`) shows nothing rather than an
untracked link. The path is the event page itself (`/primebigdealdays` on amazon.nl,
`/joursprime?language=nl_BE|fr_BE` on amazon.com.be): Amazon forwards `/deals` there during the
event, and that forward drops the tag. Amazon published an NL and an FR banner and no Belgian one;
neither carries a date or web address, so they serve Belgium too.

Invariant 6 holds: a link and Amazon's own image, loaded from Amazon; nothing about an Amazon
product is stored. The home page is page-cached for 10 minutes, so the card can outlive the
event's end by that much. For the next event, add an entry to the config and its texts under
`site.home.{key}`.

## The search card in the hero, where the two buttons were (owner, 2026-11-07)

"Maak een Cove" and "Zoek cadeaus" left the hero, and the search card (field, barcode camera,
button) took their place inside the red band. It overlapped the band's lower edge before; that copy
is gone, and the band's bottom padding, which was room for the overlap, came down to match the
top. Both ways in stay one tap away: in the header, and in the three ways to start below the hero
("Vind een cadeau", "Maak mijn Cove"). The text column carries `min-w-0`, because on a phone the
field's own width pushed the column past the screen.

## Your Coves and your people, signed in (owner, 2026-11-07)

"When logged in, the homepage should be personalized with the coves and the people of the logged in
person." A band under the hero, `ForYou` in `Home.tsx`, fed by `mine` from `HomeController::mine()`:

- **Mijn Coves:** your own lists, whatever market they were made in (it filtered on the page's market
  until 2026-11-15, which left the band empty for somebody reading another market; a list belongs to a
  person, see [wishlists.md](wishlists.md)), last changed first, six at most, each with its
  four covers and item count. Lists somebody shared with you stay on Mijn Coves, where they are
  marked as theirs.
- **Mijn mensen:** the first six rows of `MyPeople::for()`, so the order is the people page's
  (nearest birthday or occasion first). Each card opens the person's page.
- Each heading has "Alles bekijken" to the full page. Two columns only when both halves have
  something; one half takes the width; nothing at all when both are empty, because the page below
  already says how to start.

**The page cache.** `/` is served from the anonymous page cache (`CacheAnonymousPage`), which only
answers requests with no session, no remember-me cookie and nobody signed in. A signed-in request
never reaches it, and a visitor's `mine` is null, so a personal band cannot be cached and shown to
somebody else. `HomePageTest::signed_in_the_page_shows_your_own_coves_and_people` holds both halves.

**Wider with the page (owner, 2026-11-07).** When every page went from 1152px to 1536px, the hero's
text column, its line under the title and the search field were still capped at 576px
(`max-w-xl`) and read as narrow. The text column now takes two thirds beside the present (it was
1.4 to 1), and the line and the search field go to 768px (`max-w-3xl`).

## The newest Coves beside the Daily (2026-11-07)

Owner: "put the latest coves on the frontpage", then "make the daily cove card on homepage smaller
and put the other latest guides next to it". The orange band under the three ways in now holds two
columns from `lg` up: the Daily card on the left (smaller: less padding, a smaller title, tighter
product tiles) with its subscribe box, and **Nieuwste Coves** on the right, the six newest published
Coves that are not a Daily (guides, advice, gift ideas, shop and brand pages), newest first by
`published_at`. Each is one row: its first in-stock product's picture, or the drawing an advice
article carries; its kind with the Discover menu's name and icon; the title and the start of its
intro, one line each. Either half alone takes the full width, so a market with no Daily still shows
the newest Coves and the other way round.

This brings a list of Coves back to the front page, which the 2026-09-29 redesign had swapped for one
card per kind. That list was a random shelf; this one is what changed lately, so a returning visitor
sees something new, and new pages get a link from the front page the day they go live. Two queries
(the Coves and their picks), in `HomeController::latest()`. The anonymous page cache still applies,
so a new Cove can take as long as that cache lives to appear.

**Mixed with the Dailies (same day).** Owner: "mix the latest 3 daily coves with the latest 3 other
coves in the newest coves band". The six rows are now the three Dailies before today's (today's own
is the card beside the list, and a repeat would waste a row) and the three newest other Coves, sorted
newest first together: a Daily by the day it is for, anything else by when it went live. A market
short of Dailies fills the six with other Coves. A Daily row carries the "Cove van de dag" label and
icon from the Discover menu.

## "Coves om te ontdekken" removed (2026-11-07)

Owner: "verwijder de sectie Coves om te ontdekken op de homepage". The six cards, one per kind of
Cove (Cove van de dag, Verrassingscove, Cadeau-ideeën, Slim kopen, Community Coves, Merken &
winkels), are gone. Nothing becomes unreachable: the same six entries are in the header's Ontdek
menu on every page, and the newest Coves beside the Daily link into the same places. The page loses
six internal links to those hubs; the header menu carries the same links, so for a crawler little
changes. `home.coves_heading` stays in the language files because nothing else would notice it gone;
`home.coves_intro` is still used by the Discover page.

## The vouchers band — 2026-12-26

Under the Secret Friend band, on the markets that have vouchers (be-nl, nl-nl,
en): a dark band with the example ticket and "Maak een bon". Why it looks unlike
the rest of the page, and why it is absent on be-fr and es:
[vouchers.md](vouchers.md), "On the home page".
