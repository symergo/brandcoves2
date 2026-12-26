---
name: Authentication
area: Core / Accounts
status: Active — Google needs credentials per environment
date_added: 2026-08-16
---

# Authentication

Passwordless. Two ways in, one account at the end of both.

## Why no passwords

This site holds gift lists and email addresses, not payment details. A password would be a liability
someone reuses from another site, a reset flow to build, and a hash to protect — for no security this
product needs. `2026_08_07_001000_make_users_passwordless` dropped the column.

Two paths, offered together rather than one instead of the other:

| Path | Route | Why it exists |
|---|---|---|
| Magic link | `/{market}/login` → `/{market}/auth/magic/{token}` | Works for everyone, needs no third party |
| Google | `/{market}/auth/google` → `/auth/google/callback` | An email round-trip is slow; for someone already signed into Google this is one tap |
| Invitation button (2026-09-27) | `/{market}/invites/accept/{token}` (GET page, POST button) | The invitation email already proves the address; creates **new** accounts only, never signs in an existing one. See [friend-invite-mail.md](friend-invite-mail.md#accepting-in-one-press) |

The magic link and the invitation button create an account through one piece of code,
`App\Services\Auth\EmailSignIn`, so they cannot drift apart.

**Google goes first, above the form** (owner's call, 2026-09-14, on both the page and the dialog).
It used to sit under the email form behind an "or", which reads as the fallback and is the wrong way
round: an account somebody already has is one tap, and a magic link is a trip to an inbox and back.
The form stays directly beneath for anyone who would rather not connect an account at all, and the
"or" now sits between the two rather than under them. Neither path changes; only the order does.

Both land on the same account, **matched on the email address case-insensitively**
(`whereRaw('lower(email) = ?')`). Without that fold, signing in with Google and later with a magic
link would produce two accounts with half a gift list each — and the person would have no way to tell
which one held the list they were looking for.

## Signing in is a dialog, not a destination

Every "Sign in" on the site opens `SignInDialog` over the page the visitor is already on. The
standalone `Pages/Auth/Login` still exists and `/{market}/login` still serves it — the dialog is an
enhancement on top of a working link, not a replacement for one.

**Why the dialog is the default.** People decide to sign in *while doing something else*: reading a
question they want to answer, looking at a product they want to watch the price of, part-way through
a list they want to keep. A navigation to a login form throws that context away, and the round trip
does not end there — a magic link arrives by email, so they leave for their inbox and come back to
whatever the site last showed them. What the dialog protects is the page they come back to.

`Recipients/SelfDescribe` argued this first and carried its own copy of the dialog; on 2026-08-30 it
became the site-wide default and that page moved onto the shared one.

**One dialog, mounted in the layout.** `SignInProvider` (resources/js/signIn.tsx) is wrapped around
`SiteLayout` and mounts exactly one `SignInDialog`; `useSignIn().open(hint)` is how anything asks for
it. The alternative — a `useState` and a dialog per caller — is nine copies of the same wiring across
the header, the mobile menu, the price-alert button, the save picker and four pages, each with its
own chance to get it subtly wrong. There is only ever one sign-in happening.

`hint` is the reason *this* caller asked: "watch the price", "sign in to ask", "keep your lists". The
words are already written at each call site, because each one had a sentence explaining why an
account was needed.

**The popup's wording since 2026-10-25 (owner).** The generic intro above the Google button ("Vul je
e-mailadres in en we sturen je een link…") is gone; a caller's `hint` still shows there. The Google
button says "Aanmelden met Google" (was "Doorgaan met Google"), and the email form opens with its
own line, `auth.email_easy`: "Vul je e-mailadres in en we sturen je een aanmeldlink. Geen wachtwoord
om te onthouden." The sign-in page (`Auth/Login.tsx`) follows the same wording.

**`SignInLink` renders an anchor, not a button.** It points at the real `/{market}/login` and
intercepts only an unmodified primary click — the same rule Inertia's own `<Link>` applies. That
keeps ⌘-click and middle-click opening the login page in a new tab, and keeps the server-rendered
HTML navigable for a crawler or a visitor whose JavaScript never arrived. A page that opts out of
`SiteLayout` has no provider, so `useSignIn()` falls back to navigating to the login page: the
behaviour before any of this existed.

**What the dialog does *not* change.** `SaveToList` still stashes the save intent server-side before
opening it — see [wishlists.md](wishlists.md) and `App\Services\Wishlist\PendingSave`. The dialog
shortens the journey; the email round trip still happens in another tab or another hour, and
`PendingSave` is what finishes the save when the visitor returns.

**The dialog is a native `<dialog>` with `showModal()`, not a div**: focus trapping, Escape, an
inert page behind and a top-layer backdrop, all of which a hand-rolled overlay gets wrong for
exactly the people who would notice. `auth.googleEnabled` moved to the shared Inertia props,
because signing in is no longer something that only happens *on* the login page and the Google
button must stay hidden when the client id is unset.

**"Check your inbox" shows inside the dialog** (fixed 2026-10-04). The controller redirects back
with a `success` flash, and `FlashMessage` in the layout renders it — but behind the dialog, because
the top layer and its backdrop sit over everything the layout draws. Sending a link looked like
nothing happened. The dialog now reads the flash from the visit's response and prints it, large and in sage green, above the
send button; the form stays on screen so "send another" is one click.

## Registration is not a separate flow

There is no sign-up form. First sign-in creates the account, on either path. Google's `email` is
taken as already verified — `email_verified_at` is stamped on creation — because Google verified it,
and asking someone to confirm an address we were just handed by their identity provider is a
round-trip that proves nothing.

`avatar_url` and `name` are refreshed on every Google sign-in, so a changed profile picture follows.

Both callbacks still have one line that means "this account was just created", and everything that
follows from it is in `App\Services\Auth\Registration::record()` rather than written twice. Two things
follow today (2026-09-12): the page after the redirect reports a `sign_up` event to analytics (see
[analytics.md](analytics.md)), and the owner gets an email saying who signed up, how, in which market
and what the new total is. The email is off unless `REGISTRATION_NOTIFY_EMAIL` is set, and it is
queued so a slow mail server never slows the person signing in. `AuthTest` covers both doors: mailed
once on a first sign-in, silent on a second, silent with no address.

## The anonymous merge

The site is useful before you sign up: `TrackAnonymousIdentity` issues a `bc_visitor` cookie and
lists attach to that. On sign-in, `IdentityMerger` moves that work onto the real account.

**Not on a public page read from the cache (2026-09-27).** A signed-out visitor reading a Cove, a
brand, a product or another page the anonymous page cache serves gets no identity and no cookie: the
page must be the same for everybody. The identity is made on the first write, since every write is a
POST (or the `GET /csrf` the browser asks right before one), and those still run the middleware.
Nothing on the cached pages reads the identity. See [speed.md](speed.md), "Anonymous page cache".

**Nor on a read of a shared list, Find a gift or `/for` (2026-09-27).** These are not cached, but a
GET of them uses an identity the visitor already has and makes none
(`TrackAnonymousIdentity::LAZY_ROUTES`). What they offer is decided by `Owner::canAct()` rather than
`exists()`: true for a guest who has no identity yet, because the POST that acts will make one.
Details in speed.md, same section.

**The merge runs before `Auth::login()`, deliberately** — see
[GoogleController::callback()](../../app/Http/Controllers/Auth/GoogleController.php). Once the session
regenerates, the anonymous cookie is no longer the thing identifying this browser, and the window to
resolve it has closed.

**Everything with an `anon_id` moves, not only lists.** Until 2026-09-06 the merger moved
recipients, wishlists and events, and left pledges, votes, quiz attempts and daily-challenge
attempts on the cookie identity — which is never resolved again once the person is signed in. A
pledge made before signing up was money the person could no longer see or withdraw. Pledges and
votes carry a one-row-per-person unique index, so where the account already holds its own row for
the same item the anonymous vote is dropped, and the anonymous pledge is left in place and still
counted rather than deleted or doubled on the quiet. Claims are still deliberately not merged; the
docblock on `IdentityMerger` says why.

**Machine routes get no identity.** `TrackAnonymousIdentity` skips `robots.txt`, the sitemaps, the
social cards, `/health` and the webhooks. A crawler keeps no cookies, so every fetch of those used to
insert an `anonymous_identities` row — one per product page for a full crawl — and the `Set-Cookie`
it queued made the sitemap and the cards uncacheable by any shared cache.

**Machines get no identity on any path either (2026-09-26).** Skipping those routes was not enough:
production held 2.56 million identities, 99% seen on one day only (20,000 to 60,000 new rows a
day), and a restore showed that just 4 of them were used by anything. Every page a crawler fetches
arrives without a cookie. `TrackAnonymousIdentity::isMachine()` now skips any request whose
User-Agent contains a crawler or script marker (`bot/`, `crawler`, `spider`, `curl/`,
`facebookexternalhit`, `whatsapp`, an empty agent, and so on; "bot" alone would also match phone
names like CUBOT). A crawler never saves a list, so nothing is lost.

And `bc:prune-personal-data` deletes an identity **seen on one day only, a month on, that owns
nothing**: no row in any of the eight tables that point at it (lists, recipients, votes, pledges,
messages, list opens, quiz and challenge attempts). The privacy policy says so, in both languages
("30 days if you came once and saved nothing"); the one-year window still applies to everyone else.
Lazily creating the row on first save was considered and rejected on 2026-09-26 (eight tables write
with the identity, and a first visit to a shared list recorded a `list_opens` row), and then done
the next day for reads only: the write paths still make the identity exactly as before, and the
shared list's open is held in the session until they do (see speed.md, "Anonymous page cache").

## Google: the redirect URI is unprefixed, and has to be

Every other public route lives under `/{market}/`. The OAuth callback does not, and this is the one
place that rule is broken on purpose.

**Google matches a registered redirect URI by exact string.** A market-scoped callback would mean
registering `/be-nl/auth/google/callback`, `/be-fr/...`, `/en/...`, `/es/...` and `/nl-nl/...` — five
per environment, times local, staging and production, kept in sync by hand every time a market is
added. Nothing would fail loudly when someone forgot; one market would just stop being able to sign
in.

So one URI is registered, `${APP_URL}/auth/google/callback`, and the market crosses the round-trip in
the **session** instead: `redirect()` stashes `auth.market` before the visitor leaves, and
`callback()` reads it to decide where they land. The outbound leg stays market-scoped at
`/{market}/auth/google` — that is a link we generate, not a URI Google has to recognise, and it needs
the market in hand to stash it.

> **This was broken until 2026-08-16 and could not have been noticed.** The only callback route was
> inside the `{market}` prefix group, while `.env.example` and `docker-compose.coolify.yml` both
> pointed `GOOGLE_REDIRECT_URI` at the unprefixed path — which matched no route at all. Sign-in was
> not subtly wrong; every visitor would have come back from Google to a 404. It stayed invisible
> because no environment had ever had credentials set, so the button was hidden everywhere and the
> path was never walked.

### The session can expire mid-round-trip

With no `{market}` segment on the callback, the session is the *only* source of the market. A slow
visitor — one who leaves the consent screen open — comes back to a session that has rolled over.

An unguarded null there built `"//login"`, which a browser reads as **protocol-relative** and
resolves against a host called `login`, sending the visitor off-site. The fallback is
`MarketPreference::resolve($request)`, the same one `bootstrap/app.php` uses for the guest and auth
redirects, so they land on a real market — their remembered one, if the `bc_market` cookie is still
there.

## Unconfigured means invisible, not broken

With no `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET`:

- `googleEnabled` is false, so neither `Login.tsx` nor `SignInDialog` renders a button. The page
  takes it as a prop; the dialog reads it from `SharedProps.auth`, which is where every other
  surface can reach it.
- Both routes `abort(404)`.

A "Continue with Google" button that leads to a Socialite exception is worse than no button, and
staging may legitimately run without OAuth credentials. The 404 matters as much as the hidden
button — otherwise the route stays reachable by anyone who guesses the URL and returns a stack trace
instead of a page.

`bc:check-config` reports both under **Sign-in**, marked optional, printing lengths and never values.

## Activating Google in an environment

1. Google Cloud Console → OAuth consent screen. Scopes `email` and `profile` only — nothing
   sensitive, so no verification review. While the screen is in *Testing*, only listed test accounts
   can sign in.
2. Create an OAuth 2.0 **Web application** client. Authorised redirect URIs:
   - `http://localhost:8000/auth/google/callback`
   - `https://staging.giftcoves.com/auth/google/callback`
   - `https://brandcoves.com/auth/google/callback`
   - `https://giftcoves.com/auth/google/callback` — **added before the rename, not during it.**
     `GOOGLE_REDIRECT_URI` derives from `APP_URL`, so a deploy that moves the domain without this
     registered returns `redirect_uri_mismatch` for every visitor. See [rebrand.md](rebrand.md).
3. Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` and `GOOGLE_REDIRECT_URI` — `.env` locally, Coolify
   for the deployed apps. **Runtime variables, not Build Variables**: these are read server-side, and
   the Build Variable tick is only for `VITE_*`.
4. `php artisan bc:check-config` to confirm they arrived.

## Rate limiting

The magic link is throttled twice — `throttle:10,1` on the route as a blunt outer guard, and per
address *and* per IP inside `MagicLinkController`. The inner limit protects the mailbox of whoever's
address is being typed, which the IP limit alone does not: the attack is entering someone else's
address repeatedly, and the victim is the person whose inbox fills.

Token consumption is throttled separately at `throttle:20,1` — that one is guessing, not flooding.

## Related

- [market-routing.md](market-routing.md) — why the market is in the path, and `MarketPreference`
- [wishlists.md](wishlists.md) — what the anonymous merge is carrying
- [rebrand.md](rebrand.md) — the callback URI's part in the domain move
- [config-contract.md](config-contract.md) — `bc:check-config`

## The "link sent" notice says what happens (2026-09-26)

It read "Kijk in je inbox, als er een account bij dat adres hoort, is de inloglink onderweg". That was
untrue: a link goes to every address, and opening it creates the account if there is none. It also
told a first-time visitor they had to register first, when this form is the registration. The
hedge was meant to keep the form from revealing which addresses have accounts, but an answer that
is the same for every address reveals nothing either. Now: "We stuurden een inloglink naar dat
adres. Open hem binnen 15 minuten. Nog geen account? Dat maken we aan zodra je de link opent." (15
minutes is `LoginToken`'s lifetime.)

## Bots, and mail scanners opening the link (2026-09-28)

Found by the owner: an account named "GyfQDROfpEjLMJCPpjuwRjE" on a real company address. A bot had
filled in the sign-in form with a random name and a stranger's address, we mailed that stranger a
login link, and their company's mail scanner (Microsoft Safe Links, Mimecast and the like open every
link in incoming mail to check it) opened it. Opening the link signed in, so the scanner created
the account. The same scanners also spent real people's links before they clicked them, who then
got "this link has expired".

Two changes:

- **Opening the link shows a page with one button; only the button signs in.**
  `GET /auth/magic/{token}` is `MagicLinkController::confirm()`, which checks the link without
  spending it (`LoginToken::peek()`); the button POSTs to the same address (`consume()`). A plain
  form with the CSRF token, so it works before the script loads, exactly as the invitation email's
  button has since 2026-09-27 (`InviteAcceptController`). One extra press for a person; scanners do
  not press buttons.

  **Except in the browser that asked for the link (2026-10-04).** The owner asked why the extra
  button was there at all. `send()` now puts the link's hash (never the link) in the session, and
  when that same session opens the link, `confirm()` signs in at once. A scanner has no such session,
  so it still gets the button. So does someone who asks on the laptop and opens the mail on the
  phone, or in a mail app's own browser — the same one press as before, never worse. Auto-pressing
  the button with a script was the other option and was turned down: Microsoft's scanner runs
  scripts, so it would have signed in again.
- **A bot trap on both sign-in forms, no captcha** (`Components/BotTrap.tsx`,
  `MagicLinkController::automated()`). A hidden field (`website`) no person sees, and the time the
  form was open (`elapsed_ms`, at least 1.2 s). A bot posting straight to the server sends no time
  at all. A request that trips it gets the same "check your inbox" as a real one, so the bot learns
  nothing, and is logged ("Sign-in form: automated request dropped") so the trap can be seen
  working. 1.2 s leaves room for someone whose address the invitation link filled in already.

Accounts the bots already created are not removed by this; that is a separate, reviewed clean-up.
The local screenshot scripts (`scripts/shot.mjs`, `shots.mjs`, `help-screenshots.mjs`) press the
button after opening the link.

## Unconfirmed accounts: a new address is signed in at once (2026-11-12)

Owner: "If there is no user with the email yet, log in automatically but only
send mails and set long term cookie (instead of session only) when the email
link was clicked in the past".

`MagicLinkController::send()` still mails the link to everybody. When the
address has **no account yet**, it also makes the account and signs the visitor
in on the spot (`EmailSignIn::signIn(..., proven: false)`). An address that
already has an account is only mailed, as before: typing it proves nothing.

Confirmed means `users.email_verified_at` is set (`User::emailConfirmed()`):
a mailed link was pressed once, or the account came through Google.

| | Unconfirmed | Confirmed |
|---|---|---|
| Signed in | remember cookie (since 2026-11-12 evening) | remember cookie |
| Price alerts, list digests, occasion reminders by mail | no | yes |
| Invitations waiting for the address (`InviteAcceptance::applyTo`) | no | yes, applied when the link is pressed |
| In-app notifications, lists, saving | yes | yes |

Pressing the link confirms. It works while already signed in, which is why the
two `/auth/magic/{token}` routes sit outside the `guest` group.

### The reminder bar

While `auth.user.confirmed` is false, `ConfirmEmailNotice` shows a bar under
the header on every page: confirm the address to keep access, with a button
that mails a fresh link (`POST /{market}/auth/confirm-link`,
`MagicLinkController::resend()`; the first link expires in fifteen minutes).
It cannot be dismissed; pressing a link removes it and sets the remember
cookie.

### What this costs

- **The form now tells whether an address has an account**: a new one is
  signed in, a known one is told a link was sent. The earlier rule (identical
  answers) is given up on purpose.
- **Anybody can make an account under somebody else's address.** That is why
  an unconfirmed account gets nothing that belongs to the address (mail,
  invitations), and why `EndProvisionalSession` signs an unconfirmed session
  out as soon as the address is confirmed from another IP address: the real
  owner pressing the link must not share the account with whoever got there
  first. Confirmed from the same IP address (laptop and phone at home), the
  session simply becomes an ordinary one. What the first visitor saved before
  that stays in the account.
- **The registration (GA4 `sign_up`, the owner's mail) is counted when the
  form is sent**, not when the link is pressed, so unconfirmed addresses are
  in those numbers.

The bot trap and both rate limits run before any of this, so an automated
request still makes no account.

Migration `2026_11_11_000400_existing_accounts_are_confirmed` marks every
account from before this release as confirmed: until then an account could
only be made through a proven path.

The voucher pages follow the same rule since 2026-12-26 (owner): an address typed into a voucher
signs a guest in the same way, through `EmailSignIn::signIn(proven: false)`. See
[vouchers.md](vouchers.md), "Mijn bonnen".

### The cookie lasts for an unconfirmed account too (2026-11-12, evening)

Owner: "why can't the cookie not last longer? The most important thing is that there are no emails
sent to the email until confirmed." So an unconfirmed sign-in sets the remember cookie as well, and
the bar under the header became one small grey line that can be put away for the visit
(`ConfirmEmailNotice`).

What still protects an address somebody else typed:

- no mail of its own and no waiting invitations until it is confirmed (unchanged);
- confirming replaces `remember_token`, so every cookie handed out before stops working;
- every session of an unconfirmed account is marked provisional at the `Login` event
  (`MarkProvisionalSession`), cookie sign-ins included, and `EndProvisionalSession` ends those once
  the address is confirmed from another IP address.

### A Cove without an account (same evening)

The "Maak een Cove" form asks a visitor for an address in the form itself and makes the Cove in one
press: the address is posted to the sign-in endpoint, a new one is signed in on the spot, and the
form then submits itself. An address that has an account gets the link instead, and the draft the
form keeps (24 hours) is finished when they come back through it. My Coves shows the form open to a
visitor. Saving a product was already finished after a sign-in by `PendingSave`.
