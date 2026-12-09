<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PDO;
use PDOException;

abstract class TestCase extends BaseTestCase
{
    protected static bool $databaseEmptied = false;

    protected function setUp(): void
    {
        if (! $this->app) {
            static::emptyTestDatabaseOnce();

            $this->refreshApplication();
        }

        \TestBootstrapHelper::ensureERPInstalled();

        parent::setUp();
    }

    /**
     * Start every run from an empty test database (2026-12-06).
     *
     * The first application of a run boots its plugin providers against
     * whatever the database holds. A database reused from an earlier suite
     * still lists the plugins that suite installed, so they register static
     * pieces (schema registry sections, listeners, observers) that
     * TestBootstrapHelper's migrate:fresh cannot take back. Tests then failed
     * on tables that do not exist ("accounts_company_settings",
     * "inventories_moves", "sales_zoho_import_runs") in Support, Product,
     * PlatformBilling and PluginManager, and passed on an empty database. CI
     * never saw it: its database starts empty. migrate:fresh drops the tables
     * a moment later anyway; this also drops the functions it leaves behind.
     *
     * Runs before the first application, where phpunit.xml's values are in
     * $_ENV (tests/Pest.php loads too early to see them). Only ever a local
     * PostgreSQL database whose name contains "_testing": never a managed one
     * (AGENTS.md).
     */
    protected static function emptyTestDatabaseOnce(): void
    {
        if (static::$databaseEmptied) {
            return;
        }

        static::$databaseEmptied = true;

        $env = fn (string $key): string => (string) (getenv($key) ?: ($_ENV[$key] ?? $_SERVER[$key] ?? ''));

        $database = $env('DB_DATABASE');
        $host = $env('DB_HOST');

        if ($env('TEST_TOKEN') !== '') {
            $database .= '_p'.$env('TEST_TOKEN');
        }

        if ($env('DB_CONNECTION') !== 'pgsql'
            || $env('APP_ENV') !== 'testing'
            || ! str_contains($database, '_testing')
            || preg_match('/supabase|pooler|amazonaws|\./i', $host)) {
            return;
        }

        try {
            $pdo = new PDO(
                "pgsql:host={$host};port=".($env('DB_PORT') ?: '5432').";dbname={$database}",
                $env('DB_USERNAME'),
                $env('DB_PASSWORD'),
            );
        } catch (PDOException) {
            return;
        }

        $pdo->exec('DROP SCHEMA IF EXISTS public CASCADE; CREATE SCHEMA public;');
    }
}
