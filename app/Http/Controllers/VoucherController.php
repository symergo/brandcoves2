<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VoucherStatus;
use App\Mail\VoucherLinksMail;
use App\Models\Voucher;
use App\Services\Seo\PageMeta;
use App\Services\Seo\SocialCard;
use App\Services\Vouchers\LinkSafety;
use App\Services\Vouchers\VoucherBook;
use App\Services\Vouchers\VoucherClock;
use App\Services\Vouchers\VoucherRefused;
use App\Services\Vouchers\WrappedLink;
use App\Support\CurrentMarket;
use App\Support\Owner;
use Carbon\CarbonImmutable;
use Closure;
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
    public function __construct(private readonly VoucherBook $book, private readonly LinkSafety $safety) {}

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
        $mine = $owner->scope(Voucher::query())
            ->where('market', $current->value())
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Voucher $v) => [
                'to' => $v->to_name,
                // A wrapped link without a line says where it goes; the giver wrapped it.
                'promise' => $v->isLink() && $v->promise === '' ? WrappedLink::host((string) $v->link) : $v->promise,
                'status' => $v->status->value,
                'url' => $current->url('vouchers/g/'.$v->giver_key),
            ]);

        return Inertia::render('Vouchers/Index', [
            'mine' => $mine,
            'makeUrl' => $current->url('vouchers/new'),
        ]);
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

        [, $key] = $this->book->make($market, $owner, [
            'to_name' => trim($validated['to_name']),
            'from_name' => trim($validated['from_name']),
            'promise' => trim((string) ($validated['promise'] ?? '')),
            'note' => isset($validated['note']) ? trim($validated['note']) : null,
            'until' => $validated['until'] ?? null,
            'design' => $validated['design'] ?? 'ticket',
            ...($link === null ? [] : ['link' => $link]),
        ]);

        return redirect($current->url('vouchers/g/'.$key))->with('success', __('site.vouchers.giver.made'));
    }

    /** The receiver's page. Reading it changes nothing. */
    public function show(string $market, string $token, CurrentMarket $current, PageMeta $meta): Response
    {
        $voucher = $this->book->expireIfDue($this->byToken($token, $current));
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
                'make' => $current->url('vouchers/new'),
            ],
            'today' => VoucherClock::today($current->get()),
        ]);
    }

    public function open(string $market, string $token, CurrentMarket $current): RedirectResponse
    {
        return $this->act(fn () => $this->book->open($this->byToken($token, $current)));
    }

    public function redeem(Request $request, string $market, string $token, CurrentMarket $current): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.VoucherClock::today($current->get())],
        ]);

        $voucher = $this->byToken($token, $current);

        return $this->act(
            fn () => $this->book->redeem($voucher, $validated['date'] ?? null),
            __('site.vouchers.receiver.redeemed', ['name' => $voucher->from_name]),
        );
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
    public function giver(string $market, string $key, CurrentMarket $current, PageMeta $meta): Response
    {
        $voucher = $this->book->expireIfDue($this->byKey($key, $current));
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
            ],
            'today' => VoucherClock::today($current->get()),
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
     * Both links to the giver's own address, so they can find them again on
     * another device. The address is used for this one mail and not stored.
     */
    public function mail(Request $request, string $market, string $key, CurrentMarket $current): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);
        $voucher = $this->byKey($key, $current);

        Mail::to($validated['email'])->send(new VoucherLinksMail(
            toName: $voucher->to_name,
            giverUrl: url($current->url('vouchers/g/'.$key)),
            receiverUrl: url($current->url('vouchers/v/'.$voucher->token)),
            language: $current->get()->language(),
        ));

        return back()->with('success', __('site.vouchers.giver.mailed'));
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
            // Short, lowercase, for the ticket's corner; phase 3 makes it a
            // code that can be typed in from paper.
            'code' => substr($v->token, 0, 6),
        ];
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

    private function byToken(string $token, CurrentMarket $current): Voucher
    {
        return Voucher::query()->where('token', $token)->where('market', $current->value())->firstOrFail();
    }

    private function byKey(string $key, CurrentMarket $current): Voucher
    {
        return Voucher::query()->where('giver_key_hash', hash('sha256', $key))->where('market', $current->value())->firstOrFail();
    }
}
