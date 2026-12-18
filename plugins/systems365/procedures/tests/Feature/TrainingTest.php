<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\CreateTrack;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\EditTrack;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\ListTracks;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Read;
use Systems365\Procedure\Models\Track;
use Systems365\Procedure\Models\TrackItem;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Services\Training;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Training tracks and reads (plan 14 Task 8, D-SOP-9; protected decision
 * "Procedure training tracks").
 *
 * A track is an ordered list of a company's published procedures for
 * people named on it or holding a named role in that company. "I have read
 * this" is stored per person and version; a version that asks everyone to
 * read again resets what counts. Only someone with manage_procedure_track
 * in the company builds tracks or sees other people's progress.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    Storage::fake('public');
    Storage::fake(CompanyStorage::PRIVATE_DISK);
    FilamentHelper::bootAdminPanel();
});

function trainingManager(Company $company): User
{
    return ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
        ProceduresAccess::MANAGE_TRACKS_PERMISSION,
    ]);
}

function trainingReader(Company $company): User
{
    return ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);
}

/**
 * Sign an earlier user in again, working in their own company (the active
 * company lives in the session, as on a real request).
 */
function trainingSignIn(User $user): void
{
    test()->actingAs($user, 'web');
    session([CompanyContext::SESSION_KEY => [(int) $user->default_company_id]]);
    app()->forgetInstance(CompanyContext::class);
    ProcedureHelper::useWebGuard();
    ProcedureHelper::flush();
}

/**
 * A procedure saved, and published unless asked not to, by the signed-in
 * editor.
 */
function trainingProcedure(Folder $folder, string $title, bool $publish = true): Procedure
{
    $procedure = app(ProcedureWriter::class)->save(null, [
        'folder_id'   => $folder->id,
        'title'       => $title,
        'difficulty'  => Difficulty::EASY,
        'tags'        => [],
        'product_ids' => [],
        'steps'       => [['title' => 'Do it', 'body' => 'Carefully.']],
    ], auth()->user());

    if ($publish) {
        app(Publisher::class)->publish($procedure, auth()->user());
    }

    return $procedure->fresh();
}

/**
 * @param  array<int, Procedure>  $procedures
 * @param  array<int, User>  $users
 * @param  array<int, Role>  $roles
 */
function trainingTrack(User $manager, array $procedures, array $users = [], array $roles = [], string $name = 'New installers'): Track
{
    return app(Training::class)->save(null, [
        'name'          => $name,
        'procedure_ids' => array_map(fn (Procedure $procedure): int => $procedure->id, $procedures),
        'user_ids'      => array_map(fn (User $user): int => $user->id, $users),
        'role_ids'      => array_map(fn (Role $role): int => $role->id, $roles),
    ], $manager);
}

it('counts 4 of 7 after four confirmed reads', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $reader = trainingReader($company);
    $manager = trainingManager($company);
    $procedures = array_map(fn (int $n): Procedure => trainingProcedure($folder, "Procedure {$n}"), range(1, 7));
    $track = trainingTrack($manager, $procedures, users: [$reader]);

    $training = app(Training::class);

    foreach (array_slice($procedures, 0, 4) as $procedure) {
        $training->confirmRead($procedure, $reader);
    }

    $progress = $training->progress($track, $reader);

    expect($progress['done'])->toBe(4)
        ->and($progress['total'])->toBe(7)
        ->and($progress['next']?->id)->toBe($procedures[4]->id);

    // The Library shows the same figure and links the next procedure.
    trainingSignIn($reader);

    Livewire::test(Library::class)
        ->assertOk()
        ->assertSeeHtml('data-your-training')
        ->assertSee(__('procedures::training.library.progress', ['done' => 4, 'total' => 7]))
        ->assertSee(__('procedures::training.library.next', ['title' => 'Procedure 5']))
        ->assertDontSeeHtml('data-team-training');
});

it('counts a read again only once per version', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $reader = trainingReader($company);
    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    $track = trainingTrack($manager, [$procedure], users: [$reader]);
    $training = app(Training::class);

    $first = $training->confirmRead($procedure, $reader);
    $again = $training->confirmRead($procedure, $reader);

    expect($again->id)->toBe($first->id)
        ->and(Read::withoutGlobalScopes()->count())->toBe(1)
        ->and($first->version_number)->toBe(1)
        ->and($first->company_id)->toBe($company->id);

    // A new version that does not ask for a re-read keeps the read, and a
    // read of it is a row of its own, still one procedure done.
    app(Publisher::class)->publish($procedure, $manager, 'Clearer wording');

    expect($training->hasRead($reader, $procedure->fresh()))->toBeTrue();

    $training->confirmRead($procedure->fresh(), $reader);

    expect(Read::withoutGlobalScopes()->pluck('version_number')->map(fn ($n): int => (int) $n)->sort()->values()->all())->toBe([1, 2])
        ->and($training->progress($track, $reader)['done'])->toBe(1);
});

it('asks everyone to read again when a version asks for it', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $reader = trainingReader($company);
    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    $track = trainingTrack($manager, [$procedure], users: [$reader]);
    $training = app(Training::class);

    $training->confirmRead($procedure, $reader);
    expect($training->progress($track, $reader)['done'])->toBe(1);

    app(Publisher::class)->publish($procedure, $manager, 'New APN', askReread: true);

    expect($training->hasRead($reader, $procedure->fresh()))->toBeFalse()
        ->and($training->progress($track, $reader)['done'])->toBe(0);

    // The page offers the button again, and confirming counts it.
    trainingSignIn($reader);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertOk()
        ->assertActionVisible('confirmRead')
        ->callAction('confirmRead')
        ->assertNotified(__('procedures::training.read.confirmed'));

    expect($training->hasRead($reader, $procedure->fresh()))->toBeTrue()
        ->and((int) Read::withoutGlobalScopes()->where('user_id', $reader->id)->max('version_number'))->toBe(2);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertActionHidden('confirmRead')
        ->assertSee(__('procedures::training.read.already'));
});

it('assigns a track by role only within the company', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $role = Role::query()->create(['name' => 'Installer', 'guard_name' => 'web']);

    // A role is global: the same role is held in both companies.
    $here = trainingReader($company);
    $there = trainingReader($other);
    $notInstaller = trainingReader($company);
    ProcedureHelper::giveRole($here, $role);
    ProcedureHelper::giveRole($there, $role);

    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    $track = trainingTrack($manager, [$procedure], roles: [$role]);
    $training = app(Training::class);

    expect($training->tracksFor($here, $company->id)->pluck('id')->all())->toBe([$track->id])
        ->and($training->tracksFor($notInstaller, $company->id))->toHaveCount(0)
        // Membership decides, never the role: the other company's installer
        // gets nothing, in either company.
        ->and($training->tracksFor($there, $company->id))->toHaveCount(0)
        ->and($training->tracksFor($there, $other->id))->toHaveCount(0)
        ->and(collect($training->teamProgress($track, $manager))->pluck('user.id')->all())->toBe([$here->id]);

    expect(fn () => $training->confirmRead($procedure, $there))
        ->toThrow(AuthorizationException::class, __('procedures::training.errors.not-in-track'))
        ->and(fn () => $training->confirmRead($procedure, $notInstaller))
        ->toThrow(AuthorizationException::class, __('procedures::training.errors.not-in-track'));

    // A role nobody holds in this company cannot be named.
    $foreignRole = Role::query()->create(['name' => 'Driver', 'guard_name' => 'web']);
    ProcedureHelper::giveRole($there, $foreignRole);

    expect(fn () => trainingTrack($manager, [$procedure], roles: [$foreignRole], name: 'Drivers'))
        ->toThrow(ValidationException::class, __('procedures::training.errors.role-not-found'))
        ->and(Track::withoutGlobalScopes()->count())->toBe(1);
});

it('refuses a procedure of another company in a track', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $foreignFolder = ProcedureHelper::folder($other);

    $stranger = trainingReader($other);

    trainingManager($other);
    $foreign = trainingProcedure($foreignFolder, 'Their procedure');

    $manager = trainingManager($company);
    $own = trainingProcedure($folder, 'Our procedure');
    $draft = trainingProcedure($folder, 'Not yet published', publish: false);

    expect(fn () => trainingTrack($manager, [$own, $foreign]))
        ->toThrow(ValidationException::class, __('procedures::training.errors.procedure-not-found'))
        ->and(fn () => trainingTrack($manager, [$own, $draft]))
        ->toThrow(ValidationException::class, __('procedures::training.errors.procedure-not-found'))
        ->and(fn () => trainingTrack($manager, [$own], users: [$stranger]))
        ->toThrow(ValidationException::class, __('procedures::training.errors.user-not-member'))
        ->and(Track::withoutGlobalScopes()->count())->toBe(0)
        ->and(TrackItem::withoutGlobalScopes()->count())->toBe(0);

    // A procedure already on the track may stay after it is archived, so
    // the track can still be saved; it is no longer counted.
    $second = trainingProcedure($folder, 'Second');
    $track = trainingTrack($manager, [$own, $second]);
    DB::table('procedures_procedures')->where('id', $second->id)->update(['state' => 'archived']);

    $saved = app(Training::class)->save($track, [
        'name'          => 'Renamed',
        'procedure_ids' => [$own->id, $second->id],
    ], $manager);

    expect($saved->name)->toBe('Renamed')
        ->and(app(Training::class)->itemIds($saved))->toBe([$own->id, $second->id])
        ->and(app(Training::class)->procedures($saved)->pluck('id')->all())->toBe([$own->id]);

    // But a procedure archived elsewhere cannot be added to it.
    $third = trainingProcedure($folder, 'Third');
    DB::table('procedures_procedures')->where('id', $third->id)->update(['state' => 'archived']);

    expect(fn () => app(Training::class)->save($track, [
        'name'          => 'Renamed',
        'procedure_ids' => [$own->id, $second->id, $third->id],
    ], $manager))->toThrow(ValidationException::class, __('procedures::training.errors.procedure-not-found'));
});

it('shows team progress only to someone who may manage tracks', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $reader = trainingReader($company);
    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    $track = trainingTrack($manager, [$procedure], users: [$reader]);
    $training = app(Training::class);
    $training->confirmRead($procedure, $reader);

    $rows = $training->teamProgress($track, $manager);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['user']->id)->toBe($reader->id)
        ->and($rows[0]['done'])->toBe(1)
        ->and($rows[0]['started_at'])->not->toBeNull();

    // A reader, and a track manager of another company, are refused.
    $foreignManager = trainingManager($other);

    expect(fn () => $training->teamProgress($track, $reader))
        ->toThrow(AuthorizationException::class, __('procedures::training.errors.not-allowed'))
        ->and(fn () => $training->teamProgress($track, $foreignManager))
        ->toThrow(AuthorizationException::class, __('procedures::training.errors.not-allowed'))
        ->and(fn () => $training->save($track, ['name' => 'Taken over'], $foreignManager))
        ->toThrow(AuthorizationException::class, __('procedures::training.errors.not-allowed'))
        ->and(fn () => $training->delete($track, $reader))
        ->toThrow(AuthorizationException::class, __('procedures::training.errors.not-allowed'))
        ->and($track->fresh()->name)->toBe('New installers');

    // The screens agree: the manager sees the team, the reader neither the
    // resource nor the Library panel.
    trainingSignIn($manager);

    expect(TrackResource::canAccess())->toBeTrue();

    Livewire::test(EditTrack::class, ['record' => $track->getRouteKey()])
        ->assertOk()
        ->assertSeeHtml('data-team-progress')
        ->assertSee($reader->name);

    Livewire::test(Library::class)
        ->assertSeeHtml('data-team-training')
        ->assertSee(trans_choice('procedures::training.library.people', 1, ['count' => 1]));

    trainingSignIn($reader);

    expect(TrackResource::canAccess())->toBeFalse();

    Livewire::test(Library::class)->assertDontSeeHtml('data-team-training');

    // Another company's manager cannot open the track by its id.
    trainingSignIn($foreignManager);

    Livewire::test(EditTrack::class, ['record' => $track->getRouteKey()])->assertStatus(404);
});

it('offers I have read this only on a procedure in one of the person\'s tracks', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $assigned = trainingReader($company);
    $notAssigned = trainingReader($company);
    $manager = trainingManager($company);
    $inTrack = trainingProcedure($folder, 'In the track');
    $outside = trainingProcedure($folder, 'Not in any track');
    trainingTrack($manager, [$inTrack], users: [$assigned]);

    trainingSignIn($notAssigned);

    Livewire::withQueryParams(['procedure' => $inTrack->id])
        ->test(ReadProcedure::class)
        ->assertOk()
        ->assertActionHidden('confirmRead')
        ->assertDontSeeHtml('data-training-read');

    trainingSignIn($assigned);

    Livewire::withQueryParams(['procedure' => $outside->id])
        ->test(ReadProcedure::class)
        ->assertActionHidden('confirmRead');

    expect(fn () => app(Training::class)->confirmRead($outside, $assigned))
        ->toThrow(AuthorizationException::class, __('procedures::training.errors.not-in-track'))
        ->and(Read::withoutGlobalScopes()->count())->toBe(0);

    Livewire::withQueryParams(['procedure' => $inTrack->id])
        ->test(ReadProcedure::class)
        ->assertSeeHtml('data-training-read')
        ->callAction('confirmRead')
        ->assertNotified(__('procedures::training.read.confirmed'));

    expect(Read::withoutGlobalScopes()->where('user_id', $assigned->id)->where('procedure_id', $inTrack->id)->count())->toBe(1);
});

it('builds, changes and deletes a track on its screens', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $foreignFolder = ProcedureHelper::folder($other);

    $reader = trainingReader($company);
    $foreignManager = trainingManager($other);
    $foreign = trainingProcedure($foreignFolder, 'Their procedure');
    $theirs = trainingTrack($foreignManager, [$foreign], name: 'Their track');

    $manager = trainingManager($company);
    $first = trainingProcedure($folder, 'First');
    $second = trainingProcedure($folder, 'Second');
    $training = app(Training::class);

    Livewire::test(CreateTrack::class)
        ->assertOk()
        ->fillForm([
            'name'     => 'New installers',
            'items'    => [['procedure_id' => $second->id], ['procedure_id' => $first->id]],
            'user_ids' => [$reader->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $track = Track::withoutGlobalScopes()->where('company_id', $company->id)->sole();

    expect($training->itemIds($track))->toBe([$second->id, $first->id])
        ->and($track->creator_id)->toBe($manager->id)
        ->and($training->tracksFor($reader, $company->id)->modelKeys())->toBe([$track->id]);

    // The list shows this company's tracks only.
    Livewire::test(ListTracks::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$track])
        ->assertCanNotSeeTableRecords([$theirs]);

    // Another company's procedure id sent through the form saves nothing.
    Livewire::test(EditTrack::class, ['record' => $track->getRouteKey()])
        ->fillForm(['name' => 'Taken', 'items' => [['procedure_id' => $foreign->id]]])
        ->call('save')
        ->assertHasErrors();

    expect($track->fresh()->name)->toBe('New installers')
        ->and($training->itemIds($track))->toBe([$second->id, $first->id]);

    // Opening and saving keeps the order and the people.
    Livewire::test(EditTrack::class, ['record' => $track->getRouteKey()])
        ->fillForm(['name' => 'Installers'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($track->fresh()->name)->toBe('Installers')
        ->and($training->itemIds($track))->toBe([$second->id, $first->id])
        ->and($training->assignedCount($track, $manager))->toBe(1);

    // Reads outlive the track: they belong to the person and the procedure.
    $training->confirmRead($first, $reader);

    Livewire::test(EditTrack::class, ['record' => $track->getRouteKey()])->callAction('delete');

    expect(Track::withoutGlobalScopes()->pluck('id')->all())->toBe([$theirs->id])
        ->and(Read::withoutGlobalScopes()->count())->toBe(1);
});
