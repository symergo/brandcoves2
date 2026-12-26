import { Head, useForm } from '@inertiajs/react'
import { type FormEvent, type ReactElement, type ReactNode, useState } from 'react'
import VoucherCard, { DESIGNS, DesignIcon, type Design } from '../../Components/VoucherDesigns'
import { EXAMPLE_VOUCHER } from '../../Components/VoucherTicket'
import VoucherLayout from '../../Layouts/VoucherLayout'
import { useTranslations } from '../../useTranslations'

interface Props {
    storeUrl: string
    /** Today where the market's people are (Y-m-d); the server decides, not the phone's clock. */
    today: string
    lastDay: string
    prefill: { to: string; from: string; kind: Kind }
    /** Signed in: the account's address, offered as a box to tick instead of a field. */
    accountEmail: string | null
}

type Until = 'none' | 'month' | 'three' | 'year' | 'pick'
/** A promise to keep, or a link to wrap (Wrap Anything). */
type Kind = 'promise' | 'link'

function addMonths(day: string, months: number): string {
    const d = new Date(`${day}T12:00:00`)
    d.setMonth(d.getMonth() + months)
    return d.toISOString().slice(0, 10)
}

/**
 * One block of the form: a question as its heading, then its fields. Five of
 * them, in the order a person thinks of it (owner, 2026-12-26: "make the form
 * more clear"): who, what, until when, how it is wrapped, from you.
 */
function Step({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="space-y-4 border-t border-white/15 pt-6">
            <h2 className="vc-condensed text-[30px] leading-none">{title}</h2>
            {children}
        </section>
    )
}

function Label({ children }: { children: ReactNode }) {
    return <span className="vc-label">{children}</span>
}

/** Make a voucher: a promise or a wrapped link, in five short blocks, top to bottom. */
export default function Make({ storeUrl, today, lastDay, prefill, accountEmail }: Props) {
    const { t } = useTranslations()
    const [until, setUntil] = useState<Until>('none')
    const [kind, setKind] = useState<Kind>(prefill.kind)
    const form = useForm({
        kind: prefill.kind as Kind,
        to_name: prefill.to,
        promise: '',
        note: '',
        from_name: prefill.from,
        until: '' as string,
        link: '',
        design: 'ticket' as Design,
        email: '',
        notify: false,
    })
    const wrap = kind === 'link'
    const someone = form.data.to_name.trim() || t('vouchers.make.someone')

    function switchKind(next: Kind) {
        setKind(next)
        setUntil('none')
        form.setData((data) => ({ ...data, kind: next, until: '' }))
        form.clearErrors()
    }

    function choose(choice: Until) {
        setUntil(choice)
        const value = { none: '', month: addMonths(today, 1), three: addMonths(today, 3), year: addMonths(today, 12), pick: form.data.until || addMonths(today, 1) }[choice]
        form.setData('until', value)
    }

    function submit(e: FormEvent) {
        e.preventDefault()
        // Only what this kind of voucher has: a link with no end date, a promise with no link.
        form.transform((data) => {
            const { link, until: day, email, notify, ...rest } = data
            const mail = accountEmail ? { notify } : { email }
            return wrap ? { ...rest, ...mail, link } : { ...rest, ...mail, until: day }
        })
        form.post(storeUrl)
    }

    const error = (field: keyof typeof form.data) =>
        form.errors[field] ? <p className="mt-2 text-sm font-semibold text-[#ff8a80]">{form.errors[field]}</p> : null

    const preview = {
        ...EXAMPLE_VOUCHER,
        kind,
        design: form.data.design,
        // Before a name is typed: the example's (Lena), not the placeholder (Sam, also the example giver).
        to: form.data.to_name.trim() || EXAMPLE_VOUCHER.to,
        from: form.data.from_name.trim() || EXAMPLE_VOUCHER.from,
        until: wrap ? null : form.data.until || null,
    }

    return (
        <>
            <Head title={t('vouchers.make.title')} />
            <h1 className="vc-condensed text-[52px] leading-[0.9]">{t('vouchers.make.title')}</h1>

            <form onSubmit={submit} className="mt-8 space-y-8">
                <Step title={t('vouchers.make.step_who')}>
                    <label className="block">
                        {/* The heading already asks; the label stays for screen readers. */}
                        <span className="sr-only">{t('vouchers.make.to_label')}</span>
                        <input className="vc-field" value={form.data.to_name} aria-invalid={form.errors.to_name ? true : undefined} onChange={(e) => form.setData('to_name', e.target.value)} placeholder={t('vouchers.make.to_placeholder')} maxLength={40} required autoComplete="off" />
                        {error('to_name')}
                    </label>
                </Step>

                <Step title={t('vouchers.make.step_what')}>
                    <div className="grid grid-cols-2 gap-2" role="group" aria-label={t('vouchers.make.kind_label')}>
                        {(['promise', 'link'] as const).map((choice) => (
                            <button key={choice} type="button" className="vc-choice flex flex-col items-start gap-1 text-left" aria-pressed={kind === choice} onClick={() => switchKind(choice)}>
                                <span>{t(`vouchers.make.kind_${choice}`)}</span>
                                <span className="text-[13px] leading-snug font-normal opacity-75">{t(`vouchers.make.kind_${choice}_hint`)}</span>
                            </button>
                        ))}
                    </div>

                    {wrap && (
                        <label className="block">
                            <Label>{t('vouchers.make.link_label')}</Label>
                            <input
                                type="url"
                                inputMode="url"
                                className="vc-field"
                                value={form.data.link} aria-invalid={form.errors.link ? true : undefined}
                                onChange={(e) => form.setData('link', e.target.value)}
                                placeholder="https://"
                                maxLength={2000}
                                required
                                autoComplete="off"
                                spellCheck={false}
                            />
                            <span className="vc-hint">{t('vouchers.make.link_lead')}</span>
                            {error('link')}
                        </label>
                    )}

                    <label className="block">
                        <Label>{t(wrap ? 'vouchers.make.link_what_label' : 'vouchers.make.promise_label')}</Label>
                        <textarea
                            className="vc-field resize-none"
                            rows={2}
                            value={form.data.promise} aria-invalid={form.errors.promise ? true : undefined}
                            onChange={(e) => form.setData('promise', e.target.value)}
                            placeholder={t(wrap ? 'vouchers.make.link_what_placeholder' : 'vouchers.make.promise_placeholder')}
                            maxLength={200}
                            required={!wrap}
                        />
                        {error('promise')}
                    </label>

                    <label className="block">
                        <Label>{t('vouchers.make.note_label')}</Label>
                        <input className="vc-field" value={form.data.note} aria-invalid={form.errors.note ? true : undefined} onChange={(e) => form.setData('note', e.target.value)} placeholder={t('vouchers.make.note_placeholder')} maxLength={300} autoComplete="off" />
                        {error('note')}
                    </label>
                </Step>

                {!wrap && (
                    <Step title={t('vouchers.make.until_label')}>
                        <div className="flex flex-wrap gap-2">
                            {(['none', 'month', 'three', 'year', 'pick'] as const).map((choice) => (
                                <button key={choice} type="button" className="vc-choice" aria-pressed={until === choice} onClick={() => choose(choice)}>
                                    {t(`vouchers.make.until_${choice}`)}
                                </button>
                            ))}
                        </div>
                        {until === 'pick' && (
                            <input type="date" className="vc-field" min={today} max={lastDay} value={form.data.until} aria-invalid={form.errors.until ? true : undefined} onChange={(e) => form.setData('until', e.target.value)} required />
                        )}
                        {error('until')}
                    </Step>
                )}

                <Step title={t('vouchers.make.design_label')}>
                    <div className="grid grid-cols-2 gap-2">
                        {DESIGNS.map((choice) => (
                            <button key={choice} type="button" className="vc-choice flex items-center justify-start gap-3" aria-pressed={form.data.design === choice} onClick={() => form.setData('design', choice)}>
                                <DesignIcon design={choice} />
                                {t(`vouchers.make.design_${choice}`)}
                            </button>
                        ))}
                    </div>
                    {error('design')}
                    {/* What the receiver gets before opening, with the names as typed. */}
                    <p className="text-sm text-[color:var(--vc-dim)]">{t('vouchers.make.design_preview', { name: preview.to })}</p>
                    <div className="pointer-events-none px-6 select-none [zoom:0.6]" aria-hidden="true" inert>
                        <VoucherCard key={form.data.design} voucher={preview} closed covered={form.data.design === 'scratch'} />
                    </div>
                </Step>

                <Step title={t('vouchers.make.step_you')}>
                    <label className="block">
                        <Label>{t('vouchers.make.from_label')}</Label>
                        <input className="vc-field" value={form.data.from_name} aria-invalid={form.errors.from_name ? true : undefined} onChange={(e) => form.setData('from_name', e.target.value)} maxLength={40} required autoComplete="given-name" />
                        {error('from_name')}
                    </label>

                    {/*
                     * Updates about this voucher (owner, 2026-12-26). Optional, and
                     * the consent is the act itself: typing the address in, or
                     * ticking the box when signed in. Never ticked for them.
                     */}
                    {accountEmail ? (
                        <label className="flex items-start gap-3 text-[15px] leading-snug">
                            <input type="checkbox" className="mt-1 h-5 w-5 shrink-0 accent-[#ffd60a]" checked={form.data.notify} onChange={(e) => form.setData('notify', e.target.checked)} />
                            <span>{t('vouchers.make.notify_account', { name: someone, email: accountEmail })}</span>
                        </label>
                    ) : (
                        <label className="block">
                            <Label>{t('vouchers.make.email_label')}</Label>
                            <input
                                type="email"
                                className="vc-field"
                                value={form.data.email} aria-invalid={form.errors.email ? true : undefined}
                                onChange={(e) => form.setData('email', e.target.value)}
                                placeholder={t('vouchers.giver.mail_placeholder')}
                                maxLength={190}
                                autoComplete="email"
                            />
                            <span className="vc-hint">{t('vouchers.make.email_hint', { name: someone })}</span>
                            {error('email')}
                        </label>
                    )}
                </Step>

                <div>
                    <button type="submit" className="vc-btn vc-btn-red w-full" disabled={form.processing}>
                        {t('vouchers.make.submit')}
                    </button>
                    <p className="mt-3 text-center text-sm text-[color:var(--vc-dim)]">{t('vouchers.make.submit_hint')}</p>
                </div>
            </form>
        </>
    )
}

Make.layout = (page: ReactElement) => <VoucherLayout>{page}</VoucherLayout>
