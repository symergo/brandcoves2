<?php

declare(strict_types=1);

namespace App\Services\Vouchers;

/**
 * A link somebody wraps in a voucher (Wrap Anything): what we accept, and how
 * the receiver is shown where it goes.
 *
 * The receiver trusts the ticket because a friend sent it, which is exactly
 * what a phishing link would borrow. So the rules are about what the receiver
 * sees before they click:
 * - https only, like every outgoing link on the site (invariant 5): no
 *   javascript:, data: or plain http.
 * - No user name or password in the address: "https://bol.com@evil.example"
 *   goes to evil.example while it reads as bol.com.
 * - A real host name with a dot, not an IP address or localhost.
 * - The host is shown in its ASCII form, so a look-alike made of other
 *   alphabets ("pаypal.com" with a Cyrillic a) shows as xn--… instead.
 */
final class WrappedLink
{
    public const MAX_LENGTH = 2000;

    /** The cleaned link, or null when it may not be wrapped. */
    public static function clean(string $input): ?string
    {
        $url = trim($input);

        if ($url === '' || mb_strlen($url) > self::MAX_LENGTH || preg_match('/\s/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false || strtolower($parts['scheme'] ?? '') !== 'https') {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = self::asciiHost($parts['host'] ?? '');

        if ($host === null || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false) {
            return null;
        }

        if (! str_contains($host, '.') || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            return null;
        }

        return $url;
    }

    /** The host as the receiver is shown it: lowercase ASCII, without "www.". */
    public static function host(string $url): string
    {
        $host = self::asciiHost((string) parse_url($url, PHP_URL_HOST)) ?? '';

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    private static function asciiHost(string $host): ?string
    {
        $host = rtrim(strtolower($host), '.');

        if ($host === '') {
            return null;
        }

        $ascii = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);

        return $ascii === false || $ascii === '' ? null : $ascii;
    }
}
