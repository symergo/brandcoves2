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
/**
 * The language switch (owner, 2026-12-26). Plain links to the same page in
 * the other language: a voucher is found by its secret in any voucher market,
 * so the receiver keeps their voucher. It does not write the site's market
 * choice (only the site's own switcher does, CLAUDE.md).
 */
function languages(current: string): { code: string; market: string }[] {
    return [
        { code: 'NL', market: current === 'nl-nl' ? 'nl-nl' : 'be-nl' },
        { code: 'FR', market: 'be-fr' },
        { code: 'EN', market: 'en' },
        { code: 'ES', market: 'es' },
    ]
}

export default function VoucherLayout({ children }: PropsWithChildren) {
    const page = usePage<SharedProps>()
    const { market } = page.props
    const { t } = useTranslations()
    const home = `/${market.key}`
    // This page's path after the market, e.g. "/vouchers/v/abc".
    const rest = page.url.startsWith(home) ? page.url.slice(home.length) : '/vouchers'

    return (
        <div className="vc flex flex-col">
            <header className="mx-auto flex w-full max-w-md items-baseline justify-between px-5 pt-4">
                <Link href={home} className="text-lg font-extrabold tracking-tight">
                    GiftCoves
                </Link>
                <nav className="flex items-baseline gap-4 text-sm text-[color:var(--vc-dim)]">
                    <Link href={`${home}/vouchers/mine`} className="hover:text-[color:var(--vc-chalk)]">
                        {t('vouchers.nav_mine')}
                    </Link>
                    <span className="flex gap-2" role="group" aria-label={t('vouchers.lang_label')}>
                        {languages(market.key).map((l) => (
                            <a
                                key={l.code}
                                href={`/${l.market}${rest}`}
                                hrefLang={l.code.toLowerCase()}
                                aria-current={l.market === market.key ? 'true' : undefined}
                                className={l.market === market.key ? 'font-semibold text-[color:var(--vc-chalk)]' : 'hover:text-[color:var(--vc-chalk)]'}
                            >
                                {l.code}
                            </a>
                        ))}
                    </span>
                </nav>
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
