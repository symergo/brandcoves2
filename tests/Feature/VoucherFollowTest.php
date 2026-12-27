<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Market;
use App\Http\Middleware\TrackAnonymousIdentity;
use App\Mail\VoucherActivityMail;
use App\Mail\VoucherLinksMail;
use App\Models\AnonymousIdentity;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherFollower;
use App\Services\Auth\IdentityMerger;
use App\Services\Vouchers\VoucherBook;
use App\Services\Vouchers\VoucherNotifier;
use App\Support\Owner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Vouchers: e-mail updates and "Mijn bonnen" (owner, 2026-12-26).
 * docs/features/vouchers.md, "E-mail updates" and "Mijn bonnen".
 */
class VoucherFollowTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Voucher, 1: string} */
    private function make(array $input = []): array
    {
        return app(VoucherBook::class)->make(Market::BeNl, new Owner(null, null), $input + [
            'to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'EÃ©n zelfgemaakte lasagne',
        ]);
    }

    private function visitor(): AnonymousIdentity
    {
        $visitor = AnonymousIdentity::create(['last_seen_at' => now()]);
        $this->withCookie(TrackAnonymousIdentity::COOKIE, (string) $visitor->getKey());

        return $visitor;
    }

    #[Test]
    public function an_address_in_the_maker_gets_the_links_and_is_stored_encrypted(): void
    {
        Mail::fake();

        $this->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt', 'email' => 'Sam@Example.com'])
            ->assertSessionHas('success', __('site.vouchers.giver.made_signed_in'));

        $follower = VoucherFollower::query()->sole();
        $this->assertSame('giver', $follower->side);
        $this->assertSame('Sam@Example.com', $follower->email);
        $this->assertStringNotContainsString('Example.com', (string) DB::table('voucher_followers')->value('email'));
        $this->assertSame(VoucherFollower::hashEmail('sam@example.com'), $follower->email_hash);
        // A new address: signed in at once, so the voucher is on the account and
        // the mail needs no "Add to my vouchers" button.
        Mail::assertQueued(VoucherLinksMail::class, fn ($m) => $m->hasTo('Sam@Example.com') && $m->claimUrl === null);

        // Left empty: nothing stored, nothing sent.
        $this->post('/be-nl/logout');
        $this->post('/be-nl/vouchers', ['to_name' => 'Noor', 'from_name' => 'Sam', 'promise' => 'Ontbijt', 'email' => '']);
        $this->assertSame(1, VoucherFollower::query()->count());
        Mail::assertQueuedCount(1);
    }

    #[Test]
    public function the_giver_hears_once_when_it_is_opened_and_when_it_is_asked_for(): void
    {
        Mail::fake();
        [$voucher] = $this->make();
        $book = app(VoucherBook::class);
        app(VoucherNotifier::class)->follow($voucher, 'giver', 'sam@example.com');

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open');
        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open');
        Mail::assertQueued(VoucherActivityMail::class, 1);
        Mail::assertQueued(VoucherActivityMail::class, fn ($m) => $m->event === 'opened'
            && $m->subjectLine === 'Lena heeft je bon geopend'
            && str_contains($m->pageUrl, '/vouchers/g/')
            && ! str_contains($m->render(), 'lasagne'));

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/redeem', ['date' => now()->addWeek()->format('Y-m-d')]);
        Mail::assertQueued(VoucherActivityMail::class, fn ($m) => $m->event === 'asked_date');

        // The giver's own move (agreeing) does not mail the giver.
        $book->agree($voucher->fresh(), now()->addWeek()->format('Y-m-d'));
        Mail::assertQueued(VoucherActivityMail::class, 2);
    }

    #[Test]
    public function the_receiver_can_follow_once_it_is_open_and_hears_the_day(): void
    {
        Mail::fake();
        [$voucher, $key] = $this->make();

        // Closed: the receiver page offers no updates yet, and the POST does nothing.
        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/follow', ['email' => 'lena@example.com']);
        $this->assertSame(0, VoucherFollower::query()->count());

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open');
        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/follow', ['email' => 'lena@example.com'])->assertSessionHas('success');
        Mail::assertQueued(VoucherActivityMail::class, fn ($m) => $m->event === 'following' && str_contains($m->pageUrl, '/vouchers/v/'.$voucher->token));

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/redeem');
        $this->post('/be-nl/vouchers/g/'.$key.'/agree', ['date' => now()->addDays(3)->format('Y-m-d')]);
        Mail::assertQueued(VoucherActivityMail::class, fn ($m) => $m->event === 'agreed' && $m->hasTo('lena@example.com') && str_starts_with($m->subjectLine, 'Sam koos een dag'));
    }

    #[Test]
    public function the_signed_stop_link_ends_the_mail_and_an_unsigned_one_does_nothing(): void
    {
        [$voucher] = $this->make();
        Mail::fake();
        app(VoucherNotifier::class)->follow($voucher, 'giver', 'sam@example.com');
        $follower = VoucherFollower::query()->sole();

        $this->get('/be-nl/vouchers/stop/'.$follower->id)->assertForbidden();
        $this->assertSame(1, VoucherFollower::query()->count());

        // The one-click POST a mail client sends, with no session or CSRF token.
        $this->post(URL::signedRoute('vouchers.stop', ['market' => 'be-nl', 'follower' => $follower->id]))->assertRedirect('/be-nl/vouchers');
        $this->assertSame(0, VoucherFollower::query()->count());
    }

    #[Test]
    public function one_side_takes_three_addresses_and_the_same_address_once(): void
    {
        Mail::fake();
        [$voucher, $key] = $this->make();

        $notifier = app(VoucherNotifier::class);

        foreach (['a@example.com', 'b@example.com', 'c@example.com', 'A@example.com'] as $email) {
            $this->assertTrue($notifier->follow($voucher, 'giver', $email));
        }
        $this->assertSame(3, VoucherFollower::query()->count());
        Mail::assertQueuedCount(3);

        $this->assertFalse($notifier->follow($voucher, 'giver', 'd@example.com'));
        $this->assertSame(3, VoucherFollower::query()->count());

        // The route says so, and is itself limited to three tries per ten minutes.
        $this->post('/be-nl/vouchers/g/'.$key.'/mail', ['email' => 'd@example.com'])->assertSessionHas('error');
    }

    #[Test]
    public function a_member_is_not_asked_and_the_account_address_is_used(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'member@example.com']);

        $this->actingAs($user)->get('/be-nl/vouchers/new')->assertInertia(fn ($p) => $p->where('accountEmail', 'member@example.com'));
        // No box, no field: whatever else is sent, the account's address is used.
        $this->actingAs($user)->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt', 'email' => 'other@example.com'])
            ->assertSessionHas('success', __('site.vouchers.giver.made_following'));

        $this->assertSame('member@example.com', VoucherFollower::query()->sole()->email);
        $voucher = Voucher::query()->sole();
        $this->assertSame($user->id, $voucher->owner_user_id);
        $this->actingAs($user)->get('/be-nl/vouchers/mine')
            ->assertInertia(fn ($p) => $p->has('sent', 1)->where('sent.0.name', 'Lena'));
        Mail::assertQueued(VoucherLinksMail::class, fn ($m) => $m->hasTo('member@example.com') && $m->claimUrl === null);
        $this->assertSame(0, User::query()->where('email', 'other@example.com')->count());
    }

    #[Test]
    public function mijn_bonnen_lists_what_this_browser_opened_still_sealed_until_then(): void
    {
        [$voucher] = $this->make();
        $visitor = $this->visitor();

        $this->get('/be-nl/vouchers/mine')->assertInertia(fn ($p) => $p->has('received', 0)->where('signedIn', false));

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open');
        $this->assertSame($visitor->getKey(), $voucher->fresh()->receiver_anon_id);
        $this->get('/be-nl/vouchers/mine')->assertInertia(fn ($p) => $p->has('received', 1)
            ->where('received.0.name', 'Sam')
            ->where('received.0.line', 'EÃ©n zelfgemaakte lasagne'));

        // Signing in takes it into the account.
        $user = User::factory()->create();
        app(IdentityMerger::class)->merge($visitor, $user);
        $this->assertSame($user->id, $voucher->fresh()->receiver_user_id);
        $this->assertNull($voucher->fresh()->receiver_anon_id);
    }

    #[Test]
    public function a_typed_address_alone_never_fills_an_account_list_the_mail_button_does(): void
    {
        Mail::fake();
        $me = User::factory()->create(['email' => 'me@example.com']);

        // A stranger (or me, on another device) types my address.
        $this->post('/be-nl/vouchers', ['to_name' => 'Noor', 'from_name' => 'Sam', 'promise' => 'Ontbijt', 'email' => 'ME@example.com'])
            ->assertSessionHas('success', __('site.vouchers.giver.made_existing'));
        $this->assertGuest();
        $this->actingAs($me)->get('/be-nl/vouchers/mine')->assertInertia(fn ($p) => $p->has('sent', 0));
        $this->post('/be-nl/logout');

        $claim = null;
        Mail::assertQueued(VoucherLinksMail::class, function ($m) use (&$claim) {
            $claim = $m->claimUrl;

            return $m->hasTo('ME@example.com') && $m->claimUrl !== null;
        });

        // Opening the link (a mail scanner does) changes nothing.
        $this->get($claim)->assertOk()->assertInertia(fn ($p) => $p->component('Vouchers/Claim')->where('usable', true)->where('name', 'Noor'));
        $this->assertGuest();
        $this->assertNull(Voucher::query()->sole()->owner_user_id);

        // The button: signed in as the mailbox's account, voucher on its list.
        $voucher = Voucher::query()->sole();
        $this->post($claim)->assertRedirect('/be-nl/vouchers/g/'.$voucher->giver_key)->assertSessionHas('success', __('site.vouchers.claim.done'));
        $this->assertAuthenticatedAs($me);
        $this->assertSame($me->id, $voucher->fresh()->owner_user_id);
        $this->get('/be-nl/vouchers/mine')->assertInertia(fn ($p) => $p->has('sent', 1)->where('sent.0.name', 'Noor'));

        // One use.
        $this->post('/be-nl/logout');
        $this->post($claim)->assertSessionHas('error', __('site.vouchers.claim.used'));
        $this->assertGuest();
        $this->get($claim)->assertInertia(fn ($p) => $p->where('usable', false));
    }

    #[Test]
    public function the_claim_link_needs_its_signature(): void
    {
        Mail::fake();
        [$voucher] = $this->make();
        app(VoucherNotifier::class)->follow($voucher, 'giver', 'sam@example.com');
        $id = VoucherFollower::query()->sole()->getKey();

        $this->get('/be-nl/vouchers/claim/'.$id)->assertForbidden();
        $this->post('/be-nl/vouchers/claim/'.$id)->assertForbidden();
        $this->assertNull(VoucherFollower::query()->sole()->claimed_at);
    }

    #[Test]
    public function a_signed_in_receiver_hears_the_day_without_being_asked(): void
    {
        Mail::fake();
        [$voucher] = $this->make();
        $lena = User::factory()->create(['email' => 'lena@example.com']);

        $this->actingAs($lena)->post('/be-nl/vouchers/v/'.$voucher->token.'/open');

        $this->assertSame('lena@example.com', VoucherFollower::query()->where('side', 'receiver')->sole()->email);
        $this->assertSame($lena->id, $voucher->fresh()->receiver_user_id);
        Mail::assertQueued(VoucherActivityMail::class, fn ($m) => $m->event === 'following' && $m->hasTo('lena@example.com') && $m->claimUrl === null);
        $this->actingAs($lena)->get('/be-nl/vouchers/v/'.$voucher->token)->assertInertia(fn ($p) => $p->where('following', true));
    }

    #[Test]
    public function the_giver_opening_their_own_link_signed_in_gets_no_receiver_mail(): void
    {
        Mail::fake();
        $sam = User::factory()->create(['email' => 'sam@example.com']);
        $this->actingAs($sam)->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt']);
        $voucher = Voucher::query()->sole();

        $this->actingAs($sam)->post('/be-nl/vouchers/v/'.$voucher->token.'/open');

        $this->assertSame(0, VoucherFollower::query()->where('side', 'receiver')->count());
        $this->assertNull($voucher->fresh()->receiver_user_id);
    }

    #[Test]
    public function keep_it_with_google_comes_back_to_the_voucher_and_follows_it(): void
    {
        Mail::fake();
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        [$voucher] = $this->make();

        // Closed: nothing to keep yet.
        $this->get('/be-nl/vouchers/v/'.$voucher->token.'/google')->assertNotFound();

        app(VoucherBook::class)->open($voucher);
        $this->get('/be-nl/vouchers/v/'.$voucher->token.'/google')->assertRedirect('/be-nl/auth/google');
        $this->assertSame('/be-nl/vouchers/v/'.$voucher->token, parse_url((string) session('url.intended'), PHP_URL_PATH));

        // What the Google callback does: signs in, then the intended page.
        $lena = User::factory()->create(['email' => 'lena@example.com']);
        $this->actingAs($lena)->get('/be-nl/vouchers/v/'.$voucher->token)->assertOk();

        $this->assertSame('lena@example.com', VoucherFollower::query()->where('side', 'receiver')->sole()->email);
        $this->assertSame($lena->id, $voucher->fresh()->receiver_user_id);
    }

    #[Test]
    public function the_giver_trying_their_own_link_is_not_its_receiver(): void
    {
        $visitor = $this->visitor();
        $this->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt']);
        $voucher = Voucher::query()->sole();

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open');
        $this->assertNull($voucher->fresh()->receiver_anon_id);
        $this->assertSame($visitor->getKey(), $voucher->fresh()->owner_anon_id);
    }

    #[Test]
    public function looking_at_the_page_does_not_use_up_the_mail_limit(): void
    {
        // Found 2026-12-26: every plain throttle shared one counter per IP,
        // so page views counted against "3 mails per 10 minutes".
        Mail::fake();
        [$voucher] = $this->make();
        for ($i = 0; $i < 5; $i++) {
            $this->get('/be-nl/vouchers/v/'.$voucher->token)->assertOk();
        }
        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open');

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/follow', ['email' => 'lena@example.com'])->assertSessionHas('success');
    }

    #[Test]
    public function a_signed_in_person_following_the_link_gets_it_on_their_list(): void
    {
        // Owner, 2026-12-26: "when someone clicks a link and is logged in,
        // add the voucher to her/his list". Looking changes nothing else.
        [$voucher, $key] = $this->make();
        $lena = User::factory()->create();

        $this->actingAs($lena)->get('/be-nl/vouchers/v/'.$voucher->token)->assertOk();
        $this->assertSame($lena->id, $voucher->fresh()->receiver_user_id);
        $this->assertSame('made', $voucher->fresh()->status->value);
        $this->actingAs($lena)->get('/be-nl/vouchers/mine')->assertInertia(fn ($p) => $p->has('received', 1)->where('received.0.line', ''));

        // A second account following the same link does not take it over.
        $other = User::factory()->create();
        $this->actingAs($other)->get('/be-nl/vouchers/v/'.$voucher->token);
        $this->assertSame($lena->id, $voucher->fresh()->receiver_user_id);

        // The giver's link puts it on the giver's account.
        $sam = User::factory()->create();
        $this->actingAs($sam)->get('/be-nl/vouchers/g/'.$key)->assertOk();
        $this->assertSame($sam->id, $voucher->fresh()->owner_user_id);
        $this->actingAs($sam)->get('/be-nl/vouchers/mine')->assertInertia(fn ($p) => $p->has('sent', 1));
    }

    #[Test]
    public function the_giver_trying_their_own_link_signed_in_does_not_receive_it(): void
    {
        Mail::fake();
        $sam = User::factory()->create(['email' => 'sam@example.com']);
        [$voucher] = $this->make();
        app(VoucherNotifier::class)->follow($voucher, 'giver', 'sam@example.com');

        $this->actingAs($sam)->get('/be-nl/vouchers/v/'.$voucher->token)->assertOk();
        $this->assertNull($voucher->fresh()->receiver_user_id);
    }

    #[Test]
    public function the_ticket_code_does_not_give_away_the_link(): void
    {
        [$voucher] = $this->make();
        $this->get('/be-nl/vouchers/v/'.$voucher->token)->assertInertia(fn ($p) => $p->where('voucher.code', fn ($code) => strlen($code) === 6
            && ! str_starts_with($voucher->token, $code)));
    }

    #[Test]
    public function signing_in_from_mijn_bonnen_goes_through_the_site_sign_in(): void
    {
        $this->get('/be-nl/vouchers/sign-in')->assertRedirect('/be-nl/login');
        $user = User::factory()->create();
        $this->actingAs($user)->get('/be-nl/vouchers/sign-in')->assertRedirect('/be-nl/vouchers/mine');
    }

    #[Test]
    public function a_new_address_in_the_maker_signs_the_guest_in_unconfirmed(): void
    {
        Mail::fake();

        $this->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt', 'email' => 'Sam@Example.com'])
            ->assertSessionHas('success', __('site.vouchers.giver.made_signed_in'));

        $user = User::query()->whereRaw('lower(email) = ?', ['sam@example.com'])->sole();
        $this->assertAuthenticatedAs($user);
        // Unconfirmed: typing an address proves nothing, so the site sends it
        // none of its own mail until a sign-in link is pressed.
        $this->assertNull($user->email_verified_at);
        $this->assertSame('Sam', $user->name);
        $this->assertSame((int) $user->id, (int) Voucher::query()->sole()->owner_user_id);
    }

    #[Test]
    public function an_address_that_has_an_account_is_never_signed_in_by_typing_it(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['email' => 'sam@example.com']);

        $this->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt', 'email' => 'SAM@example.com'])
            ->assertSessionHas('success', __('site.vouchers.giver.made_existing'));

        $this->assertGuest();
        $this->assertNull(Voucher::query()->sole()->owner_user_id);
        // Not on their list either, until they press the button in the mail.
        $this->actingAs($owner)->get('/be-nl/vouchers/mine')
            ->assertInertia(fn ($page) => $page->has('sent', 0));
    }

    #[Test]
    public function a_new_address_from_the_receiver_signs_them_in_with_the_voucher_received(): void
    {
        Mail::fake();
        [$voucher] = $this->make();
        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/open');

        $this->post('/be-nl/vouchers/v/'.$voucher->token.'/follow', ['email' => 'lena@example.com'])
            ->assertSessionHas('success', __('site.vouchers.activity.following_signed_in'));

        $user = User::query()->where('email', 'lena@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame((int) $user->id, (int) $voucher->fresh()->receiver_user_id);
        $this->assertNull($voucher->fresh()->owner_user_id);
    }

    #[Test]
    public function signed_in_already_a_typed_address_changes_nobody(): void
    {
        Mail::fake();
        $me = User::factory()->create(['email' => 'me@example.com']);

        $this->actingAs($me)->post('/be-nl/vouchers/v/'.$this->make()[0]->token.'/open');
        $this->actingAs($me)->post('/be-nl/vouchers', ['to_name' => 'Lena', 'from_name' => 'Sam', 'promise' => 'Ontbijt', 'email' => 'other@example.com']);

        $this->assertAuthenticatedAs($me);
        $this->assertSame(0, User::query()->where('email', 'other@example.com')->count());
    }

    #[Test]
    public function the_receivers_mail_button_says_use_this_voucher_the_givers_says_keep(): void
    {
        // Owner, 2026-12-27: "Claim should be: use this voucher". A giver does not use it.
        $mail = fn (bool $receiver) => (new VoucherActivityMail('Je bon', 'following', ['name' => 'Sam'], 'https://x.test/p',
            'https://x.test/s', 'nl', 'https://x.test/c', $receiver))->render();

        $this->assertStringContainsString('Gebruik deze bon', $mail(true));
        $this->assertStringNotContainsString('Bewaar bij Mijn bonnen', $mail(true));
        $this->assertStringContainsString('Bewaar bij Mijn bonnen', $mail(false));
    }

    #[Test]
    public function the_mails_draw_the_ticket_and_never_the_promise(): void
    {
        // Owner, 2026-12-27: "Voucher emails should have same layout as vouchers".
        Mail::fake();
        [$voucher] = $this->make();
        app(VoucherNotifier::class)->follow($voucher, 'giver', 'sam@example.com');
        app(VoucherNotifier::class)->follow($voucher, 'receiver', 'lena@example.com');

        $check = function ($mail) use ($voucher): bool {
            $html = $mail->render();
            $this->assertStringContainsString($voucher->ticketCode(), $html);
            $this->assertStringContainsString($voucher->to_name, $html);
            $this->assertStringContainsString('#ffd60a', $html);
            // Free text would let anybody mail their own words to any address.
            $this->assertStringNotContainsString($voucher->promise, $html);

            return true;
        };
        Mail::assertQueued(VoucherLinksMail::class, $check);
        Mail::assertQueued(VoucherActivityMail::class, $check);
    }
}
