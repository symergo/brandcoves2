/**
 * The site's main picture: one wrapped present, a heart on its tag.
 *
 * Redrawn 2026-12-29 with the Cove scenes and in the same hand and colours
 * (docs/features/cove-scenes.md). The viewBox is cropped to the present, so its
 * size on the page is the size of the class it is given.
 *
 * `onOrange`: the ribbon is white on the orange hero colour, where an orange one
 * would leave two loose halves of a box.
 *
 * `aria-hidden`, like every drawing on the site: the headline beside it says
 * what the page is.
 */
export default function HeroGift({ className, onOrange = false }: { className?: string; onOrange?: boolean }) {
    const ribbon = onOrange ? 'fill-white' : 'fill-ill-orange'

    return (
        <svg viewBox="136 16 368 432" aria-hidden="true" focusable="false" className={className ?? 'h-auto w-full'}>
            <path className="fill-ill-red" d="M176 240h288v184a16 16 0 0 1-16 16H192a16 16 0 0 1-16-16z"/>
            <path className="fill-ill-red-dark" d="M352 240h112v184a16 16 0 0 1-16 16h-96z"/>
            <rect className="fill-ill-red" x="144" y="168" width="352" height="80" rx="8"/>
            <path className={ribbon} d="M288 168h64v272h-64z"/>
            <path className={ribbon} fillRule="evenodd" d="M320 176h-80a76 76 0 1 1 80-76zM280 136v-36a40 40 0 1 0-40 36zM320 176h80a76 76 0 1 0-80-76zM360 136v-36a40 40 0 1 1 40 36z"/>
            <path className="fill-none stroke-ill-ink" d="M352 208L400 264" strokeWidth="10" strokeLinecap="round"/>
            <path className="fill-ill-peach" d="M384 272l32-24 32 24v112a8 8 0 0 1-8 8h-48a8 8 0 0 1-8-8z"/>
            <path className="fill-ill-red" d="M416 360l-22-24a14 14 0 0 1 22-18a14 14 0 0 1 22 18z"/>
        </svg>
    )
}
