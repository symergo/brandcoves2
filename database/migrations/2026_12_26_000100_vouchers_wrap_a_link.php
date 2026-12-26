<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Wrap Anything (owner, 2026-12-26): a voucher can hold a link instead of a
 * promise, such as concert tickets, a song or a booking, which the receiver
 * tears open. The link is stored encrypted (the model casts it), so it is
 * text, not a string column with a length the ciphertext would outgrow.
 * Expand only: a new nullable column and a wider CHECK, so the code before
 * this release still reads the table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table): void {
            $table->text('link')->nullable();
        });

        DB::statement('ALTER TABLE vouchers DROP CONSTRAINT vouchers_kind_check');
        DB::statement("ALTER TABLE vouchers ADD CONSTRAINT vouchers_kind_check CHECK (kind IN ('promise','link'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE vouchers DROP CONSTRAINT vouchers_kind_check');
        DB::statement("ALTER TABLE vouchers ADD CONSTRAINT vouchers_kind_check CHECK (kind IN ('promise'))");

        Schema::table('vouchers', function (Blueprint $table): void {
            $table->dropColumn('link');
        });
    }
};
