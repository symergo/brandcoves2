import { Head, Link } from '@inertiajs/react'
import type { ReactElement } from 'react'
import VoucherTicket, { EXAMPLE_VOUCHER as EXAMPLE, type VoucherView } from '../../Components/VoucherTicket'
import VoucherLayout from '../../Layouts/VoucherLayout'
import { useTranslations } from '../../useTranslations'

interface Props {
    mine: { to: string; promise: string; status: VoucherView['status']; url: string }[]
    makeUrl: string
}

/** /vouchers: what this is, one button, and the visitor's own vouchers. */
export default function Index({ mine, makeUrl }: Props) {
    const { t } = useTranslations()

    return (
        <>
            <Head title={t('vouchers.meta_title')} />

            <h1 className="vc-condensed text-[56px] leading-[0.9]">{t('vouchers.index.title')}</h1>
            <p className="mt-4 text-[17px] leading-snug text-[#c9c3b8]">{t('vouchers.index.lead')}</p>

            <div className="mt-8 px-1">
                <VoucherTicket voucher={EXAMPLE} closed />
            </div>

            <Link href={makeUrl} className="vc-btn vc-btn-red mt-10 w-full">
                {t('vouchers.index.cta')}
            </Link>
            <p className="mt-3 text-center text-sm text-[color:var(--vc-dim)]">{t('vouchers.index.free')}</p>

            <ol className="mt-10 space-y-4 border-t border-white/15 pt-6 text-[16px]">
                {(['how_1', 'how_2', 'how_3'] as const).map((key, i) => (
                    <li key={key} className="flex gap-4">
                        <span className="vc-condensed text-[28px] leading-none text-[color:var(--vc-paper)]">{i + 1}</span>
                        <span>{t(`vouchers.index.${key}`)}</span>
                    </li>
                ))}
            </ol>

            {/* Wrap Anything (owner, 2026-12-26): the maker opened on "wrap a link". */}
            <section className="mt-12 border-t border-white/15 pt-8">
                <h2 className="vc-condensed text-[40px] leading-[0.92]">{t('vouchers.index.wrap_title')}</h2>
                <p className="mt-3 text-[16px] leading-snug text-[#c9c3b8]">{t('vouchers.index.wrap_lead')}</p>
                <Link href={`${makeUrl}?wrap=1`} className="vc-btn vc-btn-chalk mt-5 w-full">
                    {t('vouchers.index.wrap_cta')}
                </Link>
            </section>

            {mine.length > 0 && (
                <section className="mt-12">
                    <h2 className="vc-condensed text-[34px] leading-none">{t('vouchers.index.mine_title')}</h2>
                    <ul className="mt-4 divide-y divide-white/15 border-y border-white/15">
                        {mine.map((v) => (
                            <li key={v.url}>
                                <Link href={v.url} className="flex items-baseline justify-between gap-4 py-3 hover:text-white">
                                    <span className="min-w-0">
                                        <span className="block font-semibold">{v.to}</span>
                                        <span className="block truncate text-sm text-[color:var(--vc-dim)]">{v.promise}</span>
                                    </span>
                                    <span className="shrink-0 text-sm text-[color:var(--vc-dim)]">{t(`vouchers.status.${v.status}`)}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </>
    )
}

Index.layout = (page: ReactElement) => <VoucherLayout>{page}</VoucherLayout>
