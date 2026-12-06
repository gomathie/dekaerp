<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Systems365\PluginManager\Database\Seeders\PluginSeeder;
use Systems365\Security\Database\Seeders\DatabaseSeeder as SecurityDatabaseSeeder;
use Systems365\Support\Database\Seeders\DatabaseSeeder as SupportDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SecurityDatabaseSeeder::class,
            SupportDatabaseSeeder::class,
            PluginSeeder::class,
        ]);
    }
}
