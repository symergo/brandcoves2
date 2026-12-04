<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\IdentityKind;
use App\Enums\Market;
use App\Models\BrandStat;
use App\Models\ProductGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The hand-off to Amazon, on the two pages that carry it.
 *
 * The interesting assertions here are all about *absence*. A link that appears
 * where it should not is a visible bug somebody reports; a link that is present
 * but untagged, or tagged for the wrong marketplace, renders identically to a
 * working one and is only discovered by an Associates report that never fills
 * up. So the tag and the storefront are asserted together, per market.
 */
class AmazonSearchCtaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_search_sidebar_carries_the_term_and_the_market_tag(): void
    {
        $this->get('/nl-nl/search?q=koptelefoon')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('amazonSearch.host', 'www.amazon.nl')
                // amazon.nl untagged since 2026-11-30 (owner), amazon.com.be too (below)
                ->where('amazonSearch.url', 'https://www.amazon.nl/s?k=koptelefoon')
                // Amazon's mark in the banner opens the storefront's front page (2026-11-22)
                ->where('amazonSearch.home', 'https://www.amazon.nl/')
            );

        $this->get('/be-nl/search?q=koptelefoon')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('amazonSearch.host', 'www.amazon.com.be')
                ->where('amazonSearch.url', 'https://www.amazon.com.be/s?k=koptelefoon')
                ->where('amazonSearch.home', 'https://www.amazon.com.be/')
            );

        // A tag set again (Coolify or the admin) goes on both links.
        config(['giftcoves.amazon_search.markets.be-nl.tag' => 'giftcoves05-21', 'giftcoves.amazon_search.markets.be-fr.tag' => 'giftcoves05-21']);
        $this->get('/be-nl/search?q=koptelefoon')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('amazonSearch.url', 'https://www.amazon.com.be/s?k=koptelefoon&tag=giftcoves05-21')
                ->where('amazonSearch.home', 'https://www.amazon.com.be/?tag=giftcoves05-21')
            );
    }

    #[Test]
    public function the_disclosure_reaches_every_page_of_a_market_that_carries_amazon_links(): void
    {
        /*
         * The Associates programme requires its statement where the links are,
         * and an Amazon link is not only on the search page: a Cove's prose can
         * carry one, so any page can. The footer is the one place on all of
         * them, so the layout is told per market rather than per page.
         *
         * `be-fr` is the case that prompted this. It has carried a tagged
         * Amazon link since the CTA shipped, and the terms page it would
         * otherwise rely on exists in English and Dutch only.
         */
        // No tag, nothing earned, so nothing to disclose: "we earn" would not be
        // true. en links to amazon.de untagged; nl-nl, be-nl and be-fr to amazon.nl
        // and amazon.com.be untagged since 2026-11-30 (owner).
        foreach (['en', 'nl-nl', 'be-nl', 'be-fr'] as $market) {
            $this->get("/{$market}")
                ->assertOk()
                ->assertInertia(fn ($page) => $page->where('amazonAssociate', false));
        }

        // With a tag set again, the disclosure comes back on both Belgian markets.
        config(['giftcoves.amazon_search.markets.be-nl.tag' => 'giftcoves05-21', 'giftcoves.amazon_search.markets.be-fr.tag' => 'giftcoves05-21']);
        foreach (['be-nl', 'be-fr'] as $market) {
            $this->get("/{$market}")
                ->assertOk()
                ->assertInertia(fn ($page) => $page->where('amazonAssociate', true));
        }
    }

    #[Test]
    public function every_language_carries_the_disclosure_in_its_own_words(): void
    {
        // Amazon's wording, per marketplace language. English on a French page
        // satisfies nobody: not the reader, and not the programme.
        foreach (['en', 'nl', 'fr', 'es'] as $language) {
            $line = (string) ((require lang_path("{$language}/site.php"))['footer']['amazon'] ?? '');

            $this->assertNotSame('', trim($line), "{$language} has no Amazon disclosure");
            $this->assertStringContainsString('Amazon', $line);
        }
    }

    #[Test]
    public function a_market_without_a_storefront_gets_no_link(): void
    {
        $this->get('/es/search?q=auriculares')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('amazonSearch', null));
    }

    /**
     * The search page before anything is typed offers no link. It used to
     * offer the bare storefront under "try searching on Amazon"; the owner
     * asked for it only when there is a term (2026-09-12), because a hand-off
     * exists to answer a question we could not, and there was no question yet.
     */
    #[Test]
    public function a_search_with_no_term_offers_no_amazon_link(): void
    {
        $this->get('/nl-nl/search')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('amazonSearch', null));
    }

    /**
     * The brand page hands across the brand plus whatever term chips are
     * narrowing it — not "Sony" when the visitor has clicked down to Sony
     * headphones.
     */
    #[Test]
    public function the_brand_page_searches_the_brand_and_its_narrowing_terms(): void
    {
        // A tag set here: be-nl has none of its own since 2026-11-30.
        config(['giftcoves.amazon_search.markets.be-nl.tag' => 'giftcoves05-21', 'giftcoves.amazon_search.markets.be-fr.tag' => 'giftcoves05-21']);

        BrandStat::query()->create([
            'market' => Market::BeNl->value,
            'brand' => 'Aurex',
            'slug' => 'aurex',
            'aliases' => ['Aurex'],
            'product_count' => 5,
            'merchant_count' => 2,
            'computed_at' => now(),
        ]);

        $this->get('/be-nl/brand/aurex')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('amazonSearch.url', 'https://www.amazon.com.be/s?k=Aurex&tag=giftcoves05-21')
            );

        $this->get('/be-nl/brand/aurex?q=koptelefoon')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('amazonSearch.url', 'https://www.amazon.com.be/s?k=Aurex%20koptelefoon&tag=giftcoves05-21')
            );
    }

    #[Test]
    public function the_product_page_searches_the_barcode(): void
    {
        // A tag set here: be-nl has none of its own since 2026-11-30.
        config(['giftcoves.amazon_search.markets.be-nl.tag' => 'giftcoves05-21', 'giftcoves.amazon_search.markets.be-fr.tag' => 'giftcoves05-21']);

        $group = ProductGroup::factory()->create([
            'market' => Market::BeNl,
            'identity_kind' => IdentityKind::Ean,
            'identity_key' => '8712345678901',
        ]);

        $this->get("/be-nl/p/{$group->id}/{$group->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('amazonSearch.url', 'https://www.amazon.com.be/s?k=8712345678901&tag=giftcoves05-21')
            );
    }

    /**
     * A group identified by a folded title has no barcode, and a title search
     * on Amazon returns the accessories and the previous generation rather than
     * this product. No link is the truthful answer.
     */
    #[Test]
    public function a_product_without_a_barcode_gets_no_link(): void
    {
        $group = ProductGroup::factory()->create([
            'market' => Market::BeNl,
            'identity_kind' => IdentityKind::Title,
            'identity_key' => 'sony|wh 1000xm5 draadloze koptelefoon',
        ]);

        $this->get("/be-nl/p/{$group->id}/{$group->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('amazonSearch', null));
    }
}
