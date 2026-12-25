<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vouchers: a promise one person makes another ("one home-made lasagne"),
 * sent as a link, opened by tearing off a ticket stub, redeemed and marked
 * as having happened. See docs/features/vouchers.md.
 *
 * - `vouchers`: one row per voucher. No account is needed on either side, so
 *   each side holds its own secret link: the receiver's `token` (long,
 *   random, kept as is so the giver's page can show it again) and the giver's
 *   key, looked up by its hash and kept encrypted for the giver's own list. The giver's own browser
 *   identity or account (`owner_*`) only powers the "my vouchers" list.
 * - `voucher_events`: one row per thing that happened (made, sent, opened,
 *   redeemed, fulfilled...), with the market and nothing else about the
 *   people, so the counts per market can be read without consent and without
 *   names or texts (the measuring section of the brief).
 *
 * `status` is a string with a CHECK, never a Postgres enum (CLAUDE.md,
 * conventions): phase 2 adds `transferred` with one constraint swap. All
 * times are UTC; the page shows them in the visitor's own time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('market', 8);
            $table->string('token', 48)->unique();
            $table->string('giver_key_hash', 64)->unique();
            // The same key, encrypted with the app key, so the giver's own
            // "my vouchers" list can link to the giver page on this browser.
            $table->text('giver_key');
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('owner_anon_id')->nullable();

            $table->string('kind', 16)->default('promise');
            $table->string('to_name', 40);
            $table->string('from_name', 40);
            $table->string('promise', 200);
            $table->string('note', 300)->nullable();
            $table->string('theme', 16)->default('yellow');
            $table->jsonb('options')->default('{}');

            $table->string('status', 24)->default('made');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('redemption_requested_at')->nullable();
            $table->date('proposed_date')->nullable();
            $table->date('agreed_date')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->string('fulfilled_by', 8)->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->timestamps();

            $table->index('owner_user_id');
            $table->foreign('owner_anon_id')->references('id')->on('anonymous_identities')->nullOnDelete();
            $table->index('owner_anon_id');
            $table->index(['status', 'expires_at']);
        });

        DB::statement("ALTER TABLE vouchers ADD CONSTRAINT vouchers_status_check CHECK (status IN ('made','opened','redemption_requested','date_agreed','fulfilled','expired','withdrawn'))");
        DB::statement("ALTER TABLE vouchers ADD CONSTRAINT vouchers_kind_check CHECK (kind IN ('promise'))");
        DB::statement("ALTER TABLE vouchers ADD CONSTRAINT vouchers_fulfilled_by_check CHECK (fulfilled_by IS NULL OR fulfilled_by IN ('giver','receiver'))");
        DB::statement("ALTER TABLE vouchers ADD CONSTRAINT vouchers_market_check CHECK (market IN ('be-nl','be-fr','nl-nl','en','es'))");

        Schema::create('voucher_events', function (Blueprint $table): void {
            $table->id();
            $table->string('market', 8);
            $table->string('event', 24);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['event', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_events');
        Schema::dropIfExists('vouchers');
    }
};
