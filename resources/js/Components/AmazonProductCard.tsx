import { useState } from 'react'
import { useTranslations } from '../useTranslations'
import SaveToList from './SaveToList'

/** One of Amazon's own products for a search (App\Services\Amazon\AmazonSearch). */
export interface AmazonItem {
    asin: string
    title: string
    image: string | null
    url: string
}

/** Amazon's value in a page's shop filter: not a merchant id (AmazonSearch::FILTER). */
export const AMAZON_SHOP = 'amazon'

/**
 * Amazon's products among ours (owner, 2026-11-23: "mix the amazon products with the
 * other", mixed by relevance in every order and filter). Neither list scores the
 * other, so relevance is each list's own order, interleaved evenly: Amazon's best
 * match lands near our best, its second near our second, and so on down the page.
 * Used by the search page and the brand page.
 */
export function mixWithAmazon<T>(ours: T[], theirs: AmazonItem[]): ({ kind: 'ours'; g: T; index: number } | { kind: 'amazon'; item: AmazonItem })[] {
    const out: ({ kind: 'ours'; g: T; index: number } | { kind: 'amazon'; item: AmazonItem })[] = []
    const step = (ours.length + 1) / (theirs.length + 1)
    let j = 0

    for (let i = 0; i <= ours.length; i++) {
        while (j < theirs.length && Math.round((j + 1) * step) <= i) {
            out.push({ kind: 'amazon', item: theirs[j] })
            j++
        }
        if (i < ours.length) {
            out.push({ kind: 'ours', g: ours[i], index: i })
        }
    }

    return out
}

/**
 * An Amazon product among ours in the search grid (owner, 2026-11-23: "mix the
 * amazon products with the other", mixed by relevance in every order).
 *
 * Built like ProductCard so the grid reads as one list: the square picture, the
 * title, and the line where our cards show the price and the shop. That line says
 * where instead of how much: Amazon's price may not be shown without Amazon's own
 * API. The whole card is one plain anchor to the tagged product page (never our
 * redirector, Amazon's rule), sponsored, in a new tab. Since 2026-12-04 (owner) it has
 * the Save button too: the list keeps only the ASIN, and shows the title and picture
 * from `amazon_products` (WishlistItem::amazonProduct()).
 *
 * The picture is Amazon's own address, shown as it is; our image proxy refuses
 * Amazon. A picture that fails leaves the cream square rather than a broken glyph.
 */
export default function AmazonProductCard({ item, host }: { item: AmazonItem; host: string }) {
    const { t } = useTranslations()
    const [broken, setBroken] = useState(false)

    return (
        <article className="group relative flex flex-col overflow-hidden rounded-card border border-line bg-card transition hover:border-ink/30">
            <div className="relative aspect-square overflow-hidden bg-white">
                {item.image && !broken && (
                    <img
                        src={item.image}
                        alt=""
                        loading="lazy"
                        // Contain, not cover as ours: Amazon's pictures are packshots
                        // with text on the box, and a crop cuts the words.
                        className="h-full w-full object-contain p-2 transition group-hover:scale-[1.02]"
                        onError={() => setBroken(true)}
                    />
                )}

                {/* Top right of the picture, as on our own cards; above the card's link. */}
                <div className="absolute top-2 right-2 z-20">
                    <SaveToList source="amazon" externalId={item.asin} title={item.title} imageUrl={item.image} compact />
                </div>
            </div>

            <div className="flex flex-1 flex-col p-4">
                <h3 className="mt-1 line-clamp-2 text-sm font-medium">
                    <a href={item.url} target="_blank" rel="sponsored noopener nofollow">
                        {item.title}
                        <span className="absolute inset-0 z-10" aria-hidden />
                    </a>
                </h3>

                <div className="mt-auto pt-3">
                    <div className="flex items-baseline gap-2">
                        <span className="shrink-0 text-sm font-semibold">{t('product.check_on_amazon')}</span>
                        <span className="min-w-0 truncate text-sm text-ink-soft">{host}</span>
                    </div>
                </div>
            </div>
        </article>
    )
}
