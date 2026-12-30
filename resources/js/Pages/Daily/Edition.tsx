import { Head, Link, usePage } from '@inertiajs/react'
import { useState } from 'react'
import type { Cents, SharedProps } from '../../types'
import { formatPrice } from '../../types'
import { ensureCsrfToken } from '../../http'
import PreviewBanner from '../../Components/PreviewBanner'
import Badge from '../../Components/Badge'
import ToolIcon from '../../Components/ToolIcon'
import SceneIllustration, { type SceneKey } from '../../Components/SceneIllustration'
import { useTranslations } from '../../useTranslations'
import CoveSubscribe from '../../Components/CoveSubscribe'
import CoveRail, { type Rail } from '../../Components/CoveRail'
import NextCoves from '../../Components/NextCoves'
import DayLeaf, { isoDay } from '../../Components/DayLeaf'
import { FindCard, FindFigure, FindsStrip, type CoveFind } from '../../Components/CoveFinds'
import { buttonClasses } from '../../Components/Button'
import ShareMenu from '../../Components/ShareMenu'
import SaveCove, { type SaveCoveState } from '../../Components/SaveCove'
import AmazonProductCard, { type AmazonItem } from '../../Components/AmazonProductCard'

interface Find extends CoveFind {
    merchantCount: number
    discountPercent: number | null
    mindblown: number
    meh: number
}

interface Props {
    /** Save into My Coves; see docs/features/saved-coves.md. */
    saveCove: SaveCoveState
    preview?: boolean

    edition: {
        id: number
        date: string
        label: string
        theme: string
        /**
         * The <title>, which is a search result rather than a headline — the
         * editorial name plus a phrase people actually search for. The h1 below
         * uses `theme`, and deliberately: they are different jobs.
         */
        seoTitle: string
        blurb: string | null
        isToday: boolean
        /**
         * Paragraphs of HTML, links already resolved server-side, each
         * carrying the ids of the products that paragraph names.
         */
        editorial: { html: string; groupIds: number[] }[]
    }
    finds: Find[]
    /** Amazon's products on a day our catalogue could not fill; no price (EditionPresenter::amazon()). */
    amazon?: { host: string; items: AmazonItem[] } | null
    guide: {
        title: string
        intro: string | null
        url: string
        itemCount: number
        searchVolume: number
        scene: SceneKey
    } | null
    deals: {
        id: number
        title: string
        image: string | null
        price: Cents | null
        was: Cents | null
        discountPercent: number | null
        url: string
    }[]
    /**
     * Where to go next: the Gift Cove, the recent editions, more products from
     * the categories today's finds are in. The editions band replaced the
     * archive strip that used to run across the bottom of this page — same
     * query, same links, one copy.
     */
    rail: Rail
}

export default function Edition({ preview = false, edition, finds, amazon = null, guide, deals, rail, saveCove }: Props) {
    const { market, canonical } = usePage<SharedProps>().props
    const { t, n } = useTranslations()

    const [reactions, setReactions] = useState<Record<number, string>>({})
    const [counts, setCounts] = useState<Record<number, { mindblown: number; meh: number }>>(
        Object.fromEntries(finds.map((f) => [f.id, { mindblown: f.mindblown, meh: f.meh }])),
    )

    const react = async (pickId: number, reaction: 'mindblown' | 'meh') => {
        const response = await fetch(`/${market.key}/picks/${pickId}/react`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': await ensureCsrfToken(),
                Accept: 'application/json',
            },
            body: JSON.stringify({ reaction }),
        })

        if (!response.ok) return

        const data = await response.json()
        // Updater form: two quick reactions on different cards resolve in
        // either order, and spreading the state captured at the first press
        // would drop whichever landed second.
        setReactions((prev) => ({ ...prev, [pickId]: data.mine }))
        setCounts((prev) => ({ ...prev, [pickId]: { mindblown: data.mindblown, meh: data.meh } }))
    }

    /*
     * One lookup, so a paragraph naming a product can find it without scanning
     * the list per token.
     */
    const byGroup: Record<number, Find> = Object.fromEntries(finds.map((f) => [f.groupId, f]))

    const named = new Set(edition.editorial.flatMap((block) => block.groupIds))

    /*
      Six, because the grid is three wide and two rows is where it ends.

      `picks.per_day` is 6 too, so on a current edition this slice takes
      nothing. It is here for the ones it cannot govern: editions built when the
      count was 7, and plans that carry live Amazon items on top of their
      catalogue picks. Without it either puts a single card alone on a third
      row, which reads as a product that failed to load rather than the end of
      the list.
    */
    const rest = finds.filter((find) => !named.has(find.groupId)).slice(0, 6)

    /*
      Where this edition stands among the newest ones. The band holds the
      newest editions without a gap, so the first one older than this page is
      the one before it; an edition older than all of them has no "previous"
      here, and offers the newest instead.
    */
    const others = (rail.coves?.coves ?? []).map((cove) => ({ ...cove, day: isoDay(cove.date) ?? '' }))
    const previous = others.find((cove) => cove.day !== '' && cove.day < edition.date)
    const newer = others.find((cove) => cove.day > edition.date)
    const daily = `/${market.key}/${market.coveSegment}`

    // Tomorrow is only promised on the day itself: the newest edition can be
    // days old when a morning failed, and before nine it is yesterday's.
    const tomorrow = !newer && edition.isToday
    const leafDay = newer?.day ?? previous?.day

    const reactionButtons = (find: Find) =>
        (['mindblown', 'meh'] as const).map((kind) => (
            <button
                key={kind}
                type="button"
                aria-pressed={reactions[find.id] === kind}
                aria-label={`${t(kind === 'mindblown' ? 'daily.react_up' : 'daily.react_down')} (${n(counts[find.id]?.[kind] ?? 0)})`}
                title={t(kind === 'mindblown' ? 'daily.react_up' : 'daily.react_down')}
                className={`inline-flex min-h-10 items-center gap-1.5 rounded-full border px-3 py-1 text-sm sm:min-h-0 ${
                    reactions[find.id] === kind ? 'border-accent' : 'border-line'
                }`}
                onClick={() => react(find.id, kind)}
            >
                {/* The thumbs Find a gift uses, not the emoji (2026-09-27): see ToolIcon's header. */}
                <ToolIcon name={kind === 'mindblown' ? 'thumbsUp' : 'thumbsDown'} className="h-5 w-5" flat />
                {n(counts[find.id]?.[kind] ?? 0)}
            </button>
        ))

    /*
      Three across beside the rail, and the count of picks follows the grid
      rather than the other way round: `picks.per_day` is 6 so that these are
      two full rows. The action row wraps, because between `lg` and about
      1200px the card is briefly 197px.
    */
    const findsGrid = rest.length > 0 && (
        <section className="mt-10">
            <h2 className="gc-display text-3xl">{t(named.size > 0 ? 'daily.finds_more' : 'daily.finds_here')}</h2>

            <ul className="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {rest.map((find) => (
                    <FindCard key={find.id} find={find} actions={reactionButtons(find)} />
                ))}
            </ul>
        </section>
    )

    const amazonGrid = amazon && amazon.items.length > 0 && (
        <section className="mt-10">
            <h2 className="gc-display text-3xl">{t('daily.amazon_title')}</h2>
            <ul className="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {amazon.items.map((item) => (
                    <li key={item.asin}>
                        <AmazonProductCard item={item} host={amazon.host.replace(/^www\./, '')} />
                    </li>
                ))}
            </ul>
        </section>
    )

    /*
      The opening, across both columns: the day on its leaf, the theme as
      large as the home page's headline, the two things to do with it, and
      everything in it in one row (2026-12-29). This is where the morning mail
      lands somebody, and it used to be a line of small print over two
      paragraphs of text.
    */
    const header = (
        <header>
            <div className="flex items-center gap-4">
                <DayLeaf date={edition.date} size="md" />
                <div>
                    <p className="font-medium">{t('coves.daily_heading')}</p>
                    {/* Every edition, from any one of them (owner, 2026-10-02). */}
                    <Link
                        href={`${daily}/archive`}
                        className="inline-flex min-h-11 items-center text-sm text-accent-dark hover:text-ink sm:min-h-0"
                    >
                        {t('coves.daily_all')} →
                    </Link>
                </div>
            </div>

            <div className="mt-4 flex flex-wrap items-end justify-between gap-x-10 gap-y-5">
                <div className="max-w-3xl min-w-0">
                    <h1 className="text-4xl break-words sm:text-6xl">{edition.theme}</h1>
                    {edition.blurb && <p className="mt-3 text-lg text-ink-soft">{edition.blurb}</p>}
                </div>
                {/* The share sheet, on a page written to be sent on. */}
                <div className="flex flex-wrap items-center gap-3">
                    <ShareMenu
                        url={canonical}
                        text={edition.theme}
                        label={t('nav.share')}
                        align="left"
                        triggerClassName={buttonClasses('primary', 'md')}
                    />
                    <SaveCove state={saveCove} />
                </div>
            </div>

            {/* Without an article the grid below is this same list, with the thumbs. */}
            {named.size > 0 && <FindsStrip finds={finds} label={t('daily.finds_here')} />}
        </header>
    )

    /*
      The editorial.

      dangerouslySetInnerHTML, deliberately and narrowly: this HTML is built by
      CoveMarkup, which escapes the model's text FIRST and then emits only its
      own <a> tags pointing at allowlisted destinations. The model cannot
      introduce a tag or a URL — see CoveMarkupTest, which asserts both.
    */
    const article = edition.editorial.length > 0 && (
        <div className="leading-relaxed text-ink sm:text-lg sm:leading-relaxed">
            {edition.editorial.map((block, i) => (
                <div key={i}>
                    <p
                        className="mt-3 [&_a]:underline"
                        dangerouslySetInnerHTML={{ __html: block.html }}
                    />

                    {/*
                      The products this paragraph is about, right under it. The
                      token in the copy is the writer saying which those are.
                    */}
                    {block.groupIds
                        .map((id) => byGroup[id])
                        .filter(Boolean)
                        .map((find) => (
                            <FindFigure key={find.id} find={find} actions={reactionButtons(find)} />
                        ))}
                </div>
            ))}
        </div>
    )

    const guideCard = guide && (
        <section className="mt-10 flex items-start gap-4 rounded-card border border-line bg-card p-5">
            <SceneIllustration name={guide.scene} className="h-16 w-22 shrink-0 sm:h-20 sm:w-28" />
            <div className="min-w-0">
                <h2 className="text-sm font-medium text-ink-soft">{t('daily.guide_title')}</h2>
                <Link href={guide.url} className="gc-display mt-1 block text-2xl hover:underline">
                    {guide.title}
                </Link>
                {guide.intro && <p className="mt-2 line-clamp-3 text-ink-soft">{guide.intro}</p>}
                {/*
                  Stated plainly. "We wrote this because people searched for it
                  here" is both the honest reason and a fact no competitor has.
                */}
                {guide.searchVolume > 0 && (
                    <p className="mt-2 text-xs text-ink-soft">
                        {t('daily.guide_why', { count: n(guide.searchVolume) })}
                    </p>
                )}
            </div>
        </section>
    )

    /*
      The end of the article, before the rail stacks under it on a phone:
      send it on, know there is another one tomorrow (or, on an old edition,
      which one is the newest; or, when neither is true, only the one before),
      have it mailed.

      Somebody who has just read today's Cove is the one person with evidence
      that tomorrow's is worth an inbox slot, which is why the signup comes
      after the reading. It stood below the other editions as well until
      2026-12-29; on a phone that was past two more screens of products.
    */
    const ending = (
        <section className="mt-12 grid grid-cols-1 gap-5" aria-label={t(tomorrow ? 'daily.ending' : 'daily.share_title')}>
            <div className={`grid grid-cols-1 gap-5 ${tomorrow || leafDay ? 'sm:grid-cols-2' : ''}`}>
                <div className="flex flex-col items-start rounded-card border border-line bg-card p-5 sm:p-6">
                    <h2 className="gc-display text-2xl sm:text-3xl">{t('daily.share_title')}</h2>
                    <p className="mt-1 mb-4 text-ink-soft">{t('daily.share_body')}</p>
                    <div className="mt-auto">
                        <ShareMenu
                            url={canonical}
                            text={edition.theme}
                            label={t('nav.share')}
                            align="left"
                            triggerClassName={buttonClasses('secondary', 'md')}
                        />
                    </div>
                </div>

                {(tomorrow || leafDay) && (
                    <div className={`flex gap-5 rounded-card border border-line bg-card p-5 sm:p-6 ${tomorrow || newer ? 'items-start' : 'items-center'}`}>
                        {tomorrow ? (
                            <DayLeaf label={t('daily.tomorrow')} size="md">
                                ?
                            </DayLeaf>
                        ) : (
                            <DayLeaf date={leafDay} size="md" />
                        )}
                        <div className="min-w-0">
                            {(tomorrow || newer) && (
                                <h2 className="gc-display text-2xl sm:text-3xl">{t(newer ? 'daily.newer_title' : 'daily.tomorrow_title')}</h2>
                            )}
                            {newer && (
                                <Link href={newer.url} className="mt-1 flex min-h-11 items-center font-medium text-accent-dark hover:text-ink">
                                    {newer.title} →
                                </Link>
                            )}
                            {previous && (
                                <Link href={previous.url} className="mt-1 flex min-h-11 items-center text-accent-dark hover:text-ink">
                                    {t('daily.previous', { title: previous.title })} →
                                </Link>
                            )}
                        </div>
                    </div>
                )}
            </div>

            <CoveSubscribe source="daily" />
        </section>
    )

    const sidebar = (
        <>
            {/*
              The Gift Cove, the rest of the column, and more of what today's
              edition is about — the same three blocks a persona and an article
              carry, in the same order. See Components/CoveRail.
            */}
            <CoveRail rail={rail} />

            {/*
              The sharpest drops we have seen lately.

              Below the rail's own blocks rather than above them. This is the
              one part of the sidebar that is not about what to read next, and
              it is the only Cove page that has it — an edition is dated, so
              "what is cheap this fortnight" belongs beside it in a way it does
              not beside a persona that stands for a year.

              "Newest highest" is two orderings that fight — the deepest
              discount may be a month old — so it is sorted by discount inside a
              recency window. Every figure is against our own previous price,
              never a shop's crossed-out price.
            */}
            {deals.length > 0 && (
                <section className="rounded-card border border-line bg-card p-4">
                    <h2 className="text-sm font-medium text-ink-soft">{t('daily.deals_title')}</h2>
                    <p className="mt-1 text-xs text-ink-soft">{t('daily.deals_hint')}</p>

                    <ul className="mt-3 divide-y divide-line">
                        {deals.map((deal) => (
                            <li key={deal.id} className="py-3 first:pt-0 last:pb-0">
                                <Link href={deal.url} className="flex items-center gap-3 group">
                                    {deal.image && (
                                        <img
                                            src={deal.image}
                                            alt=""
                                            loading="lazy"
                                            className="h-12 w-12 shrink-0 object-contain"
                                        />
                                    )}
                                    <span className="min-w-0 flex-1">
                                        <span className="line-clamp-2 text-sm group-hover:underline">
                                            {deal.title}
                                        </span>
                                        <span className="mt-1 flex items-baseline gap-2">
                                            {deal.price !== null && (
                                                <span className="text-sm font-semibold">
                                                    {formatPrice(deal.price, market)}
                                                </span>
                                            )}
                                            {deal.was !== null && (
                                                <span className="text-xs text-ink-soft line-through">
                                                    {formatPrice(deal.was, market)}
                                                </span>
                                            )}
                                        </span>
                                    </span>
                                    {deal.discountPercent !== null && (
                                        <Badge tone="discount" className="shrink-0">
                                            −{n(deal.discountPercent)}%
                                        </Badge>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </>
    )

    return (
        <>
            {preview && <PreviewBanner />}
            <Head title={edition.seoTitle} />

            {/*
              Two columns from `lg` up, one below it.

              The article fills its column and the rail grows with the screen
              (20rem, 26rem from `xl`, 30rem from `2xl`), as on a guide: owner,
              2026-11-10, "broaden the article column in the daily coves as well
              (actually do it for all the pages with a right column)". The
              article used to be capped at `max-w-2xl`; widening the rail as
              well keeps a line of text near 100 characters on the 96rem page.

              The whole edition body goes in the left column, not just the
              prose, and that is what lets the rail stay a rail. When the column
              held the header and the editorial alone, it was balanced on the
              assumption that the writing would always run long enough to reach
              past the cards beside it. It does not: the 29 Aug 2026 edition
              published with `editorial` empty, because nothing had written it
              yet, so the column ended a few lines under the headline while the
              sticky rail ran on for another eight hundred pixels — and the
              finds grid, sitting outside this grid, waited below all of it. The
              page read as a headline, a void, and then the products.

              With the finds and the guide inside the column it is the taller of
              the two whatever the copy does, which is the way round that cannot
              leave a hole. Only the opening and the earlier editions stay full
              width.
            */}
            {header}

            <div className="mt-8 lg:grid lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-10 xl:grid-cols-[minmax(0,1fr)_26rem] 2xl:grid-cols-[minmax(0,1fr)_30rem]">
                <div className="min-w-0">
                    {article}

                    {/*
                      Whatever the article did not get to.

                      An edition can carry more finds than the copy names, and
                      dropping them would quietly lose products the builder
                      chose. They keep the grid; the ones the writing is about
                      no longer need it.
                    */}
                    {findsGrid}
                    {amazonGrid}

                    {guideCard}
                    {ending}
                </div>

                <aside className="mt-10 space-y-6 lg:sticky lg:top-[calc(var(--header-h)+1.5rem)] lg:mt-0">{sidebar}</aside>
            </div>

            <NextCoves band={rail.coves} title={t('daily.more_editions')} />
        </>
    )
}
