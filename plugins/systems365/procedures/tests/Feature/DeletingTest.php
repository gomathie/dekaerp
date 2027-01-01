<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureRemover;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Deleting procedures (user, 2026-12-24: "admins should be able to delete
 * procedures"), within D-SOP-14: never published = deleted for good with its
 * files; published = archived, versions kept. Only delete_procedure_procedure
 * in the procedure's own company, repeated in ProcedureRemover.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    Storage::fake('public');
    Storage::fake(CompanyStorage::PRIVATE_DISK);
});

/**
 * @return array<int, string>
 */
function deletingAdminPermissions(): array
{
    return [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
        ProceduresAccess::DELETE_PERMISSION,
    ];
}

function deletingProcedure(Folder $folder, $actor, array $steps = [['title' => 'Open the glovebox']]): Procedure
{
    return app(ProcedureWriter::class)->save(null, [
        'folder_id'   => $folder->id,
        'title'       => 'Install a tracker',
        'difficulty'  => Difficulty::EASY,
        'tags'        => [],
        'product_ids' => [],
        'steps'       => $steps,
    ], $actor);
}

it('deletes a never-published procedure for good, with its photos and files', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $admin = ProcedureHelper::actingAsMember($company, deletingAdminPermissions());

    $photo = ProcedureFiles::storePhoto(UploadedFile::fake()->image('dash.jpg'), $company->id);
    $procedure = deletingProcedure($folder, $admin, [['title' => 'Open', 'photos' => [['path' => $photo, 'caption' => null]]]]);
    $attachment = ProcedureFiles::attach($procedure, UploadedFile::fake()->createWithContent('m.pdf', "%PDF-1.4\n%%EOF\n"), $admin);

    $outcome = app(ProcedureRemover::class)->remove($procedure, $admin);

    expect($outcome)->toBe('deleted')
        ->and(Procedure::withoutGlobalScopes()->whereKey($procedure->id)->exists())->toBeFalse()
        ->and(Step::withoutGlobalScopes()->where('procedure_id', $procedure->id)->exists())->toBeFalse();

    CompanyStorage::run($company->id, function () use ($photo, $attachment): void {
        Storage::disk('public')->assertMissing($photo);
        Storage::disk(CompanyStorage::PRIVATE_DISK)->assertMissing($attachment->path);
    });
});

it('archives a published procedure, keeps its versions and hides it from readers', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $admin = ProcedureHelper::actingAsMember($company, deletingAdminPermissions());

    $procedure = deletingProcedure($folder, $admin);
    app(Publisher::class)->publish($procedure, $admin);

    expect(app(ProcedureRemover::class)->remove($procedure->fresh(), $admin))->toBe('archived');

    $stored = Procedure::withoutGlobalScopes()->find($procedure->id);
    $reader = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    expect($stored->state)->toBe(ProcedureState::ARCHIVED)
        ->and(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(1);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertStatus(404);

    expect($reader->id)->not->toBe($admin->id);
});

it('refuses an editor without the delete right, and answers another company as not found', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $admin = ProcedureHelper::actingAsMember($company, deletingAdminPermissions());
    $procedure = deletingProcedure($folder, $admin);

    $editor = ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
    ]);

    expect(fn () => app(ProcedureRemover::class)->remove($procedure, $editor))
        ->toThrow(AuthorizationException::class, __('procedures::procedures.remover.not-allowed'));

    $outsider = ProcedureHelper::actingAsMember($other, deletingAdminPermissions());

    expect(fn () => app(ProcedureRemover::class)->remove($procedure, $outsider))
        ->toThrow(ValidationException::class);

    expect(Procedure::withoutGlobalScopes()->whereKey($procedure->id)->exists())->toBeTrue();
});

it('shows Delete only to someone with the delete right, and deletes from the read page', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $admin = ProcedureHelper::actingAsMember($company, deletingAdminPermissions());
    $procedure = deletingProcedure($folder, $admin);

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::EDIT_PERMISSION]);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertActionHidden('remove')
        ->call('mountAction', 'remove')
        ->call('callMountedAction');

    expect(Procedure::withoutGlobalScopes()->whereKey($procedure->id)->exists())->toBeTrue();

    $this->actingAs($admin);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertActionVisible('remove')
        ->callAction('remove')
        ->assertRedirect();

    expect(Procedure::withoutGlobalScopes()->whereKey($procedure->id)->exists())->toBeFalse();
});

/**
 * Restore (owner, 2026-12-28): an archived procedure comes back as
 * published, its newest version shown again, nothing re-published. Only the
 * people who may archive may restore, in the procedure's own company.
 */
it('restores an archived procedure to readers with its version unchanged', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $admin = ProcedureHelper::actingAsMember($company, deletingAdminPermissions());

    $procedure = deletingProcedure($folder, $admin);
    app(Publisher::class)->publish($procedure, $admin);
    app(ProcedureRemover::class)->remove($procedure->fresh(), $admin);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertActionHidden('remove')
        ->assertActionVisible('restoreArchived')
        ->callAction('restoreArchived')
        ->assertRedirect();

    expect(Procedure::withoutGlobalScopes()->find($procedure->id)->state)->toBe(ProcedureState::PUBLISHED)
        ->and(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(1);

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertOk();
});

it('refuses a restore without the delete right, from another company, or of a procedure not archived', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $admin = ProcedureHelper::actingAsMember($company, deletingAdminPermissions());

    $procedure = deletingProcedure($folder, $admin);
    app(Publisher::class)->publish($procedure, $admin);

    expect(fn () => app(ProcedureRemover::class)->restore($procedure->fresh(), $admin))
        ->toThrow(ValidationException::class, __('procedures::procedures.remover.not-archived'));

    app(ProcedureRemover::class)->remove($procedure->fresh(), $admin);

    $editor = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::EDIT_PERMISSION]);

    expect(fn () => app(ProcedureRemover::class)->restore($procedure->fresh(), $editor))
        ->toThrow(AuthorizationException::class, __('procedures::procedures.remover.not-allowed-restore'));

    $outsider = ProcedureHelper::actingAsMember($other, deletingAdminPermissions());

    expect(fn () => app(ProcedureRemover::class)->restore($procedure->fresh(), $outsider))
        ->toThrow(ValidationException::class);

    expect(Procedure::withoutGlobalScopes()->find($procedure->id)->state)->toBe(ProcedureState::ARCHIVED);
});

it('lists archived procedures in the library only for someone who may restore them', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $admin = ProcedureHelper::actingAsMember($company, deletingAdminPermissions());

    $procedure = deletingProcedure($folder, $admin);
    app(Publisher::class)->publish($procedure, $admin);
    app(ProcedureRemover::class)->remove($procedure->fresh(), $admin);

    $library = Livewire::test(Library::class);
    expect($library->instance()->archivedItems())->toHaveCount(1)
        ->and($library->instance()->archivedItems()[0]['title'])->toBe('Install a tracker');

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::EDIT_PERMISSION]);

    expect(Livewire::test(Library::class)->instance()->archivedItems())->toBe([]);
});
