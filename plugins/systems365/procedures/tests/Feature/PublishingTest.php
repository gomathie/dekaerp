<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Publisher (plan 14 Task 4, D-SOP-4; Review Focus 4): publishing writes an
 * immutable, numbered version; readers see the newest version, never the
 * draft; restore copies a version into the draft and never edits it; every
 * guard is repeated because the super-admin Gate::before skips policies.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
});

/**
 * Read, create, update and publish: what a publishing editor's role holds.
 *
 * @return array<int, string>
 */
function procedurePublisherPermissions(): array
{
    return [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ];
}

/**
 * @return array<string, mixed>
 */
function procedurePublishingData(Folder $folder, array $overrides = []): array
{
    return array_merge([
        'folder_id'   => $folder->id,
        'title'       => 'Install a tracker in a Hilux',
        'summary'     => 'Behind the glovebox.',
        'difficulty'  => Difficulty::MEDIUM,
        'minutes'     => 45,
        'tools'       => 'Multimeter',
        'safety_note' => 'Disconnect the battery first.',
        'tags'        => ['Hilux'],
        'product_ids' => [],
        'steps'       => [
            ['title' => 'Open the glovebox', 'body' => 'Two clips at the back.'],
            ['title' => 'Set the APN', 'body' => 'Send by SMS.', 'command' => '  setparam 2001:internet'],
        ],
    ], $overrides);
}

it('publishes version 1, then 2, and readers see the newest', function (): void {
    Storage::fake('public');

    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $product = ProcedureHelper::product($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());

    $photo = ProcedureFiles::storePhoto(UploadedFile::fake()->image('dash.jpg'), $company->id);

    $procedure = app(ProcedureWriter::class)->save(null, procedurePublishingData($folder, [
        'product_ids' => [$product->id],
        'steps'       => [
            ['title' => 'Open the glovebox', 'body' => 'Two clips at the back.', 'photos' => [['path' => $photo, 'caption' => 'White wire']]],
            ['title' => 'Set the APN', 'body' => 'Send by SMS.', 'command' => '  setparam 2001:internet'],
        ],
    ]), $actor);

    expect($procedure->state)->toBe(ProcedureState::DRAFT)
        ->and($procedure->currentVersion())->toBeNull();

    $first = app(Publisher::class)->publish($procedure, $actor, 'First issue', false);
    $procedure->refresh();

    expect($first->number)->toBe(1)
        ->and((int) $first->company_id)->toBe($company->id)
        ->and((int) $first->published_by_id)->toBe($actor->id)
        ->and($first->note)->toBe('First issue')
        ->and($first->asks_reread)->toBeFalse()
        ->and($first->snapshot['title'])->toBe('Install a tracker in a Hilux')
        ->and($first->snapshot['difficulty'])->toBe('medium')
        ->and($first->snapshot['tags'])->toBe(['Hilux'])
        ->and($first->snapshot['product_ids'])->toBe([$product->id])
        ->and(array_column($first->snapshot['steps'], 'title'))->toBe(['Open the glovebox', 'Set the APN'])
        ->and($first->snapshot['steps'][0]['photos'])->toBe([['path' => $photo, 'caption' => 'White wire']])
        ->and($first->snapshot['steps'][1]['command'])->toBe('  setparam 2001:internet')
        ->and($procedure->state)->toBe(ProcedureState::PUBLISHED)
        ->and($procedure->published_at)->not->toBeNull()
        ->and($procedure->search_text)->toContain('Two clips at the back.');

    app(ProcedureWriter::class)->save($procedure, procedurePublishingData($folder, [
        'title' => 'Install a tracker in a Hilux (2018 on)',
    ]), $actor);

    $second = app(Publisher::class)->publish($procedure, $actor, null, true);

    $reader = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);
    $current = $procedure->fresh()->currentVersion();

    expect($second->number)->toBe(2)
        ->and($second->asks_reread)->toBeTrue()
        ->and($current->is($second))->toBeTrue()
        ->and($current->snapshot['title'])->toBe('Install a tracker in a Hilux (2018 on)')
        ->and(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->pluck('number')->map(fn ($number): int => (int) $number)->sort()->values()->all())->toBe([1, 2])
        ->and($reader->can('view', $procedure->fresh()))->toBeTrue();
});

it('numbers a double publish once', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());

    $procedure = app(ProcedureWriter::class)->save(null, procedurePublishingData($folder), $actor);

    // A double click: two calls holding the same stale copy, in the same
    // second. The row lock makes the second number after the first.
    $click = Procedure::withoutGlobalScopes()->findOrFail($procedure->id);

    $one = app(Publisher::class)->publish($click, $actor, null, false);
    $two = app(Publisher::class)->publish($click, $actor, null, false);

    expect([$one->number, $two->number])->toBe([1, 2]);

    // The backstop: the database refuses a second version with a number
    // already taken (in a savepoint, so the test's transaction survives).
    expect(fn () => DB::transaction(fn () => DB::table('procedures_versions')->insert([
        'company_id'   => $company->id,
        'procedure_id' => $procedure->id,
        'number'       => 2,
        'snapshot'     => json_encode(['title' => 'Copy']),
        'published_at' => now(),
        'asks_reread'  => false,
        'created_at'   => now(),
        'updated_at'   => now(),
    ])))->toThrow(UniqueConstraintViolationException::class);

    expect(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(2);
});

it('never edits a version: restore copies it into the draft', function (): void {
    Storage::fake('public');

    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $owner = ProcedureHelper::member($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());
    $writer = app(ProcedureWriter::class);

    $photo = ProcedureFiles::storePhoto(UploadedFile::fake()->image('dash.jpg'), $company->id);

    $procedure = $writer->save(null, procedurePublishingData($folder, [
        'steps' => [
            ['title' => 'Open the glovebox', 'body' => 'Two clips.', 'photos' => [['path' => $photo, 'caption' => 'White wire']]],
            ['title' => 'Set the APN', 'command' => 'setparam 2001:internet'],
        ],
    ]), $actor);

    $version = app(Publisher::class)->publish($procedure, $actor, null, false);
    // As stored: jsonb orders object keys its own way.
    $snapshot = $version->fresh()->snapshot;

    [$firstStep, $secondStep] = Step::withoutGlobalScopes()->where('procedure_id', $procedure->id)->orderBy('sort')->get()->all();

    // A wrong edit: new title, other tags, first step rewritten without its
    // photo, second step removed, a new one added, another owner.
    $writer->save($procedure, procedurePublishingData($folder, [
        'title'            => 'Wrong title',
        'tags'             => ['Corolla'],
        'owner_id'         => $owner->id,
        'check_every_days' => 30,
        'steps'            => [
            ['id' => $firstStep->id, 'title' => 'Wrong step', 'photos' => []],
            ['title' => 'Extra step'],
        ],
    ]), $actor);

    // A reader may not restore; only an editor rewrites the draft.
    $reader = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    expect(fn () => app(Publisher::class)->restore($version, $reader))->toThrow(AuthorizationException::class);

    $restored = app(Publisher::class)->restore($version, $actor);

    $steps = Step::withoutGlobalScopes()->where('procedure_id', $procedure->id)->orderBy('sort')->with('photos')->get();

    expect($restored->title)->toBe('Install a tracker in a Hilux')
        // The state is left as it is: still published, still version 1.
        ->and($restored->fresh()->state)->toBe(ProcedureState::PUBLISHED)
        ->and($restored->tags->pluck('name')->all())->toBe(['Hilux'])
        ->and($steps->pluck('title')->all())->toBe(['Open the glovebox', 'Set the APN'])
        ->and($steps[1]->command)->toBe('setparam 2001:internet')
        // A step that still exists keeps its row; one removed since is new.
        ->and($steps[0]->id)->toBe($firstStep->id)
        ->and($steps[1]->id)->not->toBe($secondStep->id)
        ->and($steps[0]->photos->pluck('path')->all())->toBe([$photo])
        // Who looks after it is not content: the owner and interval stay.
        ->and((int) $restored->owner_id)->toBe($owner->id)
        ->and((int) $restored->check_every_days)->toBe(30)
        ->and(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(1)
        ->and($version->fresh()->snapshot)->toBe($snapshot);

    // The version itself can be neither changed nor deleted.
    expect(fn () => $version->fresh()->forceFill(['note' => 'Edited'])->save())->toThrow(LogicException::class)
        ->and(fn () => $version->fresh()->delete())->toThrow(LogicException::class)
        ->and($version->fresh()->note)->toBeNull();
});

it('refuses publish without publish_procedure_procedure', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $editor = ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
    ]);

    $procedure = app(ProcedureWriter::class)->save(null, procedurePublishingData($folder), $editor);

    // Editing rights alone do not publish.
    expect(fn () => app(Publisher::class)->publish($procedure, $editor, null, false))
        ->toThrow(AuthorizationException::class);

    // A publisher of another company only: membership comes first.
    $outsider = ProcedureHelper::actingAsMember($other, procedurePublisherPermissions());

    expect(fn () => app(Publisher::class)->publish($procedure, $outsider, null, false))
        ->toThrow(AuthorizationException::class);

    // A publisher of this company still needs a procedure with steps.
    $publisher = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());
    $empty = app(ProcedureWriter::class)->save(null, procedurePublishingData($folder, ['steps' => []]), $publisher);

    try {
        app(Publisher::class)->publish($empty, $publisher, null, false);
        $errors = [];
    } catch (ValidationException $exception) {
        $errors = array_keys($exception->errors());
    }

    expect($errors)->toBe(['steps']);

    // The super-admin Gate::before skips policies; the Publisher still
    // refuses a company without the grant.
    $pluginId = DB::table('plugins')->where('name', 'procedures')->value('id');
    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->delete();

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    Auth::guard('web')->login($admin);
    ProcedureHelper::useWebGuard();
    ProcedureHelper::flush();

    expect($admin->isSuperAdmin())->toBeTrue()
        ->and(fn () => app(Publisher::class)->publish($procedure, $admin, null, false))
        ->toThrow(ProceduresNotEnabledException::class)
        ->and(Version::withoutGlobalScopes()->count())->toBe(0)
        ->and($procedure->fresh()->state)->toBe(ProcedureState::DRAFT)
        ->and($empty->fresh()->state)->toBe(ProcedureState::DRAFT);
});

it('keeps a published procedure readable while its draft changes', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());

    $procedure = app(ProcedureWriter::class)->save(null, procedurePublishingData($folder), $actor);
    app(Publisher::class)->publish($procedure, $actor, null, false);

    app(ProcedureWriter::class)->save($procedure, procedurePublishingData($folder, [
        'title' => 'Half-written new title',
        'steps' => [['title' => 'Not ready yet', 'body' => 'Draft text only.']],
    ]), $actor);

    $reader = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);
    $fresh = $procedure->fresh();
    $current = $fresh->currentVersion();

    expect($fresh->state)->toBe(ProcedureState::PUBLISHED)
        ->and($reader->can('view', $fresh))->toBeTrue()
        // Readers read the version, never the draft columns.
        ->and($current->number)->toBe(1)
        ->and($current->snapshot['title'])->toBe('Install a tracker in a Hilux')
        ->and(array_column($current->snapshot['steps'], 'title'))->toBe(['Open the glovebox', 'Set the APN'])
        ->and($fresh->search_text)->toContain('Two clips at the back.')
        ->and($fresh->search_text)->not->toContain('Draft text only.');
});
