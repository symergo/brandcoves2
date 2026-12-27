<?php

declare(strict_types=1);

namespace App\Services\Vouchers;

use App\Enums\VoucherStatus;
use App\Mail\VoucherActivityMail;
use App\Mail\VoucherLinksMail;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherFollower;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * E-mail about one voucher, only to addresses that asked for it
 * (docs/features/vouchers.md, "E-mail updates"). Nothing here mails anybody
 * who did not type their own address into a voucher page: the consent is the
 * form, and every mail carries a one-click "no more mail about this voucher".
 *
 * Who hears what:
 * - the giver: opened (or a wrapped link unwrapped), asked for (with the day
 *   in mind), and "it happened" said by the receiver;
 * - the receiver: the day the giver picked, and "it happened" said by the giver.
 * Nobody gets mail about their own move.
 */
final class VoucherNotifier
{
    /** The .vc-paper-* colours of resources/css/app.css. */
    private const PAPERS = ['yellow' => '#ffd60a', 'orange' => '#ff6a13', 'cyan' => '#2ec4f1', 'green' => '#2bd47a', 'white' => '#f2efe9'];

    /**
     * Add an address to one side of a voucher and send the first mail: the
     * links for the giver, the receiver's own link for the receiver. Adding
     * the same address again sends nothing new. False when the side is full.
     */
    public function follow(Voucher $voucher, string $side, string $email): bool
    {
        $email = trim($email);
        $hash = VoucherFollower::hashEmail($email);

        $existing = VoucherFollower::query()->where('voucher_id', $voucher->getKey())->where('side', $side)->where('email_hash', $hash)->first();
        if ($existing !== null) {
            return true;
        }

        if (VoucherFollower::query()->where('voucher_id', $voucher->getKey())->where('side', $side)->count() >= VoucherFollower::PER_SIDE) {
            return false;
        }

        $follower = VoucherFollower::query()->create([
            'voucher_id' => $voucher->getKey(),
            'side' => $side,
            'email' => $email,
            'email_hash' => $hash,
        ]);

        $language = $voucher->market->language();

        if ($side === 'giver') {
            Mail::to($email)->queue(new VoucherLinksMail(
                toName: $voucher->to_name,
                giverUrl: $this->giverUrl($voucher),
                receiverUrl: $this->receiverUrl($voucher),
                language: $language,
                stopUrl: $this->stopUrl($voucher, $follower),
                claimUrl: $this->claimUrl($voucher, $follower),
                ticket: $this->ticket($voucher),
            ));
        } else {
            $this->mail($voucher, $follower, 'following', ['name' => $voucher->from_name], $this->claimUrl($voucher, $follower));
        }

        return true;
    }

    /** A voucher moved to `$to`: tell the other side's followers. */
    public function changed(Voucher $voucher, VoucherStatus $to): void
    {
        match ($to) {
            VoucherStatus::Opened => $this->tell($voucher, 'giver', $voucher->isLink() ? 'unwrapped' : 'opened', ['name' => $voucher->to_name]),
            VoucherStatus::RedemptionRequested => $voucher->proposed_date === null
                ? $this->tell($voucher, 'giver', 'asked', ['name' => $voucher->to_name])
                : $this->tell($voucher, 'giver', 'asked_date', ['name' => $voucher->to_name, 'date' => $this->day($voucher, $voucher->proposed_date->format('Y-m-d'))]),
            VoucherStatus::DateAgreed => $this->tell($voucher, 'receiver', 'agreed', ['name' => $voucher->from_name, 'date' => $this->day($voucher, $voucher->agreed_date?->format('Y-m-d'))]),
            VoucherStatus::Fulfilled => $voucher->fulfilled_by === 'receiver'
                ? $this->tell($voucher, 'giver', 'done', ['name' => $voucher->to_name])
                : $this->tell($voucher, 'receiver', 'done', ['name' => $voucher->from_name]),
            default => null,
        };
    }

    /** @param array<string, string> $params */
    private function tell(Voucher $voucher, string $side, string $event, array $params): void
    {
        VoucherFollower::query()
            ->where('voucher_id', $voucher->getKey())
            ->where('side', $side)
            ->get()
            ->each(fn (VoucherFollower $f) => $this->mail($voucher, $f, $event, $params));
    }

    /** @param array<string, string> $params */
    private function mail(Voucher $voucher, VoucherFollower $follower, string $event, array $params, ?string $claimUrl = null): void
    {
        $language = $voucher->market->language();

        Mail::to($follower->email)->queue(new VoucherActivityMail(
            subjectLine: (string) __('site.vouchers.activity.'.$event, $params, $language),
            event: $event,
            params: $params,
            pageUrl: $follower->side === 'giver' ? $this->giverUrl($voucher) : $this->receiverUrl($voucher),
            stopUrl: $this->stopUrl($voucher, $follower),
            language: $language,
            claimUrl: $claimUrl,
            // The receiver's button says "use this voucher": that is why they press it.
            // The giver's keeps "keep in My vouchers": they give it, they do not use it.
            claimReceiver: $follower->side === 'receiver',
            ticket: $this->ticket($voucher),
        ));
    }

    /**
     * The ticket as the mail draws it: names, date, status, and the paper
     * colour of the chosen design. Never the promise or the note: a mail goes
     * to any address somebody typed, and free text in it would let strangers
     * send their own words from our domain.
     *
     * @return array<string, string>
     */
    private function ticket(Voucher $voucher): array
    {
        $language = $voucher->market->language();
        $t = fn (string $key, array $params = []): string => (string) __('site.vouchers.'.$key, $params, $language);
        $status = $voucher->status ?? VoucherStatus::Made;

        return [
            'name' => $voucher->to_name,
            'for' => trim($t('ticket.for', ['name' => ''])),
            'from' => $t('ticket.from', ['name' => $voucher->from_name]),
            'date' => match (true) {
                $voucher->agreed_date !== null => $this->day($voucher, $voucher->agreed_date->format('Y-m-d')),
                $voucher->isLink() => $t('ticket.wrapped'),
                $voucher->expires_at === null => $t('ticket.no_end'),
                default => $t('ticket.until', ['date' => $this->day($voucher, VoucherClock::lastDay(CarbonImmutable::instance($voucher->expires_at), $voucher->market))]),
            },
            'status' => $t('status.'.$status->value),
            'code' => $voucher->ticketCode(),
            'paper' => match ($voucher->design) {
                'scratch' => '#2ec4f1',
                'envelope' => '#2bd47a',
                'tag' => '#ff6a13',
                default => self::PAPERS[$voucher->theme] ?? self::PAPERS['yellow'],
            },
        ];
    }

    private function day(Voucher $voucher, ?string $date): string
    {
        if ($date === null) {
            return '';
        }

        return CarbonImmutable::parse($date)->locale($voucher->market->language())->isoFormat('D MMMM YYYY');
    }

    private function giverUrl(Voucher $voucher): string
    {
        return url('/'.$voucher->market->value.'/vouchers/g/'.$voucher->giver_key);
    }

    private function receiverUrl(Voucher $voucher): string
    {
        return url('/'.$voucher->market->value.'/vouchers/v/'.$voucher->token);
    }

    /**
     * The "Add to my vouchers" button of the first mail: a one-use link,
     * valid CLAIM_DAYS, that proves the address and puts the voucher on its
     * account, on any device (owner, 2026-12-26). Left out when the voucher
     * is on that address's account already.
     */
    private function claimUrl(Voucher $voucher, VoucherFollower $follower): ?string
    {
        $voucher = $voucher->fresh() ?? $voucher;
        $user = User::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim((string) $follower->email))])->first();
        $linked = $user !== null
            && (int) ($follower->side === 'giver' ? $voucher->owner_user_id : $voucher->receiver_user_id) === (int) $user->getKey();

        return $linked ? null : URL::temporarySignedRoute(
            'vouchers.claim',
            now()->addDays(VoucherFollower::CLAIM_DAYS),
            ['market' => $voucher->market->value, 'follower' => $follower->getKey()],
        );
    }

    private function stopUrl(Voucher $voucher, VoucherFollower $follower): string
    {
        return URL::signedRoute('vouchers.stop', ['market' => $voucher->market->value, 'follower' => $follower->getKey()]);
    }
}
