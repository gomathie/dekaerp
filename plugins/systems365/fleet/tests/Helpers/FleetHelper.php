<?php

use Systems365\Fleet\Services\CompanyProvisioner;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyScopeHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/SecurityHelper.php';

/**
 * Fleet on its own, without Logistics: that is how an NGO with vehicles
 * only uses it (Fleet plan, VB10), so its tests must not need Logistics.
 */
class FleetHelper
{
    public static function install(): void
    {
        TestBootstrapHelper::ensurePluginInstalled('fleet');

        FleetAccess::flush();
    }

    public static function company(array $overrides = []): Company
    {
        return CompanyHelper::company($overrides);
    }

    public static function enable(Company $company): Company
    {
        app(CompanyProvisioner::class)->enable($company);

        return $company;
    }

    public static function disable(Company $company): Company
    {
        app(CompanyProvisioner::class)->disable($company);

        return $company;
    }
}
