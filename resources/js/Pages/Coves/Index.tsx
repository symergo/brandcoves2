import { Head, Link } from '@inertiajs/react'
import { buttonClasses } from '../../Components/Button'
import CoveIcon, { type CoveKey } from '../../Components/CoveIcon'
import DayLeaf, { isoDay } from '../../Components/DayLeaf'
import InfoTip from '../../Components/InfoTip'
import SceneIllustration, { type SceneKey } from '../../Components/SceneIllustration'
import { useTranslations } from '../../useTranslations'

interface Cove {
    title: string
    intro: string | null
    url: string
    date: string | null
    /** A product from the Cove, or null; then `scene` names its drawing, when it has one. */
    image?: string | null
    scene?: string | null
}

interface Section {
    key: 'daily' | 'gift' | 'occasion' | 'smart' | 'brand' | 'shop' | 'community'
    url: string
    coves: Cove[]
}

interface Props {
    sections: Section[]
}

/**
 * The icon of each kind, in the row to jump with.
 *
 * The same drawings the Discover menu uses, so a reader arriving from the menu
 * meets the mark they just clicked. Kept as a map rather than passed from the
 * controller: what a section looks like is this page's business, and a server
 * sending icon names is a server deciding layout.
 */
const icons: Record<Section['key'], CoveKey> = {
    daily: 'daily',
    gift: 'persona',
    occasion: 'occasion',
    smart: 'idea',
    brand: 'brand',
    shop: 'shop',
    // Lists other visitors published: the same mark as Ask others, the other
    // place on the site where what you read comes from people.
    community: 'ask',
}

/**
 * All Coves: the whole shelf, by shape.
 *
 * Bands rather than one stream, and the reasoning is in `CovesController`: a
 * market publishes an edition every morning and a persona every few weeks, so
 * anything sorted purely by date is the daily column with strangers in it.
 *
 * Each kind in a shape of its own since 2026-12-29: the newest Daily leads,
 * people and occasions are pictures, advice is rows, brands are only names.
 * Seven bands of the same card ran to 5,248 px on a phone, and looked like one
 * long list whichever band you were in. What a kind is, is behind its (i).
 *
 * Each band ends in a link to the index that owns it: this page is the
 * overview, and the archives are where you go to read the rest.
 */
export default function CovesIndex({ sections }: Props) {
    const { t } = useTranslations()

    // Rows, two bands beside each other where both exist: a market has one or
    // two Shop Coves, and one card on an empty width is a missing column.
    const pair = sections.filter((section) => section.key === 'shop' || section.key === 'community')

    return (
        <>
            <Head title={t('coves.title')} />

            <div className="flex flex-wrap items-center gap-x-2">
                <h1 className="text-4xl sm:text-5xl">{t('coves.title')}</h1>
                <InfoTip>{t('coves.intro')}</InfoTip>
            </div>

            {/*
              The sections as chips to jump to (site review, 2026-11-12). One
              row that scrolls on a phone, so today's Cove stays on the first
              screen.
            */}
            {sections.length > 1 && (
                <nav aria-label={t('coves.title')} className="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
                    {sections.map((section) => (
                        <a
                            key={section.key}
                            href={`#${section.key}`}
                            className="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg border border-line bg-card px-3 text-sm font-medium whitespace-nowrap transition hover:border-ink sm:min-h-10"
                        >
                            <CoveIcon name={icons[section.key]} className="h-4 w-4 text-accent" />
                            {t(`coves.${section.key}_heading`)}
                        </a>
                    ))}
                </nav>
            )}

            {sections.length === 0 && <p className="mt-8 text-ink-soft">{t('coves.empty')}</p>}

            {sections.map((section) => {
                if (section.key === 'daily') return <Daily key={section.key} section={section} />
                if (pair.length === 2 && pair.includes(section)) {
                    return section === pair[0] ? (
                        <div key="pair" className="grid gap-x-10 lg:grid-cols-2">
                            {pair.map((half) => (
                                <Band key={half.key} section={half}>
                                    <Rows section={half} shown={3} />
                                </Band>
                            ))}
                        </div>
                    ) : null
                }

                return (
                    <Band key={section.key} section={section}>
                        {section.key === 'gift' || section.key === 'occasion' ? (
                            <Pictures section={section} />
                        ) : section.key === 'brand' ? (
                            <Names section={section} />
                        ) : (
                            <Rows section={section} shown={6} wide />
                        )}
                    </Band>
                )
            })}
        </>
    )
}

/** A heading, its explanation behind the (i), what is in it, and the way to the rest. */
function Band({ section, children }: { section: Section; children: React.ReactNode }) {
    const { t } = useTranslations()

    return (
        <section id={section.key} className="mt-12 min-w-0 scroll-mt-24 sm:mt-16" aria-labelledby={`${section.key}-heading`}>
            <div className="flex flex-wrap items-center gap-x-2">
                <h2 id={`${section.key}-heading`} className="gc-display text-3xl sm:text-4xl">
                    {t(`coves.${section.key}_heading`)}
                </h2>
                <InfoTip>{t(`coves.${section.key}_what`)}</InfoTip>
            </div>

            {children}

            <AllOf section={section} />
        </section>
    )
}

function AllOf({ section }: { section: Section }) {
    const { t } = useTranslations()

    return (
        <Link href={section.url} className="mt-2 inline-flex min-h-11 items-center font-medium text-accent-dark hover:text-ink">
            {t(`coves.${section.key}_all`)} →
        </Link>
    )
}

/**
 * The newest edition large, the days before it beside it. Not "today's": the
 * section is whatever was published last, and a morning without an edition
 * leaves yesterday's here.
 */
function Daily({ section }: { section: Section }) {
    const { t } = useTranslations()
    const [lead, ...earlier] = section.coves
    const day = isoDay(lead.date)

    return (
        <section id="daily" className="mt-6 scroll-mt-24" aria-labelledby="daily-heading">
            <div className="grid gap-5 lg:grid-cols-[minmax(0,1.9fr)_minmax(0,1fr)] lg:gap-8">
                <div className="grid overflow-hidden rounded-card border border-line bg-card sm:grid-cols-2">
                    {/* The headline beside it is the same link: one stop for the keyboard. */}
                    <Link
                        href={lead.url}
                        tabIndex={-1}
                        aria-hidden="true"
                        className="flex h-52 items-center justify-center p-5 sm:order-2 sm:h-full sm:min-h-80 sm:p-8"
                    >
                        <Picture cove={lead} icon="daily" className="max-h-full sm:max-h-72" />
                    </Link>

                    <div className="flex flex-col items-start p-5 pt-0 sm:justify-center sm:p-8">
                        {/* Wraps, so the opened note takes the full width under the leaf. */}
                        <div className="flex w-full flex-wrap items-center gap-x-3">
                            {day && <DayLeaf date={day} size="md" />}
                            <p className="text-sm font-medium text-ink-soft">{t('coves.daily_heading')}</p>
                            <InfoTip className="-ml-2">{t('coves.daily_what')}</InfoTip>
                        </div>
                        <h2 id="daily-heading" className="gc-display mt-4 text-4xl break-words sm:text-5xl">
                            <Link href={lead.url} className="hover:text-accent">
                                {lead.title}
                            </Link>
                        </h2>
                        {lead.intro && <p className="mt-2 text-ink-soft">{lead.intro}</p>}
                        <Link href={lead.url} className={buttonClasses('primary', 'lg', 'mt-5')}>
                            {t('coves.lead_cta')}
                        </Link>
                    </div>
                </div>

                <div className="flex flex-col">
                    {earlier.length > 0 && (
                        <ul className="divide-y divide-ink/15 border-y border-ink/15" aria-label={t('coves.earlier')}>
                            {earlier.slice(0, 5).map((cove, i) => (
                                <li key={cove.url} className={i > 2 ? 'hidden lg:block' : undefined}>
                                    <Link href={cove.url} className="group flex items-center gap-4 py-3">
                                        {isoDay(cove.date) && <DayLeaf date={isoDay(cove.date)} />}
                                        <span className="line-clamp-2 min-w-0 flex-1 font-semibold group-hover:underline">{cove.title}</span>
                                        <Thumb cove={cove} icon="daily" />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                    <AllOf section={section} />
                </div>
            </div>
        </section>
    )
}

/** People and occasions: a picture and a name. Four on a phone, six from `lg`. */
function Pictures({ section }: { section: Section }) {
    return (
        <ul className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-6">
            {section.coves.slice(0, 6).map((cove, i) => (
                <li key={cove.url} className={i > 3 ? 'hidden sm:block' : undefined}>
                    <Link href={cove.url} className="group flex h-full flex-col rounded-card border border-line bg-card p-4 transition hover:border-ink">
                        <span className="flex h-28 items-center justify-center sm:h-32">
                            <Picture cove={cove} icon={icons[section.key]} className="max-h-full" />
                        </span>
                        <span className="gc-display mt-3 text-xl group-hover:underline">{cove.title}</span>
                    </Link>
                </li>
            ))}
        </ul>
    )
}

/** Something to read: a small picture, the title, one or two lines. Three on a phone. */
function Rows({ section, shown, wide = false }: { section: Section; shown: number; wide?: boolean }) {
    return (
        <ul className={`mt-4 border-t border-ink/15 ${wide ? 'gap-x-10 lg:grid lg:grid-cols-2' : ''}`}>
            {section.coves.slice(0, shown).map((cove, i) => (
                <li key={cove.url} className={`border-b border-ink/15 ${i > 2 ? 'hidden sm:block' : ''}`}>
                    <Link href={cove.url} className="group flex items-center gap-4 py-3.5">
                        <Thumb cove={cove} icon={icons[section.key]} />
                        <span className="min-w-0">
                            <span className="line-clamp-2 font-semibold group-hover:underline">{cove.title}</span>
                            {cove.intro && <span className="mt-0.5 line-clamp-1 text-sm text-ink-soft sm:line-clamp-2">{cove.intro}</span>}
                        </span>
                    </Link>
                </li>
            ))}
        </ul>
    )
}

/** Brands have a name and nothing else, so the name is the whole of it. */
function Names({ section }: { section: Section }) {
    return (
        <ul className="mt-5 flex flex-wrap gap-2.5">
            {section.coves.map((cove, i) => (
                <li key={cove.url} className={i > 7 ? 'hidden sm:block' : undefined}>
                    <Link
                        href={cove.url}
                        className="gc-display flex min-h-12 items-center rounded-lg border border-line bg-card px-4 text-xl transition hover:border-ink"
                    >
                        {cove.title}
                    </Link>
                </li>
            ))}
        </ul>
    )
}

function Thumb({ cove, icon }: { cove: Cove; icon: CoveKey }) {
    return (
        <span className="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white p-1">
            <Picture cove={cove} icon={icon} className="max-h-full" small />
        </span>
    )
}

/** A product from the Cove, its drawing, or its kind's icon (owner, 2026-11-12). */
function Picture({ cove, icon, className, small = false }: { cove: Cove; icon: CoveKey; className: string; small?: boolean }) {
    if (cove.image) {
        return <img src={cove.image} alt="" loading="lazy" className={`max-w-full object-contain ${className}`} />
    }

    return cove.scene ? (
        <SceneIllustration name={cove.scene as SceneKey} className={`w-auto text-accent ${small ? 'h-10' : 'h-24'}`} />
    ) : (
        <CoveIcon name={icon} className={`text-accent ${small ? 'h-7 w-7' : 'h-16 w-16'}`} />
    )
}
