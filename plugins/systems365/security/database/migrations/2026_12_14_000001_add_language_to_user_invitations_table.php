<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The language an invitation is written in (U145, 2026-12-14): the email
     * was always rendered in the sender's language, so a French-speaking
     * client administrator invited by English-speaking staff got an English
     * email with an English date. Null keeps the old behaviour for invitations
     * already sent (the application's default language).
     */
    public function up(): void
    {
        Schema::table('user_invitations', function (Blueprint $table): void {
            $table->string('language', 10)->nullable()->after('role_ids');
        });
    }

    public function down(): void
    {
        Schema::table('user_invitations', function (Blueprint $table): void {
            $table->dropColumn('language');
        });
    }
};
