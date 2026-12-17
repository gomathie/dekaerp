<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plan 09 PL-D8: which list priced this invoice. Nullable; existing
     * documents stay blank. Never filled from a request.
     */
    public function up(): void
    {
        Schema::table('accounts_account_moves', function (Blueprint $table) {
            $table->foreignId('price_list_id')
                ->nullable()
                ->after('partner_id')
                ->constrained('products_product_price_lists')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounts_account_moves', function (Blueprint $table) {
            $table->dropConstrainedForeignId('price_list_id');
        });
    }
};
