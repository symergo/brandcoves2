<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Market;
use App\Enums\VoucherStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A promise between two people, opened by a link. See docs/features/vouchers.md.
 *
 * The giver's key and the owner columns are hidden: the receiver's page is
 * built field by field anyway, but a stray `->toArray()` must not hand the
 * receiver the giver's controls.
 */
class Voucher extends Model
{
    use HasUuids;

    /**
     * How a voucher can be wrapped, which is also how it is opened: tear the
     * stub off, scratch the silver away, break the seal, cut the string.
     * The first is the default. Kept in step with vouchers_design_check.
     */
    public const DESIGNS = ['ticket', 'scratch', 'envelope', 'tag'];

    protected $guarded = [];

    // The wrapped link too: the receiver may see it only after tearing the
    // ticket open, which the controller decides field by field.
    protected $hidden = ['giver_key_hash', 'giver_key', 'owner_user_id', 'owner_anon_id', 'link'];

    protected function casts(): array
    {
        return [
            'market' => Market::class,
            'status' => VoucherStatus::class,
            'giver_key' => 'encrypted',
            'link' => 'encrypted',
            'options' => 'array',
            'expires_at' => 'datetime',
            'opened_at' => 'datetime',
            'redemption_requested_at' => 'datetime',
            'proposed_date' => 'date',
            'agreed_date' => 'date',
            'fulfilled_at' => 'datetime',
            'withdrawn_at' => 'datetime',
            'expired_at' => 'datetime',
            'reported_at' => 'datetime',
        ];
    }

    /** Wrap Anything: a link to tear open, rather than a promise to keep. */
    public function isLink(): bool
    {
        return $this->kind === 'link';
    }

    public function hasGiverKey(string $key): bool
    {
        return hash_equals($this->giver_key_hash, hash('sha256', $key));
    }
}
