<?php

use Illuminate\Database\Migrations\Migration;
use Systems365\Security\Models\Invitation;

/**
 * Revoke pending invitations whose companies were already deleted before
 * deleting a company started revoking them (2026-12-11: test company #16's
 * link still opened after the company was deleted). Revoked, never deleted;
 * idempotent. Nothing to undo: a revoked invitation is simply sent again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Invitation::revokeForDeletedCompanies();
    }

    public function down(): void {}
};
