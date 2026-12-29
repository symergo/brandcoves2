---
name: Secret Santa
area: Gifting / Social
status: Active
date_added: 2026-08-09
---

# Secret Santa

**An assignment layer, not a subsystem.** The draw decides who your
[`GiftTarget`](gifting-lenses.md) is; from there it is the ordinary gift page —
their list on one side, what you found on the other.

What is reused, unchanged: the giftee's list is a wishlist; the reveal is a gated
view of an existing share link; claiming already stops two people in a family
group buying the same thing; the claim-privacy rule already holds; "I've bought
it" is `wishlist_items.marked_sent_at`.

Genuinely new: `secret_santa_groups`, `secret_santa_members`, and the draw.

A group is deliberately **not** a `wishlist` row. It holds no items, and
overloading the table would let `SharedListController::findShared()` serve a
group as a list.

## The draw is a matching problem, not a shuffle

v1 shuffled up to 200 times and gave up. That has two failure modes that only
appear once a group is awkward enough to matter:

1. **It fails on solvable inputs.** Ten members who may each give to exactly one
   other person admit precisely one arrangement, and there are 1,334,961
   derangements of ten items — so 200 random attempts succeed about one time in
   six thousand, on an input with a perfectly good answer. The organiser
   experiences that as "the button doesn't work".
2. **It cannot say why.** "Could not draw after 200 tries" is indistinguishable
   from a genuinely impossible constraint set, so nobody knows whether to retry
   or to go and talk to their brother about his exclusion list.

`SecretSantaDraw` models it as a **bipartite perfect matching** — givers on one
side, receivers on the other, an edge wherever a pairing is allowed — and finds
one by augmenting-path search. It succeeds whenever a solution exists, and when
it fails it names the member who cannot be matched, which is the actionable part.

Randomness lives in shuffling each giver's candidate list, not in retrying, so
the draw differs every year without its success depending on luck. Givers with
the fewest options are processed first: not needed for correctness, but it cuts
the reshuffling and makes the named blocker usually the real one.

Pure and unit-tested. `it_solves_a_set_a_retry_loop_would_give_up_on` is the
assertion the class exists for — a shuffle-and-retry implementation passes every
other test in that file.

## The pairing is encrypted, and no `Recipient` row is minted

v1 stored `assigned_to` in plain text and its own planning notes flagged that as
a defect: a backup, a support session or a laptop copy in a synced folder hands
somebody the whole game. It is now an `encrypted` cast, and `$hidden` as well —
encryption stops a database dump, hiding stops an accidental `->toArray()`, and
either alone is one edit from failing.

**The corollary matters as much as the rule.** The obvious way to reuse the gift
page would be to mint a `Recipient` row per giver at draw time. That would write
the giftee's name into `recipients.name` in plain text one table over and make
the encryption decorative. The giftee is resolved at render time through
`GiftTarget` instead — one place where the pairing lives.

`bc:scrub` anonymises members, nulls the assignment and regenerates every invite token.

## Participation without an account

`secret_santa_members.user_id` is nullable and the join token is the credential.
Requiring a login to be in an office Secret Santa is how most of the office does
not join, and the organiser runs it in a spreadsheet instead.

`wishlist_collaborators` is **not** reused for membership: its `user_id` is
`NOT NULL`, and the semantics differ anyway.

## The invite link answered 405

`join` was registered as `POST` only, and the URL the organiser shares — the one that goes into a
WhatsApp group and is the entire point of the feature — is that exact URL. So every invite ever sent
met a browser with **405 Method Not Allowed**. There was no join form anywhere either: the only way
into a group was a hand-built POST, which means nobody but the organiser, auto-joined at creation,
had ever been in one. Reported from a pasted link in Edge.

The same URL now serves both verbs: `GET` renders the invite, `POST` is the form on it. Four things
the page has to get right, each one a way the obvious version is worse:

- **No account** (see above). The email is what the draw needs to reach them; the join token is what
  gets them back in.
- **`noindex`.** An invite is a private URL that happens to be unauthenticated, exactly like
  `/l/{token}`.
- **A wrong token is a 404**, not a page saying the group exists.
- **A drawn group says so before the form**, rather than after. Joining closes at the draw — a member
  added afterwards has nobody to buy for and nobody buying for them — and learning that from a 403
  once you have typed your name in is the worst version of it.

Following your own invite a second time redirects to your own page rather than asking you to join
again.

## The invite is a short code, and the group wears a pill (2026-09-13)

The shared link was `/be-nl/santa/{uuid}/join/{uuid}`, about ninety characters, on the one link
people paste into a group chat by hand, next to a wish list's `/be-nl/l/k7m2xq9v4p`. It is
`/be-nl/s/k7m2xq9v4p` now: `invite_token` is a `ShareCode` for new groups, the column is `varchar`
(see the migration of that date), and `/s/{code}` sits beside `/l/{code}` under the same throttle
and the same generous pattern. The code is the whole credential and is unique, so the group id in
the path said nothing the token did not. The long route stays, and **existing tokens were not
regenerated**: every one of them is an invite mid-exchange, unlike the wishlist migration that
chose to break its links. Both routes land in the same `invite()` and `join()`.

The group, member and join pages carry a pill beside the title, `SantaBadge`: the Secret Friend
mark from the tool grid and the word, in the accent like a group gift's badge, because a page
opened from a link is read title-first and nothing said what kind of thing it was. The join page's
uppercase eyebrow line said the same thing in a second shape and is gone.

## The organiser is a player, and not a spectator

They are added as a member on create, because running one without being in it is
rare and joining separately is a step everyone forgets.

They see who is in, who has a list, and how many have finished shopping — never
who drew whom. v1 let the organiser read the pairings outright, which quietly
makes one player a spectator of everyone else's game. Same reasoning as the exchange
reminder in [occasion-reminders.md](occasion-reminders.md#a-secret-friend-exchange-reminds-each-member-not-the-organiser):
nobody is told who has not bought yet.

## The loop worth having

Joining a group is the strongest possible reason to build your own wishlist —
whoever drew you has nothing to go on until you do. The member page pushes
list-building before the draw. Without it Secret Santa degrades to "here is a
name, good luck", which is the version that already exists in every group chat.

## Attaching your list from the Secret Santa pages (2026-09-12)

`POST /santa/{group}/list` existed from the start, but the only button that called it sat on
the **list's** page ("Use this list", next to the group) — so the people who needed it, standing
on the group page reading "make your own list first", had to guess where to go. Three changes:

- **The create form asks for the list.** "Your wish list" is a select of the organiser's own
  lists, and `store()` sets it on the membership it creates for them. The organiser is a player
  too, and the form is the one moment they are certainly thinking about the group. The select
  is only rendered when there is a list to choose; an empty select with one "no list yet" option
  is a field that cannot be filled in.
- **The group page has the same select** in the member's own box, writing through the existing
  endpoint, so the two doors cannot admit different lists. "No list yet" posts a null, which the
  endpoint reads as a detach (`santa.list_detached`) rather than a validation failure. With no
  list at all, the box links to `/lists?new=mine` instead.
- **Only lists about yourself are offered, and only those are accepted.** A list *about*
  somebody else is research they must never see, and a group list is other people's money.
  `myLists()` filters to `kind = mine` on the current market; `ownsList()` is the one check both
  the form and the endpoint run, and a create with a foreign list is refused with 403 *before*
  the group is written, so a tampered form leaves nothing behind.

Also that day: the create form is full width with two fields to a row from `sm` (it was a
`max-w-lg` strip of five stacked short fields), the budget hint moved behind an info icon per
the site rule, and the hub ends with a link to the help topic at `/lists-help/santa`, under the
groups as My Lists does with its own help link.

The groups you are in are listed on **My Lists** since 2026-09-12 (they were a band at the foot
of the Gift Cove hub); see [list-surfaces.md](list-surfaces.md).

## Email

One per member, each naming exactly one pairing — the single channel through
which the game can be spoiled, which is why everything else is aggregate.

It carries no product data at all: the giftee's list is a link. That keeps the
Amazon rules out of the picture entirely (`Source::allowsEmail()`), and **a mail
with nothing to filter cannot be got wrong by a later edit** — the same reasoning
as [cove-subscriptions.md](cove-subscriptions.md).

Queued only after the draw transaction commits. Mail queued inside it would go
out even if the write rolled back, and a sent email cannot be unsent.

## Deleting a group

Only the organiser. A member who wants out is a different act with a different
consequence — the draw has to be repaired around them — and giving one person a
button that ends everyone else's exchange is not that.

Deletion takes the group and its members, and stops there:

- **Wishlists survive.** A member attached a list they already owned; the group
  borrowed it and does not get to take it. The FK is `nullOnDelete` on the
  member side for exactly this reason.
- **Claims survive.** Somebody said they would buy that, and may already have.
  Releasing the item would send a second person to the shops.

Nobody is emailed. There is no un-delete and no notification, so the confirm
prompt says which group it is by name, and says something stronger once the draw
has happened — at that point people are already shopping.

## Money

`budget_min` / `budget_max` are **integer cents** (invariant #7). v1 used
`DECIMAL(10,2)` here and integer cents everywhere else, which is exactly how a
rounding difference gets into a budget comparison.

## Files

- `app/Services/Gift/SecretSantaDraw.php`, `SantaRepair.php`, `DrawImpossible.php`
- `app/Models/SecretSantaGroup.php`, `SecretSantaMember.php`, `app/Enums/SantaStatus.php`
- `app/Http/Controllers/SecretSantaController.php`
- `app/Mail/SecretSantaAssignmentMail.php`, `resources/views/mail/santa-assignment.blade.php`
- `resources/js/Pages/Santa/Group.tsx`, `Join.tsx`, `Me.tsx`, `Index.tsx`
- `resources/js/Components/SantaBadge.tsx`
- `database/migrations/2026_08_16_000300_a_santa_member_can_leave.php`
- `database/migrations/2026_09_13_000100_a_secret_friend_invite_you_can_read_out_loud.php`
- `tests/Unit/SecretSantaDrawTest.php`, `SantaRepairTest.php`
- `tests/Feature/SecretSantaTest.php`, `SantaRepairFlowTest.php`

## Repairing the chain

Built 2026-08-16. Somebody drops out of a drawn group, or an organiser needs one pairing changed.

**Why not simply draw again.** Every member is holding an email naming one person, and a sent email
cannot be unsent. Most people never open the group page after that mail. A full re-draw silently
invalidates all of them, and the failure does not surface as an error — it surfaces weeks later as
several people having bought for the wrong person. So a repair changes **as few assignments as it
can**, and mails exactly the people whose assignment moved.

**The collapse.** An assignment set is a permutation. Remove **X**, who has a giver **G** and a
giftee **T**, and the hole closes with one write: `G → T`. One email, to G. T is told nothing — T's
*giver* changed, and T never knew who that was.

| Case | What happens |
|---|---|
| Group not drawn | mark removed, stop. No collapse, no email |
| Ordinary | `G → T`; one write, one email |
| G excludes T | re-draw **the cycle X was in**, minus X; everyone in that cycle is emailed |
| G === T (a 2-cycle) | whatever remains is re-drawn |
| Fewer than two would remain | refused — `SecretSantaDraw::assign()` already throws there, so the refusal is inherited rather than reimplemented |

Re-drawing the *cycle* rather than the group is why this stays cheap: a permutation is a set of
disjoint cycles and a removal only disturbs the one containing the leaver, so everybody outside it
keeps the person they were already told about.

**A redraw is a transposition, not a re-roll** — which the copy had already committed to before the
feature existed: `santa.redrawn` reads *"Redrawn. Both people have been emailed."* Swapping two
givers' giftees is also the only thing that *can* happen: giving one member somebody else's giftee
would leave that giftee with two givers and somebody with none.

`app/Services/Gift/SantaRepair.php` is pure — ids in, ids out, no database — for the same reason
`SecretSantaDraw` is. Both methods return **only the changed pairs**, so a caller cannot accidentally
rewrite the untouched members and re-mail the lot.

> **`notify()` had to change, and the bug it would have caused is worth recording.** It resolved each
> giftee from the collection it was *given*, which is fine for a draw (everybody) and silently wrong
> for a repair (two people out of twelve, whose giftees are almost certainly not among those two). It
> would have queued zero mails while the write succeeded — the repair looks done and one person is
> shopping for someone who has moved. Giftees now resolve from `allMembers()`.

### Soft removal, and deliberately not `SoftDeletes`

`removed_at` on the member, with a partial index. Two concrete reasons, both specific to this table:

- `assigned_member_id` is **encrypted text with no foreign key** — it cannot have one, because the
  value is ciphertext. A hard `DELETE` leaves whoever was assigned to the leaver pointing at an id
  that no longer resolves, and `mine()` null-coalesces, so their page quietly stops naming anybody
  with nothing in the logs.
- `SoftDeletes` installs a **global scope** that would rewrite every existing query on the model.
  The precedent here is the explicit pair: `SecretSantaGroup::members()` filters, `allMembers()`
  does not — the same split as `Wishlist::items()` / `allItems()`.

`SantaStatus` stays two-valued: it answers "what may happen next", and a group with somebody removed
is still simply Drawn.

## Still not built

**Year-on-year reuse** with a "don't repeat last year's pairing" exclusion. It needs last year's
pairings, and storing them as plain JSON would put the whole game in the clear and make the
encryption on `assigned_member_id` decorative — the exact defect this document records v1 having. It
waits for an encrypted history column, and members are asked to retype it by hand in the meantime
(the exclusions hint says "whoever you had last year").

## The draw asks first, and says why it is off (2026-09-06)

The draw emails everybody a name and nothing can unsend that. Every other consequential control
on the group page confirmed, and this one did not. It confirms now (`santa.draw_confirm`, with
the member count), and under two members the disabled button is accompanied by a sentence
saying so (`santa.draw_needs_two`) rather than a button that simply does nothing.

The group card on `/santa` reads ":count people" rather than a bare number, and no longer prints a
dangling separator when there is no exchange date (2026-09-06).

## The game around the draw (2026-11-12)

Owner, after asking how it could be "more easy to use and more addictive": "You can build all. And on
top, feature the secret santa on home". What was added, and the rule each piece keeps.

`app/Services/Gift/SantaGame.php` is the one place that reads members, writes assignments and sends
mail. The organiser's button, a draw that happens by itself and a late joiner all go through it.
`SecretSantaDraw` and `SantaRepair` stay pure.

### Easier

- **No account to start a group.** A visitor gives a name and an address on the create form and is
  signed in on the spot (`App\Services\Auth\InstantAccount`, the unconfirmed sign-in of
  [auth.md](auth.md)). An address that already has an account is told to sign in: typing it proves
  nothing. Hidden field, minimum time and five an hour per IP, as on the sign-in form.
- **Names to tap.** The join page shows who is in as chips; tapped names are the exclusions. The
  organiser sets couples on the group page by tapping two names (`POST /santa/{group}/exclusions`,
  symmetric, stored as addresses so a renamed member stays excluded).
- **A draw that happens by itself.** `draw_at` (a moment; `SantaGame::drawDue()` every five minutes)
  or `draw_when_count` (checked at each join). A scheduled draw that is impossible clears the moment
  and mails the organiser why, once.
- **Tips in a few taps.** `interests` (keys from `SantaGame::INTERESTS`) and one free line, `hints`,
  on the join page and the member's page. "Has something to go on" is now a list **or** tips
  (`SantaGame::hasSomethingToGoOn()`), which is what the group page and the progress count.
- **Late joiners.** Joining after the draw was a 403. `SantaRepair::insert()` picks one giver who has
  not marked "bought" and writes `G -> new`, `new -> T`: two mails, nobody else's name changes.
  Refused only when every giver has bought.
- **The invite preview** carries the group's name, day and budget (`PageMeta` on the join page; still
  `noindex`).

### More reasons to come back

- **The reveal.** The assignment mail no longer names anybody: it says a name is waiting, and the
  member's page turns a card (`revealed_at`). No page prints the name before that, the group page
  included. A changed assignment is a new card. A mail read over a shoulder gives nothing away.
- **Questions without a name.** `secret_santa_questions`: the giftee is plain, the asker is
  encrypted and hidden, because asker plus giftee is the pairing. Eight per Santa per group. The
  giftee is mailed the question; the asker is mailed the answer.
- **"Your Secret Friend looked at your list."** Counted once an hour at most, only after the card is
  turned; the first look is mailed.
- **Progress** on every page as a bar, and a Monday mail (`SantaGame::sendProgress()`) only to
  members with something left to do: an unanswered question, no tips, an unturned card, nothing
  bought. Aggregates only, as before.
- **Ideas within budget**: searches from the giftee's interests and the group theme, capped at the
  budget (`/search?q=…&max=…`). Links, not products, so no price is printed here.
- **Guess who had you.** From the exchange day: one guess, then the answer, then a thank-you that is
  mailed to the Santa. The group page shows how many guessed right, never who.
- **The same group next year.** `SantaGame::again()` copies the group and its members; only the
  organiser counts as in, the others get a mail and are in by pressing "I'm in" on their page (a
  button, not the page view: mail scanners open links). Whoever does not
  sits the draw out. The draw avoids last year's pairing when the members' own rules allow it.
  `SantaGame::sendYearly()` mails last season's organisers on 3 November.
- **A countdown** to the draw, then to the exchange.

Members can turn the friendly mails off (`muted_at`): the link in every such mail lands on the foot
of their page, where the button is. A button rather than a GET, because mail scanners open links. The assignment mail is not one of them.

### On the homepage

A band under the three ways in, linking to `/santa?new=1`, which opens the create form.

### Not built, and worth knowing

- The help topic at `/lists-help/santa` was rewritten the same day to cover all of the above (four languages); its screenshot is still the old start page.
- "Ideas within budget" are searches, not picked products.
- A member without an account still cannot attach a wish list (that needs to own one); tips are
  their way of giving the Santa something.
- Files: `app/Services/Gift/SantaGame.php`, `app/Services/Auth/InstantAccount.php`,
  `app/Models/SecretSantaQuestion.php`, `app/Mail/SantaNoteMail.php`,
  `resources/js/Components/SantaGame.tsx`, `tests/Feature/SantaGameTest.php`, migration
  `2026_11_12_000100_secret_friend_becomes_a_game.php`.

## The start page and the group page, rebuilt (2026-11-12, evening)

Owner, the same evening: "The secret santa page looks very unclear. Also, add a way to add
participants manually if you are logged in (name, email)".

**The start page** (`Pages/Santa/Index.tsx`) was a title, a button, and under it an open form of
seven fields ending in the same button again, with nothing saying what happens next. Now: your
groups first when you have any (with "drawn" or "not drawn yet"), then three numbered steps, then one
form that asks for the group's name (and a name and address from a visitor without an account).
Budget, date, theme, list and the automatic draw sit behind "more options": all optional and all
changeable on the group page.

**The group page** (`Pages/Santa/Group.tsx`) had six unlabelled boxes in a column. It is now "for
you" (the way to your own page, your list) and then, for the organiser before the draw, three
numbered steps that mirror the start page: invite people, who is in, draw the names. Each member
row says what that person still owes the group as a small label (tips ready or not, bought), never
who drew whom. Deleting the group is a small link at the foot.

**Adding somebody by hand**: `POST /santa/{group}/members` (`addMember`), organiser only and behind
`auth`. A name and an address; the person is in at once and is mailed their own page
(`SantaNoteMail`, kind `added`). After the draw the same form slots them into the chain as a late
joiner. An address already in the group is refused; one that was removed earlier comes back as the
same row. Forty an hour per group, because this is a form that mails an address somebody else typed.

**Third pass, same evening** ("Looks boring now. Make it look simpler"): fewer things rather than fewer colours. The start page is one screen, what it is on the left and the form (the one tinted block, one full-width red button) on the right. The group page is two things, the people and the draw: the "add somebody" row is the last row of the people card, the invite link sits under it, and my list, couples, the automatic draw and deleting are lines that open instead of boxes.

**Fourth pass** ("But nicely styled"): the homepage's own vocabulary rather than a new one. Both pages open on the orange band with the wrapped present; the start form and "for you" are white cards on it; the three steps are the white cards the homepage uses for its ways in; the draw is the orange call-to-action card with the red button.

**Tips on the group page** (owner, later that evening: "Remove the page for tips. Put it in the section below: je verlanglijst / tips"). Before the draw a signed-in member no longer has a row leading to a page of their own: that page was only a place to give tips. The tips form (`HintsForm`, `bare`) sits under "Je verlanglijst / tips" on the group page, next to the list picker. The row comes back once there is a card to turn. The member page itself stays: it is the only page a member without an account has, and after the draw it is where the game is played.

2026-11-14 (owner): the form that starts a group has a heading above its card, "Nieuwe groep"
(`santa.hub.new_group`, in all four languages), the way the list of groups has "Je groepen".

## A group nobody has drawn in yet can always be shared (2026-11-20)

Owner: "when i create a secret friend list without date, i dont get a way to share the list or add
people to the list". The group in question had today as its exchange day. The invite link and the
"add somebody" row were both shown on `! exchangePassed()`, and that is true from midnight on the
exchange day, so the page opened with no way to get anybody in, before any name was drawn.

`SecretSantaGroup::takesNewMembers()` now decides both, and the page reads `group.takesNewMembers`:
always before the draw, whatever the date; after the draw, until the exchange day, as before.
`exchangePassed()` keeps its one meaning (guessing who had you opens on the day).

Not solved here: a group's day cannot be changed after it is made, so a wrong day stays wrong. And
both forms that start a group were checked: neither sends a day by itself when the field is left
alone (they send none), so the day on that group was put in the field somehow. A phone's date
picker fills in today when it is opened and closed, which is the likely way.

## The start page (2026-12-29)

The capitals line above the title, the wrapped present and the three numbered cards are gone. Beside the form (under it on a phone) stands a white card (a dark table for an evening; owner: not right) with three folded slips (`SantaSlips`). Open one and you see one name while the others stay shut, which is the rule of the game. It is a demo with made-up names; nothing is stored. The three steps stand under it as plain lines, with the link to the help page. After one slip the other two stay shut, as in the real draw.
