<?php

use Illuminate\Database\Migrations\Migration;
use Systems365\Security\Services\RoleTemplateProvisioner;

return new class extends Migration
{
    /**
     * An existing Purchase Manager role approves purchase orders over the
     * approval limit (UF-047, upstream #1909, owner 2026-12-29). New
     * installations get the extra when the template is created. Run once, so
     * a later removal on the Roles screen is not undone by every deploy.
     * Adding only; nothing happens without the role or permission. Writes
     * only role_has_permissions (no company row), so a read-only company
     * cannot stop it.
     */
    public function up(): void
    {
        app(RoleTemplateProvisioner::class)->addExtraPermissions('Purchase Manager');
    }

    /**
     * Nothing to undo safely: the grant cannot be told apart from one an
     * administrator gave by hand.
     */
    public function down(): void {}
};
