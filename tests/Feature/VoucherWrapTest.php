<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Market;
use App\Enums\VoucherStatus;
use App\Models\Voucher;
use App\Services\Vouchers\VoucherBook;
use App\Services\Vouchers\VoucherRefused;
use App\Support\Owner;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Wrap Anything: a link in a voucher, torn open. docs/features/vouchers.md. */
class VoucherWrapTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = 'https://www.ticketmaster.be/event/bazart-2027?seat=12';

    /** @return array{0: Voucher, 1: string} */
    private function wrap(string $link = self::LINK, string $line = ''): array
    {
        return app(VoucherBook::class)->make(Market::BeNl, new Owner(null, null), [
            'to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => $line, 'link' => $link,
        ]);
    }

    #[Test]
    public function wrapping_a_link_stores_it_encrypted_and_counts_it_apart(): void
    {
        $response = $this->post('/be-nl/vouchers', [
            'kind' => 'link', 'to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => '', 'link' => self::LINK,
        ]);

        $response->assertRedirect();
        $voucher = Voucher::query()->sole();
        $this->assertSame('link', $voucher->kind);
        $this->assertSame(self::LINK, $voucher->link);
        $this->assertSame('', $voucher->promise);
        $this->assertNull($voucher->expires_at);
        $this->assertNotSame(self::LINK, DB::table('vouchers')->value('link'));
        $this->assertSame('made_link', DB::table('voucher_events')->value('event'));

        // The giver sees what they wrapped.
        $this->get((string) $response->headers->get('Location'))
            ->assertInertia(fn ($p) => $p->where('voucher.link', self::LINK)->where('voucher.host', 'ticketmaster.be'));
    }

    #[Test]
    public function the_receiver_gets_the_link_only_after_tearing_it_open(): void
    {
        [$voucher] = $this->wrap(line: 'Twee tickets voor Bazart');
        $page = '/be-nl/vouchers/v/'.$voucher->token;

        $before = $this->get($page)->assertOk();
        $before->assertInertia(fn ($p) => $p->where('voucher.kind', 'link')->where('voucher.link', null)->where('voucher.host', null));
        $this->assertStringNotContainsString('ticketmaster', (string) $before->getContent());
        // Nor the line: the surprise is not in the page source either.
        $this->assertStringNotContainsString('Bazart', (string) $before->getContent());

        $this->post($page.'/open')->assertRedirect();

        $this->get($page)->assertInertia(fn ($p) => $p
            ->where('voucher.status', 'opened')
            ->where('voucher.link', self::LINK)
            ->where('voucher.host', 'ticketmaster.be')
            ->where('voucher.promise', 'Twee tickets voor Bazart'));
    }

    #[Test]
    public function a_withdrawn_link_is_never_shown_to_the_receiver(): void
    {
        [$voucher] = $this->wrap();
        app(VoucherBook::class)->withdraw($voucher);

        $this->get('/be-nl/vouchers/v/'.$voucher->token)->assertInertia(fn ($p) => $p->where('voucher.link', null));
    }

    #[Test]
    public function a_wrapped_link_has_no_asking_no_day_and_no_it_happened(): void
    {
        [$voucher, $key] = $this->wrap();
        $book = app(VoucherBook::class);
        $book->open($voucher);

        foreach ([fn () => $book->redeem($voucher->fresh(), null), fn () => $book->fulfil($voucher->fresh(), 'receiver')] as $move) {
            try {
                $move();
                $this->fail('A wrapped link moved past opened.');
            } catch (VoucherRefused) {
            }
        }

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/done')->assertSessionHas('error');
        $this->post('/be-nl/vouchers/g/'.$key.'/done')->assertSessionHas('error');
        $this->assertSame(VoucherStatus::Opened, $voucher->fresh()->status);
    }

    #[Test]
    public function a_bad_link_or_an_end_date_is_refused_and_nothing_is_made(): void
    {
        $base = ['kind' => 'link', 'to_name' => 'Lena', 'from_name' => 'Sam'];

        $this->post('/be-nl/vouchers', $base + ['link' => 'http://example.com'])->assertSessionHasErrors('link');
        $this->post('/be-nl/vouchers', $base + ['link' => 'https://bol.com@evil.example/'])->assertSessionHasErrors('link');
        $this->post('/be-nl/vouchers', $base + ['link' => ''])->assertSessionHasErrors('link');
        $this->post('/be-nl/vouchers', $base + ['link' => self::LINK, 'until' => '2027-06-01'])->assertSessionHasErrors('until');
        // A promise cannot carry a link on the side.
        $this->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt', 'link' => self::LINK])
            ->assertSessionHasErrors('link');
        // The line stays free of web addresses, as on a promise.
        $this->post('/be-nl/vouchers', $base + ['link' => self::LINK, 'promise' => 'zie www.evil.example'])->assertSessionHasErrors('promise');

        $this->assertSame(0, Voucher::query()->count());
    }

    #[Test]
    public function without_a_key_google_is_never_asked(): void
    {
        config(['services.web_risk.key' => '']);
        Http::preventStrayRequests();

        $this->post('/be-nl/vouchers', ['kind' => 'link', 'to_name' => 'Lena', 'from_name' => 'Sam', 'link' => self::LINK])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Voucher::query()->count());
    }

    #[Test]
    public function a_link_google_lists_as_harmful_is_not_wrapped(): void
    {
        config(['services.web_risk.key' => 'test-key']);
        Http::fake(['webrisk.googleapis.com/*' => Http::response(['threat' => ['threatTypes' => ['SOCIAL_ENGINEERING']]])]);

        $this->post('/be-nl/vouchers', ['kind' => 'link', 'to_name' => 'Lena', 'from_name' => 'Sam', 'link' => self::LINK])
            ->assertSessionHasErrors('link');
        $this->assertSame(0, Voucher::query()->count());
        Http::assertSent(fn ($request) => str_contains($request->url(), 'threatTypes=SOCIAL_ENGINEERING')
            && str_contains($request->url(), 'uri='.urlencode(self::LINK)));
    }

    #[Test]
    public function a_link_that_turned_bad_is_held_back_at_the_tear_and_reported(): void
    {
        [$voucher] = $this->wrap();
        app(VoucherBook::class)->open($voucher);

        config(['services.web_risk.key' => 'test-key']);
        Http::fake(['webrisk.googleapis.com/*' => Http::response(['threat' => ['threatTypes' => ['MALWARE']]])]);

        $this->get('/be-nl/vouchers/v/'.$voucher->token)
            ->assertInertia(fn ($p) => $p->where('voucher.link', null)->where('voucher.linkBlocked', true));
        $this->assertNotNull($voucher->fresh()->reported_at);
    }

    #[Test]
    public function google_not_answering_does_not_stop_a_gift_and_is_not_remembered(): void
    {
        config(['services.web_risk.key' => 'test-key']);
        Http::fake(['webrisk.googleapis.com/*' => Http::sequence()->push('', 503)->push([], 200)]);

        $this->post('/be-nl/vouchers', ['kind' => 'link', 'to_name' => 'Lena', 'from_name' => 'Sam', 'link' => self::LINK])
            ->assertSessionHasNoErrors();
        $voucher = Voucher::query()->sole();
        app(VoucherBook::class)->open($voucher);

        // The failure was not cached: the tear asks again.
        $this->get('/be-nl/vouchers/v/'.$voucher->token)->assertInertia(fn ($p) => $p->where('voucher.link', self::LINK));
        Http::assertSentCount(2);
    }

    #[Test]
    public function an_opened_link_is_kept_a_year_then_pruned(): void
    {
        [$old] = $this->wrap();
        [$recent] = $this->wrap();
        app(VoucherBook::class)->open($old);
        app(VoucherBook::class)->open($recent);
        Voucher::query()->whereKey($old->getKey())->update(['opened_at' => now()->subDays(366)]);
        Voucher::query()->whereKey($recent->getKey())->update(['opened_at' => now()->subDays(200)]);

        $this->assertSame(1, app(VoucherBook::class)->prune(CarbonImmutable::now()));
        $this->assertNull(Voucher::query()->find($old->getKey()));
        $this->assertNotNull(Voucher::query()->find($recent->getKey()));
    }

    #[Test]
    public function the_maker_opens_on_wrapping_with_wrap_1(): void
    {
        $this->get('/be-nl/vouchers/new?wrap=1')->assertInertia(fn ($p) => $p->where('prefill.kind', 'link'));
        $this->get('/be-nl/vouchers/new')->assertInertia(fn ($p) => $p->where('prefill.kind', 'promise'));
    }
}
