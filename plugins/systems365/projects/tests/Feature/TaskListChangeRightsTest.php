<?php

use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Project\Enums\TaskState;
use Systems365\Project\Filament\Resources\TaskResource\Pages\ListTasks;
use Systems365\Project\Models\Task;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';

/**
 * UF-048d (upstream #1899): the state icon and the priority star on the task
 * list saved the task for a user who may only view tasks.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('projects');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'projects'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');
});

it('refuses a view-only user who changes a task\'s state or priority from the list', function () {
    FilamentHelper::actingAs(['view_any_project_task', 'view_project_task']);

    $task = Task::factory()->create(['state' => TaskState::IN_PROGRESS, 'priority' => false]);

    Livewire::test(ListTasks::class)
        ->assertOk()
        ->callTableColumnAction('state', $task)
        ->callTableColumnAction('priority', $task);

    $task->refresh();

    expect($task->state)->toBe(TaskState::IN_PROGRESS)
        ->and((bool) $task->priority)->toBeFalse();
});
