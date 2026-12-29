import { Link, usePage } from '@inertiajs/react'
import type { ReactNode } from 'react'
import { buttonClasses } from './Button'
import ShareMenu from './ShareMenu'
import ToolIcon from './ToolIcon'
import VoucherTicket, { EXAMPLE_VOUCHER } from './VoucherTicket'
import type { SharedProps } from '../types'
import { useTranslations } from '../useTranslations'

/**
 * The four things here that need a second person, each drawn as what that
 * person gets: a ticket, a name out of the hat, a list, a vote.
 *
 * Drawn on the vouchers' dark table, so the ticket on the home page and the
 * page it opens are one place. Replaced the Secret Friend band and the
 * vouchers band, which each took a screen on a phone (2026-12-29).
 */
export default function SendSomething({ vouchers, origin }: { vouchers: { url: string; make: string } | null; origin: string }) {
    const { market } = usePage<SharedProps>().props
    const { t } = useTranslations()
    const base = `/${market.key}`

    return (
        <section className="vc-band gc-bleed mt-14 py-12 sm:mt-20 sm:py-16" aria-labelledby="send-heading">
            <div className="max-w-2xl">
                <h2 id="send-heading" className="gc-display text-4xl sm:text-5xl">
                    {t('home.send_title')}
                </h2>
                <p className="mt-3 text-lg text-[#c9c3b8]">{t('home.send_lead')}</p>
            </div>

            <ul className={`mt-8 grid gap-x-8 gap-y-10 sm:mt-10 sm:grid-cols-2 ${vouchers ? 'xl:grid-cols-4' : 'xl:grid-cols-3'}`}>
                {vouchers && (
                    <Thing name="voucher" make={vouchers.make} share={`${origin}/vouchers`}>
                        <div className="w-[300px] [zoom:0.46]">
                            <VoucherTicket voucher={EXAMPLE_VOUCHER} closed />
                        </div>
                    </Thing>
                )}
                <Thing name="santa" make={`${base}/santa?new=1`} share={`${origin}/santa`}>
                    <div className="gc-slips">
                        <span>Noor</span>
                        <span>Karim</span>
                        <span>{t('home.send_santa_slip')}</span>
                    </div>
                </Thing>
                <Thing name="list" make={`${base}/lists?new=mine`} share={`${origin}/lists`}>
                    <div className="gc-paper">
                        <b>{t('home.send_list_paper')}</b>
                        <span>{t('home.send_list_1')}</span>
                        <span className="is-done">{t('home.send_list_2')}</span>
                        <span>{t('home.send_list_3')}</span>
                        <i>{t('home.send_list_stamp')}</i>
                    </div>
                </Thing>
                <Thing name="group" make={`${base}/lists?new=group`} share={`${origin}/lists?view=group`}>
                    <div className="gc-votes">
                        {[4, 2, 1].map((votes, i) => (
                            <span key={votes}>
                                <b>{t(`home.send_group_${i + 1}`)}</b>
                                <em>
                                    {Array.from({ length: votes }, (_, dot) => (
                                        <ToolIcon key={dot} name="heart" className="h-3.5 w-3.5 fill-current" />
                                    ))}
                                </em>
                            </span>
                        ))}
                    </div>
                </Thing>
            </ul>
        </section>
    )
}

function Thing({ name, make, share, children }: { name: 'voucher' | 'santa' | 'list' | 'group'; make: string; share: string; children: ReactNode }) {
    const { t } = useTranslations()

    return (
        <li className="grid grid-cols-[132px_minmax(0,1fr)] items-center gap-5 sm:flex sm:flex-col sm:items-start sm:gap-0">
            {/* Decoration: the title beside it says the same in words. */}
            <div aria-hidden="true" className="flex h-[215px] items-center justify-center max-sm:h-auto sm:w-full sm:justify-start">
                {children}
            </div>
            <div className="flex min-w-0 flex-col items-start sm:mt-5 sm:flex-1">
                <h3 className="gc-display text-2xl">{t(`home.send_${name}_title`)}</h3>
                <p className="mt-1.5 text-[#c9c3b8] sm:flex-1">{t(`home.send_${name}_body`)}</p>
                <div className="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <Link href={make} className={buttonClasses('primary', 'md')}>
                        {t(`home.send_${name}_cta`)}
                    </Link>
                    <ShareMenu
                        url={share}
                        text={t(`home.send_${name}_tip`)}
                        label={t('home.send_tip')}
                        align="left"
                        triggerClassName="inline-flex min-h-11 items-center gap-2 text-sm whitespace-nowrap text-[#c9c3b8] underline decoration-[#6b665c] underline-offset-4 hover:text-white"
                    />
                </div>
            </div>
        </li>
    )
}
