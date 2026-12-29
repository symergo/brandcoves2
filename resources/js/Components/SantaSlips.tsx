import { useState } from 'react'
import { useTranslations } from '../useTranslations'

/** Made-up names, the ones on the home page's slips. */
const NAMES = ['Noor', 'Karim', 'Lotte']

/**
 * Three folded slips to draw one from, on the Secret Friend start page.
 *
 * It shows the one rule of the game by doing it: you open a slip, you see one
 * name, the others stay shut, also when you press them. Nothing is stored and
 * nobody is drawn; the real draw is the group's.
 */
export default function SantaSlips() {
    const { t } = useTranslations()
    const [open, setOpen] = useState<number | null>(null)

    return (
        <div role="group" aria-label={t('santa.hub.try_title')}>
            {/* Both sentences in one cell, so the slips stay where they are when the longer one appears. */}
            <p className="gc-display grid items-end text-2xl">
                <span className={`[grid-area:1/1] ${open === null ? '' : 'invisible'}`}>{t('santa.hub.try_title')}</span>
                <span className={`[grid-area:1/1] ${open === null ? 'invisible' : ''}`}>{t('santa.hub.try_done')}</span>
            </p>
            {/* The name lands in the button just pressed, which a screen reader does not read again. */}
            <span className="sr-only" aria-live="polite">
                {open !== null && `${t('santa.you_have', { name: NAMES[open] })}. ${t('santa.hub.try_done')}`}
            </span>
            <div className="gc-draw mt-5">
                {NAMES.map((name, i) => (
                    <button
                        key={name}
                        type="button"
                        className={open === i ? 'is-open' : undefined}
                        // Not `disabled`: that would drop the keyboard's place on the page.
                        aria-disabled={open !== null && open !== i}
                        aria-label={open === i ? undefined : `${t('santa.hub.try_slip', { number: i + 1 })}: ${t('santa.reveal_front')}`}
                        onClick={() => setOpen((drawn) => drawn ?? i)}
                    >
                        {open === i ? t('santa.you_have', { name }) : t('santa.reveal_front')}
                    </button>
                ))}
            </div>
        </div>
    )
}
