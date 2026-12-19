<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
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
use Systems365\Security\Services\TenantRoleResolver;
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
        $training->confirmRead($procedure, $reader, 1);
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

    $first = $training->confirmRead($procedure, $reader, 1);
    $again = $training->confirmRead($procedure, $reader, 1);

    expect($again->id)->toBe($first->id)
        ->and(Read::withoutGlobalScopes()->count())->toBe(1)
        ->and($first->version_number)->toBe(1)
        ->and($first->company_id)->toBe($company->id);

    // A new version that does not ask for a re-read keeps the read, and a
    // read of it is a row of its own, still one procedure done.
    app(Publisher::class)->publish($procedure, $manager, 'Clearer wording');

    expect($training->hasRead($reader, $procedure->fresh()))->toBeTrue();

    $training->confirmRead($procedure->fresh(), $reader, 2);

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

    $training->confirmRead($procedure, $reader, 1);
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

    expect(fn () => $training->confirmRead($procedure, $there, 1))
        ->toThrow(AuthorizationException::class, __('procedures::training.errors.not-in-track'))
        ->and(fn () => $training->confirmRead($procedure, $notInstaller, 1))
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
    $training->confirmRead($procedure, $reader, 1);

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

    expect(fn () => app(Training::class)->confirmRead($outside, $assigned, 1))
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
    $training->confirmRead($first, $reader, 1);

    Livewire::test(EditTrack::class, ['record' => $track->getRouteKey()])->callAction('delete');

    expect(Track::withoutGlobalScopes()->pluck('id')->all())->toBe([$theirs->id])
        ->and(Read::withoutGlobalScopes()->count())->toBe(1);
});

/** How many queries a piece of work asks, writes included. */
function trainingQueries(Closure $work): int
{
    $count = 0;
    $counting = true;

    DB::listen(function () use (&$count, &$counting): void {
        if ($counting) {
            $count++;
        }
    });

    $work();
    $counting = false;

    return $count;
}

it('refuses a confirm when a newer version was published after the page was opened', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $reader = trainingReader($company);
    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    trainingTrack($manager, [$procedure], users: [$reader]);

    trainingSignIn($reader);

    $page = Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertSet('shownVersion', 1);

    // Published while the reader still has version 1 on screen.
    trainingSignIn($manager);
    app(Publisher::class)->publish($procedure->fresh(), $manager, 'New fuse');
    trainingSignIn($reader);

    $page->callAction('confirmRead')->assertNotified(__('procedures::training.errors.changed'));

    expect(Read::withoutGlobalScopes()->count())->toBe(0);

    // The browser cannot claim it showed version 2.
    expect(fn () => $page->set('shownVersion', 2))->toThrow(CannotUpdateLockedPropertyException::class);

    // Opened again, it shows version 2 and that is what is stored.
    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertSet('shownVersion', 2)
        ->callAction('confirmRead')
        ->assertNotified(__('procedures::training.read.confirmed'));

    expect((int) Read::withoutGlobalScopes()->sole()->version_number)->toBe(2);
});

it('refuses to confirm an archived procedure', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $reader = trainingReader($company);
    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    trainingTrack($manager, [$procedure], users: [$reader]);
    DB::table('procedures_procedures')->where('id', $procedure->id)->update(['state' => 'archived']);

    expect(fn () => app(Training::class)->confirmRead($procedure, $reader, 1))
        ->toThrow(AuthorizationException::class, __('procedures::training.errors.not-in-track'))
        ->and(Read::withoutGlobalScopes()->count())->toBe(0);
});

it('leaves out deleted and deactivated people, and tells the manager who was dropped', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $role = Role::query()->create(['name' => 'Installer', 'guard_name' => 'web']);

    $stays = trainingReader($company);
    $deleted = trainingReader($company);
    $inactive = trainingReader($company);
    ProcedureHelper::giveRole($inactive, $role);

    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    $training = app(Training::class);
    $track = trainingTrack($manager, [$procedure], users: [$stays, $deleted, $inactive], roles: [$role]);

    expect($training->assignedCount($track, $manager))->toBe(3);

    DB::table('users')->where('id', $deleted->id)->update(['deleted_at' => now(), 'name' => 'Gone <b>Person</b>']);
    DB::table('users')->where('id', $inactive->id)->update(['is_active' => false]);

    expect(array_keys($training->memberOptions($company->id)))->toEqualCanonicalizing([$stays->id, $manager->id])
        ->and($training->roleOptions($company->id))->toBe([])
        ->and($training->assignedCount($track, $manager))->toBe(1)
        ->and(collect($training->teamProgress($track, $manager))->pluck('user.id')->all())->toBe([$stays->id])
        ->and(fn () => trainingTrack($manager, [$procedure], users: [$deleted], name: 'Again'))
        ->toThrow(ValidationException::class, __('procedures::training.errors.user-not-member'))
        ->and(fn () => trainingTrack($manager, [$procedure], users: [$inactive], name: 'Again'))
        ->toThrow(ValidationException::class, __('procedures::training.errors.user-not-member'));

    // Nor can a deleted person be made the owner of a procedure.
    expect(fn () => app(ProcedureWriter::class)->save($procedure, [
        'folder_id'   => $folder->id,
        'title'       => 'Set the APN',
        'difficulty'  => 'easy',
        'owner_id'    => $deleted->id,
        'tags'        => [],
        'product_ids' => [],
        'steps'       => [['title' => 'Do it', 'body' => 'Carefully.']],
    ], $manager))->toThrow(ValidationException::class, __('procedures::procedures.writer.owner-not-member'));

    // The edit form opens without them, says so with names escaped, and saves.
    $page = Livewire::test(EditTrack::class, ['record' => $track->getRouteKey()])
        ->assertOk()
        ->assertNotified(__('procedures::training.dropped-title'))
        ->assertSchemaStateSet(['user_ids' => [$stays->id], 'role_ids' => []]);

    expect($training->assigneesForForm($track)['dropped'])
        ->toEqualCanonicalizing(['Gone <b>Person</b>', $inactive->name, 'Installer']);

    $page->call('save')->assertHasNoFormErrors();

    expect($training->assigneesForForm($track))->toBe(['role_ids' => [], 'user_ids' => [$stays->id], 'dropped' => []]);
});

it('never shows platform roles, support staff or another client\'s roles', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $platform = Role::query()->firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    $staffOnly = Role::query()->create(['name' => 'Support desk', 'guard_name' => 'web']);
    $installer = Role::query()->create(['name' => 'Installer', 'guard_name' => 'web']);
    $theirs = Role::query()->create(['name' => 'Their secret team', 'guard_name' => 'web']);

    $reader = trainingReader($company);
    ProcedureHelper::giveRole($reader, $installer);

    // Support staff is attached to the company, as onboarding does.
    $staff = ProcedureHelper::member($company);
    ProcedureHelper::giveRole($staff, $platform);
    ProcedureHelper::giveRole($staff, $staffOnly);
    ProcedureHelper::giveRole($staff, $installer);

    $stranger = trainingReader($other);
    ProcedureHelper::giveRole($stranger, $theirs);

    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    $training = app(Training::class);
    $track = trainingTrack($manager, [$procedure], roles: [$installer]);

    expect($training->roleOptions($company->id))->toBe([$installer->id => 'Installer'])
        ->and(array_keys($training->memberOptions($company->id)))->toEqualCanonicalizing([$reader->id, $manager->id])
        ->and($training->assignedCount($track, $manager))->toBe(1)
        ->and(collect($training->teamProgress($track, $manager))->pluck('user.id')->all())->toBe([$reader->id])
        ->and($training->tracksFor($staff, $company->id))->toHaveCount(0);

    foreach ([$platform, $staffOnly, $theirs] as $role) {
        expect(fn () => trainingTrack($manager, [$procedure], roles: [$role], name: 'No'))
            ->toThrow(ValidationException::class, __('procedures::training.errors.role-not-found'));
    }

    // The Super Admin's Gate::before and wide reach change nothing here: a
    // foreign person, role or procedure, and a staff member, are refused.
    trainingManager($other);
    $foreign = trainingProcedure(ProcedureHelper::folder($other), 'Their procedure');
    trainingSignIn($staff);

    expect($staff->fresh()->isSuperAdmin())->toBeTrue()
        ->and(fn () => app(Training::class)->save(null, ['name' => 'X', 'user_ids' => [$stranger->id]], $staff, $company->id))
        ->toThrow(ValidationException::class, __('procedures::training.errors.user-not-member'))
        ->and(fn () => app(Training::class)->save(null, ['name' => 'X', 'user_ids' => [$staff->id]], $staff, $company->id))
        ->toThrow(ValidationException::class, __('procedures::training.errors.user-not-member'))
        ->and(fn () => app(Training::class)->save(null, ['name' => 'X', 'role_ids' => [$theirs->id]], $staff, $company->id))
        ->toThrow(ValidationException::class, __('procedures::training.errors.role-not-found'))
        ->and(fn () => app(Training::class)->save(null, ['name' => 'X', 'procedure_ids' => [$foreign->id]], $staff, $company->id))
        ->toThrow(ValidationException::class, __('procedures::training.errors.procedure-not-found'))
        ->and(Track::withoutGlobalScopes()->count())->toBe(1);
});

it('assigns by a tenant role held in that company only', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $role = Role::query()->create(['name' => 'Installer', 'guard_name' => 'web']);

    $here = trainingReader($company);
    // A member of both companies who is an installer only in the other one.
    $elsewhere = trainingReader($company);
    $elsewhere->allowedCompanies()->syncWithoutDetaching([$other->id]);

    DB::table('company_membership_roles')->insert([
        ['user_id' => $here->id, 'company_id' => $company->id, 'role_id' => $role->id],
        ['user_id' => $elsewhere->id, 'company_id' => $other->id, 'role_id' => $role->id],
    ]);
    ProcedureHelper::flush();

    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    $training = app(Training::class);

    expect($training->roleOptions($company->id))->toBe([$role->id => 'Installer']);

    $track = trainingTrack($manager, [$procedure], roles: [$role]);

    expect(collect($training->teamProgress($track, $manager))->pluck('user.id')->all())->toBe([$here->id])
        ->and($training->tracksFor($here, $company->id)->modelKeys())->toBe([$track->id])
        ->and($training->tracksFor($elsewhere, $company->id))->toHaveCount(0);
});

it('marks an assigned person who may not read procedures as no access', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $reader = trainingReader($company);
    $noAccess = ProcedureHelper::member($company);
    // Reads through a tenant role, so the preloaded answers are used too.
    $throughRole = ProcedureHelper::member($company);
    $role = Role::query()->create(['name' => 'Installer', 'guard_name' => 'web']);
    $role->givePermissionTo(ProceduresAccess::READ_PERMISSION);
    DB::table('company_membership_roles')->insert(['user_id' => $throughRole->id, 'company_id' => $company->id, 'role_id' => $role->id]);
    ProcedureHelper::flush();

    $manager = trainingManager($company);
    $procedure = trainingProcedure($folder, 'Set the APN');
    $track = trainingTrack($manager, [$procedure], users: [$reader, $noAccess, $throughRole]);

    $access = collect(app(Training::class)->teamProgress($track, $manager))->mapWithKeys(fn (array $row): array => [$row['user']->id => $row['can_read']]);

    expect($access[$reader->id])->toBeTrue()
        ->and($access[$throughRole->id])->toBeTrue()
        ->and($access[$noAccess->id])->toBeFalse();

    Livewire::test(EditTrack::class, ['record' => $track->getRouteKey()])
        ->assertSee(__('procedures::training.team.no-access'));
});

it('asks the same number of queries for a large team and many tracks', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $people = array_map(fn (): User => trainingReader($company), range(1, 6));
    $manager = trainingManager($company);
    $procedures = array_map(fn (int $n): Procedure => trainingProcedure($folder, "Procedure {$n}"), range(1, 3));
    $training = app(Training::class);
    $small = trainingTrack($manager, $procedures, users: [$people[0], $manager], name: 'Small');
    $large = trainingTrack($manager, $procedures, users: $people, name: 'Large');

    foreach ($people as $person) {
        $training->confirmRead($procedures[0], $person, 1);
    }

    $team = fn (Track $track): int => trainingQueries(function () use ($training, $track, $manager): void {
        app(TenantRoleResolver::class)->forget();
        $training->teamProgress($track, $manager);
    });

    $team($small);

    expect($team($large))->toBe($team($small));

    // The Library: both panels, with two tracks and then with six.
    $library = fn (): int => trainingQueries(fn () => Livewire::test(Library::class)
        ->assertSeeHtml('data-your-training')
        ->assertSeeHtml('data-team-training'));

    $library();
    $before = $library();

    foreach (range(1, 4) as $n) {
        trainingTrack($manager, $procedures, users: [$manager, $people[$n]], name: "Track {$n}");
    }

    expect($library())->toBe($before);
});
