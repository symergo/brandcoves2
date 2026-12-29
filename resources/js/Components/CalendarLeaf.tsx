import { usePage } from '@inertiajs/react'
import type { ReactNode } from 'react'
import type { SharedProps } from '../types'

/**
 * A day torn off a calendar: the month on the bar, the day under it.
 *
 * Decoration wherever it is used: the date stands in words beside it, so it is
 * hidden from a screen reader. `small` is the mark in a row of My people, red
 * once the day is close (`soon`); the other one is the big leaf of the page's
 * start, with a name (`children`) at its foot.
 */
export default function CalendarLeaf({
    date,
    small = false,
    soon = false,
    children,
}: {
    /** `YYYY-MM-DD` or `MM-DD`. */
    date: string
    small?: boolean
    soon?: boolean
    children?: ReactNode
}) {
    const { market } = usePage<SharedProps>().props
    const [month, day] = date.slice(-5).split('-').map(Number)
    // "sept." and "janv." without their full stop: there is no room for it.
    const monthName = new Intl.DateTimeFormat(market.hrefLang, { month: 'short' }).format(new Date(2000, month - 1, 1)).replace('.', '')

    return (
        <span aria-hidden="true" className={small ? `gc-day ${soon ? 'is-soon' : ''}` : 'gc-leaf'}>
            <b>{monthName}</b>
            <span>{day}</span>
            {children && <em>{children}</em>}
        </span>
    )
}
