<?php

use Illuminate\Support\Facades\DB;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Project\Models\Project;
use Systems365\Project\Models\Task;
use Systems365\Project\Models\TaskStage;
use Systems365\Project\Models\Timesheet;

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

function uf052Timesheet(Task $task, float $hours): Timesheet
{
    $timesheet = new Timesheet;

    $timesheet->forceFill([
        'type'        => 'projects',
        'name'        => 'Work',
        'date'        => now()->toDateString(),
        'unit_amount' => $hours,
        'project_id'  => $task->project_id,
        'task_id'     => $task->id,
        'company_id'  => $task->company_id,
        'user_id'     => auth()->id(),
        'creator_id'  => auth()->id(),
    ])->save();

    return $timesheet;
}

/**
 * UF-052a (upstream #1900): moving a line to another task left its hours on
 * the old task, so the time was counted twice.
 */
it('takes a moved timesheet\'s hours off the old task', function () {
    FilamentHelper::actingAs([]);

    $project = Project::factory()->create();
    $x = Task::factory()->create(['project_id' => $project->id, 'allocated_hours' => 10]);
    $y = Task::factory()->create(['project_id' => $project->id, 'allocated_hours' => 10]);

    $line = uf052Timesheet($x, 4);

    expect($x->refresh()->total_hours_spent)->toBe(4.0);

    $line->forceFill(['task_id' => $y->id])->save();

    expect($x->refresh())
        ->total_hours_spent->toBe(0.0)
        ->remaining_hours->toBe(10.0)
        ->and((float) $x->progress)->toBe(0.0)
        ->and($y->refresh()->total_hours_spent)->toBe(4.0)
        ->and((float) $y->progress)->toBe(40.0);

    $line->delete();

    expect($y->refresh()->total_hours_spent)->toBe(0.0);
});

/**
 * UF-052a (upstream #1902): remaining hours, overtime and progress ignored a
 * change to allocated hours until the next timesheet.
 */
it('recomputes remaining hours and progress when the allocated hours change', function () {
    FilamentHelper::actingAs([]);

    $task = Task::factory()->create(['allocated_hours' => 10, 'remaining_hours' => 0]);

    expect($task->refresh()->remaining_hours)->toBe(10.0);

    uf052Timesheet($task, 10);
    $task->refresh()->update(['allocated_hours' => 8]);

    expect($task->refresh())
        ->remaining_hours->toBe(-2.0)
        ->overtime->toBe(2.0);

    $task->update(['allocated_hours' => 12]);

    expect($task->refresh())
        ->remaining_hours->toBe(2.0)
        ->overtime->toBe(0.0)
        ->and(round((float) $task->progress))->toBe(83.0);
});

/**
 * UF-052a (upstream #1941): hours on a sub-task of a sub-task never reached
 * the top task. Every ancestor is recomputed, and the project's remaining
 * hours (UF-050g) read each task's own logged hours, so nothing is doubled.
 */
it('counts hours from every level of sub-task on the top task', function () {
    FilamentHelper::actingAs([]);

    $project = Project::factory()->create(['allocated_hours' => 20]);
    $top = Task::factory()->create(['project_id' => $project->id, 'allocated_hours' => 10]);
    $child = Task::factory()->create(['project_id' => $project->id, 'parent_id' => $top->id, 'allocated_hours' => 0]);
    $grandchild = Task::factory()->create(['project_id' => $project->id, 'parent_id' => $child->id, 'allocated_hours' => 0]);

    uf052Timesheet($child, 2);
    uf052Timesheet($grandchild, 3);

    expect($top->refresh())
        ->total_hours_spent->toBe(5.0)
        ->remaining_hours->toBe(5.0)
        ->and((float) $top->progress)->toBe(50.0)
        ->and($child->refresh()->total_hours_spent)->toBe(5.0)
        ->and($project->refresh()->remaining_hours)->toBe(15.0);
});

/**
 * UF-052b (upstream #1898): a new project had no task stages, so no task
 * could be created in it.
 */
it('gives a new project the default task stages in its own company', function () {
    FilamentHelper::actingAs([]);

    $project = Project::factory()->create();

    $stages = TaskStage::withoutGlobalScopes()
        ->where('project_id', $project->id)
        ->orderBy('sort')
        ->get();

    expect($stages->pluck('name')->all())->toBe(['To do', 'In progress', 'Done'])
        ->and($stages->pluck('company_id')->unique()->all())->toBe([$project->company_id]);

    $project->update(['name' => 'Renamed']);

    expect(TaskStage::withoutGlobalScopes()->where('project_id', $project->id)->count())->toBe(3);
});
