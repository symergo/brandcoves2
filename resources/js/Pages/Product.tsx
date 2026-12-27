import { Head, Link, usePage } from '@inertiajs/react'
import { useEffect, useState } from 'react'
import type { SharedProps } from '../types'
import { formatBudget, formatPrice } from '../types'
import { useTranslations } from '../useTranslations'
import Badge from '../Components/Badge'
import { buttonClasses } from '../Components/Button'
import RecentlyViewed from '../Components/RecentlyViewed'
import ShareMenu from '../Components/ShareMenu'
import { record as recordView } from '../recentlyViewed'
import SaveToList from '../Components/SaveToList'
import AlertButton from '../Components/AlertButton'
import type { AlertState } from '../Components/AlertButton'
import ToolIcon from '../Components/ToolIcon'
import CoveIcon from '../Components/CoveIcon'
import { hasResized, pictureAttributes, type ShopSizes } from '../imageUrl'

interface Offer {
    id: number
    merchant: string
    merchantLogo: string | null
    price: number | null
    currency: string
    availability: string
    isBuyable: boolean
    title: string
    url: string
    /** True where the programme requires an unobscured link (Amazon). */
    direct: boolean
    /** Set only on direct links, which bypass the click-recording redirector. */
    beacon: string | null
    needsPriceTimestamp: boolean
    /** The day a shop last confirmed this offer, when too long ago to say "in stock". */
    checkedOn: string | null
}

interface RowProduct {
    id: number
    title: string
    image: string | null
    price: number | null
    url: string
}

interface Props {
    product: {
        id: number
        title: string
        /** The heading shown: a written display title, or the feed title cut short. */
        shortTitle?: string
        brand: string | null
        /** The brand's own page, when it has one. Null for most brands. */
        brandUrl: string | null
        image: string | null
        /** Signed address of our resized WebP copies; null keeps `image` as it is. */
        imageToken?: string | null
        /** The shop's own picture per width, where its server takes a size (ShopImageSizes). */
        imageSizes?: ShopSizes
        category: string | null
        minPrice: number | null
        maxPrice: number | null
        /** The best offer's price before its last change; what the discount is against. */
        previousPrice: number | null
        discountPercent: number | null
        inStock: boolean
        merchantCount: number
        identityKind: string | null
        ean: string | null
    }
    offers: Offer[]
    /** An editor's interests and taste poles (2026-09-30); empty lists when untagged. */
    giftTags?: {
        interests: { value: string; label: string; url: string }[]
        vibes: { value: string; label: string; url: string }[]
        /** The gift landing pages it belongs on (2026-11-24): "papa die graag kookt". */
        pages?: { label: string; url: string }[]
    }
    alert: AlertState
    /** The same product on Amazon by its matched ASIN, shown among the offers without a price. */
    amazonLink?: { url: string; host: string; icon: string; title: string } | null
    /**
     * What the shops answered when the page asked them again, after it was shown.
     * Null when nothing needed asking. See docs/features/offer-freshness.md.
     */
    liveCheck?: {
        product: Pick<Props['product'], 'minPrice' | 'maxPrice' | 'previousPrice' | 'discountPercent' | 'inStock' | 'merchantCount'>
        offers: Offer[]
        similar: RowProduct[]
    } | null
    /**
     * The shop's own description, in paragraphs, plus whose it is. Null when no
     * offer on this group carries one worth a section — see ProductDescription.
     */
    description: { paragraphs: string[]; merchant: string } | null
    /**
     * People and Coves around the product (roadmap step 3). `savedBy` is null
     * below the threshold that stops a count pointing at one person's list;
     * see ProductSignals.
     */
    signals: {
        savedBy: number | null
        coveCount: number
        coves: { title: string; url: string }[]
        band: { euros: number; url: string } | null
        /** Kept on the same lists as this one by enough different people. */
        alsoOn: RowProduct[]
    }
}

/**
 * Report a click on a direct link.
 *
 * Links that go through our redirector are recorded server-side. Links that
 * must be direct anchors — Amazon requires unobscured Associates links — have
 * no server hop, so the browser reports the click instead.
 *
 * sendBeacon rather than fetch: it survives the page being replaced by the
 * navigation that fires it, which a normal request often does not. Fired on
 * mousedown rather than click so it is queued before the browser starts
 * unloading. Failure loses one analytics row and never the sale.
 */
function reportClick(offer: Offer): void {
    if (!offer.direct || !offer.beacon) return

    try {
        navigator.sendBeacon?.(
            offer.beacon,
            new Blob([JSON.stringify({ offer: offer.id })], { type: 'application/json' }),
        )
    } catch {
        // Analytics must never break an outbound click.
    }
}

export default function Product({ product: stored, offers: storedOffers, giftTags, alert, amazonLink, liveCheck, description, signals }: Props) {
    // The page is shown with what we have stored; the shops' answer, when it comes, takes its place.
    const product = { ...stored, ...liveCheck?.product }
    const offers = liveCheck?.offers ?? storedOffers
    const similar = liveCheck?.similar ?? []
    const { market, seoTitle, canonical } = usePage<SharedProps>().props
    const { t, n } = useTranslations()
    // Which picture's resized address failed, not a flag: Inertia keeps this
    // component mounted from one product page to the next, and a flag would
    // carry one product's failure over to the next product's picture.
    const [failedImage, setFailedImage] = useState<string | null>(null)
    // The shop's own text is long; four lines are shown until somebody asks for the rest.
    const [wholeDescription, setWholeDescription] = useState(false)
    // The cheapest offer that can be bought: its button also stands beside the price.
    const best = offers.find((offer) => offer.isBuyable) ?? null
    const soldOut = offers.length > 0 && best === null
    const soldOutShops = [...new Set(offers.map((offer) => offer.merchant))]
    const resizedFailed = hasResized(product.imageToken, product.imageSizes) && failedImage === product.image

    // Remembered on this device, for the "you looked at" band. After mount,
    // because storage does not exist on the SSR container.
    useEffect(() => {
        recordView(market.key, {
            id: product.id,
            title: product.title,
            image: product.image,
            price: product.minPrice,
            url: `/${market.key}/p/${product.id}`,
        })
    }, [market.key, product.id, product.title, product.image, product.minPrice])

    return (
        <>
            {/*
              The listing title, which is not the heading.

              `product.title` is the cleaned <h1> — full length, no shop count.
              The tab and the search listing get the server's cut-to-fit version
              with "at N shops" on the end, so this tag and the og:title Blade
              rendered are the same string. See ProductTitle.
            */}
            <Head title={seoTitle ?? product.title} />

            <div className="grid gap-10 lg:grid-cols-2">
                <div className="rounded-card border border-line bg-card p-8">
                    {product.image && (
                        <img
                            /*
                              The shop's own picture at 640 wide on a 1x screen
                              and 960 on a 2x one, where its server takes a size
                              (ShopImageSizes); our proxy's copies if it is ever
                              switched back on. If the resized address fails,
                              the shop's plain URL takes over.
                            */
                            {...pictureAttributes(
                                product.image,
                                product.imageToken,
                                resizedFailed,
                                640,
                                '(min-width: 1024px) 512px, calc(100vw - 6rem)',
                                [320, 480, 640, 960],
                                product.imageSizes,
                            )}
                            onError={() => setFailedImage(product.image)}
                            alt={product.title}
                            /*
                              The largest thing on the page and the first the
                              eye lands on, so it is fetched first and given
                              its box up front: without a size the layout
                              shifted as it landed, on the site's highest-intent
                              template. 4:3, capped at the same 24rem as
                              before; `object-contain` keeps any feed image
                              inside it.
                            */
                            width={512}
                            height={384}
                            fetchPriority="high"
                            className="mx-auto aspect-[4/3] max-h-96 w-full object-contain"
                        />
                    )}
                </div>

                <div>
                    {/*
                      A link only where the brand has a page. Slugifying the
                      name here would link every product confidently to a 404,
                      because most brands never reach `pageworthy()` — so the
                      server answers that question and sends a URL or a null.
                    */}
                    {product.brand && (
                        <div className="text-sm tracking-wide text-ink-soft uppercase">
                            {product.brandUrl ? (
                                <Link href={product.brandUrl} className="hover:text-accent">
                                    {product.brand}
                                </Link>
                            ) : (
                                product.brand
                            )}
                        </div>
                    )}
                    {/*
                      The display title as the heading (owner, 2026-11-12): a
                      shop's feed title ran to four lines of keywords. The full
                      title stays on the page, small, for whoever needs the
                      exact variant, and in the document title.
                    */}
                    <h1 className="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{product.shortTitle ?? product.title}</h1>
                    {product.shortTitle && product.shortTitle !== product.title && (
                        <p className="mt-2 text-sm text-ink-soft">{product.title}</p>
                    )}

                    {/*
                      What it is a gift for, and which way its taste goes
                      (owner, 2026-09-30). Each opens Find a gift with that one
                      answer filled in: a gift search, not a word search. Only
                      an editor's tags.
                    */}
                    {giftTags && (giftTags.interests.length > 0 || giftTags.vibes.length > 0) && (
                        <ul aria-label={t('product.gift_tags')} className="mt-3 flex flex-wrap gap-1.5">
                            {giftTags.interests.map((interest) => (
                                <li key={interest.value}>
                                    <Link
                                        href={interest.url}
                                        className="inline-flex items-center rounded-full border border-accent/40 bg-accent/5 px-2.5 py-0.5 text-sm text-accent-dark hover:border-accent"
                                    >
                                        {interest.label}
                                    </Link>
                                </li>
                            ))}
                            {giftTags.vibes.map((vibe) => (
                                <li key={vibe.value}>
                                    <Link
                                        href={vibe.url}
                                        className="inline-flex items-center rounded-full border border-line px-2.5 py-0.5 text-sm text-ink-soft hover:border-ink hover:text-ink"
                                    >
                                        {vibe.label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                    {/* Where this product sits among the gift pages per person (2026-11-24): their
                        way in from the catalogue. Plain links, so a crawler follows them too. */}
                    {giftTags?.pages && giftTags.pages.length > 0 && (
                        <p className="mt-2 text-sm text-ink-soft">
                            {t('product.good_gift_for')}{' '}
                            {giftTags.pages.map((page, i) => (
                                <span key={page.url}>
                                    {i > 0 && ', '}
                                    <Link href={page.url} className="text-accent-dark hover:text-ink">
                                        {page.label}
                                    </Link>
                                </span>
                            ))}
                        </p>
                    )}

                    {/*
                      The price is the fact, so it is the biggest thing here.
                      It used to share the title's size and weight exactly, on
                      a page whose whole job is to answer "what does it cost" —
                      one step up, one step down, and tabular figures so a
                      price does not jog when it changes.
                    */}
                    {/* Sold out takes the price's place: a price nobody can pay is not the answer. */}
                    {soldOut && (
                        <p role="status" className="mt-5 text-xl font-semibold sm:text-2xl">
                            {soldOutShops.length === 1
                                ? t('product.sold_out_at', { shop: soldOutShops[0] })
                                : t('product.sold_out_everywhere')}
                        </p>
                    )}
                    {!soldOut && product.minPrice !== null && (
                        <div className="mt-5 flex flex-wrap items-baseline gap-3">
                            <span className="text-3xl font-semibold tabular-nums sm:text-4xl">{formatPrice(product.minPrice, market)}</span>

                            {product.discountPercent !== null && product.previousPrice && (
                                <>
                                    <Badge tone="discount">
                                        {t('product.off', { percent: product.discountPercent })}
                                    </Badge>
                                    {/*
                                      Against our own previous price, never a
                                      merchant's "was" price — those are
                                      frequently fiction.
                                    */}
                                    <span className="text-sm text-ink-soft">
                                        {t('product.typical_price', {
                                            price: formatPrice(product.previousPrice, market),
                                        })}
                                    </span>
                                </>
                            )}
                        </div>
                    )}

                    {/*
                      The range and the shops, then the way down to them. The
                      big number above stays the lowest price: it is the answer
                      to "what does it cost". The range says the rest.
                    */}
                    {!soldOut && <p className="mt-2 text-sm text-ink-soft">
                        {product.merchantCount > 1 ? (
                            <>
                                {product.maxPrice !== null && product.minPrice !== null && product.maxPrice > product.minPrice && (
                                    <span className="tabular-nums">
                                        {formatPrice(product.minPrice, market)} – {formatPrice(product.maxPrice, market)} ·{' '}
                                    </span>
                                )}
                                {t('product.from_shops', { count: n(product.merchantCount) })} ·{' '}
                                <a href="#offers" className="font-medium text-accent-dark hover:text-ink">
                                    {t('product.view_shops')}
                                </a>
                            </>
                        ) : (
                            t('product.one_shop')
                        )}
                    </p>}

                    <div className="mt-5 flex flex-wrap items-start gap-3">
                        {/*
                          "Naar de winkel" beside the price (site review,
                          2026-11-12): it stood only in the offers table, a
                          screen further down. Same link, same rel, same click
                          report as the row it copies.
                        */}
                        {best && (
                            <a
                                href={best.url}
                                rel="sponsored noopener nofollow"
                                target="_blank"
                                onMouseDown={() => reportClick(best)}
                                className={buttonClasses('primary', 'md')}
                            >
                                {t('product.go_to_shop')} <span aria-hidden="true">→</span>
                            </a>
                        )}
                        <SaveToList groupId={product.id} />
                        <AlertButton groupId={product.id} alert={alert} inStock={product.inStock} />
                        {/*
                          The share sheet, on the page people actually send to
                          a group chat. It existed on the quiz alone; the
                          canonical URL is what gets shared, never the address
                          bar, so a retitled product's link still resolves.
                        */}
                        <ShareMenu url={canonical} text={product.title} label={t('nav.share')} />
                    </div>

                    {/*
                      The people and the Coves: what makes this page a place
                      rather than a click-out. Each line only when it has
                      something true to say.
                    */}
                    {(signals.savedBy !== null || signals.coveCount > 0) && (
                        <p className="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                            {signals.savedBy !== null && (
                                <span className="inline-flex items-center gap-1.5">
                                    <ToolIcon name="wishlist" className="h-4 w-4 text-accent" />
                                    {t('product.saved_by', { count: n(signals.savedBy) })}
                                </span>
                            )}
                            {signals.coveCount > 0 && (
                                <span className="inline-flex items-center gap-1.5">
                                    <CoveIcon name="all" className="h-4 w-4 text-accent" />
                                    {signals.coveCount === 1
                                        ? t('product.found_in_one')
                                        : t('product.found_in', { count: n(signals.coveCount) })}
                                </span>
                            )}
                        </p>
                    )}

                    {(signals.coves.length > 0 || product.brandUrl || signals.band) && (
                        <div className="mt-4">
                            <p className="text-xs font-medium tracking-wide text-ink-soft uppercase">{t('product.related')}</p>
                            <ul className="mt-2 flex flex-wrap gap-2">
                                {signals.coves.map((cove) => (
                                    <RelatedChip key={cove.url} href={cove.url} label={cove.title} />
                                ))}
                                {product.brandUrl && product.brand && (
                                    <RelatedChip href={product.brandUrl} label={t('product.more_from', { brand: product.brand })} />
                                )}
                                {signals.band && (
                                    <RelatedChip
                                        href={signals.band.url}
                                        label={t('product.under', { price: formatBudget(signals.band.euros * 100, market) })}
                                    />
                                )}
                            </ul>
                        </div>
                    )}

                    {product.ean && (
                        <p className="mt-6 text-xs text-ink-soft">
                            {t('product.barcode')}: <code>{product.ean}</code>
                        </p>
                    )}
                </div>
            </div>

            {/* Sold out everywhere: the same kind of thing that can be bought (SimilarInStock). */}
            {similar.length > 0 && <ProductRow id="similar-heading" title={t('product.similar_in_stock')} products={similar} />}

            {/*
              The offer table IS the product. Everything above gives it context.
            */}
            {/*
              Often on the same lists (roadmap step 4, engine G): what people
              keep beside this, counted in different people. Under the
              details, before the offers: it is where a gift-giver who is not
              sure about this one looks next.
            */}
            {signals.alsoOn.length > 0 && <ProductRow id="also-on-heading" title={t('product.also_on')} products={signals.alsoOn} />}

            <section id="offers" className="mt-12 scroll-mt-8">
                <h2 className="mb-4 text-xl font-semibold">{t('product.all_offers')}</h2>

                {offers.length === 0 && !amazonLink ? (
                    <p className="rounded-card border border-line bg-card p-6 text-ink-soft">
                        {t('product.unavailable')}
                    </p>
                ) : (
                    <ul className="divide-y divide-line overflow-hidden rounded-card border border-line bg-card">
                        {/*
                          Amazon (owner, 2026-11-23): the same product by its
                          matched ASIN, first among the offers ("put the amazon
                          row on the product page first"), drawn like every other
                          shop's row: Amazon's logo, the storefront as the shop's
                          name (amazon.com.be), the title under it, and the very
                          same button. Where the others show a price and stock it
                          says those are on Amazon: Amazon's price may not be shown
                          or kept without its own API (AmazonMatches).
                        */}
                        {amazonLink && (
                            <li className="flex flex-wrap items-center gap-4 p-4">
                                <img
                                    src={amazonLink.icon}
                                    alt=""
                                    width={20}
                                    height={20}
                                    className="h-5 w-5 rounded bg-white"
                                    onError={(e) => { e.currentTarget.style.display = 'none' }}
                                />

                                <div className="min-w-0 flex-1">
                                    <div className="font-medium">{amazonLink.host}</div>
                                    <div className="truncate text-xs text-ink-soft">{amazonLink.title}</div>
                                </div>

                                <div className="text-right text-xs text-ink-soft">{t('product.amazon_no_price')}</div>

                                <a
                                    href={amazonLink.url}
                                    rel="sponsored noopener nofollow"
                                    target="_blank"
                                    className={buttonClasses('primary', 'md')}
                                >
                                    {t('product.go_to_shop')}
                                </a>
                            </li>
                        )}

                        {offers.map((offer) => (
                            <li key={offer.id} className="flex flex-wrap items-center gap-4 p-4">
                                {offer.merchantLogo && (
                                    <img
                                        src={offer.merchantLogo}
                                        alt=""
                                        width={20}
                                        height={20}
                                        className="h-5 w-5 rounded"
                                        onError={(e) => { e.currentTarget.style.display = 'none' }}
                                    />
                                )}

                                <div className="min-w-0 flex-1">
                                    <div className="font-medium">{offer.merchant}</div>
                                    <div className="truncate text-xs text-ink-soft">{offer.title}</div>
                                </div>

                                <div className="text-right">
                                    {offer.price !== null && (
                                        <div className="text-lg font-semibold">
                                            {formatPrice(offer.price, market)}
                                        </div>
                                    )}
                                    <div className={`text-xs ${offer.isBuyable && !offer.checkedOn ? 'text-sage' : 'text-ink-soft'}`}>
                                        {!offer.isBuyable
                                            ? t('product.out_of_stock')
                                            : offer.checkedOn
                                              ? t('product.checked_on', { date: offer.checkedOn })
                                              : t('product.in_stock')}
                                    </div>
                                    {/*
                                      Required where the programme mandates it
                                      (Amazon): the price may have moved since we
                                      fetched it, and saying so is the condition
                                      of being allowed to show it at all.
                                    */}
                                    {offer.needsPriceTimestamp && (
                                        <div className="mt-0.5 text-2xs text-ink-soft">
                                            {t('product.price_as_of')}
                                        </div>
                                    )}
                                </div>

                                <a
                                    href={offer.url}
                                    // Outbound affiliate link: sponsored is the
                                    // correct rel, and noopener is mandatory on
                                    // any target=_blank to a third party.
                                    rel="sponsored noopener nofollow"
                                    target="_blank"
                                    onMouseDown={() => reportClick(offer)}
                                    className={
                                        offer.isBuyable
                                            ? buttonClasses('primary', 'md')
                                            : buttonClasses('secondary', 'md', 'pointer-events-none opacity-50')
                                    }
                                >
                                    {t('product.go_to_shop')}
                                </a>
                            </li>
                        ))}

                    </ul>
                )}

                <p className="mt-3 text-xs text-ink-soft">{t('product.disclosure')}</p>
            </section>

            {/*
              The shop's own words, below the offers.

              Above them it would push the one thing this page exists for — who
              sells it and for how much — off the first screen, behind several
              hundred words of somebody else's marketing copy. Below, it is
              where a shopper who has seen the prices and wants to know what the
              thing actually *is* goes looking.

              Rendered as text, never as HTML. The paragraphs arrive already
              stripped: this column comes from third-party feeds, and one Awin
              advertiser ships unbalanced tags in it.
            */}
            {description && (
                <section className="mt-12" aria-labelledby="product-description">
                    <h2 id="product-description" className="mb-4 text-xl font-semibold">
                        {t('product.description_heading')}
                    </h2>

                    <div className="rounded-card border border-line bg-card p-6">
                        {/*
                          A measure. Every editorial page caps its prose near
                          seventy characters and this one ran the full column
                          — about 140 a line on a desktop, for up to 1800
                          characters of a shop's marketing copy.
                        */}
                        {/* All of it is in the page; four lines are shown until asked (site review, 2026-11-12). */}
                        <div className={`max-w-2xl space-y-3 leading-relaxed text-ink-soft ${wholeDescription ? '' : 'line-clamp-4'}`}>
                            {description.paragraphs.map((paragraph, i) => (
                                <p key={i}>{paragraph}</p>
                            ))}
                        </div>
                        <button
                            type="button"
                            aria-expanded={wholeDescription}
                            onClick={() => setWholeDescription((v) => !v)}
                            className="mt-3 text-sm font-medium text-accent-dark underline hover:text-ink"
                        >
                            {wholeDescription ? t('product.read_less') : t('product.read_more')}
                        </button>

                        {/*
                          Named, because it is a quotation. Unattributed it
                          reads as our own editorial voice — a claim we cannot
                          stand behind, since "the best headphones you will ever
                          own" is the shop's opinion and not ours.
                        */}
                        <p className="mt-4 text-xs text-ink-soft/80">
                            {t('product.description_source', { shop: description.merchant })}
                        </p>
                    </div>
                </section>
            )}

            {/* What this visitor looked at before this one. Client-side only. */}
            <RecentlyViewed excludeId={product.id} className="mt-12" />
        </>
    )
}

function ProductRow({ id, title, products }: { id: string; title: string; products: RowProduct[] }) {
    const { market } = usePage<SharedProps>().props

    return (
        <section className="mt-12" aria-labelledby={id}>
            <h2 id={id} className="mb-4 text-xl font-semibold">{title}</h2>
            <ul className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                {products.map((other) => (
                    <li key={other.id}>
                        <Link href={other.url} className="group block">
                            <div className="aspect-square overflow-hidden rounded-lg border border-line bg-card">
                                {other.image && (
                                    <img src={other.image} alt="" loading="lazy" className="h-full w-full object-contain transition group-hover:scale-105" />
                                )}
                            </div>
                            <div className="mt-2 line-clamp-2 text-sm group-hover:text-accent">{other.title}</div>
                            {other.price !== null && (
                                <div className="text-sm font-medium tabular-nums">{formatPrice(other.price, market)}</div>
                            )}
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    )
}

function RelatedChip({ href, label }: { href: string; label: string }) {
    return (
        <li>
            <Link
                href={href}
                className="inline-flex min-h-9 items-center rounded-full border border-line bg-card px-3 text-sm hover:border-ink"
            >
                {label}
            </Link>
        </li>
    )
}
