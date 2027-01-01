<?php

use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\TimeOff\Enums\State;
use Systems365\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource\Pages\ListTimeOff;
use Systems365\TimeOff\Models\Leave;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';

/**
 * UF-046e (upstream #1882): Approve and Refuse on the time off list were
 * hidden by state only, so anyone who could open the list could approve
 * leave. They now need the leave's update policy, shown and run.
 *
 * The leave is built in memory: the time-off factories do not resolve
 * (no newFactory on the models) and the action reads only the record.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('time-off');
    PluginAccess::flush();
    SecurityHelper::disableUserEvents();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

function approvalTableAction(string $name, Leave $leave)
{
    $table = Livewire::test(ListTimeOff::class)->instance()->getTable();

    return $table->getAction($name)->record($leave);
}

function pendingLeave(): Leave
{
    $leave = new Leave;
    $leave->forceFill(['id' => 999999, 'state' => State::CONFIRM->value]);
    $leave->exists = true;

    return $leave;
}

it('hides and refuses approve for a view-only user', function (): void {
    FilamentHelper::actingAs(['view_any_time_off_time::off', 'view_time_off_time::off']);

    $leave = pendingLeave();

    foreach (['approve', 'refuse'] as $name) {
        $action = approvalTableAction($name, $leave);

        expect($action->isAuthorized())->toBeFalse()
            ->and(fn () => $action->call())->toThrow(HttpException::class);
    }
});

it('still authorizes approve for a user who may edit the leave', function (): void {
    FilamentHelper::actingAs(['view_any_time_off_time::off', 'view_time_off_time::off', 'update_time_off_time::off']);

    expect(approvalTableAction('approve', pendingLeave())->isAuthorized())->toBeTrue();
});
