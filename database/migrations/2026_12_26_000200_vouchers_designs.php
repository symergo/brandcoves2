<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Voucher designs (owner, 2026-12-26: designs 1, 2, 4 and 5 of the board,
 * "with a pick"): the giver chooses how the voucher is wrapped, which also
 * decides how the receiver opens it. Ticket = tear the stub off, scratch =
 * scratch the silver away, envelope = break the seal, tag = cut the string.
 * A string with a CHECK, never a Postgres enum (CLAUDE.md). Expand only: a
 * new column with a default, so the code before this release still writes
 * rows, and every voucher made so far is a ticket, which it was.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table): void {
            $table->string('design', 16)->default('ticket');
        });

        DB::statement("ALTER TABLE vouchers ADD CONSTRAINT vouchers_design_check CHECK (design IN ('ticket','scratch','envelope','tag'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE vouchers DROP CONSTRAINT vouchers_design_check');

        Schema::table('vouchers', function (Blueprint $table): void {
            $table->dropColumn('design');
        });
    }
};
