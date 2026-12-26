<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Market;
use App\Enums\VoucherStatus;
use App\Http\Middleware\TrackAnonymousIdentity;
use App\Mail\VoucherLinksMail;
use App\Models\AnonymousIdentity;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Auth\IdentityMerger;
use App\Services\Vouchers\VoucherBook;
use App\Services\Vouchers\VoucherRefused;
use App\Support\Owner;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Vouchers end to end on the server side. docs/features/vouchers.md. */
class VoucherTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Voucher, 1: string} */
    private function make(array $input = [], Market $market = Market::BeNl): array
    {
        return app(VoucherBook::class)->make($market, new Owner(null, null), $input + [
            'to_name' => 'Lena',
            'from_name' => 'Sam',
            'promise' => 'Eén zelfgemaakte lasagne',
        ]);
    }

    private function book(): VoucherBook
    {
        return app(VoucherBook::class);
    }

    #[Test]
    public function making_one_leads_to_the_givers_page_with_the_receivers_link(): void
    {
        $response = $this->post('/be-nl/vouchers', [
            'to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt op bed', 'until' => '',
        ]);

        $voucher = Voucher::query()->sole();
        $response->assertRedirect();
        $this->assertStringContainsString('/be-nl/vouchers/g/', (string) $response->headers->get('Location'));
        $this->assertSame(VoucherStatus::Made, $voucher->status);
        // Shorter since 2026-12-26: 12 symbols for the receiver, 16 for the giver.
        $this->assertSame(12, strlen($voucher->token));
        $this->assertSame(16, strlen($voucher->giver_key));

        $this->get((string) $response->headers->get('Location'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Vouchers/Show')
                ->where('side', 'giver')
                ->where('receiverUrl', url('/be-nl/vouchers/v/'.$voucher->token)));
    }

    #[Test]
    public function the_giver_picks_a_design_and_both_pages_carry_it(): void
    {
        // Owner, 2026-12-26: ticket, scratch card, envelope and tag, with a pick.
        foreach (['scratch', 'envelope', 'tag', 'ticket'] as $design) {
            $this->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt op bed', 'design' => $design])->assertRedirect();
            $voucher = Voucher::query()->where('design', $design)->sole();

            $this->get('/be-nl/vouchers/v/'.$voucher->token)
                ->assertInertia(fn ($page) => $page->where('voucher.design', $design)->where('voucher.promise', ''));
        }

        // Left out, it is the ticket every voucher was before.
        $this->post('/be-nl/vouchers', ['to_name' => 'Noor', 'from_name' => 'Sam', 'promise' => 'Een wandeling']);
        $this->assertSame('ticket', Voucher::query()->where('to_name', 'Noor')->sole()->fresh()->design);

        $this->post('/be-nl/vouchers', ['to_name' => 'Ada', 'from_name' => 'Sam', 'promise' => 'Een wandeling', 'design' => 'balloon'])
            ->assertSessionHasErrors('design');
        $this->assertSame(0, Voucher::query()->where('to_name', 'Ada')->count());
    }

    #[Test]
    public function the_receivers_page_shows_the_ticket_without_the_givers_controls_and_changes_nothing(): void
    {
        [$voucher] = $this->make();

        $response = $this->get('/be-nl/vouchers/v/'.$voucher->token);
        $this->assertStringContainsString('noindex, nofollow', (string) $response->getContent());
        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Vouchers/Show')
                ->where('side', 'receiver')
                ->where('voucher.status', 'made')
                ->missing('receiverUrl')
                ->missing('urls.withdraw'));

        $this->assertSame(VoucherStatus::Made, $voucher->fresh()->status);
    }

    #[Test]
    public function the_whole_life_of_a_voucher_from_both_sides(): void
    {
        [$voucher, $key] = $this->make();
        $v = '/be-nl/vouchers/v/'.$voucher->token;
        $g = '/be-nl/vouchers/g/'.$key;

        $this->post($v.'/open')->assertRedirect();
        $this->assertSame(VoucherStatus::Opened, $voucher->fresh()->status);
        $this->assertNotNull($voucher->fresh()->opened_at);

        $this->post($v.'/redeem', ['date' => now('Europe/Brussels')->addWeek()->format('Y-m-d')])->assertSessionHas('success');
        $this->assertSame(VoucherStatus::RedemptionRequested, $voucher->fresh()->status);

        $this->post($g.'/agree', ['date' => now('Europe/Brussels')->addDays(8)->format('Y-m-d')]);
        $this->assertSame(VoucherStatus::DateAgreed, $voucher->fresh()->status);

        $this->post($v.'/done');
        $fresh = $voucher->fresh();
        $this->assertSame(VoucherStatus::Fulfilled, $fresh->status);
        $this->assertSame('receiver', $fresh->fulfilled_by);

        $this->assertSame(
            ['made', 'opened', 'redemption_requested', 'date_agreed', 'fulfilled'],
            DB::table('voucher_events')->orderBy('id')->pluck('event')->all(),
        );
    }

    #[Test]
    public function it_happened_needs_no_formal_redemption_and_the_giver_may_say_it(): void
    {
        [$voucher, $key] = $this->make();
        $this->book()->open($voucher);

        $this->post('/be-nl/vouchers/g/'.$key.'/done');

        $this->assertSame(VoucherStatus::Fulfilled, $voucher->fresh()->status);
        $this->assertSame('giver', $voucher->fresh()->fulfilled_by);
    }

    #[Test]
    public function an_unopened_voucher_cannot_be_redeemed_or_marked_done(): void
    {
        [$voucher, $key] = $this->make();

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/redeem')->assertSessionHas('error');
        $this->post('/be-nl/vouchers/g/'.$key.'/done')->assertSessionHas('error');
        $this->assertSame(VoucherStatus::Made, $voucher->fresh()->status);
    }

    #[Test]
    public function opening_again_changes_nothing_even_after_it_was_asked_for(): void
    {
        [$voucher] = $this->make();
        $this->book()->open($voucher);
        $openedAt = $voucher->fresh()->opened_at;
        $this->book()->redeem($voucher->fresh(), null);

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open')->assertSessionMissing('error');
        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open')->assertSessionMissing('error');

        $this->assertSame(VoucherStatus::RedemptionRequested, $voucher->fresh()->status);
        $this->assertEquals($openedAt, $voucher->fresh()->opened_at);
        $this->assertSame(1, DB::table('voucher_events')->where('event', 'opened')->count());
    }

    #[Test]
    public function the_giver_can_take_it_back_only_while_it_is_unopened(): void
    {
        [$a, $keyA] = $this->make();
        $this->post('/be-nl/vouchers/g/'.$keyA.'/withdraw')->assertSessionHas('success');
        $this->assertSame(VoucherStatus::Withdrawn, $a->fresh()->status);
        $this->post('/be-nl/vouchers/v/'.$a->token.'/open')->assertSessionHas('error');
        $this->assertSame(VoucherStatus::Withdrawn, $a->fresh()->status);

        [$b, $keyB] = $this->make();
        $this->book()->open($b);
        $this->post('/be-nl/vouchers/g/'.$keyB.'/withdraw')->assertSessionHas('error');
        $this->assertSame(VoucherStatus::Opened, $b->fresh()->status);
    }

    #[Test]
    public function a_move_made_from_an_out_of_date_copy_sees_the_newer_status(): void
    {
        // Two people at the same moment: the giver's page still says "made"
        // while the receiver has just opened it. The lock re-reads the row,
        // so the withdrawal is refused instead of overwriting the opening.
        [$voucher] = $this->make();
        $stale = Voucher::query()->findOrFail($voucher->id);

        $this->book()->open($voucher);

        $this->expectException(VoucherRefused::class);
        $this->book()->withdraw($stale);
    }

    #[Test]
    public function a_stale_double_tap_of_the_same_move_is_harmless(): void
    {
        [$voucher] = $this->make();
        $this->book()->open($voucher);
        $first = Voucher::query()->findOrFail($voucher->id);
        $second = Voucher::query()->findOrFail($voucher->id);

        $this->book()->fulfil($first, 'receiver');
        $this->book()->fulfil($second, 'giver');

        $this->assertSame('receiver', $voucher->fresh()->fulfilled_by);
        $this->assertSame(1, DB::table('voucher_events')->where('event', 'fulfilled')->count());
    }

    #[Test]
    public function it_expires_after_the_last_local_day_without_any_job_running(): void
    {
        $this->travelTo(now()->setTimezone('Europe/Brussels')->setDate(2027, 3, 1)->setTime(12, 0));
        [$voucher] = $this->make(['until' => '2027-03-28']);

        // 28 March 23:59 in Brussels (summer time from that night): still fine.
        $this->travelTo(CarbonImmutable::parse('2027-03-28 23:59:00', 'Europe/Brussels'));
        $this->get('/be-nl/vouchers/v/'.$voucher->token)->assertInertia(fn ($p) => $p->where('voucher.status', 'made'));

        // One minute later it is over.
        $this->travelTo(CarbonImmutable::parse('2027-03-29 00:00:00', 'Europe/Brussels'));
        $this->get('/be-nl/vouchers/v/'.$voucher->token)
            ->assertInertia(fn ($p) => $p->where('voucher.status', 'expired')->where('voucher.until', '2027-03-28'));
        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open')->assertSessionHas('error');
    }

    #[Test]
    public function a_voucher_that_was_asked_for_is_owed_even_after_its_end_date(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-05-01 12:00:00', 'Europe/Brussels'));
        [$voucher, $key] = $this->make(['until' => '2027-05-02']);
        $this->book()->open($voucher);
        $this->book()->redeem($voucher->fresh(), null);

        $this->travelTo(CarbonImmutable::parse('2027-06-01 12:00:00', 'Europe/Brussels'));
        $this->artisan('bc:expire-vouchers')->assertSuccessful();
        $this->assertSame(VoucherStatus::RedemptionRequested, $voucher->fresh()->status);

        $this->post('/be-nl/vouchers/g/'.$key.'/agree', ['date' => '2027-06-05']);
        $this->assertSame(VoucherStatus::DateAgreed, $voucher->fresh()->status);
    }

    #[Test]
    public function the_nightly_command_stores_expiry_and_deletes_long_finished_vouchers(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01 12:00:00', 'UTC'));
        [$soon] = $this->make(['until' => '2027-01-02']);
        [$open] = $this->make();
        [$done] = $this->make();
        $this->book()->open($done);
        $this->book()->fulfil($done->fresh(), 'giver');

        $this->travelTo(CarbonImmutable::parse('2027-01-05 12:00:00', 'UTC'));
        $this->artisan('bc:expire-vouchers')->assertSuccessful();
        $this->assertSame(VoucherStatus::Expired, $soon->fresh()->status);
        $this->assertSame(VoucherStatus::Made, $open->fresh()->status);

        $this->travelTo(CarbonImmutable::parse('2027-04-10 12:00:00', 'UTC'));
        $this->artisan('bc:expire-vouchers')->assertSuccessful();
        $this->assertNull($done->fresh());
        $this->assertNull($soon->fresh());
        $this->assertNotNull($open->fresh());
        // The counts stay, and they never held a name or a text.
        $this->assertSame(['id', 'market', 'event', 'created_at'], array_keys((array) DB::table('voucher_events')->first()));
    }

    #[Test]
    public function the_texts_refuse_web_addresses_and_impossible_dates(): void
    {
        $base = ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt'];

        $this->post('/be-nl/vouchers', ['promise' => 'Claim je prijs op https://example.com'] + $base)->assertSessionHasErrors('promise');
        $this->post('/be-nl/vouchers', ['note' => 'kijk op bit.ly/abc'] + $base)->assertSessionHasErrors('note');
        $this->post('/be-nl/vouchers', ['until' => now()->subDays(2)->format('Y-m-d')] + $base)->assertSessionHasErrors('until');
        $this->post('/be-nl/vouchers', ['until' => now()->addYears(3)->format('Y-m-d')] + $base)->assertSessionHasErrors('until');
        $this->post('/be-nl/vouchers', ['to_name' => str_repeat('a', 41)] + $base)->assertSessionHasErrors('to_name');

        $this->assertSame(0, Voucher::query()->count());
    }

    #[Test]
    public function a_wrong_link_finds_nothing(): void
    {
        [$voucher] = $this->make();

        $this->get('/be-nl/vouchers/v/'.str_repeat('a', 32))->assertNotFound();
        $this->get('/be-nl/vouchers/g/'.$voucher->token)->assertNotFound();
        // The receiver's token is not the giver's key.
        $this->post('/be-nl/vouchers/g/'.$voucher->token.'/withdraw')->assertNotFound();
        // The language switch: the same voucher in another language (2026-12-26).
        $this->get('/en/vouchers/v/'.$voucher->token)->assertOk();
        $this->get('/de/vouchers/v/'.$voucher->token)->assertNotFound();
    }

    #[Test]
    public function the_pages_exist_on_every_voucher_market(): void
    {
        // French and Spanish since 2026-12-26; all five markets now.
        foreach (['be-nl', 'nl-nl', 'en', 'be-fr', 'es'] as $market) {
            $this->get('/'.$market.'/vouchers')->assertOk();
            $this->get('/'.$market.'/vouchers/new')->assertOk();
        }
    }

    #[Test]
    public function a_shared_link_shows_the_voucher_card_and_not_the_promise(): void
    {
        // WhatsApp builds its preview from these tags (owner, 2026-12-26: no
        // image when sharing). The card is one image per language, so the
        // voucher's link is never in an image address.
        [$voucher] = $this->make(['promise' => 'Geheime verrassing']);
        $html = (string) $this->get('/be-nl/vouchers/v/'.$voucher->token)->getContent();

        $this->assertMatchesRegularExpression('~<meta property="og:image" content="[^"]*/cards/voucher-nl\.png~', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Sam heeft een bon voor je">', $html);
        $this->assertStringContainsString('<meta property="og:description" content="Scheur het papier eraf', $html);
        $this->assertStringNotContainsString('Geheime verrassing', $html);
        $this->assertStringNotContainsString($voucher->token.'.png', $html);
        $this->assertFileExists(public_path('cards/voucher-nl.png'));

        $this->assertStringContainsString('/cards/voucher-en.png', (string) $this->get('/en/vouchers')->getContent());
    }

    #[Test]
    public function the_unprefixed_address_goes_to_the_visitors_market(): void
    {
        $this->withHeader('Accept-Language', 'nl-BE')->get('/vouchers')
            ->assertRedirect('/be-nl/vouchers')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    #[Test]
    public function a_market_without_vouchers_is_sent_to_the_english_pages(): void
    {
        // Every market has them now; the fallback stays for a market added later.
        config()->set('giftcoves.vouchers.markets', ['be-nl', 'nl-nl', 'en']);
        $this->withHeader('Accept-Language', 'es-ES')->get('/vouchers')->assertRedirect('/en/vouchers');
        $this->withHeader('Accept-Language', 'fr-BE')->get('/vouchers')->assertRedirect('/en/vouchers');
    }

    #[Test]
    public function the_givers_list_shows_their_own_vouchers_only(): void
    {
        $visitor = AnonymousIdentity::create(['last_seen_at' => now()]);
        $this->withCookie(TrackAnonymousIdentity::COOKIE, (string) $visitor->getKey());

        $this->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt']);
        $this->make(['to_name' => 'Someone else']);
        $this->assertSame($visitor->getKey(), Voucher::query()->where('to_name', 'Lena')->value('owner_anon_id'));

        $this->get('/be-nl/vouchers')->assertInertia(fn ($p) => $p->where('mineCount', 1));
        $this->get('/be-nl/vouchers/mine')->assertInertia(fn ($p) => $p->component('Vouchers/Mine')->has('sent', 1)->where('sent.0.name', 'Lena')->has('received', 0));
    }

    #[Test]
    public function the_links_mail_goes_to_the_address_given_and_the_address_is_kept_encrypted(): void
    {
        // Since 2026-12-26 the links mail is the first of the updates the
        // giver asked for, so the address is kept, encrypted, for those.
        Mail::fake();
        [$voucher, $key] = $this->make();

        $this->post('/be-nl/vouchers/g/'.$key.'/mail', ['email' => 'sam@example.com'])->assertSessionHas('success');

        Mail::assertQueued(VoucherLinksMail::class, fn (VoucherLinksMail $m) => $m->hasTo('sam@example.com')
            && str_contains($m->giverUrl, $key)
            && str_contains($m->receiverUrl, $voucher->token)
            && $m->stopUrl !== null);
        $this->assertStringNotContainsString('sam@example.com', json_encode(Voucher::query()->first()->getAttributes()));
        $this->assertStringNotContainsString('sam@example.com', (string) DB::table('voucher_followers')->value('email'));
    }

    #[Test]
    public function a_report_is_kept_once_and_changes_nothing_else(): void
    {
        [$voucher] = $this->make();

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/report')->assertSessionHas('status');
        $first = $voucher->fresh()->reported_at;
        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/report');

        $this->assertNotNull($first);
        $this->assertEquals($first, $voucher->fresh()->reported_at);
        $this->assertSame(VoucherStatus::Made, $voucher->fresh()->status);
    }

    #[Test]
    public function return_the_favour_opens_the_maker_with_the_names_swapped(): void
    {
        $this->get('/be-nl/vouchers/new?to=Sam&from=Lena')
            ->assertOk()
            ->assertInertia(fn ($p) => $p->component('Vouchers/Make')->where('prefill.to', 'Sam')->where('prefill.from', 'Lena'));
    }

    #[Test]
    public function signing_in_brings_vouchers_made_before_into_the_account(): void
    {
        $visitor = AnonymousIdentity::create(['last_seen_at' => now()]);
        [$voucher] = app(VoucherBook::class)->make(Market::BeNl, new Owner(null, $visitor), [
            'to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt',
        ]);
        $user = User::factory()->create();

        app(IdentityMerger::class)->merge($visitor, $user);

        $this->assertSame($user->id, $voucher->fresh()->owner_user_id);
        $this->assertNull($voucher->fresh()->owner_anon_id);
    }
}
