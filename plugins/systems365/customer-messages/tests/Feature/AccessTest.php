<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Livewire\Livewire;
use Systems365\CustomerMessage\Filament\Pages\ManageSettings;
use Systems365\CustomerMessage\Filament\Resources\MessageResource;
use Systems365\CustomerMessage\Models\CompanySetting;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;

require_once __DIR__.'/../Helpers/CustomerMessageHelper.php';

beforeEach(function (): void {
    CustomerMessageHelper::install();
    FilamentHelper::bootAdminPanel();
});

/**
 * Shield must generate the name the settings page checks, or the page opens
 * for nobody in production while tests that grant it by hand stay green.
 */
it('generates the settings page permission the page checks', function () {
    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)->toContain(CustomerMessageAccess::SETTINGS_PERMISSION);
});

it('is off for a company until someone switches it on', function () {
    $company = CustomerMessageHelper::company();
    $user = CustomerMessageHelper::sender($company);

    expect(CustomerMessageAccess::enabledFor($company->id))->toBeFalse()
        ->and(CustomerMessageAccess::allows($user, $company->id, 'create'))->toBeFalse()
        ->and(MessageResource::canViewAny())->toBeFalse();

    CustomerMessageHelper::enable($company);

    expect(CustomerMessageAccess::allows($user, $company->id, 'create'))->toBeTrue()
        ->and(MessageResource::canViewAny())->toBeTrue();
});

it('needs the permission as well as the company switch', function () {
    $company = CustomerMessageHelper::enable(CustomerMessageHelper::company());
    $user = CustomerMessageHelper::sender($company, ['view_any_customer_message_message']);

    expect(CustomerMessageAccess::allows($user, $company->id, 'view_any'))->toBeTrue()
        ->and(CustomerMessageAccess::allows($user, $company->id, 'send'))->toBeFalse();
});

/**
 * A role is global, so holding the permission is true for every company id.
 * Membership is the tenant boundary.
 */
it('refuses a user for a company they are not a member of, even with the permission', function () {
    $own = CustomerMessageHelper::enable(CustomerMessageHelper::company());
    $other = CustomerMessageHelper::enable(CustomerMessageHelper::company());
    $user = CustomerMessageHelper::sender($own);

    expect(CustomerMessageAccess::allows($user, $own->id, 'send'))->toBeTrue()
        ->and(CustomerMessageAccess::allows($user, $other->id, 'send'))->toBeFalse()
        ->and(CustomerMessageAccess::mayManageSettings($user, $other->id))->toBeFalse();
});

it('lets someone with the settings permission switch messages on and off for their company', function () {
    $company = CustomerMessageHelper::company();
    CompanyHelper::actingAsCompanyUser($company, [CustomerMessageAccess::SETTINGS_PERMISSION]);

    Livewire::test(ManageSettings::class)->callAction('enable');

    expect(CompanySetting::forCompany($company->id)->is_enabled)->toBeTrue();

    CustomerMessageAccess::flush();

    Livewire::test(ManageSettings::class)->callAction('disable');

    expect(CompanySetting::forCompany($company->id)->is_enabled)->toBeFalse();
});

it('does not open the settings page without the permission', function () {
    $company = CustomerMessageHelper::company();
    CustomerMessageHelper::sender($company);

    expect(ManageSettings::canAccess())->toBeFalse();
});
