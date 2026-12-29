import HeroGift from './HeroGift'

/**
 * The wrapped present beside a page's words: Find a gift, Secret Friend, and
 * the homepage hero where there are no gift pairs.
 *
 * It stood on two or three pale circles until 2026-12-29 (owner: "No
 * background"). Decoration only, so it is hidden from assistive technology.
 *
 * - `scene`: the large one, beside a page's opening words.
 * - `badge`: the small one, in the corner of a card.
 */
export default function GiftArt({ variant = 'scene', onOrange = false, className = '' }: { variant?: 'scene' | 'badge'; onOrange?: boolean; className?: string }) {
    return (
        <div aria-hidden="true" className={`flex shrink-0 justify-center ${variant === 'scene' ? 'w-full' : ''} ${className}`}>
            <HeroGift onOrange={onOrange} className={`h-auto ${variant === 'scene' ? 'w-[72%]' : 'w-[80%]'}`} />
        </div>
    )
}
