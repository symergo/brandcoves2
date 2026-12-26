<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Vouchers\WrappedLink;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** What a voucher may wrap, and how the receiver is shown where it goes. */
class WrappedLinkTest extends TestCase
{
    #[Test]
    public function an_ordinary_https_link_is_kept_as_given(): void
    {
        $url = 'https://www.ticketmaster.be/event/bazart-2027?seat=12&row=4#tickets';

        $this->assertSame($url, WrappedLink::clean('  '.$url.' '));
        $this->assertSame('ticketmaster.be', WrappedLink::host($url));
    }

    /** @return array<string, array{string}> */
    public static function refused(): array
    {
        return [
            'plain http' => ['http://example.com/tickets'],
            'javascript' => ['javascript:alert(1)'],
            'data' => ['data:text/html,<script>alert(1)</script>'],
            'no scheme' => ['www.example.com/tickets'],
            // Reads as bol.com, goes to evil.example.
            'user in front of the host' => ['https://bol.com@evil.example/login'],
            'user and password' => ['https://a:b@example.com/'],
            'an IP address' => ['https://192.168.1.1/router'],
            'an IPv6 address' => ['https://[::1]/'],
            'localhost' => ['https://localhost/admin'],
            'a .local name' => ['https://printer.local/'],
            'no dot' => ['https://intranet/'],
            'a space' => ['https://example.com/a b'],
            'empty' => [''],
            'too long' => ['https://example.com/'.str_repeat('a', WrappedLink::MAX_LENGTH)],
        ];
    }

    #[Test]
    #[DataProvider('refused')]
    public function some_links_are_never_wrapped(string $url): void
    {
        $this->assertNull(WrappedLink::clean($url));
    }

    #[Test]
    public function a_look_alike_host_is_shown_in_its_ascii_form(): void
    {
        // "pаypal.com" with a Cyrillic а: shown as xn--, not as paypal.com.
        $url = "https://p\u{0430}ypal.com/login";

        $this->assertNotNull(WrappedLink::clean($url));
        $this->assertStringStartsWith('xn--', WrappedLink::host($url));
    }

    #[Test]
    public function an_international_name_is_shown_too(): void
    {
        $this->assertSame('xn--bcher-kva.example', WrappedLink::host('https://www.bücher.example/'));
    }
}
