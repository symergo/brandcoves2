<?php

declare(strict_types=1);

namespace App\Services\Vouchers;

use App\Enums\Market;
use App\Enums\VoucherStatus;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherFollower;
use App\Support\Owner;
use App\Support\ShareCode;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Everything that changes a voucher. Controllers ask; this decides.
 *
 * Every change runs in a transaction on a row locked with FOR UPDATE, so two
 * presses at the same moment (the receiver tearing it open on two phones, the
 * giver withdrawing while the receiver opens) are applied one after the other:
 * the second one sees the first one's result and is either a no-op (the same
 * move again) or refused (a move the new status no longer allows).
 *
 * Expiry is lazy: there is no moment at which a job must run for a voucher to
 * be over. Any change first checks the clock under the lock, and the nightly
 * `bc:expire-vouchers` only makes the stored status match for lists and counts.
 */
final class VoucherBook
{
    /**
     * The receiver's code in the link: 12 of 32 symbols = 60 bits (owner,
     * 2026-12-26: "make the voucher code for the link shorter"; was 32).
     * About 10^18 codes, with every voucher route limited to 60 requests a
     * minute per address: guessing one would take longer than vouchers live.
     * Older vouchers keep their 32-symbol codes; the route takes 6 to 40.
     */
    private const TOKEN_LENGTH = 12;

    /** The giver's key: 16 symbols = 80 bits, a little longer, as it holds the controls. */
    private const KEY_LENGTH = 16;

    public function __construct(private readonly VoucherNotifier $notifier) {}

    /**
     * Make a voucher. Returns it with the giver's key, the secret in the
     * giver's own link (looked up by its hash, kept encrypted for their list).
     *
     * @param  array{to_name: string, from_name: string, promise: string, note?: ?string, theme?: string, design?: string, until?: ?string}  $input
     * @return array{0: Voucher, 1: string}
     */
    public function make(Market $market, Owner $owner, array $input): array
    {
        $key = self::randomCode(self::KEY_LENGTH);
        $until = $input['until'] ?? null;

        $voucher = Voucher::query()->create([
            'market' => $market,
            'token' => self::randomCode(self::TOKEN_LENGTH),
            'giver_key_hash' => hash('sha256', $key),
            'giver_key' => $key,
            ...$owner->attributes(),
            'kind' => isset($input['link']) ? 'link' : 'promise',
            'link' => $input['link'] ?? null,
            'to_name' => $input['to_name'],
            'from_name' => $input['from_name'],
            'promise' => $input['promise'] ?? '',
            'note' => ($input['note'] ?? null) ?: null,
            'theme' => $input['theme'] ?? 'yellow',
            'design' => $input['design'] ?? 'ticket',
            'options' => [],
            'status' => VoucherStatus::Made,
            'expires_at' => $until === null ? null : VoucherClock::endOf($until, $market),
        ]);

        $this->record($market, isset($input['link']) ? 'made_link' : 'made');

        return [$voucher, $key];
    }

    /**
     * The receiver tears off the stub. Opening again (twice in a row, or a
     * voucher already asked for) is fine and changes nothing.
     */
    public function open(Voucher $voucher, ?Owner $by = null): Voucher
    {
        if ($voucher->opened_at !== null) {
            return $voucher;
        }

        return $this->move($voucher, VoucherStatus::Opened, function (Voucher $v) use ($by): void {
            $v->opened_at = now();
            // Who opened it, so their browser or account lists it under
            // "received". Not the giver trying their own link.
            if ($by !== null && $by->exists() && ! $this->isOwner($v, $by)) {
                $v->receiver_user_id = $by->user?->getKey();
                $v->receiver_anon_id = $by->user === null ? $by->anonymous?->getKey() : null;
            }
        });
    }

    private function isOwner(Voucher $v, Owner $by): bool
    {
        return ($by->user !== null && (int) $v->owner_user_id === (int) $by->user->getKey())
            || ($by->anonymous !== null && (string) $v->owner_anon_id === (string) $by->anonymous->getKey());
    }

    /**
     * The receiver asks for the promise, optionally with a day in mind.
     * Allowed until the end date; after that it is too late (expired).
     */
    public function redeem(Voucher $voucher, ?string $proposedDate): Voucher
    {
        $this->promiseOnly($voucher, VoucherStatus::RedemptionRequested);

        return $this->move($voucher, VoucherStatus::RedemptionRequested, function (Voucher $v) use ($proposedDate): void {
            $v->redemption_requested_at = now();
            $v->proposed_date = $proposedDate;
        });
    }

    /** The giver agrees on a day: the receiver's, or one of their own. */
    public function agree(Voucher $voucher, string $date): Voucher
    {
        $this->promiseOnly($voucher, VoucherStatus::DateAgreed);

        return $this->move($voucher, VoucherStatus::DateAgreed, function (Voucher $v) use ($date): void {
            $v->agreed_date = $date;
        });
    }

    /** "It happened", said by either side. */
    public function fulfil(Voucher $voucher, string $by): Voucher
    {
        $this->promiseOnly($voucher, VoucherStatus::Fulfilled);

        return $this->move($voucher, VoucherStatus::Fulfilled, function (Voucher $v) use ($by): void {
            $v->fulfilled_at = now();
            $v->fulfilled_by = $by;
        });
    }

    /** The giver takes it back, possible only while it is still unopened. */
    public function withdraw(Voucher $voucher): Voucher
    {
        return $this->move($voucher, VoucherStatus::Withdrawn, function (Voucher $v): void {
            $v->withdrawn_at = now();
        });
    }

    /**
     * A signed-in person followed a voucher link: put it on their "Mijn
     * bonnen" (owner, 2026-12-26). Only fills an empty place, never takes a
     * voucher off someone else's list, and changes nothing else: no status,
     * no opening. A link preview or mail scanner is never signed in.
     *
     * - receiver link: the account becomes the receiver, unless it is the
     *   giver trying their own link (by owner, or by the address they gave).
     * - giver link: the account becomes the giver's account, e.g. a voucher
     *   made on a phone before signing in, opened on the laptop.
     */
    public function addToAccount(Voucher $voucher, User $user, string $side): void
    {
        if ($side === 'giver') {
            Voucher::query()->whereKey($voucher->getKey())->whereNull('owner_user_id')->update(['owner_user_id' => $user->getKey()]);

            return;
        }

        if (! $this->isGiver($voucher, $user)) {
            Voucher::query()->whereKey($voucher->getKey())->whereNull('receiver_user_id')->update(['receiver_user_id' => $user->getKey()]);
        }
    }

    /** Whether this account made the voucher, or its address gets the giver's mail. */
    public function isGiver(Voucher $voucher, User $user): bool
    {
        return (int) $voucher->owner_user_id === (int) $user->getKey()
            || VoucherFollower::query()->where('voucher_id', $voucher->getKey())->where('side', 'giver')
                ->where('email_hash', VoucherFollower::hashEmail((string) $user->email))->exists();
    }

    /** Somebody asked for mail about a voucher: a count only (voucher_events), never the address. */
    public function recordFollow(Voucher $voucher, string $side): void
    {
        $this->record($voucher->market, 'follow_'.$side);
    }

    /** Somebody reports a voucher. It stays as it is; a person looks at it. */
    public function report(Voucher $voucher): void
    {
        $voucher->newQuery()->whereKey($voucher->getKey())->whereNull('reported_at')->update(['reported_at' => now()]);
        $this->record($voucher->market, 'reported');
    }

    /**
     * Store `expired` on every voucher whose end has passed and that may still
     * expire. For lists and counts only: the moves already check the clock.
     */
    public function expireDue(?CarbonImmutable $now = null): int
    {
        $count = 0;
        $statuses = array_map(
            fn (VoucherStatus $s) => $s->value,
            array_filter(VoucherStatus::cases(), fn (VoucherStatus $s) => $s->canExpire()),
        );

        Voucher::query()
            ->whereIn('status', $statuses)
            ->where('expires_at', '<=', $now ?? now())
            ->select('id')
            ->chunkById(500, function ($rows) use (&$count): void {
                foreach ($rows as $row) {
                    if ($this->expireIfDue(Voucher::query()->findOrFail($row->id))->status === VoucherStatus::Expired) {
                        $count++;
                    }
                }
            });

        return $count;
    }

    /** Make the stored status follow the clock. Returns the fresh row. */
    public function expireIfDue(Voucher $voucher): Voucher
    {
        return DB::transaction(function () use ($voucher): Voucher {
            $locked = $this->lock($voucher);
            $this->applyExpiry($locked);

            return $locked;
        });
    }

    /**
     * Delete vouchers that finished long enough ago (config prune_after_days).
     * Names and promises are personal data; the counts in voucher_events stay.
     */
    public function prune(?CarbonImmutable $now = null): int
    {
        $before = ($now ?? CarbonImmutable::now())->subDays((int) config('giftcoves.vouchers.prune_after_days'));

        return Voucher::query()
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('status', VoucherStatus::Fulfilled->value)->where('fulfilled_at', '<', $before))
                ->orWhere(fn ($q) => $q->where('status', VoucherStatus::Withdrawn->value)->where('withdrawn_at', '<', $before))
                ->orWhere(fn ($q) => $q->where('status', VoucherStatus::Expired->value)->where('expired_at', '<', $before))
                // A wrapped link is the gift itself and stays opened for good:
                // concert tickets bought in December may be for a night in
                // June. It goes a year after it was opened.
                ->orWhere(fn ($q) => $q->where('kind', 'link')->where('status', VoucherStatus::Opened->value)
                    ->where('opened_at', '<', ($now ?? CarbonImmutable::now())->subDays((int) config('giftcoves.vouchers.link_prune_after_days')))))
            ->delete();
    }

    /**
     * The one place a status changes.
     *
     * Under the lock: expire first if the clock says so, then allow the move
     * only from a status that permits it. Asking for the status the voucher
     * already has is a no-op, so a double tap or a retried request is harmless.
     *
     * @param  Closure(Voucher): void  $apply
     */
    private function move(Voucher $voucher, VoucherStatus $to, Closure $apply): Voucher
    {
        return DB::transaction(function () use ($voucher, $to, $apply): Voucher {
            $locked = $this->lock($voucher);
            $this->applyExpiry($locked);

            if ($locked->status === $to || ($to === VoucherStatus::Opened && $locked->opened_at !== null)) {
                return $locked;
            }

            if (! $locked->status->canMoveTo($to)) {
                throw new VoucherRefused($locked->status, $to);
            }

            $locked->status = $to;
            $apply($locked);
            $locked->save();

            $this->record($locked->market, $to->value);

            // Mail the other side once the change is stored, never for a
            // change that rolled back.
            DB::afterCommit(fn () => $this->notifier->changed($locked, $to));

            return $locked;
        });
    }

    private function lock(Voucher $voucher): Voucher
    {
        return Voucher::query()->whereKey($voucher->getKey())->lockForUpdate()->firstOrFail();
    }

    private function applyExpiry(Voucher $locked): void
    {
        if ($locked->expires_at === null || ! $locked->status->canExpire() || now()->lt($locked->expires_at)) {
            return;
        }

        $locked->status = VoucherStatus::Expired;
        $locked->expired_at = $locked->expires_at;
        $locked->save();

        $this->record($locked->market, 'expired');
    }

    /** A count for the measuring page: market, event, time. No names, no texts. */
    /**
     * A wrapped link has no asking, no day and no "it happened": tearing it
     * open is the whole gift. Refused like any move the status table forbids.
     */
    private function promiseOnly(Voucher $voucher, VoucherStatus $to): void
    {
        if ($voucher->isLink()) {
            throw new VoucherRefused($voucher->status, $to);
        }
    }

    private function record(Market $market, string $event): void
    {
        DB::table('voucher_events')->insert([
            'market' => $market->value,
            'event' => $event,
            'created_at' => now(),
        ]);
    }

    private static function randomCode(int $length): string
    {
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= ShareCode::ALPHABET[random_int(0, 31)];
        }

        return $code;
    }
}
