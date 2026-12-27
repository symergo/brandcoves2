<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VoucherStatus;
use App\Models\Voucher;
use App\Models\VoucherFollower;
use App\Services\Auth\EmailSignIn;
use App\Services\Seo\PageMeta;
use App\Services\Seo\SocialCard;
use App\Services\Vouchers\LinkSafety;
use App\Services\Vouchers\VoucherBook;
use App\Services\Vouchers\VoucherClock;
use App\Services\Vouchers\VoucherNotifier;
use App\Services\Vouchers\VoucherRefused;
use App\Services\Vouchers\WrappedLink;
use App\Support\CurrentMarket;
use App\Support\Owner;
use App\Support\ShareCode;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Vouchers: a promise one person makes another, sent as a link.
 * See docs/features/vouchers.md.
 *
 * Two links, two people, no accounts:
 * - `/vouchers/v/{token}` is the receiver's. Opening it changes nothing (link
 *   previews and mail scanners open every link); tearing the stub off is a POST.
 * - `/vouchers/g/{key}` is the giver's, with their controls. The same browser
 *   or account also finds it in "my vouchers" on /vouchers.
 *
 * Every page is noindex: a voucher is between two people.
 */
class VoucherController extends Controller
{
    public function __construct(
        private readonly VoucherBook $book,
        private readonly LinkSafety $safety,
        private readonly VoucherNotifier $notifier,
        private readonly EmailSignIn $emailSignIn,
    ) {}

    /** The landing page: what this is, a button to make one, and your own. */
    public function index(Request $request, CurrentMarket $current, PageMeta $meta): Response
    {
        $meta->set(
            title: __('site.vouchers.meta_title'),
            description: __('site.vouchers.meta_description'),
            image: $this->card($current),
            robots: 'noindex, nofollow',
        );

        $owner = Owner::fromRequest($request);

        return Inertia::render('Vouchers/Index', [
            // How many the visitor has, for the "my vouchers" button.
            'mineCount' => $this->sentQuery($owner)->count() + $this->receivedQuery($owner)->count(),
            'mineUrl' => $current->url('vouchers/mine'),
            'makeUrl' => $current->url('vouchers/new'),
        ]);
    }

    /**
     * "Mijn bonnen": what this browser or account gave and received. A guest
     * sees this browser's; signing in (the site's own sign-in) adds what the
     * account made, opened, or took in with the "Add to my vouchers" button
     * of a voucher mail. Never by a typed address alone (owner, 2026-12-26):
     * anybody can type anybody's address.
     */
    public function mine(Request $request, CurrentMarket $current, PageMeta $meta): Response
    {
        $meta->set(title: __('site.vouchers.mine.title'), robots: 'noindex, nofollow');
        $owner = Owner::fromRequest($request);

        $sent = $this->sentQuery($owner)->latest()->limit(100)->get()->map(fn (Voucher $v) => [
            'name' => $v->to_name,
            // A wrapped link without a line says where it goes; the giver wrapped it.
            'line' => $v->isLink() && $v->promise === '' ? WrappedLink::host((string) $v->link) : $v->promise,
            'status' => $v->status->value,
            'design' => $v->design,
            'url' => $current->url('vouchers/g/'.$v->giver_key),
        ]);

        $received = $this->receivedQuery($owner)->latest()->limit(100)->get()->map(fn (Voucher $v) => [
            'name' => $v->from_name,
            // Not yet opened: the surprise stays sealed here too.
            'line' => $v->opened_at === null ? '' : ($v->isLink() && $v->promise === '' ? WrappedLink::host((string) $v->link) : $v->promise),
            'status' => $v->status->value,
            'design' => $v->design,
            'url' => $current->url('vouchers/v/'.$v->token),
        ]);

        return Inertia::render('Vouchers/Mine', [
            'sent' => $sent,
            'received' => $received,
            'signedIn' => $owner->isSignedIn(),
            'email' => $request->user()?->email,
            'signInUrl' => $current->url('vouchers/sign-in'),
            'makeUrl' => $current->url('vouchers/new'),
        ]);
    }

    /** Behind the site's sign-in: back to "my vouchers" once signed in. */
    public function signIn(CurrentMarket $current): RedirectResponse
    {
        return redirect($current->url('vouchers/mine'));
    }

    /** @return Builder<Voucher> */
    private function sentQuery(Owner $owner): Builder
    {
        return $owner->scope(Voucher::query());
    }

    /** @return Builder<Voucher> */
    private function receivedQuery(Owner $owner): Builder
    {
        return Voucher::query()
            ->where(fn (Builder $q) => $owner->scope($q, 'receiver_user_id', 'receiver_anon_id'))
            ->where('status', '!=', 'withdrawn');
    }

    /** The maker. `?to=&from=` fill the names in, for "Return the favour". */
    public function create(Request $request, CurrentMarket $current, PageMeta $meta): Response
    {
        $meta->set(title: __('site.vouchers.make.title'), description: __('site.vouchers.meta_description'), image: $this->card($current), robots: 'noindex, nofollow');

        $today = VoucherClock::today($current->get());

        return Inertia::render('Vouchers/Make', [
            'storeUrl' => $current->url('vouchers'),
            'today' => $today,
            'lastDay' => CarbonImmutable::parse($today)->addDays((int) config('giftcoves.vouchers.max_days'))->format('Y-m-d'),
            'prefill' => [
                'to' => mb_substr(trim((string) $request->query('to', '')), 0, 40),
                'from' => mb_substr(trim((string) $request->query('from', '')), 0, 40),
                // ?wrap=1 opens the maker on "wrap a link".
                'kind' => $request->query('wrap') === '1' ? 'link' : 'promise',
            ],
            // Signed in: no field, the account's address gets the mail.
            'accountEmail' => $request->user()?->email,
        ]);
    }

    public function store(Request $request, CurrentMarket $current): RedirectResponse
    {
        $market = $current->get();
        $today = VoucherClock::today($market);
        $lastDay = CarbonImmutable::parse($today)->addDays((int) config('giftcoves.vouchers.max_days'))->format('Y-m-d');
        // Links are not allowed in the texts: a voucher with a link in it is
        // how a "you won a gift card" phishing message would look. Wrapping a
        // link is its own kind of voucher (Wrap Anything, a later phase), with
        // its own checks.
        $noLinks = 'not_regex:~https?://|www\.|\b[a-z0-9-]+\.(?:com|net|org|be|nl|fr|es|io|ly|co)\b~i';

        $wrap = $request->input('kind') === 'link';

        $validated = $request->validate([
            'to_name' => ['required', 'string', 'max:40', $noLinks],
            'from_name' => ['required', 'string', 'max:40', $noLinks],
            // With a wrapped link the line is optional: "Twee tickets voor
            // Bazart" is nice, the link alone is the gift.
            'promise' => [$wrap ? 'nullable' : 'required', 'string', 'max:200', $noLinks],
            'note' => ['nullable', 'string', 'max:300', $noLinks],
            // A wrapped link has no end date: the link has its own.
            'until' => $wrap ? ['prohibited'] : ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$today, 'before_or_equal:'.$lastDay],
            'link' => $wrap ? ['required', 'string', 'max:'.WrappedLink::MAX_LENGTH] : ['prohibited'],
            // How it is wrapped, and so how it is opened. Left out = the ticket.
            'design' => ['nullable', Rule::in(Voucher::DESIGNS)],
            // Optional: updates about this voucher. Typing it in (or ticking
            // the box, signed in) is the consent, for this voucher only.
            'email' => ['nullable', 'email:rfc', 'max:190'],
        ], [
            'not_regex' => __('site.vouchers.make.no_links'),
            'until.after_or_equal' => __('site.vouchers.make.until_past'),
            'until.before_or_equal' => __('site.vouchers.make.until_far'),
        ]);

        $link = null;
        if ($wrap) {
            $link = WrappedLink::clean($validated['link']);
            if ($link === null) {
                return back()->withErrors(['link' => __('site.vouchers.make.link_invalid')])->withInput();
            }
            if ($this->safety->isUnsafe($link)) {
                return back()->withErrors(['link' => __('site.vouchers.make.link_unsafe')])->withInput();
            }
        }

        $owner = Owner::fromRequest($request);

        // A generous person makes a few; a script makes hundreds. The route's
        // throttle stops bursts, this stops a slow day-long run per browser.
        if ($owner->exists()) {
            $today = $owner->scope(Voucher::query())->where('created_at', '>=', now()->subDay())->count();
            if ($today >= (int) config('giftcoves.vouchers.per_owner_per_day')) {
                return back()->with('error', __('site.vouchers.make.too_many'));
            }
        }

        [$voucher, $key] = $this->book->make($market, $owner, [
            'to_name' => trim($validated['to_name']),
            'from_name' => trim($validated['from_name']),
            'promise' => trim((string) ($validated['promise'] ?? '')),
            'note' => isset($validated['note']) ? trim($validated['note']) : null,
            'until' => $validated['until'] ?? null,
            'design' => $validated['design'] ?? 'ticket',
            ...($link === null ? [] : ['link' => $link]),
        ]);

        if ($request->user() !== null) {
            // Signed in: the address is known, so it is not asked (owner,
            // 2026-12-26: "Dont ask for email if logged in").
            $this->followAsAccount($request, $voucher, 'giver');
            $message = 'site.vouchers.giver.made_following';
        } elseif (filled($validated['email'] ?? null)) {
            $message = match ($this->followByEmail($request, $voucher, 'giver', (string) $validated['email'])) {
                'new' => 'site.vouchers.giver.made_signed_in',
                'existing' => 'site.vouchers.giver.made_existing',
                default => 'site.vouchers.giver.made_following',
            };
        } else {
            $message = 'site.vouchers.giver.made';
        }

        return redirect($current->url('vouchers/g/'.$key))->with('success', __($message));
    }

    /** The receiver's page. Reading it changes nothing. */
    public function show(Request $request, string $market, string $token, CurrentMarket $current, PageMeta $meta): Response
    {
        $voucher = $this->book->expireIfDue($this->byToken($token, $current));
        // Signed in: the voucher joins this account's "Mijn bonnen".
        if ($request->user() !== null) {
            $this->book->addToAccount($voucher, $request->user(), 'receiver');
            // Back from "Keep it with Google": what they pressed was "keep it".
            if ($request->session()->pull('vouchers.keep') === $voucher->getKey()) {
                $this->followAsAccount($request, $voucher, 'receiver');
            }
        }
        // What WhatsApp shows when the giver sends this link: who it is from,
        // the closed ticket, and nothing of the promise (the surprise).
        $meta->set(
            title: __('site.vouchers.receiver.meta_title', ['name' => $voucher->from_name]),
            description: __('site.vouchers.receiver.meta_description'),
            image: $this->card($current),
            robots: 'noindex, nofollow',
        );

        $base = $current->url('vouchers/v/'.$token);

        return Inertia::render('Vouchers/Show', [
            'voucher' => $this->present($voucher, receiver: true),
            'side' => 'receiver',
            'urls' => [
                'open' => $base.'/open',
                'redeem' => $base.'/redeem',
                'done' => $base.'/done',
                'report' => $base.'/report',
                'follow' => $base.'/follow',
                'google' => $base.'/google',
                'make' => $current->url('vouchers/new'),
                'mine' => $current->url('vouchers/mine'),
            ],
            'today' => VoucherClock::today($current->get()),
            'accountEmail' => $request->user()?->email,
            'following' => $this->accountFollows($request, $voucher, 'receiver'),
        ]);
    }

    public function open(Request $request, string $market, string $token, CurrentMarket $current): RedirectResponse
    {
        $voucher = $this->byToken($token, $current);
        $response = $this->act(fn () => $this->book->open($voucher, Owner::fromRequest($request)));

        // Signed in: opening it is reason enough to hear the day; the
        // address is known, so it is not asked.
        if ($request->user() !== null) {
            $this->followAsAccount($request, $voucher->fresh(), 'receiver');
        }

        return $response;
    }

    /**
     * "Keep it with Google" on the opened voucher: the site's own Google
     * sign-in, and back here, where show() follows it with the account.
     */
    public function keepWithGoogle(Request $request, string $market, string $token, CurrentMarket $current): RedirectResponse
    {
        $voucher = $this->byToken($token, $current);
        abort_if(blank(config('services.google.client_id')) || $voucher->opened_at === null, 404);

        $request->session()->put('vouchers.keep', $voucher->getKey());
        redirect()->setIntendedUrl($current->url('vouchers/v/'.$token));

        return redirect($current->url('auth/google'));
    }

    /** The receiver asks for mail about this voucher (after opening it). */
    public function receiverFollow(Request $request, string $market, string $token, CurrentMarket $current): RedirectResponse
    {
        $voucher = $this->byToken($token, $current);
        if ($voucher->opened_at === null || $voucher->status === VoucherStatus::Withdrawn) {
            return back();
        }

        return $this->followFrom($request, $voucher, 'receiver');
    }

    /** "No more mail about this voucher", from the signed link in every voucher mail. */
    public function stop(Request $request, string $market, string $follower, CurrentMarket $current): RedirectResponse
    {
        VoucherFollower::query()->whereKey((int) $follower)->delete();

        return redirect($current->url('vouchers'))->with('success', __('site.vouchers.activity.stopped'));
    }

    /**
     * "Add to my vouchers", from the first voucher mail: a page with one
     * button. Opening the link changes nothing, because mail scanners open
     * every link; pressing the button proves the address.
     */
    public function claim(Request $request, string $market, string $follower, CurrentMarket $current, PageMeta $meta): Response
    {
        $row = VoucherFollower::query()->with('voucher')->find((int) $follower);
        $usable = $row !== null && $row->claimed_at === null && $row->voucher !== null;
        $meta->set(title: __($usable && $row->side === 'receiver' ? 'site.vouchers.claim.title_receiver' : 'site.vouchers.claim.title'), robots: 'noindex, nofollow');

        return Inertia::render('Vouchers/Claim', [
            'usable' => $usable,
            'side' => $usable ? $row->side : null,
            // The other person's name: "je bon voor Lena" / "je bon van Sam".
            'name' => $usable ? ($row->side === 'giver' ? $row->voucher->to_name : $row->voucher->from_name) : null,
            'confirmUrl' => $request->fullUrl(),
            'signInUrl' => $current->url('vouchers/sign-in'),
        ]);
    }

    /**
     * The button: signs in with the address the mail went to (proven: whoever
     * pressed it has the mailbox), on this device, and puts the voucher on
     * that account. One use.
     */
    public function claimConfirm(Request $request, string $market, string $follower, CurrentMarket $current): RedirectResponse
    {
        $row = VoucherFollower::query()->with('voucher')->find((int) $follower);
        $used = fn () => redirect($current->url('vouchers/mine'))->with('error', __('site.vouchers.claim.used'));

        if ($row === null || $row->voucher === null) {
            return $used();
        }
        // The update is the lock: of two presses at once, one wins.
        if (VoucherFollower::query()->whereKey($row->getKey())->whereNull('claimed_at')->update(['claimed_at' => now()]) === 0) {
            return $used();
        }

        $voucher = $row->voucher;
        $user = $this->emailSignIn->signIn($request, (string) $row->email, $row->side === 'giver' ? $voucher->from_name : $voucher->to_name, $voucher->market->value);
        if ($user === null) {
            return $used();
        }
        $this->book->addToAccount($voucher, $user, $row->side);

        $path = $row->side === 'giver' ? 'vouchers/g/'.$voucher->giver_key : 'vouchers/v/'.$voucher->token;

        return redirect($current->url($path))->with('success', __('site.vouchers.claim.done'));
    }

    public function redeem(Request $request, string $market, string $token, CurrentMarket $current): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.VoucherClock::today($current->get())],
        ]);

        $voucher = $this->byToken($token, $current);

        $response = $this->act(
            fn () => $this->book->redeem($voucher, $validated['date'] ?? null),
            __('site.vouchers.receiver.redeemed', ['name' => $voucher->from_name]),
        );

        if ($request->user() !== null) {
            $this->followAsAccount($request, $voucher->fresh(), 'receiver');
        }

        return $response;
    }

    public function receiverDone(string $market, string $token, CurrentMarket $current): RedirectResponse
    {
        return $this->act(fn () => $this->book->fulfil($this->byToken($token, $current), 'receiver'));
    }

    public function report(string $market, string $token, CurrentMarket $current): RedirectResponse
    {
        $this->book->report($this->byToken($token, $current));

        return back()->with('status', __('site.vouchers.receiver.reported'));
    }

    /** The giver's page: the ticket, the receiver's link to send, and their controls. */
    public function giver(Request $request, string $market, string $key, CurrentMarket $current, PageMeta $meta): Response
    {
        $voucher = $this->book->expireIfDue($this->byKey($key, $current));
        if ($request->user() !== null) {
            $this->book->addToAccount($voucher, $request->user(), 'giver');
        }
        $meta->set(title: __('site.vouchers.giver.meta_title', ['name' => $voucher->to_name]), image: $this->card($current), robots: 'noindex, nofollow');

        $base = $current->url('vouchers/g/'.$key);

        return Inertia::render('Vouchers/Show', [
            'voucher' => $this->present($voucher),
            'side' => 'giver',
            'receiverUrl' => url($current->url('vouchers/v/'.$voucher->token)),
            'urls' => [
                'agree' => $base.'/agree',
                'done' => $base.'/done',
                'withdraw' => $base.'/withdraw',
                'mail' => $base.'/mail',
                'make' => $current->url('vouchers/new'),
                'index' => $current->url('vouchers'),
                'mine' => $current->url('vouchers/mine'),
            ],
            'today' => VoucherClock::today($current->get()),
            'accountEmail' => $request->user()?->email,
            'following' => $this->accountFollows($request, $voucher, 'giver'),
        ]);
    }

    public function agree(Request $request, string $market, string $key, CurrentMarket $current): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.VoucherClock::today($current->get())],
        ]);

        return $this->act(fn () => $this->book->agree($this->byKey($key, $current), $validated['date']));
    }

    public function giverDone(string $market, string $key, CurrentMarket $current): RedirectResponse
    {
        return $this->act(fn () => $this->book->fulfil($this->byKey($key, $current), 'giver'));
    }

    public function withdraw(string $market, string $key, CurrentMarket $current): RedirectResponse
    {
        return $this->act(fn () => $this->book->withdraw($this->byKey($key, $current)), __('site.vouchers.giver.withdrawn'));
    }

    /**
     * The giver asks for mail about this voucher: the links now (to find it
     * again on another device), then a note when something happens. Since
     * 2026-12-26 the address is kept for that, encrypted, until they
     * unsubscribe or the voucher goes.
     */
    public function mail(Request $request, string $market, string $key, CurrentMarket $current): RedirectResponse
    {
        return $this->followFrom($request, $this->byKey($key, $current), 'giver');
    }

    private function followFrom(Request $request, Voucher $voucher, string $side): RedirectResponse
    {
        // Signed in: one button, the account's address (it is not asked).
        if ($request->user() !== null) {
            return $this->followAsAccount($request, $voucher, $side)
                ? back()->with('success', __('site.vouchers.activity.following_flash'))
                : back()->with('error', __('site.vouchers.activity.full'));
        }

        $validated = $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);

        return match ($this->followByEmail($request, $voucher, $side, $validated['email'])) {
            'full' => back()->with('error', __('site.vouchers.activity.full')),
            'new' => back()->with('success', __('site.vouchers.activity.following_signed_in')),
            'existing' => back()->with('success', __('site.vouchers.activity.following_existing')),
            default => back()->with('success', __('site.vouchers.activity.following_flash')),
        };
    }

    /**
     * Signed in: mail about this side goes to the account's address, without
     * asking for it (owner, 2026-12-26: "Dont ask for email if logged in").
     * Not for the giver trying their own receiver link, and not for a
     * wrapped link's receiver (nothing more happens to it). False when the
     * side is full.
     */
    private function followAsAccount(Request $request, Voucher $voucher, string $side): bool
    {
        $user = $request->user();
        if ($user === null || blank($user->email) || $this->accountFollows($request, $voucher, $side)) {
            return true;
        }
        if ($side === 'receiver' && ($voucher->isLink() || $voucher->opened_at === null || $this->book->isGiver($voucher, $user))) {
            return true;
        }

        $this->book->addToAccount($voucher, $user, $side);
        if (! $this->notifier->follow($voucher, $side, (string) $user->email)) {
            return false;
        }
        $this->book->recordFollow($voucher, $side);
        $this->rememberFollow($request, $voucher, $side);

        return true;
    }

    /**
     * A guest typed their address: sign them in by it first (see
     * signInByEmail), then follow, so the first mail knows whether the
     * voucher is on the account already. 'new', 'existing' or 'full'.
     */
    private function followByEmail(Request $request, Voucher $voucher, string $side, string $email): string
    {
        $result = $this->signInByEmail($request, $voucher, $side, $email, $side === 'giver' ? $voucher->from_name : $voucher->to_name);

        if (! $this->notifier->follow($voucher, $side, $email)) {
            return 'full';
        }
        $this->book->recordFollow($voucher, $side);
        $this->rememberFollow($request, $voucher, $side);

        return $result;
    }

    /**
     * A guest who types their address on a voucher is signed in with it
     * (owner, 2026-12-26: "When entering an email on a voucher, log the
     * person in"), by the site's own rule for a typed address
     * (docs/features/auth.md, "Unconfirmed accounts"):
     *
     * - an address with no account yet gets one at once, unconfirmed, and the
     *   voucher goes on its Mijn bonnen. Pressing a sign-in link later
     *   confirms it, as everywhere on the site;
     * - an address that already has an account is NOT signed in and the
     *   voucher is NOT put on it: typing somebody's address must never open
     *   their account or fill their list. The first mail carries the "Add to
     *   my vouchers" button for that (claim()), the proof on any device.
     *
     * 'new' when this request signed somebody in, else 'existing'.
     */
    private function signInByEmail(Request $request, Voucher $voucher, string $side, string $email, ?string $name): string
    {
        $user = $this->emailSignIn->signIn($request, $email, $name, $voucher->market->value, proven: false);

        if ($user === null) {
            return 'existing';
        }

        // The voucher this browser made or opened as a guest moved across
        // with the merge; this covers the side typed just now as well.
        $this->book->addToAccount($voucher->fresh(), $user, $side);

        return 'new';
    }

    /**
     * This browser just asked for mail about this side of the voucher, so its
     * page says so instead of offering the form again. In the session, not in
     * the voucher: whoever else has the link must not learn that mail goes out.
     */
    private function rememberFollow(Request $request, Voucher $voucher, string $side): void
    {
        $request->session()->push('vouchers.following', $side.':'.$voucher->getKey());
    }

    /** Whether the signed-in account's address gets mail about this side of the voucher. */
    private function accountFollows(Request $request, Voucher $voucher, string $side): bool
    {
        if (in_array($side.':'.$voucher->getKey(), (array) $request->session()->get('vouchers.following', []), true)) {
            return true;
        }

        $email = $request->user()?->email;

        return $email !== null && VoucherFollower::query()
            ->where('voucher_id', $voucher->getKey())->where('side', $side)
            ->where('email_hash', VoucherFollower::hashEmail($email))->exists();
    }

    /** @return array<string, mixed> */
    private function present(Voucher $v, bool $receiver = false): array
    {
        // The receiver's page before the tear carries only what the closed
        // ticket shows: the promise and the note stay out of the page source
        // too, so nobody spoils the surprise with "view source".
        $sealed = $receiver && $v->opened_at === null;

        return [
            'kind' => $v->kind,
            ...$this->presentLink($v, $receiver),
            'to' => $v->to_name,
            'from' => $v->from_name,
            'promise' => $sealed ? '' : $v->promise,
            'note' => $sealed ? null : $v->note,
            'theme' => $v->theme,
            'design' => $v->design,
            'status' => $v->status->value,
            'until' => $v->expires_at === null ? null : VoucherClock::lastDay(CarbonImmutable::instance($v->expires_at), $v->market),
            'proposedDate' => $v->proposed_date?->format('Y-m-d'),
            'agreedDate' => $v->agreed_date?->format('Y-m-d'),
            'fulfilledAt' => $v->fulfilled_at?->toIso8601String(),
            'fulfilledBy' => $v->fulfilled_by,
            // Short, lowercase, for the ticket's corner. Made from the token
            // with a keyed hash, not cut from it: since the token is 12
            // symbols, its first 6 on a screenshot of the ticket would give
            // away half the link (2026-12-26).
            'code' => self::ticketCode($v->token),
        ];
    }

    /** Six symbols of the ShareCode alphabet from a keyed hash of the token. */
    private static function ticketCode(string $token): string
    {
        $bytes = hash_hmac('sha256', 'ticket:'.$token, (string) config('app.key'), true);
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= ShareCode::ALPHABET[ord($bytes[$i]) % 32];
        }

        return $code;
    }

    /** Run a move; a refused one (a status that moved on) becomes a message, not an error page. */
    /**
     * The wrapped link, for the page. The receiver gets it only once the
     * ticket is torn open (and never on a withdrawn one), so reading the
     * page source before the tear spoils nothing. Before it is shown it is
     * looked up again: a link that turned bad since it was wrapped is held
     * back and the voucher marked for a person to look at.
     *
     * @return array{link: ?string, host: ?string, linkBlocked: bool}
     */
    private function presentLink(Voucher $v, bool $receiver): array
    {
        if (! $v->isLink() || $v->link === null) {
            return ['link' => null, 'host' => null, 'linkBlocked' => false];
        }

        $visible = ! $receiver || ($v->opened_at !== null && $v->status !== VoucherStatus::Withdrawn);

        if (! $visible) {
            return ['link' => null, 'host' => null, 'linkBlocked' => false];
        }

        if ($receiver && $this->safety->isUnsafe($v->link)) {
            if ($v->reported_at === null) {
                $this->book->report($v);
            }

            return ['link' => null, 'host' => null, 'linkBlocked' => true];
        }

        return ['link' => $v->link, 'host' => WrappedLink::host($v->link), 'linkBlocked' => false];
    }

    /**
     * The share card for voucher pages: the closed ticket, "for you", in the
     * market's language (public/cards, drawn by scripts/voucher-cards.py).
     * One image for every voucher, so the voucher's own link never appears in
     * an image address.
     */
    private function card(CurrentMarket $current): string
    {
        return SocialCard::versioned(url('cards/voucher-'.$current->get()->language().'.png'));
    }

    private function act(Closure $move, ?string $success = null): RedirectResponse
    {
        try {
            $move();
        } catch (VoucherRefused $e) {
            return back()->with('error', __('site.vouchers.refused.'.$e->from->value));
        }

        return $success === null ? back() : back()->with('success', $success);
    }

    /*
     * Found by its secret alone, in any voucher market: the language switch
     * shows the same voucher in another language (owner, 2026-12-26). The
     * voucher keeps its own market for its mails and its time zone. The
     * 160-bit token is the protection, not the market in the address.
     */
    private function byToken(string $token, CurrentMarket $current): Voucher
    {
        return Voucher::query()->where('token', $token)->firstOrFail();
    }

    private function byKey(string $key, CurrentMarket $current): Voucher
    {
        return Voucher::query()->where('giver_key_hash', hash('sha256', $key))->firstOrFail();
    }
}
