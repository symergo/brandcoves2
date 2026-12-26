<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Vouchers: the "Add to my vouchers" button in the first voucher mail is a
 * one-use link (owner, 2026-12-26: "To link it to the account on another
 * device requires a magic link"). `claimed_at` is when it was pressed; a
 * second press finds it set and does nothing.
 *
 * Expand only: one nullable column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_followers', function (Blueprint $table): void {
            $table->timestamp('claimed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('voucher_followers', function (Blueprint $table): void {
            $table->dropColumn('claimed_at');
        });
    }
};
