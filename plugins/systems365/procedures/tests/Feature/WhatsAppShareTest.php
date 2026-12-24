<?php

use Illuminate\Support\Facades\Storage;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * "Share on WhatsApp" on a procedure (user, 2026-12-24): the link is the
 * published read page, so a colleague signs in and is judged again; the
 * draft address is never shared.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    Storage::fake('public');
    Storage::fake(CompanyStorage::PRIVATE_DISK);
    FilamentHelper::bootAdminPanel();
});

it('shares a procedure on WhatsApp as a sign-in link to its published page', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ]);

    $procedure = app(ProcedureWriter::class)->save(null, [
        'folder_id'   => $folder->id,
        'title'       => 'Install a tracker',
        'summary'     => 'Behind the glovebox.',
        'difficulty'  => Difficulty::MEDIUM,
        'minutes'     => 30,
        'tags'        => [],
        'product_ids' => [],
        'steps'       => [['title' => 'Open the glovebox', 'body' => 'Two clips.']],
    ], auth()->user());
    app(Publisher::class)->publish($procedure, auth()->user());

    $html = $this->get(ReadProcedure::getUrl(['procedure' => $procedure->id]))->assertOk()->getContent();

    expect($html)->toContain('data-share-whatsapp')
        ->toContain('https://wa.me/?text=')
        ->toContain(rawurlencode(ReadProcedure::getUrl(['procedure' => $procedure->id])))
        ->not->toContain(rawurlencode('draft=1'));
});
