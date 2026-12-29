import { Link, usePage } from '@inertiajs/react'
import { buttonClasses } from './Button'
import type { SharedProps } from '../types'
import { useTranslations } from '../useTranslations'

/**
 * What somebody who followed a friend's link can do next: make their own.
 *
 * docs/strategy.md called this the weak arrow of the growth loop: a visitor on
 * a shared list was asked to claim something and never to start a list. The
 * voucher already asks its receiver to send one back; this is the same
 * question on the shared list and after the quiz (2026-12-29). At the end of
 * the page, after what they came for. Drawn as a list with one line written and
 * the rest still open; it was a solid orange card, the loudest thing on a page
 * that is about somebody else's list.
 */
export default function YourTurn({ from, className = '' }: { from: 'list' | 'quiz'; className?: string }) {
    const { market } = usePage<SharedProps>().props
    const { t } = useTranslations()

    return (
        <aside className={`grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-6 overflow-hidden bg-apricot p-5 text-ink sm:gap-x-10 sm:p-8 ${className}`}>
            <div className="min-w-0">
                <p className="gc-display text-3xl sm:text-4xl">{t(`your_turn.${from}_title`)}</p>
                <p className="mt-2 sm:text-lg">{t(`your_turn.${from}_body`)}</p>
                <Link href={`/${market.key}/lists?new=mine`} className={buttonClasses('primary', 'lg', 'mt-5')}>
                    {t('your_turn.cta')}
                </Link>
            </div>
            {/* A list with one line written and the rest still open. Decoration. */}
            <div aria-hidden="true" className="-mr-10 max-[359px]:hidden sm:mr-2">
                <div className="gc-paper">
                    <b>{t('home.send_list_paper')}</b>
                    <span>{t('home.send_list_1')}</span>
                    <span className="is-open" />
                    <span className="is-open" />
                </div>
            </div>
        </aside>
    )
}
