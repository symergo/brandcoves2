import { Link } from '@inertiajs/react'
import { useTranslations } from '../useTranslations'
import DayLeaf, { isoDay } from './DayLeaf'
import type { CoveBand } from './MoreCoves'

/**
 * What to read after a Daily or a persona: the band `MoreCoves` shows under a
 * guide, as rows. An edition is led by its calendar leaf, so the days read as
 * a calendar; a persona has no date on purpose. Three on a phone, where the
 * link to all of them is a thumb away; six from `sm`.
 */
export default function NextCoves({ band, title }: { band: CoveBand | null; title: string }) {
    const { t } = useTranslations()

    if (band === null) {
        return null
    }

    return (
        <section className="mt-14" aria-labelledby="next-coves">
            <h2 id="next-coves" className="gc-display text-3xl sm:text-4xl">
                {title}
            </h2>

            <ul className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {band.coves.map((cove, i) => (
                    <li key={cove.url} className={i > 2 ? 'hidden sm:block' : undefined}>
                        <Link
                            href={cove.url}
                            className="group flex h-full items-center gap-4 rounded-card border border-line bg-card p-4 transition hover:border-ink"
                        >
                            {isoDay(cove.date) && <DayLeaf date={isoDay(cove.date)} />}
                            <span className="min-w-0">
                                <span className="line-clamp-2 font-semibold group-hover:underline">{cove.title}</span>
                                {cove.intro && <span className="mt-0.5 line-clamp-2 text-sm text-ink-soft">{cove.intro}</span>}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>

            <Link href={band.url} className="mt-3 inline-flex min-h-11 items-center font-medium text-accent-dark hover:text-ink">
                {t(`coves.${band.key}_all`)} →
            </Link>
        </section>
    )
}
