---
name: Vouchers
area: Gifting
status: Phase 1 of 5 (base)
date_added: 2026-12-26
---

# Vouchers

A voucher is a promise one person makes another ("one home-made lasagne"),
written on a ticket, sent as a link, opened by tearing off the stub, asked for,
and ticked off when it happened. Free, no account, no app. Address:
`giftcoves.com/vouchers` (owner, 2026-12-25: "use giftcoves.com/vouchers", not a
subdomain), which sends the visitor to `/{market}/vouchers` like `/` does.

The owner's brief has five phases: 1 base (be-nl and en), 2 behaviour (eight
combinable options such as Impatient, Growing, Secret, Transferable; plus Wrap
Anything, a wrapped link), 3 paper (printable PDF with QR and short code), 4
GiftCoves connections, 5 launch. Production only after the owner's explicit OK.

## Two links, no accounts

- **Receiver** `/{market}/vouchers/v/{token}`: the ticket. Opening the page
  changes nothing, because WhatsApp previews and mail scanners open every link;
  tearing the stub is a POST. Listed in `TrackAnonymousIdentity::LAZY_ROUTES`,
  so a preview fetch makes no identity row.
- **Giver** `/{market}/vouchers/g/{key}`: the same ticket plus the receiver's
  link to send, the status, and the giver's buttons. The key is looked up by its
  sha256 (`giver_key_hash`, unique) and also kept encrypted (`giver_key`, app
  key) so the giver's own list ("Mijn bonnen") can link to it; signing in moves
  that list into the account (`IdentityMerger`).
- Codes use the 32-letter `ShareCode` alphabet. Since 2026-12-26 (owner: "make
  the voucher code for the link shorter") the receiver's code is 12 symbols (60
  bits, about 10^18, with every route limited per address) and the giver's key
  16 (80 bits); before, both were 32. Older links keep working (the route takes
  6 to 40). The 6-symbol code in the ticket's corner is a keyed hash of the
  token, not its first 6 symbols: with a 12-symbol token, a screenshot of the
  ticket would otherwise give away half the link. Since 2026-12-26 a link works in every voucher market (the language
  switch); the voucher keeps its own market for its mails and time zone.
- "Keep me posted" (was "Send me my links" until 2026-12-26, when the address
  was not stored): see "E-mail updates" below. 3 tries per 10 minutes.

## Statuses

`App\Enums\VoucherStatus` holds the only table of allowed moves:

    made -> opened | withdrawn | expired
    opened -> redemption_requested | fulfilled | expired
    redemption_requested -> date_agreed | fulfilled
    date_agreed -> fulfilled
    fulfilled, expired, withdrawn: final

Why these:
- **Once asked for, a promise is owed**: `redemption_requested` and
  `date_agreed` never expire.
- **"It happened" needs no formal redemption**: people often just do it, so
  either side can mark an opened voucher fulfilled.
- **Taking back only before opening**: after the receiver has seen it, taking
  it away is not a promise any more.
- `transferred` arrives in phase 2 with one CHECK swap (string + CHECK, never a
  Postgres enum).

`App\Services\Vouchers\VoucherBook` makes every change, in a transaction on the
row locked `FOR UPDATE`. Two presses at once are applied in turn: the same move
again is a no-op (a double tap, a retried request), a move the new status no
longer allows is refused with a friendly message (`VoucherRefused`, flash
`vouchers.refused.<status>`), never a 500. Opening again after it was asked for
is also a no-op.

## Time

All times are stored in UTC. An end date means the whole of that day where the
people live (`giftcoves.vouchers.timezones`, per market): `VoucherClock::endOf`
gives the first instant of the next local day, built from the local date and
not by adding 24 hours, so the nights the clocks change (23- and 25-hour days)
are right. "Today" for date checks is the market's local day, decided by the
server, not the phone.

Expiry is lazy: every page view and every move checks the clock under the lock.
`bc:expire-vouchers` (daily 01:15 UTC) only makes the stored status match for
the list, and deletes vouchers that finished more than `prune_after_days` (90)
ago: names and promises are personal data.

## Safety

- No web addresses in any text (validation), because a voucher with a link is
  what a "claim your prize" phishing message looks like. A wrapped link is its
  own kind of voucher with its own checks (below).
- The receiver's page before the tear carries only what the closed ticket
  shows: promise, note and wrapped link are left out of the page data, so
  "view source" spoils nothing (found in the Chrome check, 2026-12-26).
- Report link on the receiver's page sets `reported_at` once; nothing else
  changes. Review in the admin is phase 2.
- Throttles: making 10/min per address plus 10 per browser per day
  (`per_owner_per_day`), moves 20/min, pages 60/min.
- Every voucher page is `noindex, nofollow`; every ticket says "A promise
  between friends. Not a means of payment."
- The receiver gets no mail. After asking, they get a ready WhatsApp message
  to the giver instead (consent rules in the brief: no mail unless opted in).

## Wrap Anything (2026-12-26)

Owner: "Paste a link, such as concert tickets, a song or a booking. It's
wrapped, and the receiver has to tear the paper off." Built ahead of the rest of
phase 2 on the owner's word ("Wrap anything"). `kind = 'link'`, the link in
`vouchers.link` (encrypted cast, hidden on the model). The maker has a switch
(Een belofte / Een link inpakken; `?wrap=1` opens on the link); the landing page
has its own block. The line ("Wat zit erin?") is optional; without one the
ticket shows the link's host. No end date: the link has its own.

- **What may be wrapped** (`WrappedLink::clean`): https only; no user or
  password before the host (`https://bol.com@evil.example` goes to
  evil.example); a real host name, not an IP, localhost or `.local`; at most
  2,000 characters, no spaces.
- **What the receiver sees**: the host first, big, in ASCII (`WrappedLink::host`),
  so a look-alike in another alphabet shows as `xn--…`; then the whole address,
  then the button, then "Ingepakt door Sam. Twijfel je? Vraag het eerst even
  na." The link opens in a new tab with `noopener noreferrer nofollow`: the site
  never learns the voucher's address.
- **Only after the tear**: the receiver's page carries no link until
  `opened_at` is set, and never on a withdrawn voucher.
- **Google Web Risk** (`LinkSafety`), when `WEB_RISK_API_KEY` is set: looked up
  when wrapped (refused if listed) and again when the receiver's page shows it
  (held back, `linkBlocked`, and `reported_at` set, if it turned bad). Web Risk,
  not the Safe Browsing API: that one is for non-commercial use only. First
  100,000 lookups a month free; needs a Google Cloud project with billing. An
  answer is cached an hour; a failed or slow lookup (3 s) lets the link through
  and is not cached, so the tear asks again. Without a key nothing is sent to
  Google. NOT SET anywhere yet: the owner decides.
- **No asking, no day, no "it happened"**: tearing it open is the gift.
  `VoucherBook::redeem/agree/fulfil` refuse a link. An opened link stays opened
  and is pruned a year after opening (`link_prune_after_days`), not 90 days:
  tickets bought in December may be for June.
- Counted as `made_link` in `voucher_events`.

## Measuring

`voucher_events`: market, event (made, opened, redemption_requested,
date_agreed, fulfilled, expired, withdrawn, reported), time. No names, no texts,
no identities, so counts need no consent and survive the pruning.

## Look

Owner-approved direction (2026-12-25), after rejecting cream/serif, drawings,
stamps, banknotes and anything official: a cloakroom ticket on a near-black
table. Flat ticket paper (yellow by default; orange, cyan, green, white are for
the phase 2 options) in one black ink, an inner rule, a perforation with
notches, a stub that tears off with a hold-to-tear button (900 ms ring; Enter
or Space held does the same; no animation with reduced motion), a torn edge,
and a conductor's punch for "it happened". Square buttons (3px), red primary.
Own layout (`VoucherLayout`): the site's header and footer would put a
catalogue around a promise. Big type is Barlow Condensed 800, self-hosted
(SIL OFL, copied from the owner's bstore design); the design board used
Archivo, which needs a download. Styles: the `.vc-*` block at the end of
`resources/css/app.css`. Design board: claude.ai artifact FhjDTSDDk1E598Js4Mz6Qz.

**Page height: `svh`, not `dvh`** (2026-12-26). The frame was `min-height:
100dvh`. On an iPhone the maker jumped to the top while scrolling: dvh changes
as Safari's bars shrink and grow, each change relayouts the page, and Safari
then scrolls the focused field ("Voor wie?", at the top) back into view. Now
`100svh` (with `100vh` before it for older browsers), which does not change
while scrolling. Not reproducible with a mouse wheel; to be confirmed on the owner's iPhone.

## Designs (2026-12-26)

The owner picked four of the five designs on the board (claude.ai artifact
GcaNsLfpmd3grK4t7AbNe4: ticket, scratch card, matchbox, envelope, tag; the
matchbox was left out), "with a pick". The giver chooses in the maker, which
shows a small preview of what the receiver gets before opening. The design
also decides how the receiver opens it:

| Design | Column value | Opening |
|---|---|---|
| Kaartje (ticket) | `ticket` (default, every older voucher) | hold to tear the stub off |
| Kraskaart (scratch card) | `scratch` | scratch the silver away with a finger |
| Envelop (envelope) | `envelope` | hold to break the seal; the flap turns up, the card rises out |
| Label (gift tag) | `tag` | hold to cut the string; the tag drops and turns to its orange back |

Column `vouchers.design`, a string with a CHECK (`Voucher::DESIGNS`, and
`DESIGNS` in `VoucherDesigns.tsx`). The front end is
`resources/js/Components/VoucherDesigns.tsx`; the ticket stays in `VoucherTicket.tsx`.

Why it works this way:
- **The promise stays sealed until opening, for every design.** The page
  before opening has no promise in it (see "Two links"), so each design
  starts its movement first and the open request brings the promise in. The
  envelope and the tag post right away and keep the page state
  (`preserveState`); their open state uses the same elements and transforms
  as the end of the movement, so nothing jumps when the answer arrives.
- **Scratch: the open request goes out at 15% scratched, the rest of the silver
  goes at 55%.** A tap or a scroll that brushes the card does not open it; a
  real stroke does, and the promise arrives under the silver while the
  receiver keeps scratching. The panels below (ask for it, report) wait until
  the silver is off. "Krassen lukt niet? Houd hier vast" is a hold button for
  people who cannot scratch, and for the keyboard (hold Enter).
- **The tag turns with `backface-visibility` and a `visibility` switch half
  way**: some browsers ignore the first on a face with a `clip-path`.
- The envelope's card is a full card in the page flow, its foot tucked into
  the pocket, so a long promise and a note still fit (the board's fixed-size
  card did not).
- The submit button now says "Maak de bon" rather than "Maak het ticket", as
  not every voucher is a ticket any more.
- The share card (below) stays the ticket for every design: it is one image
  per language, and the preview should not tell which way the gift opens.

## Shared link preview (2026-12-26)

Owner: "Sharing link of voucher does not have a social media image when sharing
in WhatsApp". WhatsApp did fetch the page and the generic GiftCoves card
(Cloudflare log), but the receiver page had no description and only the
site's generic card. Now every voucher page has its own card,
`public/cards/voucher-<lang>.png` (the closed ticket on the dark table, "Voor
jou" / "Scheur hier af", "Iemand heeft iets voor je."), and the receiver page
has `vouchers.receiver.meta_description`. One image per language on purpose:
the promise stays a surprise, and the voucher's link (its key) never appears in
an image address. Drawn with headless Chrome by `scripts/voucher-cards.py`;
run it again after changing those lines. WhatsApp keeps an old preview of a link
it already saw; a new voucher link shows the new card.

## On the home page (2026-12-26)

Owner: "put the voucher feature on homepage". A band under the Secret Friend
band, in the vouchers' own look (the dark table, `.vc-band`, with the example
ticket from the landing page), so a visitor recognises after the click what
they clicked. It reuses the landing page's wording (`vouchers.index.*`) rather
than new lines. The button opens the maker, the ticket opens the landing page.
`HomeController` sends `vouchers` only on a voucher market and null elsewhere,
so be-fr and es never link to a 404. Made compact the same day (owner: "more
compact, but keep image"): the ticket sits beside the text at every width,
drawn at 40% (45% from `sm`) with CSS `zoom`, which keeps its proportions; the
intro is hidden on a phone. The band went from 528px to 253px on desktop and
from 685px to 222px on a phone. The closed ticket's name is sized on the ticket's own width (`cqw`), not
the window's: with `vw` the narrower ticket in the band broke "LEN-A".

## E-mail updates (2026-12-26)

Owner: "allow providing email to stay informed about voucher activity", then
"integrate the email and logins with giftcoves functionality".

- **Who can ask.** The giver: in the maker (optional field, "Van jou") or on
  the giver page. The receiver: on the receiver page once it is open, promises
  only (a wrapped link has nothing to follow after opening).
- **Signed in, the address is never asked** (owner, 2026-12-26: "Dont ask for
  email if logged in"). The account's address is used without a field or a box:
  making a voucher, opening one (promises only, not the giver trying their own
  link) and asking for it follow it automatically; the maker says where mail
  goes ("Updates over deze bon gaan naar :email"). Elsewhere a signed-in person
  sees one button with their address instead of a field. Every mail still has
  the one-click way out, which is the safeguard for not asking.
- **The receiver is asked at the two moments they have a reason** (owner,
  2026-12-26: "How can we capture the receivers email?"): right after opening
  ("Bewaar deze bon", under the ticket, above "Wil je hem?") and right after
  asking for it ("Hoor het antwoord"). Google first when the site has it (one
  tap, a proven address: `vouchers.google` sets the way back, the site's Google
  sign-in returns to the voucher, which then follows it), then the address.
  Never before opening: an e-mail wall in front of the surprise kills it. **The
  giver cannot type the receiver's address** for us to mail, on purpose: the
  receiver never agreed to mail from us, it would make the site a mailer for
  strangers' messages (phishing and spam, and the deliverability of every
  GiftCoves mail with it), and sending the link is the giver's own moment.
- **The consent is the act**: typing the address in. It covers this
  one voucher only. Every mail has "Geen mails meer over deze bon": a signed
  link (`vouchers.stop`, GET and the RFC 8058 one-click POST, exempt from CSRF
  like the reminders' link) that deletes the row at once, plus the
  `List-Unsubscribe` headers.
- **What goes out** (`App\Services\Vouchers\VoucherNotifier`, queued mail):
  the giver gets the links at once (`VoucherLinksMail`), then opened (or a link
  unwrapped), asked for (with the day in mind), and "it happened" said by the
  receiver. The receiver gets a first mail with their own link, then the day
  the giver picked and "it happened" said by the giver. Nobody gets mail about
  their own move. Sent after the change commits (`DB::afterCommit` in
  `VoucherBook::move`), so a refused or rolled-back move mails nobody, and a
  repeated move (opening twice) mails once. **Never the promise in a mail**:
  it is a nudge to the page, and mail is read on lock screens.
- **Storage**: `voucher_followers` (voucher, side, address encrypted, a keyed
  HMAC of the lowercase address). At most 3 addresses per side, the same
  address once. Rows go with the voucher (cascade), so they never outlive it.
  Counts `follow_giver` / `follow_receiver` in `voucher_events`, never the address.
- Privacy policy (nl and en, `resources/legal/*/privacy.md`) has a "Bonnen"
  section and two retention rows since 2026-12-26.

## Mijn bonnen (2026-12-26)

`/{market}/vouchers/mine`: given and received, linked from the voucher header,
the landing page (a button with the count) and the site's account menu
(`myCovesLinks`). Built on the site's own accounts, no voucher accounts:

- **Given**: the owner columns (this browser, or the account).
- **Received**: `vouchers.receiver_user_id` / `receiver_anon_id`, set when the
  voucher is opened (not when the giver opens their own link to try it).
  Withdrawn ones are left out.
- **Never by a typed address alone** (owner, 2026-12-26). Until then the list
  also took every voucher the account's address followed; but anybody can type
  anybody's address, so a stranger could put vouchers with their own words on
  someone's account. Now a voucher reaches an account only by being made,
  opened or followed by it signed in, by a new address signing in (below), or
  by the button in the mail (next point). A received voucher that is still closed shows
  "Nog dicht", never the promise.
- **Typing an address signs a guest in** (owner, 2026-12-26: "When entering an email on a
  voucher, log the person in"). In the maker, the giver's "Mail me" and the receiver's field, by the
  site's own rule for a typed address (auth.md, "Unconfirmed accounts"): an address with no account
  gets one at once, unconfirmed (no site mail until a sign-in link is pressed; the voucher mails
  were asked for, so they go), and the voucher lands on its Mijn bonnen. An address that already
  has an account is **not** signed in and the voucher is not put on it: typing somebody's address
  must never open their account or fill their list. The message says the button in the mail does
  it. Already signed in: the typed address is ignored, the account's is used. It does tell a
  stranger whether an address has an account here, the same trade-off the owner accepted on the
  sign-in form. `VoucherController::signInByEmail`.
- **"Bewaar bij Mijn bonnen", the button in the first mail** (owner, 2026-12-26: "To link it to
  the account on another device requires a magic link"). The first mail of each address (the
  giver's links, the receiver's "Je bon van ...") carries it unless the voucher is on that
  address's account already. It is a signed link (`vouchers.claim`), valid 7 days
  (`VoucherFollower::CLAIM_DAYS`; a sign-in link lasts 15 minutes, too short for a mail read the
  next day), one use (`voucher_followers.claimed_at`, the update is the lock), for this one voucher.
  Opening it shows a page with one button, because mail scanners open every link; the button
  signs in with that address, proven (a new account is confirmed by it), on this device, and puts
  the voucher on the account. Used or expired: the page says so and offers the site's sign-in.
  The language links on that page lead to a 403 (the signature covers the market in the path);
  nobody needs them there.
  The receiver's button and claim page say "Gebruik deze bon" / "Use this voucher" (owner,
  2026-12-27: "Claim should be: use this voucher"): using it is why a receiver presses it, and
  the button lands on the voucher page where "Ik wil hem" is. The giver's keeps "Bewaar bij Mijn
  bonnen", because a giver does not use the voucher they gave (`claimReceiver` on
  `VoucherActivityMail`; the giver's links mail is always the giver's).
- **The mails look like the voucher** (owner, 2026-12-27: "Voucher emails should have same layout
  as vouchers"): dark table, paper ticket in the colour of the chosen design, name big, the stub
  showing the status, square buttons. Always the ticket shape: an envelope or a silver layer
  cannot be drawn in a mail. `resources/views/components/voucher-mail/`, tables and inline styles,
  no pictures (often blocked), with their own plain-text parts. The font is served from
  `public/fonts/mail/` (a fixed address, not a Vite hash); Gmail and Outlook show Arial Narrow or
  Arial, so the name is sized for Arial. **The promise and the note are never in a mail**: it goes
  to any address somebody typed, so free text would let strangers mail their words from our domain.
- **Wording per language** (reviewed 2026-12-27, owner approved): French says "tu" here on the
  owner's word, although the rest of the French site says "vous". "Demander", not "réclamer" (a
  complaint in Belgium). Spanish: "tique", "móvil", "ya está hecho". English: "expired", not "ran out".
- **Following a link while signed in** puts the voucher on the list (owner,
  2026-12-26): the receiver's link fills `receiver_user_id`, the giver's link
  `owner_user_id`, only when empty (never taking it off another account), and
  nothing else changes (no status, no opening). Not when it is the giver trying
  their own receiver link (owner, or the address they gave). A link preview or
  mail scanner is never signed in, so this does not break "looking changes
  nothing". `VoucherBook::addToAccount`.
- **Signing in** is the site's sign-in (Google or the magic link):
  `/vouchers/sign-in` is behind `auth`, so a guest goes to the login page and
  comes back here (`redirect()->intended`). `IdentityMerger` moves both the
  given and the received vouchers of the browser into the account.

## Language switch (2026-12-26)

NL · FR · EN · ES in the voucher header: plain links to the same page in the
other language (NL keeps nl-nl for Dutch visitors, else be-nl). The vouchers
are found by their secret in any voucher market for this. It does **not**
write the site's market cookie: only the site's own switcher does
(CLAUDE.md), and that switcher goes to the home when the country changes,
which would lose the voucher.

## The form (2026-12-26)

Owner: "make the form more clear". Five blocks, each a question as its heading:
Voor wie is het? / Wat geef je? (promise or link, each with a one-line hint) /
Tot wanneer? (promises) / Hoe pak je het in? (design + preview) / Van jou (name
and the optional address). Under the button: "Je krijgt meteen de link om te
delen. Gratis, zonder account."

## Markets

All five markets since 2026-12-26 (owner: "Also french and spanish"): be-nl,
nl-nl, en, be-fr, es (`giftcoves.vouchers.markets`, a route constraint, so a
market not listed 404s, and `/vouchers` sends a visitor from such a market to
the English pages). Phase 1 was be-nl, nl-nl and en; the French and Spanish
texts were written then as drafts and went live with this step.

## Files

`app/Enums/VoucherStatus.php`, `app/Models/Voucher.php`, `app/Models/VoucherFollower.php`,
`app/Services/Vouchers/VoucherNotifier.php`, `app/Mail/VoucherActivityMail.php`,
`resources/views/mail/voucher-activity.blade.php`, `resources/views/components/voucher-mail/`, `resources/js/Pages/Vouchers/Mine.tsx`, `resources/js/Pages/Vouchers/Claim.tsx`,
migration `2026_12_27_000100_voucher_followers.php`, tests `tests/Feature/VoucherFollowTest.php`,
`app/Services/Vouchers/{VoucherBook,VoucherClock,VoucherRefused}.php`,
`app/Http/Controllers/VoucherController.php`, `app/Mail/VoucherLinksMail.php`,
`app/Console/Commands/ExpireVouchers.php`, migration
`2026_12_25_000100_create_vouchers.php`, `resources/js/Pages/Vouchers/*`,
`resources/js/Components/VoucherTicket.tsx`, `resources/js/Components/VoucherDesigns.tsx`,
`resources/js/Layouts/VoucherLayout.tsx`, migration `2026_12_26_000200_vouchers_designs.php`.
Tests: `tests/Unit/VoucherRulesTest.php` (every status pair, midnight, DST),
`tests/Feature/VoucherTest.php` (both sides, concurrency, expiry, validation,
markets, mail, report, merge).
