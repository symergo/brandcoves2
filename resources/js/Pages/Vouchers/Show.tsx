import { Head, Link, router, useForm } from '@inertiajs/react'
import { type ReactElement, type ReactNode, useEffect, useRef, useState } from 'react'
import VoucherCard from '../../Components/VoucherDesigns'
import { useDay, type VoucherView } from '../../Components/VoucherTicket'
import VoucherLayout from '../../Layouts/VoucherLayout'
import { useTranslations } from '../../useTranslations'

interface Props {
    voucher: VoucherView
    side: 'receiver' | 'giver'
    receiverUrl?: string
    urls: Record<string, string>
    today: string
}

/** How long the tear takes to hold. Long enough to be a moment, short enough not to be a chore. */
const HOLD_MS = 900

/**
 * Hold-to-tear: press and hold (pointer, or Enter/Space) until the ring is
 * full; letting go early starts over. A tap does nothing, so a stray touch
 * while scrolling never opens it.
 */
function TearButton({ onDone, label }: { onDone: () => void; label: string }) {
    const { t } = useTranslations()
    const [progress, setProgress] = useState(0)
    const start = useRef<number | null>(null)
    const frame = useRef<number | null>(null)
    const done = useRef(false)

    function tick(now: number) {
        if (start.current === null) return
        const p = Math.min(1, (now - start.current) / HOLD_MS)
        setProgress(p)
        if (p >= 1) {
            done.current = true
            start.current = null
            onDone()
            return
        }
        frame.current = requestAnimationFrame(tick)
    }

    function press() {
        if (done.current || start.current !== null) return
        start.current = performance.now()
        frame.current = requestAnimationFrame(tick)
    }

    function release() {
        if (done.current) return
        start.current = null
        if (frame.current !== null) cancelAnimationFrame(frame.current)
        setProgress(0)
    }

    useEffect(() => () => {
        if (frame.current !== null) cancelAnimationFrame(frame.current)
    }, [])

    const r = 13
    const c = 2 * Math.PI * r

    return (
        <div>
            <button
                type="button"
                className="vc-btn vc-btn-chalk w-full touch-none select-none"
                onPointerDown={press}
                onPointerUp={release}
                onPointerLeave={release}
                onPointerCancel={release}
                onContextMenu={(e) => e.preventDefault()}
                onKeyDown={(e) => {
                    if ((e.key === 'Enter' || e.key === ' ') && !e.repeat) {
                        e.preventDefault()
                        press()
                    }
                }}
                onKeyUp={(e) => {
                    if (e.key === 'Enter' || e.key === ' ') release()
                }}
                aria-describedby="vc-hold-keys"
            >
                <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true" className="-rotate-90">
                    <circle cx="16" cy="16" r={r} fill="none" stroke="currentColor" strokeOpacity="0.2" strokeWidth="4" />
                    <circle cx="16" cy="16" r={r} fill="none" stroke="currentColor" strokeWidth="4" strokeDasharray={c} strokeDashoffset={c * (1 - progress)} />
                </svg>
                {label}
            </button>
            <p id="vc-hold-keys" className="mt-2 text-center text-sm text-[color:var(--vc-dim)]">
                {t('vouchers.receiver.hold_keys')}
            </p>
        </div>
    )
}

function Say({ children }: { children: ReactNode }) {
    return <p className="vc-condensed text-[30px] leading-[1.02] normal-case">{children}</p>
}

function post(url: string, data: Record<string, string> = {}) {
    router.post(url, data, { preserveScroll: true })
}

export default function Show({ voucher, side, receiverUrl, urls, today }: Props) {
    const { t } = useTranslations()
    const day = useDay()
    const [tearing, setTearing] = useState(false)
    const giver = side === 'giver'
    const design = voucher.design ?? 'ticket'
    const isLink = voucher.kind === 'link'
    const s = voucher.status
    const closed = !giver && s === 'made'
    const title = giver ? t('vouchers.giver.meta_title', { name: voucher.to }) : t('vouchers.receiver.meta_title', { name: voucher.from })

    // The scratch card keeps its silver until most of it is scratched away,
    // also after the open request came back with the promise under it.
    const [uncovered, setUncovered] = useState(!closed)
    const opened = useRef(false)

    /** Open it now, keeping this page's state: the envelope and the tag are still moving. */
    function openNow() {
        if (opened.current) return
        opened.current = true
        router.post(urls.open, {}, { preserveScroll: true, preserveState: true })
    }

    function tear() {
        setTearing(true)
        if (design !== 'ticket') {
            openNow()
            return
        }
        // Let the stub fall before the page changes under it.
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches
        window.setTimeout(() => post(urls.open), reduced ? 0 : 650)
    }

    const scratching = design === 'scratch' && !giver && !uncovered
    const holdLabel = t(design === 'envelope' ? 'vouchers.receiver.hold_envelope' : design === 'tag' ? 'vouchers.receiver.hold_tag' : 'vouchers.receiver.hold')

    return (
        <>
            <Head title={title} />
            <div className="px-1">
                <VoucherCard
                    voucher={voucher}
                    closed={closed}
                    opening={tearing}
                    covered={scratching}
                    onScratchStart={openNow}
                    onScratched={() => setUncovered(true)}
                />
            </div>

            {/* While the silver is still on, only the way to get it off. */}
            {scratching ? (
                <div className="mt-10 space-y-4">
                    <p className="text-[16px] leading-snug text-[#c9c3b8]">{t('vouchers.receiver.scratch_lead')}</p>
                    <TearButton
                        label={t('vouchers.receiver.scratch_fallback')}
                        onDone={() => {
                            setUncovered(true)
                            openNow()
                        }}
                    />
                </div>
            ) : (
            <div className="mt-10 space-y-6">
                {giver ? <GiverPanel voucher={voucher} receiverUrl={receiverUrl ?? ''} urls={urls} today={today} /> : null}

                {!giver && s === 'made' && <TearButton label={holdLabel} onDone={tear} />}
                {/* A wrapped link: torn open is the whole gift, so no asking and no day. */}
                {!giver && isLink && s === 'opened' && (
                    <>
                        <WrappedLink voucher={voucher} />
                        <ReturnFavour voucher={voucher} urls={urls} />
                    </>
                )}
                {!giver && !isLink && s === 'opened' && <Redeem voucher={voucher} urls={urls} today={today} />}
                {!giver && s === 'redemption_requested' && (
                    <>
                        <Say>{voucher.proposedDate ? t('vouchers.receiver.waiting_date', { name: voucher.from, date: day(voucher.proposedDate) }) : t('vouchers.receiver.waiting', { name: voucher.from })}</Say>
                        <Tell voucher={voucher} />
                    </>
                )}
                {!giver && s === 'date_agreed' && <Say>{t('vouchers.receiver.agreed', { date: day(voucher.agreedDate) })}</Say>}
                {!giver && !isLink && ['opened', 'redemption_requested', 'date_agreed'].includes(s) && (
                    <Happened label={t('vouchers.receiver.done_button')} url={urls.done} />
                )}
                {!giver && s === 'fulfilled' && (
                    <>
                        <Say>{t('vouchers.receiver.fulfilled', { date: day(voucher.fulfilledAt) })}</Say>
                        <ReturnFavour voucher={voucher} urls={urls} />
                    </>
                )}
                {!giver && s === 'expired' && <Say>{t('vouchers.receiver.expired', { date: day(voucher.until) })}</Say>}
                {!giver && s === 'withdrawn' && <Say>{t('vouchers.receiver.withdrawn', { name: voucher.from })}</Say>}

                {!giver && (
                    <button
                        type="button"
                        className="block text-sm text-[color:var(--vc-dim)] underline underline-offset-4"
                        onClick={() => window.confirm(t('vouchers.receiver.report_confirm')) && post(urls.report)}
                    >
                        {t('vouchers.receiver.report')}
                    </button>
                )}
            </div>
            )}
        </>
    )
}

/** "Doe iets terug": the maker, with the two names swapped. */
function ReturnFavour({ voucher, urls }: { voucher: VoucherView; urls: Record<string, string> }) {
    const { t } = useTranslations()
    return (
        <div>
            <h2 className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.receiver.return_title')}</h2>
            <Link href={`${urls.make}?to=${encodeURIComponent(voucher.from)}&from=${encodeURIComponent(voucher.to)}`} className="vc-btn vc-btn-chalk mt-2 w-full">
                {t('vouchers.receiver.return_button', { name: voucher.from })}
            </Link>
        </div>
    )
}

/**
 * The wrapped link, unwrapped. Where it goes comes first and in full (the
 * host, then the whole address), so the receiver reads the destination before
 * the button, not after the click. Opens in a new tab, with no referrer: the
 * site it goes to does not learn the voucher's address.
 */
function WrappedLink({ voucher }: { voucher: VoucherView }) {
    const { t } = useTranslations()

    if (voucher.linkBlocked) {
        return <Say>{t('vouchers.receiver.link_blocked', { name: voucher.from })}</Say>
    }

    if (!voucher.link) {
        return null
    }

    return (
        <section className="space-y-3">
            <p className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.receiver.link_goes_to')}</p>
            <p className="vc-condensed text-[34px] leading-none normal-case [overflow-wrap:anywhere]">{voucher.host}</p>
            <a href={voucher.link} target="_blank" rel="noopener noreferrer nofollow" className="vc-btn vc-btn-red w-full">
                {t('vouchers.receiver.link_open')}
            </a>
            <p className="text-sm break-all text-[color:var(--vc-dim)]">{voucher.link}</p>
            <p className="text-sm text-[color:var(--vc-dim)]">{t('vouchers.receiver.link_trust', { name: voucher.from })}</p>
        </section>
    )
}

function Happened({ label, url }: { label: string; url: string }) {
    const { t } = useTranslations()
    return (
        <button type="button" className="vc-btn vc-btn-line w-full" onClick={() => window.confirm(t('vouchers.receiver.done_confirm')) && post(url)}>
            {label}
        </button>
    )
}

function Redeem({ voucher, urls, today }: { voucher: VoucherView; urls: Record<string, string>; today: string }) {
    const { t } = useTranslations()
    const form = useForm({ date: '' })
    return (
        <form
            onSubmit={(e) => {
                e.preventDefault()
                form.post(urls.redeem, { preserveScroll: true })
            }}
            className="space-y-4"
        >
            <h2 className="vc-condensed text-[40px] leading-none">{t('vouchers.receiver.redeem_title')}</h2>
            <p className="text-[16px] text-[#c9c3b8]">{t('vouchers.receiver.redeem_lead', { name: voucher.from })}</p>
            <label className="block">
                <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.receiver.redeem_date')}</span>
                <input type="date" className="vc-field mt-1 [color-scheme:dark]" min={today} value={form.data.date} onChange={(e) => form.setData('date', e.target.value)} />
                {form.errors.date && <p className="mt-2 text-sm font-semibold text-[#ff8a80]">{form.errors.date}</p>}
            </label>
            <button type="submit" className="vc-btn vc-btn-red w-full" disabled={form.processing}>
                {t('vouchers.receiver.redeem_button')}
            </button>
        </form>
    )
}

/** After asking: a ready message to the giver, since the site sends nobody mail they did not ask for. */
function Tell({ voucher }: { voucher: VoucherView }) {
    const { t } = useTranslations()
    const text = t('vouchers.receiver.tell_text', { promise: voucher.promise })
    return (
        <a href={`https://wa.me/?text=${encodeURIComponent(text)}`} target="_blank" rel="noopener noreferrer" className="vc-btn vc-btn-chalk w-full">
            {t('vouchers.receiver.tell', { name: voucher.from })}
        </a>
    )
}

function GiverPanel({ voucher, receiverUrl, urls, today }: { voucher: VoucherView; receiverUrl: string; urls: Record<string, string>; today: string }) {
    const { t } = useTranslations()
    const day = useDay()
    const [copied, setCopied] = useState(false)
    const agree = useForm({ date: voucher.proposedDate ?? '' })
    const mail = useForm({ email: '' })
    const s = voucher.status
    const share = t('vouchers.giver.share_text', { url: receiverUrl })

    const isLink = voucher.kind === 'link'
    const line: Record<VoucherView['status'], string> = {
        made: t('vouchers.giver.not_opened', { name: voucher.to }),
        opened: t(isLink ? 'vouchers.giver.unwrapped' : 'vouchers.giver.opened', { name: voucher.to }),
        redemption_requested: voucher.proposedDate
            ? t('vouchers.giver.asked_date', { name: voucher.to, date: day(voucher.proposedDate) })
            : t('vouchers.giver.asked', { name: voucher.to }),
        date_agreed: t('vouchers.giver.agreed', { date: day(voucher.agreedDate) }),
        fulfilled: t('vouchers.receiver.fulfilled', { date: day(voucher.fulfilledAt) }),
        expired: t('vouchers.receiver.expired', { date: day(voucher.until) }),
        withdrawn: t('vouchers.giver.withdrawn'),
    }

    return (
        <>
            <Say>{line[s]}</Say>

            {s === 'redemption_requested' && (
                <form
                    onSubmit={(e) => {
                        e.preventDefault()
                        agree.post(urls.agree, { preserveScroll: true })
                    }}
                    className="space-y-4"
                >
                    <label className="block">
                        <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.giver.agree_label')}</span>
                        <input type="date" className="vc-field mt-1 [color-scheme:dark]" min={today} value={agree.data.date} onChange={(e) => agree.setData('date', e.target.value)} required />
                        {agree.errors.date && <p className="mt-2 text-sm font-semibold text-[#ff8a80]">{agree.errors.date}</p>}
                    </label>
                    <button type="submit" className="vc-btn vc-btn-red w-full" disabled={agree.processing}>
                        {t('vouchers.giver.agree_button')}
                    </button>
                </form>
            )}

            {['made', 'opened'].includes(s) && (
                <section className="space-y-3">
                    <h2 className="vc-condensed text-[34px] leading-none">{t('vouchers.giver.send_title', { name: voucher.to })}</h2>
                    <p className="text-[15px] text-[#c9c3b8]">{t('vouchers.giver.send_lead')}</p>
                    <a href={`https://wa.me/?text=${encodeURIComponent(share)}`} target="_blank" rel="noopener noreferrer" className="vc-btn vc-btn-red w-full">
                        {t('vouchers.giver.whatsapp')}
                    </a>
                    <button
                        type="button"
                        className="vc-btn vc-btn-line w-full"
                        onClick={() => {
                            void navigator.clipboard?.writeText(receiverUrl).then(() => setCopied(true))
                        }}
                    >
                        {copied ? t('vouchers.giver.copied') : t('vouchers.giver.copy')}
                    </button>
                </section>
            )}

            {!isLink && ['opened', 'redemption_requested', 'date_agreed'].includes(s) && (
                <Happened label={t('vouchers.giver.done_button')} url={urls.done} />
            )}

            {/* The giver sees what they wrapped, to check it before sending. */}
            {isLink && voucher.link && (
                <p className="text-sm break-all text-[color:var(--vc-dim)]">
                    {t('vouchers.giver.wrapped_link')}{' '}
                    <a href={voucher.link} target="_blank" rel="noopener noreferrer nofollow" className="underline underline-offset-4">
                        {voucher.link}
                    </a>
                </p>
            )}

            {s === 'made' && (
                <button
                    type="button"
                    className="block text-sm text-[color:var(--vc-dim)] underline underline-offset-4"
                    onClick={() => window.confirm(t('vouchers.giver.withdraw_confirm', { name: voucher.to })) && post(urls.withdraw)}
                >
                    {t('vouchers.giver.withdraw_button')}
                </button>
            )}

            <p className="border-t border-white/15 pt-6 text-[15px] text-[#c9c3b8]">{t('vouchers.giver.this_page')}</p>

            <form
                onSubmit={(e) => {
                    e.preventDefault()
                    mail.post(urls.mail, { preserveScroll: true, onSuccess: () => mail.reset() })
                }}
                className="space-y-3"
            >
                <h2 className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.giver.mail_title')}</h2>
                <p className="text-sm text-[color:var(--vc-dim)]">{t('vouchers.giver.mail_lead')}</p>
                <input type="email" className="vc-field" value={mail.data.email} onChange={(e) => mail.setData('email', e.target.value)} placeholder={t('vouchers.giver.mail_placeholder')} required autoComplete="email" />
                {mail.errors.email && <p className="text-sm font-semibold text-[#ff8a80]">{mail.errors.email}</p>}
                <button type="submit" className="vc-btn vc-btn-line w-full" disabled={mail.processing}>
                    {t('vouchers.giver.mail_button')}
                </button>
            </form>

            <div className="grid grid-cols-2 gap-3">
                <Link href={urls.make} className="vc-btn vc-btn-line">
                    {t('vouchers.giver.another')}
                </Link>
                <Link href={urls.index} className="vc-btn vc-btn-line">
                    {t('vouchers.giver.all')}
                </Link>
            </div>
        </>
    )
}

Show.layout = (page: ReactElement) => <VoucherLayout>{page}</VoucherLayout>
