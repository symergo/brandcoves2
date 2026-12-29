<?php

declare(strict_types=1);

namespace App\Services\Gift;

use App\Models\ProductGroup;
use App\Services\Images\ImageProxy;
use App\Services\Images\ShopImageSizes;

/**
 * A product as This or that draws it.
 *
 * One place, because two pages draw the same card: the game itself and the
 * three pairs on the home page (FrontPagePairs), which hands its rounds on to
 * the game. A field missing on one side would show as a gap after the hop.
 */
final class TasteCards
{
    public function __construct(private readonly ImageProxy $proxy) {}

    /**
     * @param  list<list<ProductGroup>>  $rounds
     * @return list<list<array<string, mixed>>>
     */
    public function rounds(array $rounds): array
    {
        return array_map(fn (array $round) => array_map(fn (ProductGroup $group) => [
            'id' => $group->id,
            'title' => $group->displayTitle(),
            'brand' => $group->brand,
            'image' => $group->image_url,
            // The pair fills a phone screen in the popup, so the proxy's larger copies.
            'imageToken' => $this->proxy->token($group->image_url),
            // The shop's own picture per width, for the srcset while the proxy is
            // off (ShopImageSizes, 2026-10-25). Null where the server takes no size.
            'imageSizes' => ShopImageSizes::for($group->image_url),
            'price' => $group->min_price,
        ], $round), $rounds);
    }
}
