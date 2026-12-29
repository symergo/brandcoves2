import { Head, Link, router, usePage } from '@inertiajs/react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { buttonClasses } from '../../Components/Button'
import PlayDialog from '../../Components/PlayDialog'
import ShareMenu from '../../Components/ShareMenu'
import SaveToList from '../../Components/SaveToList'
import SwipeCard from '../../Components/SwipeCard'
import type { ListKind } from '../../Components/ListKindBadge'
import ToolIcon from '../../Components/ToolIcon'
import { send } from '../../http'
import { useSignIn } from '../../signIn'
import { pictureAttributes, type ShopSizes } from '../../imageUrl'
import { listFrom, show as showToast } from '../../saveToast'
import { markSaved } from '../../savedItems'
import { formatPrice, type Cents, type SharedProps } from '../../types'
import { useTranslations } from '../../useTranslations'

interface Card {
    id: number
    title: string
    brand: string | null
    image: string | null
    /** Signed by the server for the image proxy's larger copies; null when it may not serve this one. */
    imageToken?: string | null
    /** The shop's own picture per width, where its server takes a size (ShopImageSizes). */
    imageSizes?: ShopSizes
    price: Cents | null
}

interface Props {
    /** Who "Find a gift" said this is for; see App\Services\Gift\CarriedWho. */
    carried: { person: { id: string; name: string } | null; relationship: string | null; forMe: boolean; gender?: string | null }
    cards: Card[]
    /** The list right swipes go into, when opened from "Add a product" on a list. */
    into?: { id: string; title: string } | null
    urls: { next: string; finder: string; mine?: string | null; back?: string | null }
}

interface SaveResult {
    itemId: number
    listId: string
    listTitle: string
    listKind?: ListKind
    messageTemplate?: string
    message: string
}

/** Swipes for yourself are kept in "Mijn smaak" every this many, and on Stop. */
const KEEP_EVERY = 10

/** Ask for more while this many cards are still waiting, so the next is ready. */
const LOW_WATER = 3

/** What the next request carries at most; the server caps the same. */
const MAX_SWIPES = 200
const MAX_EXCLUDE = 400

/**
 * Swipe gifts: one product at a time, right onto the list, left to pass
 * (owner, 2026-09-28). No end but the visitor's own: the page asks for more
 * whenever it runs low, and Stop leaves.
 *
 * A right swipe saves straight away for a signed-in visitor, through the same
 * `POST /list-items` as every Save button, so the toast and its Undo are the
 * site's own. Which list: the saved person's (made on the first right swipe,
 * never on opening the page), a list for the relationship picked, and for
 * yourself or nobody in particular the one a Save button would pick. A
 * visitor who is not signed in keeps what they chose on the page, and Stop
 * shows it with a Save button each, which is where signing in is asked.
 *
 * The swipes are only in this page's state, as in This or that: a half
 * finished session is not worth a row. See docs/features/swipe-gifts.md.
 *
 * ## A popup, not a page (owner, 2026-09-29)
 *
 * "Bigger pictures, no scrolling... maybe a popup?" On a phone the site's
 * header above and footer below left a small card in a page that scrolled.
 * So the whole thing is a dialog over the page: the full screen on a phone,
 * a tall panel over a dimmed page from `sm` up. The card takes every pixel
 * the top bar and the two round buttons leave, the picture most of it, and
 * the page behind does not scroll while it is open. Its close button is Stop.
 */
export default function Swipe({ carried, cards: first, into = null, urls }: Props) {
    const { t } = useTranslations()
    const { market, auth, savingTo } = usePage<SharedProps>().props
    const base = `/${market.key}`

    const [queue, setQueue] = useState<Card[]>(first)
    const [yes, setYes] = useState<number[]>([])
    const [no, setNo] = useState<number[]>([])
    const [chosen, setChosen] = useState<Card[]>([])
    const [fetching, setFetching] = useState(false)
    const [exhausted, setExhausted] = useState(first.length === 0)
    const [stopped, setStopped] = useState(false)
    const [failed, setFailed] = useState(false)
    // Where the right swipes go: the list it was opened for, else learned from the first save.
    const [list, setList] = useState<{ id: string; title: string } | null>(into)
    const [saved, setSaved] = useState(0)
    const listRequest = useRef<Promise<string | undefined> | null>(null)
    const seen = useRef<number[]>(first.map((c) => c.id))

    const current = queue[0]

    const more = useCallback(() => {
        if (fetching || exhausted) {
            return
        }

        setFetching(true)
        send<{ cards: Card[] }>(urls.next, 'POST', {
            yes: yes.slice(-MAX_SWIPES),
            no: no.slice(-MAX_SWIPES),
            exclude: seen.current.slice(-MAX_EXCLUDE),
            recipient_id: carried.person?.id ?? null,
            // Who it is for, so the server starts from the same seed (DeckSeeds).
            relationship: carried.relationship,
            for_me: carried.forMe,
            gender: carried.gender ?? null,
        })
            .then(({ cards }) => {
                const fresh = cards.filter((c) => !seen.current.includes(c.id))
                seen.current = [...seen.current, ...fresh.map((c) => c.id)]
                setQueue((q) => [...q, ...fresh])

                if (fresh.length === 0) {
                    setExhausted(true)
                }
            })
            .catch(() => setExhausted(true))
            .finally(() => setFetching(false))
    }, [fetching, exhausted, urls.next, yes, no, carried.person])

    useEffect(() => {
        if (!stopped && queue.length <= LOW_WATER) {
            more()
        }
    }, [queue.length, stopped, more])

    /**
     * The list a right swipe lands on. Asked for once, on the first right
     * swipe; undefined leaves the choice to the save itself, as a Save button
     * with nothing chosen does.
     */
    const target = (): Promise<string | undefined> => {
        if (list) {
            return Promise.resolve(list.id)
        }

        listRequest.current ??= carried.person
            ? send<{ id: string }>(`${base}/people/${carried.person.id}/list`, 'POST').then((l) => l.id)
            : carried.relationship
              ? send<{ id: string }>(`${base}/people/for-relationship/list`, 'POST', {
                    relationship: carried.relationship,
                }).then((l) => l.id)
              : Promise.resolve(savingTo?.id)

        return listRequest.current
    }

    const save = (card: Card) => {
        setFailed(false)
        target()
            .then((wishlistId) =>
                send<SaveResult>(`${base}/list-items`, 'POST', {
                    group_id: card.id,
                    ...(wishlistId ? { wishlist_id: wishlistId } : {}),
                }),
            )
            .then((result) => {
                setList({ id: result.listId, title: result.listTitle })
                setSaved((n) => n + 1)
                markSaved(card.id, result.listId, result.itemId)
                showToast({
                    message: result.message,
                    list: listFrom(result),
                    tone: 'ok',
                    undo: { itemId: result.itemId, groupId: card.id },
                    listId: result.listId,
                })
            })
            .catch(() => {
                listRequest.current = null
                setFailed(true)
            })
    }

    /*
     * Swiping for yourself, signed in: the swipes also go to "Mijn smaak"
     * (owner, 2026-09-29), as one-card choices, so the interests and the taste
     * poles they show are kept (MyTasteController::learn). Every
     * KEEP_EVERY swipes and on Stop, the latest hundred each time: the server
     * merges, so sending one again adds nothing twice, and a closed tab loses
     * at most the last few.
     */
    const swipes = useRef<{ shown: number[]; verdict: 'like' | 'dislike' }[]>([])
    const keepInMine = (): Promise<unknown> =>
        // Any swipe at all (2026-09-30): Stop after three swipes used to keep
        // nothing, because only every KEEP_EVERY-th swipe sent.
        urls.mine && swipes.current.length > 0
            ? send(urls.mine, 'POST', { choices: swipes.current.slice(-100) }).catch(() => undefined)
            : Promise.resolve()

    const verdict = (value: 'yes' | 'no') => {
        if (!current) {
            return
        }

        swipes.current = [...swipes.current, { shown: [current.id], verdict: value === 'yes' ? 'like' : 'dislike' }]

        if (swipes.current.length % KEEP_EVERY === 0) {
            void keepInMine()
        }

        if (value === 'yes') {
            setYes((ids) => [...ids, current.id])
            setChosen((c) => [...c, current])

            if (auth.user) {
                save(current)
            }
        } else {
            setNo((ids) => [...ids, current.id])
        }

        setQueue((q) => q.slice(1))
    }

    /**
     * Stop: to the list the right swipes went to, or back to Find a gift
     * when nothing was chosen. Only a visitor who is not signed in and chose
     * something stays, to save what they chose.
     */
    const stop = () => {
        // Back to My taste when opened from there, once the swipes are kept,
        // so the page shows what they added.
        if (urls.back) {
            const back = urls.back
            void keepInMine().then(() => router.visit(back))
            return
        }

        void keepInMine()

        if (stopped) {
            router.visit(urls.finder)
        } else if (list) {
            router.visit(`${base}/lists/${list.id}`)
        } else if (chosen.length > 0 && !auth.user) {
            setStopped(true)
        } else {
            router.visit(urls.finder)
        }
    }

    // Arrow keys: right onto the list, left to pass. Escape is Stop (PlayDialog).
    useEffect(() => {
        if (stopped || !current) {
            return
        }

        const onKey = (event: KeyboardEvent) => {
            const el = event.target as HTMLElement | null

            if (el && ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName)) {
                return
            }

            if (event.key === 'ArrowRight') {
                event.preventDefault()
                verdict('yes')
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault()
                verdict('no')
            }
        }

        window.addEventListener('keydown', onKey)

        return () => window.removeEventListener('keydown', onKey)
    })

    const who = carried.forMe
        ? t('gift.who_me_label')
        : (carried.person?.name ?? (carried.relationship ? t(`gift.relationships.${carried.relationship}`) : null))

    const count = list
        ? t('gift.swipe.saved_count', { count: String(saved), list: list.title })
        : chosen.length > 0
          ? t('gift.swipe.liked_count', { count: String(chosen.length) })
          : null

    return (
        <>
            <Head title={t('gift.swipe.title')} />

            <PlayDialog
                icon="swipe"
                title={t('gift.swipe.title')}
                // For whom and how many; the labelled buttons below say what to do.
                subtitle={
                    [who ? t('gift.for_label', { who }) : null, count, urls.mine ? t('gift.swipe.to_my_taste') : null]
                        .filter(Boolean)
                        .join(' · ') || null
                }
                onClose={stop}
                closeLabel={t('gift.swipe.stop')}
                aside={
                    list && (
                        <Link href={`${base}/lists/${list.id}`} className="shrink-0 text-sm font-medium text-accent-dark underline">
                            {t('gift.swipe.to_list')}
                        </Link>
                    )
                }
            >
                    {failed && (
                        <p role="alert" className="px-4 text-sm text-danger">
                            {t('gift.swipe.save_failed')}
                        </p>
                    )}

                    {stopped ? (
                        <div className="min-h-0 flex-1 overflow-y-auto px-4 pb-4">
                            <Chosen cards={chosen} finder={urls.finder} />
                        </div>
                    ) : current ? (
                        <>
                            {/* Every pixel the bars leave, most of it the picture. */}
                            <div className="flex min-h-0 flex-1 justify-center px-3 pt-1">
                                <SwipeCard
                                    key={current.id}
                                    label={t('gift.swipe.card_label', { title: current.title })}
                                    onVerdict={verdict}
                                    yesLabel={t('gift.swipe.yes')}
                                    noLabel={t('gift.swipe.no')}
                                    className="h-full w-full"
                                >
                                    <CardPicture card={current} />
                                    <span className="mt-3 shrink-0">
                                        {current.brand && <span className="block text-xs text-ink-soft">{current.brand}</span>}
                                        <span className="line-clamp-2 font-medium">{current.title}</span>
                                        {current.price !== null && (
                                            <span className="mt-1 block text-sm text-ink-soft">{formatPrice(current.price, market)}</span>
                                        )}
                                    </span>
                                </SwipeCard>
                            </div>

                            {/* Two round buttons within a thumb's reach: the swipe's equals, never replaced by it. */}
                            <div className="flex shrink-0 items-start justify-center gap-10 px-4 pt-3 pb-4">
                                <button
                                    type="button"
                                    onClick={() => verdict('no')}
                                    className="flex flex-col items-center gap-1 text-xs text-ink-soft"
                                >
                                    <span className="flex h-16 w-16 items-center justify-center rounded-full border-2 border-line bg-card text-ink shadow-sm hover:border-ink">
                                        <ToolIcon name="close" className="h-7 w-7" />
                                    </span>
                                    {t('gift.swipe.no_button')}
                                </button>
                                <button
                                    type="button"
                                    onClick={() => verdict('yes')}
                                    className="flex flex-col items-center gap-1 text-xs text-ink-soft"
                                >
                                    <span className="flex h-16 w-16 items-center justify-center rounded-full bg-accent text-white shadow-sm hover:bg-accent-dark">
                                        <ToolIcon name="wishlist" className="h-7 w-7" />
                                    </span>
                                    {t('gift.swipe.yes_button')}
                                </button>
                            </div>
                            <p className="hidden shrink-0 pb-3 text-center text-xs text-ink-soft sm:block">{t('gift.swipe.keys_hint')}</p>
                        </>
                    ) : fetching ? (
                        <p className="flex flex-1 items-center justify-center text-ink-soft">
                            {t('gift.swipe.loading')}
                            <span className="motion-safe:animate-pulse">...</span>
                        </p>
                    ) : (
                        <div className="min-h-0 flex-1 overflow-y-auto px-4 pt-3 pb-4">
                            {chosen.length > 0 && !auth.user ? (
                                <>
                                    <Chosen cards={chosen} finder={urls.finder} />
                                    <p className="mt-6 text-sm text-ink-soft">{t('gift.swipe.empty')}</p>
                                </>
                            ) : (
                                <div className="pt-10 text-center">
                                    <h2 className="gc-display text-3xl">{t('gift.swipe.empty_title')}</h2>
                                    <p className="mt-1 text-ink-soft">{t('gift.swipe.empty')}</p>
                                    <Link
                                        href={list ? `${base}/lists/${list.id}` : urls.finder}
                                        className={buttonClasses('primary', 'lg', 'mt-4')}
                                    >
                                        {list ? t('gift.swipe.to_list') : t('gift.swipe.back')}
                                    </Link>
                                </div>
                            )}
                        </div>
                    )}
            </PlayDialog>
        </>
    )
}

/**
 * The picture, as large as the card allows: up to 960 wide from the shop's own
 * server where it takes a size (or the image proxy's copies, were it on), the
 * shop's plain picture otherwise.
 */
function CardPicture({ card }: { card: Card }) {
    const [proxyFailed, setProxyFailed] = useState(false)

    if (!card.image) {
        return <span className="min-h-0 flex-1" />
    }

    return (
        <span className="flex min-h-0 flex-1 items-center justify-center">
            <img
                {...pictureAttributes(card.image, card.imageToken, proxyFailed, 640, '(min-width: 640px) 448px, 100vw', [480, 640, 960], card.imageSizes)}
                onError={() => setProxyFailed(true)}
                alt=""
                draggable={false}
                // Filling the box, not only shrinking into it: a shop's small
                // picture grows to the card rather than floating in white.
                className="h-full w-full object-contain"
            />
        </span>
    )
}

/** What a visitor who is not signed in chose, each with the site's Save button. */
function Chosen({ cards, finder }: { cards: Card[]; finder: string }) {
    const { t } = useTranslations()
    const { market, canonical } = usePage<SharedProps>().props
    const signIn = useSignIn()

    /*
     * Remember what was chosen before asking to sign in, so signing in saves
     * it (owner, 2026-10-05: "the items are not saved"). The button only
     * opened the dialog, and the choice lived in this page alone: a magic
     * link comes back in another tab or another hour, to a round that has
     * started over. `PendingSave` holds the ids for an hour and puts them all
     * on the default list at sign-in, as it does for a single save.
     */
    async function signInToSave(): Promise<void> {
        try {
            await send(`/${market.key}/save-intent`, 'POST', {
                group_ids: cards.map((card) => card.id),
                return_to: window.location.pathname + window.location.search,
            })
        } catch {
            // Losing the intent makes for a worse sign-in, not a broken one.
        }

        signIn.open(t('gift.swipe.sign_in_to_save'))
    }

    return (
        <div className="mt-6 text-left">
            <h2 className="gc-display text-3xl">
                {cards.length === 1 ? t('gift.swipe.done_one') : t('gift.swipe.done_count', { count: String(cards.length) })}
            </h2>
            <p className="mt-1">{t('gift.swipe.done_lead')}</p>
            {/*
              A button rather than a sentence (owner, 2026-10-05): it read
              "Bewaar ze op een lijst. Daarvoor log je in." and left the
              visitor to find the way in themselves.
            */}
            <button type="button" onClick={() => void signInToSave()} className={buttonClasses('primary', 'lg', 'mt-4 w-full')}>
                {t('gift.swipe.sign_in_to_save')}
            </button>
            <ul className="mt-5 divide-y divide-line border-y-2 border-ink bg-card">
                {cards.map((card) => (
                    <li key={card.id} className="flex items-center gap-3 p-3">
                        <span className="flex h-14 w-14 shrink-0 items-center justify-center">
                            {card.image && <img src={card.image} alt="" className="max-h-full max-w-full object-contain" />}
                        </span>
                        <span className="min-w-0 flex-1">
                            <span className="line-clamp-2 text-sm font-medium">{card.title}</span>
                            {card.price !== null && (
                                <span className="text-xs text-ink-soft">{formatPrice(card.price, market)}</span>
                            )}
                        </span>
                        <SaveToList groupId={card.id} compact />
                    </li>
                ))}
            </ul>
            <div className="mt-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                {/* The tool, not what they chose: that is only on this page until it is saved. */}
                <ShareMenu
                    url={new URL(`/${market.key}/gift/swipe`, canonical).href}
                    text={t('gift.swipe.tip_text')}
                    label={t('home.send_tip')}
                    align="left"
                    triggerClassName={buttonClasses('secondary')}
                />
                <Link href={finder} className={buttonClasses('ghost')}>
                    {t('gift.swipe.back')}
                </Link>
            </div>
        </div>
    )
}
