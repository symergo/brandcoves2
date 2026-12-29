import { Head, Link, router, usePage } from '@inertiajs/react'
import { useState } from 'react'
import Button, { buttonClasses } from '../../Components/Button'
import ShareMenu from '../../Components/ShareMenu'
import ToolIcon from '../../Components/ToolIcon'
import type { SharedProps } from '../../types'
import YourTurn from '../../Components/YourTurn'
import { useTranslations } from '../../useTranslations'

interface Option {
    id: number
    title: string
    image: string | null
}

interface Props {
    quiz: {
        title: string
        owner: string | null
        /* Questions only — the answer is never in the payload. */
        rounds: { title: null; options: Option[] }[]
        shareUrl: string
        /** The shared list the quiz is about. */
        listUrl?: string | null
    }
    isOwner: boolean
    result: { score: number; total: number; grid: string } | null
    stats: { played: number; average: number | null }
}

/** The server's square for a right answer (`ListQuizController::grid`). */
const RIGHT = '🟩'

/** One line on how it went: right about everything, most, some or none of it. */
function verdictOf(score: number, total: number): 'all' | 'most' | 'some' | 'none' {
    if (score >= total) return 'all'
    if (score === 0) return 'none'

    return score * 2 >= total ? 'most' : 'some'
}

/**
 * "How well do you know them?"
 *
 * The share artefact is a row of squares and a score. It works because it says
 * how the round went without spoiling what the answers were — so posting it
 * costs the poster nothing, and everyone playing the same quiz makes a posted
 * result a conversation rather than a broadcast.
 */
export default function QuizPlay({ quiz, isOwner, result, stats }: Props) {
    const page = usePage<SharedProps>()
    const { market } = page.props
    const { t, n } = useTranslations()
    const [answers, setAnswers] = useState<Record<number, number>>({})
    const [sending, setSending] = useState(false)

    // See the note in Lists/Shared: `window` is absent on the server, and this
    // page is reached by link from somebody else.
    const token = page.url.split('?')[0].split('/').filter(Boolean).pop()
    const answered = Object.keys(answers).length

    const choose = (index: number, option: Option, tapped: boolean) => {
        const first = answers[index] === undefined
        setAnswers((prev) => ({ ...prev, [index]: option.id }))

        /*
         * On to the next open round once this one is answered: the first one
         * below, else one skipped higher up, else the button. Only for a tap
         * or a click, and only the first time: a keyboard keeps its place, and
         * changing an answer is not a wish to move on.
         */
        if (tapped && first) {
            const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches
            const now: Record<number, number> = { ...answers, [index]: option.id }
            const open = quiz.rounds.map((_, i) => i).filter((i) => now[i] === undefined)
            const next = open.find((i) => i > index) ?? open[0]
            document
                .getElementById(next === undefined ? 'quiz-submit' : `quiz-round-${next}`)
                ?.scrollIntoView({ behavior: still ? 'auto' : 'smooth', block: next === undefined ? 'center' : 'start' })
        }
    }

    const played = stats.played > 0 && (
        <p className="text-sm text-ink-soft">
            {stats.played === 1 ? t('quiz.played_one') : t('quiz.played', { count: n(stats.played) })}
            {stats.average !== null && ` · ${t('quiz.average', { score: n(stats.average) })}`}
        </p>
    )

    return (
        <>
            {/* Reachable only with the link, and never indexed. */}
            <Head title={t('quiz.title')}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>

            <header className="max-w-2xl">
                <h1 className="text-3xl sm:text-4xl">{t('quiz.title')}</h1>
                {/* How to play, until it has been played. */}
                {!result && !isOwner && (
                    <p className="mt-2 text-lg text-ink-soft">
                        {/*
                          Name a person, or say nothing about a person. Falling back
                          to the list title told players that one of these was on
                          "the list of Saved" — the list has a name, and it is not
                          anybody's.
                        */}
                        {quiz.owner ? t('quiz.intro', { name: quiz.owner }) : t('quiz.intro_anon')}
                    </p>
                )}
                {!result && <div className="mt-2">{played}</div>}
            </header>

            {isOwner ? (
                /*
                  The owner cannot play, so what is theirs to do here is send
                  it: this used to be a page that only said no.
                */
                <section className="mt-6 max-w-2xl rounded-card border border-line bg-card p-5 sm:p-6">
                    <p>{t('quiz.owner_note')}</p>
                    <div className="mt-4">
                        <ShareMenu
                            url={quiz.shareUrl}
                            text={t('quiz.share_text')}
                            label={t('quiz.send')}
                            align="left"
                            triggerClassName={buttonClasses('primary', 'lg')}
                        />
                    </div>
                </section>
            ) : result ? (
                <>
                    <section className="mt-8 grid items-center gap-x-12 gap-y-9 sm:mt-10 md:grid-cols-[auto_minmax(0,1fr)]" aria-labelledby="quiz-score">
                        {/* The score on a slip of paper: what gets sent, as you see it. */}
                        <div className="gc-score">
                            {/* Whose list it was; the question itself is the headline above. */}
                            {quiz.owner && <p className="text-lg font-medium break-words">{quiz.owner}</p>}
                            <p className="gc-score-figure" aria-hidden="true">
                                {result.score}
                                <span>/{result.total}</span>
                            </p>
                            <ul className="gc-marks" aria-hidden="true">
                                {/* A tick or an empty box, so it reads without colour. */}
                                {Array.from(result.grid).map((square, i) => (
                                    <li key={i} className={square === RIGHT ? 'is-right' : undefined}>
                                        {square === RIGHT && <ToolIcon name="check" className="h-5 w-5" />}
                                    </li>
                                ))}
                            </ul>
                        </div>

                        <div className="max-w-md">
                            <h2 id="quiz-score" className="gc-display text-4xl sm:text-5xl">
                                {t(`quiz.verdict_${verdictOf(result.score, result.total)}`)}
                            </h2>
                            <p className="mt-3 text-lg">
                                {t('quiz.score', {
                                    score: String(result.score),
                                    total: String(result.total),
                                })}
                            </p>
                            <div className="mt-1">{played}</div>

                            {/*
                              The same share menu as everywhere else. This used to be a
                              bespoke copy of the logic that fell back to the clipboard,
                              so on a laptop "share your score" silently copied and
                              WhatsApp was nowhere to be found — on the one screen whose
                              entire purpose is posting a result to friends.
                            */}
                            <div className="mt-6">
                                <ShareMenu
                                    url={quiz.shareUrl}
                                    text={`${t('quiz.title')} ${result.score}/${result.total}\n${result.grid}`}
                                    label={t('quiz.share')}
                                    align="left"
                                    triggerClassName={buttonClasses('primary', 'lg')}
                                />
                            </div>
                            <p className="mt-2 text-sm text-ink-soft">{t('quiz.share_hint')}</p>
                        </div>
                    </section>

                    {/*
                      The result screen ends on the list. Every wrong answer is a
                      thing they genuinely want, one tap from being claimed —
                      which is the whole commercial point of the game.

                      The address comes from the server: the quiz and the list
                      have a token each, and this link was built from the
                      quiz's, which is no list's, so it answered 404.
                    */}
                    {quiz.listUrl && (
                        <section className="mt-14 flex flex-wrap items-center justify-between gap-x-8 gap-y-4 border-t-2 border-ink pt-6">
                            <div className="min-w-0">
                                <h2 className="gc-display text-2xl">{t('quiz.list_title')}</h2>
                                <p className="mt-1">{t('quiz.list_body')}</p>
                            </div>
                            <Link href={quiz.listUrl} className={buttonClasses('secondary', 'lg')}>
                                {/* This goes to the shared list, so it says so.
                                    `lists.share` is the name of a different control on
                                    a different page, and it was labelling this one. */}
                                {t('lists.view_list')}
                            </Link>
                        </section>
                    )}

                    <YourTurn from="quiz" className={quiz.listUrl ? 'mt-8' : 'mt-14'} />
                </>
            ) : (
                <form
                    className="mt-8 space-y-10"
                    onSubmit={(e) => {
                        e.preventDefault()
                        router.post(
                            `/${market.key}/q/${token}`,
                            { answers: quiz.rounds.map((_, i) => answers[i] ?? null) },
                            { onStart: () => setSending(true), onFinish: () => setSending(false) },
                        )
                    }}
                >
                    {quiz.rounds.map((round, index) => (
                        <fieldset key={index} id={`quiz-round-${index}`} className="scroll-mt-20">
                            <legend className="gc-display text-2xl">
                                {t('quiz.round', {
                                    current: String(index + 1),
                                    total: String(quiz.rounds.length),
                                })}
                            </legend>

                            {/* Two by two on a phone, so the four of a round are on one screen. */}
                            <div className="mt-3 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                                {round.options.map((option) => {
                                    const on = answers[index] === option.id

                                    return (
                                        <button
                                            key={option.id}
                                            type="button"
                                            aria-pressed={on}
                                            // `detail` is 0 when a key pressed it.
                                            onClick={(e) => choose(index, option, e.detail > 0)}
                                            className={`relative flex min-w-0 flex-col border-2 bg-card p-3 text-left transition sm:p-4 ${on ? 'border-ink' : 'border-transparent hover:border-line'}`}
                                        >
                                            {option.image && (
                                                <img
                                                    src={option.image}
                                                    alt=""
                                                    loading="lazy"
                                                    className="mx-auto h-24 w-auto max-w-full object-contain sm:h-32"
                                                />
                                            )}
                                            <span className="mt-3 line-clamp-3 text-sm font-medium">{option.title}</span>
                                            {on && (
                                                <span className="absolute top-2 right-2 flex h-7 w-7 items-center justify-center rounded-full bg-ink text-cream">
                                                    <ToolIcon name="check" className="h-4 w-4" />
                                                </span>
                                            )}
                                        </button>
                                    )
                                })}
                            </div>
                        </fieldset>
                    ))}

                    {/*
                      "See how you did", not "Share your score" — that label
                      belongs to the real share control on the result screen,
                      and on a form nobody has finished it read as broken. The
                      sentence beside it says why the button is off.
                    */}
                    <div id="quiz-submit" className="flex flex-wrap items-center gap-4">
                        <Button type="submit" size="lg" busy={sending} disabled={answered < quiz.rounds.length}>
                            {t('quiz.submit')}
                        </Button>
                        {answered < quiz.rounds.length && (
                            <span className="text-sm text-ink-soft">
                                {t('quiz.answered_of', {
                                    answered: String(answered),
                                    total: String(quiz.rounds.length),
                                })}
                            </span>
                        )}
                    </div>
                </form>
            )}
        </>
    )
}
