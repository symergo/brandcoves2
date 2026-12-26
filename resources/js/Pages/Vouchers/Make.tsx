import { Head, useForm } from '@inertiajs/react'
import { type FormEvent, type ReactElement, useState } from 'react'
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
}

type Until = 'none' | 'month' | 'three' | 'year' | 'pick'
/** A promise to keep, or a link to wrap (Wrap Anything). */
type Kind = 'promise' | 'link'

function addMonths(day: string, months: number): string {
    const d = new Date(`${day}T12:00:00`)
    d.setMonth(d.getMonth() + months)
    return d.toISOString().slice(0, 10)
}

/** Make a voucher: a promise or a wrapped link; who, what, until when. One page, top to bottom. */
export default function Make({ storeUrl, today, lastDay, prefill }: Props) {
    const { t } = useTranslations()
    const [until, setUntil] = useState<Until>('none')
    const [kind, setKind] = useState<Kind>(prefill.kind)
    const form = useForm({ kind: prefill.kind as Kind, to_name: prefill.to, promise: '', note: '', from_name: prefill.from, until: '' as string, link: '', design: 'ticket' as Design })
    const wrap = kind === 'link'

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
            const { link, until: day, ...rest } = data
            return wrap ? { ...rest, link } : { ...rest, until: day }
        })
        form.post(storeUrl)
    }

    const preview = {
        ...EXAMPLE_VOUCHER,
        kind,
        design: form.data.design,
        to: form.data.to_name.trim() || t('vouchers.make.to_placeholder'),
        from: form.data.from_name.trim() || EXAMPLE_VOUCHER.from,
        until: wrap ? null : form.data.until || null,
    }

    const error = (field: keyof typeof form.data) =>
        form.errors[field] ? <p className="mt-2 text-sm font-semibold text-[#ff8a80]">{form.errors[field]}</p> : null

    return (
        <>
            <Head title={t('vouchers.make.title')} />
            <h1 className="vc-condensed text-[52px] leading-[0.9]">{t('vouchers.make.title')}</h1>

            <form onSubmit={submit} className="mt-8 space-y-8">
                <div className="grid grid-cols-2 gap-2" role="group" aria-label={t('vouchers.make.kind_label')}>
                    {(['promise', 'link'] as const).map((choice) => (
                        <button key={choice} type="button" className="vc-choice justify-center" aria-pressed={kind === choice} onClick={() => switchKind(choice)}>
                            {t(`vouchers.make.kind_${choice}`)}
                        </button>
                    ))}
                </div>
                {wrap && <p className="-mt-4 text-[15px] leading-snug text-[#c9c3b8]">{t('vouchers.make.link_lead')}</p>}

                <label className="block">
                    <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.to_label')}</span>
                    <input className="vc-field mt-1" value={form.data.to_name} onChange={(e) => form.setData('to_name', e.target.value)} placeholder={t('vouchers.make.to_placeholder')} maxLength={40} required autoComplete="off" />
                    {error('to_name')}
                </label>

                {wrap && (
                    <label className="block">
                        <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.link_label')}</span>
                        <input
                            type="url"
                            inputMode="url"
                            className="vc-field mt-1 text-[17px]"
                            value={form.data.link}
                            onChange={(e) => form.setData('link', e.target.value)}
                            placeholder="https://"
                            maxLength={2000}
                            required
                            autoComplete="off"
                            spellCheck={false}
                        />
                        {error('link')}
                    </label>
                )}

                <label className="block">
                    <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t(wrap ? 'vouchers.make.link_what_label' : 'vouchers.make.promise_label')}</span>
                    <textarea
                        className="vc-field mt-1 resize-none"
                        rows={2}
                        value={form.data.promise}
                        onChange={(e) => form.setData('promise', e.target.value)}
                        placeholder={t(wrap ? 'vouchers.make.link_what_placeholder' : 'vouchers.make.promise_placeholder')}
                        maxLength={200}
                        required={!wrap}
                    />
                    {error('promise')}
                </label>

                <label className="block">
                    <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.note_label')}</span>
                    <input className="vc-field mt-1 text-[17px]" value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} placeholder={t('vouchers.make.note_placeholder')} maxLength={300} autoComplete="off" />
                    {error('note')}
                </label>

                {!wrap && (
                <fieldset>
                    <legend className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.until_label')}</legend>
                    <div className="mt-3 flex flex-wrap gap-2">
                        {(['none', 'month', 'three', 'year', 'pick'] as const).map((choice) => (
                            <button key={choice} type="button" className="vc-choice" aria-pressed={until === choice} onClick={() => choose(choice)}>
                                {t(`vouchers.make.until_${choice}`)}
                            </button>
                        ))}
                    </div>
                    {until === 'pick' && (
                        <input type="date" className="vc-field mt-4 [color-scheme:dark]" min={today} max={lastDay} value={form.data.until} onChange={(e) => form.setData('until', e.target.value)} required />
                    )}
                    {error('until')}
                </fieldset>
                )}

                <label className="block">
                    <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.from_label')}</span>
                    <input className="vc-field mt-1" value={form.data.from_name} onChange={(e) => form.setData('from_name', e.target.value)} maxLength={40} required autoComplete="given-name" />
                    {error('from_name')}
                </label>

                <fieldset>
                    <legend className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.design_label')}</legend>
                    <div className="mt-3 grid grid-cols-2 gap-2">
                        {DESIGNS.map((choice) => (
                            <button key={choice} type="button" className="vc-choice flex items-center justify-start gap-3" aria-pressed={form.data.design === choice} onClick={() => form.setData('design', choice)}>
                                <DesignIcon design={choice} />
                                {t(`vouchers.make.design_${choice}`)}
                            </button>
                        ))}
                    </div>
                    {error('design')}
                    {/* What the receiver gets before opening, with the names as typed. */}
                    <p className="mt-6 text-sm text-[color:var(--vc-dim)]">{t('vouchers.make.design_preview', { name: preview.to })}</p>
                    <div className="pointer-events-none mt-3 px-6 select-none [zoom:0.6]" aria-hidden="true" inert>
                        <VoucherCard key={form.data.design} voucher={preview} closed covered={form.data.design === 'scratch'} />
                    </div>
                </fieldset>

                <button type="submit" className="vc-btn vc-btn-red w-full" disabled={form.processing}>
                    {t('vouchers.make.submit')}
                </button>
            </form>
        </>
    )
}

Make.layout = (page: ReactElement) => <VoucherLayout>{page}</VoucherLayout>
