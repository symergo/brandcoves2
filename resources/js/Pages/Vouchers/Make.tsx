import { Head, useForm } from '@inertiajs/react'
import { type FormEvent, type ReactElement, useState } from 'react'
import VoucherLayout from '../../Layouts/VoucherLayout'
import { useTranslations } from '../../useTranslations'

interface Props {
    storeUrl: string
    /** Today where the market's people are (Y-m-d); the server decides, not the phone's clock. */
    today: string
    lastDay: string
    prefill: { to: string; from: string }
}

type Until = 'none' | 'month' | 'three' | 'year' | 'pick'

function addMonths(day: string, months: number): string {
    const d = new Date(`${day}T12:00:00`)
    d.setMonth(d.getMonth() + months)
    return d.toISOString().slice(0, 10)
}

/** Make a voucher: who, what, until when. One page, top to bottom. */
export default function Make({ storeUrl, today, lastDay, prefill }: Props) {
    const { t } = useTranslations()
    const [until, setUntil] = useState<Until>('none')
    const form = useForm({ to_name: prefill.to, promise: '', note: '', from_name: prefill.from, until: '' as string })

    function choose(choice: Until) {
        setUntil(choice)
        const value = { none: '', month: addMonths(today, 1), three: addMonths(today, 3), year: addMonths(today, 12), pick: form.data.until || addMonths(today, 1) }[choice]
        form.setData('until', value)
    }

    function submit(e: FormEvent) {
        e.preventDefault()
        form.post(storeUrl)
    }

    const error = (field: keyof typeof form.data) =>
        form.errors[field] ? <p className="mt-2 text-sm font-semibold text-[#ff8a80]">{form.errors[field]}</p> : null

    return (
        <>
            <Head title={t('vouchers.make.title')} />
            <h1 className="vc-condensed text-[52px] leading-[0.9]">{t('vouchers.make.title')}</h1>

            <form onSubmit={submit} className="mt-8 space-y-8">
                <label className="block">
                    <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.to_label')}</span>
                    <input className="vc-field mt-1" value={form.data.to_name} onChange={(e) => form.setData('to_name', e.target.value)} placeholder={t('vouchers.make.to_placeholder')} maxLength={40} required autoComplete="off" />
                    {error('to_name')}
                </label>

                <label className="block">
                    <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.promise_label')}</span>
                    <textarea className="vc-field mt-1 resize-none" rows={2} value={form.data.promise} onChange={(e) => form.setData('promise', e.target.value)} placeholder={t('vouchers.make.promise_placeholder')} maxLength={200} required />
                    {error('promise')}
                </label>

                <label className="block">
                    <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.note_label')}</span>
                    <input className="vc-field mt-1 text-[17px]" value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} placeholder={t('vouchers.make.note_placeholder')} maxLength={300} autoComplete="off" />
                    {error('note')}
                </label>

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

                <label className="block">
                    <span className="text-sm font-semibold text-[color:var(--vc-dim)]">{t('vouchers.make.from_label')}</span>
                    <input className="vc-field mt-1" value={form.data.from_name} onChange={(e) => form.setData('from_name', e.target.value)} maxLength={40} required autoComplete="given-name" />
                    {error('from_name')}
                </label>

                <button type="submit" className="vc-btn vc-btn-red w-full" disabled={form.processing}>
                    {t('vouchers.make.submit')}
                </button>
            </form>
        </>
    )
}

Make.layout = (page: ReactElement) => <VoucherLayout>{page}</VoucherLayout>
