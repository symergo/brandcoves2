import { useTranslations } from '../useTranslations'

/**
 * The buttons of This or that (owner, 2026-12-30: "Make the buttons more creative").
 *
 * Keys you press down, in the flat shapes of the Cove drawings: each shows what
 * it does. "None of both" is the pair itself, crossed out and falling apart
 * under the finger; the result is a present that fills up with every choice and
 * opens when there is enough to say something. Only for the game: everywhere
 * else a button is `Button`, which does not play. The look is `.gc-key` in app.css.
 */
export function NeitherButton({ onClick, disabled = false }: { onClick: () => void; disabled?: boolean }) {
    const { t } = useTranslations()

    return (
        <button type="button" onClick={onClick} disabled={disabled} className="gc-key gc-key-neither">
            <svg viewBox="0 0 56 44" className="h-9 w-auto shrink-0" aria-hidden="true">
                <g className="gc-key-left">
                    <rect x="5" y="8" width="20" height="29" rx="4" transform="rotate(-9 15 22)" className="fill-ill-orange" />
                </g>
                <g className="gc-key-right">
                    <rect x="31" y="8" width="20" height="29" rx="4" transform="rotate(9 41 22)" className="fill-ill-teal" />
                </g>
                <path d="M19 13l18 18M37 13L19 31" className="stroke-white" strokeWidth="12" strokeLinecap="round" />
                <path d="M19 13l18 18M37 13L19 31" className="stroke-ill-red" strokeWidth="6" strokeLinecap="round" />
            </svg>
            {t('gift.taste.neither')}
        </button>
    )
}

/** Shut while there is too little to go on, and it says how many choices are still needed. */
export function ResultButton({ answered, needed, onClick, disabled = false }: { answered: number; needed: number; onClick: () => void; disabled?: boolean }) {
    const { t } = useTranslations()
    const left = Math.max(0, needed - answered)
    const open = left === 0

    return (
        <button type="button" onClick={onClick} disabled={disabled || !open} className={`gc-key gc-key-result ${open ? 'is-open' : ''}`}>
            {!open && <span aria-hidden="true" className="gc-key-fill" style={{ width: `${(answered / needed) * 100}%` }} />}
            <svg viewBox="0 0 44 44" className="relative h-9 w-auto shrink-0" aria-hidden="true">
                {open && <path d="M22 20V10M13 19l-5-7M31 19l5-7" className="stroke-ill-peach" strokeWidth="4" strokeLinecap="round" />}
                <rect x="7" y="21" width="30" height="20" rx="3" className={open ? 'fill-ill-orange' : 'fill-ill-red'} />
                <rect x="19" y="21" width="6" height="20" className="fill-ill-peach" />
                <g className="gc-key-lid">
                    <path d="M22 14c-3-9-14-7-10 0zM22 14c3-9 14-7 10 0z" fill="none" className={open ? 'stroke-ill-peach' : 'stroke-ill-red-dark'} strokeWidth="4" strokeLinejoin="round" />
                    <rect x="4" y="14" width="36" height="9" rx="3" className={open ? 'fill-ill-orange' : 'fill-ill-red'} />
                    <rect x="19" y="14" width="6" height="9" className="fill-ill-peach" />
                </g>
            </svg>
            <span className="relative">{open ? t('gift.taste.done') : left === 1 ? t('gift.taste.to_go_one') : t('gift.taste.to_go', { count: left })}</span>
        </button>
    )
}

/** Not knowing is no answer: small, beside the question. */
export function NoIdeaButton({ onClick, disabled = false }: { onClick: () => void; disabled?: boolean }) {
    const { t } = useTranslations()

    return (
        <button type="button" onClick={onClick} disabled={disabled} className="gc-noidea">
            <span aria-hidden="true">?</span>
            {t('gift.taste.skip')}
        </button>
    )
}
