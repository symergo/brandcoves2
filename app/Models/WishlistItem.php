<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Source;
use App\Services\Affiliate\MerchantLinks;
use App\Services\Amazon\AmazonMatches;
use App\Services\Images\ImageStore;
use App\Services\PageReading\LinkRouter;
use App\Services\Search\AmazonSearchLink;
use App\Services\Wishlist\ItemLinker;
use App\Support\SearchUrl;
use Database\Factories\WishlistItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WishlistItem extends Model
{
    /** @use HasFactory<WishlistItemFactory> */
    use HasFactory;

    protected $guarded = [];

    /**
     * Never serialise either claim field.
     *
     * `claimed_by_hash` is one-way, but its mere presence tells the list owner
     * that an item has been claimed — and `marked_sent_at` leaks exactly the
     * same secret one step further along. Both belong here for the same reason,
     * and the second was the easy one to forget.
     */
    protected $hidden = ['claimed_by_hash', 'marked_sent_at'];

    /**
     * A photo somebody uploaded is theirs, and goes with the item.
     *
     * Only an Eloquent delete reaches this. A row removed by a cascade (the
     * whole list, the whole account) does not, which is why
     * `bc:prune-personal-data` also sweeps pictures nothing refers to.
     */
    protected static function booted(): void
    {
        static::deleted(fn (self $item) => app(ImageStore::class)->forget($item->snapshot_image_url));
    }

    protected function casts(): array
    {
        return [
            'claimed_at' => 'datetime',
            'marked_sent_at' => 'datetime',
            'source' => Source::class,
            'accepted_at' => 'datetime',
            'watch_seeded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Wishlist, $this> */
    public function wishlist(): BelongsTo
    {
        return $this->belongsTo(Wishlist::class);
    }

    /**
     * Votes for this candidate, on a group list.
     *
     * @return HasMany<ListItemVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(ListItemVote::class, 'item_id');
    }

    /** @return BelongsTo<ProductGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ProductGroup::class, 'group_id');
    }

    /**
     * The Amazon product an Amazon item names (owner, 2026-12-04: "maak het ook mogelijk om
     * amazon producten op lijst te bewaren"). The item itself holds only the ASIN
     * (`external_id`, see ItemSaver::saveExternal()); its title and picture come from
     * `amazon_products`, where the search section already keeps them (no price anywhere).
     *
     * @return BelongsTo<AmazonProduct, $this>
     */
    public function amazonProduct(): BelongsTo
    {
        return $this->belongsTo(AmazonProduct::class, 'external_id', 'asin');
    }

    private function amazonRow(): ?AmazonProduct
    {
        return $this->source === Source::Amazon && filled($this->external_id) ? $this->amazonProduct : null;
    }

    /**
     * The picture to show: the saved one, else an Amazon item's picture from
     * `amazon_products` (Amazon's own address, shown as it is).
     */
    public function imageUrl(): ?string
    {
        return $this->snapshot_image_url ?? $this->amazonRow()?->image_url;
    }

    /**
     * An Amazon item's product page on the list's storefront, with that storefront's
     * tag; null for any other item or a market without an Amazon storefront.
     */
    public function amazonUrl(): ?string
    {
        if ($this->source !== Source::Amazon || blank($this->external_id)) {
            return null;
        }

        $market = $this->wishlist?->market;
        $storefront = $market === null ? null : app(AmazonMatches::class)->storefront($market);

        return $storefront === null ? null : AmazonSearchLink::productUrl($market, $storefront, (string) $this->external_id);
    }

    /**
     * Who proposed this, when it was somebody other than the owner.
     *
     * @return BelongsTo<User, $this>
     */
    public function suggestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suggested_by_user_id');
    }

    /** @return HasMany<GiftPledge, $this> */
    public function pledges(): HasMany
    {
        return $this->hasMany(GiftPledge::class, 'item_id');
    }

    /**
     * Must this item's title, image and price be fetched at render time?
     *
     * Amazon may not be mirrored (invariant #6), so its rows deliberately carry
     * no snapshot at all — which puts them in direct tension with the rule that
     * every *other* item snapshots on purpose, so a dropped feed product still
     * shows what the person chose. Both rules are right; the source decides
     * which one applies.
     *
     * A failed fetch hides the item rather than showing stale data.
     */
    public function rendersLive(): bool
    {
        return $this->source !== null && ! $this->source->allowsCatalogueStorage();
    }

    /**
     * Is this a link we are willing to put in an `href`?
     *
     * `https:` and nothing else — the same test `Product::hasSafeAffiliateUrl()`
     * applies to feed URLs, applied here because a manual item's link is worse
     * input than a feed's: it is typed by a person, into a page other people
     * open from a link they were sent.
     *
     * HTML escaping does not help. `javascript:alert(1)` survives it intact and
     * runs on click, and `http:` is downgraded rather than dangerous but still
     * has no business being offered as "where to buy it".
     *
     * A static so the write path, the read path and the validation message all
     * ask the same question. Three copies of a scheme check is how two of them
     * end up disagreeing.
     */
    /**
     * What an item saved from a bare link is called until its page is read.
     *
     * The shop's host, without `www.` — "coolblue.nl". True as far as it goes,
     * and recognisably not a product name, so {@see ItemLinker} can tell it
     * apart from a title the person typed and replace only this one. Empty
     * string for no link, which no typed title can equal after trimming.
     */
    public static function placeholderTitle(?string $url): string
    {
        return LinkRouter::host((string) $url) ?? '';
    }

    /** Is a pasted link still being looked up? The list page waits on this. */
    public function isReading(): bool
    {
        return $this->link_status === 'pending';
    }

    public static function isSafeExternalUrl(?string $url): bool
    {
        if (! is_string($url) || trim($url) === '') {
            return false;
        }

        $scheme = parse_url(trim($url), PHP_URL_SCHEME);

        if (is_string($scheme) && strtolower($scheme) === 'https') {
            return true;
        }

        // Our own address, whatever its scheme: a saved search (2026-11-08)
        // carries this site's URL, which is http on a development machine.
        // It cannot be a hostile link; the https rule is for other sites.
        return is_string($scheme) && strtolower($scheme) === 'http' && self::isOwnUrl($url);
    }

    /** Whether a link points at this site, on its own host or a legacy one. */
    public static function isOwnUrl(string $url): bool
    {
        $host = mb_strtolower((string) parse_url(trim($url), PHP_URL_HOST));
        $own = array_filter([
            parse_url((string) config('app.url'), PHP_URL_HOST),
            config('giftcoves.canonical_host'),
            ...(array) config('giftcoves.legacy_hosts'),
        ]);

        return $host !== '' && in_array($host, array_map('mb_strtolower', $own), true);
    }

    /**
     * Where a manually added item says you can buy it.
     *
     * Scoped to `manual` rows on purpose: every other item's `snapshot_url` is
     * *our* product page, stored as a root-relative path with no scheme at all,
     * so running those through the check above would reject every one of them
     * and quietly unlink the entire catalogue half of the list.
     *
     * Null when the stored link is unsafe, so a caller cannot render a bad link
     * even by accident — the same shape as `Product::outboundUrl()`.
     */
    public function externalUrl(): ?string
    {
        // A saved Amazon product links to its page on Amazon (2026-12-04).
        if ($this->source === Source::Amazon) {
            return $this->amazonUrl();
        }

        if ($this->source !== Source::Manual) {
            return null;
        }

        return self::isSafeExternalUrl($this->snapshot_url) ? trim((string) $this->snapshot_url) : null;
    }

    /**
     * The address to send a reader to: externalUrl(), as an affiliate link when
     * the shop is one we are registered with (owner, 2026-11-07, see
     * MerchantLinks). Only for the link itself: the edit form and the job
     * that reads the page keep externalUrl(), the shop's own address.
     */
    public function isSavedSearch(): bool
    {
        $url = $this->externalUrl();

        if ($url === null || ! self::isOwnUrl($url)) {
            return false;
        }

        // /{market}/zoek/lenovo, /{market}/recherche/..., or /{market}/search?q=...
        $segments = explode('/', trim((string) parse_url($url, PHP_URL_PATH), '/'));

        return in_array($segments[1] ?? null, [...SearchUrl::segments(), 'search'], true);
    }

    /**
     * The link to follow for a hand-written item, as an affiliate link when it
     * goes to a shop we are registered with.
     */
    public function trackedExternalUrl(): ?string
    {
        $url = $this->externalUrl();

        // Already tagged, and Amazon links go out as they are (never through a redirector).
        if ($this->source === Source::Amazon) {
            return $url;
        }

        return $url === null ? null : MerchantLinks::wrap($url);
    }

    /**
     * Our own page for this item, in the market the product is in.
     *
     * **Not the market the reader is browsing.** A wish list is not scoped to a
     * market — you keep one list and shop from wherever you happen to be — so a
     * list routinely holds a `nl-nl` group and a `be-fr` one at the same time,
     * and every caller here used to prefix the path with `CurrentMarket`. Under
     * `/en/` that produced `/en/p/{a nl-nl group id}/…`, which is not a page:
     * `product_groups` is unique on `(market, identity_key)` per invariant #2,
     * and the id belongs to exactly one of them.
     *
     * So the market comes from the group, and the reader's market is not
     * consulted at all. Following the link switches market, which is correct
     * and is what the visitor asked for by opening a product they saved there —
     * `SetMarket` reads the prefix, and only the switcher writes the cookie, so
     * it does not repoint their home market.
     *
     * Null when the group has gone (a feed dropped it, `nullOnDelete`). The row
     * still renders from its snapshot; it just stops being a link.
     */
    public function productPath(): ?string
    {
        if ($this->group === null) {
            return null;
        }

        return $this->group->path();
    }

    /**
     * Did somebody type this item, rather than save it from the catalogue?
     *
     * `source` rather than `group_id === null`: a catalogue item whose product
     * has since been deleted also has a null group — `group_id` is
     * `nullOnDelete` so losing the product does not lose the entry — and that
     * item's snapshot is still a record of what a feed said, not something its
     * owner wrote and may correct.
     */
    public function isManual(): bool
    {
        return $this->source === Source::Manual;
    }

    /**
     * What this item is called on screen.
     *
     * The product's own title when there is still a product, and the stored
     * snapshot otherwise. Adopted 2026-09-18, when the owner asked why a list
     * showed merchant strings after gift-friendly titles had been written: the
     * snapshot is taken once, at the save, so nothing written afterwards ever
     * reached an item somebody had already kept.
     *
     * Live-with-fallback rather than a backfill of the stored copies. The same
     * card already reads price, stock and shop count straight from the product
     * (`WishlistController`), and `SharedListController` already prefers the
     * live price over the snapshot — so this is the rule that was already in
     * force everywhere except the title. It also means the next title written
     * appears on every list at once, with nothing rewritten and nothing to
     * migrate.
     *
     * The snapshot keeps the two jobs it is actually for: a product that has
     * since been deleted (`group_id` is `nullOnDelete`, so the row outlives it)
     * and a manual item, which has no product and whose title is the one thing
     * its owner may edit.
     *
     * Not used for claim and activity messages. "Somebody claimed X" is a
     * record of what was said at a moment, not a view of the thing, so those
     * keep the snapshot deliberately.
     */
    public function displayTitle(): string
    {
        // The name the owner gave it comes first (2026-11-07, `custom_title`).
        return filled($this->custom_title) ? (string) $this->custom_title : $this->productTitle();
    }

    /** The product's own name, or what was saved: what a renamed item goes back to. */
    public function productTitle(): string
    {
        return $this->group?->displayTitle()
            ?? (filled($this->amazonRow()?->classified_title) ? (string) $this->amazonRow()?->classified_title : (string) $this->snapshot_title);
    }

    public function isClaimed(): bool
    {
        return $this->claimed_by_hash !== null;
    }

    /**
     * Mark a claimed item as bought and on its way.
     *
     * Restricted to the person holding the claim: "someone bought it" is the
     * claimer's fact to report, and anyone else asserting it would strand a gift
     * that nobody has actually sent.
     */
    public function markSent(string $identityHash): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->where('claimed_by_hash', $identityHash)
            ->update(['marked_sent_at' => now(), 'updated_at' => now()]) === 1;
    }

    /**
     * Claim this item, if nobody else already has.
     *
     * Two people opening a shared gift list and tapping "I'll get this" at the
     * same moment is the expected case, not an edge case. A read-then-write
     * would let both succeed and the recipient would get two of the same thing,
     * so the check and the write are one atomic statement and the affected-row
     * count is the answer.
     */
    public function claim(string $identityHash, ?string $name = null): bool
    {
        $claimed = static::query()
            ->whereKey($this->getKey())
            ->whereNull('claimed_by_hash')
            ->update([
                'claimed_by_hash' => $identityHash,
                /*
                 * Null unless the list asked for a name, which the *caller*
                 * decides — the list's setting is not this model's to read, and
                 * an item that went looking for it would be a second place to
                 * get the consent question wrong.
                 */
                'claimed_by_name' => $name,
                'claimed_at' => now(),
                'updated_at' => now(),
            ]);

        if ($claimed === 1) {
            $this->forceFill([
                'claimed_by_hash' => $identityHash,
                'claimed_by_name' => $name,
                'claimed_at' => now(),
            ]);

            return true;
        }

        return false;
    }

    /**
     * Hand it back. Only the person who claimed it may.
     *
     * ## There is no time limit, and there used to be one
     *
     * `claim_undo_hours` was 24: release worked for a day and then stopped. The
     * argument was that somebody quietly releasing a claim weeks later leaves
     * nobody buying the thing.
     *
     * That reads the wrong way round. The only person who can release a claim
     * is the person holding it, and what they are saying is *I am not getting
     * this after all* — which is information the list needs, and needs most
     * when the occasion is close. A claim nobody can retract is not a present
     * secured; it is an item marked as covered that nobody is buying, and the
     * recipient is the one who finds out.
     *
     * It also failed badly. The page draws the undo button whenever the claim
     * is yours, with no notion of a window, so after a day it was a live-looking
     * button that answered with an error naming a rule nobody had been told
     * about. Removed 2026-09-06; see docs/features/wishlists.md.
     *
     * `markSent()` is the honest half of the old worry: an item claimed weeks
     * ago by somebody who then forgot reads as covered and is not, and the fix
     * for that is asking whether it was bought, not forbidding the answer.
     */
    public function release(string $identityHash): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->where('claimed_by_hash', $identityHash)
            ->update([
                'claimed_by_hash' => null,
                // The name belonged to that claim, not to the item. Leaving it
                // behind would name somebody as the buyer of something they
                // have just handed back.
                'claimed_by_name' => null,
                'claimed_at' => null,
                'updated_at' => now(),
            ]) === 1;
    }

    /**
     * One-way identity hash. Uses a dedicated app secret rather than APP_KEY so
     * that rotating APP_KEY does not orphan every existing claim.
     */
    public static function identityHash(string $identity): string
    {
        return hash_hmac('sha256', $identity, (string) config('giftcoves.wishlist.claim_hash_secret'));
    }
}
