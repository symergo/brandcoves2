import { usePage } from '@inertiajs/react'
import type { ReactNode } from 'react'
import type { CurrentMarket, SharedProps } from '../types'

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

/**
 * "20 Aug 2026" to "2026-08-20". `/coves` and the rail send an edition's date
 * as PHP's `j M Y`, whose months are English in every market. Read by hand:
 * `new Date()` on that form is up to the browser. Null for anything else.
 */
export function isoDay(label: string | null): string | null {
    const [, day, month, year] = label?.match(/^(\d{1,2}) ([A-Z][a-z]{2}) (\d{4})$/) ?? []
    const index = MONTHS.indexOf(month ?? '')

    return index < 0 ? null : `${year}-${String(index + 1).padStart(2, '0')}-${day.padStart(2, '0')}`
}

/**
 * The calendar leaf of the home page with a date on it: an edition of the
 * Cove van de dag. `sm` heads a row, `md` a page. With `label` and `children`
 * instead of a date it is a day still to come, which the text beside it must
 * say as well: the drawing is hidden, and only a date is announced (in full).
 */
export default function DayLeaf({
    date,
    label,
    children,
    size = 'sm',
    className = '',
}: {
    /** `YYYY-MM-DD`. */
    date?: string | null
    label?: string
    children?: ReactNode
    size?: 'sm' | 'md'
    className?: string
}) {
    const { market } = usePage<SharedProps>().props
    const big = size === 'md'

    const leaf = (
        <span
            aria-hidden="true"
            className={`block shrink-0 border-2 border-ink bg-white text-center text-ink ${big ? 'w-[4.75rem] -rotate-3' : 'w-12'} ${className}`}
        >
            <span className={`block bg-accent font-semibold text-white ${big ? 'py-1 text-xs' : 'py-0.5 text-[11px] leading-4'}`}>
                {date ? format(date, market, { month: 'short' }) : label}
            </span>
            <span className={`gc-display block ${big ? 'pt-1 pb-1.5 text-4xl' : 'pb-0.5 text-xl'}`}>
                {date ? Number(date.slice(8, 10)) : children}
            </span>
        </span>
    )

    return date ? (
        <time dateTime={date} className="shrink-0">
            {leaf}
            <span className="sr-only">{format(date, market, { day: 'numeric', month: 'long', year: 'numeric' })}</span>
        </time>
    ) : (
        leaf
    )
}

/** Local midnight, as `formatDay` does it; a malformed locale costs the words, not the page. */
function format(iso: string, market: CurrentMarket, options: Intl.DateTimeFormatOptions): string {
    try {
        return new Intl.DateTimeFormat(market.hrefLang, options).format(new Date(`${iso.slice(0, 10)}T00:00:00`))
    } catch {
        return iso.slice(5, 7)
    }
}
