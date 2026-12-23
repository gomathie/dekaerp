<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Security\Enums\PermissionType;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Filament\Resources\LetterResource\Pages\CreateLetter;
use Systems365\Support\Filament\Resources\LetterResource\Pages\ViewLetter;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Letter;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\LetterWriter;
use Systems365\Support\Support\LetterDocument;

require_once __DIR__.'/../../Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

/**
 * Letters (HiTrace, user 2026-12-22): administrative documents typed in
 * DEKA, for a member Company Admin, installation staff, or a role given the
 * letter permissions. Numbered LTR-<yy><counter> per company and printed on
 * the letter's own company letterhead. LetterWriter repeats the rule.
 */
const LETTERS_TEST_PERMISSIONS = [
    'view_any_support_letter',
    'view_support_letter',
    'create_support_letter',
    'update_support_letter',
    'delete_support_letter',
    'delete_any_support_letter',
];

beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();

    Package::$plugins = Plugin::all()->keyBy('name');

    $this->companyA = Company::factory()->create(['name' => 'Letterhead A Ltd', 'is_active' => true]);
    $this->companyB = Company::factory()->create(['name' => 'Letterhead B Ltd', 'is_active' => true]);
});

function lettersUser(Company $company, array $roles): User
{
    $user = User::withoutEvents(fn (): User => User::factory()->create([
        'default_company_id'  => $company->id,
        'resource_permission' => PermissionType::GLOBAL,
        'is_active'           => true,
        'is_default'          => false,
    ]));

    $user->allowedCompanies()->sync([$company->id]);
    $user->syncRoles(collect($roles)->map->getKey()->all());
    $user->unsetRelation('roles');

    return $user;
}

function lettersRole(string $name, array $permissions): Role
{
    $role = Role::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);

    $role->givePermissionTo(collect($permissions)->map(fn (string $permission) => Permission::query()
        ->firstOrCreate(['name' => $permission, 'guard_name' => 'web']))->all());

    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(ForkPermissionRegistrar::class)->forgetCachedPermissions();

    return $role;
}

function lettersCompanyAdminRole(): Role
{
    $role = app(CompanyAdminRoleProvisioner::class)->provision();

    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(ForkPermissionRegistrar::class)->forgetCachedPermissions();

    return $role;
}

function lettersSignIn(User $user, Company $company): void
{
    Auth::forgetGuards();
    Auth::shouldUse('web');
    Auth::guard('web')->login($user);
    session([CompanyContext::SESSION_KEY => [$company->id]]);
    app()->forgetInstance(CompanyContext::class);
    FilamentHelper::bootAdminPanel();
}

/**
 * @param  array<string, mixed>  $overrides
 */
function lettersWrite(Company $company, array $overrides = [], bool $template = false): Letter
{
    return app(LetterWriter::class)->create([
        'type'              => 'confirmation',
        'subject'           => 'Confirmation of installation',
        'recipient_name'    => 'Ato Mensah',
        'recipient_address' => "P.O. Box 12\nAccra",
        'letter_date'       => '2026-12-23',
        'body'              => "Dear Sir,\nThe tracker is installed.",
        ...$overrides,
    ], $template, $company->id);
}

it('generates exactly the letter permissions the policy checks', function () {
    FilamentHelper::bootAdminPanel();

    // The policy names <affix>_support_letter. If Shield generated other
    // names no role could ever be given letters, while every other test here
    // passed because it creates the names by hand.
    $generated = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => collect($resource['permissions'] ?? [])
            ->map(fn (mixed $permission): ?string => is_array($permission) ? ($permission['key'] ?? null) : (is_string($permission) ? $permission : null))
            ->filter()
            ->values()
            ->all())
        ->filter(fn (string $name): bool => str_ends_with($name, '_support_letter'))
        ->values()
        ->all();

    expect($generated)->toEqualCanonicalizing(LETTERS_TEST_PERMISSIONS);
});

it('lets a Company Admin of the company write letters there, and refuses another company\'s admin', function () {
    $admin = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($admin, $this->companyA);

    $letter = lettersWrite($this->companyA);

    expect(LetterResource::canViewAny())->toBeTrue()
        ->and(Gate::allows('view', $letter))->toBeTrue()
        ->and(Gate::allows('update', $letter))->toBeTrue()
        ->and(Gate::allows('deleteAny', Letter::class))->toBeFalse();

    // The role is global, so isCompanyAdmin() is true for company B too;
    // membership is what keeps B's letters out of reach.
    $adminOfB = lettersUser($this->companyB, [lettersCompanyAdminRole()]);
    lettersSignIn($adminOfB, $this->companyB);

    expect($adminOfB->isCompanyAdmin($this->companyA->id))->toBeTrue()
        ->and(Gate::allows('view', $letter))->toBeFalse()
        ->and(Gate::allows('update', $letter))->toBeFalse()
        ->and(fn () => app(LetterWriter::class)->create(['type' => 'letter', 'subject' => 'X'], false, $this->companyA->id))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(LetterWriter::class)->update($letter, ['type' => 'letter', 'subject' => 'Changed']))
        ->toThrow(AuthorizationException::class);

    expect($letter->refresh()->subject)->toBe('Confirmation of installation');
});

it('lets a role given the letter permissions write letters, and refuses a plain user', function () {
    $clerk = lettersUser($this->companyA, [lettersRole('Letters clerk', LETTERS_TEST_PERMISSIONS)]);
    lettersSignIn($clerk, $this->companyA);

    expect($clerk->isCompanyAdmin($this->companyA->id))->toBeFalse()
        ->and(LetterResource::canViewAny())->toBeTrue()
        ->and(lettersWrite($this->companyA)->number)->toStartWith('LTR-26')
        // Holding delete_any does not open bulk delete outside staff.
        ->and(Gate::allows('deleteAny', Letter::class))->toBeFalse();

    $plain = lettersUser($this->companyA, [lettersRole('Letters outsider', ['view_any_support_currency'])]);
    lettersSignIn($plain, $this->companyA);

    expect(LetterResource::canViewAny())->toBeFalse()
        ->and(fn () => lettersWrite($this->companyA))->toThrow(AuthorizationException::class);

    $this->get(LetterResource::getUrl('index'))->assertRedirect(url('admin'));
});

it('lets the Super Admin write and read letters', function () {
    $superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $superAdmin->allowedCompanies()->syncWithoutDetaching([$this->companyA->id]);
    lettersSignIn($superAdmin, $this->companyA);

    $letter = lettersWrite($this->companyA);

    expect($superAdmin->isSuperAdmin())->toBeTrue()
        ->and(LetterResource::canViewAny())->toBeTrue()
        ->and(Gate::allows('view', $letter))->toBeTrue();
});

it('numbers letters per company and year, and never numbers a template', function () {
    $superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $superAdmin->allowedCompanies()->syncWithoutDetaching([$this->companyA->id, $this->companyB->id]);
    lettersSignIn($superAdmin, $this->companyA);

    $firstA = lettersWrite($this->companyA);
    $secondA = lettersWrite($this->companyA);
    $firstB = lettersWrite($this->companyB);
    $template = lettersWrite($this->companyA, ['subject' => 'Installation confirmation'], template: true);

    expect($firstA->number)->toBe('LTR-260001')
        ->and($secondA->number)->toBe('LTR-260002')
        ->and($firstB->number)->toBe('LTR-260001')
        ->and($template->number)->toBeNull()
        ->and($template->recipient_name)->toBeNull();
});

it('starts a letter from the company\'s own template and refuses another company\'s template', function () {
    $admin = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($admin, $this->companyA);

    $template = lettersWrite($this->companyA, ['subject' => 'Agreement draft', 'type' => 'agreement', 'body' => 'Terms...'], template: true);

    Livewire::test(CreateLetter::class)
        ->fillForm(['template_id' => $template->id])
        ->assertFormSet(['type' => 'agreement', 'subject' => 'Agreement draft', 'body' => 'Terms...'])
        ->fillForm(['recipient_name' => 'Client Ltd'])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = Letter::withoutGlobalScopes()->where('company_id', $this->companyA->id)->where('is_template', false)->latest('id')->first();

    expect($created->template_id)->toBe($template->id)
        ->and($created->number)->toStartWith('LTR-26');

    // Inserted directly: the acting admin may not write into company B.
    $foreignTemplateId = DB::table('support_letters')->insertGetId([
        'company_id' => $this->companyB->id, 'is_template' => true, 'type' => 'letter', 'subject' => 'B only',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(fn () => lettersWrite($this->companyA, ['template_id' => $foreignTemplateId]))
        ->toThrow(ValidationException::class);
});

it('answers not found for another company\'s letter', function () {
    $admin = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($admin, $this->companyA);

    $letterBId = DB::table('support_letters')->insertGetId([
        'company_id' => $this->companyB->id, 'is_template' => false, 'type' => 'letter', 'subject' => 'B letter',
        'number'     => 'LTR-269999', 'created_at' => now(), 'updated_at' => now(),
    ]);

    // Not found, which a signed-in admin page answers by returning to the
    // dashboard with a notice (2026-12-03); the letter is never shown.
    $this->get(LetterResource::getUrl('view', ['record' => $letterBId]))->assertRedirect(url('admin'))->assertDontSee('B letter');
    $this->get(LetterResource::getUrl('edit', ['record' => $letterBId]))->assertRedirect(url('admin'))->assertDontSee('B letter');

    expect(Letter::query()->find($letterBId))->toBeNull();
});

it('prints the letter on its own company letterhead and downloads it', function () {
    $superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $superAdmin->allowedCompanies()->syncWithoutDetaching([$this->companyA->id, $this->companyB->id]);
    lettersSignIn($superAdmin, $this->companyB);

    $letter = lettersWrite($this->companyA);

    $html = view('support::pdfs.document', ['document' => LetterDocument::data($letter)])->render();

    // Written by A, printed as A even while the staff member works in B.
    expect($html)->toContain('Letterhead A Ltd')
        ->not->toContain('Letterhead B Ltd')
        ->toContain('LTR-260001')
        ->toContain('Confirmation of installation')
        ->toContain('Dear Sir,<br />');

    lettersSignIn($superAdmin, $this->companyA);

    Livewire::test(ViewLetter::class, ['record' => $letter->getRouteKey()])
        ->callAction(TestAction::make('downloadLetter'))
        ->assertFileDownloaded('LTR-260001.pdf');
});

it('prints the recipient and text escaped, never as HTML', function () {
    $superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $superAdmin->allowedCompanies()->syncWithoutDetaching([$this->companyA->id]);
    lettersSignIn($superAdmin, $this->companyA);

    $letter = lettersWrite($this->companyA, [
        'recipient_name' => '<b>Boss</b>',
        'subject'        => '<img src=x onerror=alert(1)>',
        'body'           => '<script>alert(1)</script>',
    ]);

    $html = view('support::pdfs.document', ['document' => LetterDocument::data($letter)])->render();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->not->toContain('<img src=x')
        ->not->toContain('<b>Boss</b>')
        ->toContain('&lt;script&gt;')
        ->toContain('&lt;b&gt;Boss&lt;/b&gt;');

    $this->get(LetterResource::getUrl('view', ['record' => $letter->id]))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

it('dates a letter today when no date is given', function () {
    Carbon::setTestNow('2026-12-23 10:00:00');

    $superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $superAdmin->allowedCompanies()->syncWithoutDetaching([$this->companyA->id]);
    lettersSignIn($superAdmin, $this->companyA);

    $letter = lettersWrite($this->companyA, ['letter_date' => null]);

    expect($letter->letter_date->toDateString())->toBe('2026-12-23');

    Carbon::setTestNow();
});
