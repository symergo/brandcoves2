import { Head, Link, usePage } from '@inertiajs/react'
import DayLeaf from '../../Components/DayLeaf'
import { type SharedProps } from '../../types'
import { useTranslations } from '../../useTranslations'

interface Edition {
    id: number
    title: string
    intro: string | null
    url: string
    date: string
    isToday: boolean
    images: string[]
}

interface Props {
    editions: Edition[]
    pagination: { current: number; last: number; prev: string | null; next: string | null }
}

/**
 * Every Cove van de dag, newest first, grouped by month (owner, 2026-10-02).
 *
 * The "Cove van de dag" entry in the menu, the home page card and the /coves
 * band open this page; today's edition is its first card, marked as such. One
 * column of month headings with a grid under each, and no intro line (the
 * owner removed it on 2026-10-03: the title says it), so a reader scanning for
 * "that one about slippers in October" can find the month first.
 * docs/features/daily-cove.md.
 */
export default function Archive({ editions, pagination }: Props) {
    const { t } = useTranslations()
    const { market } = usePage<SharedProps>().props

    // Consecutive editions of one month under one heading; the list arrives
    // sorted newest first, so a month never comes back.
    const months: { key: string; label: string; editions: Edition[] }[] = []

    for (const edition of editions) {
        const key = edition.date.slice(0, 7)
        let month = months[months.length - 1]

        if (month === undefined || month.key !== key) {
            month = { key, label: monthLabel(edition.date, market.hrefLang), editions: [] }
            months.push(month)
        }

        month.editions.push(edition)
    }

    // The newest edition of all, twice as wide: the one a returning reader has not seen.
    const lead = pagination.current === 1 ? editions[0] : undefined

    return (
        <>
            <Head title={t('daily_archive.title')} />

            <div className="pb-4 sm:pb-8">
                <h1 className="text-4xl sm:text-6xl">
                    {t('daily_archive.title')}
                </h1>

                {editions.length === 0 && <p className="mt-10 text-ink-soft">{t('daily_archive.empty')}</p>}

                {months.map((month) => (
                    <section key={month.key} className="mt-10" aria-labelledby={`month-${month.key}`}>
                        <h2 id={`month-${month.key}`} className="gc-display text-3xl first-letter:uppercase sm:text-4xl">
                            {month.label}
                        </h2>
                        <ul className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {month.editions.map((edition) => (
                                <li key={edition.id} className={edition === lead ? 'sm:col-span-2' : undefined}>
                                    <Link
                                        href={edition.url}
                                        className="group flex h-full flex-col rounded-card border border-line bg-card p-4 transition hover:border-ink sm:p-5"
                                    >
                                        {edition.images.length > 0 && (
                                            <div className="grid grid-cols-4 gap-2" aria-hidden="true">
                                                {edition.images.map((src) => (
                                                    <div
                                                        key={src}
                                                        // Square at double width would be twice as tall, and stretch the card beside it.
                                                        className={`aspect-square overflow-hidden rounded-lg bg-card ${edition === lead ? 'sm:aspect-auto sm:h-32' : ''}`}
                                                    >
                                                        <img src={src} alt="" loading="lazy" className="h-full w-full object-contain" />
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                        <div className={`flex items-start gap-4 ${edition.images.length > 0 ? 'mt-4' : ''}`}>
                                            <DayLeaf date={edition.date} />
                                            <div className="min-w-0">
                                                {edition.isToday && (
                                                    <span className="mb-1.5 inline-block rounded-full bg-ink px-3 py-1 text-xs font-medium text-white">
                                                        {t('home.today_badge')}
                                                    </span>
                                                )}
                                                <h3 className={`group-hover:underline ${edition === lead ? 'gc-display text-2xl sm:text-4xl' : 'font-semibold'}`}>
                                                    {edition.title}
                                                </h3>
                                                {edition.intro && <p className="mt-1 line-clamp-2 text-sm text-ink-soft">{edition.intro}</p>}
                                            </div>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}

                {pagination.last > 1 && (
                    <nav className="mt-10 flex items-center justify-between gap-4" aria-label={t('daily_archive.pages')}>
                        {pagination.prev ? (
                            <Link href={pagination.prev} className="font-medium text-accent-dark hover:text-ink">
                                ← {t('daily_archive.newer')}
                            </Link>
                        ) : (
                            <span />
                        )}
                        <span className="text-sm text-ink-soft tabular-nums">
                            {pagination.current} / {pagination.last}
                        </span>
                        {pagination.next ? (
                            <Link href={pagination.next} className="font-medium text-accent-dark hover:text-ink">
                                {t('daily_archive.older')} →
                            </Link>
                        ) : (
                            <span />
                        )}
                    </nav>
                )}
            </div>
        </>
    )
}

/** "oktober 2026", in the market's language. Falls back to the ISO month. */
function monthLabel(iso: string, locale: string): string {
    try {
        return new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric' }).format(new Date(`${iso.slice(0, 10)}T00:00:00`))
    } catch {
        return iso.slice(0, 7)
    }
}
