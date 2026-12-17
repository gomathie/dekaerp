<?php

use Illuminate\Database\Migrations\Migration;
use Systems365\Security\Services\RoleTemplateProvisioner;

return new class extends Migration
{
    /**
     * Existing Sales Manager roles may edit price lists (plan 09 PL-Q4).
     * New installations get the extras when the template is created. Run
     * once, so a later removal on the Roles screen is not undone by every
     * deploy. Adding only; nothing happens without the role or permission.
     */
    public function up(): void
    {
        app(RoleTemplateProvisioner::class)->addExtraPermissions('Sales Manager');
    }

    /**
     * Nothing to undo safely: the grant cannot be told apart from one an
     * administrator gave by hand.
     */
    public function down(): void {}
};
