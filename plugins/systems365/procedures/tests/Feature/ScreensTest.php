<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages\CreateProcedure;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Policies\SpacePolicy;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Library, read page, step by step and editor (plan 14 Task 5, D-SOP-4,
 * D-SOP-11, Review Focus 2).
 *
 * Readers see the published version's snapshot, never the draft; an editor
 * may preview the draft under a banner. A draft, another company's
 * procedure and a missing id all answer the same 404.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    Storage::fake('public');
    FilamentHelper::bootAdminPanel();
});

/**
 * @return array<int, string>
 */
function screensEditorPermissions(): array
{
    return [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ];
}

function screensEditor(Company $company): User
{
    return ProcedureHelper::actingAsMember($company, screensEditorPermissions());
}

function screensReader(Company $company): User
{
    return ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);
}

/**
 * A procedure written by the signed-in editor through the writer.
 */
function screensProcedure(Folder $folder, array $overrides = []): Procedure
{
    return app(ProcedureWriter::class)->save(null, array_merge([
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
            ['title' => 'Open the glovebox', 'body' => "Two clips at the back.\nPull gently."],
            ['title' => 'Set the APN', 'body' => 'Send by SMS.', 'command' => 'setparam 2001:internet'],
            ['title' => 'Test the tracker', 'body' => 'Check the map.'],
        ],
    ], $overrides), auth()->user());
}

function screensPublish(Procedure $procedure): void
{
    app(Publisher::class)->publish($procedure, auth()->user());
}

it('shows the library with spaces, counts and published procedures only to readers', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company, 'Toyota');
    $other = ProcedureHelper::folder($company, 'Phones');

    screensEditor($company);
    screensPublish(screensProcedure($folder, ['title' => 'Published Hilux install']));
    screensProcedure($folder, ['title' => 'Unpublished Hilux draft']);
    screensPublish(screensProcedure($other, ['title' => 'Reset a handset']));

    $spaceId = (int) $folder->space_id;

    // The editor sees drafts too, labelled.
    Livewire::test(Library::class)
        ->assertOk()
        ->assertSee('Published Hilux install')
        ->assertSee('Unpublished Hilux draft')
        ->assertSee(__('procedures::procedures.library.status.draft'));

    screensReader($company);

    $page = Livewire::test(Library::class)
        ->assertOk()
        ->assertSee('Vehicle installs')
        ->assertSee('Published Hilux install')
        ->assertSee('Reset a handset')
        ->assertDontSee('Unpublished Hilux draft');

    $counts = $page->instance()->counts();

    expect($counts['all'])->toBe(2)
        ->and($counts['spaces'][$spaceId])->toBe(1)
        ->and($counts['folders'][(int) $folder->id])->toBe(1);

    // The plain title search until Task 6.
    $page->set('q', 'handset')
        ->assertSee('Reset a handset')
        ->assertDontSee('Published Hilux install');

    // Choosing a space lists only its procedures.
    Livewire::test(Library::class)
        ->call('chooseSpace', $spaceId)
        ->assertSee('Published Hilux install')
        ->assertDontSee('Reset a handset');
});

it('shows a draft to an editor and answers 404 to a reader', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $elsewhere = ProcedureHelper::company();
    $foreignFolder = ProcedureHelper::folder($elsewhere);

    screensEditor($elsewhere);
    $foreign = screensProcedure($foreignFolder, ['title' => 'Another company procedure']);
    screensPublish($foreign);

    screensEditor($company);
    $draft = screensProcedure($folder, ['title' => 'Draft only procedure']);
    $published = screensProcedure($folder, ['title' => 'Live procedure']);
    screensPublish($published);

    screensReader($company);

    // Over HTTP every refused admin GET lands on the dashboard (2026-11-20);
    // the page itself answers 404, the same for each case. Before
    // Livewire::test(), which swaps the redirector for the rest of the test.
    $this->get(ReadProcedure::getUrl(['procedure' => $draft->id]))->assertRedirect(url('admin'));

    foreach ([
        ['procedure' => $draft->id],
        ['procedure' => $foreign->id],
        ['procedure' => 999999999],
        ['procedure' => $published->id, 'draft' => 1],
    ] as $query) {
        Livewire::withQueryParams($query)->test(ReadProcedure::class)->assertStatus(404);
    }

    Livewire::withQueryParams(['procedure' => $published->id])
        ->test(ReadProcedure::class)
        ->assertOk()
        ->assertSee('Live procedure');

    screensEditor($company);

    Livewire::withQueryParams(['procedure' => $draft->id])
        ->test(ReadProcedure::class)
        ->assertOk()
        ->assertSee('Draft only procedure')
        ->assertSee(__('procedures::procedures.read.draft-only'));
});

it('opens the read page with steps, photos, products, tools, safety note and copyable command', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $product = ProcedureHelper::product($company);

    screensEditor($company);
    $photo = ProcedureFiles::storePhoto(UploadedFile::fake()->image('glovebox.jpg'), $company->id);
    $procedure = screensProcedure($folder, [
        'product_ids' => [$product->id],
        'tools'       => 'Multimeter and a 10 mm spanner',
        'steps'       => [
            ['title' => 'Open the glovebox', 'body' => 'Two clips <b>at the back</b>.', 'photos' => [['path' => $photo, 'caption' => 'The two clips']]],
            ['title' => 'Set the APN', 'body' => 'Send by SMS.', 'command' => 'setparam 2001:internet'],
        ],
    ]);
    screensPublish($procedure);

    screensReader($company);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertOk()
        ->assertSee('Install a tracker in a Hilux')
        ->assertSee('Open the glovebox')
        ->assertSee('Set the APN')
        ->assertSee('The two clips')
        ->assertSeeHtml(basename($photo))
        ->assertSee($product->name)
        ->assertSee('Multimeter and a 10 mm spanner')
        ->assertSee('Disconnect the battery first.')
        ->assertSeeHtml('<code x-ref="command">setparam 2001:internet</code>')
        ->assertSeeHtml('data-copy-command')
        // User text is printed escaped, never as HTML.
        ->assertSeeHtml('Two clips &lt;b&gt;at the back&lt;/b&gt;.')
        ->assertDontSeeHtml('<b>at the back</b>');
});

it('opens step 2 in step-by-step mode and moves to step 3 with Next', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    screensEditor($company);
    $procedure = screensProcedure($folder);
    screensPublish($procedure);

    screensReader($company);

    Livewire::withQueryParams(['procedure' => $procedure->id, 'step' => 2])
        ->test(ReadProcedure::class)
        ->assertSet('stepByStep', true)
        ->assertSet('step', 2)
        ->assertSee(__('procedures::procedures.read.step-of', ['step' => 2, 'total' => 3]))
        ->assertSeeHtml('<h2 class="sop-sbs__title" data-step-title>Set the APN</h2>')
        ->call('nextStep')
        ->assertSet('step', 3)
        ->assertSeeHtml('<h2 class="sop-sbs__title" data-step-title>Test the tracker</h2>')
        // Next stops at the last step.
        ->call('nextStep')
        ->assertSet('step', 3)
        ->call('previousStep')
        ->assertSet('step', 2)
        ->call('showAllSteps')
        ->assertSet('stepByStep', false);
});

it('refuses the library to a member of a company without the grant', function (): void {
    $company = ProcedureHelper::company();

    $pluginId = DB::table('plugins')->where('name', 'procedures')->value('id');
    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->delete();

    screensEditor($company);

    expect(Library::canAccess())->toBeFalse()
        ->and(ReadProcedure::canAccess())->toBeFalse()
        ->and(ProcedureResource::canAccess())->toBeFalse()
        ->and(SpaceResource::canAccess())->toBeFalse();

    $this->get(Library::getUrl())->assertRedirect(url('admin'));

    Livewire::test(Library::class)->assertForbidden();
});

it('shows a reader the published version after the draft changed', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    $editor = screensEditor($company);
    $procedure = screensProcedure($folder, ['title' => 'Version one title']);
    screensPublish($procedure);

    app(ProcedureWriter::class)->save($procedure->fresh(), [
        'folder_id'   => $folder->id,
        'title'       => 'Half finished new title',
        'difficulty'  => Difficulty::EASY,
        'tags'        => [],
        'product_ids' => [],
        'steps'       => [['title' => 'A step nobody has published']],
    ], $editor);

    screensReader($company);

    Livewire::withQueryParams(['procedure' => $procedure->id])
        ->test(ReadProcedure::class)
        ->assertSee('Version one title')
        ->assertSee('Open the glovebox')
        ->assertDontSee('Half finished new title')
        ->assertDontSee('A step nobody has published');

    // The library row comes from the snapshot too.
    Livewire::test(Library::class)
        ->assertSee('Version one title')
        ->assertDontSee('Half finished new title');

    // The editor previews the draft, clearly labelled.
    screensEditor($company);

    Livewire::withQueryParams(['procedure' => $procedure->id, 'draft' => 1])
        ->test(ReadProcedure::class)
        ->assertSee('Half finished new title')
        ->assertSee(__('procedures::procedures.read.draft-preview'));
});

it('creates a draft from the editor and refuses another company\'s folder', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $elsewhere = ProcedureHelper::company();
    $foreignFolder = ProcedureHelper::folder($elsewhere);

    screensEditor($company);
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateProcedure::class)
        ->fillForm([
            'folder_id'  => $foreignFolder->id,
            'title'      => 'Smuggled procedure',
            'difficulty' => Difficulty::EASY->value,
            'steps'      => [['title' => 'First step', 'body' => 'Do it.', 'command' => null, 'photos' => []]],
        ])
        ->call('create')
        ->assertHasFormErrors(['folder_id']);

    expect(Procedure::withoutGlobalScopes()->where('title', 'Smuggled procedure')->exists())->toBeFalse();

    Livewire::test(CreateProcedure::class)
        ->fillForm([
            'folder_id'  => $folder->id,
            'title'      => 'Charge a handheld radio',
            'difficulty' => Difficulty::EASY->value,
            'steps'      => [['title' => 'Plug it in', 'body' => 'Use the dock.', 'command' => null, 'photos' => []]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    $created = Procedure::withoutGlobalScopes()->where('title', 'Charge a handheld radio')->firstOrFail();

    expect((int) $created->company_id)->toBe($company->id)
        ->and($created->isPublished())->toBeFalse()
        ->and($created->steps()->withoutGlobalScopes()->pluck('title')->all())->toBe(['Plug it in']);
});

it('opens and closes spaces only for editors, and deletes only an empty space', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    screensReader($company);

    expect(SpaceResource::canAccess())->toBeFalse();

    screensEditor($company);

    expect(SpaceResource::canAccess())->toBeTrue();

    $space = Space::withoutGlobalScopes()->findOrFail($folder->space_id);
    $policy = new SpacePolicy;

    expect($policy->delete(auth()->user(), $space))->toBeTrue();

    screensProcedure($folder);

    expect($policy->delete(auth()->user(), $space))->toBeFalse()
        ->and($policy->delete(auth()->user(), Folder::withoutGlobalScopes()->findOrFail($folder->id)))->toBeFalse();
});

it('generates no Shield permission of their own for the library, the read page or spaces', function (): void {
    // They open on view_any / update_procedure_procedure (D-SOP-14). A page
    // permission of their own would be ticked nowhere, and the screens
    // would open for nobody in production while tests, which grant by
    // name, still passed.
    $pages = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions'] ?? []))
        ->all();

    $resources = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect(collect($pages)->filter(fn (string $name): bool => str_contains($name, 'procedure'))->all())->toBe([])
        ->and(collect($resources)->filter(fn (string $name): bool => str_contains($name, 'procedure_space') || str_contains($name, 'procedure::space'))->all())->toBe([])
        ->and($resources)->toContain(ProceduresAccess::READ_PERMISSION)
        ->and($resources)->toContain(ProceduresAccess::EDIT_PERMISSION);
});

it('renders the whole admin page without error', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);

    screensEditor($company);
    $procedure = screensProcedure($folder);
    screensPublish($procedure);

    $this->get(Library::getUrl())->assertOk()->assertSee('Install a tracker in a Hilux');
    $this->get(ReadProcedure::getUrl(['procedure' => $procedure->id]))->assertOk()->assertSee('Open the glovebox');
    $this->get(ReadProcedure::getUrl(['procedure' => $procedure->id, 'step' => 2]))->assertOk()->assertSee('Set the APN');
    $this->get(ProcedureResource::getUrl('create'))->assertOk();
    $this->get(ProcedureResource::getUrl('edit', ['record' => $procedure->id]))->assertOk()->assertSee('Open the glovebox');
    $this->get(SpaceResource::getUrl('index'))->assertOk()->assertSee('Vehicle installs');
    $this->get(ProcedureResource::getUrl('index'))->assertRedirect(Library::getUrl());
});
