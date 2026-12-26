import { Head, Link } from '@inertiajs/react'
import type { ReactElement } from 'react'
import { DesignIcon, type Design } from '../../Components/VoucherDesigns'
import type { VoucherView } from '../../Components/VoucherTicket'
import VoucherLayout from '../../Layouts/VoucherLayout'
import { useTranslations } from '../../useTranslations'

interface Row {
    name: string
    /** The promise; empty for a received voucher that is still closed. */
    line: string
    status: VoucherView['status']
    design: Design
    url: string
}

interface Props {
    sent: Row[]
    received: Row[]
    signedIn: boolean
    email: string | null
    signInUrl: string
    makeUrl: string
}

function List({ rows, empty, received }: { rows: Row[]; empty: string; received: boolean }) {
    const { t } = useTranslations()

    if (rows.length === 0) {
        return <p className="mt-3 text-[15px] text-[color:var(--vc-dim)]">{empty}</p>
    }

    return (
        <ul className="mt-4 divide-y divide-white/15 border-y border-white/15">
            {rows.map((v) => (
                <li key={v.url}>
                    <Link href={v.url} className="flex items-center gap-4 py-3 hover:text-white">
                        <DesignIcon design={v.design} />
                        <span className="min-w-0 flex-1">
                            <span className="block font-semibold">{received ? t('vouchers.mine.from', { name: v.name }) : t('vouchers.ticket.for', { name: v.name })}</span>
                            <span className="block truncate text-sm text-[color:var(--vc-dim)]">{v.line !== '' ? v.line : t('vouchers.mine.sealed')}</span>
                        </span>
                        <span className="shrink-0 text-sm text-[color:var(--vc-dim)]">{t(`vouchers.status.${v.status}`)}</span>
                    </Link>
                </li>
            ))}
        </ul>
    )
}

/**
 * "Mijn bonnen" (owner, 2026-12-26): given and received in one place. A guest
 * sees this browser's; the site's own sign-in brings the account's from any
 * device, including every voucher where its address asked for mail.
 */
export default function Mine({ sent, received, signedIn, email, signInUrl, makeUrl }: Props) {
    const { t } = useTranslations()

    return (
        <>
            <Head title={t('vouchers.mine.title')} />
            <h1 className="vc-condensed text-[52px] leading-[0.9]">{t('vouchers.mine.title')}</h1>

            {signedIn ? (
                <p className="mt-3 text-sm text-[color:var(--vc-dim)]">{t('vouchers.mine.signed_in', { email: email ?? '' })}</p>
            ) : (
                <section className="mt-6 space-y-3 bg-[color:var(--vc-chalk)] p-5 text-[color:var(--vc-ink)]">
                    <h2 className="vc-condensed text-[28px] leading-none">{t('vouchers.mine.signin_title')}</h2>
                    <p className="text-[15px] leading-snug">{t('vouchers.mine.signin_lead')}</p>
                    {/* A plain link: the site's sign-in page, then straight back here. */}
                    <a href={signInUrl} className="vc-btn vc-btn-red w-full">
                        {t('vouchers.mine.signin_button')}
                    </a>
                </section>
            )}

            <section className="mt-10">
                <h2 className="vc-condensed text-[34px] leading-none">{t('vouchers.mine.received')}</h2>
                <List rows={received} empty={t('vouchers.mine.empty_received')} received />
            </section>

            <section className="mt-10">
                <h2 className="vc-condensed text-[34px] leading-none">{t('vouchers.mine.given')}</h2>
                <List rows={sent} empty={t('vouchers.mine.empty_given')} received={false} />
            </section>

            <Link href={makeUrl} className="vc-btn vc-btn-red mt-10 w-full">
                {t('vouchers.mine.make')}
            </Link>
        </>
    )
}

Mine.layout = (page: ReactElement) => <VoucherLayout>{page}</VoucherLayout>
