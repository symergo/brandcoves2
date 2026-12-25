import { Link, usePage } from '@inertiajs/react'
import type { PropsWithChildren } from 'react'
import CookieBanner from '../Components/CookieBanner'
import FlashMessage from '../Components/FlashMessage'
import type { SharedProps } from '../types'
import { useTranslations } from '../useTranslations'

/**
 * The vouchers' own frame: a dark table for the ticket to lie on, a small
 * header, nothing else (docs/features/vouchers.md). The site's header and
 * footer would put a catalogue around a promise between two people; the
 * GiftCoves name stays, as a link home.
 */
export default function VoucherLayout({ children }: PropsWithChildren) {
    const { market } = usePage<SharedProps>().props
    const { t } = useTranslations()
    const home = `/${market.key}`

    return (
        <div className="vc flex flex-col">
            <header className="mx-auto flex w-full max-w-md items-baseline justify-between px-5 pt-4">
                <Link href={home} className="text-lg font-extrabold tracking-tight">
                    GiftCoves
                </Link>
                <Link href={`${home}/vouchers`} className="text-sm text-[color:var(--vc-dim)] hover:text-[color:var(--vc-chalk)]">
                    {t('vouchers.nav')}
                </Link>
            </header>
            <div className="vc-flash mx-auto w-full max-w-md px-5">
                <FlashMessage />
            </div>
            <main id="main" className="mx-auto w-full max-w-md flex-1 px-5 pt-6 pb-10">
                {children}
            </main>
            <p className="pb-4 text-center text-[11px] text-[#77726a]">{t('vouchers.ticket.disclaimer')}</p>
            <CookieBanner />
        </div>
    )
}
