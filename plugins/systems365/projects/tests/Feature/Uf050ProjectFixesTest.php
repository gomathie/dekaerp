<?php

use Illuminate\Support\Facades\DB;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Project\Models\Milestone;
use Systems365\Project\Models\Project;
use Systems365\Project\Models\Task;
use Systems365\Project\Models\Timesheet;
use Systems365\Security\Models\Permission;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('projects');
    TestBootstrapHelper::ensurePluginInstalled('timesheets');

    foreach (['projects', 'timesheets'] as $plugin) {
        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');
});

/**
 * UF-050c (upstream #1903): the task's Timesheets tab asked for
 * `<affix>_project_timesheet`, which no resource generates, so it was 403 for
 * everyone. The names it asks for must be ones Shield generated at install.
 */
it('opens task timesheets to a user holding the generated timesheet permissions', function () {
    foreach (['view_any', 'create', 'update', 'delete', 'delete_any'] as $affix) {
        expect(Permission::query()->where('name', "{$affix}_timesheet_timesheet")->exists())
            ->toBeTrue("{$affix}_timesheet_timesheet is not generated");
    }

    $user = FilamentHelper::actingAs(['view_any_timesheet_timesheet', 'create_timesheet_timesheet']);

    expect($user->can('viewAny', Timesheet::class))->toBeTrue()
        ->and($user->can('create', Timesheet::class))->toBeTrue();
});

/**
 * UF-050e (upstream #1940): a milestone completed from its dialog had no
 * completion date; only the list switch set one.
 */
it('dates a milestone completed from its form and clears the date when reopened', function () {
    FilamentHelper::actingAs([]);

    $milestone = Milestone::factory()->create(['is_completed' => true, 'completed_at' => null]);

    expect($milestone->refresh()->completed_at)->not->toBeNull();

    $milestone->update(['is_completed' => false]);

    expect($milestone->refresh()->completed_at)->toBeNull();
});

/**
 * UF-050g (upstream #1901): remaining hours subtracted the tasks' remaining
 * hours instead of the time logged.
 */
it('shows a project\'s allocated hours minus the time logged as remaining', function () {
    FilamentHelper::actingAs([]);

    $project = Project::factory()->create(['allocated_hours' => 20]);

    Task::factory()->create([
        'project_id'      => $project->id,
        'allocated_hours' => 12,
        'effective_hours' => 10,
        'remaining_hours' => 2,
    ]);

    expect($project->refresh()->remaining_hours)->toBe(10.0);
});
