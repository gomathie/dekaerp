<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\StepPhoto;
use Systems365\Procedure\Models\Tag;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * ProcedureWriter (plan 12 Task 2, D-SOP-3, D-SOP-5, D-SOP-6; Review Focus
 * 1 and 5): the only writer of a procedure's draft. The company comes from
 * the folder; every id from another company is refused naming its field,
 * never saved and never dropped; tags are per company; every guard is
 * repeated because the super-admin Gate::before skips policies.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
});

/**
 * @return array<string, mixed>
 */
function procedureWriterData(Folder $folder, array $overrides = []): array
{
    return array_merge([
        'folder_id'        => $folder->id,
        'title'            => 'Install a tracker in a Hilux',
        'summary'          => 'Behind the glovebox, ignition on the white wire.',
        'difficulty'       => Difficulty::MEDIUM,
        'minutes'          => 45,
        'tools'            => 'Multimeter, 10 mm socket',
        'safety_note'      => 'Disconnect the battery first.',
        'check_every_days' => 90,
        'tags'             => [],
        'product_ids'      => [],
        'steps'            => [
            ['title' => 'Open the glovebox', 'body' => 'Two clips at the back.'],
        ],
    ], $overrides);
}

/**
 * Read, create and update: what an editor's role holds.
 *
 * @return array<int, string>
 */
function procedureEditorPermissions(): array
{
    return [ProceduresAccess::READ_PERMISSION, ProceduresAccess::CREATE_PERMISSION, ProceduresAccess::EDIT_PERMISSION];
}

/**
 * The fields a refusal names.
 *
 * @return array<int, string>
 */
function procedureWriterErrors(callable $write): array
{
    try {
        $write();
    } catch (ValidationException $exception) {
        return array_keys($exception->errors());
    }

    throw new RuntimeException('Expected a validation error.');
}

it('saves a draft with its steps in order and its company from the folder', function (): void {
    $mine = ProcedureHelper::company();
    $other = ProcedureHelper::company();

    $folder = ProcedureHelper::folder($mine, 'Toyota');
    $ownProduct = ProcedureHelper::product($mine);
    $sharedProduct = ProcedureHelper::product($mine, shared: true);

    // A member of both companies, working in the other one right now.
    $actor = ProcedureHelper::actingAsMember([$mine, $other], procedureEditorPermissions());
    CompanyHelper::setActive([$other->id]);
    ProcedureHelper::flush();

    $procedure = app(ProcedureWriter::class)->save(null, procedureWriterData($folder, [
        'tags'        => ['Hilux', '2016–2020', ' hilux '],
        'product_ids' => [$ownProduct->id, $sharedProduct->id],
        'steps'       => [
            ['title' => 'Open the glovebox', 'body' => 'Two clips at the back.'],
            ['title' => 'Set the APN', 'body' => 'Send by SMS.', 'command' => 'setparam 2001:internet'],
            ['title' => 'Test', 'body' => 'Ignition on, wait for the green light.'],
        ],
    ]), $actor);

    $steps = Step::withoutGlobalScopes()->where('procedure_id', $procedure->id)->orderBy('sort')->get();

    expect((int) $procedure->company_id)->toBe($mine->id)
        ->and($procedure->state)->toBe(ProcedureState::DRAFT)
        ->and($procedure->difficulty)->toBe(Difficulty::MEDIUM)
        ->and((int) $procedure->owner_id)->toBe($actor->id)
        ->and((int) $procedure->creator_id)->toBe($actor->id)
        ->and($steps->pluck('title')->all())->toBe(['Open the glovebox', 'Set the APN', 'Test'])
        ->and($steps->pluck('sort')->all())->toBe([1, 2, 3])
        ->and($steps->pluck('company_id')->map(fn ($id): int => (int) $id)->unique()->all())->toBe([$mine->id])
        // "Hilux" and " hilux " are one tag of this company.
        ->and($procedure->tags->pluck('name')->sort()->values()->all())->toBe(['2016–2020', 'Hilux'])
        ->and($procedure->tags->pluck('company_id')->map(fn ($id): int => (int) $id)->unique()->all())->toBe([$mine->id])
        ->and($procedure->products->pluck('id')->sort()->values()->all())->toBe(collect([$ownProduct->id, $sharedProduct->id])->sort()->values()->all());

    // Reorder, drop one, add one: kept steps keep their rows (field notes
    // stay attached), the dropped one goes.
    [$first, $second, $third] = $steps->all();

    $edited = app(ProcedureWriter::class)->save($procedure, procedureWriterData($folder, [
        'tags'        => ['Hilux'],
        'product_ids' => [$ownProduct->id],
        'steps'       => [
            ['id' => $third->id, 'title' => 'Test', 'body' => 'Ignition on.'],
            ['id'    => $first->id, 'title' => 'Open the glovebox', 'body' => 'Two clips.'],
            ['title' => 'Close up', 'body' => 'Refit the glovebox.'],
        ],
    ]), $actor);

    $after = Step::withoutGlobalScopes()->where('procedure_id', $procedure->id)->orderBy('sort')->get();

    expect($edited->id)->toBe($procedure->id)
        ->and($after->pluck('title')->all())->toBe(['Test', 'Open the glovebox', 'Close up'])
        ->and($after[0]->id)->toBe($third->id)
        ->and($after[1]->id)->toBe($first->id)
        ->and(Step::withoutGlobalScopes()->whereKey($second->id)->exists())->toBeFalse()
        ->and($edited->tags->pluck('name')->all())->toBe(['Hilux'])
        ->and($edited->products->pluck('id')->all())->toBe([$ownProduct->id]);
});

it('refuses a product of another company, naming the field', function (): void {
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();

    $folder = ProcedureHelper::folder($mine);
    $ownProduct = ProcedureHelper::product($mine);
    $foreignProduct = ProcedureHelper::product($theirs);

    $actor = ProcedureHelper::actingAsMember($mine, procedureEditorPermissions());

    $fields = procedureWriterErrors(fn () => app(ProcedureWriter::class)->save(null, procedureWriterData($folder, [
        'product_ids' => [$ownProduct->id, $foreignProduct->id],
    ]), $actor));

    expect($fields)->toBe(['product_ids'])
        // Refused as a whole: the own product is not saved without the other.
        ->and(Procedure::withoutGlobalScopes()->where('company_id', $mine->id)->count())->toBe(0)
        ->and(DB::table('procedures_procedure_product')->count())->toBe(0);
});

it('refuses a folder or owner of another company', function (): void {
    $mine = ProcedureHelper::company();
    $second = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();

    $folder = ProcedureHelper::folder($mine);
    $secondFolder = ProcedureHelper::folder($second);
    $foreignFolder = ProcedureHelper::folder($theirs);

    $outsider = ProcedureHelper::member($theirs);
    $inactive = ProcedureHelper::member($mine);
    $inactive->forceFill(['is_active' => false])->saveQuietly();

    $actor = ProcedureHelper::actingAsMember([$mine, $second], procedureEditorPermissions());
    $writer = app(ProcedureWriter::class);

    // A folder of a company the actor is not a member of reads as missing.
    expect(procedureWriterErrors(fn () => $writer->save(null, procedureWriterData($foreignFolder), $actor)))->toBe(['folder_id'])
        ->and(procedureWriterErrors(fn () => $writer->save(null, procedureWriterData($folder, ['folder_id' => 999999]), $actor)))->toBe(['folder_id'])
        // The owner re-checks the procedure: an active member of its company.
        ->and(procedureWriterErrors(fn () => $writer->save(null, procedureWriterData($folder, ['owner_id' => $outsider->id]), $actor)))->toBe(['owner_id'])
        ->and(procedureWriterErrors(fn () => $writer->save(null, procedureWriterData($folder, ['owner_id' => $inactive->id]), $actor)))->toBe(['owner_id'])
        ->and(Procedure::withoutGlobalScopes()->count())->toBe(0);

    $procedure = $writer->save(null, procedureWriterData($folder), $actor);
    $otherProcedure = $writer->save(null, procedureWriterData($folder, ['title' => 'Another']), $actor);
    $otherStep = Step::withoutGlobalScopes()->where('procedure_id', $otherProcedure->id)->firstOrFail();

    // Moving into a folder of another of the actor's companies would move
    // the procedure under another tenant.
    expect(procedureWriterErrors(fn () => $writer->save($procedure, procedureWriterData($secondFolder), $actor)))->toBe(['folder_id'])
        // A step of another procedure is refused, never re-parented.
        ->and(procedureWriterErrors(fn () => $writer->save($procedure, procedureWriterData($folder, [
            'steps' => [['id' => $otherStep->id, 'title' => 'Stolen']],
        ]), $actor)))->toBe(['steps.0.id'])
        // A typed path is refused naming the photo (Task 3 replaced the
        // interim "no photos yet" refusal with the stored-path check).
        ->and(procedureWriterErrors(fn () => $writer->save($procedure, procedureWriterData($folder, [
            'steps' => [['title' => 'Photo', 'photos' => [['path' => '../../.env', 'caption' => null]]]],
        ]), $actor)))->toBe(['steps.0.photos.0.path']);

    expect((int) $procedure->fresh()->folder_id)->toBe($folder->id)
        ->and((int) $otherStep->fresh()->procedure_id)->toBe($otherProcedure->id)
        ->and($otherStep->fresh()->title)->not->toBe('Stolen');
});

it('refuses a folder whose parent is in another space, or inside itself', function (): void {
    $company = ProcedureHelper::company();

    [$installs, $devices, $toyota, $hilux] = CompanyHelper::asNobody(function () use ($company): array {
        $installs = Space::factory()->company($company)->create(['name' => 'Vehicle installs']);
        $devices = Space::factory()->company($company)->create(['name' => 'Device setup']);
        $toyota = Folder::query()->create(['space_id' => $installs->id, 'name' => 'Toyota']);
        $hilux = Folder::query()->create(['space_id' => $installs->id, 'parent_id' => $toyota->id, 'name' => 'Hilux']);

        return [$installs, $devices, $toyota, $hilux];
    });

    $elsewhere = fn () => CompanyHelper::asNobody(fn () => Folder::query()->create([
        'space_id' => $devices->id, 'parent_id' => $toyota->id, 'name' => 'Teltonika',
    ]));

    expect(procedureWriterErrors($elsewhere))->toBe(['parent_id'])
        ->and(procedureWriterErrors(fn () => $toyota->fresh()->update(['parent_id' => $hilux->id])))->toBe(['parent_id'])
        ->and(procedureWriterErrors(fn () => $toyota->fresh()->update(['parent_id' => $toyota->id])))->toBe(['parent_id'])
        ->and($toyota->fresh()->parent_id)->toBeNull()
        ->and(Folder::withoutGlobalScopes()->where('name', 'Teltonika')->exists())->toBeFalse();
});

it('creates tags per company, so the same name in two companies stays two tags', function (): void {
    $hitrace = ProcedureHelper::company();
    $trace = ProcedureHelper::company();

    // The same folder name in both companies: two independent folders.
    $hitraceFolder = ProcedureHelper::folder($hitrace, 'Toyota');
    $traceFolder = ProcedureHelper::folder($trace, 'Toyota');

    $writer = app(ProcedureWriter::class);

    $traceActor = ProcedureHelper::actingAsMember($trace, procedureEditorPermissions());
    $traceProcedure = $writer->save(null, procedureWriterData($traceFolder, ['tags' => ['Hilux']]), $traceActor);

    $hitraceActor = ProcedureHelper::actingAsMember($hitrace, procedureEditorPermissions());
    $hitraceProcedure = $writer->save(null, procedureWriterData($hitraceFolder, ['tags' => ['Hilux']]), $hitraceActor);
    // Typed again in another case: the company's own tag is reused.
    $again = $writer->save(null, procedureWriterData($hitraceFolder, ['title' => 'Second', 'tags' => ['HILUX']]), $hitraceActor);

    $tags = Tag::withoutGlobalScopes()->whereRaw('LOWER(name) = ?', ['hilux'])->get();

    expect($tags)->toHaveCount(2)
        ->and($tags->pluck('company_id')->map(fn ($id): int => (int) $id)->sort()->values()->all())
        ->toBe(collect([$hitrace->id, $trace->id])->sort()->values()->all())
        ->and((int) $hitraceProcedure->tags->first()->company_id)->toBe($hitrace->id)
        ->and((int) $traceProcedure->tags->first()->company_id)->toBe($trace->id)
        ->and($again->tags->first()->id)->toBe($hitraceProcedure->tags->first()->id)
        ->and((int) $hitraceProcedure->company_id)->toBe($hitrace->id)
        ->and((int) $traceProcedure->company_id)->toBe($trace->id);

    // The other company's folder of the same name is not this actor's.
    expect(procedureWriterErrors(fn () => $writer->save(null, procedureWriterData($traceFolder), $hitraceActor)))->toBe(['folder_id']);
});

it('refuses a reader without update permission, even a super admin acting in a company without the grant', function (): void {
    $company = ProcedureHelper::company();
    $ungranted = ProcedureHelper::company();

    $folder = ProcedureHelper::folder($company);
    $ungrantedFolder = ProcedureHelper::folder($ungranted);

    $reader = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    expect(fn () => app(ProcedureWriter::class)->save(null, procedureWriterData($folder), $reader))
        ->toThrow(AuthorizationException::class);

    $pluginId = DB::table('plugins')->where('name', 'procedures')->value('id');
    DB::table('company_plugin')->where('company_id', $ungranted->id)->where('plugin_id', $pluginId)->delete();

    // The super-admin Gate::before skips policies; the writer still refuses.
    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    Auth::guard('web')->login($admin);
    ProcedureHelper::useWebGuard();
    ProcedureHelper::flush();

    expect($admin->isSuperAdmin())->toBeTrue()
        ->and(fn () => app(ProcedureWriter::class)->save(null, procedureWriterData($ungrantedFolder, ['owner_id' => $reader->id]), $admin))
        ->toThrow(ProceduresNotEnabledException::class)
        ->and(Procedure::withoutGlobalScopes()->count())->toBe(0);
});

it('keeps a command exactly as typed, spaces included', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedureEditorPermissions());

    $procedure = app(ProcedureWriter::class)->save(null, procedureWriterData($folder, [
        'steps' => [
            ['title' => 'Set the APN', 'body' => "Line one\nLine two", 'command' => '  setparam 2001:internet'],
        ],
    ]), $actor);

    $step = Step::withoutGlobalScopes()->where('procedure_id', $procedure->id)->firstOrFail();

    expect($step->command)->toBe('  setparam 2001:internet')
        ->and($step->body)->toBe("Line one\nLine two");
});

it('keeps what an update leaves out: refuses a save without its steps and keeps the owner and interval', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $owner = ProcedureHelper::member($company);
    $actor = ProcedureHelper::actingAsMember($company, procedureEditorPermissions());
    $writer = app(ProcedureWriter::class);

    $procedure = $writer->save(null, procedureWriterData($folder, [
        'owner_id'         => $owner->id,
        'check_every_days' => 30,
        'tags'             => ['Hilux'],
        'steps'            => [['title' => 'One'], ['title' => 'Two']],
    ]), $actor);

    // A missing list is not an empty one: each is refused by name, and
    // nothing stored changes.
    foreach (['steps', 'tags', 'product_ids'] as $key) {
        $data = procedureWriterData($folder, ['title' => 'Renamed']);
        unset($data[$key]);

        expect(procedureWriterErrors(fn () => $writer->save($procedure, $data, $actor)))->toBe([$key]);
    }

    expect(Step::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(2)
        ->and($procedure->fresh()->title)->not->toBe('Renamed');

    // A header save that sends the lists but no owner or interval keeps both.
    $data = procedureWriterData($folder, [
        'title' => 'Renamed',
        'tags'  => ['Hilux'],
        'steps' => $procedure->steps->map(fn (Step $step): array => ['id' => $step->id, 'title' => $step->title])->all(),
    ]);
    unset($data['owner_id'], $data['check_every_days']);

    $saved = $writer->save($procedure, $data, $actor);

    expect($saved->title)->toBe('Renamed')
        ->and((int) $saved->owner_id)->toBe($owner->id)
        ->and($saved->check_every_days)->toBe(30)
        ->and($saved->steps)->toHaveCount(2)
        ->and($saved->tags->pluck('name')->all())->toBe(['Hilux']);
});

it('reuses a tag that already exists in another case, and the database refuses a second one', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $existing = CompanyHelper::asNobody(function () use ($company): Tag {
        $tag = new Tag(['name' => 'hilux']);
        $tag->forceFill(['company_id' => $company->id])->save();

        return $tag;
    });

    $actor = ProcedureHelper::actingAsMember($company, procedureEditorPermissions());
    $procedure = app(ProcedureWriter::class)->save(null, procedureWriterData($folder, ['tags' => ['Hilux']]), $actor);

    expect($procedure->tags->pluck('id')->all())->toBe([$existing->id])
        ->and(Tag::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(1);

    // The key itself ignores case, so a racing insert cannot add "HILUX".
    expect(fn () => DB::transaction(fn () => DB::table('procedures_tags')->insert([
        'company_id' => $company->id, 'name' => 'HILUX', 'created_at' => now(), 'updated_at' => now(),
    ])))->toThrow(UniqueConstraintViolationException::class);
});

it('shows a draft or archived procedure only to editors, and nothing to another company', function (): void {
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($mine);
    $theirFolder = ProcedureHelper::folder($theirs);

    [$draft, $archived, $published, $theirPublished] = CompanyHelper::asNobody(fn (): array => [
        Procedure::factory()->create(['folder_id' => $folder->id]),
        Procedure::factory()->create(['folder_id' => $folder->id, 'state' => ProcedureState::ARCHIVED]),
        Procedure::factory()->published()->create(['folder_id' => $folder->id]),
        Procedure::factory()->published()->create(['folder_id' => $theirFolder->id]),
    ]);

    $reader = ProcedureHelper::actingAsMember($mine, [ProceduresAccess::READ_PERMISSION]);

    expect($reader->can('view', $published))->toBeTrue()
        ->and($reader->can('view', $draft))->toBeFalse()
        ->and($reader->can('view', $archived))->toBeFalse()
        ->and($reader->can('view', $theirPublished))->toBeFalse();

    $editor = ProcedureHelper::actingAsMember($mine, procedureEditorPermissions());

    expect($editor->can('view', $draft))->toBeTrue()
        ->and($editor->can('view', $archived))->toBeTrue()
        ->and($editor->can('view', $theirPublished))->toBeFalse();
});

it('writes nothing into a read-only company', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    // A trial that has ended makes the company read-only (platform billing).
    DB::table('companies')->where('id', $company->id)->update([
        'account_type' => 'test',
        'test_ends_at' => now()->subDay(),
    ]);

    $actor = ProcedureHelper::actingAsMember($company, procedureEditorPermissions());

    expect(procedureWriterErrors(fn () => app(ProcedureWriter::class)->save(null, procedureWriterData($folder, [
        'tags' => ['Hilux'],
    ]), $actor)))->toBe(['company_id'])
        ->and(Procedure::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(0)
        ->and(Step::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(0)
        ->and(Tag::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(0);
});

it('needs create for a new procedure and update for an existing one', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $writer = app(ProcedureWriter::class);

    $updater = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::EDIT_PERMISSION]);

    expect($updater->can('create', Procedure::class))->toBeFalse()
        ->and(fn () => $writer->save(null, procedureWriterData($folder), $updater))->toThrow(AuthorizationException::class);

    $creator = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::CREATE_PERMISSION]);

    expect($creator->can('create', Procedure::class))->toBeTrue();

    $procedure = $writer->save(null, procedureWriterData($folder), $creator);

    expect($creator->can('update', $procedure))->toBeFalse()
        ->and(fn () => $writer->save($procedure, procedureWriterData($folder, ['title' => 'Changed']), $creator))->toThrow(AuthorizationException::class)
        ->and($updater->can('update', $procedure))->toBeTrue()
        ->and($writer->save($procedure, procedureWriterData($folder, ['title' => 'Changed']), $updater)->title)->toBe('Changed');
});

it('reuses a non-ASCII tag typed again, matched by the database lower()', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    // PHP's mb_strtolower('İ') and PostgreSQL's lower('İ') differ; matching
    // with PHP missed the stored tag and the insert then hit the index.
    $existing = CompanyHelper::asNobody(fn (): array => collect(['İzmir', 'Évora'])->map(function (string $name) use ($company): int {
        $tag = new Tag(['name' => $name]);
        $tag->forceFill(['company_id' => $company->id])->save();

        return $tag->id;
    })->all());

    $actor = ProcedureHelper::actingAsMember($company, procedureEditorPermissions());
    $procedure = app(ProcedureWriter::class)->save(null, procedureWriterData($folder, ['tags' => ['İzmir', 'Évora']]), $actor);

    expect($procedure->tags->pluck('id')->sort()->values()->all())->toBe(collect($existing)->sort()->values()->all())
        ->and(Tag::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(2);
});

it('refuses an update that empties the owner, and keeps the stored one', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $owner = ProcedureHelper::member($company);
    $actor = ProcedureHelper::actingAsMember($company, procedureEditorPermissions());
    $writer = app(ProcedureWriter::class);

    $procedure = $writer->save(null, procedureWriterData($folder, ['owner_id' => $owner->id]), $actor);

    expect(procedureWriterErrors(fn () => $writer->save($procedure, procedureWriterData($folder, ['owner_id' => null]), $actor)))
        ->toBe(['owner_id'])
        ->and((int) $procedure->fresh()->owner_id)->toBe($owner->id);
});

it('refuses a step photo path it did not store', function (): void {
    Storage::fake('public');

    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $actor = ProcedureHelper::actingAsMember($company, procedureEditorPermissions());
    $writer = app(ProcedureWriter::class);

    $stored = ProcedureFiles::storePhoto(UploadedFile::fake()->image('dash.jpg'), $company->id);

    // The right shape, but never uploaded: refused naming the photo.
    $neverStored = ProcedureFiles::PHOTO_DIRECTORY.'/'.str_repeat('a', 40).'.jpg';

    foreach ([$neverStored, '../../.env', ProcedureFiles::ATTACHMENT_DIRECTORY.'/'.str_repeat('b', 40).'.pdf'] as $path) {
        expect(procedureWriterErrors(fn () => $writer->save(null, procedureWriterData($folder, [
            'steps' => [
                ['title' => 'First'],
                ['title' => 'Second', 'photos' => [['path' => $stored], ['path' => $path]]],
            ],
        ]), $actor)))->toBe(['steps.1.photos.1.path']);
    }

    expect(Procedure::withoutGlobalScopes()->count())->toBe(0)
        ->and(StepPhoto::withoutGlobalScopes()->count())->toBe(0);

    // A stored one is saved, with its caption and the step's company.
    $procedure = $writer->save(null, procedureWriterData($folder, [
        'steps' => [['title' => 'Behind the glovebox', 'photos' => [['path' => $stored, 'caption' => 'White wire']]]],
    ]), $actor);

    $step = Step::withoutGlobalScopes()->where('procedure_id', $procedure->id)->firstOrFail();
    $photo = StepPhoto::withoutGlobalScopes()->where('step_id', $step->id)->firstOrFail();

    expect($photo->path)->toBe($stored)
        ->and($photo->caption)->toBe('White wire')
        ->and((int) $photo->company_id)->toBe($company->id);

    // A step sent without photos keeps them; an empty list removes them.
    $writer->save($procedure, procedureWriterData($folder, [
        'steps' => [['id' => $step->id, 'title' => 'Behind the glovebox']],
    ]), $actor);

    expect(StepPhoto::withoutGlobalScopes()->where('step_id', $step->id)->count())->toBe(1);

    $writer->save($procedure, procedureWriterData($folder, [
        'steps' => [['id' => $step->id, 'title' => 'Behind the glovebox', 'photos' => []]],
    ]), $actor);

    expect(StepPhoto::withoutGlobalScopes()->where('step_id', $step->id)->count())->toBe(0)
        // The file stays: a published version may still show it.
        ->and(Storage::disk('public')->exists($stored))->toBeTrue();

    // The model refuses a typed path whichever code saves it.
    $row = new StepPhoto(['path' => '../../.env', 'sort' => 1]);
    $row->forceFill(['step_id' => $step->id]);

    expect(fn () => $row->save())->toThrow(ValidationException::class);
});

it('refuses a step photo path from another company\'s folder on the tenant disk', function (): void {
    $root = storage_path('framework/testing/disks/tenant-'.Str::random(12));

    // A local stand-in for the tenant-s3 driver with the same prefix rule
    // (TenantFilesystemServiceProvider::tenantRoot()): the disk is rooted at
    // companies/<current company>, computed when it is resolved. S3 itself
    // is not available in tests; what is under test is that every read and
    // write runs under the record company's prefix.
    Storage::extend('tenant-s3', fn ($app, array $config) => $app->make('filesystem')->createLocalDriver([
        'root' => $root.'/companies/'.(current_company_id() ?? '_system'),
    ]));
    config(['filesystems.disks.public.driver' => 'tenant-s3']);
    Storage::forgetDisk('public');

    try {
        $mine = ProcedureHelper::company();
        $theirs = ProcedureHelper::company();
        $folder = ProcedureHelper::folder($mine);

        // Even a member of both companies cannot carry a photo across.
        $actor = ProcedureHelper::actingAsMember([$mine, $theirs], procedureEditorPermissions());
        $writer = app(ProcedureWriter::class);

        $theirPath = ProcedureFiles::storePhoto(UploadedFile::fake()->image('their-dash.jpg'), $theirs->id);
        $myPath = ProcedureFiles::storePhoto(UploadedFile::fake()->image('my-dash.jpg'), $mine->id);

        expect(is_file($root.'/companies/'.$theirs->id.'/'.$theirPath))->toBeTrue()
            ->and(is_file($root.'/companies/'.$mine->id.'/'.$myPath))->toBeTrue()
            ->and(is_file($root.'/companies/'.$mine->id.'/'.$theirPath))->toBeFalse();

        expect(procedureWriterErrors(fn () => $writer->save(null, procedureWriterData($folder, [
            'steps' => [
                ['title' => 'First', 'photos' => [['path' => $myPath]]],
                ['title' => 'Second', 'photos' => [['path' => $myPath], ['path' => $theirPath]]],
            ],
        ]), $actor)))->toBe(['steps.1.photos.1.path'])
            ->and(Procedure::withoutGlobalScopes()->count())->toBe(0);

        $procedure = $writer->save(null, procedureWriterData($folder, [
            'steps' => [['title' => 'First', 'photos' => [['path' => $myPath]]]],
        ]), $actor);

        expect(StepPhoto::withoutGlobalScopes()->where('company_id', $mine->id)->pluck('path')->all())->toBe([$myPath])
            ->and((int) $procedure->company_id)->toBe($mine->id);
    } finally {
        Storage::forgetDisk('public');
        File::deleteDirectory($root);
    }
});
