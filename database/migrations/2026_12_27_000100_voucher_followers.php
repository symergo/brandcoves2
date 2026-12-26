<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Vouchers: e-mail updates and "my vouchers" (owner, 2026-12-26: "allow
 * providing email to stay informed about voucher activity and login on an
 * overview of sent and received vouchers").
 *
 * - `voucher_followers`: an address that asked for mail about one voucher,
 *   from the giver's or the receiver's side. The address is stored encrypted
 *   (the model casts it); `email_hash` is a keyed one-way code of it, so a
 *   signed-in account finds its vouchers without decrypting every row. A row
 *   goes when its owner unsubscribes or with the voucher (cascade), so it is
 *   never kept longer than the voucher itself.
 * - `vouchers.receiver_user_id` / `receiver_anon_id`: who opened it, so the
 *   receiver's browser or account lists it under "received".
 *
 * Expand only: new table, new nullable columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_followers', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->string('side', 8);
            $table->text('email');
            $table->string('email_hash', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['voucher_id', 'side', 'email_hash']);
            $table->index('email_hash');
        });

        DB::statement("ALTER TABLE voucher_followers ADD CONSTRAINT voucher_followers_side_check CHECK (side IN ('giver','receiver'))");

        Schema::table('vouchers', function (Blueprint $table): void {
            $table->foreignId('receiver_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('receiver_anon_id')->nullable();
            $table->foreign('receiver_anon_id')->references('id')->on('anonymous_identities')->nullOnDelete();
            $table->index('receiver_user_id');
            $table->index('receiver_anon_id');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table): void {
            $table->dropForeign(['receiver_anon_id']);
            $table->dropConstrainedForeignId('receiver_user_id');
            $table->dropColumn('receiver_anon_id');
        });

        Schema::dropIfExists('voucher_followers');
    }
};
