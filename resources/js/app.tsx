import { createInertiaApp, http, router } from '@inertiajs/react'
import { createRoot, hydrateRoot } from 'react-dom/client'
import type { ReactElement } from 'react'
import Layout from './Layouts/SiteLayout'
import { installClickOutConversion, reportPageView, reportSignUp } from './analytics'
import { ensureCsrfToken } from './http'
import { rememberLeaving } from './previousPath'
import { installBackCloses } from './useBackCloses'

const appName = import.meta.env.VITE_APP_NAME ?? 'GiftCoves'

/*
  Every Inertia write waits for a CSRF session first when the page has none.

  A page from the anonymous page cache was served without a session, so there
  is no XSRF-TOKEN cookie for Inertia to send, and the POST would be refused
  with a 419. This hook runs before each request Inertia makes (router visits,
  useForm, <Form>, useHttp) and, for anything but a GET, asks /csrf once
  (resources/js/http.ts). The answer sets the cookie, which Inertia reads right
  after this returns. On a page that has a token it costs nothing.
*/
http.onRequest(async (config) => {
    if (String(config.method).toLowerCase() !== 'get') {
        await ensureCsrfToken()
    }

    return config
})

// Before createInertiaApp: a popup's back must reach our listener before
// Inertia's, which is added in there (useBackCloses.ts says why).
installBackCloses()

createInertiaApp({
    /*
      The brand is appended, unless the page has already put it in its own
      title. The Dutch homepage leads with "GiftCoves verlanglijsten" on
      purpose, and appending the name to that prints it twice in one tab.
    */
    title: (title) => {
        if (!title) {
            return appName
        }

        return title.includes(appName) ? title : `${title} · ${appName}`
    },

    resolve: async (name) => {
        const pages = import.meta.glob('./Pages/**/*.tsx')
        const page = pages[`./Pages/${name}.tsx`]

        if (!page) {
            throw new Error(`Inertia page not found: ./Pages/${name}.tsx`)
        }

        const module = (await page()) as {
            default: { layout?: (page: ReactElement) => ReactElement }
        }

        // Every page gets the site chrome unless it opts out. Pages that set
        // their own `layout` (the gift wizard, shared list views) keep it.
        module.default.layout ??= (page) => <Layout>{page}</Layout>

        return module
    },

    setup({ el, App, props }) {
        /*
          The outbound-click conversion, armed once for the document.

          Here rather than in a component because it is one delegated listener
          for every outbound link on the site — see analytics.ts. The id travels
          in the shared props, so an environment without Ads configured (staging,
          local) passes null and nothing is installed at all.
        */
        installClickOutConversion(
            (props.initialPage.props.analytics as { adsConversion?: string | null } | undefined)
                ?.adsConversion ?? null,
        )

        // Server-rendered markup exists for SEO-critical pages, so hydrate
        // rather than replace it where it is present.
        if (el.hasChildNodes()) {
            hydrateRoot(el, <App {...props} />)
        } else {
            createRoot(el).render(<App {...props} />)
        }
    },

    progress: {
        color: '#d32f2f',
    },
})

/*
  Page views for the pages the browser never reloaded.

  The gtag snippet in app.blade.php reports the document it shipped with, and
  that is the only report it will ever make: Inertia swaps the page component
  and pushes history without a navigation, so a visitor who lands on the
  homepage and reads four guides is one page view and a 100% bounce rate.

  The first fire is skipped rather than sent — `gtag('config', ...)` has already
  counted the landing page, and counting it twice inflates exactly the page that
  matters most. `navigate` fires on the initial page as well, so the URL it
  started on is what gets compared against.

  Nothing here checks consent. `window.gtag` exists only if the shell rendered
  the tag or the banner loaded it, and both of those already required a yes.
*/
let lastReportedUrl = window.location.pathname + window.location.search

/**
 * Keep the canonical link pointing at the page you are actually on.
 *
 * The Blade shell renders <link rel="canonical"> once, and Inertia's <Head>
 * manages only the title — so without this the tag keeps advertising whichever
 * page was loaded from the server, for the whole session.
 *
 * This is not a tidiness fix. **iOS share sheets read the canonical link in
 * preference to the address bar**, so tapping through to a product and sharing
 * it sent the entry page's URL: WhatsApp received a previous link and drew that
 * page's card. It reads exactly like a caching problem, which is where two
 * hours went before the head was suspected. Reported 2026-09-02.
 *
 * og:url is written alongside for coherence rather than need — scrapers fetch
 * the HTML fresh and never see this DOM — because a head where one URL is
 * current and its neighbour is stale is a trap for whoever reads it next.
 */
function updateCanonical(canonical: unknown): void {
    if (typeof canonical !== 'string' || canonical === '') {
        return
    }

    document.querySelector<HTMLLinkElement>('link[rel="canonical"]')?.setAttribute('href', canonical)
    document.querySelector<HTMLMetaElement>('meta[property="og:url"]')?.setAttribute('content', canonical)
}

/*
  The address of the GET visit in flight, for the challenge fallback below:
  Inertia's httpException event carries the response but not the URL asked for.
*/
let visitingUrl: string | null = null

/*
  Visits somebody made that are still under way, told apart from the requests a page makes
  by itself after it is shown (deferred props: the shops' current price, the Amazon row).
*/
const visiting = new Set<string>()

// The page a visit leaves, for the feedback form's "which page" (previousPath.ts).
router.on('start', (event) => {
    if (event.detail.visit.deferredProps) return

    visiting.add(event.detail.visit.id)
    visitingUrl = event.detail.visit.method === 'get' ? event.detail.visit.url.href : null

    if (event.detail.visit.method === 'get') {
        rememberLeaving(window.location.pathname)
    }
})

router.on('finish', (event) => {
    visiting.delete(event.detail.visit.id)
})

/*
  A request the page made by itself was refused (the throttle for visitors outside the Benelux
  answers 429, 2026-12-27) or failed. The page is complete without it, so nothing is shown:
  Inertia's error dialog would cover a page that loaded fine.
*/
router.on('httpException', (event) => {
    if (visiting.size === 0) {
        event.preventDefault()
    }
})

/*
  A Cloudflare challenge answers an Inertia visit with its own HTML page
  (403, `cf-mitigated: challenge`). Inertia would show that page in its error
  dialog, where the challenge cannot be solved, so the click seems to do
  nothing. Load the address as a normal page instead: the visitor sees the
  challenge, passes it, and lands on what they clicked. Search pages with long
  terms are challenged for everyone (the giftcoves.com custom rules), so this
  is a normal path, not an edge case. GET only: a form post must not be
  repeated as a GET.
*/
router.on('httpException', (event) => {
    const { response } = event.detail

    if (visiting.size === 0 || visitingUrl === null || response.headers['x-inertia'] !== undefined || response.headers['cf-mitigated'] !== 'challenge') {
        return
    }

    event.preventDefault()
    window.location.href = visitingUrl
})

router.on('navigate', (event) => {
    updateCanonical(event.detail.page.props.canonical)

    /*
      A first sign-in lands here as a full document load, so this is the
      initial navigate event, before the page-view check below decides the
      landing page is already counted. The conversion is not a page view and
      is reported regardless.
    */
    const signUp = (event.detail.page.props.flash as { signUp?: string | null } | undefined)?.signUp
    if (typeof signUp === 'string' && signUp !== '') {
        reportSignUp(signUp)
    }

    const url = window.location.pathname + window.location.search

    if (url === lastReportedUrl) {
        return
    }

    lastReportedUrl = url

    /*
      One frame late, on purpose. Inertia's <Head> writes document.title while
      the new page renders, which is after this event — reading it now would
      attribute every page view to the title of the page being left.
    */
    requestAnimationFrame(reportPageView)
})
