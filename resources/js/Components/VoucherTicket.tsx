import { usePage } from '@inertiajs/react'
import type { SharedProps } from '../types'
import { useTranslations } from '../useTranslations'

export interface VoucherView {
    /** 'link': Wrap Anything, a link to tear open instead of a promise. */
    kind?: 'promise' | 'link'
    /** The wrapped link; for the receiver only once the ticket is torn open. */
    link?: string | null
    /** Where the link goes, as shown: lowercase ASCII, no "www.". */
    host?: string | null
    /** The link turned out to be listed as harmful, so it is held back. */
    linkBlocked?: boolean
    to: string
    from: string
    promise: string
    note: string | null
    theme: string
    /** How it is wrapped, and so how it opens (docs/features/vouchers.md, "Designs"). */
    design?: 'ticket' | 'scratch' | 'envelope' | 'tag'
    status: 'made' | 'opened' | 'redemption_requested' | 'date_agreed' | 'fulfilled' | 'expired' | 'withdrawn'
    until: string | null
    proposedDate: string | null
    agreedDate: string | null
    fulfilledAt: string | null
    fulfilledBy: 'giver' | 'receiver' | null
    code: string
}

/** A day (Y-m-d) or an instant, as the market writes it: "14 februari 2027". */
export function useDay() {
    const { market } = usePage<SharedProps>().props
    return (value: string | null): string => {
        if (value === null) return ''
        // A bare date is a calendar day, not midnight UTC: read it at noon so
        // no time zone moves it to the day before.
        const date = value.length === 10 ? new Date(`${value}T12:00:00`) : new Date(value)
        return new Intl.DateTimeFormat(market.hrefLang, { day: 'numeric', month: 'long', year: 'numeric' }).format(date)
    }
}

/**
 * The promise as big as it fits: smaller for long texts, and never so big
 * that the longest word needs breaking (no hyphens: "LA-SAGNE" reads badly).
 * In container units of the ticket's text column, so a narrow phone or a
 * scrollbar cannot push a word over the edge; an uppercase condensed letter is
 * at most about half an em wide.
 */
export function promiseSize(text: string): string {
    const longest = Math.max(...text.split(/\s+/).map((w) => w.length), 1)
    const byLength = text.length > 90 ? 36 : text.length > 50 ? 44 : text.length > 24 ? 56 : 72
    return `max(24px, min(${byLength}px, ${(100 / (0.5 * longest)).toFixed(2)}cqw))`
}

/**
 * The receiver's name on a closed ticket: as big as the ticket allows, sized on
 * the ticket's own width (cqw), not the window's. With vw it broke "LEN-A" in
 * the narrower ticket on the home page band.
 */
export function nameSize(name: string): string {
    const longest = Math.max(...name.split(/\s+/).map((w) => w.length), 1)
    return `max(28px, min(112px, ${(100 / (0.5 * longest)).toFixed(2)}cqw))`
}

/** The jagged bottom edge left where the stub was torn off. */
const TORN =
    'M0 0H346V3L340 7L333 4L327 8L319 5L312 9L305 4L297 7L290 5L282 8L275 4L268 7L260 5L253 9L246 4L238 6L231 4L223 8L216 5L209 7L201 4L194 8L186 5L179 7L172 4L164 8L157 5L150 7L142 4L135 9L128 5L120 7L113 4L105 8L98 5L91 7L83 4L76 8L68 5L61 7L54 4L46 8L39 5L32 7L24 4L17 8L9 5L0 7Z'

/** An example ticket (Lena, from Sam), for the landing page and the home page band. */
export const EXAMPLE_VOUCHER: VoucherView = {
    to: 'Lena',
    from: 'Sam',
    promise: '',
    note: null,
    theme: 'yellow',
    status: 'made',
    until: null,
    proposedDate: null,
    agreedDate: null,
    fulfilledAt: null,
    fulfilledBy: null,
    code: 'lsg48k',
}

/**
 * The ticket itself (docs/features/vouchers.md, design board "Ticket").
 *
 * Closed: the receiver's name huge, the stub still on ("tear here"). Open:
 * the promise huge, the edge torn. Fulfilled: the same, with the conductor's
 * punch through it. The giver sees it open from the start: they wrote it.
 */
export default function VoucherTicket({
    voucher,
    closed = false,
    tearing = false,
}: {
    voucher: VoucherView
    closed?: boolean
    tearing?: boolean
}) {
    const { t } = useTranslations()
    const day = useDay()
    const punched = voucher.status === 'fulfilled'
    // A wrapped link has no end date; its closed ticket says it is wrapped.
    const until =
        voucher.kind === 'link' ? t('vouchers.ticket.wrapped') : voucher.until === null ? t('vouchers.ticket.no_end') : t('vouchers.ticket.until', { date: day(voucher.until) })
    const paper = `vc-paper-${voucher.theme}`

    if (closed) {
        return (
            <div className={`vc-ticket ${paper}`}>
                <div className="vc-ticket-body">
                    <div className="vc-rule" />
                    <div className="relative flex min-h-[340px] flex-col px-6 pt-6 pb-5 [container-type:inline-size]">
                        <div className="flex justify-between text-[13px] font-semibold">
                            <span>GiftCoves</span>
                            <span>{voucher.code}</span>
                        </div>
                        <p className="mt-auto text-[17px] font-semibold">{t('vouchers.ticket.for', { name: '' }).trim()}</p>
                        <p className="vc-condensed leading-[0.82] [overflow-wrap:anywhere]" style={{ fontSize: nameSize(voucher.to) }}>
                            {voucher.to}
                        </p>
                        <div className="mt-4 flex items-end justify-between gap-3 border-t-[1.5px] border-[color:var(--vc-ink)] pt-3 text-[15px] font-semibold">
                            <span>{t('vouchers.ticket.from', { name: voucher.from })}</span>
                            <span>{until}</span>
                        </div>
                    </div>
                </div>
                <div className="vc-perf">
                    <div className="vc-notch -left-[13px]" />
                    <div className="vc-notch -right-[13px]" />
                </div>
                <div className={`vc-stub h-[110px] ${tearing ? 'is-tearing' : ''}`}>
                    <div className="vc-stub-rule" />
                    <div className="relative flex h-full items-center justify-between px-6">
                        <span className="vc-condensed text-[38px] leading-[0.9] whitespace-pre-line">{t('vouchers.ticket.tear_here')}</span>
                        <svg width="54" height="40" viewBox="0 0 54 40" aria-hidden="true">
                            <path d="M2 20h46M34 6l14 14-14 14" fill="none" stroke="currentColor" strokeWidth="5" strokeLinecap="square" />
                        </svg>
                    </div>
                </div>
            </div>
        )
    }

    const isLink = voucher.kind === 'link'
    // A wrapped link without a line of its own shows where it goes.
    const big = voucher.promise !== '' ? voucher.promise : (voucher.host ?? t('vouchers.ticket.wrapped'))
    const footer = punched
        ? [t('vouchers.ticket.happened'), day(voucher.fulfilledAt)]
        : isLink
          ? [t('vouchers.ticket.wrapped'), voucher.host ?? '']
          : [voucher.agreedDate !== null ? day(voucher.agreedDate) : until, '']

    return (
        <div className={`vc-ticket is-open ${paper}`}>
            <div className="vc-ticket-body">
                <div className="vc-rule" />
                <div className={`relative flex min-h-[380px] flex-col px-6 pt-6 pb-5 [container-type:inline-size]`}>
                    <div className="flex justify-between gap-3 text-[13px] font-semibold">
                        <span>
                            {t('vouchers.ticket.for', { name: voucher.to })}, {t('vouchers.ticket.from', { name: voucher.from })}
                        </span>
                        <span>{voucher.code}</span>
                    </div>
                    {/* Room for the conductor's punch, so it never goes through the words. */}
                    {punched && <div className="h-14 shrink-0" aria-hidden="true" />}
                    <p className="vc-condensed mt-auto leading-[0.88] [overflow-wrap:anywhere]" style={{ fontSize: promiseSize(big) }}>
                        {big}
                    </p>
                    {voucher.note && <p className="mt-4 max-w-[270px] text-[17px] leading-snug font-medium">{voucher.note}</p>}
                    <div className="mt-4 flex justify-between gap-3 border-t-[1.5px] border-[color:var(--vc-ink)] pt-3 text-[15px] font-semibold">
                        <span>{footer[0]}</span>
                        <span className="min-w-0 truncate">{footer[1]}</span>
                    </div>
                </div>
                {punched && (
                    <>
                        <div className="vc-punch top-[52px] right-16" aria-hidden="true" />
                        <div className="vc-punch top-[60px] -right-[19px]" aria-hidden="true" />
                    </>
                )}
            </div>
            <svg className="vc-torn" viewBox="0 0 346 10" preserveAspectRatio="none" aria-hidden="true">
                <path d={TORN} />
            </svg>
        </div>
    )
}
