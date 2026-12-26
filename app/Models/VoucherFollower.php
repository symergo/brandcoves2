<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An address that asked for mail about one voucher, from the giver's or the
 * receiver's side. See docs/features/vouchers.md, "E-mail updates".
 */
class VoucherFollower extends Model
{
    public const UPDATED_AT = null;

    /** At most this many addresses per side of one voucher: enough for a couple, too few to spam with. */
    public const PER_SIDE = 3;

    /**
     * How long the "Add to my vouchers" button in the first mail works. Longer
     * than a sign-in link (15 minutes) because a voucher mail is often read
     * the next day; one use, and only for this one voucher.
     */
    public const CLAIM_DAYS = 7;

    protected $guarded = [];

    protected $hidden = ['email', 'email_hash'];

    protected function casts(): array
    {
        return ['email' => 'encrypted', 'claimed_at' => 'datetime'];
    }

    /**
     * A keyed one-way code of the address (trimmed, lowercase), for finding a
     * signed-in account's vouchers. Keyed with the app key, so a leaked table
     * cannot be matched against a list of addresses.
     */
    public static function hashEmail(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key'));
    }

    /** @return BelongsTo<Voucher, $this> */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
}
