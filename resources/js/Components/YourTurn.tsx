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
 * the page, after what they came for.
 */
export default function YourTurn({ from, className = '' }: { from: 'list' | 'quiz'; className?: string }) {
    const { market } = usePage<SharedProps>().props
    const { t } = useTranslations()

    return (
        <aside className={`flex flex-wrap items-center justify-between gap-x-8 gap-y-4 rounded-card bg-hero p-5 text-ink sm:p-6 ${className}`}>
            <div className="min-w-0">
                <p className="gc-display text-2xl">{t(`your_turn.${from}_title`)}</p>
                <p className="mt-1">{t(`your_turn.${from}_body`)}</p>
            </div>
            <Link href={`/${market.key}/lists?new=mine`} className={buttonClasses('primary', 'lg')}>
                {t('your_turn.cta')}
            </Link>
        </aside>
    )
}
