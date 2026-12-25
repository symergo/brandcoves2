<?php

declare(strict_types=1);

namespace App\Services\Vouchers;

use App\Enums\Market;
use Carbon\CarbonImmutable;
use DateTimeZone;

/**
 * The calendar a voucher lives on. Pure, so the midnight and daylight-saving
 * cases are tested without a database.
 *
 * People think in days: "valid until 31 March" means the whole of 31 March
 * where they live. So an end date becomes the first instant of the NEXT local
 * day, in UTC, and a voucher is over once now >= that instant. Working from
 * "next midnight" instead of "23:59:59" leaves no last second uncovered, and
 * building the instant from the local date (not by adding 24 hours) keeps it
 * right on the two nights a year that have 23 or 25 hours.
 */
final class VoucherClock
{
    public static function zone(Market $market): DateTimeZone
    {
        $zones = (array) config('giftcoves.vouchers.timezones');

        return new DateTimeZone((string) ($zones[$market->value] ?? 'Europe/Brussels'));
    }

    /** The UTC instant at which a voucher ending on `$date` (Y-m-d, local) is over. */
    public static function endOf(string $date, Market $market): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, self::zone($market))
            ->addDay()
            ->startOfDay()
            ->utc();
    }

    /** Today's date where the market's people are, as Y-m-d. */
    public static function today(Market $market, ?CarbonImmutable $now = null): string
    {
        return ($now ?? CarbonImmutable::now())->setTimezone(self::zone($market))->format('Y-m-d');
    }

    /** The local date shown as "until", for an end instant made by endOf(). */
    public static function lastDay(CarbonImmutable $end, Market $market): string
    {
        return $end->setTimezone(self::zone($market))->subDay()->format('Y-m-d');
    }
}
