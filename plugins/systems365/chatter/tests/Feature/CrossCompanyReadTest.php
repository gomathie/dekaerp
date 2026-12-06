<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Systems365\Chatter\Mail\MessageMail;
use Systems365\Chatter\Models\Follower;
use Systems365\Chatter\Models\Message;
use Systems365\Chatter\Notifications\ChatterDatabaseNotification;
use Systems365\Chatter\Services\ChatterNotificationService;
use Systems365\Partner\Models\Partner;
use Systems365\Project\Models\Project;

require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('projects');
});

/**
 * Company A's contact, written as a seeder or job would: with nobody signed
 * in. Since UF-025 (2026-11-16) BelongsToCompany refuses a signed-in user
 * writing into a company they are not a member of, and the users these tests
 * sign in belong to another company on purpose. The guard is right; the
 * fixture was relying on the old unchecked write.
 */
function crossCompanyContact(array $attributes): Partner
{
    return CompanyHelper::asNobody(fn (): Partner => Partner::factory()->create($attributes));
}

it('adds a responsible user contact as a chatter follower across company contexts', function () {
    $companyA = CompanyHelper::company();
    $companyB = CompanyHelper::company();

    $creator = SecurityHelper::authenticateWithPermissions([]);
    $partner = crossCompanyContact(['company_id' => $companyA->id]);
    $creator->forceFill(['partner_id' => $partner->id])->saveQuietly();

    CompanyHelper::actingAsCompanyUser($companyB);

    $project = Project::factory()->create([
        'company_id' => $companyB->id,
        'creator_id' => $creator->id,
        'user_id'    => $creator->id,
    ]);

    $project->addDefaultChatterFollowers();

    expect(Follower::query()
        ->where('followable_type', $project->getMorphClass())
        ->where('followable_id', $project->id)
        ->where('partner_id', $partner->id)
        ->exists())->toBeTrue();
});

it('syncs an explicitly assigned user contact as a chatter follower across company contexts', function () {
    $companyA = CompanyHelper::company();
    $companyB = CompanyHelper::company();

    $assignedUser = SecurityHelper::authenticateWithPermissions([]);
    $partner = crossCompanyContact(['company_id' => $companyA->id]);
    $assignedUser->forceFill(['partner_id' => $partner->id])->saveQuietly();

    CompanyHelper::actingAsCompanyUser($companyB);

    $project = Project::factory()->create(['company_id' => $companyB->id]);
    $followers = Follower::query()
        ->where('followable_type', $project->getMorphClass())
        ->where('followable_id', $project->id)
        ->where('partner_id', $partner->id);

    $followers->delete();

    expect($followers->exists())->toBeFalse();

    $project->syncChatterResponsibleFollowers('attached', [$assignedUser->id]);

    expect($followers->exists())->toBeTrue();
});

it('emails a cross-company chatter follower when the notification record is loaded in another context', function () {
    Mail::fake();

    $companyA = CompanyHelper::company();
    $companyB = CompanyHelper::company();

    $partner = crossCompanyContact([
        'company_id' => $companyA->id,
        'email'      => 'company-a@example.test',
    ]);

    CompanyHelper::actingAsCompanyUser($companyB);

    $project = Project::factory()->create(['company_id' => $companyB->id]);
    $project->addFollower($partner);

    $message = new Message([
        'company_id'       => $companyB->id,
        'messageable_type' => $project->getMorphClass(),
        'messageable_id'   => $project->id,
        'type'             => 'comment',
        'body'             => 'Cross-company notification',
    ]);
    $message->saveQuietly();

    expect($message->messageable)->toBeNull()
        ->and($project->followers()->where('partner_id', $partner->id)->exists())->toBeTrue();

    app(ChatterNotificationService::class)->notifyFollowers($message);

    Mail::assertSent(MessageMail::class, fn (MessageMail $mail): bool => $mail->payload['to']['address'] === $partner->email);
});

it('sends a database notification to an explicit follower in another company', function () {
    Mail::fake();
    Notification::fake();

    $companyA = CompanyHelper::company();
    $companyB = CompanyHelper::company();

    $followerUser = SecurityHelper::authenticateWithPermissions([]);
    $partner = crossCompanyContact([
        'company_id' => $companyA->id,
        'user_id'    => $followerUser->id,
    ]);
    $followerUser->forceFill(['partner_id' => $partner->id])->saveQuietly();

    CompanyHelper::actingAsCompanyUser($companyB);

    $project = Project::factory()->create(['company_id' => $companyB->id]);
    $project->addFollower($partner);

    $message = new Message([
        'company_id'       => $companyB->id,
        'messageable_type' => $project->getMorphClass(),
        'messageable_id'   => $project->id,
        'type'             => 'comment',
        'body'             => 'Cross-company database notification',
    ]);
    $message->saveQuietly();

    expect($message->messageable)->toBeNull()
        ->and($project->followers()->where('partner_id', $partner->id)->exists())->toBeTrue();

    app(ChatterNotificationService::class)->notifyFollowers($message);

    Notification::assertSentTo($followerUser, ChatterDatabaseNotification::class);
});
