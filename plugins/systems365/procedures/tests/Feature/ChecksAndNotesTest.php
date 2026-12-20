<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Enums\NoteState;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Filament\OverviewCard;
use Systems365\Procedure\Models\FieldNote;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Services\FieldNotes;
use Systems365\Procedure\Services\ProcedureChecks;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Owners, periodic checks and field notes (plan 12 Task 7, D-SOP-7,
 * D-SOP-8; protected decision "Procedure checks and field notes").
 *
 * A published procedure is due for a check `check_every_days` after its
 * last check (else its publication); 0 means never. Readers add notes to a
 * step; only editors of that company see, use or dismiss them. Every count
 * and every note is the procedure's own company's, never another's.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    Storage::fake('public');
    Storage::fake(CompanyStorage::PRIVATE_DISK);
    FilamentHelper::bootAdminPanel();
});

function checksEditor(Company $company): User
{
    return ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ]);
}

function checksReader(Company $company): User
{
    return ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);
}

/**
 * A procedure saved and published by the signed-in editor.
 */
function checksProcedure(Folder $folder, array $overrides = [], bool $publish = true): Procedure
{
    $procedure = app(ProcedureWriter::class)->save(null, array_merge([
        'folder_id'   => $folder->id,
        'title'       => 'Install a tracker',
        'difficulty'  => Difficulty::EASY,
        'tags'        => [],
        'product_ids' => [],
        'steps'       => [
            ['title' => 'Open the glovebox', 'body' => 'Two clips at the back.'],
            ['title' => 'Set the APN', 'body' => 'Send by SMS.'],
        ],
    ], $overrides), auth()->user());

    if ($publish) {
        app(Publisher::class)->publish($procedure, auth()->user());
    }

    return $procedure->fresh();
}

/**
 * Move a procedure's last check (or publication) into the past by query,
 * so no save hook rewrites it.
 */
function checksAge(Procedure $procedure, int $daysAgo, bool $asCheck = false): void
{
    DB::table('procedures_procedures')->where('id', $procedure->id)->update($asCheck
        ? ['checked_at' => now()->subDays($daysAgo)]
        : ['published_at' => now()->subDays($daysAgo), 'checked_at' => null]);
}

function checksStep(Procedure $procedure, int $position = 0): object
{
    return DB::table('procedures_steps')->where('procedure_id', $procedure->id)->orderBy('sort')->orderBy('id')->offset($position)->first();
}

it('lists a procedure as overdue 90 days after its last check', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    checksEditor($company);
    $procedure = checksProcedure($folder);
    $checks = app(ProcedureChecks::class);

    // Just published: due in 90 days, nothing to do.
    expect($checks->overdueCount($company->id))->toBe(0)
        ->and($checks->due($company->id))->toHaveCount(0);

    // 85 days on: due this week, not yet overdue.
    checksAge($procedure, 85);
    expect($checks->overdueCount($company->id))->toBe(0)
        ->and($checks->due($company->id)->pluck('id')->all())->toBe([$procedure->id]);

    // 91 days on: overdue, and the row agrees with the list.
    checksAge($procedure, 91);
    expect($checks->overdue($company->id)->pluck('id')->all())->toBe([$procedure->id])
        ->and($procedure->fresh()->nextCheckAt()->isPast())->toBeTrue();

    // A check 91 days ago counts the same as a publication 91 days ago.
    DB::table('procedures_procedures')->where('id', $procedure->id)->update(['published_at' => now()->subDays(400)]);
    checksAge($procedure, 10, asCheck: true);
    expect($checks->overdueCount($company->id))->toBe(0);

    checksAge($procedure, 91, asCheck: true);
    expect($checks->overdueCount($company->id))->toBe(1);

    // Marking it checked starts the interval again.
    $checks->markChecked($procedure, auth()->user());
    expect($checks->overdueCount($company->id))->toBe(0)
        ->and($procedure->fresh()->checked_at->isToday())->toBeTrue();
});

it('never lists a procedure whose interval is 0, a draft or another company\'s', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $elsewhere = ProcedureHelper::company();
    $foreignFolder = ProcedureHelper::folder($elsewhere);

    checksEditor($elsewhere);
    $foreign = checksProcedure($foreignFolder);
    checksAge($foreign, 365);

    checksEditor($company);
    $never = checksProcedure($folder, ['title' => 'Never checked', 'check_every_days' => 0]);
    checksAge($never, 365);
    $draft = checksProcedure($folder, ['title' => 'Draft'], publish: false);
    DB::table('procedures_procedures')->where('id', $draft->id)->update(['checked_at' => now()->subDays(365)]);

    $checks = app(ProcedureChecks::class);

    expect($checks->overdueCount($company->id))->toBe(0)
        ->and($checks->due($company->id))->toHaveCount(0)
        ->and($never->fresh()->nextCheckAt())->toBeNull()
        // The other company has its own overdue procedure, counted only there.
        ->and($checks->overdueCount($elsewhere->id))->toBe(1)
        ->and($checks->overdueCount(0))->toBe(0);
});

it('lets the owner or an editor mark a procedure checked, and refuses another reader and a draft', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    // Two readers; the first owns the procedure.
    $owner = checksReader($company);
    $other = checksReader($company);

    checksEditor($company);
    $procedure = checksProcedure($folder, ['owner_id' => $owner->id]);
    $draft = checksProcedure($folder, ['title' => 'Draft'], publish: false);

    expect(fn () => app(ProcedureChecks::class)->markChecked($draft, auth()->user()))
        ->toThrow(ValidationException::class, __('procedures::checks-and-notes.checks.not-published'));

    checksAge($procedure, 91);

    ProcedureHelper::flush();

    expect(ProcedureChecks::mayMarkChecked($other, $procedure->fresh()))->toBeFalse()
        ->and(fn () => app(ProcedureChecks::class)->markChecked($procedure, $other))
        ->toThrow(AuthorizationException::class, __('procedures::checks-and-notes.checks.not-allowed'))
        ->and($procedure->fresh()->checked_at)->toBeNull();

    // The owner holds only read: still allowed, because they own it.
    expect(ProcedureChecks::mayMarkChecked($owner, $procedure->fresh()))->toBeTrue();

    app(ProcedureChecks::class)->markChecked($procedure, $owner);

    expect($procedure->fresh()->checked_at)->not->toBeNull()
        ->and(app(ProcedureChecks::class)->overdueCount($company->id))->toBe(0);
});

it('lets a reader add a note with a photo to a step, and refuses a step of another procedure', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    checksEditor($company);
    $procedure = checksProcedure($folder);
    $other = checksProcedure($folder, ['title' => 'Reset a handset']);

    $reader = checksReader($company);
    $notes = app(FieldNotes::class);
    $step = checksStep($procedure, 1);

    $note = $notes->add(
        $procedure,
        Step::withoutGlobalScopes()->find($step->id),
        '  The 2019 model has a third clip.  ',
        UploadedFile::fake()->image('clip.jpg'),
        $reader,
    );

    expect($note->company_id)->toBe($company->id)
        ->and($note->procedure_id)->toBe($procedure->id)
        ->and($note->step_id)->toBe($step->id)
        ->and($note->author_id)->toBe($reader->id)
        ->and($note->state)->toBe(NoteState::OPEN)
        ->and($note->body)->toBe('The 2019 model has a third clip.')
        ->and(ProcedureFiles::isPath($note->photo_path, ProcedureFiles::NOTE_PHOTO))->toBeTrue();

    // On the private disk, never the public one.
    Storage::disk(CompanyStorage::PRIVATE_DISK)->assertExists($note->photo_path);
    Storage::disk('public')->assertMissing($note->photo_path);

    // A step of another procedure is refused, and nothing is stored.
    $foreignStep = Step::withoutGlobalScopes()->find(checksStep($other)->id);

    expect(fn () => $notes->add($procedure, $foreignStep, 'Wrong step', null, $reader))
        ->toThrow(ValidationException::class, __('procedures::procedures.writer.step-not-found'))
        ->and(FieldNote::withoutGlobalScopes()->count())->toBe(1);

    // An empty or too long body is refused.
    expect(fn () => $notes->add($procedure, null, '   ', null, $reader))
        ->toThrow(ValidationException::class)
        ->and(fn () => $notes->add($procedure, null, str_repeat('a', FieldNotes::MAX_BODY + 1), null, $reader))
        ->toThrow(ValidationException::class);

    // A photo path the service did not store is refused by the model.
    $forged = new FieldNote(['body' => 'x']);
    $forged->forceFill([
        'procedure_id' => $procedure->id,
        'company_id'   => $company->id,
        'author_id'    => $reader->id,
        'photo_path'   => 'procedures/notes/../../secret.jpg',
    ]);

    expect(fn () => $forged->save())->toThrow(ValidationException::class);
});

it('refuses a note on a draft or another company\'s procedure to a reader, and too many notes in an hour', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $elsewhere = ProcedureHelper::company();
    $foreignFolder = ProcedureHelper::folder($elsewhere);

    checksEditor($elsewhere);
    $foreign = checksProcedure($foreignFolder);

    checksEditor($company);
    $draft = checksProcedure($folder, ['title' => 'Draft'], publish: false);
    $procedure = checksProcedure($folder);

    $reader = checksReader($company);
    $notes = app(FieldNotes::class);

    expect(fn () => $notes->add($draft, null, 'On a draft', null, $reader))->toThrow(AuthorizationException::class)
        ->and(fn () => $notes->add($foreign, null, 'Elsewhere', null, $reader))->toThrow(AuthorizationException::class);

    for ($i = 0; $i < FieldNotes::PER_HOUR; $i++) {
        RateLimiter::hit('procedures-field-notes:'.$reader->id, 3600);
    }

    expect(fn () => $notes->add($procedure, null, 'One more', null, $reader))
        ->toThrow(ValidationException::class, __('procedures::checks-and-notes.notes.too-many'))
        ->and(FieldNote::withoutGlobalScopes()->count())->toBe(0);
});

it('refuses Add to the steps to a reader', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    checksEditor($company);
    $procedure = checksProcedure($folder);

    $reader = checksReader($company);
    $note = app(FieldNotes::class)->add($procedure, null, 'Use a longer cable.', null, $reader);

    expect(fn () => app(FieldNotes::class)->markUsed($note, $reader))
        ->toThrow(AuthorizationException::class, __('procedures::checks-and-notes.notes.not-editor'))
        ->and(fn () => app(FieldNotes::class)->dismiss($note, $reader))
        ->toThrow(AuthorizationException::class)
        ->and($note->fresh()->state)->toBe(NoteState::OPEN)
        // A reader does not see the open notes at all.
        ->and(app(FieldNotes::class)->openFor($procedure, $reader))->toHaveCount(0);

    // On the page, the reader gets neither the notes nor the buttons.
    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertOk()
        ->assertDontSee('Use a longer cable.')
        ->assertActionHidden('useNote', ['note' => $note->id])
        ->assertActionHidden('dismissNote', ['note' => $note->id]);

    expect($note->fresh()->state)->toBe(NoteState::OPEN);

    // An editor uses it once; a second click is refused.
    $editor = checksEditor($company);
    app(FieldNotes::class)->markUsed($note, $editor);

    expect($note->fresh()->state)->toBe(NoteState::USED)
        ->and($note->fresh()->handled_by_id)->toBe($editor->id)
        ->and(fn () => app(FieldNotes::class)->dismiss($note, $editor))
        ->toThrow(ValidationException::class, __('procedures::checks-and-notes.notes.already-handled'));
});

it('lets an editor of another company neither see nor handle a note', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $elsewhere = ProcedureHelper::company();

    checksEditor($company);
    $procedure = checksProcedure($folder);
    $reader = checksReader($company);
    $note = app(FieldNotes::class)->add($procedure, null, 'Our note', null, $reader);

    $foreignEditor = checksEditor($elsewhere);

    expect(fn () => app(FieldNotes::class)->dismiss($note, $foreignEditor))->toThrow(AuthorizationException::class)
        ->and(app(FieldNotes::class)->openFor($procedure, $foreignEditor))->toHaveCount(0)
        ->and(app(FieldNotes::class)->openCount($elsewhere->id))->toBe(0)
        ->and(app(FieldNotes::class)->openCount($company->id))->toBe(1);
});

it('shows open notes to an editor on the read page, escaped, and adds a note from the page', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    checksEditor($company);
    $procedure = checksProcedure($folder);

    $reader = checksReader($company);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertOk()
        ->assertSeeHtml('data-add-note')
        ->callAction('addNote', data: ['body' => 'Clip <b>breaks</b> easily'], arguments: ['step' => 2])
        ->assertHasNoActionErrors()
        ->assertNotified(__('procedures::checks-and-notes.notes.sent'));

    $note = FieldNote::withoutGlobalScopes()->sole();

    expect($note->step_id)->toBe(checksStep($procedure, 1)->id)
        ->and($note->author_id)->toBe($reader->id);

    checksEditor($company);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertOk()
        ->assertSeeHtml('data-field-notes')
        ->assertSee(__('procedures::checks-and-notes.notes.on-step', ['step' => 2]))
        ->assertSeeHtml('Clip &lt;b&gt;breaks&lt;/b&gt; easily')
        ->assertDontSeeHtml('<b>breaks</b>')
        ->callAction('dismissNote', arguments: ['note' => $note->id]);

    expect($note->fresh()->state)->toBe(NoteState::DISMISSED);
});

it('serves a note photo only to an editor of its company or its author', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $elsewhere = ProcedureHelper::company();

    checksEditor($company);
    $procedure = checksProcedure($folder);

    $author = checksReader($company);
    $note = app(FieldNotes::class)->add($procedure, null, 'See the photo', UploadedFile::fake()->image('clip.png'), $author);
    $url = route('procedures.note-photo', ['note' => $note->id]);

    $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    checksEditor($company);
    $this->get($url)->assertOk();

    // Another reader of the same company, an editor of another company, and
    // a missing id: the same 404.
    checksReader($company);
    $this->get($url)->assertNotFound();

    checksEditor($elsewhere);
    $this->get($url)->assertNotFound();
    $this->get(route('procedures.note-photo', ['note' => 999999999]))->assertNotFound();
});

it('shows the overview card only to editors of the current company', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $elsewhere = ProcedureHelper::company();
    $foreignFolder = ProcedureHelper::folder($elsewhere);

    checksEditor($elsewhere);
    $foreign = checksProcedure($foreignFolder);
    checksAge($foreign, 365);

    checksEditor($company);
    $overdue = checksProcedure($folder, ['title' => 'Overdue']);
    checksAge($overdue, 100);
    $soon = checksProcedure($folder, ['title' => 'Due soon']);
    checksAge($soon, 85);

    $reader = checksReader($company);
    app(FieldNotes::class)->add($soon, null, 'A note', null, $reader);

    expect(DashboardCardRegistry::has('procedures'))->toBeTrue()
        ->and(OverviewCard::visible())->toBeFalse()
        // A reader who owns nothing has an overdue count of 0 for themself.
        ->and(OverviewCard::attention()[0]['count'])->toBe(0)
        ->and(OverviewCard::attention())->toHaveCount(1);

    checksEditor($company);

    $values = collect(OverviewCard::data()['items'])->pluck('value')->all();

    expect(OverviewCard::visible())->toBeTrue()
        // Overdue 1, due this week 1, notes 1: the other company's overdue
        // procedure is not counted.
        ->and($values)->toBe(['1', '1', '1'])
        ->and(collect(OverviewCard::attention())->pluck('count', 'key')->all())->toBe(['procedures_overdue' => 1, 'procedure_notes_open' => 1]);

    // The library lists both for review.
    Livewire::test(Library::class)
        ->assertSeeHtml('data-review')
        ->assertSee('Overdue')
        ->assertSee(trans_choice('procedures::checks-and-notes.review.notes', 1, ['count' => 1]));
});

it('records who confirmed a check and shows it beside the date', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $editor = checksEditor($company);
    $procedure = checksProcedure($folder);
    checksAge($procedure, 91);

    // Not fillable: a writer save cannot set it.
    expect(in_array('checked_by_id', $procedure->getFillable(), true))->toBeFalse();

    app(ProcedureChecks::class)->markChecked($procedure, $editor);

    $fresh = $procedure->fresh();

    expect($fresh->checked_by_id)->toBe($editor->id);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertOk()
        ->assertSeeHtml('data-checked-by')
        ->assertSee(__('procedures::checks-and-notes.checks.checked-by', [
            'name' => $editor->name,
            'date' => $fresh->checked_at->translatedFormat('j M Y'),
        ]));
});

it('refuses on the page a note id of another procedure or another company, and a check by another company\'s editor', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $elsewhere = ProcedureHelper::company();
    $foreignFolder = ProcedureHelper::folder($elsewhere);

    checksEditor($elsewhere);
    $foreignProcedure = checksProcedure($foreignFolder);
    $foreignReader = checksReader($elsewhere);
    $foreignNote = app(FieldNotes::class)->add($foreignProcedure, null, 'Their note', null, $foreignReader);

    checksEditor($company);
    $procedure = checksProcedure($folder);
    $sibling = checksProcedure($folder, ['title' => 'Reset a handset']);
    $reader = checksReader($company);
    $siblingNote = app(FieldNotes::class)->add($sibling, null, 'Sibling note', null, $reader);

    checksEditor($company);

    foreach ([$siblingNote, $foreignNote] as $note) {
        Livewire::withQueryParams(['procedure' => $procedure->id])
            ->test(ReadProcedure::class)
            ->callAction('dismissNote', arguments: ['note' => $note->id])
            ->assertNotified(__('procedures::checks-and-notes.notes.not-found'));

        Livewire::withQueryParams(['procedure' => $procedure->id])
            ->test(ReadProcedure::class)
            ->callAction('useNote', arguments: ['note' => $note->id])
            ->assertNotified(__('procedures::checks-and-notes.notes.not-found'))
            ->assertNoRedirect();

        expect($note->fresh()->state)->toBe(NoteState::OPEN)
            ->and($note->fresh()->handled_by_id)->toBeNull();
    }

    // Another company's editor may not confirm this company's procedure.
    $foreignEditor = checksEditor($elsewhere);
    checksAge($procedure, 91);

    expect(fn () => app(ProcedureChecks::class)->markChecked($procedure, $foreignEditor))
        ->toThrow(AuthorizationException::class, __('procedures::checks-and-notes.checks.not-allowed'))
        ->and($procedure->fresh()->checked_at)->toBeNull()
        ->and($procedure->fresh()->checked_by_id)->toBeNull();
});

it('does not use up a note slot when the photo is refused', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    checksEditor($company);
    $procedure = checksProcedure($folder);
    $reader = checksReader($company);
    $key = 'procedures-field-notes:'.$reader->id;
    RateLimiter::clear($key);

    expect(fn () => app(FieldNotes::class)->add(
        $procedure,
        null,
        'A note with a bad photo',
        UploadedFile::fake()->createWithContent('clip.jpg', 'not an image at all'),
        $reader,
    ))->toThrow(ValidationException::class);

    expect(RateLimiter::attempts($key))->toBe(0)
        ->and(FieldNote::withoutGlobalScopes()->count())->toBe(0);

    app(FieldNotes::class)->add($procedure, null, 'A plain note', null, $reader);

    expect(RateLimiter::attempts($key))->toBe(1);
});

it('refuses a note on an archived procedure', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $editor = checksEditor($company);
    $procedure = checksProcedure($folder);
    DB::table('procedures_procedures')->where('id', $procedure->id)->update(['state' => 'archived']);

    expect(fn () => app(FieldNotes::class)->add($procedure, null, 'Too late', null, $editor))
        ->toThrow(ValidationException::class, __('procedures::checks-and-notes.notes.archived'))
        ->and(FieldNote::withoutGlobalScopes()->count())->toBe(0);
});
