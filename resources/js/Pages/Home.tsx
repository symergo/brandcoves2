import { Head, Link, usePage } from '@inertiajs/react'
import CoveSubscribe from '../Components/CoveSubscribe'
import SaveToList from '../Components/SaveToList'
import CoveIcon, { type CoveKey } from '../Components/CoveIcon'
import SearchCard from '../Components/SearchCard'
import GiftArt from '../Components/GiftArt'
import HeroPairs, { type PairCard } from '../Components/HeroPairs'
import SendSomething from '../Components/SendSomething'
import ToolIcon, { type ToolKey } from '../Components/ToolIcon'
import { buttonClasses } from '../Components/Button'
import { formatCountdown, formatDay, formatPrice, type SharedProps } from '../types'
import { ListThumb } from '../Components/ListRow'
import { useTranslations } from '../useTranslations'
import SceneIllustration, { type SceneKey } from '../Components/SceneIllustration'

interface Props {
    /** An Amazon sales event while it runs, on the NL and BE markets (AmazonEvent). */
    amazonEvent?: { key: string; url: string; image: string; title: string; body: string; cta: string } | null
    today: {
        theme: string
        blurb: string | null
        date: string
        label: string
        url: string
        finds: { id: number; title: string; image: string | null; price: number | null; url: string }[]
    } | null
    /** Signed in only: your Coves, last changed first, and your people, nearest date first. */
    mine?: { coves: MyCove[]; people: MyPerson[] } | null
    /** The vouchers' landing page and maker; null where the market has none yet. */
    vouchers?: { url: string; make: string } | null
    /** The newest published Coves other than the Daily, newest first. */
    latest?: LatestCove[]
    /** Three pairs of This or that; empty where a market has too little to choose from. */
    pairs?: PairCard[][]
    /** Who a gift can be for, as Find a gift asks it. */
    relationships?: { value: string; label: string }[]
    /** This page's absolute address, for the share buttons. */
    origin: string
}

/** A birthday this close is the first thing the page says. */
const SOON = 30

/** One rhythm for the whole page: the same air, heading and side link in every section. */
const SECTION = 'mt-16 sm:mt-24'
const HEADING = 'gc-display text-3xl sm:text-4xl'
const HEADING_ROW = 'flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2'
const HEADING_LINK = 'font-medium text-accent-dark hover:text-ink'

/** Rows beside the Daily card, so the two columns end at about the same height. */
const LATEST_SHOWN = 4

interface LatestCove {
    id: number
    kind: 'daily' | 'gift' | 'guide' | 'brand'
    title: string
    intro: string
    image: string | null
    scene: SceneKey | null
    url: string
}

interface MyCove {
    id: string
    title: string
    kind: string
    count: number
    covers: string[]
    url: string
}

/** A row of My people (MyPeople::for), as much of it as this band draws. */
interface MyPerson {
    key: string
    name: string
    relationship: string | null
    next: { date: string; days: number; kind: 'birthday' | 'occasion'; title: string | null } | null
    urls: { person: string | null; finder: string | null }
}

/**
 * The front page (docs/features/homepage.md, "Play, send, come back").
 *
 *  1. Hero: the idea, the search field, and three pairs to choose from.
 *     Signed in with a birthday near: that birthday instead of the idea.
 *  2. Voor jou, signed in only.
 *  3. Who is it for: one tap into Find a gift.
 *  4. The four things you send to somebody.
 *  5. Today: the Daily, the newest Coves, the morning mail and the dates.
 *  6. Add anything, and where products come from.
 */
export default function Home({ today, amazonEvent = null, mine = null, latest = [], vouchers = null, pairs = [], relationships = [], origin }: Props) {
    const { market } = usePage<SharedProps>().props
    const { t } = useTranslations()
    const base = `/${market.key}`

    const first = mine?.people[0]
    const soon = first?.next?.kind === 'birthday' && first.next.days <= SOON ? { ...first, next: first.next } : null

    return (
        <>
            <Head title={t('home.title')} />

            <section
                aria-labelledby="hero-heading"
                className="gc-bleed -mt-6 grid items-center gap-10 pt-9 pb-12 [--gc-band:var(--color-hero)] sm:-mt-10 sm:pt-14 sm:pb-16 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] lg:gap-16"
            >
                <div className="min-w-0">
                    <h1 id="hero-heading" className="text-5xl sm:text-6xl xl:text-7xl">
                        {soon ? t('home.birthday_title', { name: soon.name, when: formatCountdown(soon.next.days, t) }) : t('home.hero_title')}
                    </h1>
                    {soon ? (
                        <p className="mt-6">
                            <Link href={soon.urls.finder ?? soon.urls.person ?? `${base}/gift`} className={buttonClasses('primary', 'lg')}>
                                {t('home.birthday_cta', { name: soon.name })}
                            </Link>
                        </p>
                    ) : (
                        <p className="mt-5 max-w-2xl text-lg">{t('home.hero_subtitle')}</p>
                    )}
                    <SearchCard className="mt-7 max-w-2xl" />
                </div>

                {pairs.length > 0 ? (
                    <HeroPairs pairs={pairs} origin={origin} />
                ) : (
                    <GiftArt className="max-w-[18rem] justify-self-center lg:max-w-sm" />
                )}
            </section>

            {mine && <ForYou coves={mine.coves} people={mine.people} base={base} />}

            {/*
              An Amazon sales event, under the hero while it runs (owner,
              2026-10-06: the Prime days, with affiliate links). Amazon's own
              banner, loaded from Amazon; the link is tagged and marked
              sponsored, in words too, since it is an advertisement.
            */}
            {amazonEvent !== null && (
                <a
                    href={amazonEvent.url}
                    target="_blank"
                    rel="sponsored nofollow noopener"
                    className="group mt-8 grid overflow-hidden rounded-card border border-line bg-card transition hover:border-ink sm:mt-10 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]"
                >
                    <img src={amazonEvent.image} alt={amazonEvent.title} width={900} height={400} className="aspect-[9/4] w-full object-cover" />
                    <span className="flex flex-col justify-center p-5 sm:p-6">
                        <span className="text-xs text-ink-soft">{t('home.sponsored')}</span>
                        <span className="mt-1 text-xl font-semibold">{amazonEvent.title}</span>
                        <span className="mt-2 text-ink-soft">{amazonEvent.body}</span>
                        <span className="mt-4 font-medium text-accent-dark group-hover:text-ink">{amazonEvent.cta} →</span>
                    </span>
                </a>
            )}

            {/* One tap instead of two: Find a gift opens with the answer given. */}
            {relationships.length > 0 && (
                <section className={SECTION} aria-labelledby="who-heading">
                    <div className={HEADING_ROW}>
                        <h2 id="who-heading" className={HEADING}>
                            {t('home.who_title')}
                        </h2>
                        <Link href={`${base}/gift`} className={HEADING_LINK}>
                            {t('home.who_other')}
                        </Link>
                    </div>
                    {/* Ten answers: two or five columns, so every row is full. */}
                    <ul className="mt-6 grid grid-cols-2 gap-3 md:grid-cols-5">
                        {relationships.map((option) => (
                            <li key={option.value}>
                                <Link
                                    href={`${base}/gift?relationship=${option.value}`}
                                    className="flex h-full min-h-14 items-center rounded-card border border-line bg-card px-4 font-medium transition hover:border-ink"
                                >
                                    {option.label}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <SendSomething vouchers={vouchers} origin={origin} />

            <section className={SECTION} aria-labelledby={today ? 'today-heading' : 'dates-heading'}>
                <div className={`grid gap-6 ${today && latest.length > 0 ? 'lg:grid-cols-2' : ''}`}>
                {today && (
                    /* No line above the card (owner, 2026-10-05): its own badge and title say what it is. */
                    <div className="rounded-card border border-line bg-card p-5 sm:p-6">
                        <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <span className="rounded-full bg-ink px-3 py-1 text-xs font-medium text-white">
                                {t('home.today_badge')}
                            </span>
                            <time dateTime={today.date} className="text-sm text-ink-soft">
                                {today.label}
                            </time>
                        </div>

                        <h2 id="today-heading" className="mt-3 gc-display text-3xl sm:text-4xl">
                            <Link href={today.url} className="hover:text-accent">
                                {today.theme}
                            </Link>
                        </h2>
                        {today.blurb && <p className="mt-2 max-w-2xl text-ink-soft">{today.blurb}</p>}

                        {today.finds.length > 0 && (
                            <ul className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                {today.finds.map((find) => (
                                    <li key={find.id} className="relative">
                                        {/*
                                          Outside the anchor and above it on the
                                          z-axis. A tile is one big link, and a
                                          button nested inside it is not a
                                          button: the anchor takes the click.
                                        */}
                                        <div className="absolute top-2 right-2 z-10">
                                            <SaveToList groupId={find.id} compact />
                                        </div>
                                        <Link href={find.url} className="group block">
                                            <div className="aspect-square overflow-hidden rounded-lg">
                                                {find.image && (
                                                    <img
                                                        src={find.image}
                                                        alt=""
                                                        loading="lazy"
                                                        className="h-full w-full object-contain transition group-hover:scale-105"
                                                    />
                                                )}
                                            </div>
                                            <div className="mt-2 line-clamp-2 text-sm group-hover:text-accent">
                                                {find.title}
                                            </div>
                                            {find.price !== null && (
                                                <div className="text-sm font-medium tabular-nums">
                                                    {formatPrice(find.price, market)}
                                                </div>
                                            )}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}

                        <div className="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2">
                            <Link href={today.url} className="font-medium text-accent-dark hover:text-ink">
                                {t('home.today_cta')} →
                            </Link>
                            {/* Every earlier edition (owner, 2026-10-02). */}
                            <Link href={`${base}/${market.coveSegment}/archive`} className="text-sm text-ink-soft hover:text-ink">
                                {t('coves.daily_all')} →
                            </Link>
                        </div>
                    </div>
                )}

                    {latest.length > 0 && (
                        <div className="flex flex-col rounded-card border border-line bg-card p-5 sm:p-6">
                            {/* No heading (owner, 2026-11-07); the name is there for a screen reader. */}
                            <ul aria-label={t('home.latest_heading')} className="flex flex-1 flex-col divide-y divide-line">
                                {latest.slice(0, LATEST_SHOWN).map((cove) => (
                                    <LatestCoveRow key={cove.id} cove={cove} />
                                ))}
                            </ul>
                            <Link href={`${base}/coves`} className="mt-5 font-medium text-accent-dark hover:text-ink">
                                {t('home.coves_all')} →
                            </Link>
                        </div>
                    )}
                </div>

                {/* The two ways this page writes to you: somebody's day, and the Cove of the day.
                    The second only where there is a Cove to subscribe to: a daily email
                    on a site with no editions is a promise we would then have to keep. */}
                <div className={`mt-6 grid gap-6 ${today ? 'lg:grid-cols-2' : ''}`}>
                    <div className="flex items-center gap-5 rounded-card border border-line bg-card p-5 sm:p-6">
                        <div className="gc-leaf" aria-hidden="true">
                            <b>{t('home.dates_leaf')}</b>
                            <span>?</span>
                        </div>
                        <div className="min-w-0">
                            <h2 id="dates-heading" className="gc-display text-2xl">
                                {t('home.dates_title')}
                            </h2>
                            <p className="mt-1 text-sm text-ink-soft">{t('home.dates_body')}</p>
                            <Link href={`${base}/people`} className="mt-3 inline-block font-medium text-accent-dark hover:text-ink">
                                {t('home.dates_cta')} →
                            </Link>
                        </div>
                    </div>
                    {today && <CoveSubscribe source="home" />}
                </div>
            </section>

            <section className={SECTION} aria-labelledby="open-heading">
                <h2 id="open-heading" className={HEADING}>
                    {t('home.open_title')}
                </h2>
                {/* Four ways, so 2 or 4 columns: 3 would leave the fourth alone on a row. */}
                <ul className="mt-6 grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
                    <OpenWay icon="link" text={t('home.open_link')} href={`${base}/lists`} />
                    <OpenWay icon="barcode" text={t('home.open_scan')} href={`${base}/scan`} />
                    <OpenWay icon="search" text={t('home.open_search')} href={`${base}/search`} />
                    <OpenWay icon="picture" text={t('home.open_photo')} href={`${base}/lists`} />
                </ul>
                <p className="mt-8 max-w-3xl text-sm text-ink-soft">
                    {t('home.trust_sources')} {t('home.trust_commission')}{' '}
                    <Link href={`${base}/help`} className="font-medium text-accent-dark underline underline-offset-4 hover:text-ink">
                        {t('home.trust_link')}
                    </Link>
                </p>
            </section>
        </>
    )
}

/**
 * "Voor jou": your Coves and your people, under the hero, signed in only
 * (owner, 2026-11-07: "the homepage should be personalized with the coves and
 * the people of the logged in person"). Each card opens its page; the heading
 * links to the whole overview. Two columns only when both have something
 * (the owner's rule: no empty column); otherwise the one there takes the width.
 * Nothing at all when both are empty: the page below already says how to start.
 */
function ForYou({ coves, people, base }: { coves: MyCove[]; people: MyPerson[]; base: string }) {
    const { market } = usePage<SharedProps>().props
    const { t, n } = useTranslations()
    const both = coves.length > 0 && people.length > 0

    if (coves.length === 0 && people.length === 0) {
        return null
    }

    const heading = (title: string, href: string) => (
        <div className="flex items-baseline justify-between gap-3">
            <h2 className="text-xl font-semibold tracking-tight">{title}</h2>
            <Link href={href} className="inline-flex min-h-11 items-center text-sm font-medium text-accent-dark hover:text-ink sm:min-h-0">
                {t('home.mine_all')} →
            </Link>
        </div>
    )

    return (
        <section className={`mt-10 grid gap-8 sm:mt-12 ${both ? 'lg:grid-cols-2' : ''}`} aria-label={t('home.mine_label')}>
            {coves.length > 0 && (
                <div className="min-w-0">
                    {heading(t('lists.title'), `${base}/lists`)}
                    <ul className={`mt-4 grid gap-3 sm:grid-cols-2 ${both ? '' : 'lg:grid-cols-3'}`}>
                        {coves.map((cove) => (
                            <li key={cove.id}>
                                <Link
                                    href={cove.url}
                                    className="flex items-center gap-3 rounded-card border border-line bg-card p-3 transition hover:border-ink"
                                >
                                    <ListThumb covers={cove.covers} kind={cove.kind} />
                                    <span className="min-w-0">
                                        <span className="block truncate font-medium">{cove.title}</span>
                                        <span className="block text-sm text-ink-soft">
                                            {cove.count === 1 ? t('lists.one_item') : t('lists.items', { count: n(cove.count) })}
                                        </span>
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {people.length > 0 && (
                <div className="min-w-0">
                    {heading(t('people.title'), `${base}/people`)}
                    <ul className={`mt-4 grid gap-3 sm:grid-cols-2 ${both ? '' : 'lg:grid-cols-3'}`}>
                        {people.map((person) => {
                            const relationship =
                                person.relationship && person.relationship.toLowerCase() !== person.name.toLowerCase()
                                    ? person.relationship
                                    : null
                            const body = (
                                <>
                                    <span
                                        aria-hidden="true"
                                        className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-tint font-semibold text-accent"
                                    >
                                        {person.name.slice(0, 1).toUpperCase()}
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block truncate font-medium">
                                            {person.name}
                                            {relationship && <span className="font-normal text-ink-soft"> · {relationship}</span>}
                                        </span>
                                        {person.next && (
                                            <span className="flex items-center text-sm text-ink-soft">
                                                {person.next.kind === 'birthday' && <ToolIcon name="cake" className="mr-1 h-4 w-4 shrink-0" />}
                                                {formatDay(person.next.date, market)}
                                                {' · '}
                                                <span className={person.next.days <= 14 ? 'ml-1 font-medium text-ink' : 'ml-1'}>
                                                    {formatCountdown(person.next.days, t)}
                                                </span>
                                            </span>
                                        )}
                                    </span>
                                </>
                            )
                            const card = 'flex items-center gap-3 rounded-card border border-line bg-card p-3'

                            return (
                                <li key={person.key}>
                                    {person.urls.person ? (
                                        <Link href={person.urls.person} className={`${card} transition hover:border-ink`}>
                                            {body}
                                        </Link>
                                    ) : (
                                        <div className={card}>{body}</div>
                                    )}
                                </li>
                            )
                        })}
                    </ul>
                </div>
            )}
        </section>
    )
}

/**
 * One way in, and a link to where it is done (owner, 2026-09-27). Pasting a
 * link and adding a photo both happen in a list's add panel, which the + on
 * every card in My Coves opens; scanning and searching have their own pages.
 */
function OpenWay({ icon, text, href }: { icon: ToolKey; text: string; href: string }) {
    return (
        <li>
            <Link href={href} className="group flex items-start gap-3 hover:text-ink">
                <ToolIcon name={icon} className="mt-0.5 h-7 w-7 shrink-0 text-accent" duo />
                <span className="underline decoration-line underline-offset-4 group-hover:decoration-ink">{text}</span>
            </Link>
        </li>
    )
}

/**
 * One of the newest Coves, one row: a picture, what kind it is, its title and
 * the start of its intro, the whole row one link. The picture is its first
 * product, or the drawing an advice article carries.
 */
function LatestCoveRow({ cove }: { cove: LatestCove }) {
    const { t } = useTranslations()
    const label = { daily: t('nav.daily'), gift: t('nav.gift_ideas'), guide: t('nav.smart'), brand: t('nav.brands_shops') }[cove.kind]
    const icon: CoveKey = { daily: 'daily', gift: 'persona', guide: 'idea', brand: 'brand' }[cove.kind] as CoveKey

    return (
        <li className="flex flex-1 items-center py-3 first:pt-0 last:pb-0">
            <Link
                href={cove.url}
                className="group flex w-full min-w-0 items-center gap-4"
            >
                <div className="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white">
                    {cove.image ? (
                        <img src={cove.image} alt="" loading="lazy" className="h-full w-full object-contain p-1" />
                    ) : (
                        <SceneIllustration name={cove.scene} className="h-11 w-auto text-accent" />
                    )}
                </div>
                <div className="min-w-0">
                    <div className="flex items-center gap-1.5 text-xs font-medium text-ink-soft">
                        <CoveIcon name={icon} className="h-4 w-4 shrink-0 text-accent" />
                        {label}
                    </div>
                    <div className="mt-0.5 line-clamp-1 font-medium group-hover:text-accent">{cove.title}</div>
                    {cove.intro && <p className="mt-0.5 line-clamp-1 text-sm text-ink-soft">{cove.intro}</p>}
                </div>
            </Link>
        </li>
    )
}
