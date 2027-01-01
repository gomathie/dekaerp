<?php

use Livewire\Livewire;
use Systems365\Chatter\Livewire\ChatterPanel;
use Systems365\Chatter\Models\Message;
use Systems365\Project\Filament\Resources\ProjectResource;
use Systems365\Project\Models\Project;
use Systems365\Security\Models\User;

require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * UF-048b (upstream #1916): a person who may only view a record could cancel,
 * edit or mark done an activity someone else scheduled, and delete any
 * chatter message by a crafted Livewire call.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('projects');

    $this->company = CompanyHelper::company();
    $this->author = CompanyHelper::actingAsCompanyUser($this->company);
    $this->project = Project::factory()->create(['company_id' => $this->company->id]);
});

function chatterRightsEntry(Project $project, User $author, array $attributes): Message
{
    $message = new Message(array_merge([
        'company_id'       => $project->company_id,
        'messageable_type' => $project->getMorphClass(),
        'messageable_id'   => $project->id,
        'causer_type'      => $author->getMorphClass(),
        'causer_id'        => $author->id,
    ], $attributes));
    $message->saveQuietly();

    return $message;
}

function chatterRightsPanel(Project $project)
{
    return Livewire::test(ChatterPanel::class, [
        'record'        => $project,
        'resourceClass' => ProjectResource::class,
        'activityPlans' => collect(),
    ]);
}

it('refuses a viewer who cancels or deletes someone else\'s activity and note', function () {
    $activity = chatterRightsEntry($this->project, $this->author, ['type' => 'activity', 'assigned_to' => $this->author->id, 'summary' => 'Call']);
    $note = chatterRightsEntry($this->project, $this->author, ['type' => 'comment', 'body' => 'Mine']);

    CompanyHelper::actingAsCompanyUser($this->company, ['view_project_project', 'view_any_project_project']);

    chatterRightsPanel($this->project)
        ->callAction('cancelActivity', arguments: ['id' => $activity->id])
        ->callAction('deleteMessage', arguments: ['id' => $note->id]);

    expect(Message::withoutGlobalScopes()->whereKey([$activity->id, $note->id])->count())->toBe(2);
});

it('lets the author delete their own note but never a history row', function () {
    $note = chatterRightsEntry($this->project, $this->author, ['type' => 'comment', 'body' => 'Mine']);
    $history = chatterRightsEntry($this->project, $this->author, ['type' => 'notification', 'event' => 'updated']);

    expect($note->mayBeDeletedBy($this->author))->toBeTrue()
        ->and($history->mayBeDeletedBy($this->author))->toBeFalse()
        ->and($note->mayBeDeletedBy(null))->toBeFalse();
});

it('lets the assignee change an activity someone else scheduled', function () {
    $assignee = User::factory()->create();
    $activity = chatterRightsEntry($this->project, $this->author, ['type' => 'activity', 'assigned_to' => $assignee->id]);
    $stranger = User::factory()->create();

    expect($activity->mayChangeActivity($assignee, $this->project))->toBeTrue()
        ->and($activity->mayChangeActivity($this->author, $this->project))->toBeTrue()
        ->and($activity->mayChangeActivity($stranger, $this->project))->toBeFalse()
        ->and($activity->mayChangeActivity(null, $this->project))->toBeFalse();
});
