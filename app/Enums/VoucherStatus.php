<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a voucher is in its life. The allowed moves are the whole rule set,
 * so they live here, in one table, and nowhere else decides them.
 *
 *   made ──open──▶ opened ──redeem──▶ redemption_requested ──agree──▶ date_agreed
 *    │                │                       │                          │
 *    │                └──────── fulfil ───────┴────────── fulfil ────────┘──▶ fulfilled
 *    ├──withdraw──▶ withdrawn        (only while nobody has opened it)
 *    └──expire────▶ expired          (from made or opened only)
 *
 * - **Expiry never cancels a redemption.** Once the receiver asked, the
 *   promise is owed whatever the date says, so `redemption_requested` and
 *   `date_agreed` cannot expire.
 * - **"It happened" does not need a formal redemption.** People often just do
 *   the thing; either side may mark an opened voucher as fulfilled.
 * - **Fulfilled, expired and withdrawn are final.** A fulfilled voucher stays
 *   as a keepsake; nothing moves it again.
 *
 * Phase 2 adds `transferred` (docs/features/vouchers.md).
 */
enum VoucherStatus: string
{
    case Made = 'made';
    case Opened = 'opened';
    case RedemptionRequested = 'redemption_requested';
    case DateAgreed = 'date_agreed';
    case Fulfilled = 'fulfilled';
    case Expired = 'expired';
    case Withdrawn = 'withdrawn';

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::Made => [self::Opened, self::Withdrawn, self::Expired],
            self::Opened => [self::RedemptionRequested, self::Fulfilled, self::Expired],
            self::RedemptionRequested => [self::DateAgreed, self::Fulfilled],
            self::DateAgreed => [self::Fulfilled],
            self::Fulfilled, self::Expired, self::Withdrawn => [],
        };
    }

    public function canMoveTo(self $to): bool
    {
        return in_array($to, $this->next(), true);
    }

    public function isFinal(): bool
    {
        return $this->next() === [];
    }

    /** Whether an end date still applies; see the class note on redemptions. */
    public function canExpire(): bool
    {
        return $this->canMoveTo(self::Expired);
    }
}
