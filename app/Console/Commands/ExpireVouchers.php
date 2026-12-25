<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Vouchers\VoucherBook;
use Illuminate\Console\Command;

/**
 * Nightly upkeep for vouchers (docs/features/vouchers.md): store `expired` on
 * the ones whose end date passed, and delete the ones that finished more than
 * prune_after_days ago. Expiry itself does not wait for this: every page and
 * every move checks the clock first.
 */
class ExpireVouchers extends Command
{
    protected $signature = 'bc:expire-vouchers';

    protected $description = 'Mark vouchers past their end date as expired, and delete long-finished ones';

    public function handle(VoucherBook $book): int
    {
        $expired = $book->expireDue();
        $pruned = $book->prune();

        $this->info("Expired {$expired}, deleted {$pruned}.");

        return self::SUCCESS;
    }
}
