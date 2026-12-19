<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\LimitSearchPageLoads;
use App\Http\Middleware\TrackAnonymousIdentity;
use App\Models\AnonymousIdentity;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SearchPageLoadLimitTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36';

    private const GOOGLE = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    protected function setUp(): void
    {
        parent::setUp();

        config(['giftcoves.search.page_load_slots' => 1, 'giftcoves.search.page_load_wait_ms' => 0]);
    }

    private function takeTheOnlySlot(): Lock
    {
        $lock = Cache::lock(LimitSearchPageLoads::SLOT.'1', 60);
        $this->assertTrue($lock->get());

        return $lock;
    }

    #[Test]
    public function a_page_load_gets_the_page_while_a_slot_is_free_and_gives_the_slot_back(): void
    {
        $this->withHeader('User-Agent', self::CHROME)->get('/be-nl/zoek/lego')->assertOk();
        $this->withHeader('User-Agent', self::CHROME)->get('/be-nl/search?q=lego')->assertOk();

        // Released after the response: it can be taken again.
        $this->takeTheOnlySlot()->release();
    }

    #[Test]
    public function a_page_load_finding_every_slot_taken_gets_a_short_503(): void
    {
        $lock = $this->takeTheOnlySlot();

        foreach (['/be-nl/zoek/lego', '/be-fr/recherche/lego', '/en/search?q=lego'] as $url) {
            $this->withHeader('User-Agent', self::CHROME)->get($url)
                ->assertStatus(503)
                ->assertHeader('Retry-After', '30')
                ->assertHeader('X-Robots-Tag', 'noindex');
        }

        $this->withHeader('User-Agent', self::CHROME)->get('/be-nl/zoek/lego')->assertSee('Even druk');

        $lock->release();
    }

    #[Test]
    public function searches_inside_the_site_search_engines_and_returning_visitors_are_not_limited(): void
    {
        $lock = $this->takeTheOnlySlot();

        // Google and Bing: the pages they index.
        $this->withHeader('User-Agent', self::GOOGLE)->get('/be-nl/zoek/lego')->assertOk();

        // A search typed inside the site is an Inertia visit.
        $this->withHeaders(['User-Agent' => self::CHROME, 'X-Inertia' => 'true'])
            ->get('/be-nl/zoek/lego')
            // Without an asset version Inertia answers 409; what matters is no 503.
            ->assertStatus(409);

        // A visitor who sends the site's own cookie back.
        $identity = AnonymousIdentity::create(['last_seen_at' => now()]);
        $this->flushHeaders()->withHeader('User-Agent', self::CHROME)
            ->withCookie(TrackAnonymousIdentity::COOKIE, (string) $identity->getKey())
            ->get('/be-nl/zoek/lego')
            ->assertOk();

        $lock->release();
    }

    #[Test]
    public function other_pages_are_not_limited(): void
    {
        $lock = $this->takeTheOnlySlot();

        $this->withHeader('User-Agent', self::CHROME)->get('/be-nl/about')->assertOk();

        $lock->release();
    }
}
