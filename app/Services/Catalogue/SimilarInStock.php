<?php

declare(strict_types=1);

namespace App\Services\Catalogue;

use App\Models\ProductGroup;
use App\Support\CurrentMarket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What to look at instead, for a product nobody has in stock.
 *
 * The same kind of thing (its category), the same brand first, then the closest title. Both queries
 * read a bounded number of rows from an index that names the category
 * (`product_groups_brands_per_category_idx`, `product_groups_category_rail_idx`), because a category
 * such as books holds hundreds of thousands of products.
 */
final class SimilarInStock
{
    public const SHOWN = 4;

    private const POOL = 200;

    /** @return list<array{id: int, title: string, image: string|null, price: int|null, url: string}> */
    public function for(ProductGroup $group, CurrentMarket $current): array
    {
        if ($group->category === null) {
            return [];
        }

        $found = $group->brand === null
            ? new Collection
            : $this->closest($group, fn (Builder $q) => $q->where('brand', $group->brand), self::SHOWN);

        if ($found->count() < self::SHOWN) {
            $found = $found->concat($this->closest(
                $group,
                fn (Builder $q) => $q->whereNotIn('id', $found->pluck('id'))->orderByDesc('merchant_count')->orderByDesc('first_seen_at'),
                self::SHOWN - $found->count(),
            ));
        }

        return $found->map(fn (ProductGroup $other): array => [
            'id' => $other->id,
            'title' => $other->shortHeading(),
            'image' => $other->image_url,
            'price' => $other->min_price,
            'url' => $current->url("p/{$other->id}/{$other->slug}"),
        ])->values()->all();
    }

    /** @return Collection<int, ProductGroup> */
    private function closest(ProductGroup $group, \Closure $narrow, int $limit): Collection
    {
        $pool = ProductGroup::query()
            ->forMarket($group->market)
            ->where('category', $group->category)
            ->worthShowing()
            ->presentable()
            ->whereNull('merged_into_id')
            ->whereKeyNot($group->id)
            ->tap($narrow)
            ->limit(self::POOL);

        return ProductGroup::query()
            ->fromSub($pool, 'product_groups')
            ->orderByRaw('similarity(title, ?) DESC', [$group->title])
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->toBase();
    }
}
