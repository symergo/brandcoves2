<?php

declare(strict_types=1);

namespace App\Services\Vouchers;

use App\Enums\VoucherStatus;
use RuntimeException;

/**
 * A move the voucher's status does not allow, e.g. redeeming a withdrawn one.
 * The controller turns it into a friendly message, never a 500: the most
 * common cause is two people pressing at the same moment, not a bug.
 */
final class VoucherRefused extends RuntimeException
{
    public function __construct(
        public readonly VoucherStatus $from,
        public readonly VoucherStatus $to,
    ) {
        parent::__construct("A voucher cannot go from {$from->value} to {$to->value}.");
    }
}
