import { Link, usePage } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import { buttonClasses } from './Button'
import { NeitherButton } from './PlayButtons'
import ShareMenu from './ShareMenu'
import { pictureAttributes, type ShopSizes } from '../imageUrl'
import { leaveTasteStart } from '../tasteStart'
import type { SharedProps } from '../types'
import { useTranslations } from '../useTranslations'

export interface PairCard {
    id: number
    title: string
    image: string | null
    imageToken?: string | null
    imageSizes?: ShopSizes
}

/** Pairs played; the server sends a few more, as spares. */
const PLAYED = 3

/**
 * This or that, playable in the hero (docs/features/homepage.md).
 *
 * Three pairs, the same for everybody that day. The choices travel on to the
 * game (tasteStart), so somebody who goes on starts at round four, not again
 * at one. No prices: with them the question becomes which one is worth more.
 */
export default function HeroPairs({ pairs: given, origin }: { pairs: PairCard[][]; origin: string }) {
    const { market } = usePage<SharedProps>().props
    const { t } = useTranslations()
    // The card chosen per pair, or null for "none of both".
    const [picked, setPicked] = useState<(number | null)[]>([])

    // A shop takes a picture down before the feed knows. A pair with a hole in it
    // is no choice, so it is left out. Only the pair on show can report one, so
    // the pairs already played keep their place.
    const [broken, setBroken] = useState<number[]>([])
    const pairs = given.filter((round) => !round.some((card) => broken.includes(card.id))).slice(0, PLAYED)

    const pair = pairs[picked.length]
    const chosen = pairs.slice(0, picked.length).flatMap((round, i) => round.filter((card) => card.id === picked[i]))

    const carry = () =>
        leaveTasteStart({
            market: market.key,
            rounds: pairs,
            choices: pairs.map((round, i) => {
                const shown = round.map((card) => card.id)
                const pick = picked[i]

                return pick === null ? { shown, verdict: 'dislike' as const } : { shown, picked: pick }
            }),
        })

    if (pairs.length === 0) return null

    return (
        <section aria-labelledby="pairs-heading" className="w-full max-w-md justify-self-center">
            <div className="flex items-baseline justify-between gap-3">
                <h2 id="pairs-heading" className="gc-display text-2xl" aria-live="polite">
                    {pair ? t('home.pairs_question') : t(chosen.length > 0 ? 'home.pairs_done' : 'home.pairs_done_none')}
                </h2>
                {pair && (
                    <span className="shrink-0 text-sm font-medium tabular-nums">
                        {picked.length + 1}/{pairs.length}
                    </span>
                )}
            </div>

            {pair ? (
                <>
                    <div key={picked.length} className="gc-deal relative mt-4 grid grid-cols-2 gap-3">
                        {pair.map((card) => (
                            <button
                                key={card.id}
                                type="button"
                                onClick={() => setPicked([...picked, card.id])}
                                aria-label={t('gift.taste.pick_label', { title: card.title })}
                                className="gc-pick flex min-w-0 flex-col rounded-card bg-card p-4 text-left"
                            >
                                <Picture card={card} className="aspect-square w-full" onBroken={() => setBroken((ids) => [...ids, card.id])} />
                                <span className="mt-2 line-clamp-2 min-h-10 text-sm leading-5 font-medium">{card.title}</span>
                            </button>
                        ))}
                        <span
                            aria-hidden="true"
                            className="gc-display pointer-events-none absolute top-[38%] left-1/2 flex h-11 w-11 -translate-x-1/2 items-center justify-center rounded-full bg-ink text-lg text-white"
                        >
                            {t('home.pairs_or')}
                        </span>
                    </div>
                    <div className="mt-3 text-center">
                        <NeitherButton onClick={() => setPicked([...picked, null])} />
                    </div>
                </>
            ) : (
                <div className="mt-3 rounded-card bg-card p-5">
                    {chosen.length > 0 && (
                        <ul className="mb-4 grid grid-cols-3 gap-3" aria-label={t('home.pairs_yours')}>
                            {chosen.map((card) => (
                                <li key={card.id} className="min-w-0">
                                    <Picture card={card} className="aspect-square w-full" />
                                    <span className="mt-1 line-clamp-2 text-xs">{card.title}</span>
                                </li>
                            ))}
                        </ul>
                    )}
                    <p>{t(chosen.length > 0 ? 'home.pairs_done_body' : 'home.pairs_done_none_body')}</p>
                    <div className="mt-4 flex flex-wrap items-center gap-3">
                        <Link href={`/${market.key}/gift/taste?for=me`} onClick={carry} className={buttonClasses('primary', 'md')}>
                            {t('home.pairs_go_on')}
                        </Link>
                        {chosen.length > 0 && (
                            <ShareMenu
                                url={origin}
                                text={t('home.pairs_share_text', { things: chosen.map((card) => card.title).join(', ') })}
                                label={t('home.pairs_share')}
                                align="left"
                            />
                        )}
                    </div>
                </div>
            )}
        </section>
    )
}

function Picture({ card, className, onBroken }: { card: PairCard; className: string; onBroken?: () => void }) {
    const [failed, setFailed] = useState(false)
    const img = useRef<HTMLImageElement>(null)

    // First the proxy, then the shop's own address, then nothing is left to try.
    const fail = () => (failed || !card.imageToken ? onBroken?.() : setFailed(true))

    // Server-rendered: the picture can fail before React listens for it.
    useEffect(() => {
        if (img.current?.complete && img.current.naturalWidth === 0) fail()
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [])

    return (
        <span className={`flex items-center justify-center ${className}`}>
            {card.image && (
                <img
                    {...pictureAttributes(card.image, card.imageToken, failed, 320, '(min-width: 640px) 200px, 45vw', [160, 320, 480], card.imageSizes)}
                    ref={img}
                    onError={fail}
                    alt=""
                    draggable={false}
                    className="h-full w-full object-contain"
                />
            )}
        </span>
    )
}
