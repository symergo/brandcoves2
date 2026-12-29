import { useEffect, useRef, useState } from 'react'

/**
 * A shop's logo in an offer row, or its first letter until there is one.
 *
 * The box is always the same size, so every shop's name starts on the same
 * line. The letter stands there until the logo has really loaded: a shop
 * without a logo, a slow one and a broken one all show the letter, where a
 * broken one used to leave an empty hole. The check after mount is for a logo
 * that finished before React was listening (the page is server-rendered).
 */
export default function ShopMark({ name, logo }: { name: string; logo: string | null }) {
    const [loaded, setLoaded] = useState<string | null>(null)
    const img = useRef<HTMLImageElement>(null)

    useEffect(() => {
        if (img.current?.complete && img.current.naturalWidth > 0) setLoaded(logo)
    }, [logo])

    return (
        <span
            aria-hidden="true"
            className="relative flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded bg-peach text-sm font-semibold text-[#24170f]"
        >
            {name.slice(0, 1).toUpperCase()}
            {logo !== null && (
                <img
                    ref={img}
                    src={logo}
                    alt=""
                    width={24}
                    height={24}
                    onLoad={() => setLoaded(logo)}
                    className={`absolute inset-0 h-full w-full bg-white object-contain ${loaded === logo ? '' : 'opacity-0'}`}
                />
            )}
        </span>
    )
}
