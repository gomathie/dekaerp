<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts_company_settings', function (Blueprint $table): void {
            // The account every write-off of this company goes to (invoice parity plan
            // IZ-D3, user 2026-12-11). Empty means Write off is refused until
            // a company administrator chooses one.
            $table->foreignId('write_off_account_id')->nullable()->constrained('accounts_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounts_company_settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('write_off_account_id');
        });
    }
};
