<?php

declare(strict_types=1);

namespace App\Services\Vouchers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Is a wrapped link known to be malware or phishing? Google's Web Risk
 * (uris:search), the commercial form of the Safe Browsing lists Chrome warns
 * with; the free Safe Browsing API may not be used by a commercial site.
 * First 100,000 lookups a month are free.
 *
 * Off until a key is set (`services.web_risk.key`): then every link counts as
 * unchecked and the other rules (WrappedLink, the report button) still hold.
 * When Google does not answer in time the link passes too: a slow lookup must
 * not stop somebody wrapping concert tickets, and the link is checked again
 * when the receiver tears it open.
 */
final class LinkSafety
{
    private const THREATS = ['MALWARE', 'SOCIAL_ENGINEERING', 'UNWANTED_SOFTWARE'];

    public static function enabled(): bool
    {
        return (string) config('services.web_risk.key') !== '';
    }

    /** True when Google lists the link as harmful. */
    public function isUnsafe(string $url): bool
    {
        if (! self::enabled()) {
            return false;
        }

        // An answer is cached for an hour: the receiver's tear and a reload
        // ask once, and a link that turns bad is caught within the hour. A
        // failed lookup is not cached, so an outage is not remembered as safe.
        $cacheKey = 'voucher-link-risk:'.hash('sha256', $url);
        $cached = Cache::get($cacheKey);

        if (is_bool($cached)) {
            return $cached;
        }

        try {
            $query = http_build_query(['uri' => $url, 'key' => (string) config('services.web_risk.key')]);
            foreach (self::THREATS as $threat) {
                $query .= '&threatTypes='.$threat;
            }

            $response = Http::timeout(3)->connectTimeout(2)->get('https://webrisk.googleapis.com/v1/uris:search?'.$query);
        } catch (Throwable $e) {
            Log::warning('Web Risk lookup failed', ['error' => $e->getMessage()]);

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Web Risk lookup failed', ['status' => $response->status()]);

            return false;
        }

        $unsafe = $response->json('threat') !== null;
        Cache::put($cacheKey, $unsafe, 3600);

        return $unsafe;
    }
}
