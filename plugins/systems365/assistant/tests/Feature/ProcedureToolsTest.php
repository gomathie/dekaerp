<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Tools\Request;
use Livewire\Livewire;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Ai\Tools\OverdueInvoices;
use Systems365\Assistant\Ai\Tools\ReadProcedure;
use Systems365\Assistant\Ai\Tools\SearchProcedures;
use Systems365\Assistant\Filament\Pages\ManageSettings;
use Systems365\Assistant\Models\CompanySetting;
use Systems365\Assistant\Models\Conversation;
use Systems365\Assistant\Models\Message;
use Systems365\Assistant\Models\SavedAnswer;
use Systems365\Assistant\Services\AssistantService;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\Assistant\Support\ProcedureAnswers;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../Helpers/AssistantHelper.php';
require_once __DIR__.'/../../../procedures/tests/Helpers/ProcedureHelper.php';

/**
 * Deka AI and a company's own procedures (plan 12 Task 9, D-SOP-12;
 * protected decision "Ask DEKA", widened 2026-12-19).
 *
 * The text of a procedure goes to the AI provider only after the company's
 * separate agreement (procedures_text_enabled), never on the figures
 * agreement, which promises counts and totals only. Without it the person
 * still gets titles and links from our own code, and the model a number.
 */
beforeEach(function (): void {
    AssistantHelper::install();
    ProcedureHelper::install();
    Storage::fake('public');
    Storage::fake(CompanyStorage::PRIVATE_DISK);
    FilamentHelper::bootAdminPanel();
});

/** A procedure written, and published unless asked not to, in a company. */
function dekaProcedure(Company $company, string $title = 'Set the APN', bool $publish = true): Procedure
{
    $editor = ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ]);

    $procedure = app(ProcedureWriter::class)->save(null, [
        'folder_id'   => ProcedureHelper::folder($company)->id,
        'title'       => $title,
        'summary'     => 'For Teltonika trackers',
        'difficulty'  => Difficulty::EASY,
        'owner_id'    => $editor->id,
        'tags'        => [],
        'product_ids' => [],
        'steps'       => [
            ['title' => 'Open the configurator', 'body' => "Connect the cable.\nWait for the light."],
            ['title' => 'Send the command', 'body' => null, 'command' => 'setparam 2001:internet'],
        ],
    ], $editor);

    if ($publish) {
        app(Publisher::class)->publish($procedure, $editor);
    }

    return $procedure->fresh();
}

function dekaReader(Company $company): User
{
    $user = AssistantHelper::user($company, [AssistantAccess::USE_PERMISSION, ProceduresAccess::READ_PERMISSION]);
    ProcedureHelper::useWebGuard();
    ProcedureHelper::flush();

    return $user;
}

/** @return list<class-string> */
function dekaTools(ToolContext $context, bool $guideOnly = false): array
{
    return collect((new DekaAgent($context, guideToolsOnly: $guideOnly))->tools())->map(fn (object $tool): string => $tool::class)->all();
}

it('offers reading a procedure only when the company agreed to send its text', function (): void {
    // The figures agreement is on, and it must not be enough.
    $company = AssistantHelper::enable(ProcedureHelper::company(), dataTools: true);
    $procedure = dekaProcedure($company);
    $reader = dekaReader($company);

    expect(AssistantAccess::dataToolsAllowed($company->id))->toBeTrue()
        ->and(AssistantAccess::procedureTextAllowed($company->id))->toBeFalse();

    $without = new ToolContext($reader, $company->id, true, AssistantAccess::procedureTextAllowed($company->id));

    expect(dekaTools($without))->toContain(SearchProcedures::class)->not->toContain(ReadProcedure::class)
        ->and((string) (new DekaAgent($without))->instructions())->not->toContain('read_procedure');

    // The model gets the number only; the person gets the title and link.
    $answer = (string) (new SearchProcedures($without))->handle(new Request(['query' => 'APN']));

    expect($answer)->toContain('Procedures found: 1')
        ->not->toContain('Set the APN')
        ->not->toContain('Teltonika')
        ->not->toContain((string) $procedure->id.' |')
        ->and($without->sources())->toHaveCount(1)
        ->and($without->sources()[0]['title'])->toBe('Set the APN')
        ->and($without->sources()[0]['kind'])->toBe(ProcedureAnswers::SOURCE_KIND)
        ->and($without->sources()[0]['url'])->toContain('procedure='.$procedure->id);

    // Called anyway, reading refuses.
    expect((string) (new ReadProcedure($without))->handle(new Request(['id' => $procedure->id])))
        ->toBe('This person may not read procedures here.');

    AssistantHelper::enable($company, procedureText: true);
    $with = new ToolContext($reader, $company->id, false, AssistantAccess::procedureTextAllowed($company->id));

    expect(dekaTools($with))->toContain(SearchProcedures::class, ReadProcedure::class)->not->toContain(OverdueInvoices::class)
        ->and((string) (new DekaAgent($with))->instructions())->toContain('use search_procedures and read_procedure before the guide')
        ->and((string) (new SearchProcedures($with))->handle(new Request(['query' => 'APN'])))
        ->toBe("id: {$procedure->id} | Set the APN: For Teltonika trackers");
});

it('reads the published text only, without photos, notes or names', function (): void {
    $company = AssistantHelper::enable(ProcedureHelper::company(), procedureText: true);
    $procedure = dekaProcedure($company);
    DB::table('users')->where('id', $procedure->owner_id)->update(['name' => 'Olive Owner']);

    // The draft moves on; readers, and the model, still have version 1.
    DB::table('procedures_procedures')->where('id', $procedure->id)->update(['title' => 'Unready title', 'summary' => 'Unready summary']);
    DB::table('procedures_steps')->where('procedure_id', $procedure->id)->update(['body' => 'Unready step']);

    $context = new ToolContext(dekaReader($company), $company->id, false, true);
    $text = (string) (new ReadProcedure($context))->handle(new Request(['id' => $procedure->id]));

    expect($text)->toContain('Title: Set the APN')
        ->toContain("Step 1: Open the configurator\n- Connect the cable.\n- Wait for the light.")
        ->toContain("Step 2: Send the command\nCommand to copy exactly: setparam 2001:internet")
        ->not->toContain('Unready')
        ->not->toContain('Olive Owner')
        ->and($context->usedCompanyData())->toBeTrue()
        ->and($context->sources()[0]['title'])->toBe('Set the APN')
        ->and((string) (new SearchProcedures($context))->handle(new Request(['query' => 'APN'])))->not->toContain('Unready');
});

it('never offers them to a person who may not read procedures', function (): void {
    $company = AssistantHelper::enable(ProcedureHelper::company(), dataTools: true, procedureText: true);
    $procedure = dekaProcedure($company);

    $person = AssistantHelper::user($company);
    ProcedureHelper::useWebGuard();
    ProcedureHelper::flush();
    $context = new ToolContext($person, $company->id, true, true);

    expect(dekaTools($context))->not->toContain(SearchProcedures::class)->not->toContain(ReadProcedure::class)
        ->and((string) (new DekaAgent($context))->instructions())->not->toContain('search_procedures')
        ->and((string) (new SearchProcedures($context))->handle(new Request(['query' => 'APN'])))->toBe('This person may not read procedures.')
        ->and((string) (new ReadProcedure($context))->handle(new Request(['id' => $procedure->id])))->toBe('This person may not read procedures here.')
        ->and(ProcedureAnswers::find($person, $company->id, 'APN'))->toBe([])
        ->and($context->sources())->toBe([]);
});

it('never reads a draft or another company\'s procedure, even by id', function (): void {
    $company = AssistantHelper::enable(ProcedureHelper::company(), procedureText: true);
    $other = AssistantHelper::enable(ProcedureHelper::company(), procedureText: true);

    $foreign = dekaProcedure($other, 'Their APN');
    $draft = dekaProcedure($company, 'Draft APN', publish: false);
    $archived = dekaProcedure($company, 'Archived APN');
    DB::table('procedures_procedures')->where('id', $archived->id)->update(['state' => 'archived']);

    $reader = dekaReader($company);
    $context = new ToolContext($reader, $company->id, false, true);

    foreach ([$foreign->id, $draft->id, $archived->id, 999999, 0, 'abc'] as $id) {
        expect((string) (new ReadProcedure($context))->handle(new Request(['id' => $id])))->toBe(ReadProcedure::NOT_FOUND);
    }

    expect((string) (new SearchProcedures($context))->handle(new Request(['query' => 'APN'])))->toBe('No published procedure matches these words.')
        ->and($context->sources())->toBe([])
        // Nor by asking in the other company's name.
        ->and(ProcedureAnswers::find($reader, $other->id, 'APN'))->toBe([]);
});

it('shows matching procedures as links when there is no AI', function (): void {
    $company = AssistantHelper::enable(ProcedureHelper::company());
    $procedure = dekaProcedure($company);
    config(['ai.providers.anthropic.key' => null]);

    $ask = fn (User $user): Message => app(AssistantService::class)
        ->ask($user, $company->id, 'How do I set the APN on a Teltonika tracker please')['answer'];

    // A question carries words no procedure holds: most of them are enough.
    $answer = $ask(dekaReader($company));

    expect($answer->provider)->toBe(Message::PROVIDER_GUIDE)
        ->and($answer->sources[0]['title'])->toBe('Set the APN')
        ->and($answer->sources[0]['url'])->toContain('procedure='.$procedure->id)
        ->and($answer->used_company_data)->toBeTrue();

    $person = AssistantHelper::user($company);
    ProcedureHelper::useWebGuard();
    ProcedureHelper::flush();

    expect(collect($ask($person)->sources)->pluck('kind')->all())->not->toContain(ProcedureAnswers::SOURCE_KIND);
});

it('never learns a saved answer from an answer that used a procedure', function (): void {
    $company = AssistantHelper::enable(ProcedureHelper::company(), procedureText: true);
    $procedure = dekaProcedure($company);
    $reader = dekaReader($company);
    $service = app(AssistantService::class);

    foreach ([
        fn (ToolContext $context) => (new ReadProcedure($context))->handle(new Request(['id' => $procedure->id])),
        fn (ToolContext $context) => (new SearchProcedures($context))->handle(new Request(['query' => 'APN'])),
    ] as $use) {
        AssistantHelper::fakeAnswers(['Connect the cable.']);
        $answer = $service->ask($reader, $company->id, 'How do we set the APN?')['answer'];

        // The fake model calls no tool, so run it and store what ask() stores.
        $context = new ToolContext($reader, $company->id, false, true);
        $use($context);

        expect($context->usedCompanyData())->toBeTrue();

        Message::withoutGlobalScopes()->whereKey($answer->id)->update(['used_company_data' => $context->usedCompanyData()]);
        $service->rate($reader, $company->id, $answer->id, true);
    }

    expect(SavedAnswer::query()->count())->toBe(0);
});

it('stops sending earlier procedure answers once the agreement is withdrawn', function (): void {
    $company = AssistantHelper::enable(ProcedureHelper::company(), dataTools: true, procedureText: true);
    dekaProcedure($company);
    $reader = dekaReader($company);
    $service = app(AssistantService::class);

    AssistantHelper::fakeAnswers(['Secret steps.']);
    $answer = $service->ask($reader, $company->id, 'How do we set the APN?')['answer'];
    $answer->forceFill([
        'used_company_data' => true,
        'sources'           => [['title' => 'Set the APN', 'url' => '/x', 'kind' => ProcedureAnswers::SOURCE_KIND]],
    ])->save();

    $history = fn (): array => collect((fn (): array => $this->history(Conversation::withoutGlobalScopes()->findOrFail($answer->conversation_id), $company->id))->call($service))
        ->map(fn (object $message): string => (string) $message->content)
        ->all();

    expect($history())->toContain('Secret steps.');

    AssistantHelper::enable($company, dataTools: true);

    expect($history())->toBe(['How do we set the APN?']);
});

it('leaves the procedure tools out of guide-only preparation', function (): void {
    $company = AssistantHelper::enable(ProcedureHelper::company(), dataTools: true, procedureText: true);
    $context = new ToolContext(dekaReader($company), $company->id, true, true);

    expect(dekaTools($context, guideOnly: true))->not->toContain(SearchProcedures::class)->not->toContain(ReadProcedure::class)
        ->and((string) (new DekaAgent($context, guideToolsOnly: true))->instructions())->not->toContain('search_procedures');
});

it('lets only a Company Admin of the company agree, and stores who and when', function (): void {
    $company = AssistantHelper::enable(ProcedureHelper::company());
    // Made before anyone signs in: whoever creates a company joins it.
    $other = ProcedureHelper::company();

    // May manage the settings page, but is not the company's administrator.
    AssistantHelper::user($company, [AssistantAccess::USE_PERMISSION, AssistantAccess::SETTINGS_PERMISSION]);
    ProcedureHelper::useWebGuard();
    ProcedureHelper::flush();

    Livewire::test(ManageSettings::class)
        ->assertOk()
        ->assertSee(__('assistant::assistant.settings.procedures-off'))
        ->assertActionHidden('allowProcedures');

    $admin = AssistantHelper::user($company);
    $role = Role::query()->firstOrCreate(['name' => Role::COMPANY_ADMIN, 'guard_name' => 'web']);
    ProcedureHelper::giveRole($admin, $role);

    // Without the tick nothing is stored.
    Livewire::test(ManageSettings::class)
        ->callAction('allowProcedures', ['agree' => false])
        ->assertHasActionErrors(['agree']);

    expect(AssistantAccess::procedureTextAllowed($company->id))->toBeFalse();

    Livewire::test(ManageSettings::class)
        ->callAction('allowProcedures', ['agree' => true])
        ->assertHasNoActionErrors();

    $setting = CompanySetting::forCompany($company->id);

    expect($setting->procedures_text_enabled)->toBeTrue()
        ->and($setting->procedures_text_agreed_by_id)->toBe($admin->id)
        ->and($setting->procedures_text_agreed_at)->not->toBeNull()
        ->and($setting->data_tools_enabled)->toBeFalse();

    Livewire::test(ManageSettings::class)->callAction('stopProcedures');

    expect(AssistantAccess::procedureTextAllowed($company->id))->toBeFalse();

    // An administrator of another company cannot agree for this one.
    expect(AssistantAccess::mayAgreeToProcedureText($admin, $other->id))->toBeFalse();
});
