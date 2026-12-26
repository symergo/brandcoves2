import { useEffect, useRef, useState } from 'react'
import { useTranslations } from '../useTranslations'
import VoucherTicket, { nameSize, promiseSize, useDay, type VoucherView } from './VoucherTicket'

/**
 * The ways a voucher can be wrapped (docs/features/vouchers.md, "Designs").
 * The giver picks one in the maker; it also decides how the receiver opens it.
 * Kept in step with Voucher::DESIGNS.
 */
export type Design = NonNullable<VoucherView['design']>
export const DESIGNS: Design[] = ['ticket', 'scratch', 'envelope', 'tag']

/** What the open voucher says: the big line, and the two ends of its footer. */
function useLines(voucher: VoucherView) {
    const { t } = useTranslations()
    const day = useDay()
    const isLink = voucher.kind === 'link'
    const until = isLink ? t('vouchers.ticket.wrapped') : voucher.until === null ? t('vouchers.ticket.no_end') : t('vouchers.ticket.until', { date: day(voucher.until) })
    // Still sealed (the receiver's page before opening): nothing to show yet,
    // not even "wrapped", which would flash before the real line arrives.
    const sealed = voucher.status === 'made' && voucher.promise === '' && !voucher.host
    const big = sealed ? '' : voucher.promise !== '' ? voucher.promise : (voucher.host ?? t('vouchers.ticket.wrapped'))
    const footer: [string, string] =
        voucher.status === 'fulfilled'
            ? [t('vouchers.ticket.happened'), day(voucher.fulfilledAt)]
            : isLink
              ? [t('vouchers.ticket.wrapped'), voucher.host ?? '']
              : [voucher.agreedDate !== null ? day(voucher.agreedDate) : until, '']

    return { until, big, footer }
}

function Footer({ left, right }: { left: string; right: string }) {
    return (
        <div className="mt-4 flex justify-between gap-3 border-t-[1.5px] border-[color:var(--vc-ink)] pt-3 text-[15px] font-semibold">
            <span>{left}</span>
            <span className="min-w-0 truncate">{right}</span>
        </div>
    )
}

/**
 * The voucher in the design its giver chose.
 *
 * - `closed`: the receiver has not opened it yet (the promise is not even in
 *   the page then; the server seals it).
 * - `opening`: the receiver's hold is done and the open request is on its way.
 *   Envelope and tag start moving now and end in their open state, so the
 *   page that comes back (same elements, same transforms) does not jump.
 * - `covered` and `onScratchStart`/`onScratched`: the scratch card's silver.
 */
export default function VoucherCard({
    voucher,
    closed = false,
    opening = false,
    covered = false,
    onScratchStart,
    onScratched,
}: {
    voucher: VoucherView
    closed?: boolean
    opening?: boolean
    covered?: boolean
    onScratchStart?: () => void
    onScratched?: () => void
}) {
    const design = voucher.design ?? 'ticket'

    if (design === 'scratch') {
        return <ScratchCard voucher={voucher} closed={closed} covered={covered} onStart={onScratchStart} onScratched={onScratched} />
    }
    if (design === 'envelope') {
        return <Envelope voucher={voucher} shut={closed && !opening} />
    }
    if (design === 'tag') {
        return <Tag voucher={voucher} hanging={closed && !opening} />
    }

    return <VoucherTicket voucher={voucher} closed={closed} tearing={opening} />
}

/* ------------------------------------------------------------------ */

/** Share of the silver scratched away at which the open request goes out. */
const SCRATCH_START = 0.15
/** Share at which the rest of the silver goes. Most of it, not all: the last corners are a chore. */
const SCRATCH_DONE = 0.55

/**
 * Kraskaart: a cyan card with a silver field over the promise. Scratching
 * past SCRATCH_START opens the voucher (a gesture across the field, so a tap
 * or a stray touch opens nothing), and the promise arrives under the silver
 * while the receiver keeps scratching.
 */
function ScratchCard({
    voucher,
    closed,
    covered,
    onStart,
    onScratched,
}: {
    voucher: VoucherView
    closed: boolean
    covered: boolean
    onStart?: () => void
    onScratched?: () => void
}) {
    const { t } = useTranslations()
    const { until, big, footer } = useLines(voucher)
    // Only a card that was closed when the page came gets the silver; an
    // opened one shows the promise straight away.
    const [silvered] = useState(covered)
    // The big name stays for the whole visit in which the silver came off,
    // so the card does not jump at the moment of the reveal.
    const named = closed || covered || silvered
    const canvas = useRef<HTMLCanvasElement | null>(null)
    const drawing = useRef(false)
    const last = useRef<{ x: number; y: number } | null>(null)
    const moves = useRef(0)
    const started = useRef(false)
    const touched = useRef(false)

    const scratchHere = t('vouchers.ticket.scratch_here')
    const scratchWith = t('vouchers.ticket.scratch_with')

    function paint() {
        const c = canvas.current
        if (!c || touched.current) return
        const rect = c.getBoundingClientRect()
        const ratio = Math.min(window.devicePixelRatio || 1, 2)
        c.width = Math.max(1, Math.round(rect.width * ratio))
        c.height = Math.max(1, Math.round(rect.height * ratio))
        const g = c.getContext('2d')
        if (!g) return
        g.scale(ratio, ratio)
        const w = rect.width
        const h = rect.height
        // Flat silver with a hatch of a lighter one: printed, not a gradient.
        g.fillStyle = '#bdb9b1'
        g.fillRect(0, 0, w, h)
        g.strokeStyle = '#cfcbc3'
        g.lineWidth = 6
        for (let x = -h; x < w; x += 16) {
            g.beginPath()
            g.moveTo(x, h)
            g.lineTo(x + h, 0)
            g.stroke()
        }
        g.fillStyle = '#5c574f'
        g.textAlign = 'center'
        g.textBaseline = 'middle'
        g.font = `800 ${Math.round(Math.min(44, w / 7))}px "Barlow Condensed", "Arial Narrow", sans-serif`
        g.fillText(scratchHere.toUpperCase(), w / 2, h / 2 - 8)
        g.font = '600 13px Inter, system-ui, sans-serif'
        g.fillText(scratchWith, w / 2, h / 2 + 24)
    }

    useEffect(() => {
        if (!silvered) return
        paint()
        // Paint again once the condensed font is in, unless scratching began.
        void document.fonts?.ready.then(paint)
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [silvered])

    function measure() {
        const c = canvas.current
        const g = c?.getContext('2d')
        if (!c || !g) return
        const data = g.getImageData(0, 0, c.width, c.height).data
        let clear = 0
        let n = 0
        for (let i = 3; i < data.length; i += 64) {
            n++
            if (data[i] === 0) clear++
        }
        const share = n === 0 ? 0 : clear / n
        if (share > SCRATCH_START && !started.current) {
            started.current = true
            onStart?.()
        }
        if (share > SCRATCH_DONE) onScratched?.()
    }

    function scratchAt(e: React.PointerEvent<HTMLCanvasElement>) {
        const c = canvas.current
        const g = c?.getContext('2d')
        if (!c || !g) return
        touched.current = true
        const rect = c.getBoundingClientRect()
        // Back to CSS pixels: the context is scaled by the pixel ratio.
        const ratio = c.width / rect.width
        const x = e.clientX - rect.left
        const y = e.clientY - rect.top
        g.save()
        g.setTransform(ratio, 0, 0, ratio, 0, 0)
        g.globalCompositeOperation = 'destination-out'
        g.lineCap = 'round'
        g.lineWidth = 40
        g.beginPath()
        if (last.current) {
            g.moveTo(last.current.x, last.current.y)
            g.lineTo(x, y)
            g.stroke()
        }
        g.beginPath()
        g.arc(x, y, 20, 0, Math.PI * 2)
        g.fill()
        g.restore()
        last.current = { x, y }
        moves.current++
        if (moves.current % 6 === 0) measure()
    }

    return (
        <div className="vc-scratch">
            <div className="vc-rule" />
            <div className="relative flex justify-between gap-3 text-[13px] font-semibold">
                <span>GiftCoves</span>
                <span>{voucher.code}</span>
            </div>
            <div className="relative [container-type:inline-size]">
                <p className="mt-4 text-[16px] font-semibold">
                    {named ? t('vouchers.ticket.for', { name: '' }).trim() : t('vouchers.ticket.for', { name: voucher.to })}
                </p>
                {named && (
                    <p className="vc-condensed leading-[0.85] [overflow-wrap:anywhere]" style={{ fontSize: nameSize(voucher.to) }}>
                        {voucher.to}
                    </p>
                )}
                <div className="vc-scratch-field mt-4 [container-type:inline-size]">
                    <p className="vc-condensed leading-[0.9] [overflow-wrap:anywhere]" style={{ fontSize: promiseSize(big) }}>
                        {big}
                    </p>
                    {silvered && (
                        <canvas
                            ref={canvas}
                            className={`vc-scratch-silver ${covered ? '' : 'is-gone'}`}
                            role="img"
                            aria-label={t('vouchers.receiver.scratch_lead')}
                            onPointerDown={(e) => {
                                if (!covered) return
                                drawing.current = true
                                last.current = null
                                e.currentTarget.setPointerCapture?.(e.pointerId)
                                scratchAt(e)
                            }}
                            onPointerMove={(e) => {
                                if (drawing.current && covered) scratchAt(e)
                            }}
                            onPointerUp={() => {
                                if (!drawing.current) return
                                drawing.current = false
                                last.current = null
                                measure()
                            }}
                            onPointerCancel={() => {
                                drawing.current = false
                                last.current = null
                            }}
                        />
                    )}
                </div>
                {!covered && voucher.note && <p className="mt-4 text-[17px] leading-snug font-medium">{voucher.note}</p>}
            </div>
            <div className="relative">
                {named ? (
                    <Footer left={t('vouchers.ticket.from', { name: voucher.from })} right={until} />
                ) : (
                    <Footer left={footer[0]} right={footer[1] || t('vouchers.ticket.from', { name: voucher.from })} />
                )}
            </div>
        </div>
    )
}

/* ------------------------------------------------------------------ */

/**
 * Envelop: a green envelope with a red seal. Breaking it turns the flap up
 * and the card rises out. The card is a full card in the page flow (long
 * promises and a note fit), its foot tucked into the pocket.
 */
function Envelope({ voucher, shut }: { voucher: VoucherView; shut: boolean }) {
    const { t } = useTranslations()
    const { big, footer } = useLines(voucher)

    return (
        <div className={`vc-env ${shut ? '' : 'is-open'}`}>
            <div className="vc-env-rise">
                <div>
                    <div className="vc-env-card [container-type:inline-size]">
                        <div className="flex justify-between gap-3 text-[13px] font-semibold">
                            <span>
                                {t('vouchers.ticket.for', { name: voucher.to })},{' '}
                                {t('vouchers.ticket.from', {
                                    name: voucher.from,
                                })}
                            </span>
                            <span>{voucher.code}</span>
                        </div>
                        <p className="vc-condensed mt-6 leading-[0.88] [overflow-wrap:anywhere]" style={{ fontSize: promiseSize(big) }}>
                            {shut ? '' : big}
                        </p>
                        {!shut && voucher.note && <p className="mt-4 text-[17px] leading-snug font-medium">{voucher.note}</p>}
                        <Footer left={footer[0]} right={footer[1]} />
                    </div>
                </div>
            </div>
            <div className="vc-env-body">
                <div className="vc-env-back" aria-hidden="true" />
                <div className="vc-env-front [container-type:inline-size]">
                    <span className="text-[14px] font-semibold">{t('vouchers.ticket.for', { name: '' }).trim()}</span>
                    <span
                        className="vc-condensed block leading-[0.82] [overflow-wrap:anywhere]"
                        style={{
                            fontSize: `min(${nameSize(voucher.to)}, 64px)`,
                        }}
                    >
                        {voucher.to}
                    </span>
                    <span className="mt-2 flex justify-between text-[14px] font-semibold">
                        <span>{t('vouchers.ticket.from', { name: voucher.from })}</span>
                        <span>{voucher.code}</span>
                    </span>
                </div>
                <div className="vc-env-flap" aria-hidden="true" />
                <div className="vc-env-seal" aria-hidden="true">
                    GC
                </div>
            </div>
        </div>
    )
}

/* ------------------------------------------------------------------ */

/**
 * Label: a white gift tag on a string. Cutting the string drops it a little
 * and turns it over: the promise is on the orange back. Both faces sit in one
 * grid cell, so the tag is as tall as its longer side.
 */
function Tag({ voucher, hanging }: { voucher: VoucherView; hanging: boolean }) {
    const { t } = useTranslations()
    const { until, big, footer } = useLines(voucher)

    return (
        <div className={`vc-tag ${hanging ? '' : 'is-cut'}`}>
            <div className="vc-tag-string" aria-hidden="true" />
            <div className="vc-tag-turn">
                <div className="vc-tag-face vc-tag-front [container-type:inline-size]" aria-hidden={!hanging}>
                    <div className="vc-tag-hole" aria-hidden="true" />
                    <span className="text-[12px] font-semibold">GiftCoves · {voucher.code}</span>
                    <span className="mt-auto text-[16px] font-semibold">{t('vouchers.ticket.for', { name: '' }).trim()}</span>
                    <span className="vc-condensed leading-[0.82] [overflow-wrap:anywhere]" style={{ fontSize: nameSize(voucher.to) }}>
                        {voucher.to}
                    </span>
                    <Footer left={t('vouchers.ticket.from', { name: voucher.from })} right={until} />
                </div>
                <div className="vc-tag-face vc-tag-back [container-type:inline-size]" aria-hidden={hanging}>
                    <div className="vc-tag-hole" aria-hidden="true" />
                    <span className="text-[12px] font-semibold">
                        {t('vouchers.ticket.for', { name: voucher.to })}, {t('vouchers.ticket.from', { name: voucher.from })}
                    </span>
                    <span className="vc-condensed mt-auto leading-[0.9] [overflow-wrap:anywhere]" style={{ fontSize: promiseSize(big) }}>
                        {hanging ? '' : big}
                    </span>
                    {!hanging && voucher.note && <span className="mt-3 text-[16px] leading-snug font-medium">{voucher.note}</span>}
                    <Footer left={footer[0]} right={footer[1]} />
                </div>
            </div>
        </div>
    )
}

/** A small flat picture of each design, for the maker's choice buttons. */
export function DesignIcon({ design }: { design: Design }) {
    const ink = '#14130f'
    return (
        <svg width="44" height="30" viewBox="0 0 44 30" aria-hidden="true" className="shrink-0">
            {design === 'ticket' && (
                <>
                    <rect x="2" y="3" width="40" height="24" fill="#ffd60a" stroke={ink} strokeWidth="1.5" />
                    <path d="M31 4v22" stroke={ink} strokeWidth="1.5" strokeDasharray="2 2" />
                </>
            )}
            {design === 'scratch' && (
                <>
                    <rect x="2" y="3" width="40" height="24" fill="#2ec4f1" stroke={ink} strokeWidth="1.5" />
                    <rect x="8" y="10" width="28" height="12" fill="#bdb9b1" stroke={ink} strokeWidth="1" />
                </>
            )}
            {design === 'envelope' && (
                <>
                    <rect x="2" y="3" width="40" height="24" fill="#2bd47a" stroke={ink} strokeWidth="1.5" />
                    <path d="M2 3l20 14L42 3" fill="none" stroke={ink} strokeWidth="1.5" />
                    <circle cx="22" cy="17" r="4" fill="#d32f2f" stroke={ink} strokeWidth="1" />
                </>
            )}
            {design === 'tag' && (
                <>
                    <path d="M12 3h20l8 6v18H4V9z" fill="#f2efe9" stroke={ink} strokeWidth="1.5" />
                    <circle cx="22" cy="9" r="2.5" fill="#1b1a17" />
                </>
            )}
        </svg>
    )
}
