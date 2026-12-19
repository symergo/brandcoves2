<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Crawlers;
use Closure;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * At most a few search pages loaded straight from outside the site at once (owner, 2026-12-19).
 *
 * On 2026-12-19 a scraper on residential addresses (US, GB, CA, some NL) loaded about
 * 4,000 search pages an hour, terms of one to three words built from product titles,
 * so PAGE_LOAD_WORDS and LONG_TERM in SearchController no longer shortened them. It
 * passes Cloudflare's challenges, spreads over hundreds of addresses (so a limit per
 * address never fills) and starts every request as a new visitor (about one new
 * anonymous identity per search), so a limit per session does not fill either. Each
 * search costs about 2 s of database time; the database sat at 240% CPU and the
 * server at a load of 5 on 6 cores.
 *
 * So this caps what that path can cost, whoever is behind it: a page load of a search
 * takes one of a few slots and keeps it until the page is rendered. A request that
 * finds every slot taken waits a moment, then gets a short 503 with Retry-After.
 * Not limited, because they are not this path or are worth the cost:
 *  - a search typed inside the site (an Inertia visit, `X-Inertia: true`), and the
 *    page's own follow-up requests, which are Inertia requests too;
 *  - Google and Bing (Crawlers::isSearchEngine): the pages they index;
 *  - a signed-in user, or a visitor who sends the site's own `bc_visitor` cookie back.
 *
 * Slots are cache locks (Redis in production), so they hold across processes, and
 * each expires by itself if a request dies holding one.
 */
final class LimitSearchPageLoads
{
    /** Cache key of slot N. */
    public const SLOT = 'bc:search-page-load:slot:';

    /** A slot left behind by a request that died frees itself after this. */
    private const SLOT_SECONDS = 60;

    private const POLL_MS = 100;

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::applies($request)) {
            return $next($request);
        }

        $lock = $this->takeSlot();

        if ($lock === null) {
            return $this->busy();
        }

        try {
            return $next($request);
        } finally {
            $lock->release();
        }
    }

    public static function applies(Request $request): bool
    {
        return $request->isMethodSafe()
            && $request->header('X-Inertia') !== 'true'
            && ! Crawlers::isSearchEngine($request->userAgent())
            // A visitor who sends the site's own cookie back has been here before; the
            // scraper never does (one new identity per search on 2026-12-19).
            && ! $request->cookies->has(TrackAnonymousIdentity::COOKIE)
            && $request->user() === null;
    }

    private function takeSlot(): ?Lock
    {
        $slots = max(1, (int) config('giftcoves.search.page_load_slots'));
        $deadline = microtime(true) + max(0, (int) config('giftcoves.search.page_load_wait_ms')) / 1000;

        do {
            foreach (range(1, $slots) as $slot) {
                $lock = Cache::lock(self::SLOT.$slot, self::SLOT_SECONDS);

                if ($lock->get()) {
                    return $lock;
                }
            }

            if (microtime(true) >= $deadline) {
                return null;
            }

            usleep(self::POLL_MS * 1000);
        } while (true);
    }

    private function busy(): Response
    {
        [$title, $text] = match (substr(app()->getLocale(), 0, 2)) {
            'nl' => ['Even druk', 'Het is nu erg druk. Probeer het over een halve minuut opnieuw.'],
            'fr' => ['Un instant', 'Il y a beaucoup de monde en ce moment. Réessayez dans une trentaine de secondes.'],
            default => ['One moment', 'It is very busy right now. Please try again in about half a minute.'],
        };

        $html = '<!doctype html><html><head><meta charset="utf-8"><meta name="robots" content="noindex">'
            .'<meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).'</title></head>'
            .'<body style="font-family:system-ui,sans-serif;max-width:32rem;margin:4rem auto;padding:0 1rem">'
            .'<h1>'.e($title).'</h1><p>'.e($text).'</p><p><a href="/">giftcoves.com</a></p></body></html>';

        return response($html, 503, [
            'Retry-After' => '30',
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
