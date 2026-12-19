<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Systems365\PlatformBilling\Services\CompanyReadOnlyWriteGuard;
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
 * Publisher (plan 12 Task 4, D-SOP-4; Review Focus 4): publishing writes an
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

/**
 * The refusal as field => first message; an empty array if nothing was
 * refused.
 *
 * @return array<string, string>
 */
function procedurePublishErrors(callable $call): array
{
    try {
        $call();
    } catch (ValidationException $exception) {
        return array_map(fn (array $messages): string => $messages[0], $exception->errors());
    }

    return [];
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
        ->and($first->snapshot['attachment_ids'])->toBe([])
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
    // second. The second waits on the row lock, then finds nothing new and
    // gets the first call's version: one version, numbered once.
    $click = Procedure::withoutGlobalScopes()->findOrFail($procedure->id);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $one = app(Publisher::class)->publish($click, $actor, null, false);

    $queries = array_column(DB::getQueryLog(), 'query');
    DB::disableQueryLog();

    $two = app(Publisher::class)->publish($click, $actor, null, false);

    expect($one->number)->toBe(1)
        ->and($two->is($one))->toBeTrue()
        ->and(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(1);

    // The lock is taken before the number is read; read first, two clicks
    // would both see "no version yet" and both pick 1.
    $lockAt = collect($queries)->search(fn (string $sql): bool => str_contains($sql, 'from "procedures_procedures"') && str_contains($sql, 'for update'));
    $numberAt = collect($queries)->search(fn (string $sql): bool => str_contains($sql, 'max("number")') && str_contains($sql, 'from "procedures_versions"'));

    expect($lockAt)->toBeInt()
        ->and($numberAt)->toBeInt()
        ->and($lockAt)->toBeLessThan($numberAt);

    // The backstop: the database refuses a second version with a number
    // already taken (in a savepoint, so the test's transaction survives).
    expect(fn () => DB::transaction(fn () => DB::table('procedures_versions')->insert([
        'company_id'   => $company->id,
        'procedure_id' => $procedure->id,
        'number'       => 1,
        'snapshot'     => json_encode(['title' => 'Copy']),
        'published_at' => now(),
        'asks_reread'  => false,
        'created_at'   => now(),
        'updated_at'   => now(),
    ])))->toThrow(UniqueConstraintViolationException::class);

    expect(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(1);
});

it('gives number 2 to a second publish after the draft changed', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());
    $writer = app(ProcedureWriter::class);

    $procedure = $writer->save(null, procedurePublishingData($folder), $actor);
    $one = app(Publisher::class)->publish($procedure, $actor, null, false);

    $writer->save($procedure, procedurePublishingData($folder, ['summary' => 'Under the dashboard.']), $actor);
    $two = app(Publisher::class)->publish($procedure, $actor, null, false);

    // Nothing changed in the text, but a new note is a deliberate publish
    // (not a repeat of version 2): it makes a version.
    $three = app(Publisher::class)->publish($procedure, $actor, 'Checked again', false);

    expect([$one->number, $two->number, $three->number])->toBe([1, 2, 3])
        ->and($two->snapshot['summary'])->toBe('Under the dashboard.')
        ->and($procedure->fresh()->currentVersion()->is($three))->toBeTrue();
});

it('keeps one version for a double publish with a note and a re-read request', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());

    $procedure = app(ProcedureWriter::class)->save(null, procedurePublishingData($folder), $actor);
    $click = Procedure::withoutGlobalScopes()->findOrFail($procedure->id);

    // Two clicks on the publish dialog with the same note and "ask everyone
    // to read it again": one version, so read confirmations reset once.
    $one = app(Publisher::class)->publish($click, $actor, 'Firmware 1.10', true);
    $two = app(Publisher::class)->publish($click, $actor, 'Firmware 1.10', true);

    expect($two->is($one))->toBeTrue()
        ->and($one->asks_reread)->toBeTrue()
        ->and(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(1);
});

it('makes a new version when only 1.10 becomes 1.1 in a step', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());
    $writer = app(ProcedureWriter::class);

    $procedure = $writer->save(null, procedurePublishingData($folder, [
        'steps' => [['title' => 'Firmware', 'command' => '1.10']],
    ]), $actor);
    $one = app(Publisher::class)->publish($procedure, $actor, null, false);

    // PHP's == takes "1.10" for "1.1"; the comparison must not.
    $writer->save($procedure, procedurePublishingData($folder, [
        'steps' => [['title' => 'Firmware', 'command' => '1.1']],
    ]), $actor);
    $two = app(Publisher::class)->publish($procedure, $actor, null, false);

    expect($one->number)->toBe(1)
        ->and($two->number)->toBe(2)
        ->and($two->snapshot['steps'][0]['command'])->toBe('1.1')
        ->and($procedure->fresh()->currentVersion()->is($two))->toBeTrue();
});

it('refuses a query-builder change or delete of a version, but lets a deleted publisher be cleared', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());

    $procedure = app(ProcedureWriter::class)->save(null, procedurePublishingData($folder), $actor);

    // Published by someone else, who is deleted below.
    $publisher = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());
    $version = app(Publisher::class)->publish($procedure, $publisher, null, false);

    // Query-builder writes skip the model's hooks; the database trigger
    // refuses them (each in a savepoint, so the test's transaction survives),
    // even clearing published_by_id when no user was deleted.
    expect(fn () => DB::transaction(fn () => DB::table('procedures_versions')->where('id', $version->id)->update(['note' => 'Edited'])))
        ->toThrow(QueryException::class)
        ->and(fn () => DB::transaction(fn () => DB::table('procedures_versions')->where('id', $version->id)->update(['published_by_id' => null])))
        ->toThrow(QueryException::class)
        ->and(fn () => DB::transaction(fn () => DB::table('procedures_versions')->where('id', $version->id)->delete()))
        ->toThrow(QueryException::class)
        ->and(fn () => DB::transaction(fn () => DB::statement('TRUNCATE procedures_versions CASCADE')))
        ->toThrow(QueryException::class)
        ->and((int) Version::withoutGlobalScopes()->findOrFail($version->id)->published_by_id)->toBe($publisher->id);

    // Deleting the publisher: the users foreign key's SET NULL passes.
    DB::table('users')->where('id', $publisher->id)->delete();

    $stored = Version::withoutGlobalScopes()->findOrFail($version->id);

    expect($stored->published_by_id)->toBeNull()
        ->and($stored->number)->toBe(1)
        ->and($stored->note)->toBeNull()
        ->and($stored->snapshot['title'])->toBe('Install a tracker in a Hilux');
});

it('refuses publish in a read-only company, of an archived procedure, and with a note that is too long', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());
    $writer = app(ProcedureWriter::class);

    $archived = $writer->save(null, procedurePublishingData($folder), $actor);
    DB::table('procedures_procedures')->where('id', $archived->id)->update(['state' => ProcedureState::ARCHIVED->value]);

    $noted = $writer->save(null, procedurePublishingData($folder), $actor);
    $locked = $writer->save(null, procedurePublishingData($folder), $actor);

    expect(procedurePublishErrors(fn () => app(Publisher::class)->publish($archived, $actor, null, false)))
        ->toBe(['procedure' => __('procedures::procedures.publisher.archived')])
        ->and(procedurePublishErrors(fn () => app(Publisher::class)->publish($noted, $actor, str_repeat('a', Publisher::MAX_NOTE + 1), false)))
        ->toBe(['note' => __('procedures::procedures.publisher.note-too-long', ['max' => Publisher::MAX_NOTE])]);

    // A trial that has ended makes the company read-only (platform billing).
    DB::table('companies')->where('id', $company->id)->update([
        'account_type' => 'test',
        'test_ends_at' => now()->subDay(),
    ]);

    expect(procedurePublishErrors(fn () => app(Publisher::class)->publish($locked, $actor, null, false)))
        ->toBe(['company_id' => CompanyReadOnlyWriteGuard::MESSAGE])
        ->and(Version::withoutGlobalScopes()->count())->toBe(0)
        ->and($archived->fresh()->state)->toBe(ProcedureState::ARCHIVED)
        ->and($noted->fresh()->state)->toBe(ProcedureState::DRAFT)
        ->and($locked->fresh()->state)->toBe(ProcedureState::DRAFT)
        ->and($locked->fresh()->published_at)->toBeNull();
});

it('refuses a restore of a missing version, and one whose product was deleted since', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $product = ProcedureHelper::product($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());
    $writer = app(ProcedureWriter::class);

    $procedure = $writer->save(null, procedurePublishingData($folder, ['product_ids' => [$product->id]]), $actor);
    $version = app(Publisher::class)->publish($procedure, $actor, null, false);

    $writer->save($procedure, procedurePublishingData($folder, ['title' => 'Changed', 'product_ids' => []]), $actor);

    $missing = (new Version)->forceFill(['id' => $version->id + 1000]);

    expect(procedurePublishErrors(fn () => app(Publisher::class)->restore($missing, $actor)))
        ->toBe(['version' => __('procedures::procedures.versions.not-found')]);

    DB::table('products_products')->where('id', $product->id)->update(['deleted_at' => now()]);

    expect(procedurePublishErrors(fn () => app(Publisher::class)->restore($version, $actor)))
        ->toBe(['product_ids' => __('procedures::procedures.writer.product-not-allowed')])
        ->and($procedure->fresh()->title)->toBe('Changed')
        ->and($procedure->fresh()->products()->allRelatedIds()->all())->toBe([])
        ->and(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(1);
});

it('answers someone of another company as if the procedure or version did not exist', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedurePublisherPermissions());

    $procedure = app(ProcedureWriter::class)->save(null, procedurePublishingData($folder), $actor);
    $version = app(Publisher::class)->publish($procedure, $actor, null, false);

    app(ProcedureWriter::class)->save($procedure, procedurePublishingData($folder, ['title' => 'Changed']), $actor);

    // A publisher and editor in their own company only.
    $outsider = ProcedureHelper::actingAsMember($other, procedurePublisherPermissions());

    $notFound = ['procedure' => __('procedures::procedures.writer.procedure-not-found')];
    $ghost = (new Procedure)->forceFill(['id' => $procedure->id + 1000]);
    $ghost->exists = true;

    // The same answer for an existing id of another company as for none.
    expect(procedurePublishErrors(fn () => app(Publisher::class)->publish($procedure, $outsider, null, false)))->toBe($notFound)
        ->and(procedurePublishErrors(fn () => app(Publisher::class)->publish($ghost, $outsider, null, false)))->toBe($notFound)
        ->and(procedurePublishErrors(fn () => app(Publisher::class)->restore($version, $outsider)))
        ->toBe(['version' => __('procedures::procedures.versions.not-found')])
        ->and(Version::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(1)
        ->and($procedure->fresh()->title)->toBe('Changed');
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

    // A publisher of another company only: membership comes first, and the
    // answer does not even admit the procedure exists.
    $outsider = ProcedureHelper::actingAsMember($other, procedurePublisherPermissions());

    expect(array_keys(procedurePublishErrors(fn () => app(Publisher::class)->publish($procedure, $outsider, null, false))))
        ->toBe(['procedure']);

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
