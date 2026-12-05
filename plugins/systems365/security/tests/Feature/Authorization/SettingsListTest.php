<?php

use Systems365\Field\Filament\Resources\FieldResource;
use Systems365\PlatformBilling\Filament\Pages\CompanyAccount;
use Systems365\Sale\Filament\Pages\ZohoComparisons;
use Systems365\Sale\Filament\Pages\ZohoImport;
use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Security\Filament\Resources\RoleResource;
use Systems365\Security\Filament\Resources\TeamResource;
use Systems365\Security\Filament\Resources\UserResource;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Filament\Resources\SequenceResource;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
});

/**
 * One Settings list (TRACE365, user 2026-11-30). Clicking Settings in the
 * sidebar opened a page with a second "Settings" in the top bar, beside
 * Roles, Companies, Users and the rest. Those pages now sit in the Settings
 * list itself, under "Company and users", ahead of the module settings.
 */
it('puts company and user pages in the Settings list under Company and users, first', function () {
    $moved = [CompanyResource::class, UserResource::class, RoleResource::class, TeamResource::class,
        FieldResource::class, SequenceResource::class, CompanyAccount::class, ZohoImport::class, ZohoComparisons::class];

    foreach ($moved as $class) {
        expect($class::getCluster())->toBe(Settings::class, $class)
            ->and($class::getNavigationGroup())->toBe('Company and users', $class)
            ->and($class::getNavigationSort())->toBeLessThan(0);
    }
});

it('keeps old addresses working with a permanent redirect into Settings', function () {
    $this->get('/admin/users')->assertStatus(301)->assertRedirect('/admin/settings/users');
    $this->get('/admin/companies/5/edit?tab=main')->assertStatus(301)->assertRedirect('/admin/settings/companies/5/edit?tab=main');
    $this->get('/admin/shield/roles')->assertStatus(301)->assertRedirect('/admin/settings/shield/roles');
});

it('redirects only to plain paths under Settings', function () {
    // A dot or encoded slash never matches, so the redirect cannot be bent
    // towards another host or file.
    $this->get('/admin/users/..%2F..%2Fevil.example')->assertNotFound();
    $this->get('/admin/users/evil.example')->assertNotFound();
});

it('names the Settings heading and its own page alike, so the top bar shows it once', function () {
    // The top bar skips a tab whose label equals the group heading.
    expect(Settings::getNavigationLabel())->toBe(__('admin.navigation.setting'));
});
