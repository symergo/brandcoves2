import { Link, usePage } from '@inertiajs/react'
import { useState, type ReactNode } from 'react'
import { formatPrice, type Cents, type SharedProps } from '../types'
import { useTranslations } from '../useTranslations'
import ImagePlaceholder from './ImagePlaceholder'
import SaveToList from './SaveToList'

/** A product on a Cove page (EditionPresenter::finds()), as much of it as is drawn here. */
export interface CoveFind {
    id: number
    groupId: number
    title: string
    image: string | null
    price: Cents | null
    /** False for a pick sold out since the Cove was built: shown, marked, without a price (2026-11-22) */
    inStock: boolean
    blurb: string | null
    url: string
}

/**
 * Everything in the Cove in one row, under the headline: the reader sees what
 * it is about before the first sentence, and saves from there. The article
 * below says why each is in it.
 *
 * All of them, never the first few: a Daily has six, a persona eight or more.
 * Up to six stand in equal columns from `lg`, where a column has room for a
 * price and the save button; more than six, or a narrower screen, is a row
 * that scrolls inside its own box, and the cut-off last one says so (18% of
 * the width each, so that it is always cut off).
 */
export function FindsStrip({ finds, label }: { finds: CoveFind[]; label: string }) {
    const columns = finds.length <= 6

    return (
        <ul
            aria-label={label}
            className={`mt-7 flex snap-x overflow-x-auto rounded-card border border-line bg-card ${
                columns ? 'lg:grid lg:auto-cols-fr lg:grid-flow-col lg:overflow-visible' : ''
            }`}
        >
            {finds.map((find) => (
                <li
                    key={find.id}
                    className={`flex w-[9.5rem] shrink-0 grow snap-start flex-col border-l border-line p-3 first:border-l-0 lg:p-4 ${
                        columns ? 'lg:w-auto lg:min-w-0' : 'lg:w-[18%]'
                    }`}
                >
                    <Link href={find.url} className="group block">
                        <FindImage src={find.image} className="h-28 w-full lg:h-32" />
                        <span className="mt-3 line-clamp-2 text-sm leading-snug group-hover:underline">{find.title}</span>
                    </Link>
                    <div className="mt-auto flex items-center justify-between gap-1 pt-2">
                        <FindPrice find={find} className="min-w-0 text-sm" />
                        <span className="shrink-0">
                            <SaveToList groupId={find.groupId} compact />
                        </span>
                    </div>
                </li>
            ))}
        </ul>
    )
}

/**
 * A product under the paragraph that names it. Picture left at every width:
 * stacked, six of these were half the length of the page on a phone.
 * `actions` stands before the save button (a Daily's thumbs).
 */
export function FindFigure({ find, actions }: { find: CoveFind; actions?: ReactNode }) {
    return (
        <figure className="my-5 grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-x-4 gap-y-3 rounded-card border border-line bg-card p-4 sm:grid-cols-[9rem_minmax(0,1fr)] sm:gap-x-6">
            {/* The title beside it is the same link: one stop for the keyboard. */}
            <Link href={find.url} tabIndex={-1} aria-hidden="true" className="sm:row-span-2">
                <FindImage src={find.image} className="h-24 w-full sm:h-32" />
            </Link>

            <figcaption className="min-w-0 sm:self-end">
                <Link href={find.url} className="line-clamp-3 leading-snug font-semibold break-words hover:underline sm:text-lg">
                    {find.title}
                </Link>
                {find.blurb && <p className="mt-1 text-sm text-ink-soft">{find.blurb}</p>}
                <FindPrice find={find} className="mt-1.5 block text-lg" />
            </figcaption>

            <div className="col-span-2 flex flex-wrap items-center gap-2 sm:col-span-1 sm:col-start-2 sm:self-start">
                <SaveToList groupId={find.groupId} />
                {actions}
            </div>
        </figure>
    )
}

/** A product the article does not name, in the grid under it. */
export function FindCard({ find, actions }: { find: CoveFind; actions?: ReactNode }) {
    return (
        <li className="flex flex-col rounded-card border border-line bg-card p-4">
            <Link href={find.url} className="group">
                <FindImage src={find.image} className="h-40 w-full" />
                <h3 className="mt-3 line-clamp-2 font-semibold group-hover:underline">{find.title}</h3>
            </Link>

            {find.blurb && <p className="mt-2 text-sm text-ink-soft">{find.blurb}</p>}

            <div className="mt-auto space-y-3 pt-4">
                <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
                    <FindPrice find={find} />
                    <SaveToList groupId={find.groupId} />
                </div>
                {actions && <div className="flex gap-2">{actions}</div>}
            </div>
        </li>
    )
}

function FindPrice({ find, className = '' }: { find: CoveFind; className?: string }) {
    const { market } = usePage<SharedProps>().props
    const { t } = useTranslations()

    return (
        <span className={`font-semibold tabular-nums ${className}`}>
            {!find.inStock ? t('guides.unavailable') : find.price === null ? '—' : formatPrice(find.price, market)}
        </span>
    )
}

/** The picture, or the gift outline in its place: feed pictures disappear. */
function FindImage({ src, className }: { src: string | null; className: string }) {
    const [failed, setFailed] = useState(false)

    return (
        <span className={`block ${className}`}>
            {src && !failed ? (
                <img src={src} alt="" loading="lazy" onError={() => setFailed(true)} className="h-full w-full object-contain" />
            ) : (
                <ImagePlaceholder />
            )}
        </span>
    )
}
