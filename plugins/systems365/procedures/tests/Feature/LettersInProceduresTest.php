<?php

use Filament\Facades\Filament;
use Livewire\Livewire;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Services\DefaultSpaces;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Letter;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Letters as part of Procedures (owner, 2026-12-26: "I want it as part of
 * procedures. each company get theirs"). Support's letters list sits in the
 * Procedures cluster (old Settings addresses answer 301), and the Letters and Legal and
 * agreements spaces list the company's letters, read only through
 * LetterResource::getEloquentQuery() (LetterPolicy, current company, the
 * kinds the person may list).
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    FilamentHelper::bootAdminPanel();
});

function lettersInProceduresLetter(Company $company, string $type, string $subject): Letter
{
    return CompanyHelper::asNobody(function () use ($company, $type, $subject): Letter {
        $letter = new Letter;
        $letter->forceFill([
            'company_id'  => $company->id,
            'is_template' => false,
            'type'        => $type,
            'number'      => 'LTR-'.fake()->unique()->numerify('######'),
            'subject'     => $subject,
            'letter_date' => '2026-12-20',
        ])->save();

        return $letter;
    });
}

function lettersInProceduresSpace(Company $company, string $name): Space
{
    return Space::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->where('name', $name)
        ->firstOrFail();
}

it('puts Letters in the Procedures menu, open only to someone who may list letters', function (): void {
    $company = ProcedureHelper::company();

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, 'view_any_support_letter']);

    expect(LetterResource::getCluster())->toBe(Procedures::class)
        ->and(LetterResource::getUrl('index'))->toContain('/procedures/letters')
        ->and(LetterResource::canViewAny())->toBeTrue();

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    expect(LetterResource::canViewAny())->toBeFalse();
});

it('sends an old Settings letters address to the same page under Procedures', function (): void {
    // The routes file decides at boot whether Procedures is installed; the
    // test installs it afterwards, so load the file again as a deploy would.
    require base_path('plugins/systems365/procedures/routes/web.php');
    app('router')->getRoutes()->refreshNameLookups();

    $company = ProcedureHelper::company();
    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, 'view_any_support_letter']);

    $this->get('/admin/settings/letters/12/edit?tab=1')
        ->assertStatus(301)
        ->assertRedirect('/admin/procedures/letters/12/edit?tab=1');
});

it('lists the company letters on the Letters space and not another company\'s or an agreement', function (): void {
    $company = ProcedureHelper::company();
    $other = ProcedureHelper::company();

    lettersInProceduresLetter($company, 'confirmation', 'Our own confirmation');
    lettersInProceduresLetter($company, 'agreement', 'Our own agreement');
    lettersInProceduresLetter($other, 'letter', 'Another company letter');

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, 'view_any_support_letter', 'view_support_letter']);

    $space = lettersInProceduresSpace($company, DefaultSpaces::LETTERS);

    $page = Livewire::test(Library::class)
        ->call('chooseSpace', $space->id)
        ->assertOk()
        ->assertSee('Our own confirmation')
        ->assertDontSee('Our own agreement')
        ->assertDontSee('Another company letter');

    expect($page->instance()->counts()['spaces'][$space->id])->toBe(1);

    // Letter rights only: the Legal space lists nothing.
    Livewire::test(Library::class)
        ->call('chooseSpace', lettersInProceduresSpace($company, DefaultSpaces::AGREEMENTS)->id)
        ->assertDontSee('Our own agreement');
});

it('lists agreements on the Legal space only for someone with the agreement rights', function (): void {
    $company = ProcedureHelper::company();

    lettersInProceduresLetter($company, 'legal', 'Our own NDA');
    lettersInProceduresLetter($company, 'letter', 'Our plain letter');

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, 'view_any_agreement_support_letter']);

    Livewire::test(Library::class)
        ->call('chooseSpace', lettersInProceduresSpace($company, DefaultSpaces::AGREEMENTS)->id)
        ->assertSee('Our own NDA')
        ->assertDontSee('Our plain letter');

    Livewire::test(Library::class)
        ->call('chooseSpace', lettersInProceduresSpace($company, DefaultSpaces::LETTERS)->id)
        ->assertDontSee('Our plain letter');
});

it('lists no letters for a reader without letter rights', function (): void {
    $company = ProcedureHelper::company();

    lettersInProceduresLetter($company, 'letter', 'Hidden letter');

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    Livewire::test(Library::class)
        ->call('chooseSpace', lettersInProceduresSpace($company, DefaultSpaces::LETTERS)->id)
        ->assertOk()
        ->assertDontSee('Hidden letter');

    expect(Filament::getCurrentPanel())->not->toBeNull();
});
