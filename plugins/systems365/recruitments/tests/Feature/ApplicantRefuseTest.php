<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Chatter\Models\Message;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Recruitment\Filament\Clusters\Applications\Resources\ApplicantResource\Pages\ViewApplicant;
use Systems365\Recruitment\Models\Applicant;
use Systems365\Recruitment\Models\Candidate;
use Systems365\Recruitment\Models\RefuseReason;
use Systems365\Recruitment\Models\Stage;
use Systems365\Support\Models\EmailLog;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';

/**
 * UF-053c (upstream #1990): refusing an applicant with Notify on saved the
 * refusal and then failed the send; logging the failure raised a TypeError
 * that hid the real error and showed an error page. Notify now starts off
 * for a candidate with no email, and a failed send keeps the refusal and
 * tells the person the email was not sent.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('recruitments');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'recruitments'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

function uf053Applicant(?string $email): Applicant
{
    $partner = Partner::factory()->create();

    $candidate = Candidate::query()->create([
        'name'       => 'Kofi Boateng',
        'email_from' => $email,
        'partner_id' => $partner->id,
        'company_id' => $partner->company_id,
    ]);

    $stage = Stage::query()->create([
        'name'           => 'Interview',
        'sort'           => 1,
        'hired_stage'    => false,
        'legend_blocked' => 'Blocked',
        'legend_done'    => 'Ready',
        'legend_normal'  => 'In progress',
    ]);

    return Applicant::query()->create([
        'candidate_id' => $candidate->id,
        'stage_id'     => $stage->id,
        'company_id'   => $candidate->company_id,
        'is_active'    => true,
    ]);
}

function uf053Editor(): void
{
    FilamentHelper::actingAs(['view_any_recruitment_applicant', 'view_recruitment_applicant', 'update_recruitment_applicant']);
}

it('starts with notify off for a candidate who has no email', function () {
    uf053Editor();
    $applicant = uf053Applicant(null);

    Livewire::test(ViewApplicant::class, ['record' => $applicant->id])
        ->mountAction('Refuse')
        ->assertSchemaStateSet(['notify' => false]);
});

it('keeps the refusal and warns when the email cannot be sent', function () {
    uf053Editor();
    $applicant = uf053Applicant('kofi@example.com');

    // A template that does not exist makes the send fail for certain.
    $reason = RefuseReason::query()->create(['name' => 'Not a fit', 'template' => 'uf053-missing', 'is_active' => true]);

    Livewire::test(ViewApplicant::class, ['record' => $applicant->id])
        ->callAction('Refuse', data: [
            'refuse_reason_id' => $reason->id,
            'notify'           => true,
            'email'            => 'kofi@example.com',
        ])
        ->assertHasNoActionErrors()
        ->assertNotified(__('recruitments::filament/clusters/applications/resources/applicant/pages/view-applicant.header-actions.refuse.email-failed.title'));

    expect($applicant->refresh()->refuse_reason_id)->toBe($reason->id)
        ->and(EmailLog::query()->where('recipient_email', 'kofi@example.com')->value('status'))->toBe('failed');
});

/**
 * UF-053e, owner 2027-01-01: applicant salaries stay out of the change
 * history, which everyone who can view the applicant sees.
 */
it('leaves salary changes out of the applicant history', function () {
    uf053Editor();
    $applicant = Applicant::query()->find(uf053Applicant('kofi@example.com')->id);

    $applicant->update(['salary_expected' => 5000, 'salary_proposed' => 4500]);

    expect(Message::withoutGlobalScopes()
        ->where('messageable_type', $applicant->getMorphClass())
        ->where('messageable_id', $applicant->getKey())
        ->where('event', 'updated')
        ->exists())->toBeFalse();
});
