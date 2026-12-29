import { useId, type ReactNode } from 'react'

/**
 * Every scene `App\Enums\CoveScene` can name. Kept in the enum's order.
 *
 * A union of string literals rather than `string`, so a scene the server sends
 * and this file does not draw is a compile error rather than a blank card.
 */
export type SceneKey =
    // Personas — kinds of person.
    | 'coffee'
    | 'cooking'
    | 'racing'
    | 'has_everything'
    | 'dog'
    | 'photography'
    | 'diy'
    | 'outdoors'
    | 'gardening'
    | 'plants'
    | 'music'
    | 'reading'
    | 'gaming'
    | 'fitness'
    | 'travel'
    | 'baking'
    | 'someone'
    // Articles — kinds of subject.
    | 'rights'
    | 'price_history'
    | 'seller'
    | 'reviews'
    | 'refurbished'
    | 'shop_check'
    | 'phishing'
    | 'customs'
    | 'gift_return'
    | 'missing_parcel'
    | 'money_gift'
    | 'handmade'
    | 'money_tree'
    | 'folded_note'
    | 'coin_jar'
    | 'treasure_map'
    | 'coupon_book'
    | 'letter'
    | 'plant_cutting'
    | 'calendar_day'
    // Added 2026-11-08: people and occasions.
    | 'cat'
    | 'partner'
    | 'mum'
    | 'dad'
    | 'child'
    | 'baby'
    | 'grandparents'
    | 'siblings'
    | 'friend'
    | 'colleague'
    | 'host'
    | 'teacher'
    | 'home_office'
    | 'building_blocks'
    | 'crafts'
    | 'student'
    | 'graduation'
    | 'smart_home'
    // Added 2026-11-08: subjects.
    | 'sinterklaas'
    | 'gift_card'
    | 'halloween'
    | 'costume'
    | 'christmas_market'
    | 'wish_list'
    | 'repair'
    | 'private_sale'
    | 'subscription'
    | 'late_delivery'
    | 'payment'
    | 'trust_mark'
    // Added 2026-11-23: the Amazon Prime and Black Friday articles.
    | 'fast_delivery'
    | 'black_friday'
    | 'article'

/*
 * The two drawings that cut a shape out of another. The id comes from React,
 * because the same drawing can be on a page twice, and a clip path whose first
 * copy is hidden (`display: none`) would clip the visible one away.
 */
function Racing() {
    const clip = useId()

    return (
        <>
            <clipPath id={clip}>
                <rect x="104" y="48" width="432" height="232" rx="8"/>
            </clipPath>
            <rect className="fill-ill-ink" x="80" y="24" width="480" height="280" rx="24"/>
            <g clipPath={`url(#${clip})`}>
                <path className="fill-ill-orange" d="M104 48h432v112H104z"/>
                <path className="fill-ill-teal" d="M104 160h432v120H104z"/>
                <path className="fill-ill-ink" d="M272 160h96l128 120H144z"/>
                <path className="fill-ill-ink" d="M184 64h16v128h-16zM440 64h16v128h-16z"/>
                <path className="fill-white" d="M200 64h240v80H200z"/>
                <path className="fill-ill-ink" d="M200 64h40v40h-40zM280 64h40v40h-40zM360 64h40v40h-40zM240 104h40v40h-40zM320 104h40v40h-40zM400 104h40v40h-40z"/>
            </g>
            <circle className="fill-none stroke-ill-red" cx="320" cy="312" r="108" strokeWidth="40"/>
            <path className="fill-ill-red" d="M216 288h208v48h-72v72h-64v-72h-72z"/>
            <circle className="fill-ill-orange" cx="320" cy="312" r="32"/>
            <rect className="fill-ill-peach" x="176" y="264" width="64" height="88" rx="28"/>
            <rect className="fill-ill-peach" x="400" y="264" width="64" height="88" rx="28"/>
        </>
    )
}

function Partner() {
    const clip = useId()

    return (
        <>
            <clipPath id={clip}>
                <path d="M320 412l-158.4 -158.4a112 112 0 1 1 158.4 -158.4a112 112 0 1 1 158.4 158.4z"/>
            </clipPath>
            <path className="fill-ill-red" d="M320 440l-186.7 -186.7a132 132 0 1 1 186.7 -186.7a132 132 0 1 1 186.7 186.7z"/>
            <g clipPath={`url(#${clip})`}>
                <path className="fill-ill-orange" d="M196 440V312a40 40 0 0 1 40-40h84v168z"/>
                <path className="fill-ill-ink" d="M490 440V296a56 56 0 0 0-56-56H320v200z"/>
            </g>
            <path className="fill-ill-skin-dark" d="M180 280v-96a70 70 0 0 1 140 0v96z"/>
            <rect className="fill-ill-peach" x="236" y="256" width="40" height="32"/>
            <path className="fill-ill-peach" d="M200 188h112v36a56 56 0 0 1-112 0z"/>
            <path className="fill-ill-skin-dark" d="M200 204v-20a56 56 0 0 1 112 0v20a88 88 0 0 1-72-36a56 56 0 0 1-40 36z"/>
            <path className="fill-none stroke-ill-ink" d="M221.8 222a8.4 8.4 0 0 1 16.8 0M273.4 222a8.4 8.4 0 0 1 16.8 0" strokeWidth="8.4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M237 241.5a19 19 0 0 0 38.1 0" strokeWidth="8.4" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-skin" x="364" y="216" width="48" height="56" rx="20"/>
            <path className="fill-ill-ink" d="M324 160v-32a40 40 0 0 1 40-40h48a40 40 0 0 1 40 40v32z"/>
            <path className="fill-ill-skin" d="M324 144h128v48a64 64 0 0 1-128 0z"/>
            <path className="fill-none stroke-ill-ink" d="M351.4 184a9 9 0 0 1 18 0M406.6 184a9 9 0 0 1 18 0" strokeWidth="9" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M367.6 205.2a20.4 20.4 0 0 0 40.8 0" strokeWidth="9" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-red" d="M320 300h-20a20 20 0 1 1 20-20zh20a20 20 0 1 0-20-20z" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-white" x="276" y="320" width="88" height="60" rx="8"/>
            <rect className="fill-white" x="264" y="300" width="112" height="28" rx="8"/>
            <rect className="fill-ill-red" x="311" y="300" width="18" height="80"/>
            <circle className="fill-ill-peach" cx="264" cy="340" r="20"/>
            <circle className="fill-ill-skin" cx="376" cy="340" r="20"/>
        </>
    )
}

/**
 * The drawing on a Cove: a gift persona, or an article about how to shop.
 *
 * Redrawn 2026-12-29 (owner: "G but make them more clear and meaningful", "No
 * background"): flat shapes on a grid, one large subject and at most two
 * helpers, that show what the page is about rather than an object near it. A
 * return is a present going back to a shop, not a present. The rules, and what
 * each drawing should tell a stranger, are in docs/features/cove-scenes.md.
 *
 * Everything is a colour of its own (the `ill-*` tokens), so a drawing no
 * longer follows the text colour around it. There is no ground behind it: it
 * stands on white cards and on the cream page alike, which is why white and
 * peach parts are always enclosed by a stronger colour.
 *
 * Decorative throughout: `aria-hidden`, because the Cove's title and its
 * sentence sit directly beside every one of these.
 */
const scenes: Record<SceneKey, ReactNode> = {
    // Gifts for someone who loves coffee: a full cup with a coffee bean on it and a heart rising instead of steam.
    coffee: (
        <>
            <path className="fill-none stroke-ill-red" d="M424 224h32a56 56 0 0 1 0 112h-40" strokeWidth="36"/>
            <path className="fill-ill-red" d="M136 184h296v144a88 88 0 0 1-88 88H224a88 88 0 0 1-88-88z"/>
            <ellipse className="fill-ill-red" cx="284" cy="184" rx="148" ry="40"/>
            <ellipse className="fill-ill-ink" cx="284" cy="184" rx="124" ry="24"/>
            <g transform="rotate(28 284 316)">
                <ellipse className="fill-ill-ink" cx="284" cy="316" rx="48" ry="68"/>
                <path className="fill-none stroke-ill-red" d="M284 252c-24 36 24 84 0 128" strokeWidth="12"/>
            </g>
            <rect className="fill-ill-ink" x="96" y="416" width="376" height="24" rx="12"/>
            <path className="fill-ill-orange" d="M284 136C284 112 220 96 220 60a32 32 0 0 1 64-4a32 32 0 0 1 64 4C348 96 284 112 284 136z"/>
        </>
    ),

    // Gifts for someone who loves to cook: a happy cook in a chef's hat holding a steaming pot.
    cooking: (
        <>
            <path className="fill-ill-ink" d="M96 440V336a96 96 0 0 1 96-96h256a96 96 0 0 1 96 96v104z"/>
            <path className="fill-ill-peach" d="M232 240l88 56 88-56v72H232z"/>
            <path className="fill-ill-skin" d="M248 128h144v64a72 72 0 0 1-144 0z"/>
            <path className="fill-ill-orange" d="M248 104a40 40 0 0 1-4-68a48 48 0 0 1 76-4a48 48 0 0 1 76 4a40 40 0 0 1-4 68v40H248z"/>
            <path className="fill-ill-red" d="M240 112h160v32H240z"/>
            <g className="fill-none stroke-ill-ink" strokeWidth="10" strokeLinecap="round">
                <path d="M276 180a12 12 0 0 1 24 0M340 180a12 12 0 0 1 24 0M300 212a20 20 0 0 0 40 0"/>
            </g>
            <path className="stroke-ill-orange" d="M432 304L496 152" strokeWidth="24" strokeLinecap="round"/>
            <ellipse className="fill-ill-orange" cx="508" cy="124" rx="34" ry="48" transform="rotate(22 508 124)"/>
            <path className="fill-ill-red" d="M176 304h288v88a48 48 0 0 1-48 48H224a48 48 0 0 1-48-48z"/>
            <rect className="fill-ill-red-dark" x="152" y="280" width="336" height="40" rx="16"/>
            <rect className="fill-ill-skin" x="120" y="336" width="72" height="48" rx="24"/>
            <rect className="fill-ill-skin" x="448" y="336" width="72" height="48" rx="24"/>
            <path className="fill-none stroke-ill-orange" d="M200 256c0-40 -28-36-28-76M144 224c0-40-28-36-28-76" strokeWidth="20" strokeLinecap="round"/>
        </>
    ),

    // Gifts for a sim racer: hands on a racing wheel in front of a screen showing the track and the chequered finish.
    racing: <Racing />,

    // What do you give someone who already has everything: an unimpressed king eyeing a present with a question mark.
    has_everything: (
        <>
            <path className="fill-ill-teal" d="M24 328h136v112H24z"/>
            <path className="fill-ill-orange" d="M80 328h24v112H80z"/>
            <path className="fill-ill-orange" d="M40 232h112v96H40z"/>
            <path className="fill-ill-red-dark" d="M84 232h24v96H84zM96 232l-44-40h32zM96 232l44-40h-32z"/>
            <path className="fill-ill-red" d="M112 440V352a96 96 0 0 1 96-96h112a96 96 0 0 1 96 96v88z"/>
            <path className="fill-ill-peach" d="M168 256h192a96 80 0 0 1-192 0z"/>
            <g className="fill-ill-ink">
                <circle cx="200" cy="284" r="9"/>
                <circle cx="328" cy="284" r="9"/>
                <circle cx="264" cy="314" r="9"/>
            </g>
            <path className="fill-ill-skin" d="M184 128h160v80a80 80 0 0 1-160 0z"/>
            <path className="fill-ill-ink" d="M184 128h160v24H184z"/>
            <path className="fill-ill-orange" d="M176 136V32l44 40 44-48 44 48 44-40v104z"/>
            <path className="fill-white" d="M208 180h48a24 24 0 0 1-48 0zM276 180h48a24 24 0 0 1-48 0z"/>
            <circle className="fill-ill-ink" cx="244" cy="188" r="10"/>
            <circle className="fill-ill-ink" cx="312" cy="188" r="10"/>
            <path className="fill-none stroke-ill-ink" d="M204 178h56M272 178h56M252 244h40" strokeWidth="10" strokeLinecap="round"/>
            <path className="fill-ill-orange" d="M432 272h176v152a16 16 0 0 1-16 16H448a16 16 0 0 1-16-16z"/>
            <rect className="fill-ill-red-dark" x="416" y="224" width="208" height="56" rx="8"/>
            <path className="fill-ill-red-dark" fillRule="evenodd" d="M520 224h-44a44 44 0 1 1 44-44zM496 200v-20a20 20 0 1 0-20 20zM520 224h44a44 44 0 1 0-44-44zM544 200v-20a20 20 0 1 1 20 20z"/>
            <path className="fill-none stroke-ill-ink" d="M488 332a32 32 0 1 1 48 28c-12 6-16 8-16 16" strokeWidth="22" strokeLinecap="round"/>
            <circle className="fill-ill-ink" cx="520" cy="412" r="14"/>
        </>
    ),

    // Gifts for a dog or a dog lover: a dog holding a big bone with a bow on it.
    dog: (
        <>
            <path className="fill-ill-orange" d="M176 440V344a104 104 0 0 1 256 0v96z"/>
            <rect className="fill-ill-orange" x="192" y="24" width="224" height="304" rx="88"/>
            <path className="fill-ill-ink" d="M240 32v104a52 52 0 0 1-104 0a104 104 0 0 1 104-104zM368 32v104a52 52 0 0 0 104 0a104 104 0 0 0-104-104z"/>
            <path className="fill-white" d="M288 72a16 16 0 0 1 32 0v40a72 72 0 0 1 72 72v64a72 72 0 0 1-72 72h-32a72 72 0 0 1-72-72v-64a72 72 0 0 1 72-72z"/>
            <circle className="fill-ill-ink" cx="260" cy="116" r="16"/>
            <circle className="fill-ill-ink" cx="348" cy="116" r="16"/>
            <path className="fill-ill-ink" d="M276 148h56a12 12 0 0 1 12 12c0 24-24 36-40 36s-40-12-40-36a12 12 0 0 1 12-12z"/>
            <path className="fill-ill-red" d="M272 256h64v64a32 32 0 0 1-64 0z"/>
            <g className="fill-ill-ink">
                <rect x="72" y="224" width="496" height="48"/>
                <circle cx="64" cy="216" r="36"/>
                <circle cx="64" cy="280" r="36"/>
                <circle cx="576" cy="216" r="36"/>
                <circle cx="576" cy="280" r="36"/>
            </g>
            <path className="fill-ill-red" d="M476 248l-56-48a8 8 0 0 0-12 6v84a8 8 0 0 0 12 6zM476 248l56-48a8 8 0 0 1 12 6v84a8 8 0 0 1-12 6zM460 264h32l32 88-32-8h-32l-32 8z"/>
            <rect className="fill-ill-red-dark" x="456" y="220" width="40" height="56" rx="8"/>
        </>
    ),

    // Gifts for someone who loves taking photos: a camera with a printed portrait it has just made.
    photography: (
        <>
            <path className="fill-ill-ink" d="M200 88l24-48h128l24 48zM96 64h72v32H96z"/>
            <rect className="fill-ill-red" x="56" y="88" width="464" height="288" rx="32"/>
            <path className="fill-ill-ink" d="M56 152h464v144H56z"/>
            <rect className="fill-ill-peach" x="432" y="112" width="56" height="24" rx="8"/>
            <circle className="fill-ill-peach" cx="272" cy="232" r="120"/>
            <circle className="fill-ill-ink" cx="272" cy="232" r="96"/>
            <circle className="fill-ill-teal" cx="272" cy="232" r="56"/>
            <circle className="fill-white" cx="248" cy="208" r="16"/>
            <g transform="rotate(8 496 336)">
                <rect className="fill-ill-peach" x="400" y="216" width="184" height="216" rx="8"/>
                <rect className="fill-ill-orange" x="420" y="236" width="144" height="144"/>
                <path className="fill-ill-ink" d="M444 300a48 48 0 0 1 96 0v80h-96z"/>
                <path className="fill-ill-skin" d="M456 296h72v24a36 36 0 0 1-72 0z"/>
                <path className="fill-none stroke-ill-ink" d="M476 308v2M508 308v2M480 330a12 12 0 0 0 24 0" strokeWidth="10" strokeLinecap="round"/>
            </g>
        </>
    ),

    // Gifts for someone who makes things themselves: a cordless drill at work on a home-made birdhouse.
    diy: (
        <>
            <rect className="fill-ill-ink" x="96" y="344" width="48" height="96"/>
            <path className="fill-ill-orange" d="M48 152h144v208H48z"/>
            <path className="fill-ill-red" d="M16 160L120 24l104 136z"/>
            <circle className="fill-ill-ink" cx="120" cy="248" r="36"/>
            <path className="fill-ill-ink" d="M192 200h80v16h-80zM264 176h32v64h-32zM288 152h48v112h-48z"/>
            <path className="fill-ill-red" d="M328 128h248a40 40 0 0 1 40 40v72a40 40 0 0 1-40 40H328z"/>
            <path className="fill-ill-red-dark" d="M456 280h112l24 88H472z"/>
            <path className="stroke-ill-ink" d="M440 280v32" strokeWidth="28" strokeLinecap="round"/>
            <path className="stroke-ill-ink" d="M480 184h72M480 224h72" strokeWidth="14" strokeLinecap="round"/>
            <rect className="fill-ill-ink" x="432" y="360" width="184" height="80" rx="16"/>
        </>
    ),

    // Gifts for a hiker: someone with a big backpack and a walking stick climbing towards the flag on the summit.
    outdoors: (
        <>
            <path className="stroke-ill-ink" d="M520 256V56" strokeWidth="14" strokeLinecap="round"/>
            <path className="fill-ill-red" d="M520 48l96 36-96 36z"/>
            <path className="fill-ill-teal" d="M24 440v-16L424 328l96-104 96 200v16z"/>
            <path className="fill-none stroke-ill-ink" d="M256 296l-56 64M296 296l56 24v8" strokeWidth="44" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red-dark" d="M172 344h40l36 20a16 16 0 0 1 0 24l-76 20zM328 312h44l32 8a16 16 0 0 1 4 24l-80 24z"/>
            <path className="fill-ill-orange" d="M80 168a32 32 0 0 1 32-32h112v176H112a32 32 0 0 1-32-32z"/>
            <rect className="fill-ill-ink" x="72" y="88" width="136" height="56" rx="28"/>
            <rect className="fill-ill-peach" x="80" y="216" width="80" height="56" rx="8"/>
            <path className="fill-ill-red" d="M200 208a56 56 0 0 1 56-56h32a56 56 0 0 1 56 56v104H200z"/>
            <path className="fill-ill-peach" d="M216 80h120v36a60 60 0 0 1-120 0z"/>
            <path className="fill-ill-ink" d="M208 88a64 64 0 0 1 128 0h48v20H208z"/>
            <path className="fill-none stroke-ill-ink" d="M284 122v2M318 122v2M286 146a14 14 0 0 0 28 0" strokeWidth="10" strokeLinecap="round"/>
            <path className="stroke-ill-ink" d="M432 176v144" strokeWidth="14" strokeLinecap="round"/>
            <path className="fill-none stroke-ill-red-dark" d="M276 216l52 40 80-24" strokeWidth="40" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="432" cy="228" r="24"/>
        </>
    ),

    // Gifts for someone who grows things in the garden: a watering can watering carrots in the soil.
    gardening: (
        <>
            <path className="fill-ill-ink" d="M32 304h576v80a56 56 0 0 1-56 56H88a56 56 0 0 1-56-56z"/>
            <g transform="translate(22 0) scale(.9) rotate(30 168 152)">
                <path className="fill-none stroke-ill-red-dark" d="M104 208H88a56 56 0 0 1 0-112h16" strokeWidth="24"/>
                <path className="fill-ill-red" d="M256 144L364 60l28 36-136 124z"/>
                <path className="fill-ill-red-dark" d="M342 38l24-18 64 84-24 18z"/>
                <path className="fill-ill-red" d="M96 72h176v144a16 16 0 0 1-16 16H112a16 16 0 0 1-16-16z"/>
                <path className="fill-ill-red-dark" d="M96 72h176v28H96z"/>
            </g>
            <path className="fill-ill-teal" d="M434 136c12 16 18 24 18 34a18 18 0 0 1-36 0c0-10 6-18 18-34zM480 168c12 16 18 24 18 34a18 18 0 0 1-36 0c0-10 6-18 18-34zM526 140c12 16 18 24 18 34a18 18 0 0 1-36 0c0-10 6-18 18-34z"/>
            <path className="fill-ill-orange" d="M464 304h112c4 48-24 88-56 120c-32-32-60-72-56-120z"/>
            <g className="fill-none stroke-ill-teal" strokeWidth="30" strokeLinecap="round">
                <path d="M520 296V216M504 296c-4-28-16-44-40-52M536 296c4-28 16-44 40-52"/>
            </g>
            <path className="fill-ill-orange" d="M324 304h72c0 32-16 56-36 76c-20-20-36-44-36-76z"/>
            <path className="stroke-ill-teal" d="M360 300v-32M348 300l-16-18M372 300l16-18" strokeWidth="20" strokeLinecap="round"/>
        </>
    ),

    // Gifts for someone who loves houseplants: a big leafy plant in a pot with a plant sprayer beside it.
    plants: (
        <>
            <path className="fill-none stroke-ill-teal" d="M256 304V136M256 296C240 216 192 184 160 184M256 296C272 216 320 184 352 184" strokeWidth="16"/>
            <path className="fill-ill-teal" d="M256 24c72 40 80 112 0 168c-80-56-72-128 0-168zM192 208C112 224 56 176 40 96C120 80 184 128 192 208zM320 208C400 224 456 176 472 96C392 80 328 128 320 208zM224 280C160 296 112 272 88 224C144 200 208 224 224 280zM288 280C352 296 400 272 424 224C368 200 304 224 288 280z"/>
            <path className="fill-ill-red" d="M144 312h224l-24 104H168z"/>
            <rect className="fill-ill-red-dark" x="128" y="280" width="256" height="48" rx="8"/>
            <rect className="fill-ill-ink" x="128" y="412" width="256" height="28" rx="14"/>
            <path className="fill-ill-orange" d="M504 288h48l40 64v72a16 16 0 0 1-16 16H480a16 16 0 0 1-16-16v-72z"/>
            <path className="fill-ill-ink" d="M504 240h48v48h-48zM472 200h112a8 8 0 0 1 8 8v40H472zM480 248h20v36h-20z"/>
        </>
    ),

    // Gifts for a music lover: someone enjoying music with eyes closed under big headphones.
    music: (
        <>
            <path className="fill-ill-orange" d="M144 440a96 96 0 0 1 96-96h160a96 96 0 0 1 96 96z"/>
            <path className="fill-ill-ink" d="M200 200a120 120 0 0 1 240 0v48H200z"/>
            <path className="fill-ill-skin" d="M216 176h208v96a104 104 0 0 1-208 0z"/>
            <path className="fill-ill-ink" d="M200 200a120 120 0 0 1 240 0c-88 0-136-16-160-48c-8 24-32 48-80 48z"/>
            <path className="fill-none stroke-ill-red" d="M192 224v-16a128 128 0 0 1 256 0v16" strokeWidth="32"/>
            <rect className="fill-ill-red" x="144" y="200" width="80" height="136" rx="32"/>
            <rect className="fill-ill-red" x="416" y="200" width="80" height="136" rx="32"/>
            <g className="fill-none stroke-ill-ink" strokeWidth="12" strokeLinecap="round">
                <path d="M256 252a18 18 0 0 0 36 0M348 252a18 18 0 0 0 36 0M288 304a32 32 0 0 0 64 0"/>
            </g>
            <path className="fill-none stroke-ill-orange" d="M536 184V72l56-16v104" strokeWidth="16"/>
            <circle className="fill-ill-orange" cx="520" cy="184" r="24"/>
            <circle className="fill-ill-orange" cx="576" cy="164" r="24"/>
        </>
    ),

    // Gifts for a bookworm: someone with glasses absorbed in a large open book.
    reading: (
        <>
            <circle className="fill-ill-orange" cx="320" cy="64" r="40"/>
            <path className="fill-ill-orange" d="M200 272v-72a120 120 0 0 1 240 0v72z"/>
            <path className="fill-ill-peach" d="M224 184c56 0 104-16 120-40c16 24 40 40 72 40v104H224z"/>
            <g className="fill-none stroke-ill-ink" strokeWidth="12">
                <circle cx="272" cy="212" r="34"/>
                <circle cx="368" cy="212" r="34"/>
                <path d="M306 212h28"/>
            </g>
            <circle className="fill-ill-ink" cx="272" cy="220" r="11"/>
            <circle className="fill-ill-ink" cx="368" cy="220" r="11"/>
            <path className="fill-ill-peach" d="M88 248c96 0 184 0 232 32c48-32 136-32 232-32v64H88z"/>
            <path className="fill-ill-red" d="M72 264c120 0 200 8 248 32v144c-48-24-128-32-248-32z"/>
            <path className="fill-ill-red-dark" d="M568 264c-120 0-200 8-248 32v144c48-24 128-32 248-32z"/>
            <path className="fill-none stroke-ill-peach" d="M364 348c36-9 72-13 112-16M364 388c24-6 44-8 64-10" strokeWidth="14" strokeLinecap="round"/>
            <rect className="fill-ill-peach" x="64" y="312" width="64" height="72" rx="28"/>
            <rect className="fill-ill-peach" x="512" y="312" width="64" height="72" rx="28"/>
        </>
    ),

    // Gifts for a gamer: two hands playing on a game controller.
    gaming: (
        <>
            <path className="fill-ill-red-dark" d="M136 72a16 16 0 0 1 16-16h88v80H136zM400 56h88a16 16 0 0 1 16 16v64H400z"/>
            <path className="fill-ill-red" d="M192 96h256c72 0 104 40 120 120l24 128a68 68 0 0 1-128 48l-40-72H216l-40 72A68 68 0 0 1 48 344l24-128c16-80 48-120 120-120z"/>
            <path className="fill-white" d="M160 136h40v36h36v40h-36v36h-40v-36h-36v-40h36z"/>
            <circle className="fill-ill-orange" cx="460" cy="144" r="24"/>
            <circle className="fill-ill-ink" cx="460" cy="240" r="24"/>
            <circle className="fill-ill-peach" cx="412" cy="192" r="24"/>
            <circle className="fill-ill-teal" cx="508" cy="192" r="24"/>
            <circle className="fill-ill-ink" cx="256" cy="288" r="40"/>
            <circle className="fill-ill-ink" cx="384" cy="288" r="40"/>
            <path className="fill-ill-skin" d="M24 440V328a56 56 0 0 1 112 0v112zM616 440V328a56 56 0 0 0-112 0v112z"/>
            <path className="fill-none stroke-ill-skin" d="M80 328C120 292 184 284 248 288M560 328C520 292 456 284 392 288" strokeWidth="52" strokeLinecap="round"/>
        </>
    ),

    // Gifts for someone who works out: a smiling person lifting a barbell overhead.
    fitness: (
        <>
            <path className="fill-none stroke-ill-skin-dark" d="M272 328L176 248V96M368 328L464 248V96" strokeWidth="48" strokeLinejoin="round"/>
            <path className="fill-ill-red" d="M224 440V336a40 40 0 0 1 40-40h112a40 40 0 0 1 40 40v104z"/>
            <path className="fill-ill-ink" d="M248 184a72 72 0 0 1 144 0v32H248z"/>
            <path className="fill-ill-skin-dark" d="M248 192h144v48a72 72 0 0 1-144 0z"/>
            <path className="fill-ill-orange" d="M244 172h152v32H244z"/>
            <path className="fill-none stroke-ill-ink" d="M288 232v2M352 232v2M300 264a20 20 0 0 0 40 0" strokeWidth="12" strokeLinecap="round"/>
            <rect className="fill-ill-ink" x="24" y="80" width="592" height="24" rx="12"/>
            <path className="fill-ill-red" d="M96 32a8 8 0 0 1 8-8h32a8 8 0 0 1 8 8v120a8 8 0 0 1-8 8h-32a8 8 0 0 1-8-8zM496 32a8 8 0 0 1 8-8h32a8 8 0 0 1 8 8v120a8 8 0 0 1-8 8h-32a8 8 0 0 1-8-8z"/>
            <rect className="fill-ill-orange" x="48" y="48" width="36" height="88" rx="8"/>
            <rect className="fill-ill-orange" x="556" y="48" width="36" height="88" rx="8"/>
            <rect className="fill-ill-skin-dark" x="148" y="64" width="56" height="56" rx="16"/>
            <rect className="fill-ill-skin-dark" x="436" y="64" width="56" height="56" rx="16"/>
        </>
    ),

    // Gifts for a traveller: a packed suitcase with a luggage tag and a plane taking off.
    travel: (
        <>
            <path className="fill-none stroke-ill-ink" d="M176 160V40h128v120" strokeWidth="20" strokeLinejoin="round"/>
            <path className="fill-ill-ink" d="M104 408h56v32h-56zM320 408h56v32h-56z"/>
            <rect className="fill-ill-red" x="72" y="144" width="336" height="272" rx="32"/>
            <path className="fill-ill-red-dark" d="M128 144h32v272h-32zM320 144h32v272h-32z"/>
            <path className="stroke-ill-ink" d="M304 112l56 72" strokeWidth="10"/>
            <path className="fill-ill-peach" d="M336 208l32-32 32 32v88a8 8 0 0 1-8 8h-48a8 8 0 0 1-8-8z"/>
            <path className="fill-none stroke-ill-orange" d="M448 344c64-16 88-72 80-136" strokeWidth="16" strokeLinecap="round" strokeDasharray="24 32"/>
            <g className="fill-ill-orange" transform="translate(520 112) rotate(20)">
                <path d="M0-88a20 24 0 0 1 20 24v32l72 48v28L20 24v40l24 20v20L0 92l-44 12V84l24-20V24l-72 20V16l72-48v-32A20 24 0 0 1 0-88z"/>
            </g>
        </>
    ),

    // Gifts for someone who loves baking: a bowl of batter with a whisk, and the finished cupcake next to it.
    baking: (
        <>
            <g transform="rotate(20 232 232)">
                <path className="fill-none stroke-ill-ink" d="M232 96c-96 56-88 128-64 192h128c24-64 32-136-64-192zM232 112v176" strokeWidth="16"/>
                <path className="stroke-ill-orange" d="M232 24v80" strokeWidth="36" strokeLinecap="round"/>
            </g>
            <path className="fill-ill-red" d="M48 256h352v24a152 152 0 0 1-96 144H144A152 152 0 0 1 48 280z"/>
            <path className="fill-ill-peach" d="M72 232h304a24 24 0 0 1 0 48h-24v48a20 20 0 0 1-40 0v-24a20 20 0 0 0-40 0v0a20 20 0 0 1-40 0v-24H72a24 24 0 0 1 0-48z"/>
            <path className="fill-ill-ink" d="M144 416h160v24H144z"/>
            <path className="fill-ill-red-dark" d="M432 320h160l-24 112a8 8 0 0 1-8 8h-96a8 8 0 0 1-8-8z"/>
            <path className="fill-ill-orange" d="M416 312a40 40 0 0 1 20-60a76 76 0 0 1 152 0a40 40 0 0 1 20 60a16 16 0 0 1-16 16H432a16 16 0 0 1-16-16z"/>
            <circle className="fill-ill-red" cx="512" cy="176" r="28"/>
        </>
    ),

    // A present for a person, nobody in particular: a smiling person holds a wrapped gift.
    someone: (
        <>
            <path className="fill-ill-orange" d="M160 440V312a72 72 0 0 1 72-72h176a72 72 0 0 1 72 72V440z"/>
            <rect className="fill-ill-skin-dark" x="284" y="176" width="72" height="88" rx="24"/>
            <path className="fill-ill-skin" d="M248 100h144v52a72 72 0 0 1-144 0z"/>
            <path className="fill-ill-ink" d="M248 120V96a64 64 0 0 1 64-64h32a56 56 0 0 1 56 56v32h-16l-16-16h-64a48 48 0 0 1-40 16z"/>
            <circle className="fill-ill-ink" cx="286.9" cy="144" r="10.8"/>
            <circle className="fill-ill-ink" cx="353.1" cy="144" r="10.8"/>
            <path className="fill-none stroke-ill-ink" d="M295.5 174.2a24.5 24.5 0 0 0 49 0" strokeWidth="10.8" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-white" d="M320 308h-26a26 26 0 1 1 26-26zh26a26 26 0 1 0-26-26z" strokeWidth="16" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-red" x="220" y="340" width="200" height="84" rx="8"/>
            <rect className="fill-ill-red" x="208" y="308" width="224" height="40" rx="8"/>
            <rect className="fill-white" x="302" y="308" width="36" height="116"/>
            <circle className="fill-ill-skin" cx="212" cy="372" r="30"/>
            <circle className="fill-ill-skin" cx="428" cy="372" r="30"/>
        </>
    ),

    // The law keeps the buyer and the money in balance: your legal rights when you buy something.
    rights: (
        <>
            <path className="fill-none stroke-ill-ink" d="M136 112L64 264M136 112l72 152M504 112l-72 152M504 112l72 152" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" d="M88 176h96l12 96H76z"/>
            <path className="fill-none stroke-ill-ink" d="M112 192v-16a24 24 0 0 1 48 0v16" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-orange" cx="504" cy="216" r="52"/>
            <path className="fill-none stroke-ill-ink" d="M527.5 196.5a26 26 0 1 0 0 39M474.2 208.2h33.8M474.2 223.8h33.8" strokeWidth="11" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-ink" d="M32 256h208a104 80 0 0 1-208 0zM400 256h208a104 80 0 0 1-208 0z"/>
            <rect className="fill-ill-ink" x="120" y="92" width="400" height="32" rx="16"/>
            <rect className="fill-ill-ink" x="302" y="112" width="36" height="256"/>
            <circle className="fill-ill-teal" cx="320" cy="104" r="72"/>
            <path className="fill-none stroke-white" d="M287.6 106.4l22.8 22.8 43.2 -46.8" strokeWidth="19.2" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-red" x="168" y="352" width="304" height="80" rx="16"/>
            <rect className="fill-ill-orange" x="208" y="352" width="24" height="80"/>
            <rect className="fill-ill-orange" x="408" y="352" width="24" height="80"/>
        </>
    ),

    // A price over time: a chart that climbs and falls, with a price tag.
    price_history: (
        <>
            <rect className="fill-ill-ink" x="32" y="32" width="496" height="352" rx="24"/>
            <rect className="fill-white" x="56" y="56" width="448" height="304" rx="8"/>
            <path className="fill-none stroke-ill-orange" d="M104 296l88-64 80-112 136 88" strokeWidth="28" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-red-dark" cx="104" cy="296" r="24"/>
            <circle className="fill-ill-red-dark" cx="192" cy="232" r="24"/>
            <circle className="fill-ill-red-dark" cx="272" cy="120" r="24"/>
            <circle className="fill-ill-red-dark" cx="408" cy="208" r="24"/>
            <path className="fill-ill-red" d="M424 248h168a16 16 0 0 1 16 16v152a16 16 0 0 1-16 16H424l-80-80a16 16 0 0 1 0-24z"/>
            <circle className="fill-white" cx="396" cy="340" r="16"/>
            <path className="fill-none stroke-white" d="M541.5 308.5a42 42 0 1 0 0 63M455.4 327.4h54.6M455.4 352.6h54.6" strokeWidth="17" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),

    // Who is really selling this? A shop counter with a question mark for a seller.
    seller: (
        <>
            <rect className="fill-ill-ink" x="96" y="72" width="32" height="264"/>
            <rect className="fill-ill-ink" x="512" y="72" width="32" height="264"/>
            <path className="fill-ill-teal" d="M176 344v-24a80 80 0 0 1 80-80h128a80 80 0 0 1 80 80v24z"/>
            <rect className="fill-ill-ink" x="288" y="216" width="64" height="56" rx="24"/>
            <circle className="fill-ill-ink" cx="320" cy="184" r="80"/>
            <path className="fill-none stroke-white" d="M294.8 152.6a25.2 25.2 0 1 1 39.9 21c-10.5 7.4 -14.7 11.6 -14.7 23.1" strokeWidth="13.7" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-white" cx="320" cy="221.9" r="8.9"/>
            <path className="fill-ill-red" d="M64 24h128v40a64 40 0 0 1-128 0zM320 24h128v40a64 40 0 0 1-128 0z"/>
            <path className="fill-ill-orange" d="M192 24h128v40a64 40 0 0 1-128 0zM448 24h128v40a64 40 0 0 1-128 0z"/>
            <rect className="fill-ill-orange" x="432" y="240" width="72" height="96" rx="8"/>
            <rect className="fill-ill-red-dark" x="458" y="240" width="20" height="96"/>
            <rect className="fill-ill-red" x="64" y="328" width="512" height="104" rx="16"/>
        </>
    ),

    // Someone looks closely at star reviews before believing them.
    reviews: (
        <>
            <path className="fill-ill-red" d="M72 24h496a24 24 0 0 1 24 24v136a24 24 0 0 1-24 24H128l-48 48v-48h-8a24 24 0 0 1-24-24V48a24 24 0 0 1 24-24z"/>
            <path className="fill-ill-orange stroke-ill-orange" d="M116 74L128 100L156 103L135 122L141 150L116 136L91 150L97 122L76 103L104 100z" strokeWidth="8" strokeLinejoin="round"/>
            <path className="fill-ill-orange stroke-ill-orange" d="M220 74L232 100L260 103L239 122L245 150L220 136L195 150L201 122L180 103L208 100z" strokeWidth="8" strokeLinejoin="round"/>
            <path className="fill-ill-orange stroke-ill-orange" d="M324 74L336 100L364 103L343 122L349 150L324 136L299 150L305 122L284 103L312 100z" strokeWidth="8" strokeLinejoin="round"/>
            <path className="fill-ill-ink" d="M144 296a80 72 0 0 1 160 0v88H144z"/>
            <path className="fill-ill-teal" d="M112 440v-24a56 56 0 0 1 56-56h112a56 56 0 0 1 56 56v24z"/>
            <path className="fill-none stroke-ill-teal" d="M288 412L368 352" strokeWidth="48" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-peach" x="200" y="328" width="48" height="56" rx="24"/>
            <path className="fill-ill-peach" d="M168 272h112v44a56 56 0 0 1-112 0z"/>
            <path className="fill-ill-ink" d="M168 296v-32h112v32l-56-24z"/>
            <circle className="fill-ill-ink" cx="198" cy="308" r="8"/>
            <circle className="fill-ill-ink" cx="250" cy="308" r="8"/>
            <path className="fill-none stroke-ill-ink" d="M210 328a14 14 0 0 0 28 0" strokeWidth="9" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M424 268L376 344" strokeWidth="28" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="376" cy="344" r="28"/>
            <circle className="fill-ill-ink" cx="472" cy="184" r="104"/>
            <circle className="fill-white" cx="472" cy="184" r="80"/>
            <path className="fill-ill-orange stroke-ill-orange" d="M472 132L488 166L525 171L498 196L505 233L472 215L439 233L446 196L419 171L456 166z" strokeWidth="8" strokeLinejoin="round"/>
        </>
    ),

    // A broken phone made good again: a cracked one, an arrow, and one with a tick.
    refurbished: (
        <>
            <g transform="translate(27 10)">
                <g transform="rotate(-12 136 288)">
                    <rect className="fill-ill-ink" x="48" y="152" width="176" height="272" rx="24"/>
                    <rect className="fill-ill-peach" x="68" y="184" width="136" height="200" rx="8"/>
                    <path className="fill-none stroke-ill-ink" d="M68 224l52 28-20 44 56 24-12 64M120 252l48-68" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
                </g>
                <path className="fill-none stroke-ill-teal" d="M112 104q32-56 100-52" strokeWidth="28" strokeLinecap="round" strokeLinejoin="round"/>
                <path className="fill-ill-teal" d="M208 8l84 52-90 40z"/>
                <rect className="fill-ill-ink" x="312" y="40" width="248" height="392" rx="32"/>
                <rect className="fill-ill-orange" x="336" y="84" width="200" height="296" rx="8"/>
                <circle className="fill-ill-teal" cx="436" cy="232" r="80"/>
                <path className="fill-none stroke-white" d="M398.2 234.8l26.6 26.6 50.4 -54.6" strokeWidth="22.4" strokeLinecap="round" strokeLinejoin="round"/>
            </g>
        </>
    ),

    // Is this webshop real and safe? Check it before you buy.
    shop_check: (
        <>
            <rect className="fill-ill-ink" x="96" y="40" width="448" height="320" rx="24"/>
            <rect className="fill-white" x="120" y="64" width="400" height="272" rx="8"/>
            <path className="fill-ill-red" d="M120 64h80v56a40 40 0 0 1-80 0zM280 64h80v56a40 40 0 0 1-80 0zM440 64h80v56a40 40 0 0 1-80 0z"/>
            <path className="fill-ill-orange" d="M200 64h80v56a40 40 0 0 1-80 0zM360 64h80v56a40 40 0 0 1-80 0z"/>
            <rect className="fill-ill-red" x="152" y="200" width="96" height="136"/>
            <circle className="fill-white" cx="228" cy="272" r="8"/>
            <rect className="fill-ill-ink" x="40" y="352" width="560" height="40" rx="16"/>
            <path className="fill-none stroke-ill-orange" d="M488 352l72 72" strokeWidth="40" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-orange" cx="420" cy="264" r="104"/>
            <circle className="fill-white" cx="420" cy="264" r="78"/>
            <path className="fill-none stroke-ill-ink" d="M388.8 223.4a31.2 31.2 0 1 1 49.4 26c-13 9.1 -18.2 14.3 -18.2 28.6" strokeWidth="16.9" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-ink" cx="420" cy="309.2" r="11.1"/>
        </>
    ),

    // A message about your parcel on your phone is bait on a hook: a scam.
    phishing: (
        <>
            <rect className="fill-ill-ink" x="88" y="32" width="248" height="400" rx="32"/>
            <rect className="fill-ill-peach" x="112" y="64" width="200" height="336" rx="8"/>
            <path className="fill-ill-red" d="M152 136h264a24 24 0 0 1 24 24v136a24 24 0 0 1-24 24H224l-48 48v-48h-24a24 24 0 0 1-24-24V160a24 24 0 0 1 24-24z"/>
            <rect className="fill-ill-orange" x="168" y="176" width="128" height="104" rx="8"/>
            <rect className="fill-white" x="220" y="176" width="24" height="104"/>
            <path className="fill-none stroke-ill-ink" d="M504 80v200a64 64 0 0 1-128 0v-40" strokeWidth="24" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-ink" d="M364 248v-92l60 76h-36v16z"/>
            <circle className="fill-none stroke-ill-ink" cx="504" cy="56" r="22" strokeWidth="16"/>
        </>
    ),

    // A customs officer stops a parcel at the border and there is something to pay.
    customs: (
        <>
            <path className="fill-ill-teal" d="M112 424V328a64 64 0 0 1 64-64h96a64 64 0 0 1 64 64v96z"/>
            <rect className="fill-ill-peach" x="200" y="232" width="48" height="56" rx="24"/>
            <path className="fill-ill-peach" d="M168 152h112v48a56 56 0 0 1-112 0z"/>
            <path className="fill-ill-ink" d="M168 112l-24-24a16 16 0 0 1 8-24q72-40 144 0a16 16 0 0 1 8 24l-24 24v40H168z"/>
            <rect className="fill-ill-ink" x="152" y="136" width="144" height="24" rx="12"/>
            <circle className="fill-ill-orange" cx="224" cy="92" r="18"/>
            <circle className="fill-ill-ink" cx="200" cy="188" r="8"/>
            <circle className="fill-ill-ink" cx="248" cy="188" r="8"/>
            <path className="fill-none stroke-ill-ink" d="M210 220h28" strokeWidth="9" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-teal" cx="456" cy="136" r="112"/>
            <path className="fill-none stroke-white" d="M456 48c-52 48-52 128 0 176M456 48c52 48 52 128 0 176M456 48v176M368 112h176" strokeWidth="10" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-orange" x="344" y="192" width="224" height="232" rx="8"/>
            <rect className="fill-ill-red-dark" x="432" y="192" width="48" height="232"/>
            <circle className="fill-white" cx="456" cy="248" r="46"/>
            <path className="fill-none stroke-ill-ink" d="M478 230a24 24 0 1 0 0 36M428.8 240.8h31.2M428.8 255.2h31.2" strokeWidth="10" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-ink" x="32" y="264" width="80" height="160" rx="8"/>
            <rect className="fill-ill-red" x="56" y="304" width="544" height="56" rx="8"/>
            <path className="fill-white" d="M136 316h40l-24 32h-40zM232 316h40l-24 32h-40zM328 316h40l-24 32h-40zM424 316h40l-24 32h-40zM520 316h40l-24 32h-40z"/>
        </>
    ),

    // A gift goes back to the shop.
    gift_return: (
        <>
            <path className="fill-none stroke-ill-teal" d="M480 136C480 24 176 24 176 112" strokeWidth="28" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-teal" d="M120 104h112l-56 72z"/>
            <rect className="fill-ill-red-dark" x="56" y="256" width="240" height="168"/>
            <rect className="fill-ill-peach" x="88" y="304" width="72" height="120"/>
            <rect className="fill-ill-peach" x="184" y="304" width="88" height="72"/>
            <path className="fill-ill-red" d="M40 200h68v40a34 34 0 0 1-68 0zM176 200h68v40a34 34 0 0 1-68 0z"/>
            <path className="fill-ill-orange" d="M108 200h68v40a34 34 0 0 1-68 0zM244 200h68v40a34 34 0 0 1-68 0z"/>
            <rect className="fill-ill-red" x="384" y="280" width="192" height="144" rx="8"/>
            <rect className="fill-ill-red" x="368" y="240" width="224" height="48" rx="8"/>
            <rect className="fill-ill-orange" x="464" y="240" width="32" height="184"/>
            <path className="fill-ill-orange" fillRule="evenodd" d="M480 240h-57.6a51.2 51.2 0 1 1 51.2-51.2v51.2zM454.4 220.8v-32a32 32 0 1 0-32 32zM480 240h57.6a51.2 51.2 0 1 0-51.2-51.2v51.2zM505.6 220.8v-32a32 32 0 1 1 32 32z"/>
        </>
    ),

    // The parcel should be at the front door, but it is not there.
    missing_parcel: (
        <>
            <rect className="fill-ill-red" x="72" y="40" width="248" height="368" rx="16"/>
            <rect className="fill-ill-peach" x="112" y="80" width="168" height="120" rx="8"/>
            <circle className="fill-ill-orange" cx="280" cy="264" r="14"/>
            <rect className="fill-ill-ink" x="40" y="400" width="560" height="24" rx="12"/>
            <rect className="fill-none stroke-ill-ink" x="368" y="184" width="200" height="200" rx="16" strokeWidth="14" strokeDasharray="36 24" strokeLinecap="round"/>
            <path className="fill-none stroke-ill-red" d="M434.4 239.2a33.6 33.6 0 1 1 53.2 28c-14 9.8 -19.6 15.4 -19.6 30.8" strokeWidth="18.2" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-red" cx="468" cy="331.6" r="11.9"/>
        </>
    ),

    // Giving money as a present: a banknote in a red envelope tied with a bow.
    money_gift: (
        <>
            <path className="fill-ill-red-dark" d="M104 216L304 64a24 24 0 0 1 32 0L536 216v64H104z"/>
            <rect className="fill-ill-orange" x="168" y="32" width="304" height="280" rx="8"/>
            <rect className="fill-none stroke-ill-peach" x="192" y="56" width="256" height="240" strokeWidth="10"/>
            <circle className="fill-ill-peach" cx="320" cy="144" r="64"/>
            <path className="fill-none stroke-ill-ink" transform="translate(324 144) scale(1.2)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="10" strokeLinecap="round"/>
            <path className="fill-ill-red" d="M104 216L320 312L536 216V416a16 16 0 0 1-16 16H120a16 16 0 0 1-16-16z"/>
            <path className="fill-ill-peach" d="M104 352H536v24H104z"/>
            <g className="fill-ill-peach" transform="translate(320 364) scale(1.05)">
                <path d="M0 0L-72-36a8 8 0 0 0-12 8V28a8 8 0 0 0 12 8zM0 0L72-36a8 8 0 0 1 12 8V28a8 8 0 0 1-12 8z"/>
                <rect x="-18" y="-20" width="36" height="40" rx="8"/>
            </g>
        </>
    ),

    // A home-made present: a jar of jam with a cloth lid, a bow, a handwritten heart label and a wooden spoon.
    handmade: (
        <>
            <g transform="rotate(14 512 240)">
                <rect className="fill-ill-skin" x="500" y="40" width="28" height="272" rx="14"/>
                <ellipse className="fill-ill-skin" cx="514" cy="352" rx="48" ry="72"/>
            </g>
            <rect className="fill-ill-red-dark" x="136" y="144" width="304" height="296" rx="56"/>
            <path className="fill-ill-peach" d="M156 168H420V216H156z"/>
            <path className="fill-ill-red" d="M156 208H420V384a36 36 0 0 1-36 36H192a36 36 0 0 1-36-36z"/>
            <path className="fill-ill-orange" d="M176 32H400a24 24 0 0 1 24 24L456 152L416 176L376 152L332 176L288 152L244 176L200 152L160 176L120 152L152 56a24 24 0 0 1 24-24z"/>
            <g className="fill-white">
                <circle cx="216" cy="64" r="12"/>
                <circle cx="288" cy="64" r="12"/>
                <circle cx="360" cy="64" r="12"/>
            </g>
            <rect className="fill-ill-red-dark" x="144" y="96" width="288" height="24"/>
            <g className="fill-ill-red" transform="translate(288 108) scale(0.75)">
                <path d="M0 0L-72-36a8 8 0 0 0-12 8V28a8 8 0 0 0 12 8zM0 0L72-36a8 8 0 0 1 12 8V28a8 8 0 0 1-12 8z"/>
                <rect x="-18" y="-20" width="36" height="40" rx="8"/>
            </g>
            <rect className="fill-white" x="200" y="224" width="176" height="160" rx="16"/>
            <path className="fill-ill-red" transform="translate(288 276) scale(1.1)" d="M0 40L-36 4A22 22 0 0 1 0-24A22 22 0 0 1 36 4z"/>
            <path className="fill-none stroke-ill-ink" d="M236 352q13-20 26 0t26 0t26 0t26 0" strokeWidth="12" strokeLinecap="round"/>
        </>
    ),

    // Giving money as a little tree with banknotes on its branches.
    money_tree: (
        <>
            <path className="fill-none stroke-ill-skin-dark" d="M320 344V200M320 296L144 184M320 296L496 184M320 216L224 96M320 216L416 96" strokeWidth="20" strokeLinecap="round"/>
            <g className="fill-ill-teal">
                <path d="M256 252c-44 0-64 28-64 56c36 0 64-20 64-56zM384 252c44 0 64 28 64 56c-36 0-64-20-64-56z"/>
            </g>
            <g transform="translate(116 200) rotate(0)">
                <rect className="fill-ill-orange" x="-80" y="-48" width="160" height="96" rx="8"/>
                <circle className="fill-ill-peach" r="34.56"/>
                <path className="fill-none stroke-ill-ink" transform="translate(2.25 0) scale(0.75)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="10" strokeLinecap="round"/>
            </g>
            <g transform="translate(524 200) rotate(0)">
                <rect className="fill-ill-orange" x="-80" y="-48" width="160" height="96" rx="8"/>
                <circle className="fill-ill-peach" r="34.56"/>
                <path className="fill-none stroke-ill-ink" transform="translate(2.25 0) scale(0.75)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="10" strokeLinecap="round"/>
            </g>
            <g transform="translate(212 76) rotate(0)">
                <rect className="fill-ill-orange" x="-80" y="-48" width="160" height="96" rx="8"/>
                <circle className="fill-ill-peach" r="34.56"/>
                <path className="fill-none stroke-ill-ink" transform="translate(2.25 0) scale(0.75)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="10" strokeLinecap="round"/>
            </g>
            <g transform="translate(428 76) rotate(0)">
                <rect className="fill-ill-orange" x="-80" y="-48" width="160" height="96" rx="8"/>
                <circle className="fill-ill-peach" r="34.56"/>
                <path className="fill-none stroke-ill-ink" transform="translate(2.25 0) scale(0.75)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="10" strokeLinecap="round"/>
            </g>
            <g transform="translate(320 192) rotate(0)">
                <rect className="fill-ill-orange" x="-80" y="-48" width="160" height="96" rx="8"/>
                <circle className="fill-ill-peach" r="34.56"/>
                <path className="fill-none stroke-ill-ink" transform="translate(2.25 0) scale(0.75)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="10" strokeLinecap="round"/>
            </g>
            <path className="fill-ill-red" d="M224 336H416L400 424a16 16 0 0 1-16 16H256a16 16 0 0 1-16-16z"/>
            <rect className="fill-ill-red-dark" x="208" y="312" width="224" height="40" rx="8"/>
            <g className="fill-ill-peach" transform="translate(320 392) scale(0.7)">
                <path d="M0 0L-72-36a8 8 0 0 0-12 8V28a8 8 0 0 0 12 8zM0 0L72-36a8 8 0 0 1 12 8V28a8 8 0 0 1-12 8z"/>
                <rect x="-18" y="-20" width="36" height="40" rx="8"/>
            </g>
        </>
    ),

    // Folding a banknote into a little shirt to give as a present.
    folded_note: (
        <>
            <rect className="fill-ill-orange" x="24" y="40" width="240" height="136" rx="8"/>
            <rect className="fill-none stroke-ill-peach" x="42" y="58" width="204" height="100" strokeWidth="10"/>
            <circle className="fill-ill-peach" cx="144" cy="108" r="42"/>
            <path className="fill-none stroke-ill-ink" transform="translate(147 108) scale(0.85)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="11" strokeLinecap="round"/>
            <path className="fill-none stroke-ill-teal" d="M104 216C104 296 136 336 200 336" strokeWidth="28" strokeLinecap="round"/>
            <path className="fill-ill-teal" d="M192 272L280 336L192 400z"/>
            <path className="fill-ill-orange" d="M368 96H512L616 176L568 256L528 232V432H352V232L312 256L264 176z"/>
            <path className="fill-ill-red-dark" d="M352 232V160L312 256zM528 232V160L568 256z"/>
            <path className="fill-ill-peach" d="M392 72H488L440 128z"/>
            <path className="fill-ill-red" d="M392 72L440 128L392 184L344 104zM488 72L440 128L488 184L536 104z"/>
            <path className="fill-none stroke-ill-peach" d="M370 216V414H510V216" strokeWidth="10"/>
            <circle className="fill-ill-peach" cx="440" cy="304" r="52"/>
            <path className="fill-none stroke-ill-ink" transform="translate(443 304) scale(1.05)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="11" strokeLinecap="round"/>
        </>
    ),

    // Friends put coins in a jar together for one present.
    coin_jar: (
        <>
            <path className="fill-ill-red" d="M40 432V336a48 48 0 0 1 48-48h24a48 48 0 0 1 48 48v96z"/>
            <rect className="fill-ill-peach" x="52" y="168" width="96" height="112" rx="48"/>
            <path className="fill-ill-ink" d="M48 212a52 52 0 0 1 104 0h-44l-16-16l-16 16z"/>
            <path className="fill-none stroke-ill-ink" d="M84 224v4M116 224v4M86 248a14 14 0 0 0 28 0" strokeWidth="10" strokeLinecap="round"/>
            <path className="fill-ill-teal" d="M480 432V336a48 48 0 0 1 48-48h24a48 48 0 0 1 48 48v96z"/>
            <rect className="fill-ill-skin" x="492" y="168" width="96" height="112" rx="48"/>
            <circle className="fill-ill-ink" cx="540" cy="144" r="26"/>
            <path className="fill-ill-ink" d="M488 212a52 52 0 0 1 104 0z"/>
            <path className="fill-none stroke-ill-ink" d="M524 224v4M556 224v4M526 248a14 14 0 0 0 28 0" strokeWidth="10" strokeLinecap="round"/>
            <path className="stroke-ill-red" d="M136 336L196 128" strokeWidth="40" strokeLinecap="round"/>
            <path className="stroke-ill-teal" d="M504 336L444 128" strokeWidth="40" strokeLinecap="round"/>
            <circle className="fill-ill-peach" cx="204" cy="100" r="24"/>
            <circle className="fill-ill-skin" cx="436" cy="100" r="24"/>
            <circle className="fill-ill-orange" cx="256" cy="80" r="48"/>
            <path className="fill-none stroke-ill-ink" transform="translate(259 80) scale(0.9)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="11" strokeLinecap="round"/>
            <circle className="fill-ill-orange" cx="384" cy="80" r="48"/>
            <path className="fill-none stroke-ill-ink" transform="translate(387 80) scale(0.9)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="11" strokeLinecap="round"/>
            <rect className="fill-ill-orange" x="192" y="184" width="256" height="248" rx="56"/>
            <rect className="fill-ill-orange" x="216" y="148" width="208" height="48" rx="8"/>
            <rect className="fill-ill-ink" x="232" y="148" width="176" height="24"/>
            <rect className="fill-ill-peach" x="212" y="204" width="216" height="208" rx="40"/>
            <g transform="translate(320 328) scale(1.05)">
                <path className="fill-none stroke-ill-orange" d="M0-40C-16-88-64-72-48-40zM0-40C16-88 64-72 48-40z" strokeWidth="14" strokeLinejoin="round"/>
                <path className="fill-ill-red" d="M-56-8H56V64a8 8 0 0 1-8 8H-48a8 8 0 0 1-8-8z"/>
                <rect className="fill-ill-red" x="-68" y="-40" width="136" height="36" rx="8"/>
                <path className="fill-ill-orange" d="M-12-40h24V72h-24z"/>
            </g>
        </>
    ),

    // A treasure hunt: follow the route on the map to a hidden present.
    treasure_map: (
        <>
            <path className="fill-ill-red" d="M56 88L216 56L376 88L552 52V376L376 412L216 380L56 412z"/>
            <path className="fill-ill-peach" d="M72 104L216 74V362L72 392zM376 106L536 72V362L376 394z"/>
            <path className="fill-ill-orange" d="M216 74L376 106V394L216 362z"/>
            <path className="fill-none stroke-ill-ink" d="M112 344C112 240 200 320 240 256S248 144 312 152S340 264 396 256S444 232 452 212" strokeWidth="16" strokeLinecap="round" strokeDasharray="24 30"/>
            <path className="stroke-ill-red" d="M432 128L496 192M496 128L432 192" strokeWidth="28" strokeLinecap="round"/>
            <path className="fill-ill-skin-dark" d="M128 200h16v32h-16z"/>
            <path className="fill-ill-teal" d="M136 128L176 208H96z"/>
            <g transform="translate(520 344) scale(1.2)">
                <path className="fill-none stroke-ill-orange" d="M0-40C-16-88-64-72-48-40zM0-40C16-88 64-72 48-40z" strokeWidth="14" strokeLinejoin="round"/>
                <path className="fill-ill-red" d="M-56-8H56V64a8 8 0 0 1-8 8H-48a8 8 0 0 1-8-8z"/>
                <rect className="fill-ill-red" x="-68" y="-40" width="136" height="36" rx="8"/>
                <path className="fill-ill-orange" d="M-12-40h24V72h-24z"/>
            </g>
        </>
    ),

    // A booklet of vouchers for treats, with one torn out to use.
    coupon_book: (
        <>
            <g transform="translate(0 4) scale(.96)">
                <path className="fill-ill-orange" d="M80 104H504V320a16 16 0 0 1-16 16H80z"/>
                <path className="fill-ill-red-dark" d="M80 80H488V312H80z"/>
                <path className="fill-ill-red" d="M80 56H456a16 16 0 0 1 16 16V288H80z"/>
                <path className="fill-ill-red-dark" d="M56 56H120V336H72a16 16 0 0 1-16-16z"/>
                <path className="stroke-ill-peach" d="M88 104v48M88 240v48" strokeWidth="14" strokeLinecap="round"/>
                <rect className="fill-ill-peach" x="144" y="80" width="304" height="184" rx="8"/>
                <path className="fill-none stroke-ill-ink" d="M288 124h24a26 26 0 0 1 0 52h-24" strokeWidth="14"/>
                <path className="fill-ill-ink" d="M184 108h112v56a40 40 0 0 1-40 40h-32a40 40 0 0 1-40-40z"/>
                <g transform="rotate(-10 432 320)">
                    <path className="fill-ill-orange" d="M264 224H600a8 8 0 0 1 8 8V416a8 8 0 0 1-8 8H264l20-20-20-20 20-20-20-20 20-20-20-20 20-20-20-20 20-20z"/>
                    <rect className="fill-none stroke-ill-ink" x="308" y="248" width="276" height="152" rx="4" strokeWidth="10" strokeDasharray="22 16"/>
                    <path className="fill-white" transform="translate(446 316) scale(1.45)" d="M0 40L-36 4A22 22 0 0 1 0-24A22 22 0 0 1 36 4z"/>
                </g>
            </g>
        </>
    ),

    // Sending someone a personal handwritten letter.
    letter: (
        <>
            <g transform="rotate(-5 256 232)">
                <rect className="fill-ill-red" x="96" y="32" width="320" height="384" rx="16"/>
                <rect className="fill-white" x="120" y="56" width="272" height="336"/>
                <path className="fill-none stroke-ill-ink" d="M152 104q16-24 32 0t32 0M152 160q16-24 32 0t32 0t32 0t32 0t32 0M152 216q16-24 32 0t32 0t32 0t32 0t32 0M152 272q16-24 32 0t32 0" strokeWidth="12" strokeLinecap="round"/>
            </g>
            <g transform="rotate(6 432 344)">
                <rect className="fill-ill-orange" x="288" y="248" width="296" height="184" rx="16"/>
                <path className="fill-none stroke-ill-peach" d="M300 260L436 352L572 260" strokeWidth="14" strokeLinecap="round" strokeLinejoin="round"/>
                <path className="fill-ill-red" transform="translate(436 340) scale(1.25)" d="M0 40L-36 4A22 22 0 0 1 0-24A22 22 0 0 1 36 4z"/>
            </g>
        </>
    ),

    // Giving a plant cutting that is growing roots in a glass of water, with a gift tag.
    plant_cutting: (
        <>
            <path className="fill-ill-orange" d="M184 200H456V400a40 40 0 0 1-40 40H224a40 40 0 0 1-40-40z"/>
            <path className="fill-white" d="M204 200H436V396a24 24 0 0 1-24 24H228a24 24 0 0 1-24-24z"/>
            <path className="fill-ill-peach" d="M204 264q29-24 58 0t58 0t58 0t58 0V396a24 24 0 0 1-24 24H228a24 24 0 0 1-24-24z"/>
            <rect className="fill-ill-orange" x="176" y="192" width="288" height="20" rx="10"/>
            <path className="stroke-ill-teal" d="M320 320V96" strokeWidth="22" strokeLinecap="round"/>
            <g className="fill-ill-teal">
                <path d="M320 136C248 136 256 48 320 16C384 48 392 136 320 136z"/>
                <path d="M320 184C304 104 224 80 136 88C152 168 240 208 320 184zM320 184C336 104 416 80 504 88C488 168 400 208 320 184z"/>
            </g>
            <path className="fill-none stroke-ill-skin-dark" d="M320 312C312 344 256 328 244 368M320 312C328 344 384 328 396 368M320 312V400M320 328C312 368 292 364 284 396M320 328C328 368 348 364 356 396" strokeWidth="14" strokeLinecap="round"/>
            <path className="stroke-ill-red" d="M456 208L520 256" strokeWidth="10"/>
            <g transform="rotate(12 536 320)">
                <path className="fill-ill-red" d="M508 240H564L592 280V392H480V280z"/>
                <path className="fill-white" transform="translate(536 328) scale(0.9)" d="M0 40L-36 4A22 22 0 0 1 0-24A22 22 0 0 1 36 4z"/>
            </g>
        </>
    ),

    // One day on the calendar kept free for someone you love.
    calendar_day: (
        <>
            <g transform="translate(-32 2) scale(1.1)">
                <rect className="fill-ill-orange" x="136" y="56" width="368" height="336" rx="16"/>
                <path className="fill-white" d="M152 168H488V376H152z"/>
                <g className="fill-ill-peach">
                    <rect x="168" y="184" width="48" height="48" rx="8"/>
                    <rect x="232" y="184" width="48" height="48" rx="8"/>
                    <rect x="296" y="184" width="48" height="48" rx="8"/>
                    <rect x="360" y="184" width="48" height="48" rx="8"/>
                    <rect x="424" y="184" width="48" height="48" rx="8"/>
                    <rect x="168" y="248" width="48" height="48" rx="8"/>
                    <rect x="232" y="248" width="48" height="48" rx="8"/>
                    <rect x="296" y="248" width="48" height="48" rx="8"/>
                    <rect x="424" y="248" width="48" height="48" rx="8"/>
                    <rect x="168" y="312" width="48" height="48" rx="8"/>
                    <rect x="232" y="312" width="48" height="48" rx="8"/>
                    <rect x="296" y="312" width="48" height="48" rx="8"/>
                    <rect x="360" y="312" width="48" height="48" rx="8"/>
                    <rect x="424" y="312" width="48" height="48" rx="8"/>
                </g>
                <path className="stroke-ill-ink" d="M224 32v56M416 32v56" strokeWidth="20" strokeLinecap="round"/>
                <circle className="fill-white stroke-ill-red" cx="384" cy="280" r="80" strokeWidth="18"/>
                <path className="fill-ill-red" transform="translate(384 272) scale(1.3)" d="M0 40L-36 4A22 22 0 0 1 0-24A22 22 0 0 1 36 4z"/>
            </g>
        </>
    ),

    // Gifts for a cat or a cat lover: a black cat sitting in the opened gift box.
    cat: (
        <>
            <path className="fill-none stroke-ill-ink" d="M448 320C584 320 568 216 544 184S544 96 576 88" strokeWidth="32" strokeLinecap="round"/>
            <path className="fill-ill-ink" d="M184 200V40a8 8 0 0 1 14-6l70 62h104l70-62a8 8 0 0 1 14 6v160a80 80 0 0 1-32 64v32H216v-32a80 80 0 0 1-32-64z"/>
            <g className="fill-ill-orange">
                <ellipse cx="260" cy="160" rx="32" ry="34"/>
                <ellipse cx="380" cy="160" rx="32" ry="34"/>
            </g>
            <g className="fill-ill-ink">
                <ellipse cx="260" cy="160" rx="10" ry="26"/>
                <ellipse cx="380" cy="160" rx="10" ry="26"/>
            </g>
            <path className="fill-ill-red" d="M300 196h40l-20 22z"/>
            <path className="fill-none stroke-ill-peach" d="M296 228a12 12 0 0 0 24 0a12 12 0 0 0 24 0" strokeWidth="8" strokeLinecap="round"/>
            <path className="fill-ill-red-dark" d="M144 280H56l40-64h88zM496 280h88l-40-64h-88z"/>
            <path className="fill-ill-red" d="M144 280h352v144a16 16 0 0 1-16 16H160a16 16 0 0 1-16-16z"/>
            <path className="fill-ill-orange" d="M288 280h64v160h-64z"/>
            <rect className="fill-ill-ink" x="192" y="248" width="72" height="72" rx="32"/>
            <rect className="fill-ill-ink" x="376" y="248" width="72" height="72" rx="32"/>
        </>
    ),

    // Gifts for your partner: a couple inside a big heart, holding a present together.
    partner: <Partner />,

    // Gifts for mum: a mother with her arm around her child, who holds out a tulip.
    mum: (
        <>
            <path className="fill-ill-skin-dark" d="M152 312V144a104 104 0 0 1 208 0v168z"/>
            <path className="fill-ill-red" d="M120 440V336a72 72 0 0 1 72-72h144a72 72 0 0 1 72 72V440z"/>
            <rect className="fill-ill-peach" x="228" y="200" width="64" height="88" rx="24"/>
            <path className="fill-ill-peach" d="M184 124h144v60a72 72 0 0 1-144 0z"/>
            <path className="fill-ill-skin-dark" d="M184 152v-32a72 72 0 0 1 144 0v32a96 96 0 0 1-88-56a72 72 0 0 1-56 56z"/>
            <path className="fill-none stroke-ill-ink" d="M212.1 168a10.8 10.8 0 0 1 21.6 0M278.3 168a10.8 10.8 0 0 1 21.6 0" strokeWidth="10.8" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M231.5 194.2a24.5 24.5 0 0 0 49 0" strokeWidth="10.8" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-orange" d="M348 420V336a48 48 0 0 1 48-48h24a48 48 0 0 1 48 48V420z"/>
            <path className="fill-ill-peach" d="M346 184h108v62a54 54 0 0 1-108 0z"/>
            <path className="fill-ill-ink" d="M346 224v-32a54 54 0 0 1 108 0v8h-60a48 48 0 0 1-48 24z"/>
            <circle className="fill-ill-ink" cx="375.2" cy="228" r="8.1"/>
            <circle className="fill-ill-ink" cx="424.8" cy="228" r="8.1"/>
            <path className="fill-none stroke-ill-ink" d="M381.6 250.7a18.4 18.4 0 0 0 36.7 0" strokeWidth="8.1" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-teal" d="M536 336V200" strokeWidth="14" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" d="M496 120l20 16 20-24 20 24 20-16v48a40 40 0 0 1-80 0z"/>
            <path className="fill-none stroke-ill-orange" d="M448 336l88-40" strokeWidth="40" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="536" cy="292" r="24"/>
            <path className="fill-none stroke-ill-red-dark" d="M168 336v40a40 40 0 0 0 40 40h244" strokeWidth="48" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="468" cy="416" r="28"/>
        </>
    ),

    // Gifts for dad: a bearded father carries his cheering child on his shoulders.
    dad: (
        <>
            <path className="fill-none stroke-ill-red" d="M288 160l-88-72M352 160l88-72" strokeWidth="36" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="196" cy="84" r="22"/>
            <circle className="fill-ill-peach" cx="444" cy="84" r="22"/>
            <path className="fill-ill-red" d="M260 232V176a40 40 0 0 1 40-40h40a40 40 0 0 1 40 40V232z"/>
            <path className="fill-ill-peach" d="M268 76h104v32a52 52 0 0 1-104 0z"/>
            <path className="fill-ill-skin-dark" d="M268 92V72a48 48 0 0 1 48-48h16a40 40 0 0 1 40 40v28l-24-16h-56z"/>
            <circle className="fill-ill-ink" cx="296.1" cy="104" r="7.8"/>
            <circle className="fill-ill-ink" cx="343.9" cy="104" r="7.8"/>
            <path className="fill-none stroke-ill-ink" d="M302.3 125.8a17.7 17.7 0 0 0 35.4 0" strokeWidth="7.8" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-orange" d="M152 440V400a72 72 0 0 1 72-72h192a72 72 0 0 1 72 72V440z"/>
            <path className="fill-ill-skin-dark" d="M248 288v-32a56 56 0 0 1 56-56h32a56 56 0 0 1 56 56v32z"/>
            <path className="fill-ill-peach" d="M248 244h144v68a72 72 0 0 1-144 0z"/>
            <path className="fill-ill-skin-dark" d="M248 288h20a24 24 0 0 0 24 24h56a24 24 0 0 0 24-24h20v24a72 72 0 0 1-144 0z"/>
            <circle className="fill-ill-ink" cx="289" cy="274" r="11"/>
            <circle className="fill-ill-ink" cx="351" cy="274" r="11"/>
            <path className="fill-none stroke-ill-peach" d="M303 338a17 17 0 0 0 34 0" strokeWidth="11" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-red" d="M272 212c-40 8-44 40-44 168M368 212c40 8 44 40 44 168" strokeWidth="40" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-ink" x="200" y="384" width="48" height="36" rx="16"/>
            <rect className="fill-ill-ink" x="392" y="384" width="48" height="36" rx="16"/>
            <circle className="fill-ill-peach" cx="228" cy="352" r="28"/>
            <circle className="fill-ill-peach" cx="412" cy="352" r="28"/>
        </>
    ),

    // Gifts for a child: a little girl with hair buns hugs her teddy bear.
    child: (
        <>
            <circle className="fill-ill-ink" cx="196" cy="96" r="44"/>
            <circle className="fill-ill-ink" cx="444" cy="96" r="44"/>
            <path className="fill-ill-red" d="M200 440V280a64 64 0 0 1 64-64h112a64 64 0 0 1 64 64V440z"/>
            <rect className="fill-ill-peach" x="260" y="68" width="120" height="48"/>
            <path className="fill-ill-peach" d="M236 108h168v40a84 84 0 0 1-168 0z"/>
            <path className="fill-ill-ink" d="M236 128v-24a72 72 0 0 1 72-72h24a72 72 0 0 1 72 72v24a120 120 0 0 1-84-48a120 120 0 0 1-84 48z"/>
            <circle className="fill-ill-ink" cx="283.2" cy="144" r="12"/>
            <circle className="fill-ill-ink" cx="356.8" cy="144" r="12"/>
            <path className="fill-none stroke-ill-ink" d="M292.8 177.6a27.2 27.2 0 0 0 54.4 0" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-skin" cx="264" cy="272" r="28"/>
            <circle className="fill-ill-skin" cx="376" cy="272" r="28"/>
            <rect className="fill-ill-skin" x="248" y="264" width="144" height="112" rx="56"/>
            <rect className="fill-ill-skin" x="240" y="352" width="160" height="88" rx="40"/>
            <rect className="fill-ill-peach" x="288" y="312" width="64" height="48" rx="24"/>
            <circle className="fill-ill-ink" cx="292" cy="304" r="10"/>
            <circle className="fill-ill-ink" cx="348" cy="304" r="10"/>
            <rect className="fill-ill-ink" x="308" y="316" width="24" height="16" rx="8"/>
            <circle className="fill-ill-skin" cx="252" cy="412" r="28"/>
            <circle className="fill-ill-skin" cx="388" cy="412" r="28"/>
            <path className="fill-none stroke-ill-red-dark" d="M228 312l-6 72 50 20M412 312l6 72-50 20" strokeWidth="40" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="280" cy="404" r="24"/>
            <circle className="fill-ill-peach" cx="360" cy="404" r="24"/>
        </>
    ),

    // Gifts for a newborn and the new parents: a baby with a dummy sits up in a pram.
    baby: (
        <>
            <path className="fill-none stroke-ill-ink" d="M472 232l56-72h32" strokeWidth="20" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="392" cy="168" r="64"/>
            <path className="fill-none stroke-ill-ink" d="M392 104a18 18 0 1 0-18-18" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-ink" cx="372" cy="160" r="10"/>
            <circle className="fill-ill-ink" cx="420" cy="160" r="10"/>
            <rect className="fill-ill-teal" x="376" y="180" width="40" height="28" rx="14"/>
            <path className="fill-none stroke-ill-teal" d="M388 208a10 10 0 0 0 20 0" strokeWidth="8" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" d="M136 216a176 176 0 0 1 176-176v176z"/>
            <path className="fill-ill-red-dark" d="M312 40a176 176 0 0 0-88 23.6L312 216z"/>
            <path className="fill-ill-orange" d="M136 216h368v24a120 120 0 0 1-120 120H256a120 120 0 0 1-120-120z"/>
            <path className="fill-white" d="M320 328l-42.4 -42.4a30 30 0 1 1 42.4 -42.4a30 30 0 1 1 42.4 42.4z"/>
            <circle className="fill-ill-ink" cx="224" cy="392" r="48"/>
            <circle className="fill-ill-peach" cx="224" cy="392" r="18"/>
            <circle className="fill-ill-ink" cx="416" cy="392" r="48"/>
            <circle className="fill-ill-peach" cx="416" cy="392" r="18"/>
        </>
    ),

    // Gifts for grandparents: a white-haired couple on a big red sofa hold a present together.
    grandparents: (
        <>
            <rect className="fill-ill-ink" x="136" y="400" width="32" height="40" rx="8"/>
            <rect className="fill-ill-ink" x="472" y="400" width="32" height="40" rx="8"/>
            <rect className="fill-ill-red" x="112" y="40" width="416" height="376" rx="56"/>
            <path className="fill-ill-orange" d="M152 400V288a48 48 0 0 1 48-48h64a48 48 0 0 1 48 48V400z"/>
            <path className="fill-ill-ink" d="M328 400V288a48 48 0 0 1 48-48h64a48 48 0 0 1 48 48V400z"/>
            <circle className="fill-white" cx="232" cy="88" r="28"/>
            <rect className="fill-white" x="168" y="104" width="128" height="112" rx="56"/>
            <path className="fill-ill-peach" d="M178 144h108v50a54 54 0 0 1-108 0z"/>
            <path className="fill-white" d="M178 164v-12a54 40 0 0 1 108 0v12a80 60 0 0 1-54-28a80 60 0 0 1-54 28z"/>
            <circle className="fill-white" cx="208" cy="184" r="18"/>
            <circle className="fill-white" cx="256" cy="184" r="18"/>
            <path className="fill-none stroke-ill-ink" d="M190 184a18 18 0 1 0 36 0a18 18 0 1 0-36 0M238 184a18 18 0 1 0 36 0a18 18 0 1 0-36 0M226 184h12" strokeWidth="7" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-ink" cx="208" cy="184" r="6"/>
            <circle className="fill-ill-ink" cx="256" cy="184" r="6"/>
            <path className="fill-none stroke-ill-ink" d="M218 220a14 14 0 0 0 28 0" strokeWidth="8" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-white" x="340" y="136" width="136" height="64" rx="28"/>
            <path className="fill-ill-skin" d="M352 144a56 56 0 0 1 112 0v56a56 56 0 0 1-112 0z"/>
            <circle className="fill-ill-ink" cx="384" cy="172" r="9"/>
            <circle className="fill-ill-ink" cx="432" cy="172" r="9"/>
            <path className="fill-white" d="M408 192c24-8 40 4 40 20c-16 4-32 4-40-4c-8 8-24 8-40 4c0-16 16-28 40-20z"/>
            <path className="fill-none stroke-ill-ink" d="M396 228a13 13 0 0 0 24 0" strokeWidth="8" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-red-dark" x="64" y="248" width="80" height="168" rx="32"/>
            <rect className="fill-ill-red-dark" x="496" y="248" width="80" height="168" rx="32"/>
            <rect className="fill-ill-red-dark" x="112" y="376" width="416" height="40"/>
            <path className="fill-none stroke-white" d="M320 312h-20a20 20 0 1 1 20-20zh20a20 20 0 1 0-20-20z" strokeWidth="10" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-red" x="276" y="332" width="88" height="68" rx="8"/>
            <rect className="fill-ill-red" x="264" y="312" width="112" height="28" rx="8"/>
            <rect className="fill-white" x="311" y="312" width="18" height="88"/>
            <circle className="fill-ill-peach" cx="268" cy="360" r="20"/>
            <circle className="fill-ill-skin" cx="372" cy="360" r="20"/>
        </>
    ),

    // Gifts for a brother or sister: a girl with her arm around her little brother, in matching striped jumpers.
    siblings: (
        <>
            <g transform="translate(40 0)">
                <path className="fill-ill-skin-dark" d="M160 128c-64-24-96 16-88 88c40 0 88-24 104-56z"/>
                <path className="fill-ill-skin-dark" d="M144 232V120a80 80 0 0 1 160 0v112z"/>
                <path className="fill-ill-red" d="M132 440V320a56 56 0 0 1 56-56h72a56 56 0 0 1 56 56V440z"/>
                <rect className="fill-ill-orange" x="132" y="328" width="184" height="28"/>
                <rect className="fill-ill-orange" x="132" y="384" width="184" height="28"/>
                <rect className="fill-ill-peach" x="196" y="208" width="56" height="76" rx="24"/>
                <path className="fill-ill-peach" d="M156 112h136v56a68 68 0 0 1-136 0z"/>
                <path className="fill-ill-skin-dark" d="M156 144v-28a68 68 0 0 1 136 0v28a110 90 0 0 1-84-48a64 64 0 0 1-52 48z"/>
                <circle className="fill-ill-ink" cx="192.7" cy="152" r="10.2"/>
                <circle className="fill-ill-ink" cx="255.3" cy="152" r="10.2"/>
                <path className="fill-none stroke-ill-ink" d="M200.9 180.6a23.1 23.1 0 0 0 46.2 0" strokeWidth="10.2" strokeLinecap="round" strokeLinejoin="round"/>
                <circle className="fill-ill-orange" cx="152" cy="124" r="20"/>
                <g transform="translate(-20 0)">
                    <path className="fill-ill-orange" d="M336 440V368a56 56 0 0 1 56-56h64a56 56 0 0 1 56 56V440z"/>
                    <rect className="fill-ill-red" x="336" y="384" width="176" height="28"/>
                    <rect className="fill-ill-peach" x="396" y="256" width="56" height="76" rx="24"/>
                    <path className="fill-ill-peach" d="M358 168h132v54a66 66 0 0 1-132 0z"/>
                    <path className="fill-ill-skin-dark" d="M358 196v-20a64 64 0 0 1 64-64c16 0 24-8 28-20c16 8 16 20 12 28a62 62 0 0 1 28 52v24l-28-20h-68a36 28 0 0 0-36 20z"/>
                    <path className="fill-none stroke-ill-ink" d="M383.7 208a9.9 9.9 0 0 1 19.8 0M444.5 208a9.9 9.9 0 0 1 19.8 0" strokeWidth="9.9" strokeLinecap="round" strokeLinejoin="round"/>
                    <path className="fill-none stroke-ill-ink" d="M401.6 231.7a22.4 22.4 0 0 0 44.9 0" strokeWidth="9.9" strokeLinecap="round" strokeLinejoin="round"/>
                </g>
                <path className="fill-none stroke-ill-red-dark" d="M284 344c48 0 96 0 156-8" strokeWidth="44" strokeLinecap="round" strokeLinejoin="round"/>
                <circle className="fill-ill-peach" cx="464" cy="332" r="27"/>
            </g>
        </>
    ),

    // Gifts for a friend: two friends give each other a high five.
    friend: (
        <>
            <path className="fill-ill-red" d="M64 440V328a64 64 0 0 1 64-64h80a64 64 0 0 1 64 64V440z"/>
            <rect className="fill-ill-peach" x="140" y="216" width="56" height="72" rx="24"/>
            <path className="fill-ill-ink" d="M104 256V136a64 64 0 0 1 128 0v120z"/>
            <path className="fill-ill-peach" d="M112 162h112v38a56 56 0 0 1-112 0z"/>
            <path className="fill-ill-ink" d="M112 160v-24a56 56 0 0 1 112 0v24a80 70 0 0 1-80-40a40 40 0 0 1-32 40z"/>
            <path className="fill-none stroke-ill-ink" d="M133.8 184a8.4 8.4 0 0 1 16.8 0M185.4 184a8.4 8.4 0 0 1 16.8 0" strokeWidth="8.4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M149 203.5a19 19 0 0 0 38.1 0" strokeWidth="8.4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-orange" d="M368 440V328a64 64 0 0 1 64-64h80a64 64 0 0 1 64 64V440z"/>
            <rect className="fill-ill-skin-dark" x="444" y="216" width="56" height="72" rx="24"/>
            <circle className="fill-ill-ink" cx="424" cy="136" r="30"/>
            <circle className="fill-ill-ink" cx="440" cy="104" r="30"/>
            <circle className="fill-ill-ink" cx="472" cy="92" r="30"/>
            <circle className="fill-ill-ink" cx="504" cy="104" r="30"/>
            <circle className="fill-ill-ink" cx="520" cy="136" r="30"/>
            <rect className="fill-ill-ink" x="424" y="96" width="96" height="40"/>
            <path className="fill-ill-skin-dark" d="M416 128h112v72a56 56 0 0 1-112 0z"/>
            <path className="fill-none stroke-ill-peach" d="M437.8 180a8.4 8.4 0 0 1 16.8 0M489.4 180a8.4 8.4 0 0 1 16.8 0" strokeWidth="8.4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-peach" d="M453 199.5a19 19 0 0 0 38.1 0" strokeWidth="8.4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-peach" d="M236 344l56-216" strokeWidth="34" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-skin-dark" d="M404 344l-56-216" strokeWidth="34" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-red-dark" d="M228 344l40-144" strokeWidth="52" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-orange" d="M412 344l-40-144" strokeWidth="52" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-peach" x="266" y="88" width="54" height="56" rx="16"/>
            <rect className="fill-ill-peach" x="266" y="60" width="20" height="60" rx="10"/>
            <rect className="fill-ill-peach" x="283" y="44" width="20" height="70" rx="10"/>
            <rect className="fill-ill-peach" x="300" y="36" width="20" height="90" rx="10"/>
            <rect className="fill-ill-skin-dark" x="320" y="88" width="54" height="56" rx="16"/>
            <rect className="fill-ill-skin-dark" x="354" y="60" width="20" height="60" rx="10"/>
            <rect className="fill-ill-skin-dark" x="337" y="44" width="20" height="70" rx="10"/>
            <rect className="fill-ill-skin-dark" x="320" y="36" width="20" height="90" rx="10"/>
            <path className="fill-none stroke-ill-peach" d="M276 128l-32-28" strokeWidth="22" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-skin-dark" d="M364 128l32-28" strokeWidth="22" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),

    // A gift for a colleague: at a desk with a laptop, a woman with a work badge gives a coworker a present.
    colleague: (
        <>
            <path className="fill-ill-orange" d="M88 384V296a56 56 0 0 1 56-56h80a56 56 0 0 1 56 56V384z"/>
            <rect className="fill-ill-skin" x="156" y="184" width="56" height="80" rx="24"/>
            <path className="fill-ill-skin" d="M124 104h120v68a60 60 0 0 1-120 0z"/>
            <path className="fill-ill-ink" d="M124 144V96a56 56 0 0 1 56-56h8a56 56 0 0 1 56 56v48a60 60 0 0 1-60-32a60 60 0 0 1-60 32z"/>
            <circle className="fill-ill-ink" cx="156.4" cy="152" r="9"/>
            <circle className="fill-ill-ink" cx="211.6" cy="152" r="9"/>
            <path className="fill-none stroke-ill-ink" d="M163.6 177.2a20.4 20.4 0 0 0 40.8 0" strokeWidth="9" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-skin-dark" d="M392 272V120a64 64 0 0 1 128 0v152z"/>
            <path className="fill-ill-ink" d="M356 388V296a56 56 0 0 1 56-56h88a56 56 0 0 1 56 56V388z"/>
            <rect className="fill-ill-peach" x="428" y="184" width="56" height="80" rx="24"/>
            <path className="fill-ill-peach" d="M400 122h112v54a56 56 0 0 1-112 0z"/>
            <path className="fill-ill-skin-dark" d="M400 144v-24a56 56 0 0 1 112 0v24a80 70 0 0 1-80-40a40 40 0 0 1-32 40z"/>
            <path className="fill-none stroke-ill-ink" d="M421.8 164a8.4 8.4 0 0 1 16.8 0M473.4 164a8.4 8.4 0 0 1 16.8 0" strokeWidth="8.4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M437 183.5a19 19 0 0 0 38.1 0" strokeWidth="8.4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-red" d="M436 244l40 52l40-52" strokeWidth="10" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-white" x="452" y="288" width="48" height="64" rx="8"/>
            <rect className="fill-ill-red" x="464" y="300" width="24" height="24" rx="4"/>
            <rect className="fill-ill-ink" x="80" y="288" width="152" height="104" rx="12"/>
            <circle className="fill-white" cx="156" cy="340" r="14"/>
            <path className="fill-none stroke-ill-orange" d="M328 264h-30a30 30 0 1 1 30-30zh30a30 30 0 1 0-30-30z" strokeWidth="16" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-red" x="268" y="294" width="120" height="94" rx="8"/>
            <rect className="fill-ill-red" x="256" y="264" width="144" height="38" rx="8"/>
            <rect className="fill-ill-orange" x="316.5" y="264" width="23" height="124"/>
            <circle className="fill-ill-skin" cx="260" cy="336" r="22"/>
            <circle className="fill-ill-peach" cx="400" cy="336" r="24"/>
            <rect className="fill-ill-ink" x="64" y="384" width="512" height="28" rx="8"/>
            <rect className="fill-ill-ink" x="104" y="408" width="28" height="32"/>
            <rect className="fill-ill-ink" x="508" y="408" width="28" height="32"/>
        </>
    ),

    // What to bring your host: a guest arrives with a bottle with a bow while the host waves in the open doorway.
    host: (
        <>
            <rect className="fill-ill-ink" x="144" y="24" width="224" height="416" rx="8"/>
            <rect className="fill-ill-peach" x="168" y="48" width="176" height="392"/>
            <path className="fill-ill-red" d="M168 48L64 16v424h104z"/>
            <circle className="fill-ill-orange" cx="144" cy="248" r="12"/>
            <path className="fill-ill-orange" d="M204 440V296a48 48 0 0 1 48-48h40a48 48 0 0 1 48 48V440z"/>
            <rect className="fill-ill-skin" x="252" y="192" width="40" height="72" rx="16"/>
            <path className="fill-ill-skin" d="M220 112h104v64a52 52 0 0 1-104 0z"/>
            <path className="fill-ill-ink" d="M220 148v-32a52 52 0 0 1 104 0v32a70 60 0 0 1-52-30a70 60 0 0 1-52 30z"/>
            <path className="fill-none stroke-ill-ink" d="M240.3 160a7.8 7.8 0 0 1 15.6 0M288.1 160a7.8 7.8 0 0 1 15.6 0" strokeWidth="7.8" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M254.3 177.8a17.7 17.7 0 0 0 35.4 0" strokeWidth="7.8" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-orange" d="M224 312l-24-96" strokeWidth="36" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-skin" cx="196" cy="188" r="24"/>
            <path className="fill-ill-red" d="M428 440V288a56 56 0 0 1 56-56h40a56 56 0 0 1 56 56V440z"/>
            <rect className="fill-ill-peach" x="480" y="176" width="48" height="80" rx="20"/>
            <path className="fill-ill-peach" d="M446 96h116v58a58 58 0 0 1-116 0z"/>
            <path className="fill-ill-skin-dark" d="M446 128v-28a56 56 0 0 1 56-56h20a40 40 0 0 1 40 40v44l-20-20h-60a40 28 0 0 0-36 20z"/>
            <path className="fill-none stroke-ill-ink" d="M468.6 144a8.7 8.7 0 0 1 17.4 0M522 144a8.7 8.7 0 0 1 17.4 0" strokeWidth="8.7" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M484.3 164.4a19.7 19.7 0 0 0 39.4 0" strokeWidth="8.7" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-ink" x="380" y="144" width="32" height="80" rx="6"/>
            <path className="fill-ill-teal" d="M380 208h32c0 40 24 40 24 72v112a8 8 0 0 1-8 8h-64a8 8 0 0 1-8-8V280c0-32 24-32 24-72z"/>
            <rect className="fill-ill-peach" x="372" y="300" width="48" height="60" rx="4"/>
            <path className="fill-none stroke-ill-orange" d="M396 232h-24a24 24 0 1 1 24-24zh24a24 24 0 1 0-24-24z" strokeWidth="13" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-red-dark" d="M520 328l-68 32" strokeWidth="48" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="440" cy="364" r="26"/>
        </>
    ),

    // Gifts for a teacher: a teacher in front of the blackboard holds up an apple.
    teacher: (
        <>
            <rect className="fill-ill-orange" x="64" y="32" width="512" height="288" rx="16"/>
            <rect className="fill-ill-ink" x="88" y="56" width="464" height="240"/>
            <path className="fill-none stroke-white" d="M128 176l44-72 44 72z" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-white" d="M148 236a24 24 0 1 0 48 0a24 24 0 1 0-48 0" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" d="M192 440V336a72 72 0 0 1 72-72h112a72 72 0 0 1 72 72V440z"/>
            <circle className="fill-ill-skin-dark" cx="320" cy="72" r="36"/>
            <rect className="fill-ill-skin-dark" x="248" y="88" width="144" height="144" rx="72"/>
            <rect className="fill-ill-peach" x="288" y="208" width="64" height="80" rx="24"/>
            <path className="fill-ill-peach" d="M260 148h120v52a60 60 0 0 1-120 0z"/>
            <path className="fill-ill-skin-dark" d="M260 168v-24a60 50 0 0 1 120 0v24a80 60 0 0 1-60-36a80 60 0 0 1-60 36z"/>
            <circle className="fill-ill-ink" cx="292.4" cy="180" r="9"/>
            <circle className="fill-ill-ink" cx="347.6" cy="180" r="9"/>
            <path className="fill-none stroke-ill-ink" d="M299.6 205.2a20.4 20.4 0 0 0 40.8 0" strokeWidth="9" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-red-dark" d="M412 344l44-56" strokeWidth="44" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="464" cy="268" r="26"/>
            <circle className="fill-ill-red" cx="464" cy="216" r="44"/>
            <path className="fill-none stroke-ill-teal" d="M464 172c0-16 8-24 16-28" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),

    // Gifts for someone who works from home: a person at a laptop with a mug, inside a house.
    home_office: (
        <>
            <path className="fill-ill-red" d="M320 24L56 216a16 16 0 0 0 10 28h38v180a16 16 0 0 0 16 16h400a16 16 0 0 0 16-16V244h38a16 16 0 0 0 10-28z"/>
            <path className="fill-ill-peach" d="M320 88L136 222v186h368V222z"/>
            <path className="fill-ill-orange" d="M216 392V336a56 56 0 0 1 56-56h96a56 56 0 0 1 56 56V392z"/>
            <rect className="fill-ill-skin-dark" x="292" y="232" width="56" height="72" rx="20"/>
            <path className="fill-ill-skin-dark" d="M264 160h112v64a56 56 0 0 1-112 0z"/>
            <path className="fill-ill-ink" d="M264 192v-20a48 48 0 0 1 48-48h16a48 48 0 0 1 48 48v20a70 60 0 0 1-56-32a70 60 0 0 1-56 32z"/>
            <circle className="fill-ill-peach" cx="294.2" cy="204" r="8.4"/>
            <circle className="fill-ill-peach" cx="345.8" cy="204" r="8.4"/>
            <path className="fill-none stroke-ill-peach" d="M301 227.5a19 19 0 0 0 38.1 0" strokeWidth="8.4" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-ink" x="232" y="304" width="176" height="96" rx="12"/>
            <circle className="fill-white" cx="320" cy="348" r="14"/>
            <path className="fill-none stroke-ill-red" d="M424 352h-6a10 10 0 0 0 0 24h6" strokeWidth="10" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-red" x="424" y="336" width="48" height="56" rx="8"/>
            <rect className="fill-ill-ink" x="136" y="392" width="368" height="24"/>
        </>
    ),

    // Gifts for someone who loves building with bricks: a person behind a brick wall holds up the next brick.
    building_blocks: (
        <>
            <path className="fill-ill-ink" d="M152 340V288a56 56 0 0 1 56-56h80a56 56 0 0 1 56 56V340z"/>
            <rect className="fill-ill-peach" x="220" y="176" width="56" height="80" rx="24"/>
            <path className="fill-ill-peach" d="M184 96h128v68a64 64 0 0 1-128 0z"/>
            <path className="fill-ill-orange" d="M184 136V88a56 56 0 0 1 56-56h24a48 48 0 0 1 48 48v56l-32-32h-64z"/>
            <circle className="fill-ill-ink" cx="218.6" cy="146" r="9.6"/>
            <circle className="fill-ill-ink" cx="277.4" cy="146" r="9.6"/>
            <path className="fill-none stroke-ill-ink" d="M226.2 172.9a21.8 21.8 0 0 0 43.5 0" strokeWidth="9.6" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M320 288l104-88" strokeWidth="48" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-orange" x="412" y="96" width="24" height="24" rx="4"/>
            <rect className="fill-ill-orange" x="460" y="96" width="24" height="24" rx="4"/>
            <rect className="fill-ill-orange" x="508" y="96" width="24" height="24" rx="4"/>
            <rect className="fill-ill-orange" x="400" y="112" width="144" height="72" rx="4"/>
            <circle className="fill-ill-peach" cx="428" cy="188" r="28"/>
            <rect className="fill-ill-red" x="380" y="272" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red" x="428" y="272" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red" x="476" y="272" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red" x="368" y="288" width="144" height="72" rx="4"/>
            <rect className="fill-ill-orange" x="140" y="272" width="24" height="24" rx="4"/>
            <rect className="fill-ill-orange" x="188" y="272" width="24" height="24" rx="4"/>
            <rect className="fill-ill-orange" x="128" y="288" width="96" height="72" rx="4"/>
            <rect className="fill-ill-red-dark" x="236" y="272" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red-dark" x="284" y="272" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red-dark" x="332" y="272" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red-dark" x="224" y="288" width="144" height="72" rx="4"/>
            <rect className="fill-ill-red" x="140" y="344" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red" x="188" y="344" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red" x="236" y="344" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red" x="284" y="344" width="24" height="24" rx="4"/>
            <rect className="fill-ill-red" x="128" y="360" width="192" height="72" rx="4"/>
            <rect className="fill-ill-orange" x="332" y="344" width="24" height="24" rx="4"/>
            <rect className="fill-ill-orange" x="380" y="344" width="24" height="24" rx="4"/>
            <rect className="fill-ill-orange" x="428" y="344" width="24" height="24" rx="4"/>
            <rect className="fill-ill-orange" x="476" y="344" width="24" height="24" rx="4"/>
            <rect className="fill-ill-orange" x="320" y="360" width="192" height="72" rx="4"/>
        </>
    ),

    // Gifts for someone who makes things: a ball of wool becoming a knitted hat.
    crafts: (
        <>
            <path className="fill-none stroke-ill-ink" d="M112 56l176 200M328 40L152 256" strokeWidth="16" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-red" cx="108" cy="52" r="20"/>
            <circle className="fill-ill-red" cx="332" cy="36" r="20"/>
            <circle className="fill-ill-orange" cx="216" cy="280" r="128"/>
            <path className="fill-none stroke-ill-red-dark" d="M120 256c40-56 112-72 176-40M112 304c56-64 136-72 208-24M144 360c40-56 104-64 160-24" strokeWidth="14" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-orange" d="M256 404c56 32 144 32 176-20" strokeWidth="16" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-orange" cx="464" cy="112" r="36"/>
            <path className="fill-ill-red" d="M368 336V240a96 96 0 0 1 192 0v96z"/>
            <path className="fill-white" d="M464 304l-42.4 -42.4a30 30 0 1 1 42.4 -42.4a30 30 0 1 1 42.4 42.4z"/>
            <rect className="fill-ill-red-dark" x="352" y="320" width="224" height="80" rx="16"/>
            <path className="fill-none stroke-ill-orange" d="M392 340v40M428 340v40M464 340v40M500 340v40M536 340v40" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),

    // Gifts for a student: a young person with a big backpack carries a stack of books.
    student: (
        <>
            <path className="fill-none stroke-ill-red-dark" d="M196 168v-12a28 28 0 0 1 56 0v12" strokeWidth="18" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-orange" x="112" y="160" width="232" height="272" rx="64"/>
            <rect className="fill-ill-red-dark" x="88" y="288" width="56" height="112" rx="20"/>
            <rect className="fill-ill-red-dark" x="152" y="288" width="112" height="112" rx="20"/>
            <path className="fill-none stroke-ill-red-dark" d="M160 232h112" strokeWidth="16" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" d="M248 440V312a64 64 0 0 1 64-64h112a64 64 0 0 1 64 64V440z"/>
            <rect className="fill-ill-skin-dark" x="336" y="184" width="64" height="88" rx="24"/>
            <path className="fill-ill-skin-dark" d="M296 80h144v76a72 72 0 0 1-144 0z"/>
            <path className="fill-ill-ink" d="M296 124V88a56 56 0 0 1 56-56h48a40 40 0 0 1 40 40v52h-20l-24-24h-76l-24 24z"/>
            <circle className="fill-ill-peach" cx="334.9" cy="140" r="10.8"/>
            <circle className="fill-ill-peach" cx="401.1" cy="140" r="10.8"/>
            <path className="fill-none stroke-ill-peach" d="M343.5 170.2a24.5 24.5 0 0 0 49 0" strokeWidth="10.8" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-red-dark" d="M462 312l16 72" strokeWidth="48" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-ink" x="280" y="272" width="176" height="48" rx="8"/>
            <rect className="fill-ill-peach" x="308" y="284" width="136" height="24"/>
            <rect className="fill-ill-orange" x="272" y="320" width="200" height="56" rx="8"/>
            <rect className="fill-ill-peach" x="300" y="332" width="160" height="32"/>
            <rect className="fill-ill-ink" x="264" y="376" width="216" height="56" rx="8"/>
            <rect className="fill-ill-peach" x="292" y="388" width="176" height="32"/>
            <circle className="fill-ill-skin-dark" cx="272" cy="392" r="28"/>
            <circle className="fill-ill-skin-dark" cx="476" cy="392" r="28"/>
        </>
    ),

    // A gift for someone who has just graduated: a person in cap and gown holds up a diploma.
    graduation: (
        <>
            <path className="fill-ill-ink" d="M152 440V336a80 80 0 0 1 80-80h144a80 80 0 0 1 80 80V440z"/>
            <path className="fill-ill-red" d="M240 256h32l32 64 32-64h32l-40 184h-48z"/>
            <rect className="fill-ill-skin" x="272" y="192" width="64" height="80" rx="24"/>
            <path className="fill-ill-skin" d="M236 112h136v68a68 68 0 0 1-136 0z"/>
            <circle className="fill-ill-ink" cx="272.7" cy="164" r="10.2"/>
            <circle className="fill-ill-ink" cx="335.3" cy="164" r="10.2"/>
            <path className="fill-none stroke-ill-ink" d="M280.9 192.6a23.1 23.1 0 0 0 46.2 0" strokeWidth="10.2" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-ink" d="M232 80h144v48a160 80 0 0 1-144 0z"/>
            <path className="fill-ill-ink" d="M304 24l168 56-168 56L136 80z"/>
            <path className="fill-none stroke-ill-orange" d="M304 80l-120 32v72" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-orange" x="168" y="176" width="32" height="48" rx="8"/>
            <path className="fill-none stroke-ill-ink" d="M424 344l48-56" strokeWidth="52" strokeLinecap="round" strokeLinejoin="round"/>
            <g transform="translate(488 232) rotate(-30)">
                <rect className="fill-ill-peach" x="-40" y="-88" width="56" height="176" rx="8"/>
                <rect className="fill-ill-orange" x="-40" y="-88" width="56" height="20" rx="8"/>
                <rect className="fill-ill-orange" x="-40" y="68" width="56" height="20" rx="8"/>
                <rect className="fill-ill-red" x="-40" y="-28" width="56" height="56"/>
            </g>
            <circle className="fill-ill-skin" cx="480" cy="264" r="28"/>
        </>
    ),

    // Smart home gifts: a house with a wireless signal, and a phone that switches on the light.
    smart_home: (
        <>
            <rect className="fill-ill-ink" x="376" y="64" width="48" height="96"/>
            <path className="fill-ill-red" d="M264 32L40 208a16 16 0 0 0 10 28h30v188a16 16 0 0 0 16 16h336a16 16 0 0 0 16-16V236h30a16 16 0 0 0 10-28z"/>
            <path className="fill-none stroke-white" d="M144 240a146 146 0 0 1 208 0M184 288a90 90 0 0 1 128 0" strokeWidth="24" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-white" cx="248" cy="336" r="24"/>
            <rect className="fill-ill-ink" x="384" y="176" width="184" height="272" rx="28"/>
            <rect className="fill-white" x="404" y="200" width="144" height="224" rx="8"/>
            <circle className="fill-ill-orange" cx="476" cy="264" r="36"/>
            <rect className="fill-ill-ink" x="460" y="292" width="32" height="28" rx="6"/>
            <rect className="fill-ill-teal" x="428" y="344" width="96" height="48" rx="24"/>
            <circle className="fill-white" cx="500" cy="368" r="16"/>
        </>
    ),

    // Sinterklaas, with his mitre, white beard and staff.
    sinterklaas: (
        <>
            <path className="fill-ill-red-dark" d="M168 216a136 128 0 0 1 272 0v176H168z"/>
            <path className="fill-ill-red" d="M88 440V400a96 96 0 0 1 96-96H424a96 96 0 0 1 96 96v40z"/>
            <path className="fill-white" d="M200 184H408V304a104 112 0 0 1-208 0z"/>
            <path className="fill-ill-peach" d="M232 184H376V256a72 32 0 0 1-144 0z"/>
            <path className="fill-white" d="M304 256c-16-20-56-16-72 16c24 16 56 16 72 0c16 16 48 16 72 0c-16-32-56-36-72-16z"/>
            <path className="fill-none stroke-ill-ink" d="M272 220v6M336 220v6M288 304a16 16 0 0 0 32 0" strokeWidth="12" strokeLinecap="round"/>
            <path className="fill-ill-red" d="M192 176C176 112 240 56 304 16C368 56 432 112 416 176z"/>
            <path className="fill-ill-orange" d="M288 28L304 16L320 28V168H288z"/>
            <rect className="fill-ill-orange" x="184" y="160" width="240" height="32" rx="8"/>
            <path className="fill-none stroke-ill-orange" d="M528 430V152a40 40 0 1 0-56 36" strokeWidth="20" strokeLinecap="round"/>
            <path className="fill-ill-red" d="M456 340h64v100h-64z"/>
            <path className="stroke-ill-red" d="M440 384L504 344" strokeWidth="56" strokeLinecap="round"/>
            <circle className="fill-ill-peach" cx="528" cy="328" r="32"/>
        </>
    ),

    // A gift card with money on it, given with a ribbon and bow.
    gift_card: (
        <>
            <g transform="rotate(8 320 232)">
                <rect className="fill-ill-ink" x="112" y="80" width="448" height="280" rx="24"/>
            </g>
            <g transform="rotate(-6 320 232)">
                <rect className="fill-ill-red" x="80" y="104" width="448" height="288" rx="24"/>
                <path className="fill-ill-orange" d="M192 104h40V392h-40z"/>
                <g className="fill-ill-peach" transform="translate(212 248) scale(1.25)">
                    <path d="M0 0L-72-36a8 8 0 0 0-12 8V28a8 8 0 0 0 12 8zM0 0L72-36a8 8 0 0 1 12 8V28a8 8 0 0 1-12 8z"/>
                    <rect x="-18" y="-20" width="36" height="40" rx="8"/>
                </g>
                <circle className="fill-white" cx="408" cy="208" r="64"/>
                <path className="fill-none stroke-ill-ink" transform="translate(412 208) scale(1.2)" d="M20-19A27 27 0 1 0 20 19M-37-8H7M-37 9H3" strokeWidth="10" strokeLinecap="round"/>
                <path className="stroke-ill-peach" d="M328 336h160" strokeWidth="20" strokeLinecap="round"/>
            </g>
        </>
    ),

    // Halloween: a carved pumpkin and sweets.
    halloween: (
        <>
            <g transform="translate(-40 0)">
                <path className="fill-ill-teal" d="M296 112C296 72 312 48 352 40l16 32c-16 8-24 16-24 40z"/>
                <g className="fill-ill-orange">
                    <ellipse cx="208" cy="264" rx="120" ry="152"/>
                    <ellipse cx="432" cy="264" rx="120" ry="152"/>
                    <ellipse cx="320" cy="264" rx="128" ry="168"/>
                </g>
                <g className="fill-ill-ink">
                    <path d="M208 240L248 168L288 240zM352 240L392 168L432 240z"/>
                    <path d="M176 288H232V312H272V288H368V312H408V288H464C448 352 392 384 320 384S192 352 176 288z"/>
                </g>
            </g>
            <g transform="translate(488 384) rotate(-16)">
                <path className="fill-ill-red" d="M0 0L-96-40V40zM0 0L96-40V40z"/>
                <circle className="fill-ill-red" r="48"/>
                <path className="fill-none stroke-ill-peach" d="M-20-24a40 40 0 0 1 40 48" strokeWidth="14" strokeLinecap="round"/>
            </g>
        </>
    ),

    // Dressing up: a child in a lion costume.
    costume: (
        <>
            <path className="fill-none stroke-ill-orange" d="M424 412C536 432 576 360 548 280" strokeWidth="24" strokeLinecap="round"/>
            <circle className="fill-ill-skin-dark" cx="544" cy="256" r="32"/>
            <circle className="fill-ill-peach" cx="176" cy="296" r="28"/>
            <circle className="fill-ill-peach" cx="464" cy="296" r="28"/>
            <path className="fill-ill-orange" d="M216 440V352a72 72 0 0 1 72-72h64a72 72 0 0 1 72 72v88z"/>
            <path className="stroke-ill-orange" d="M240 352L196 316M400 352L444 316" strokeWidth="52"/>
            <g className="fill-ill-skin-dark">
                <circle cx="320" cy="68" r="44"/>
                <circle cx="244" cy="88" r="44"/>
                <circle cx="396" cy="88" r="44"/>
                <circle cx="204" cy="160" r="44"/>
                <circle cx="436" cy="160" r="44"/>
                <circle cx="228" cy="236" r="44"/>
                <circle cx="412" cy="236" r="44"/>
                <circle cx="288" cy="272" r="40"/>
                <circle cx="352" cy="272" r="40"/>
                <circle cx="320" cy="168" r="112"/>
            </g>
            <circle className="fill-ill-orange" cx="232" cy="76" r="36"/>
            <circle className="fill-ill-orange" cx="408" cy="76" r="36"/>
            <circle className="fill-ill-peach" cx="232" cy="76" r="16"/>
            <circle className="fill-ill-peach" cx="408" cy="76" r="16"/>
            <rect className="fill-ill-orange" x="224" y="72" width="192" height="200" rx="96"/>
            <rect className="fill-ill-peach" x="248" y="104" width="144" height="152" rx="72"/>
            <path className="fill-ill-ink" d="M248 176a72 72 0 0 1 144 0c-40 0-64-16-80-36c-12 20-32 36-64 36z"/>
            <path className="fill-none stroke-ill-ink" d="M292 188v8M348 188v8M298 222a22 22 0 0 0 44 0" strokeWidth="12" strokeLinecap="round"/>
            <path className="stroke-ill-ink" d="M320 328V440" strokeWidth="12"/>
            <rect className="fill-ill-red" x="306" y="336" width="28" height="36" rx="8"/>
        </>
    ),

    // A Christmas market stall with a hot drink and gingerbread, next to a Christmas tree.
    christmas_market: (
        <>
            <path className="fill-ill-skin-dark" d="M56 152h24V432H56zM400 152h24V432H400z"/>
            <path className="fill-ill-teal" d="M176 296V280a40 40 0 0 1 40-40h48a40 40 0 0 1 40 40v16z"/>
            <rect className="fill-ill-peach" x="196" y="160" width="88" height="96" rx="44"/>
            <path className="fill-ill-red" d="M188 200a52 52 0 0 1 104 0z"/>
            <path className="fill-none stroke-ill-ink" d="M226 214v2M254 214v2M228 232a12 12 0 0 0 24 0" strokeWidth="9" strokeLinecap="round"/>
            <rect className="fill-ill-skin" x="40" y="304" width="400" height="128" rx="8"/>
            <rect className="fill-ill-ink" x="24" y="288" width="432" height="32" rx="8"/>
            <path className="fill-none stroke-ill-red" d="M148 228h8a18 18 0 0 1 0 36h-8" strokeWidth="12"/>
            <path className="fill-ill-red" d="M92 208h64v80h-64z"/>
            <path className="fill-none stroke-ill-orange" d="M124 192c0-14 12-12 12-26" strokeWidth="12" strokeLinecap="round"/>
            <path className="fill-ill-skin" transform="translate(348 238) scale(1.2)" d="M0 40L-36 4A22 22 0 0 1 0-24A22 22 0 0 1 36 4z"/>
            <path className="fill-ill-peach" transform="translate(348 238) scale(0.62)" d="M0 40L-36 4A22 22 0 0 1 0-24A22 22 0 0 1 36 4z"/>
            <path className="fill-ill-red" d="M80 40H400L456 144H24z"/>
            <path className="fill-ill-peach" d="M136 40H192L176 144H104zM288 40H344L376 144H304z"/>
            <path className="fill-ill-skin-dark" d="M508 384h32v48h-32z"/>
            <path className="fill-ill-teal" d="M524 96L576 208H552L592 296H568L616 400H432L480 296H456L496 208H472z"/>
            <path className="fill-ill-orange" d="M524 40L537 70L570 73L545 95L552 127L524 110L496 127L503 95L478 73L511 70z"/>
            <g className="fill-ill-orange">
                <circle cx="516" cy="200" r="16"/>
                <circle cx="548" cy="276" r="16"/>
                <circle cx="500" cy="344" r="16"/>
            </g>
        </>
    ),

    // A wish list on which one wish is ticked off and has become a present.
    wish_list: (
        <>
            <rect className="fill-ill-red" x="144" y="48" width="336" height="392" rx="24"/>
            <rect className="fill-white" x="168" y="88" width="288" height="328" rx="8"/>
            <rect className="fill-ill-ink" x="240" y="24" width="144" height="56" rx="16"/>
            <rect className="fill-ill-teal" x="184" y="112" width="64" height="64" rx="16"/>
            <path className="fill-none stroke-white" transform="translate(214 146) scale(0.85)" d="M-22 2l15 15 29-31" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" transform="translate(216 236) scale(0.8)" d="M0 40L-36 4A22 22 0 0 1 0-24A22 22 0 0 1 36 4z"/>
            <path className="fill-ill-red" transform="translate(216 328) scale(0.8)" d="M0 40L-36 4A22 22 0 0 1 0-24A22 22 0 0 1 36 4z"/>
            <g className="fill-ill-ink">
                <rect x="272" y="136" width="96" height="20" rx="10"/>
                <rect x="272" y="228" width="144" height="20" rx="10"/>
                <rect x="272" y="320" width="72" height="20" rx="10"/>
            </g>
            <g transform="translate(464 352) scale(1.2)">
                <path className="fill-none stroke-ill-red" d="M0-40C-16-88-64-72-48-40zM0-40C16-88 64-72 48-40z" strokeWidth="14" strokeLinejoin="round"/>
                <path className="fill-ill-orange" d="M-56-8H56V64a8 8 0 0 1-8 8H-48a8 8 0 0 1-8-8z"/>
                <rect className="fill-ill-orange" x="-68" y="-40" width="136" height="36" rx="8"/>
                <path className="fill-ill-red" d="M-12-40h24V72h-24z"/>
            </g>
        </>
    ),

    // A broken toaster is being mended instead of replaced.
    repair: (
        <>
            <path className="fill-ill-skin" d="M184 184V88a32 32 0 0 1 32-32h112a32 32 0 0 1 32 32v96z"/>
            <path className="fill-ill-peach" d="M208 184V96a16 16 0 0 1 16-16h96a16 16 0 0 1 16 16v88z"/>
            <path className="fill-ill-red" d="M80 400V232a72 72 0 0 1 72-72h240a72 72 0 0 1 72 72v168z"/>
            <rect className="fill-ill-ink" x="104" y="392" width="56" height="32" rx="8"/>
            <rect className="fill-ill-ink" x="312" y="392" width="56" height="32" rx="8"/>
            <rect className="fill-ill-ink" x="136" y="160" width="272" height="24"/>
            <g transform="rotate(-45 232 288)">
                <rect className="fill-ill-peach" x="144" y="260" width="176" height="56" rx="28"/>
                <rect className="fill-ill-peach" x="204" y="200" width="56" height="176" rx="28"/>
                <rect className="fill-ill-orange" x="204" y="260" width="56" height="56" rx="8"/>
            </g>
            <g transform="rotate(35 480 300)">
                <path className="fill-ill-ink" d="M452 432V252a68 68 0 0 1-40-62v-34a16 16 0 0 1 28-10v54h80v-54a16 16 0 0 1 28 10v34a68 68 0 0 1-40 62v180a28 28 0 0 1-56 0z"/>
            </g>
        </>
    ),

    // One person sells a second-hand lamp directly to another person for money.
    private_sale: (
        <>
            <g transform="translate(-20)">
                <path className="fill-ill-red" d="M40 424V288a64 64 0 0 1 64-64h64a64 64 0 0 1 64 64v136z"/>
                <rect className="fill-ill-peach" x="112" y="192" width="48" height="56" rx="24"/>
                <path className="fill-ill-peach" d="M80 104h112v48a56 56 0 0 1-112 0z"/>
                <path className="fill-ill-orange" d="M72 184V112a64 64 0 0 1 128 0v72h-16v-64l-24-16H88v80z"/>
                <circle className="fill-ill-ink" cx="112" cy="144" r="8"/>
                <circle className="fill-ill-ink" cx="160" cy="144" r="8"/>
                <path className="fill-none stroke-ill-ink" d="M122 164a14 14 0 0 0 28 0" strokeWidth="9" strokeLinecap="round" strokeLinejoin="round"/>
            </g>
            <g transform="translate(20)">
                <path className="fill-ill-teal" d="M408 424V288a64 64 0 0 1 64-64h64a64 64 0 0 1 64 64v136z"/>
                <rect className="fill-ill-skin-dark" x="480" y="192" width="48" height="56" rx="24"/>
                <path className="fill-ill-skin-dark" d="M448 104h112v48a56 56 0 0 1-112 0z"/>
                <path className="fill-ill-ink" d="M448 112V88a40 40 0 0 1 40-40h32a40 40 0 0 1 40 40v24z"/>
                <circle className="fill-ill-ink" cx="480" cy="144" r="8"/>
                <circle className="fill-ill-ink" cx="528" cy="144" r="8"/>
                <path className="fill-none stroke-white" d="M490 164a14 14 0 0 0 28 0" strokeWidth="9" strokeLinecap="round" strokeLinejoin="round"/>
            </g>
            <path className="fill-ill-orange" d="M244 88h72l40 128H204z"/>
            <rect className="fill-ill-ink" x="268" y="216" width="24" height="144"/>
            <rect className="fill-ill-ink" x="224" y="344" width="112" height="28" rx="8"/>
            <path className="fill-none stroke-ill-red-dark" d="M120 336h144" strokeWidth="40" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-peach" cx="276" cy="320" r="28"/>
            <path className="fill-none stroke-ill-skin-dark" d="M536 376L436 360" strokeWidth="40" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-orange" cx="404" cy="304" r="56"/>
            <path className="fill-none stroke-ill-ink" d="M430 283a28 28 0 1 0 0 42M372.6 295.6h36.4M372.6 312.4h36.4" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),

    // A payment that comes back automatically on the calendar: a subscription.
    subscription: (
        <>
            <rect className="fill-ill-red" x="112" y="72" width="416" height="352" rx="24"/>
            <rect className="fill-white" x="136" y="144" width="368" height="256" rx="8"/>
            <rect className="fill-ill-ink" x="192" y="40" width="32" height="72" rx="16"/>
            <rect className="fill-ill-ink" x="416" y="40" width="32" height="72" rx="16"/>
            <path className="fill-none stroke-ill-teal" d="M232 316A98 98 0 0 1 370 188M408 228A98 98 0 0 1 270 356" strokeWidth="24" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-teal" d="M356 152l64 48-72 28zM284 392l-64-48 72-28z"/>
            <circle className="fill-ill-orange" cx="320" cy="272" r="56"/>
            <path className="fill-none stroke-ill-ink" d="M342.86 251.3a28 28 0 1 0 0 41.4M286.86 264.7h36.5M286.86 280.5h36.5" strokeWidth="11" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),

    // Your parcel is travelling at a snail's pace and is late.
    late_delivery: (
        <>
            <path className="fill-ill-skin" d="M56 424a48 48 0 0 1 48-48h312a32 32 0 0 0 32-32V216a56 56 0 0 1 112 0v128a80 80 0 0 1-80 80z"/>
            <path className="fill-none stroke-ill-skin" d="M480 176l-16-88M528 176l24-88" strokeWidth="16" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-ink" cx="464" cy="80" r="20"/>
            <circle className="fill-ill-ink" cx="552" cy="80" r="20"/>
            <circle className="fill-ill-ink" cx="484" cy="216" r="8"/>
            <circle className="fill-ill-ink" cx="524" cy="216" r="8"/>
            <path className="fill-none stroke-ill-ink" d="M490 240a14 14 0 0 0 28 0" strokeWidth="9" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-orange" x="120" y="112" width="288" height="264" rx="8"/>
            <rect className="fill-ill-red-dark" x="236" y="112" width="56" height="72"/>
            <circle className="fill-ill-ink" cx="264" cy="256" r="88"/>
            <circle className="fill-white" cx="264" cy="256" r="66"/>
            <path className="fill-none stroke-ill-ink" d="M264 212v44l28 24" strokeWidth="15" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),

    // Paying safely by bank card.
    payment: (
        <>
            <rect className="fill-ill-red" x="48" y="72" width="464" height="296" rx="32"/>
            <rect className="fill-ill-ink" x="48" y="128" width="464" height="64"/>
            <rect className="fill-ill-orange" x="96" y="232" width="88" height="64" rx="8"/>
            <rect className="fill-ill-peach" x="96" y="320" width="152" height="16" rx="8"/>
            <path className="fill-none stroke-ill-teal" d="M392 272v-40a56 56 0 0 1 112 0v40" strokeWidth="32" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-teal" x="344" y="256" width="208" height="176" rx="24"/>
            <circle className="fill-white" cx="448" cy="328" r="24"/>
            <path className="fill-white" d="M436 336h24l8 56h-40z"/>
        </>
    ),

    // This webshop has an official quality seal.
    trust_mark: (
        <>
            <g transform="translate(24)">
                <rect className="fill-ill-ink" x="48" y="48" width="448" height="328" rx="24"/>
                <circle className="fill-ill-red" cx="88" cy="84" r="12"/>
                <circle className="fill-ill-orange" cx="124" cy="84" r="12"/>
                <circle className="fill-white" cx="160" cy="84" r="12"/>
                <rect className="fill-white" x="72" y="120" width="400" height="232" rx="8"/>
                <path className="fill-ill-red" d="M112 200h128l16 128H96z"/>
                <path className="fill-none stroke-ill-ink" d="M144 224v-32a32 32 0 0 1 64 0v32" strokeWidth="14" strokeLinecap="round" strokeLinejoin="round"/>
                <path className="fill-ill-red-dark" d="M352 280h72v152l-48-32-48 32zM424 280h72l24 152-48-32-48 32z"/>
                <path className="fill-ill-orange stroke-ill-orange" d="M540 224L521 250L524 282L495 295L482 324L450 321L424 340L398 321L366 324L353 295L324 282L327 250L308 224L327 198L324 166L353 153L366 124L398 127L424 108L450 127L482 124L495 153L524 166L521 198z" strokeWidth="8" strokeLinejoin="round"/>
                <circle className="fill-ill-teal" cx="424" cy="224" r="76"/>
                <path className="fill-none stroke-white" d="M386.8 229.2l24 24 46.400000000000006-49.6" strokeWidth="20" strokeLinecap="round" strokeLinejoin="round"/>
            </g>
        </>
    ),

    // A delivery van races along: very fast delivery.
    fast_delivery: (
        <>
            <path className="fill-none stroke-ill-orange" d="M40 152h80M88 224h32M40 296h80" strokeWidth="22" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" d="M168 88h256a16 16 0 0 1 16 16v256H168a16 16 0 0 1-16-16V104a16 16 0 0 1 16-16z"/>
            <rect className="fill-ill-ink" x="152" y="328" width="440" height="32" rx="8"/>
            <path className="fill-ill-red-dark" d="M448 160h80a24 24 0 0 1 21 13l46 91a24 24 0 0 1 3 11v69a16 16 0 0 1-16 16H448z"/>
            <path className="fill-ill-peach" d="M480 192h40l36 72h-76z"/>
            <path className="fill-ill-orange" d="M328 112L224 232h60l-28 88 112-128h-64z"/>
            <circle className="fill-ill-ink" cx="240" cy="360" r="52"/>
            <circle className="fill-ill-peach" cx="240" cy="360" r="20"/>
            <circle className="fill-ill-ink" cx="512" cy="360" r="52"/>
            <circle className="fill-ill-peach" cx="512" cy="360" r="20"/>
        </>
    ),

    // Black Friday: a black shopping bag with a big discount tag.
    black_friday: (
        <>
            <path className="fill-none stroke-ill-ink" d="M240 176v-40a64 64 0 0 1 128 0v40" strokeWidth="22" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-ink" d="M136 152h336l24 256a16 16 0 0 1-16 16H128a16 16 0 0 1-16-16z"/>
            <path className="fill-none stroke-ill-orange" d="M368 148l24 72" strokeWidth="12" strokeLinecap="round" strokeLinejoin="round"/>
            <g transform="rotate(16 400 200)">
                <path className="fill-ill-red" d="M320 256l80-72 80 72v152a16 16 0 0 1-16 16H336a16 16 0 0 1-16-16z"/>
                <circle className="fill-white" cx="400" cy="232" r="14"/>
                <path className="fill-none stroke-white" d="M440 288l-80 104" strokeWidth="20" strokeLinecap="round" strokeLinejoin="round"/>
                <circle className="fill-white" cx="364" cy="302" r="22"/>
                <circle className="fill-white" cx="436" cy="378" r="22"/>
            </g>
        </>
    ),

    // An article: a folded newspaper page with a picture of a present.
    article: (
        <>
            <path className="fill-ill-red-dark" d="M480 136H576a16 16 0 0 1 16 16V376a56 56 0 0 1-56 56H440z"/>
            <path className="fill-ill-red" d="M64 32H488a16 16 0 0 1 16 16V376a56 56 0 0 0 32 56H104a56 56 0 0 1-56-56V48a16 16 0 0 1 16-16z"/>
            <path className="fill-white" d="M72 56H480V376q0 20 8 32H104a32 32 0 0 1-32-32z"/>
            <rect className="fill-ill-ink" x="96" y="80" width="360" height="48" rx="8"/>
            <rect className="fill-ill-peach" x="96" y="152" width="192" height="224" rx="8"/>
            <g transform="translate(192 284) scale(1.25)">
                <path className="fill-none stroke-ill-orange" d="M0-40C-16-88-64-72-48-40zM0-40C16-88 64-72 48-40z" strokeWidth="14" strokeLinejoin="round"/>
                <path className="fill-ill-red" d="M-56-8H56V64a8 8 0 0 1-8 8H-48a8 8 0 0 1-8-8z"/>
                <rect className="fill-ill-red" x="-68" y="-40" width="136" height="36" rx="8"/>
                <path className="fill-ill-orange" d="M-12-40h24V72h-24z"/>
            </g>
            <path className="stroke-ill-ink" d="M322 172H446M322 220H446M322 268H446M322 316H446M322 364H400" strokeWidth="20" strokeLinecap="round"/>
        </>
    ),
}

/**
 * `scene` is nullable on the model. The server sends the kind's default rather
 * than null (`someone` for a persona, `article` for a guide or an advice piece),
 * so this takes a bare null only as a last resort, and answers it with the one
 * that is safe on either shelf.
 */
export default function SceneIllustration({
    name,
    className,
}: {
    name: SceneKey | null
    className?: string
}) {
    return (
        <svg viewBox="0 0 640 464" className={className} aria-hidden="true" focusable="false">
            {scenes[name ?? 'someone']}
        </svg>
    )
}
