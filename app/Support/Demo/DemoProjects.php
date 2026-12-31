<?php

namespace App\Support\Demo;

use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Project\Models\Project;
use Systems365\Project\Models\ProjectStage;
use Systems365\Project\Models\Task;
use Systems365\Project\Models\TaskStage;
use Systems365\Project\Models\Timesheet;

/** Populate profile-provided client projects using the project screens' models. */
class DemoProjects
{
    public function run(DemoPopulator $demo): string
    {
        $companyId = (int) $demo->company()->id;

        foreach (['projects', 'timesheets'] as $plugin) {
            if (! $demo->installedPlugin($plugin) || ! PluginEntitlement::enabledForCompany($plugin, $companyId)) {
                return "skipped: {$plugin} is not available for this company.";
            }
        }

        $projects = $demo->profile()->extras()['projects'] ?? [];
        $created = 0;

        foreach ($projects as $projectData) {
            if (Project::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $projectData['name'])->exists()) {
                continue;
            }

            $customerName = $demo->profile()->customers()[$projectData['customer']][0] ?? null;
            $customer = $customerName ? $demo->contact($customerName) : null;

            if (! $customer) {
                throw new \RuntimeException('A project customer is missing: run the contacts section first.');
            }

            $stage = ProjectStage::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $projectData['stage'])->first()
                ?? ProjectStage::query()->create(['company_id' => $companyId, 'name' => $projectData['stage'], 'is_active' => true]);
            $project = Project::query()->create([
                'company_id'       => $companyId,
                'name'             => $projectData['name'],
                'description'      => '[DEMO] '.$projectData['description'],
                'visibility'       => 'internal',
                'start_date'       => now()->subDays(70)->toDateString(),
                'end_date'         => now()->addMonth()->toDateString(),
                'allocated_hours'  => array_sum(array_column($projectData['tasks'], 'hours')),
                'allow_timesheets' => true,
                'is_active'        => true,
                'stage_id'         => $stage->id,
                'partner_id'       => $customer->id,
                'user_id'          => $demo->user()->id,
            ]);

            foreach ($projectData['tasks'] as $index => $taskData) {
                $taskStage = TaskStage::withoutGlobalScopes()->where('company_id', $companyId)->where('project_id', $project->id)->where('name', $taskData['stage'])->first()
                    ?? TaskStage::query()->create(['company_id' => $companyId, 'project_id' => $project->id, 'name' => $taskData['stage'], 'is_active' => true]);
                $task = Task::query()->create([
                    'company_id'      => $companyId,
                    'project_id'      => $project->id,
                    'partner_id'      => $customer->id,
                    'stage_id'        => $taskStage->id,
                    'title'           => $taskData['title'],
                    'state'           => $taskData['state'],
                    'allocated_hours' => $taskData['hours'],
                    'is_active'       => true,
                ]);

                $timesheet = new Timesheet([
                    'type'        => 'timesheet',
                    'name'        => $taskData['title'].' work',
                    'date'        => now()->subDays(60 - $index * 5)->toDateString(),
                    'unit_amount' => $taskData['hours'],
                    'amount'      => 0,
                    'user_id'     => $demo->user()->id,
                    'partner_id'  => $customer->id,
                    'company_id'  => $companyId,
                ]);
                $timesheet->forceFill(['project_id' => $project->id, 'task_id' => $task->id])->save();
            }

            $created++;
        }

        return $created === 0 ? 'skipped: demo projects already there or none configured.' : "{$created} project(s) with tasks and timesheets created.";
    }
}
