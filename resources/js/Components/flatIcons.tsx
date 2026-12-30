import type { ReactNode } from 'react'
import type { CoveKey } from './CoveIcon'
import type { ToolKey } from './ToolIcon'

/**
 * The icons that stand on their own, in the flat shapes of the Cove drawings
 * (owner, 2026-12-30: "check other icons on giftcoves to make them in the same
 * style"). Used through `ToolIcon` and `CoveIcon` with `flat`, never directly.
 *
 * A 48 unit grid, three to eight shapes, the `ill-*` colours and nothing behind
 * them; made to be read at 28 px, still a clear shape at 20. Controls, and
 * icons that take the colour of their button, stay the line in `ToolIcon`. The
 * rules are in docs/features/design-system.md, "Flat icons".
 */
export const flatTools: Partial<Record<ToolKey, ReactNode>> = {
    admin: (
        <>
            <path className="fill-ill-red" d="M24 3L43 9V23C43 34 35 41 24 45C13 41 5 34 5 23V9Z"/>
            <path className="fill-ill-red-dark" d="M24 3L43 9V23C43 34 35 41 24 45Z"/>
            <path className="fill-none stroke-white" d="M15.5 24L21.5 30L32.5 17.5" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    alerts: (
        <>
            <circle className="fill-ill-ink" cx="24" cy="39" r="5.5"/>
            <path className="fill-none stroke-ill-red" d="M24 5.5V10" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" d="M24 6C14.5 6 10 13 10 21V28L7 33H41L38 28V21C38 13 33.5 6 24 6Z"/>
            <rect className="fill-ill-orange" x="4" y="31" width="40" height="7" rx="3.5"/>
        </>
    ),
    barcode: (
        <>
            <path className="fill-none stroke-ill-red" d="M5.5 14V8.5A3 3 0 0 1 8.5 5.5H14M34 5.5H39.5A3 3 0 0 1 42.5 8.5V14M42.5 34V39.5A3 3 0 0 1 39.5 42.5H34M14 42.5H8.5A3 3 0 0 1 5.5 39.5V34" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
            <rect className="fill-ill-ink" x="11" y="13" width="4" height="22" rx="1"/>
            <rect className="fill-ill-ink" x="18" y="13" width="6" height="22" rx="1"/>
            <rect className="fill-ill-ink" x="27" y="13" width="3.5" height="22" rx="1"/>
            <rect className="fill-ill-ink" x="33.5" y="13" width="3.5" height="22" rx="1"/>
        </>
    ),
    bell: (
        <>
            <circle className="fill-ill-orange" cx="24" cy="40" r="5"/>
            <rect className="fill-ill-red-dark" x="21" y="3" width="6" height="8" rx="3"/>
            <path className="fill-ill-red" d="M24 7a12 12 0 0 1 12 12v8q0 4 4 7v3H8v-3q4-3 4-7v-8a12 12 0 0 1 12-12z"/>
            <rect className="fill-ill-red-dark" x="6" y="33" width="36" height="5" rx="2.5"/>
            <path className="fill-none stroke-ill-orange" d="M9 7q-4 4-4.5 10M39 7q4 4 4.5 10" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    board: (
        <>
            <path className="fill-ill-red" d="M7 3H28a4 4 0 0 1 4 4V20a4 4 0 0 1-4 4H17L9 31V24H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4z"/>
            <path className="fill-ill-teal" d="M21 18H41a4 4 0 0 1 4 4V34a4 4 0 0 1-4 4H39V45L31 38H21a4 4 0 0 1-4-4V22a4 4 0 0 1 4-4z"/>
            <path className="fill-none stroke-white" d="M10 11H25" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-white" d="M24 28H38" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    build: (
        <>
            <path className="fill-ill-orange" d="M8 3H25L36 14V41a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4z"/>
            <path className="fill-ill-red" d="M25 3L36 14H28a3 3 0 0 1-3-3z"/>
            <path className="fill-none stroke-white" d="M11 13H18M11 22H18" strokeLinecap="round" strokeLinejoin="round" strokeWidth="4.5"/>
            <circle className="fill-ill-teal" cx="32" cy="32" r="13"/>
            <path className="fill-none stroke-white" d="M32 25V39M25 32H39" strokeLinecap="round" strokeLinejoin="round" strokeWidth="5"/>
        </>
    ),
    cake: (
        <>
            <rect className="fill-ill-teal" x="21.5" y="12" width="5" height="10" rx="1"/>
            <path className="fill-ill-orange" d="M24 2q5 5 5 8a5 4.5 0 0 1-10 0q0-3 5-8z"/>
            <rect className="fill-ill-red" x="6" y="22" width="36" height="20" rx="2"/>
            <path className="fill-ill-orange" d="M6 31v-8a4 4 0 0 1 4-4h28a4 4 0 0 1 4 4v8a4.5 4.5 0 0 1-9 0a4.5 4.5 0 0 0-9 0v2a4.5 4.5 0 0 1-9 0v-2a4.5 4.5 0 0 0-9 0z"/>
            <rect className="fill-ill-ink" x="3" y="39.5" width="42" height="5.5" rx="2.7"/>
        </>
    ),
    click: (
        <>
            <path className="fill-ill-red" d="M18 17L44 27L33 31.500L28 43Z"/>
            <path className="fill-none stroke-ill-orange" d="M16 4V9M4 16H9M7.500 7.500L11 11M24.500 7.500L21.500 10.500M7.500 24.500L10.500 21.500" strokeWidth="4" strokeLinecap="round"/>
        </>
    ),
    collab: (
        <>
            <path className="fill-ill-red" d="M3 45V32a10 10 0 0 1 20 0V45z"/>
            <path className="fill-ill-teal" d="M25 45V32a10 10 0 0 1 20 0V45z"/>
            <circle className="fill-ill-skin" cx="13" cy="12" r="8.5"/>
            <path className="fill-ill-ink" d="M4.5 12a8.5 8.5 0 0 1 17 0C16 12.5 12 11 11 8 10 11 8 12.5 4.5 12z"/>
            <circle className="fill-ill-skin-dark" cx="35" cy="12" r="8.5"/>
            <path className="fill-ill-ink" d="M26.5 11a8.5 8.5 0 0 1 17 0z"/>
            <path className="fill-ill-orange" d="M15 32H33V42a3 3 0 0 1-3 3H18a3 3 0 0 1-3-3z"/>
            <rect className="fill-ill-orange" x="13" y="27" width="22" height="6" rx="2"/>
            <path className="fill-ill-ink" d="M22 27h4v18h-4z"/>
        </>
    ),
    copy: (
        <>
            <rect className="fill-ill-orange" x="4" y="4" width="28" height="32" rx="4"/>
            <rect className="fill-ill-red-dark" x="16" y="12" width="28" height="33" rx="4"/>
            <rect className="fill-ill-red" x="18" y="14" width="26" height="31" rx="3"/>
            <path className="fill-none stroke-white" d="M24.5 25H37.5M24.5 34H32.5" strokeWidth="4" strokeLinecap="round"/>
        </>
    ),
    edit: (
        <>
            <g transform="rotate(45 24 24)">
                <path className="fill-ill-peach" d="M17 38H31L24 49Z"/>
                <path className="fill-ill-ink" d="M21.2 44.6H26.8L24 49Z"/>
                <rect className="fill-ill-orange" x="17" y="8" width="14" height="30"/>
                <rect className="fill-ill-red" x="26.5" y="8" width="4.5" height="30"/>
                <path className="fill-ill-red" d="M17 8V3A4 4 0 0 1 21 -1H27A4 4 0 0 1 31 3V8Z"/>
                <rect className="fill-ill-ink" x="16" y="6" width="16" height="5"/>
            </g>
        </>
    ),
    friends: (
        <>
            <path className="fill-ill-orange" d="M24.5 28V17C24.5 9 28 5 34 5S43.5 9 43.5 17V28Z"/>
            <path className="fill-ill-red" d="M3 43V39C3 31 8 27 14 27S25 31 25 39V43Z"/>
            <circle className="fill-ill-skin" cx="14" cy="17" r="7.5"/>
            <path className="fill-ill-ink" d="M6 18C5 10 9 6 14 6S23 10 22 18C19 16 17 14 16 13C13 16 10 17 6 18Z"/>
            <path className="fill-ill-teal" d="M23 43V39C23 31 28 27 34 27S45 31 45 39V43Z"/>
            <path className="fill-ill-peach" d="M28 14C31 14 34 13 36 11C37 13 38.5 14 40 14V18A6 6 0 0 1 28 18Z"/>
        </>
    ),
    gift: (
        <>
            <path className="fill-none stroke-ill-orange" d="M24 15C20 3 10.4 7 14.4 15zM24 15C28 3 37.6 7 33.6 15z" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" d="M5 23H43V42a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3z"/>
            <rect className="fill-ill-red" x="3" y="14" width="42" height="10" rx="2"/>
            <path className="fill-ill-orange" d="M20 14h8v31h-8z"/>
        </>
    ),
    giftlist: (
        <>
            <rect className="fill-ill-red" x="3" y="3" width="33" height="42" rx="4"/>
            <rect className="fill-white" x="8" y="8" width="23" height="32" rx="2"/>
            <path className="fill-none stroke-ill-ink" d="M13 14H26M13 22H18" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M33 27C30.5 19.5 24.5 22 27 27zM33 27C35.5 19.5 41.5 22 39 27z" strokeWidth="3.5" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-orange" d="M23 32H43V42a3 3 0 0 1-3 3H26a3 3 0 0 1-3-3z"/>
            <rect className="fill-ill-orange" x="21" y="27" width="24" height="6" rx="2"/>
            <path className="fill-ill-ink" d="M31 27h4v18h-4z"/>
        </>
    ),
    guides: (
        <>
            <path className="fill-ill-red" d="M3 11C10 8 18 8 24 12C30 8 38 8 45 11V41C38 38 30 38 24 42C18 38 10 38 3 41Z"/>
            <path className="fill-ill-peach" d="M8 11C14 9.5 20 10.5 24 14V37C19 33.5 13 33.5 8 35Z"/>
            <path className="fill-white" d="M40 11C34 9.5 28 10.5 24 14V37C29 33.5 35 33.5 40 35Z"/>
            <path className="fill-none stroke-ill-teal" d="M28.5 22.5L31.5 26L36 18.5" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    handover: (
        <>
            <g transform="rotate(8 32 20)">
                <rect className="fill-ill-red" x="19" y="4" width="26" height="34" rx="4"/>
                <path className="fill-white" transform="translate(33 15) scale(0.8)" d="M0 10L-9 1A5.5 5.5 0 0 1 0-6A5.5 5.5 0 0 1 9 1z"/>
            </g>
            <path className="fill-ill-skin" d="M10 26H18L23 23a3.5 3.5 0 0 1 4 6L25 31H31a3.5 3.5 0 0 1 0 7H29a7 7 0 0 1-6 4H10z"/>
            <rect className="fill-ill-teal" x="3" y="22" width="10" height="23" rx="2"/>
        </>
    ),
    heart: (
        <>
            <path className="fill-ill-red" d="M24 43C10 33 3.5 25 3.5 16.5A11 11 0 0 1 24 11A11 11 0 0 1 44.5 16.5C44.5 25 38 33 24 43z"/>
        </>
    ),
    help: (
        <>
            <circle className="fill-none stroke-ill-red" cx="24" cy="24" r="14" strokeWidth="14"/>
            <path className="fill-none stroke-white" d="M19.2 10.8A14 14 0 0 1 28.8 10.8M37.2 19.2A14 14 0 0 1 37.2 28.8M28.8 37.2A14 14 0 0 1 19.2 37.2M10.8 28.8A14 14 0 0 1 10.8 19.2" strokeWidth="8"/>
        </>
    ),
    info: (
        <>
            <path className="fill-ill-orange" d="M10 4H38A5 5 0 0 1 43 9V33L32 44H10A5 5 0 0 1 5 39V9A5 5 0 0 1 10 4Z"/>
            <path className="fill-ill-red-dark" d="M32 44V36A3 3 0 0 1 35 33H43Z"/>
            <circle className="fill-ill-ink" cx="23.5" cy="12.5" r="3.7"/>
            <path className="fill-none stroke-ill-ink" d="M19.5 21H23.5V33.5M18.5 33.5H27" strokeWidth="4.8" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    link: (
        <>
            <g transform="rotate(-45 24 24)">
                <rect className="fill-none stroke-ill-red" x="0" y="16" width="28" height="16" rx="8" strokeWidth="5"/>
                <rect className="fill-none stroke-ill-orange" x="20" y="16" width="28" height="16" rx="8" strokeWidth="5"/>
                <path className="fill-none stroke-ill-red" d="M19 16H20A8 8 0 0 1 28 24" strokeWidth="5"/>
            </g>
        </>
    ),
    list: (
        <>
            <rect className="fill-ill-red" x="5" y="6" width="38" height="39" rx="5"/>
            <rect className="fill-white" x="9" y="12" width="30" height="29" rx="2"/>
            <rect className="fill-ill-ink" x="15" y="3" width="18" height="8" rx="3"/>
            <path className="fill-none stroke-ill-orange" d="M15 18.5H15.01M15 26.5H15.01M15 34.5H15.01" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-ink" d="M23 18.5H33M23 26.5H33M23 34.5H33" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    mailAccount: (
        <>
            <rect className="fill-ill-red" x="3" y="9" width="42" height="31" rx="4"/>
            <path className="fill-ill-red-dark" d="M5 38L19 24H29L43 38C42.300 39.300 41 40 40 40H8C6.500 40 5.500 39.200 5 38Z"/>
            <path className="fill-ill-orange" d="M4 11C4.700 9.700 6 9 7 9H41C42 9 43.300 9.700 44 11L27 27C25.200 28.600 22.800 28.600 21 27Z"/>
        </>
    ),
    package: (
        <>
            <path className="fill-ill-skin" d="M4 13L24 23v21.5L5.5 36q-1.5-1-1.5-3z"/>
            <path className="fill-ill-skin-dark" d="M44 13L24 23v21.5L42.5 36q1.5-1 1.5-3z"/>
            <path className="fill-ill-orange stroke-ill-orange" d="M24 4L43 13L24 22.5L5 13z" strokeWidth="2" strokeLinejoin="round"/>
            <path className="fill-ill-peach" d="M11 10.2L18 6.8L37 16v8.5L30 28v-8.5z"/>
        </>
    ),
    people: (
        <>
            <path className="fill-ill-orange" d="M3 43V37C3 31 6 28 10.5 28S18 31 18 37V43Z"/>
            <circle className="fill-ill-skin-dark" cx="10.5" cy="20.5" r="5.5"/>
            <path className="fill-ill-teal" d="M30 43V37C30 31 33 28 37.5 28S45 31 45 37V43Z"/>
            <circle className="fill-ill-skin" cx="37.5" cy="20.5" r="5.5"/>
            <path className="fill-ill-ink" d="M15 24V13C15 7 18.5 3 24 3S33 7 33 13V24Z"/>
            <path className="fill-ill-red" d="M12 43V36C12 28 17 23 24 23S36 28 36 36V43Z"/>
            <path className="fill-ill-peach" d="M18.5 11C21 11 24 10 25.5 8C26.5 10 28 11 29.5 11V15A5.5 5.5 0 0 1 18.5 15Z"/>
        </>
    ),
    picture: (
        <>
            <path className="fill-ill-red" d="M16 7H32L35 13H40A5 5 0 0 1 45 18V37A5 5 0 0 1 40 42H8A5 5 0 0 1 3 37V18A5 5 0 0 1 8 13H13Z"/>
            <circle className="fill-ill-teal stroke-white" cx="24" cy="27" r="9.5" strokeWidth="4"/>
            <rect className="fill-ill-peach" x="36" y="17" width="5" height="4" rx="2"/>
        </>
    ),
    plus: (
        <>
            <circle className="fill-ill-teal" cx="24" cy="24" r="21"/>
            <path className="fill-none stroke-white" d="M24 14V34M14 24H34" strokeWidth="5.500" strokeLinecap="round"/>
        </>
    ),
    quiz: (
        <>
            <path className="fill-ill-orange" d="M8 3H40a5 5 0 0 1 5 5V32a5 5 0 0 1-5 5H24L13 45V37H8a5 5 0 0 1-5-5V8a5 5 0 0 1 5-5z"/>
            <path className="fill-none stroke-ill-ink" d="M10 14C10 7 22 7 22 14C22 18 16 18 16 23" strokeLinecap="round" strokeLinejoin="round" strokeWidth="4.5"/>
            <circle className="fill-ill-ink" cx="16" cy="30.5" r="2.8"/>
            <path className="fill-none stroke-white" d="M31 14H37" strokeLinecap="round" strokeLinejoin="round" strokeWidth="8"/>
            <path className="fill-none stroke-ill-teal" d="M31 26H37" strokeLinecap="round" strokeLinejoin="round" strokeWidth="8"/>
        </>
    ),
    registry: (
        <>
            <rect className="fill-ill-red" x="3" y="7" width="42" height="38" rx="5"/>
            <rect className="fill-white" x="8" y="18" width="32" height="22" rx="2"/>
            <path className="fill-none stroke-ill-ink" d="M14 5V11M34 5V11" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-red" transform="translate(24 28) scale(1)" d="M0 10L-9 1A5.5 5.5 0 0 1 0-6A5.5 5.5 0 0 1 9 1z"/>
        </>
    ),
    santa: (
        <>
            <path className="fill-ill-red" d="M6 35C6 16 13 3 26 3C37 3 43 11 43 23H36C35.5 19 33.5 17 30 16C32 22 34 28 34 35z"/>
            <circle className="fill-ill-orange" cx="39.5" cy="23.5" r="5.5"/>
            <rect className="fill-ill-orange" x="3" y="33" width="35" height="12" rx="5"/>
        </>
    ),
    search: (
        <>
            <rect className="fill-ill-ink" x="26" y="20.5" width="26" height="7" rx="3.5" transform="rotate(45 24 24) translate(-1 0)"/>
            <circle className="fill-ill-peach stroke-ill-red" cx="20" cy="20" r="14" strokeWidth="5"/>
            <path className="fill-none stroke-white" d="M12.5 20a7.5 7.5 0 0 1 7.5-7.5" strokeWidth="3.5" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    settings: (
        <>
            <circle className="fill-ill-red" cx="24" cy="24" r="14"/>
            <rect className="fill-ill-red" x="19.5" y="3" width="9" height="42" rx="2.5" transform="rotate(0 24 24)"/>
            <rect className="fill-ill-red" x="19.5" y="3" width="9" height="42" rx="2.5" transform="rotate(45 24 24)"/>
            <rect className="fill-ill-red" x="19.5" y="3" width="9" height="42" rx="2.5" transform="rotate(90 24 24)"/>
            <rect className="fill-ill-red" x="19.5" y="3" width="9" height="42" rx="2.5" transform="rotate(135 24 24)"/>
            <circle className="fill-ill-ink" cx="24" cy="24" r="9"/>
            <circle className="fill-ill-peach" cx="24" cy="24" r="4.5"/>
        </>
    ),
    shared: (
        <>
            <path className="fill-none stroke-ill-ink" d="M34 10.5L12 24L34 37.5" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-red" cx="35.5" cy="10.5" r="7.5"/>
            <circle className="fill-ill-orange" cx="11" cy="24" r="8"/>
            <circle className="fill-ill-teal" cx="35.5" cy="37.5" r="7.5"/>
        </>
    ),
    shop: (
        <>
            <path className="fill-ill-red" d="M9 13h30a3 3 0 0 1 3 2.7l2 26a3 3 0 0 1-3 3.3H7a3 3 0 0 1-3-3.3l2-26a3 3 0 0 1 3-2.7z"/>
            <path className="fill-none stroke-ill-ink" d="M16 20v-7.5a8 7.5 0 0 1 16 0v7.5" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-white" d="M15 33h17M26.5 27l6 6l-6 6" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    signin: (
        <>
            <rect className="fill-ill-teal" x="18" y="3" width="27" height="42" rx="4"/>
            <circle className="fill-ill-peach" cx="39" cy="25" r="2.5"/>
            <path className="fill-none stroke-ill-orange" d="M5.5 24H30M22.5 16L30.5 24L22.5 32" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    signout: (
        <>
            <path className="fill-ill-ink" d="M3 4H22A3 3 0 0 1 25 7V40A3 3 0 0 1 22 43H3Z"/>
            <path className="fill-ill-peach" d="M9 8H21V39H9Z"/>
            <path className="fill-ill-red" d="M3 4L13.2 8.3A3 3 0 0 1 15 11V43A2 2 0 0 1 12.3 44.9L3 43Z"/>
            <path className="fill-none stroke-ill-orange" d="M30.5 24H42M34.5 16L42.5 24L34.5 32" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    split: (
        <>
            <g transform="translate(12.5 0)">
                <path className="fill-ill-red" d="M0 16L-8 14C-10 6-3 4 0 12C3 4 10 6 8 14z"/>
                <path className="fill-ill-orange" d="M-8 22H8V42a3 3 0 0 1-3 3H-5a3 3 0 0 1-3-3z"/>
                <rect className="fill-ill-orange" x="-10" y="14" width="20" height="9" rx="2"/>
                <path className="fill-ill-red" d="M-2.5 14h5v31h-5z"/>
            </g>
            <g transform="translate(35.5 0)">
                <path className="fill-ill-teal" d="M0 16L-8 14C-10 6-3 4 0 12C3 4 10 6 8 14z"/>
                <path className="fill-ill-teal" d="M-8 22H8V42a3 3 0 0 1-3 3H-5a3 3 0 0 1-3-3z"/>
                <rect className="fill-ill-teal" x="-10" y="14" width="20" height="9" rx="2"/>
                <path className="fill-none stroke-white" d="M-4.5 32L-1 36L5 28.5" strokeLinecap="round" strokeLinejoin="round" strokeWidth="4.5"/>
            </g>
        </>
    ),
    suggestions: (
        <>
            <path className="fill-ill-orange" d="M24 3A17 17 0 0 0 13 32.5C15 34 16 35 16 38H32C32 35 33 34 35 32.5A17 17 0 0 0 24 3z"/>
            <path className="fill-ill-red" transform="translate(24 19) scale(1.05)" d="M0 10L-9 1A5.5 5.5 0 0 1 0-6A5.5 5.5 0 0 1 9 1z"/>
            <path className="fill-ill-ink" d="M16 37H32V40a5 5 0 0 1-5 5H21a5 5 0 0 1-5-5z"/>
        </>
    ),
    swipe: (
        <>
            <g transform="rotate(9 15 24)">
                <rect className="fill-ill-orange" x="4.5" y="6" width="22" height="36" rx="4"/>
                <path className="fill-white" transform="translate(15.5 22.5) scale(0.85)" d="M0 10L-9 1A5.5 5.5 0 0 1 0-6A5.5 5.5 0 0 1 9 1z"/>
            </g>
            <path className="fill-none stroke-ill-ink" d="M33 24H43M37 17.5L43.5 24L37 30.5" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    taste: (
        <>
            <g transform="translate(-1.5 0) rotate(-8 13 24)">
                <rect className="fill-ill-orange" x="4.5" y="7" width="18" height="33" rx="4"/>
                <path className="fill-none stroke-white" d="M10 17H17M10 24H17" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
            </g>
            <g transform="translate(1.5 0) rotate(8 35 24)">
                <rect className="fill-ill-red" x="25.5" y="7" width="18" height="33" rx="4"/>
                <path className="fill-white" transform="translate(34.5 23) scale(0.75)" d="M0 10L-9 1A5.5 5.5 0 0 1 0-6A5.5 5.5 0 0 1 9 1z"/>
            </g>
        </>
    ),
    thumbsDown: (
        <>
            <g transform="rotate(180 24 24)">
                <path className="fill-ill-orange" d="M13 21C18 18 20 13 21 7C22 1.5 32 2 32 10V17H40.5A4.5 4.5 0 0 1 43 25.5A4.5 4.5 0 0 1 41.5 34.5A4.7 4.7 0 0 1 37.5 44H13Z"/>
                <rect className="fill-ill-ink" x="3" y="18" width="13" height="27" rx="3"/>
                <path className="fill-none stroke-ill-red-dark" d="M33 26H39.5M32 35H38" strokeWidth="3.5" strokeLinecap="round" strokeLinejoin="round"/>
            </g>
        </>
    ),
    thumbsUp: (
        <>
            <path className="fill-ill-orange" d="M13 21C18 18 20 13 21 7C22 1.5 32 2 32 10V17H40.5A4.5 4.5 0 0 1 43 25.5A4.5 4.5 0 0 1 41.5 34.5A4.7 4.7 0 0 1 37.5 44H13Z"/>
            <rect className="fill-ill-red" x="3" y="18" width="13" height="27" rx="3"/>
            <path className="fill-none stroke-ill-red-dark" d="M33 26H39.5M32 35H38" strokeWidth="3.5" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    trash: (
        <>
            <path className="fill-ill-red" d="M8 16H40L37 41A4 4 0 0 1 33 45H15A4 4 0 0 1 11 41Z"/>
            <rect className="fill-ill-ink" x="4" y="9" width="40" height="7" rx="3"/>
            <path className="fill-none stroke-ill-ink" d="M18 9V5.5H30V9" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-peach" d="M19 23L20 37M29 23L28 37" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    unfriend: (
        <>
            <path className="fill-ill-red" d="M3 44V40C3 31 9 27 17 27S31 31 31 40V44Z"/>
            <circle className="fill-ill-skin" cx="17" cy="16" r="9"/>
            <path className="fill-ill-ink" d="M7.5 17C6 7 11 3 17 3S28 7 26.5 17C23 15 21 13 19.5 11C16 15 12 16.500 7.5 17Z"/>
            <circle className="fill-ill-ink" cx="35.500" cy="33.500" r="10.500"/>
            <path className="fill-none stroke-white" d="M31 33.500H40" strokeWidth="4" strokeLinecap="round"/>
        </>
    ),
    vote: (
        <>
            <circle className="fill-ill-orange" cx="24" cy="24" r="21"/>
            <path className="fill-none stroke-ill-ink" d="M24 35V14M15 22.500L24 13.500L33 22.500" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    whisperer: (
        <>
            <path className="fill-none stroke-ill-ink" d="M35 35L42 42" strokeWidth="6" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-red" cx="21" cy="21" r="18"/>
            <circle className="fill-white" cx="21" cy="21" r="14"/>
            <path className="fill-none stroke-ill-ink" d="M21 17C19 11 14.2 13 16.2 17zM21 17C23 11 27.8 13 25.8 17z" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-ill-orange" d="M13 20H29V28a3 3 0 0 1-3 3H16a3 3 0 0 1-3-3z"/>
            <rect className="fill-ill-orange" x="11" y="16" width="20" height="5" rx="2"/>
            <path className="fill-ill-ink" d="M19 16h4v15h-4z"/>
        </>
    ),
    wishlist: (
        <>
            <path className="fill-ill-red" d="M11 3H29L41 15V41a4 4 0 0 1-4 4H11a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4z"/>
            <path className="fill-ill-orange" d="M29 3L41 15H32a3 3 0 0 1-3-3z"/>
            <path className="fill-white" transform="translate(24 28) scale(1.25)" d="M0 10L-9 1A5.5 5.5 0 0 1 0-6A5.5 5.5 0 0 1 9 1z"/>
        </>
    ),
}

export const flatCoves: Partial<Record<CoveKey, ReactNode>> = {
    all: (
        <>
            <rect className="fill-ill-red" x="4" y="4" width="18.5" height="18.5" rx="4"/>
            <rect className="fill-ill-orange" x="25.5" y="4" width="18.5" height="18.5" rx="4"/>
            <rect className="fill-ill-teal" x="4" y="25.5" width="18.5" height="18.5" rx="4"/>
            <rect className="fill-ill-ink" x="25.5" y="25.5" width="18.5" height="18.5" rx="4"/>
        </>
    ),
    ask: (
        <>
            <path className="fill-ill-red" d="M8 3h25a5 5 0 0 1 5 5v18a5 5 0 0 1-5 5H18l-9 8v-8H8a5 5 0 0 1-5-5V8a5 5 0 0 1 5-5z"/>
            <path className="fill-none stroke-white" d="M15.5 12.5q.5-4.5 5-4.5t5 4.2q0 3-5 5.8" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-white" cx="20.5" cy="25" r="2.5"/>
            <path className="fill-ill-teal" d="M28 27h13a4 4 0 0 1 4 4v7a4 4 0 0 1-3 4v4l-6-4h-8a4 4 0 0 1-4-4v-7a4 4 0 0 1 4-4z"/>
        </>
    ),
    brand: (
        <>
            <g transform="translate(0 -1.8) rotate(40 24 24) translate(1.7 1.7) scale(.93)">
                <path className="fill-ill-red" d="M9.5 17a4 4 0 0 1 1.2-3L20.5 3q3.5-3 7 0l9.8 11a4 4 0 0 1 1.2 3v25a4 4 0 0 1-4 4h-21a4 4 0 0 1-4-4z"/>
                <circle className="fill-white" cx="24" cy="11" r="3.2"/>
            </g>
            <path className="fill-white stroke-white" d="M20 17.8L22.5 22.9L28.1 23.7L24 27.6L25 33.2L20 30.5L15 33.2L16 27.6L11.9 23.7L17.5 22.9z" strokeWidth="1.5" strokeLinejoin="round"/>
        </>
    ),
    compass: (
        <>
            <circle className="fill-ill-red" cx="24" cy="24" r="21"/>
            <circle className="fill-white" cx="24" cy="24" r="15.5"/>
            <path className="fill-ill-orange" d="M35 13L28.5 28.5L19.5 19.5z"/>
            <path className="fill-ill-ink" d="M13 35L28.5 28.5L19.5 19.5z"/>
        </>
    ),
    daily: (
        <>
            <rect className="fill-ill-red" x="4" y="6" width="40" height="39" rx="5"/>
            <path className="fill-white" d="M8.5 17h31v22a2 2 0 0 1-2 2h-27a2 2 0 0 1-2-2z"/>
            <path className="fill-ill-orange" d="M16 41a8 8 0 0 1 16 0z"/>
            <path className="fill-none stroke-ill-orange" d="M24 22v5M13 27l3.2 3.2M35 27l-3.2 3.2" strokeWidth="4" strokeLinecap="round"/>
            <path className="fill-none stroke-ill-ink" d="M15 4.8v6M33 4.8v6" strokeWidth="4.5" strokeLinecap="round"/>
        </>
    ),
    idea: (
        <>
            <path className="fill-ill-red-dark" d="M11 3h28a3 3 0 0 1 3 3v36a3 3 0 0 1-3 3H11a5 5 0 0 1-5-5V8a5 5 0 0 1 5-5z"/>
            <path className="fill-white" d="M12 37h26v4H12a2 2 0 0 1 0-4z"/>
            <path className="fill-ill-red" d="M13 3h26a3 3 0 0 1 3 3v31H13z"/>
            <path className="fill-ill-peach" d="M27.5 7a9 9 0 0 1 5 16.5v4h-10v-4a9 9 0 0 1 5-16.5z"/>
            <rect className="fill-ill-ink" x="22.5" y="26" width="10" height="6" rx="2.5"/>
        </>
    ),
    occasion: (
        <>
            <path className="fill-ill-red" d="M14 15L33 34L7 45q-5 1-4-4z"/>
            <path className="fill-ill-orange" d="M9.8 24.9L23.1 38.2L16.1 41.15L6.85 31.9z"/>
            <ellipse className="fill-ill-red-dark" cx="23.5" cy="24.5" rx="13.4" ry="5.5" transform="rotate(45 23.5 24.5)"/>
            <path className="fill-none stroke-ill-orange" d="M25 20q6-5 2-14" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
            <path className="fill-none stroke-ill-teal" d="M29 24q4-8 14-7" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round"/>
            <circle className="fill-ill-red" cx="39" cy="6.5" r="4"/>
            <circle className="fill-ill-orange" cx="41" cy="30" r="4"/>
        </>
    ),
    persona: (
        <>
            <path className="fill-ill-red" d="M4 45v-3a17 17 0 0 1 34 0v3z"/>
            <circle className="fill-ill-skin" cx="21" cy="15" r="10"/>
            <path className="fill-ill-ink" d="M9 17a12 13 0 0 1 24-2q-9 1-13-5q-3 6-11 7z"/>
            <rect className="fill-ill-orange" x="25" y="30" width="20" height="15" rx="3"/>
            <rect className="fill-ill-red-dark" x="33" y="30" width="4" height="15" rx="0"/>
            <path className="fill-none stroke-ill-red-dark" d="M35 29q-7-1-6-4t6 4q7-1 6-4t-6 4" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round"/>
        </>
    ),
    shop: (
        <>
            <rect className="fill-ill-ink" x="6" y="18" width="36" height="27" rx="2"/>
            <rect className="fill-ill-orange" x="11" y="29" width="10" height="16" rx="1.5"/>
            <rect className="fill-white" x="26" y="29" width="11" height="9" rx="1.5"/>
            <path className="fill-ill-red" d="M6 4h7.5v17a5.25 5.25 0 0 1-10.5 0z"/>
            <path className="fill-ill-orange" d="M34.5 4H42l3 17a5.25 5.25 0 0 1-10.5 0z"/>
            <path className="fill-ill-orange" d="M13.5 4H24v17a5.25 5.25 0 0 1-10.5 0z"/>
            <path className="fill-ill-red" d="M24 4h10.5v17a5.25 5.25 0 0 1-10.5 0z"/>
        </>
    ),
    surprise: (
        <>
            <path className="fill-ill-orange stroke-ill-orange" d="M24 4L27.5 11.6L35.9 12.6L29.7 18.4L31.3 26.6L24 22.5L16.7 26.6L18.3 18.4L12.1 12.6L20.5 11.6z" strokeWidth="2" strokeLinejoin="round"/>
            <path className="fill-ill-red-dark stroke-ill-red-dark" d="M7 30L4 17.5l6-1.5l4 14zM41 30l3-12.5l-6-1.5l-4 14z" strokeWidth="2" strokeLinejoin="round"/>
            <rect className="fill-ill-red" x="5" y="27" width="38" height="18" rx="3"/>
            <rect className="fill-ill-orange" x="20" y="27" width="8" height="18" rx="0"/>
        </>
    ),
}
