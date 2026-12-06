<?php

namespace Systems365\Security\Database\Seeders;

use Illuminate\Database\Seeder;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Services\MultiCompanyAdminRoleProvisioner;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @param  array  $parameters
     */
    public function run($parameters = []): void
    {
        app(MultiCompanyAdminRoleProvisioner::class)->provision();

        app(CompanyAdminRoleProvisioner::class)->provision();
    }
}
