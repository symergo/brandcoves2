---
name: Design system
area: Frontend / Brand
status: Active — tokens, Button, Badge, the navigation beam, and since 2026-09-27 shared rows, popups, headers and empty states; most call sites not yet migrated
date_added: 2026-09-06
---

# Design system

The tokens live in [resources/css/app.css](../../resources/css/app.css) and the two primitives in
`resources/js/Components/Button.tsx` and `Badge.tsx`. This page records the rules that were
implicit before the 2026-09-06 review measured how often they were broken, and what was changed.

## What the review found

The token set was small and well used — 36 arbitrary-value utilities in the whole tree, three hex
literals outside icon files — but it was being *diluted* rather than ignored:

- 56 accent buttons in 41 distinct class strings; 32 without a hover state, 50 without a
  transition. Pressing around the site, some primary buttons responded and some were inert.
- The card radius token lost 42% of the time: 68 cards used `rounded-card`, 33 `rounded-lg`, 9
  bare `rounded`. The same visual object had three radii a page apart.
- Thirteen `text-[11px]` and one `text-[10px]`, below the smallest size the scale admitted.
- Three disabled opacities (40, 50, 60), none changing the cursor.
- Errors painted `text-accent` — the same terracotta as the submit button beneath them.
- `text-ink-soft/70` on cream at 3.4:1 and `text-accent` as link text at 4.1:1, both under the
  4.5:1 AA floor, on the price footnote of every product page and the "see all" link of every
  home band.
- `EntityRails` in `stone-*`/`emerald-*` with `dark:` variants that fired on the OS preference,
  which `app.css` says at length is not how dark mode is decided here.
- No loading affordance anywhere but the search field's beam.
- Two search fields with `focus:outline-none`, switching off the site's only focus ring.

## The rules, now written down

**One button recipe.** `Button` takes `variant` (`primary`, `secondary`, `ghost`, `danger`) and
`size` (`sm`, `md`, `lg`), and `busy` renders a spinner over a dimmed label. `buttonClasses()`
is for the anchors that look like buttons — an outbound shop link, a sign-in link — which cannot
be a `<button>`. A new button is one of these; a new class string is a regression.

**One badge recipe.** `Badge` takes `tone` (`accent`, `sage`, `neutral`, `amber`) and `size`.
The accent tone is a *wash* (`bg-accent/10 text-accent-dark`), never a fill: solid accent belongs
to the one primary action on a view, and a badge that shouts as loudly as the button beside it
dilutes both. The discount was drawn four ways; it is one badge everywhere now — the `discount`
tone since 2026-09-07: solid sage with white text. Green because a discount is good news, and the
accent wash it wore was the buy button's colour, so a price cut read as a call to action. Solid
because it sits over product photographs, where a translucent pill takes on whatever is behind it.

**Solid accent is the primary action, once per view.** The Amazon fallback on the product page
was a solid accent block above the shop buttons for the offers we actually carry, and read as the
page's main action. It is outlined now.

**Accent is for fills; accent-dark is for text.** `--color-accent` (#c9503a) is 4.1:1 on cream,
under AA for text. `--color-accent-dark` (#a83f2c) is 6:1. The link recipe
`font-medium text-accent hover:text-accent-dark` became `text-accent-dark hover:text-ink` in ten
places; `hover:text-accent` on a transient state is fine.

*(Values before 2026-09-13; see The action colour is amber.)*

**Errors are `text-danger`.** A new token, `--color-danger` (#b42318, 6.4:1 on cream), clearly
not the brand. Nineteen error lines moved to it.

**Muted text is `text-ink-soft`, never `/70`.** Full strength is 6.4:1 on cream and looks nearly
the same.

**`text-2xs` is the floor.** A new token at 11px, matched to the legacy value so nothing moved,
so the size is on the scale rather than beside it.

**Cards are `rounded-card`.** Forty surfaces swept.

**Disabled is `opacity-50` plus `cursor-not-allowed`**, from `Button`; the sweep unified the
opacity elsewhere.

**`color-scheme: light`** is declared on `html`, so a dark-OS device does not paint native
controls — the sort select, every checkbox in the filter rail — in dark chrome on a cream page.
The dark tokens switch on `data-theme`, not on the OS; this states the same decision to the
browser.

**Every Inertia visit shows a beam.** `NavigationBeam` in `SiteLayout` reuses the search field's
scanner sweep along the top edge, after 150 ms so a fast visit never flashes it. `Button`'s
`busy` covers form submits.

**The product page's price is the biggest thing on it.** Title and price shared a size and a
weight exactly; the price is one step up with tabular figures, the title one step down, the hero
image carries `width`, `height` and `fetchpriority="high"` so it neither shifts the layout nor
waits its turn, and the description has the same ~70-character measure as every editorial page.

## Still open

- Migrating the remaining hand-rolled buttons and pills to the primitives. `Button` is used in 3
  files and `buttonClasses()`/`Badge` in 9; 48 hand-rolled `bg-accent … px-…` class strings remain
  across 36 files (counted 2026-09-15), including the list wizard that replaced the list create
  form.
- Three h1 tiers with no rule for which page gets which; two prose measures on editorial pages.
  *Partly settled 2026-09-27:* `PageHeader` has two sizes and a rule (an overview is `lg`, one
  thing inside it `md`), applied to the list, people, Santa, question and taste pages; the other
  pages still pick their own.
- Four icon stroke widths. The glyph characters that stood in for icons (`▲ ▼ ✕ × ✓ ♥ ♡`, the
  header's 🔔, the notification emoji, the Daily's 👍 👎) became `ToolIcon`s on 2026-09-27; see
  below.
- ~~Self-hosting Inter~~ *Done 2026-09-27:* the site's Inter (400/500/600, latin and latin-ext
  woff2) is in `resources/fonts/inter/` and built by Vite; the bunny.net stylesheet is gone. See
  speed.md, "Fonts, images and worker mode".
- The footer carries no mark; the social card palette (teal and amber) and the site palette
  (white and brick red since 2026-10-04) are strangers — a decision to make, not a bug.
- A sticky header, and tap targets under 40px on the picker chevron, pagination and chips.

## The phone pass (2026-09-07)

Every public page rendered at 390×844 with Playwright against the dev server, measuring body
width, tap targets under 40px, text under 12px and images without a size. Two pages scrolled
sideways — the discover search row (a `flex-1` form beside the surprise slider that could not
shrink) and the list-help screenshots (`ml-10` plus `w-full`) — both fixed. The brands index was a
single column 18,600px tall; two columns and a sticky letter bar with 40px targets took it to
13,300px with a way back from Z to B. Below `sm`, every `Button` is 44px, chips and reaction
pills 40px, footer rows and band "see all" links 44px, the save picker's bookmark 40px and its
chevron 32px wide (it was 20). A card whose feed image is missing or broken shows a gift outline
in the line colour rather than a blank square (`ImagePlaceholder`). What remains under 40px is
inline text inside a larger card — a brand name, a title — where the card is the target.

The audit script is not in the repo; it is fifty lines of Playwright over the sitemap's first
URL of each kind, and worth re-running after any layout change. The numbers it printed are in
the commit that landed this section.

## Explanations go behind an (i) (2026-09-07, the standard from here on)

A control shows its label and, where there is something to explain, `InfoTip` beside it: an (i)
that reveals the explanation in the flow on a tap, **under the title it stands next to**. The words
are one tap away for whoever wants them and cost nothing for whoever does not.

The "under the title" part is a layout rule with one requirement on the caller (2026-09-13). The
component's wrapper is `display: contents` and the note is a full-width block, so in running text
the note breaks below the line the icon is on, and in a flex row it drops to the next line — but
only if the row has `flex-wrap`. Without it the row does not break and the note opens beside the
heading, hanging off the icon, which is how the section headings on My Lists looked. A flex row
that holds an `InfoTip` gets `flex-wrap`; the two that do (My Lists' group headings, the Whisperer's
"remember" tick) say so in a comment.

**Since 2026-09-27 that requirement is gone** (owner: "zet de info tekst altijd onder de titel,
niet ernaast"). Most of the ~100 call sites had missed it, so the rule now lives once in
`resources/css/app.css`: a `.flex`/`.inline-flex` row whose `InfoTip` note is open wraps
(`:has(> .contents > [data-infotip-note])`), and the note takes the whole width and goes last
(`flex-basis: 100%; order: 99`), so it lands under the title and under anything beside it. In a
grid it spans every column. The note carries `data-infotip-note` for that. A new call site needs
nothing. This replaces the sentence under every label, the
paragraph in every choice card and the note at the foot of a form — each true, each a line, and
on a phone a step of the list wizard was a screen of explanation with the controls between the
paragraphs.

Rules: the explanation is never the only place a *requirement* is stated (a required field says
so on the field); an empty-state sentence ("you have no friends yet") is a statement, not an
explanation, and stays visible; choice cards carry their labels and one (i) on the legend lists
what each choice means. The list wizard is the reference implementation. New forms follow it;
existing ones move over as they are touched.

## A search button is a magnifier (2026-09-07)

Every field that searches ends in the same button: a square the height of the field, the accent
colour, the `search` glyph from `ToolIcon`, and the word ("Zoeken") kept for screen readers only.
The home page, the search page, the 404 page, the add-a-product panel on a list, the suggestion
search on a shared list and the picks search on a question all use it. The word was set four
different ways across those six and was the widest thing on the row on a phone; the glyph is
recognised faster than the word and reads the same in four languages.

## The action colour is amber (2026-09-13)

The owner picked it from five schemes rendered on the same two screens (the home page and the
Gift Cove wizard): terracotta as it was, sea green, bordeaux, amber and indigo. Amber is the colour
of the dot in the mark, and terracotta had become the default of every generated shop page.

Contrast was checked before the tokens changed, because the first orange proposed (`#d9782a`) was
3.2:1 for white text and failed AA. The tokens now: `accent` `#b2601f`, 4.6:1 for white text on it,
which is every filled button; `accent-dark` `#93501a`, 6.2:1 as link text on cream; `ink-soft`
`#63594c`, 6.4:1 on cream. Cream, ink and line warmed a step (`#fbf6ee`, `#1d1710`, `#ebe0cf`) to
sit under the new accent; `amber`, the badge tint for a list about somebody, went a shade yellower
(`#b99055`) so it stays apart from the accent beside it; sage and danger are unchanged. The same
values went into the mail theme, the Inertia progress bar and the browser theme colour, the three
places the palette is written out rather than read from the tokens. The dark theme keeps its own
surfaces and takes the accent as is: 4.0:1 on its ground, the same as before.

*(Replaced by Koraal on 2026-10-04, below.)*

## Rood + oranje: a true red, orange beside it (2026-10-05)

Koraal ran for a day. The owner kept going through palettes (some sixty by the end, on one page that
paints the same homepage in each) and steered: real reds, not pink; then red with oranges, soft
yellows or gold. The choice is **Rood + oranje**, adjusted by the owner the same day: a dark-red
tile behind the logo, the footer in the red, then an orange hero and a soft orange page, and a
coloured present on gold and cream circles.

| Token | Value | Checked |
|---|---|---|
| `cream` (the page) | `#fff1e4` | a soft orange; white cards stand out on it |
| `ink` | `#24170f` | |
| `ink-soft` | `#62564c` | 6.4:1 on the page |
| `accent` (buttons, the footer) | `#d32f2f` | white on it 5.0:1 |
| `hero` (the homepage band) | `#f28c28` | `ink` on it 7.1:1; white would be 2.4:1 |
| `accent-dark` (links) | `#b02525` | 6.0:1 on the page, 6.7:1 on white, 5.4:1 on `band` |
| `amber` (a list about somebody) | `#f5a35b` | an orange |
| `line` | `#eee4da` | |
| `tint`, `peach` (the hero's circles; `peach` also the ribbon and bow) | `#e8c468`, `#fff3dc` | gold and a light cream |
| `band` (behind the Dagelijkse Cove) | `#ffe2c7` | one step deeper than the page, so it still shows |
| `danger` | `#a3123a` | unchanged: a crimson, apart from the pure red |

- **Why no soft red anywhere.** A light tint of red is pink, which the owner ruled out. So the red is
  used at full strength (buttons, links, the footer) and every soft colour is an orange.
- **The hero went from red to orange** the same day (owner: "background orange, theme and hero").
  On orange the type is `ink` and the primary button is the red `primary`, which stands out there.
  The hero was red with white type and a `light` button (white, red type) first; the `light`
  variant stays in `Button` for a red surface.
- **The footer has no colour of its own** (owner, after a day of it in red): a hairline on top and
  `ink-soft` type, as before the palette work.
- **The bars on top take the page's colour** (`bg-cream`, also the browser bar's): the Denk mee bar
  was an accent wash, a pink strip across every page with a pure red, and the country bar was
  white, which stood out on the orange page (owner: "less pronounced, so it does not jump out").
- **The last call to action is a red card** ("Begin je eerste Cove."): white type, a larger
  heading, the `light` button with an arrow and the present on a cream circle (owner: "more
  captivating"). It was a faint accent wash, which came out pink and quiet.
- **2026-12-29:** the present was redrawn with all Cove drawings and stands on nothing; rules in
  [cove-scenes.md](cove-scenes.md). Before that:
- **The present** (`HeroGift`) is filled: a red box, a darker red lid, a cream ribbon and bow, on a
  gold and a cream circle (owner: "a colour fill", "gold or a light colour" for the circles).
- **The logo tile** in `public/icons/giftcoves.svg` is `#7a1414`, a dark red (first nearly black, `#1c1412`; the owner asked for dark red), with the white cove
  and the amber buoy. Still teal in `giftcoves-512.png`, `favicon.ico` and the social cards.
- **Left as it is, worth a look:** the site's accent *washes* (`bg-accent/10`, `/5`: the "Cove van
  vandaag" pill, the icon tiles on the help page, some cards) are now pink-ish, because they are
  this red at 5 to 10%. Moving them to an orange or neutral wash is a sweep over many components.

**Flat icons where they stand alone** (owner, 2026-12-30: "check other icons on giftcoves to make them
in the same style" as the new Cove drawings). `ToolIcon` and `CoveIcon` take `flat`: a drawing in flat
shapes and the `ill-*` colours, from `Components/flatIcons.tsx`. It replaced the duotone of 2026-10-05 (a
gold or apricot copy behind the line), which looked like another site beside the drawings.

- **Where:** every icon that names a thing, down to 16 px. First only from 24 px up; the owner asked the
  same day for the pills too ("there are still icons that are not new"), so chips, badges, menu rows,
  people and list actions followed, one size larger than the line they replaced (16 became 20 px).
- **Where not:** controls (close, check, chevron, menu, more, search, the info mark, the plus on a
  button, the search page's filter bar), anything on a red button, and icons whose fill is the state
  (the vote heart). Those stay the one-colour line drawing and take their button's colour.
- **How they are drawn:** 48 unit grid, three to eight shapes, one object with at most one helper,
  readable at 28 px and still a clear shape at 20, nothing behind it, white and peach enclosed. Icons of neighbouring tools differ in
  outline: `help` is a life ring because a question mark in a bubble is already `quiz` and `ask`.
- A new tool gets both: the line in `paths`, and the flat one. Without a flat one the line shows.

*(Koraal, below, is what this replaced.)*

## Koraal: brick red on white, a coral hero (2026-10-04)

The owner found the cream-and-amber site too much like Claude's own look and asked for something
livelier. Sixteen palettes were rendered on one homepage mock, over five rounds of direction: more
lively, then more stimulating, then a red and a yellow, then no electric and no fluorescent
colours, red without yellow, and softer. The owner chose **Koraal**.

The tokens, every text pair checked for AA before they went in:

| Token | Value | Checked |
|---|---|---|
| `cream` (the page) | `#ffffff` | |
| `ink` | `#2a1213` | |
| `ink-soft` | `#6a4e50` | 7.5:1 on white |
| `accent` (filled buttons) | `#b8473a` | white on it 5.2:1 |
| `accent-dark` (links) | `#9c3b30` | 6.8:1 on white |
| `sage` (success) | `#0e7a4c` | 5.4:1 on white |
| `amber` (a list about somebody) | `#e8a07a` | a peach, so no yellow is left anywhere |
| `line` | `#f2dfd8` | |
| `hero` (new) | `#ee8a7a` | `ink` on it 7.2:1 |
| `danger` | `#a3123a` | 7.9:1 on white |

- **The homepage hero is a coral band** (`bg-hero`, rounded, inside the page width). Text on it is
  `ink` only: `ink-soft` and `accent-dark` fall to about 3:1 on coral. The brick-red button would
  vanish into the band, so the primary action there is the new `dark` button variant (`bg-ink`).
- **`danger` moved off the brand.** It was `#b42318`, practically the new accent. An error and the
  button beside it in one colour is the mistake recorded under "What the review found", so errors
  are now a crimson that leans to pink where the accent leans to orange.
- **The page is nearly white** (`cream` `#fff8f6`). Pure white was tried first and the quiet fills
  inside white cards (fields, neutral pills, the scan button) disappeared into them.

**Second pass, the same day: "it does not look like the example."** The first commit changed the
tokens and left the layout, and the chosen proposal was as much layout as colour. Five things were
brought over:

- **The hero band runs edge to edge** under the header. The colour is painted outward with a
  shadow and clipped to the band's height (`shadow-[0_0_0_100vmax_…] [clip-path:inset(0_-100vmax)]`),
  so the content stays on the page grid and no `100vw` width adds a sideways scrollbar on a desktop
  with a visible one. Checked: the page is exactly as wide as the window at 390 and 1280px.
- **The search card overlaps the band's lower edge**, with a soft shadow.
- **The drawing is the proposal's wrapped present** (`HeroGift`), on blush and peach circles. At
  first the line drawing of shops, a cove and two people (`SharedCoveIllustration`) was kept on the
  circles; the owner asked for the present instead, and the old component was removed.
- **Product photos keep no background.** A blush tile behind them (`photo-tile`, the white of a
  feed photo multiplied into blush) was tried and taken out on the owner's word the same day.
- **The mark's tile is brick red** in `public/icons/giftcoves.svg` (the header and the favicon),
  with a white cove and the amber buoy. `giftcoves-512.png`, `favicon.ico` and the social cards still
  have the teal tile.

The discount badge stays solid green, against the proposal's peach: a discount is good news, and the
reason it left the accent colour (2026-09-07, `Badge.tsx`) still holds.
- The same values went into the mail theme, the Inertia progress bar, the browser theme colour and
  an admin placeholder thumbnail, the places the palette is written out instead of read. The
  dormant dark theme is unchanged. The logo and the social cards keep the mark's own teal and buoy
  amber.

## How to name a list in text (2026-09-26, the standard from here on)

The owner: "When you name a list in text, make clear it is a list name by styling it
consistently as a list name." Nothing limits what somebody calls a list, so a name dropped into a
sentence as plain text ("Bewaard in voor mama") leaves the reader to find where it starts. Every
place changed is listed in [list-names-in-text.md](list-names-in-text.md).

- **On the site, a list's name inside a sentence is `<ListName name kind />`**
  (`resources/js/Components/ListName.tsx`): the kind's small line icon, then the name in medium
  weight and `ink`. One icon colour (`accent`) for every kind, the icon sized to the text (`1em`),
  and the icon never separated from the first word by a line break. No kind known (a bookmarked
  Cove): the plain `list` icon, so the style never goes missing.
- **A translated sentence with a list in it** goes through `tRich(key, { list: <ListName … /> })`
  from `useTranslations`, not `t()`. `t()` stays for strings: `title=`, `aria-label=`, share texts
  and anything else that cannot hold an element.
- **A sentence the server writes** (a flash, a save answer, a notification) is sent in pieces as
  well as finished: `App\Support\ListName::mention()` gives `message`, `template` (the sentence
  with `:list` left in), `name` and `kind`, and the page draws it with `rich(template, …)`. For a
  flash use `->with(ListName::flash(ListName::mentionList($key, $list)))`, which sets both
  `success` (the plain sentence, unchanged) and `success_list` (shared as `flash.list`).
- **Quotes around `:list` in a translation are dropped where the name is drawn**, as a matched
  pair only: the style does the job the quotes did. The plain sentence keeps them.
- **In an e-mail the name is bold**, through `ListName::mailSentence()` or `ListName::inMail()`,
  which also escape it so a name with `*` or `<` in it reads as typed.
- **Not for a heading or a card that *is* the list's title**, nor a row in a picker: those
  already say "this is a list" by where they are.

The three kind icons are the ones `ListKindBadge` uses (`kindIcons`). The heart was redrawn the
same day at nine tenths of its size, so it matches the clipboard and the two figures when they sit
side by side at text size. The My Coves section headings now carry the same icons.


## Popups are full screen on a phone (2026-10-06, the standard from here on)

The owner, looking at the person page's "Over" popup: "Make it a rule that popups on mobile need
to be full screen." A card floating over a dimmed page on a phone leaves a strip of page showing on
each side, crowds what is in it, and the label column of "Over" left its chips a sliver.

- **`Modal` does it**, so no caller has to remember: below `sm` the popup takes the whole screen
  (`h-dvh w-screen`, square, no border) in the page's cream (`bg-cream`), since full screen it
  reads as a page and a white page looked like another site; from `sm` up it is the white card in
  the middle as before. Every
  popup built on `Modal` follows, and a new popup should be a `Modal`.
- **`SignInDialog`** is its own `<dialog>` (it opens from a global event) and carries the same
  classes. The scanner (`ScanButton`) was already full screen on a phone.
- **The exception: "are you sure?"** (`ConfirmDialog`, `role="alertdialog"`) stays a small card. One
  question and two buttons over the whole screen read as a new page rather than a question about
  this one, and the page behind is what the question is about.
- Inside a full-screen popup, a label and its values stack (label above) on a phone rather than
  sitting in a fixed label column.
- **From `sm` up a popup is as tall as its content (2026-10-25).** It was `sm:h-auto`, and a modal
  `<dialog>` is pinned to the top and bottom of the screen, so `height: auto` stretched every popup on
  a desktop to the full height: a short form over a tall white sheet. `sm:h-fit` (the browser's own
  default for a dialog) in `Modal` and `SignInDialog`; the max-height still caps a long popup, which
  scrolls.

## Popup or inline, share and menu buttons (2026-10-06, the standard from here on)

The owner asked for a consistency check of popups against inline panels, share buttons and menu
buttons on a phone, and approved four rules. The inventory found the same share settings as a
popup from a list's row and as a panel in the list page, four shapes of share button, and the same
⋯ as a pill on one page and a square on the next.

**1. Popup or inline.** What opens from a button or a menu item and holds a form or settings is a
popup (`Modal`, full screen on a phone). Inline stays only for what the page itself is for and for
what you do while looking at the page: the search box that adds products on a list page, pending
suggestions (a message behind a button is a message missed). So the list page's share, settings,
quiz, Secret Santa, "ask them" and "find out together" are popups; so are the person page's name
and birthday and its invite (`InvitePerson` is a popup wherever it opens), and on My people adding
or inviting somebody, a friend's birthday and "your lists they see". No card around a popup's one
form: it sits straight in it. Cards only to keep **different kinds** of settings apart, as in a list's
Settings (owner, 2026-10-06: "clearly separate the different kind of settings (cards?)"). A popup
of settings saves what was typed with one Opslaan in a bar along its foot (sticky), next to
Annuleren; × closes without saving, like every popup. Saving on close was tried first and dropped
the same day (owner: "closing button does not work? put a sticky save button at the bottom
instead"). Switches save the moment they are pressed. Nothing in a popup may be wider than the screen (`overflow-x-hidden`
on `Modal`; a phone's date field once slid the whole popup sideways). Why popups: on a phone an inline panel pushed the list off the screen and
its × was a scroll away; a full-screen popup has one way out and puts you back where you were, and
a row cannot fold a panel open, so inline made one feature two.

**Back closes the popup on top** (`useBackCloses`, used by `Modal`, `SignInDialog` and
`ScanButton`). Opening a popup adds a history entry; back pops it and closes the popup; closing it
otherwise takes the entry off again. Its listener runs before Inertia's and stops the event,
because Inertia answers `popstate` by mounting the page afresh (`preserveState: false`), which would
lose what was typed and reopen a `?panel=` popup. "Before Inertia's" has to be arranged: on `window`
listeners run in the order they were added, capture or not, so `installBackCloses()` is called in
`app.tsx` before `createInertiaApp`. Until 2026-11-07 it was added with the first popup, after
Inertia's, and the list settings opened from the ⋯ on Mijn Coves would not close. The same bug kept a
deleted list on Mijn Coves until a reload: closing the "are you sure?" reached Inertia, which
cancelled the delete's answer (`cancelAll`) and put the old page back. Known leftover: a popup closed by navigating away,
or by a save Inertia answers with a replaced entry, leaves one extra step back to the same page.

**The row's share popup stays a popup** on My Coves, as the owner asked on 2026-09-27 (no trip to
the list page), with the same switches, "Bewaard" after each, and a link to the list page's share
popup for sharing by name, publishing and handing over.

**2. Share.** One share mark (`ShareIcon`'s `share` has ToolIcon `shared`'s points). Every link
comes with its field and "Link kopiëren" (`ShareRow`), never a lone share button. Every share
button has the mark. "Delen" opens your share settings for what you own (a list, a question) and
the phone's share sheet for public pages (a product, a Cove).

**3. Menu buttons.** In a page's header: `headerActionClasses`, the very shape of a row's action
(`ACTION_SHAPE`, owner: "use same css"; it was a round pill of its own for a day): a square icon on
a phone and its word beside it from `sm` up, coloured by state ("Delen", "Volgen", "⋯ Meer"; the list page, the person page, the
question page). The word was on a phone too for a day, until three buttons squeezed a list's title
onto two lines and the owner asked why the icons carried words there. The full name stays in each
button's `aria-label`; where the bare icon is ambiguous the action says what it did (Volgen flashes
"Je krijgt een bericht bij een prijsdaling van 10%"). In rows and cards: `rowActionClasses`, a square ⋯ without the
word on a phone. The same list's ⋯ lists its items in
one order on the row and the page (`listActions`). One mark per action: "Verwijder als vriend" has
`unfriend`, not the invite's `friends`; "Dit of dat samen" has `collab`.

**4. Small ones.** Deleting a person asks through `ConfirmDialog` like every delete. A ⋯ with one
item is a button: a saved Cove's remove, which now asks first.

Still the old way, candidates for the next pass: the new-list wizard on My Coves, Secret Friend's
create form and editing an own item on a list open inline.

## Nothing beside it: full width (2026-09-26, re-checked page by page 2026-09-27)

The owner's rule: when a right column would be empty, the content takes the full width. A block
capped at `max-w-2xl` on the left of a wide screen reads as a page with a missing column.

Checked across every page on 2026-09-27, after the owner found the `/for/{token}` page narrow with
nothing beside it. Lifted: the `/for` page's header and "Over jou" form, This or that's who-step,
empty state, result, save and profile-card blocks, Find a gift's questions, the answer form on a
question, the Find-a-gift card on a gift landing page, the quiz result, and the two Secret Friend
cards.

**What keeps a width, on purpose:**

- **A paragraph of running text** (an intro sentence, a Cove's editorial, a guide, a product
  description, the legal pages): about 65 characters a line is what can be read. The cap sits on
  the paragraph, never on the block around it.
- **A small centred single-purpose screen** (sign-in, accepting an invitation, the "no more
  invitations" page, joining a Secret Friend, the 404): centred, so no column is missing.
- **This or that's duel**: two product photos side by side. Full width would make each photo about
  580px tall and push the buttons off the screen, so it is centred (`mx-auto max-w-2xl`).
- **The help pages** (`/help`, `/lists-help`, `/search-help`): centred reading pages.

## The consistency review, round 1 (2026-09-27)

A read-only review found the same thing said several ways across the list, people and Santa
pages. The owner approved the fixes in three rounds; this is the first, the quick ones.

**Words: "Cove + lijst".** *Mijn Coves* is the overview's name; the thing in it is a *lijst*,
everywhere: never "lijstje", "verlanglijstje" or "cadeaulijstje" (the diminutive made one object
sound like three). Making one is **Maak een Cove** on every button that makes one: the header,
the picker's "+ …" row, the wizard's submit and a person's page ("Nieuwe lijst" and "Lijst maken"
are gone). Keeping a product from anywhere outside a list (product page, search, gift ideas,
offline ideas, a reminder's idea) is **Bewaren**; inside a list you are on, putting something on
it is **Toevoegen** (a suggestion accepted, a wish taken from their wish list, something typed by
hand). "Zet erop" and "Op mijn lijst" are gone. English says *Make a Cove*, *Save*, *Add*; French
and Spanish keep their words for list, save and add, with *Créer une Cove* and *Crear una Cove*.
The legal and about pages (`resources/legal/nl`) still say "lijstje": changing a contract's
wording is the owner's call, not a sweep's.

**Row actions are outlined.** `rowActionClasses()` in `Button.tsx` is the one recipe for an action
on a row of a list of rows (Mijn Coves, Mijn mensen): outlined, icon and words on a wide screen,
the icon alone on a phone. Never filled: twenty filled buttons down a page are twenty primary
actions, and the header's one ("Maak een Cove", "Iemand toevoegen") stops being the one. A
person's own page keeps "Cadeau vinden" filled: there it is the page's one primary action.

**One field recipe.** `fieldClasses()` in `Button.tsx`: the text field, select and textarea class
the people, person and Santa forms repeated by hand.

**Dates, countdowns and budgets have one formatter each**, beside `formatPrice` in `types.ts`:

- `formatDay(iso, market, { year, month })`: a `YYYY-MM-DD` date or an `MM-DD` birthday, parsed as
  a local midnight (a bare date read by `new Date()` is UTC, and west of Greenwich shows the day
  before). `year` is `false` (default), `true`, or `'auto'` (only when not this year). The four
  Santa pages showed the server's raw `2026-12-20`; the Santa mail said "Dec 20, 2026" in every
  language and now uses the group's market.
- `formatCountdown(days, t)`: "vandaag", "morgen", "over 12 dagen", which three pages each wrote.
- `formatBudget(cents, market)`: "€ 50", not "€ 50,00", for anything somebody chose as a limit (a
  person's budget, a Santa budget, "Cadeaus onder € 100", a search's price chip, a watched search's
  threshold, a question's budget). Odd cents are kept, since rounding would state a different
  budget. Real prices keep their cents.

**Icons, not glyphs.** New `ToolIcon`s: `check`, `bell` (the alerts drawing), `package`, `gift`
and `heart` (the wish list's drawing; filled with `className="fill-current"`, because CSS outranks
the `<svg>`'s `fill` attribute). They replace ✓ (save picker, "on this list", suggested, shared
with), × and ✕ (every remove and dismiss), ▲ ▼ (the chevron, turned), ♥ ♡ (the vote), the
header's 🔔, the notification kinds' emoji and arrow, and the Daily's 👍 👎 (which gained words for
a screen reader, `daily.react_up` / `react_down`, since the emoji had been the only label).

**Status pills are `Badge`s**: Privé / Gedeeld / Standaard / "N wachten" on Mijn Coves, "op
GiftCoves" on a person, "nieuw" on the shops page. A flash error is `danger`, not accent.

**Copying a link is `useCopy()`** (`resources/js/useCopy.ts`), shared by `ShareRow` and
`ShareMenu`, which had each written the clipboard call, the failure message and the three-second
status.

**Unused keys** (`ask.nav_hint`, `friends.add`, `lists.added`, `saved_coves.save`,
`saved_coves.saved`) were deleted after a one-off scan found them used neither literally nor under
a dynamic prefix in any language. The scan is not committed: it flags about thirty keys that *are*
used, built from parts (`lists.about_${kind}_${visibility}`), and a test that has to be taught
every such pattern would be noise.

## The consistency review, round 2 (2026-09-27)

The second round: shared components where the same thing was drawn by hand in several places and
had begun to say different things. Each is below with the reason it had to be one.

**One row for a list: `ListRow`** (`Components/ListRow.tsx`), with `ListThumb` (one product, a 2×2
collage of four, or the kind's mark) and the slots `ListRowTitle`, `ListRowMeta`, `ListRowBadges`.
Mijn Coves, a person's page and the saved Coves under Mijn Coves drew "a list you can open" three
ways: a row with pictures and outlined actions, a name with a badge and two borderless icons, and
picture cards three to a row. On a phone the actions sit in the row's top-right corner as icons, and
the text keeps clear of them by padding sized to how many there are (`slots`), where Mijn Coves had
`pr-32` whatever the count. Picture boxes are white (owner: "background of the image boxes can be
white"): product photos are shot on white, and a cream box showed as a cream frame.

**One row for one of your lists: `ListSummaryRow`**, the Mijn Coves row with add, the share popup
and ⋯, used by Mijn Coves and by "Lijsten voor {naam}" on a person's page. The ⋯ is built by one
function, `listActionItems()` (`Components/listActions.tsx`), per kind, so the same list offers the
same actions on both pages; the person's page had two of the six. The server sends the person's
page the row's shape (`PersonProfile::listsForThem()`), and a delete from a row returns to the page
it was made on (`stay`).

**One set of sharing controls: `ShareSettings`**, used by the share popup and by the list page's
share panel. They had drifted: the panel said "Alleen jij en je mensen zien deze lijst" when a
private wish list was shown to your people while the popup said "privé"; the popup showed each
switch's explanation on screen and the panel behind an (i); only the panel named the friends who
can see the list; "Stop met delen" was a button in one and grey text in the other. A privacy
control that reads differently depending on the door you came in by gets misread. Now one
component with the panel's wording, conditions and names; how a group collects (the pledge mode)
stays under Settings, where the owner moved it. `Option`, the choice card, moved to its own file
and takes `tip` (behind an (i)) and `note` (a visible fact, such as who can see it); a press on an
opened explanation no longer flips the switch it sits in.

**One popup: `Modal`, and one "are you sure?": `ConfirmDialog` / `useConfirm()`**
(`Components/Modal.tsx`). `window.confirm()` was used in twelve places: browser chrome, the site's
address as a title, "OK" as the button that deletes a list, and on some phones a box offering to
silence the site's dialogs. The site's own popup says what the button does ("Verwijderen", "Stop met
delen", "Trekken"), puts Cancel first and focused so a stray Enter deletes nothing, and a
destructive confirmation has a filled red button: `Button`'s new `destructive` variant, the only
place a filled red button is allowed. `useConfirm()` returns a promise, so each call site kept its
logic (`if (await confirm({ … }))`). Converted: deleting a list (list page, Mijn Coves, a person's
page), stopping sharing, unsharing with a friend, handing a list over, taking a Community Cove
down, the four Secret Santa questions, removing a friend, and deleting a person (a red box under
the header until now). The share popup, the add popup and the question's share popup are `Modal`s.
**Verwijder als vriend** moved into the ⋯ on My people and on the person's page, in red.

**One page header: `PageHeader` and `BackLink`** (`Components/PageHeader.tsx`): the way back
("← Mijn Coves"), the title with what sits beside it (a kind pill, the Santa badge), the (i) note
under the title, and the page's actions on the right, wrapping under it on a phone. Two sizes with a
rule: an overview is `lg`, one thing inside it `md` (a list, a person, a group, a question). Applied
to Mijn Coves, Mijn mensen, the list page, a person's page, the four Secret Santa pages (the group
and "your draw" pages gained "← Secret Santa"; the join page, for somebody new, has none) and the
question and This or that pages. The question page's way back was an underlined word with no arrow;
it is the arrow now. A person's page moved from the `lg` title to `md`, by the rule.

**Explanations behind the (i)**, where a paragraph still sat on screen under a heading: the
sharing switches, the price watch, "Deel met vrienden", the occasion ("registry.hint"), the
delivery address note and handing a list over. Left visible: the one sentence a panel consists of
(the quiz, Secret Santa, asking the person), and empty states.

**Every ⋯ looks the same: `MoreButtonContent`** in `Menu.tsx`: the ⋯ icon, and its word where there
is room. The list page's "Meer" and My people's "Meer" carried a chevron after the word; no other ⋯
did. My people's separate **Details** toggle, a second "more" on the same row, folded into the ⋯
(the birthday note, the lists they see, removing the friend).

**Taking an item off your list has an Undo** (`resources/js/pendingRemovals.ts`). Saving had one
on its toast; removing, the one that loses something (the note, and on a shared list the claims and
votes on it), had none. The server deletes the row outright, and re-adding the product would make a
different row, so the removal waits instead: the item leaves the page at once, "Van {lijst} gehaald
· Ongedaan maken" shows for the toast's six seconds, and the DELETE is sent when the toast goes
(timer, close, replaced by another message, or the page left, with `keepalive`). Undo means the
server never heard of it. It fails safe: a request that never arrives leaves the item on the list,
and a refused one brings it back with an error. No claim state is read or shown by any of this.

**One empty state: `EmptyState`**: a mark, the statement, a second line and the way to fill it;
`quiet` is the dashed, left-aligned one for a section inside a page. Applied to Mijn Coves (signed
in and out), Mijn mensen (signed out and no people) and a person's page ("nothing known yet", "no
lists for them yet"). The question board and the notifications page keep their own for now.

**Words:** `saved_coves.unsave` is **Niet meer bewaren** (it said "Verwijderen", which in a ⋯ beside
a Cove you do not own reads as deleting the Cove); **Verwijder als vriend** (`friends.unfriend`)
names what the red item in a person's ⋯ does, beside "Verwijderen" for the saved person; the popup's
buttons are `nav.cancel` / `nav.confirm`.

**Mijn Coves rows show the occasion's day** ("· 24 december"), which a person's page showed and Mijn
Coves did not; one row now shows both pages' facts.

### Still open after round 2

- `ListToolsBar` (the list page's own Share and ⋯) builds its menu itself: its items open panels
  on the page rather than links, so it does not use `listActionItems()`. Its delete now asks
  through `ConfirmDialog`.
- The "Samen met" rows on a person's page (a friend's group gifts, their lists for others, Secret
  Santas) are still their own compact rows, since they carry a role rather than a list's facts.
- `EmptyState` is not yet on the question board, notifications, gift history or the guide indexes.
- Other pages with a hand-made header (search, brand, guides, the Daily) are untouched.
- Remove from a list elsewhere (the self-describe page's own wishes) still deletes at once.

## The consistency review, round 3: the pickers (2026-09-27)

Two choices were drawn several ways, and a choice that looks different on each page reads as a
different choice.

**Choosing a person: `PersonPicker`** (`Components/PersonPicker.tsx`). Find a gift had the cards the
owner asked for ("the cards of the people you know / are connected with instead of just the name");
the list wizard had a row of name chips; This or that's result had a row of "Bewaar voor …" buttons.
Now one card everywhere: the initial, the name, the relationship (hidden when it only repeats the
name), "op GiftCoves" as the same `Badge` for a friend, the next date with its countdown, the
interests you know, and a check on the chosen one. Two variants: `cards` (Find a gift) and `compact`
(a smaller mark and one line of facts, for a form or a panel: the list wizard, This or that). The
picker only draws and reports; what a choice does stays with the page (Find a gift saves a friend as
a person first, the wizard fills its form, This or that saves the result). Its row shape is My
people's (`MyPeople`), and a page that knows less draws a shorter card, never a different one:
`WizardOffer` now sends each person's relationship (`RecipientType::describe()`, the one label My
people and a person's page use) and next birthday with its countdown. This or that gained friends,
through a `friend_id` on its save; see [taste-discovery.md](taste-discovery.md).

Looked at and left alone, because they choose nobody from a list: Ask others (opened for one person
by `?person=`, no chooser), Secret Santa (invites by link and email), a person's own page ("Maak een
Cove" is for that person), and the save sheet's "for somebody else" form, which names a *new* person
by typing and creates them (offering the existing people there would change what the form does).

**Choosing a list: `ListPicker`** (`Components/ListPicker.tsx`). The Save button's sheet, the copy
menu on a shared list's hand-written items and "Kopieer naar" in the ⋯ on your own list's items each
drew "pick one of your lists, or make a new one": a tick box and a name, a bare title, a menu item,
with a different form behind "+ Maak een Cove" in each. One body now: the kind's icon before each
name (the icon `ListName` uses in a sentence, so a list looks like a list everywhere), the default
list first (the copy targets now say which is yours, `ListOptions::copyTargets()`), "Maak een Cove"
as a row with a plus, and `ListPickerNameForm` to name a new list, with a Cancel back to the rows.
Each caller keeps its shell (a sheet, a portal dropdown, a `Menu`), its action and its endpoint;
inside a `Menu` the rows are menu items (`inMenu`), so the arrow keys still move through them. The
save sheet's rows are tick boxes (`isChecked`), the copy menus' are actions. No endpoint changed.

### Still open after round 3

- The rule "not for a row in a picker" under *How to name a list in text* still stands for the name:
  a picker row shows the kind's icon and the name in the row's own weight, not `ListName`'s medium
  ink, because in a column of rows every name would be bold.
- `PersonPicker` has no search: somebody with forty people scrolls a grid of forty cards. Not seen
  yet; a filter field above the cards would be the fix.
- The Gift Cove passes `WizardOffer` to the wizard as well; its own type still lists the two older
  fields only (the new ones are optional), which is harmless but a second description of one shape.

## One look for a choice (owner, 2026-11-07)

"The styling of the buttons and selections is not consistent." Choosing the same kind of thing looked
three ways: solid red with white text ("Voor mezelf", relationships, interests, age, Handig | Design),
a pale fill with a red border and a check (person cards), and a red ring with red text (the list
wizard's kinds). The owner picked the person card's look for all of them: `choiceState()` and
`choiceCard()` in `resources/js/choiceCard.ts`, and `ChoiceCheck` for the check, so chosen does not
rest on colour alone. Every choice has card corners now (the chips were fully round); sizes still
differ by what a choice holds, so a person card is taller and "Voor mezelf" stays the larger first
option. Used by Find a gift, the list wizard, `PersonPicker`, `TastePairs` and the recipient's own
interests page. Not by tabs (`PersonaBudgets`): a tab shows where you are, not what you picked.
Person cards are centred vertically, like "Voor mezelf"; a name with no date under it sat at the top.

## Site review, 2026-11-12

Owner: "review other parts of the site in the same way: simplify the user experience and make screens more attractive", then "Ok, do all" and "Dont do the orange bands. Remove them" (the band stays on the homepage hero only).

- **Find a gift, first question**: tiles in a grid beside the wrapped present, "Voor mezelf" the first tile.
- **Mijn Coves for a visitor**: three cards saying what a Cove is for, then the sign-in card.
- **Sign-in** (page and popup): one red button. Google is a white button with its own mark; the page form is a white card.
- **Mijn mensen, empty**: a title and the add button in the empty state; "what your friends see" is a line that opens.
- **Alle Coves**: chips to jump to a section, six cards a section, the whole card a link, "all" beside the heading.
- **Product**: "Naar de winkel" beside the price (the cheapest buyable offer); the shop description shows four lines until asked. The `<h1>` is unchanged: it is the cleaned full title on purpose.
- **Product card**: the link under the card is grey instead of red.
- **Secret Friend**: the member page and the join page are one centred column; the reveal card is centred.
- **Alle Coves, pictures** (same day, owner: "add images to the cards (products or drawings)"): each card shows a product from the Cove, its drawing when no pick has a picture in stock, or the section icon (`CovesController::picture()`).
- **Product heading** (owner: "product page: use display titles"): the `<h1>` is the written display title, or the feed title cut to what the product is (`ProductTitle::short()`, always a prefix, never invented). The full title is printed small under it and stays the document title.
- **An X on every popup** (same evening, owner: "Add a close X to all popups"): `Modal` draws it titled or not (confirmations included), and the sign-in popup, the save picker (sheet and panel) and the scanner have the same one. Dropdown menus and the cookie banner are not popups in this sense and have none.

## Streamlining sweep, 2026-11-12

Owner: "Are there other ways to streamline design, reuse code, simplify ux?" then "Do all".

- **Buttons and fields**: 33 hand-written red buttons and 50 hand-written fields moved onto `buttonClasses` and `fieldClasses` by a script (plain `className` strings only; template literals were left). A field is cream everywhere now.
- **`chipClasses`** lives in `Button.tsx` beside them: the recipe for anything tapped from a set. The fifty-odd older pills were not migrated; each was tuned with the owner.
- **2026-12-29:** `GiftArt` has no circles any more (owner: "No background"). Before that:
- **`GiftArt`**: the wrapped present on its circles, one component instead of five copies (`scene` and `badge`).
- **`GoogleSignIn`**: the Google button and its "of", shared by the login page and the popup.
- **The sign-in popup is `Modal`** like every other popup, rendered only while open, and it closes itself once the visitor is signed in.
- **Page titles**: `text-2xl sm:text-3xl` on full pages; the narrow card pages (login, confirm, invitation) keep the smaller size on purpose.
- **One Secret Friend start form**: the list wizard links to the Secret Friend page instead of switching into a second, shorter form. The wizard still contains that branch for `?new=santa`; removing it is open.

Not done, and why: splitting the largest page files (a pure refactor with nothing to see, better done one file at a time with its tests), the scanner and quiz popups (each manages the camera or the keyboard itself), and the word "Cove" for two things (the owner decides the words).

## Headlines in the vouchers' type (2026-12-29)

The vouchers were the one part of the site with a face of its own: Barlow Condensed 800 and flat
paper on a dark table. That type now sets every page's `h1` and the home page's section titles
(`.gc-display`, `GC Display` in app.css, the same font file with a size adjustment, preloaded).
Body text, buttons and the red + orange palette did not change. A heading inside the vouchers keeps
its own class (`.vc-condensed`).

- `.gc-bleed`: a band across the whole window; colour in `--gc-band`.
- `.gc-pick`, `.gc-deal`, `.gc-slips`, `.gc-paper`, `.gc-votes`, `.gc-leaf`: the paper objects on the
  home page. Movement is off under `prefers-reduced-motion`.
- `ShareMenu` slides back onto the screen when its button stands near an edge.

## No pink anywhere (2026-12-29)

`bg-accent/5` and `/10`, red at five or ten per cent, is pink on this page. All of them are the peach token
now, the chosen look of `choiceState()` included. Do not bring them back. Dates are drawn as a leaf:
`DayLeaf` (with a date, Coves) and `CalendarLeaf` (My people); they could become one component. An (i)
belongs beside a headline, not inside it.

## Quiet by default (owner, 2026-12-29)

No black or second coloured band outside the vouchers' own pages, no tilted objects, and one card style
per page. Repeated side actions (a share link on every card) become one per section. Paper objects have
an ink edge (`.gc-paper`, `.gc-slips`, `.gc-votes`), so they show on white. A voucher ticket outside the
dark table needs `.gc-thing` around it for its colours.
