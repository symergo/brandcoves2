import { Head, Link, usePage } from '@inertiajs/react'
import type { SharedProps } from '../../types'
import SceneIllustration, { type SceneKey } from '../../Components/SceneIllustration'
import PreviewBanner from '../../Components/PreviewBanner'
import { useTranslations } from '../../useTranslations'
import CoveRail, { type Rail } from '../../Components/CoveRail'
import NextCoves from '../../Components/NextCoves'
import ShareMenu from '../../Components/ShareMenu'
import { buttonClasses } from '../../Components/Button'
import { FindCard, FindFigure, FindsStrip, type CoveFind } from '../../Components/CoveFinds'
import SaveCove, { type SaveCoveState } from '../../Components/SaveCove'
import PersonaBudgets, { type BudgetBand } from '../../Components/PersonaBudgets'
import OfflineIdeas, { type OfflineIdea } from '../../Components/OfflineIdeas'
import PersonaTopTen, { type TopTen } from '../../Components/PersonaTopTen'

interface Find extends CoveFind {
    merchantCount: number
    discountPercent: number | null
}

interface Props {
    /** Save into My Coves; see docs/features/saved-coves.md. */
    saveCove: SaveCoveState
    preview?: boolean

    persona: {
        id: number
        slug: string
        title: string
        blurb: string | null
        /** Null until a curator picks one; the component draws a figure. */
        scene: SceneKey | null
        /**
         * Paragraphs of HTML, links already resolved server-side, each
         * carrying the ids of the products that paragraph names.
         */
        editorial: { html: string; groupIds: number[] }[]
    }
    finds: Find[]
    guide: {
        title: string
        intro: string | null
        url: string
        itemCount: number
        searchVolume: number
        scene: SceneKey
    } | null
    /** The Gift Cove, the other personas, and more of what this one is about. */
    rail: Rail
    /** Around 15, 40 and 100: only the bands the server could fill. */
    budgets: BudgetBand[]
    /** Approved ideas without a shop that fit this persona's brief. */
    offlineIdeas: OfflineIdea[]
    /** This week's top 10; see docs/features/persona-top-ten.md. */
    topTen?: TopTen | null
}

/**
 * One gift persona.
 *
 * The Daily Cove's article, without the furniture that only makes sense for a
 * dated page: no dates, no subscribe box. A persona is not something you catch
 * up with — it is a shelf, permanently there.
 *
 * Reactions are absent for the same reason. 👍 / 👎 on a Daily is a signal
 * about a find on the day it appeared; on a page that stands for a year it
 * would accumulate into a rating nobody meant to give.
 *
 * The rail is the same one every Cove page carries. It is the reason this page
 * no longer ends in a single link back to the shelf: a persona found from
 * search used to be the narrowest dead end of the three Cove pages.
 */
export default function Persona({
    preview = false,
    persona,
    finds,
    guide,
    rail,
    saveCove,
    budgets = [],
    offlineIdeas = [],
    topTen = null,
}: Props) {
    const { market, canonical } = usePage<SharedProps>().props
    const { t, n } = useTranslations()

    const byGroup: Record<number, Find> = Object.fromEntries(finds.map((f) => [f.groupId, f]))

    // Whatever the article did not get to. A persona can carry more finds than
    // the copy names, and dropping them would lose products somebody chose.
    const named = new Set(persona.editorial.flatMap((block) => block.groupIds))
    const rest = finds.filter((find) => !named.has(find.groupId))

    return (
        <>
            {preview && <PreviewBanner />}
            <Head title={persona.title} />

            {/*
              Two columns from `lg` up, one below it.

              The same shape the Daily edition and the guides have: the article
              fills its column and the rail grows with the screen (20rem, 26rem
              from `xl`, 30rem from `2xl`), owner, 2026-11-10. The prose used to
              be capped at `max-w-2xl`; a wider rail keeps a line near 100
              characters instead.

              The whole persona goes in the left column — the finds and the
              guide included — so that it is the taller of the two whatever the
              writing does. A persona built before anyone wrote its editorial is
              a headline and a grid, and a rail beside a short column runs on
              past the bottom of the page.
            */}
            {/*
              The drawing beside the title, not above it: stacked it would push
              the first paragraph under the fold on a phone for a picture that
              says less than the sentence beside it.
            */}
            <header>
                <div className="flex items-center gap-4 sm:gap-10">
                    <div className="min-w-0 flex-1">
                        <Link
                            href={`/${market.key}/gift-ideas`}
                            className="inline-flex min-h-11 items-center text-sm font-medium text-accent-dark hover:text-ink sm:min-h-0"
                        >
                            ← {t('gift_ideas.title')}
                        </Link>
                        <h1 className="mt-1 text-4xl break-words sm:text-6xl">{persona.title}</h1>
                        {persona.blurb && <p className="mt-3 max-w-3xl text-lg text-ink-soft">{persona.blurb}</p>}
                    </div>

                    <SceneIllustration name={persona.scene} className="h-20 w-24 shrink-0 text-ink-soft sm:h-40 sm:w-52" />
                </div>

                <div className="mt-5 flex flex-wrap items-center gap-3">
                    <ShareMenu
                        url={canonical}
                        text={persona.title}
                        label={t('nav.share')}
                        align="left"
                        triggerClassName={buttonClasses('primary', 'md')}
                    />
                    <SaveCove state={saveCove} />
                </div>

                {/* Without an article the grid below is this same list. */}
                {named.size > 0 && <FindsStrip finds={finds} label={t('gift_ideas.finds_title')} />}
            </header>

            <div className="mt-8 lg:grid lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-10 xl:grid-cols-[minmax(0,1fr)_26rem] 2xl:grid-cols-[minmax(0,1fr)_30rem]">
                <div className="min-w-0">
                    {/*
                      dangerouslySetInnerHTML, deliberately and narrowly: this HTML is
                      built by CoveMarkup, which escapes the writer's text FIRST and
                      then emits only its own <a> tags pointing at allowlisted
                      destinations. Neither a model nor an author can introduce a tag or
                      a URL — see CoveMarkupTest, which asserts both.
                    */}
                    {persona.editorial.length > 0 && (
                        <div className="leading-relaxed text-ink sm:text-lg sm:leading-relaxed">
                            {persona.editorial.map((block, i) => (
                                <div key={i}>
                                    <p
                                        className="mt-3 [&_a]:underline"
                                        dangerouslySetInnerHTML={{ __html: block.html }}
                                    />

                                    {/*
                                      The products this paragraph is about, right under
                                      it — which on a persona is the curator's ordering
                                      showing through, because the article was written
                                      to follow the shortlist.
                                    */}
                                    {block.groupIds
                                        .map((id) => byGroup[id])
                                        .filter(Boolean)
                                        .map((find) => (
                                            <FindFigure key={find.id} find={find} />
                                        ))}
                                </div>
                            ))}
                        </div>
                    )}

                    {rest.length > 0 && (
                        <section className="mt-10">
                            <h2 className="gc-display text-3xl">{t(named.size > 0 ? 'daily.finds_more' : 'gift_ideas.finds_title')}</h2>

                            <ul className="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {rest.map((find) => (
                                    <FindCard key={find.id} find={find} />
                                ))}
                            </ul>
                        </section>
                    )}

                    {/* Additional to the curated shelf above, never instead of it. */}
                    <PersonaBudgets bands={budgets} />
                    <OfflineIdeas ideas={offlineIdeas} />
                    <PersonaTopTen top={topTen} />

                    {guide && (
                        <section className="mt-10 flex items-start gap-4 rounded-card border border-line bg-card p-5">
                            <SceneIllustration name={guide.scene} className="h-16 w-22 shrink-0 sm:h-20 sm:w-28" />
                            <div className="min-w-0">
                                <h2 className="text-sm font-medium text-ink-soft">{t('daily.guide_title')}</h2>
                                <Link href={guide.url} className="gc-display mt-1 block text-2xl hover:underline">
                                    {guide.title}
                                </Link>
                                {guide.intro && <p className="mt-2 text-ink-soft">{guide.intro}</p>}
                                {guide.searchVolume > 0 && (
                                    <p className="mt-2 text-xs text-ink-soft">
                                        {t('daily.guide_why', { count: n(guide.searchVolume) })}
                                    </p>
                                )}
                            </div>
                        </section>
                    )}
                </div>

                <aside className="mt-10 space-y-6 lg:sticky lg:top-[calc(var(--header-h)+1.5rem)] lg:mt-0">
                    <CoveRail rail={rail} />
                </aside>
            </div>

            {/*
              The other personas, where a lone "back to the shelf" button used
              to be. A button naming an index asks the reader to go and look;
              six cards show them what is there, and the link to the whole shelf
              is the last line of the block.
            */}
            <NextCoves band={rail.coves} title={t(rail.coves?.key === 'occasion' ? 'gift_ideas.more_occasions' : 'gift_ideas.more_people')} />
        </>
    )
}
