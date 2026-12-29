import { Link, usePage } from '@inertiajs/react'
import type { ReactNode } from 'react'
import ShareMenu from './ShareMenu'
import ToolIcon from './ToolIcon'
import VoucherTicket, { EXAMPLE_VOUCHER } from './VoucherTicket'
import type { SharedProps } from '../types'
import { useTranslations } from '../useTranslations'

/**
 * The four things here that need a second person, each drawn as what that
 * person gets: a ticket, a name out of the hat, a list, a vote.
 *
 * Four equal cards on the page itself (owner, 2026-12-29: "the black background
 * does not look right", "the whole page looks a bit messy"): the dark table is
 * the vouchers' own room. One link per card, and one share button for the
 * section instead of the same one four times.
 */
export default function SendSomething({ vouchers, origin }: { vouchers: { url: string; make: string } | null; origin: string }) {
    const { market } = usePage<SharedProps>().props
    const { t } = useTranslations()
    const base = `/${market.key}`

    return (
        <section className="mt-16 sm:mt-24" aria-labelledby="send-heading">
            <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
                <div className="max-w-2xl">
                    <h2 id="send-heading" className="gc-display text-3xl sm:text-4xl">
                        {t('home.send_title')}
                    </h2>
                    <p className="mt-2 text-ink-soft">{t('home.send_lead')}</p>
                </div>
                <ShareMenu url={origin} text={t('home.send_tip_text')} label={t('home.send_tip')} align="left" />
            </div>

            <ul className={`mt-6 grid gap-3 sm:grid-cols-2 sm:gap-6 ${vouchers ? 'xl:grid-cols-4' : 'xl:grid-cols-3'}`}>
                {vouchers && (
                    <Thing name="voucher" href={vouchers.make}>
                        <div className="w-[300px] [zoom:0.4]">
                            <VoucherTicket voucher={EXAMPLE_VOUCHER} closed />
                        </div>
                    </Thing>
                )}
                <Thing name="santa" href={`${base}/santa?new=1`}>
                    <div className="gc-slips">
                        <span>Noor</span>
                        <span>Karim</span>
                        <span>{t('home.send_santa_slip')}</span>
                    </div>
                </Thing>
                <Thing name="list" href={`${base}/lists?new=mine`}>
                    <div className="gc-paper">
                        <b>{t('home.send_list_paper')}</b>
                        <span>{t('home.send_list_1')}</span>
                        <span className="is-done">{t('home.send_list_2')}</span>
                        <span>{t('home.send_list_3')}</span>
                        <i>{t('home.send_list_stamp')}</i>
                    </div>
                </Thing>
                <Thing name="group" href={`${base}/lists?new=group`}>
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

function Thing({ name, href, children }: { name: 'voucher' | 'santa' | 'list' | 'group'; href: string; children: ReactNode }) {
    const { t } = useTranslations()

    return (
        <li>
            <Link
                href={href}
                className="group flex h-full items-center gap-5 rounded-card border border-line bg-card p-5 transition hover:border-ink sm:flex-col sm:items-stretch sm:gap-0 sm:p-6"
            >
                {/* Decoration: the title beside it says the same in words. */}
                <div aria-hidden="true" className="gc-thing flex shrink-0 items-center justify-center max-sm:[zoom:0.66] sm:h-[196px] sm:w-full max-sm:w-[158px]">
                    {children}
                </div>
                <div className="flex min-w-0 flex-1 flex-col sm:mt-6">
                    <h3 className="gc-display text-2xl">{t(`home.send_${name}_title`)}</h3>
                    <p className="mt-1.5 flex-1 text-ink-soft">{t(`home.send_${name}_body`)}</p>
                    <span className="mt-3 font-medium text-accent-dark group-hover:text-ink sm:mt-4">{t(`home.send_${name}_cta`)} →</span>
                </div>
            </Link>
        </li>
    )
}
