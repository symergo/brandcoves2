<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a shop last confirmed an offer's price and stock (docs/features/offer-freshness.md).
 *
 * A table of its own and not a column on `products`: `products` moves only when an offer
 * changes (ChangedRowsUpsert), and "checked, nothing changed" is exactly the case to record.
 * A write here is one narrow row instead of a new copy of a wide one.
 *
 * No foreign key on purpose: adding one locks `products`, the largest and busiest table, and
 * a leftover row for a deleted offer harms nothing (ids are never reused).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_checks', function (Blueprint $table): void {
            $table->unsignedBigInteger('product_id')->primary();
            $table->timestampTz('checked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_checks');
    }
};
