<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Market;
use App\Models\SearchLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * What the search log refuses to remember.
 *
 * The log is the demand signal behind the buying guides and the popular
 * searches page, and on 2026-09-08 five in six of its rows were crawler-minted
 * strings of product-title fragments. The rule that keeps them out is the
 * model's, so every caller gets it.
 */
class SearchLogTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_ordinary_query_is_logged(): void
    {
        SearchLog::record('draadloze koptelefoon', Market::BeNl, 12);

        $this->assertDatabaseHas('search_log', ['query' => 'draadloze koptelefoon', 'market' => 'be-nl']);
    }

    #[Test]
    public function a_six_word_query_is_still_a_query(): void
    {
        // "cadeau voor mijn moeder van 70" is what a person types.
        SearchLog::record('cadeau voor mijn moeder van 70', Market::BeNl, 40);

        $this->assertDatabaseCount('search_log', 1);
    }

    #[Test]
    public function a_query_over_sixty_characters_is_not_logged(): void
    {
        SearchLog::record(str_repeat('koptelefoon ', 6), Market::En, 3);

        $this->assertDatabaseCount('search_log', 0);
    }

    #[Test]
    public function a_query_of_more_than_six_words_is_not_logged(): void
    {
        // Under sixty characters, so only the word rule catches it.
        SearchLog::record('apple find bluetooth tracker ipx7 waterproof grey', Market::En, 9);

        $this->assertDatabaseCount('search_log', 0);
    }

    #[Test]
    public function a_crawler_search_is_not_logged(): void
    {
        // The short steps of a crawler's walk through search links look like
        // queries; the user agent is the only thing that tells them apart.
        // Each carries the session cookie, so the cookie rule lets it through
        // and only the user agent can keep it out of the log.
        $cookie = (string) config('session.cookie');

        $this->withCookie($cookie, 'x')
            ->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
            ->get('/en/search?q=headphones')
            ->assertOk();
        $this->withCookie($cookie, 'x')
            ->withHeader('User-Agent', 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)')
            ->get('/en/search?q=headphones')
            ->assertOk();
        $this->withCookie($cookie, 'x')
            ->withHeader('User-Agent', 'python-requests/2.32')
            ->get('/en/search?q=headphones')
            ->assertOk();

        $this->assertDatabaseCount('search_log', 0);
    }

    #[Test]
    public function a_browser_search_is_logged(): void
    {
        $this->withCookie((string) config('session.cookie'), 'a-visitor-who-has-been-here-before')
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1');

        // Typed in the search box of a page already open: an Inertia visit.
        $version = (string) $this->get('/en/search')->viewData('page')['version'];
        $this->get('/en/search?q=headphones', ['X-Inertia' => 'true', 'X-Inertia-Version' => $version])
            ->assertOk();

        $this->assertDatabaseHas('search_log', ['query' => 'headphones', 'market' => 'en']);
    }

    #[Test]
    public function a_page_load_of_a_search_address_is_not_logged(): void
    {
        // The crawler of 2026-12-07: cookies, a browser user agent, and every
        // search a page load of /zoek/<words>. A person's search is made inside
        // the site, as an Inertia visit.
        $this->withCookie((string) config('session.cookie'), 'a-crawler-that-keeps-cookies')
            ->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0 Safari/537.36')
            ->get('/be-nl/zoek/comfydo-wooltime-easy-rose')
            ->assertOk();

        $this->assertDatabaseCount('search_log', 0);
    }

    #[Test]
    public function a_request_without_the_session_cookie_is_not_logged(): void
    {
        // A crawler that does not announce itself still keeps no cookies. The
        // price is a person's very first search after landing from elsewhere.
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Safari/537.36')
            ->get('/en/search?q=headphones')
            ->assertOk();

        $this->assertDatabaseCount('search_log', 0);
    }
}
