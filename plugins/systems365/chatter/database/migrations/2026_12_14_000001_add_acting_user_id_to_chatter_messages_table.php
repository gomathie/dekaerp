<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The DEKA administrator behind a row written during a support sign-in
 * (owner, 2026-12-14). Without it the company's Activity log named their own
 * employee as the author of a change support made. Nullable and without a
 * foreign key, like the causer: the entry must outlive a deleted account.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('chatter_messages', 'acting_user_id')) {
            return;
        }

        Schema::table('chatter_messages', function (Blueprint $table): void {
            $table->unsignedBigInteger('acting_user_id')->nullable()->after('causer_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('chatter_messages', 'acting_user_id')) {
            return;
        }

        Schema::table('chatter_messages', function (Blueprint $table): void {
            $table->dropColumn('acting_user_id');
        });
    }
};
