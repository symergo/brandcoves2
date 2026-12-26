import { Head, Link } from '@inertiajs/react'
import type { ReactElement } from 'react'
import VoucherTicket, { EXAMPLE_VOUCHER as EXAMPLE } from '../../Components/VoucherTicket'
import VoucherLayout from '../../Layouts/VoucherLayout'
import { useTranslations } from '../../useTranslations'

interface Props {
    mineCount: number
    mineUrl: string
    makeUrl: string
}

/** /vouchers: what this is, one button, and the visitor's own vouchers. */
export default function Index({ mineCount, mineUrl, makeUrl }: Props) {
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

            {/* Given and received live on their own page now ("Mijn bonnen"). */}
            {mineCount > 0 && (
                <Link href={mineUrl} className="vc-btn vc-btn-line mt-12 w-full">
                    {t('vouchers.index.mine_link', { count: String(mineCount) })}
                </Link>
            )}
        </>
    )
}

Index.layout = (page: ReactElement) => <VoucherLayout>{page}</VoucherLayout>
