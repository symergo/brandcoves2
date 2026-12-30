/**
 * The first pairs of This or that, chosen on the home page, handed to the game.
 *
 * Session storage rather than the address: the same reasoning as the game's own
 * choices, which stay in the page because they say something about a person.
 * Read once and cleared, so a reload or a later visit starts afresh.
 */
const KEY = 'gc:taste-start'

/** Long enough to load the page, short enough that yesterday's tab is not picked up. */
const MAX_AGE = 10 * 60 * 1000

export interface TasteStart<Card> {
    market: string
    rounds: Card[][]
    choices: { shown: number[]; picked?: number; verdict?: 'dislike' }[]
}

export function leaveTasteStart<Card>(start: TasteStart<Card>): void {
    try {
        sessionStorage.setItem(KEY, JSON.stringify({ ...start, at: Date.now() }))
    } catch {
        // Storage refused: the game starts at its first round, which is fine.
    }
}

export function takeTasteStart<Card>(market: string): TasteStart<Card> | null {
    try {
        const raw = sessionStorage.getItem(KEY)
        if (raw === null) return null

        sessionStorage.removeItem(KEY)
        const start = JSON.parse(raw) as TasteStart<Card> & { at: number }

        return start.market === market && Date.now() - start.at < MAX_AGE && start.choices.length === start.rounds.length ? start : null
    } catch {
        return null
    }
}
