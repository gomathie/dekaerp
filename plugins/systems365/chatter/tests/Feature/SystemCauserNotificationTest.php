<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Systems365\Chatter\Models\Message;
use Systems365\Chatter\Notifications\ChatterDatabaseNotification;
use Systems365\Chatter\Services\ChatterNotificationService;
use Systems365\Partner\Models\Partner;
use Systems365\Project\Models\Project;

require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * U143 (production, 2026-12-14): a record created with nobody signed in
 * (company provisioning, a queued job) told its followers "Someone created
 * All", which reads as an unknown person. It now names the system.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('projects');

    $this->company = CompanyHelper::company();

    CompanyHelper::actingAsCompanyUser($this->company);
});

it('names the system, not "Someone", when a change had no author', function () {
    Mail::fake();
    Notification::fake();

    $project = Project::factory()->create(['company_id' => $this->company->id, 'name' => 'Provisioned project']);

    $user = SecurityHelper::authenticateWithPermissions([]);
    $partner = Partner::factory()->create([
        'company_id' => $this->company->id,
        'email'      => 'follower@example.test',
    ]);
    $partner->forceFill(['user_id' => $user->id])->saveQuietly();
    $user->forceFill(['partner_id' => $partner->id])->saveQuietly();
    $project->addFollower($partner);

    CompanyHelper::actingAsCompanyUser($this->company);

    $message = (new Message)->forceFill([
        'company_id'       => $project->company_id,
        'messageable_type' => $project->getMorphClass(),
        'messageable_id'   => $project->id,
        'type'             => 'notification',
        'event'            => 'created',
        'body'             => 'A new Project was created',
    ]);
    $message->saveQuietly();

    app(ChatterNotificationService::class)->notifyFollowers($message->fresh());

    Notification::assertSentTo($user, ChatterDatabaseNotification::class, fn (ChatterDatabaseNotification $notification): bool => $notification->title === __('chatter::notifications.database.created.title', [
        'causer' => __('chatter::notifications.database.system'),
        'record' => 'Provisioned project',
    ]));
    Notification::assertNotSentTo($user, ChatterDatabaseNotification::class, fn (ChatterDatabaseNotification $notification): bool => str_contains($notification->title, 'Someone'));
});
