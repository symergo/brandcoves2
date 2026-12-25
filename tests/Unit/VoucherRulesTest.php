<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\Market;
use App\Enums\VoucherStatus as S;
use App\Services\Vouchers\VoucherClock;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The voucher rules that need no database: which status may follow which,
 * and what "until 31 March" means on the clock. docs/features/vouchers.md.
 */
class VoucherRulesTest extends TestCase
{
    /** Every allowed move, written out by hand so a change to the enum must change this too. */
    private const ALLOWED = [
        'made' => ['opened', 'withdrawn', 'expired'],
        'opened' => ['redemption_requested', 'fulfilled', 'expired'],
        'redemption_requested' => ['date_agreed', 'fulfilled'],
        'date_agreed' => ['fulfilled'],
        'fulfilled' => [],
        'expired' => [],
        'withdrawn' => [],
    ];

    #[Test]
    public function every_pair_of_statuses_is_allowed_or_refused_as_the_table_says(): void
    {
        foreach (S::cases() as $from) {
            foreach (S::cases() as $to) {
                $this->assertSame(
                    in_array($to->value, self::ALLOWED[$from->value], true),
                    $from->canMoveTo($to),
                    "{$from->value} -> {$to->value}",
                );
            }
        }
    }

    #[Test]
    public function finished_vouchers_are_final_and_asked_ones_cannot_expire(): void
    {
        $this->assertTrue(S::Fulfilled->isFinal());
        $this->assertTrue(S::Expired->isFinal());
        $this->assertTrue(S::Withdrawn->isFinal());
        $this->assertFalse(S::RedemptionRequested->canExpire());
        $this->assertFalse(S::DateAgreed->canExpire());
        $this->assertTrue(S::Made->canExpire());
        $this->assertTrue(S::Opened->canExpire());
    }

    #[Test]
    public function an_end_date_lasts_until_local_midnight_after_it(): void
    {
        // Winter: Brussels is UTC+1, so 1 Feb 00:00 local is 31 Jan 23:00 UTC.
        $this->assertSame('2027-01-31 23:00:00', VoucherClock::endOf('2027-01-31', Market::BeNl)->format('Y-m-d H:i:s'));
        // Summer: UTC+2.
        $this->assertSame('2027-07-14 22:00:00', VoucherClock::endOf('2027-07-14', Market::BeNl)->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', VoucherClock::endOf('2027-07-14', Market::BeNl)->getTimezone()->getName());
    }

    #[Test]
    public function the_nights_the_clocks_change_are_still_whole_days(): void
    {
        // 28 March 2027: clocks go forward at 02:00. A voucher until 27 March
        // ends at local midnight that night, still winter time (UTC+1).
        $this->assertSame('2027-03-27 23:00:00', VoucherClock::endOf('2027-03-27', Market::BeNl)->format('Y-m-d H:i:s'));
        // Until 28 March: ends 29 March 00:00 local, now summer time (UTC+2).
        // A 23-hour day, and no hour lost or gained at its end.
        $this->assertSame('2027-03-28 22:00:00', VoucherClock::endOf('2027-03-28', Market::BeNl)->format('Y-m-d H:i:s'));
        // 31 October 2027: clocks go back. The day has 25 hours.
        $this->assertSame('2027-10-31 23:00:00', VoucherClock::endOf('2027-10-31', Market::BeNl)->format('Y-m-d H:i:s'));
        $this->assertSame('2027-10-30 22:00:00', VoucherClock::endOf('2027-10-30', Market::BeNl)->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function the_last_day_shown_is_the_day_that_was_chosen(): void
    {
        foreach (['2027-01-31', '2027-03-27', '2027-03-28', '2027-10-30', '2027-10-31', '2027-12-31'] as $date) {
            $this->assertSame($date, VoucherClock::lastDay(VoucherClock::endOf($date, Market::BeNl), Market::BeNl));
        }
    }

    #[Test]
    public function today_is_the_local_day_not_the_utc_one(): void
    {
        // 23:30 UTC on 31 Dec is already 1 Jan in Brussels.
        $now = CarbonImmutable::parse('2026-12-31 23:30:00', 'UTC');
        $this->assertSame('2027-01-01', VoucherClock::today(Market::BeNl, $now));
        $this->assertSame('2027-01-01', VoucherClock::today(Market::Es, $now));
        $this->assertSame('2027-01-01', VoucherClock::today(Market::NlNl, $now));
    }
}
