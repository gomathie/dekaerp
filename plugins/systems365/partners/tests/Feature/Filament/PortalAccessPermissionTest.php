<?php

use Symfony\Component\HttpKernel\Exception\HttpException;
use Systems365\Partner\Models\Partner;
use Systems365\Website\Filament\Admin\Actions\Portal\ChangePortalPasswordAction;
use Systems365\Website\Filament\Admin\Actions\Portal\GrantPortalAccessAction;
use Systems365\Website\Filament\Admin\Actions\Portal\RevokePortalAccessAction;
use Systems365\Website\Filament\Admin\Actions\Portal\SendPortalPasswordResetAction;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';

/**
 * UF-046b (upstream #1885): the website plugin's portal actions on a contact
 * (grant, change password, send reset, revoke) were gated by the module alone,
 * so a user who may only view contacts could hand a customer a portal login.
 * Each now needs the contact's update policy, when shown and when it runs.
 * Lives with Partners because Website has no test suite of its own.
 */
beforeEach(function () {
    SecurityHelper::disableUserEvents();
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

dataset('portal actions', [
    'grant'           => [GrantPortalAccessAction::class],
    'change password' => [ChangePortalPasswordAction::class],
    'send reset'      => [SendPortalPasswordResetAction::class],
    'revoke'          => [RevokePortalAccessAction::class],
]);

it('hides and refuses portal access actions for a view-only contact user', function (string $actionClass) {
    FilamentHelper::actingAs(['view_any_partner_partner', 'view_partner_partner']);

    $partner = Partner::factory()->create(['email' => 'portal@example.test']);

    $action = $actionClass::make()->record($partner);

    expect($action->isAuthorized())->toBeFalse()
        ->and(fn () => $action->call(['data' => ['password' => 'Secret-12345']]))
        ->toThrow(HttpException::class);
})->with('portal actions');

it('still authorizes portal access actions for a user who may edit the contact', function (string $actionClass) {
    FilamentHelper::actingAs(['view_any_partner_partner', 'view_partner_partner', 'update_partner_partner']);

    $partner = Partner::factory()->create(['email' => 'portal-editor@example.test']);

    expect($actionClass::make()->record($partner)->isAuthorized())->toBeTrue();
})->with('portal actions');
