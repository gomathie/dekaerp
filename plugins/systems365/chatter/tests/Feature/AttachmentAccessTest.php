<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Systems365\Chatter\Models\Attachment;
use Systems365\Project\Models\Project;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * UF-049a (upstream #1948, owner 2026-12-31): a chatter attachment is served
 * only to someone who may view its record, through route chatter.attachment.
 * Every refusal is the same 404, and /secure-storage refuses the file.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('projects');

    Storage::fake('public');

    $this->company = CompanyHelper::company();
    CompanyHelper::actingAsCompanyUser($this->company);
    $this->project = Project::factory()->create(['company_id' => $this->company->id]);

    Storage::disk('public')->put('chats-attachments/contract.pdf', '%PDF-1.4 secret');

    $this->attachment = $this->project->attachments()->create([
        'company_id'         => $this->company->id,
        'file_path'          => 'chats-attachments/contract.pdf',
        'original_file_name' => 'contract.pdf',
        'mime_type'          => 'application/pdf',
        'file_size'          => 15,
    ]);
});

it('links a chatter attachment only through its own route', function () {
    expect($this->attachment->url)->toBe(route('chatter.attachment', ['attachment' => $this->attachment->id]))
        ->and(CompanyStorage::isServedOnlyThroughOwnRoute('chats-attachments/contract.pdf'))->toBeTrue()
        ->and(CompanyStorage::isServedOnlyThroughOwnRoute('chats-attachments/other.pdf'))->toBeFalse()
        ->and(CompanyStorage::isServedOnlyThroughOwnRoute('users/avatars/me.png'))->toBeFalse();
});

it('downloads the attachment for someone who may view the record, never inline', function () {
    CompanyHelper::actingAsCompanyUser($this->company, ['view_project_project', 'view_any_project_project']);

    $response = $this->get(route('chatter.attachment', ['attachment' => $this->attachment->id]));

    $response->assertOk();

    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Content-Security-Policy'))->toContain('sandbox')
        ->and($response->headers->get('Content-Type'))->toBe('application/octet-stream')
        ->and($response->streamedContent())->toBe('%PDF-1.4 secret');
});

it('answers 404 to a member of the company who may not view the record', function () {
    CompanyHelper::actingAsCompanyUser($this->company);

    $this->get(route('chatter.attachment', ['attachment' => $this->attachment->id]))->assertNotFound();
});

it('answers 404 to someone of another company, even with the view permission', function () {
    CompanyHelper::actingAsCompanyUser(CompanyHelper::company(), ['view_project_project', 'view_any_project_project']);

    $this->get(route('chatter.attachment', ['attachment' => $this->attachment->id]))->assertNotFound();
});

it('answers 404 for an id that does not exist and sends a guest to sign in', function () {
    CompanyHelper::actingAsCompanyUser($this->company, ['view_project_project', 'view_any_project_project']);

    $this->get(route('chatter.attachment', ['attachment' => 999999]))->assertNotFound();

    Auth::guard('web')->logout();

    $this->get(route('chatter.attachment', ['attachment' => $this->attachment->id]))->assertRedirect();
});
