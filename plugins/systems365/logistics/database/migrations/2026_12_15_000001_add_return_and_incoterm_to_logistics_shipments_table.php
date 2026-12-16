<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WP-24 (§6b O11, O12):
 *
 *  - return_of_id: the shipment a return shipment brings goods back from.
 *    Null on every existing shipment. nullOnDelete: force-deleting the
 *    original must not take its return with it, which still records a real
 *    movement of goods.
 *  - incoterm_id: the delivery terms of a cross-border job (accounts'
 *    shared incoterms list). Null on every existing shipment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logistics_shipments', function (Blueprint $table) {
            $table->foreignId('return_of_id')
                ->nullable()
                ->constrained('logistics_shipments')
                ->nullOnDelete();

            $table->foreignId('incoterm_id')
                ->nullable()
                ->constrained('accounts_incoterms')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('logistics_shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('return_of_id');
            $table->dropConstrainedForeignId('incoterm_id');
        });
    }
};
