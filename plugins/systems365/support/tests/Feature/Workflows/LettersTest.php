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
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Filament\Resources\LetterResource\Pages\CreateLetter;
use Systems365\Support\Filament\Resources\LetterResource\Pages\ListLetters;
use Systems365\Support\Filament\Resources\LetterResource\Pages\ViewLetter;
use Systems365\Support\Filament\Resources\LetterResource\Schemas\LetterForm;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Letter;
use Systems365\Support\Models\Letterhead;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\LetterheadWriter;
use Systems365\Support\Services\LetterWriter;
use Systems365\Support\Services\WordLetterImport;
use Systems365\Support\Support\CompanyLetterhead;
use Systems365\Support\Support\LetterDocument;
use Systems365\Support\Support\PrintedDocument;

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

/**
 * Agreements and legal documents have rights of their own (user,
 * 2026-12-24: "that way the agreements and legal can be gated").
 */
const LETTERS_TEST_AGREEMENT_PERMISSIONS = [
    'view_any_agreement_support_letter',
    'view_agreement_support_letter',
    'create_agreement_support_letter',
    'update_agreement_support_letter',
    'delete_agreement_support_letter',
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

    expect($generated)->toEqualCanonicalizing([...LETTERS_TEST_PERMISSIONS, ...LETTERS_TEST_AGREEMENT_PERMISSIONS]);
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

it('shares a letter on WhatsApp only as a sign-in link to its own page (user, 2026-12-24)', function () {
    $superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $superAdmin->allowedCompanies()->syncWithoutDetaching([$this->companyA->id]);
    lettersSignIn($superAdmin, $this->companyA);
    $letter = lettersWrite($this->companyA);

    $url = Livewire::test(ViewLetter::class, ['record' => $letter->getRouteKey()])
        ->assertActionVisible('whatsapp')
        ->instance()->getAction('whatsapp')->getUrl();

    expect($url)->toStartWith('https://wa.me/?text=')
        ->and(rawurldecode($url))->toContain(LetterResource::getUrl('view', ['record' => $letter]))
        ->not->toContain('.pdf');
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

/**
 * A .docx built in memory: word/document.xml plus any extra entries.
 *
 * @param  array<string, string>  $extra
 */
function lettersDocx(string $bodyXml, array $extra = []): string
{
    $path = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
    $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$bodyXml.'</w:body></w:document>');

    foreach ($extra as $name => $content) {
        $zip->addFromString($name, $content);
    }

    $zip->close();

    return $path;
}

it('turns a Word file into a letter on the letterhead, paragraphs and table kept as text', function () {
    $admin = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($admin, $this->companyA);

    $path = lettersDocx(
        '<w:p><w:r><w:t>Service agreement</w:t></w:r></w:p>'
        .'<w:p><w:r><w:t xml:space="preserve">Between HiTrace </w:t></w:r><w:r><w:t>and the client.</w:t></w:r></w:p>'
        .'<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Item</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Price</w:t></w:r></w:p></w:tc></w:tr>'
        .'<w:tr><w:tc><w:p><w:r><w:t>Tracker</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>GHS 900</w:t></w:r></w:p></w:tc></w:tr></w:tbl>'
        .'<w:p><w:r><w:instrText>PAGE</w:instrText></w:r><w:r><w:t>&lt;b&gt;Signed&lt;/b&gt;</w:t></w:r></w:p>'
    );

    $letter = app(WordLetterImport::class)->import($path, 'Client agreement.docx', 'agreement', false, $this->companyA->id);

    expect($letter->subject)->toBe('Client agreement')
        ->and($letter->type)->toBe(LetterType::AGREEMENT)
        ->and($letter->number)->toStartWith('LTR-26')
        ->and($letter->body)->toBe("Service agreement\n\nBetween HiTrace and the client.\n\nItem | Price\nTracker | GHS 900\n\n<b>Signed</b>");

    // Printed escaped, like any typed letter.
    $html = view('support::pdfs.document', ['document' => LetterDocument::data($letter)])->render();

    expect($html)->toContain('&lt;b&gt;Signed&lt;/b&gt;')->not->toContain('<b>Signed</b>');
});

it('refuses a file that is not a Word document, too large, or carries an unsafe name or an entity', function () {
    $admin = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($admin, $this->companyA);

    $import = app(WordLetterImport::class);

    $notZip = tempnam(sys_get_temp_dir(), 'txt');
    file_put_contents($notZip, 'plain text, not a docx');

    $noDocument = tempnam(sys_get_temp_dir(), 'zip');
    $zip = new ZipArchive;
    $zip->open($noDocument, ZipArchive::OVERWRITE);
    $zip->addFromString('readme.txt', 'hello');
    $zip->close();

    $traversal = lettersDocx('<w:p><w:r><w:t>Hi</w:t></w:r></w:p>', ['../../evil.txt' => 'x']);

    $entity = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive;
    $zip->open($entity, ZipArchive::OVERWRITE);
    $zip->addFromString('word/document.xml', '<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]>'
        .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>&e;</w:t></w:r></w:p></w:body></w:document>');
    $zip->close();

    $tooBig = tempnam(sys_get_temp_dir(), 'big');
    file_put_contents($tooBig, "PK\x03\x04".str_repeat('x', WordLetterImport::MAX_BYTES));

    $message = function (string $path) use ($import): string {
        try {
            $import->import($path, 'x.docx', 'letter', false, $this->companyA->id);
        } catch (ValidationException $exception) {
            return $exception->errors()['file'][0];
        }

        return 'imported';
    };

    expect($message($notZip))->toBe(__('support::letters.upload.refused.not-word'))
        ->and($message($noDocument))->toBe(__('support::letters.upload.refused.not-word'))
        ->and($message($traversal))->toBe(__('support::letters.upload.refused.unsafe'))
        ->and($message($entity))->toBe(__('support::letters.upload.refused.unsafe'))
        ->and($message($tooBig))->toBe(__('support::letters.upload.refused.size'));

    expect(Letter::withoutGlobalScopes()->where('company_id', $this->companyA->id)->count())->toBe(0);
});

it('refuses a Word upload without the right to create that kind of document', function () {
    $clerk = lettersUser($this->companyA, [lettersRole('Letters only clerk', LETTERS_TEST_PERMISSIONS)]);
    lettersSignIn($clerk, $this->companyA);

    $path = lettersDocx('<w:p><w:r><w:t>Terms</w:t></w:r></w:p>');

    expect(fn () => app(WordLetterImport::class)->import($path, 'Contract.docx', 'agreement', false, $this->companyA->id))
        ->toThrow(AuthorizationException::class);

    $plain = lettersUser($this->companyA, [lettersRole('Letters none', ['view_any_support_currency'])]);
    lettersSignIn($plain, $this->companyA);

    expect(fn () => app(WordLetterImport::class)->import($path, 'Note.docx', 'letter', false, $this->companyA->id))
        ->toThrow(AuthorizationException::class);
});

it('keeps agreements and legal documents from someone who holds only the letter rights', function () {
    $owner = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($owner, $this->companyA);

    $agreement = lettersWrite($this->companyA, ['type' => 'agreement', 'subject' => 'Master services agreement']);
    $legal = lettersWrite($this->companyA, ['type' => 'legal', 'subject' => 'Notice of termination']);
    $letter = lettersWrite($this->companyA, ['type' => 'letter', 'subject' => 'Plain letter']);

    $clerk = lettersUser($this->companyA, [lettersRole('Letters desk', LETTERS_TEST_PERMISSIONS)]);
    lettersSignIn($clerk, $this->companyA);

    expect(LetterResource::canViewAny())->toBeTrue()
        ->and(Gate::allows('view', $agreement))->toBeFalse()
        ->and(Gate::allows('view', $legal))->toBeFalse()
        ->and(Gate::allows('view', $letter))->toBeTrue()
        ->and(LetterResource::getEloquentQuery()->pluck('id')->all())->toBe([$letter->id])
        ->and(fn () => lettersWrite($this->companyA, ['type' => 'agreement']))->toThrow(AuthorizationException::class)
        // Turning a letter into an agreement needs the agreement rights too.
        ->and(fn () => app(LetterWriter::class)->update($letter, ['type' => 'agreement', 'subject' => 'Now a contract']))
        ->toThrow(AuthorizationException::class)
        ->and(LetterWriter::templateOptions($this->companyA->id))->toBe([]);

    // A direct address to the agreement answers not found, and the PDF is
    // never produced.
    $this->get(LetterResource::getUrl('view', ['record' => $agreement->id]))->assertRedirect(url('admin'))->assertDontSee('Master services agreement');

    Livewire::test(ListLetters::class)
        ->assertCanSeeTableRecords([$letter])
        ->assertCanNotSeeTableRecords([$agreement, $legal]);

    expect($letter->refresh()->type)->toBe(LetterType::LETTER);
});

it('lets someone with the agreement rights work with agreements, and lists only agreements and legal on that tab', function () {
    $owner = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($owner, $this->companyA);

    $agreement = lettersWrite($this->companyA, ['type' => 'agreement', 'subject' => 'Supply agreement']);
    $legal = lettersWrite($this->companyA, ['type' => 'legal', 'subject' => 'Non-disclosure agreement']);
    $letter = lettersWrite($this->companyA, ['type' => 'confirmation', 'subject' => 'Plain confirmation']);

    Livewire::test(ListLetters::class)
        ->set('activeTab', 'agreements')
        ->assertCanSeeTableRecords([$agreement, $legal])
        ->assertCanNotSeeTableRecords([$letter]);

    $legalDesk = lettersUser($this->companyA, [lettersRole('Legal desk', LETTERS_TEST_AGREEMENT_PERMISSIONS)]);
    lettersSignIn($legalDesk, $this->companyA);

    $contract = lettersWrite($this->companyA, ['type' => 'agreement', 'subject' => 'New contract']);

    expect(LetterResource::canViewAny())->toBeTrue()
        ->and(Gate::allows('view', $agreement))->toBeTrue()
        ->and(Gate::allows('update', $legal))->toBeTrue()
        ->and(Gate::allows('view', $letter))->toBeFalse()
        ->and($contract->number)->toStartWith('LTR-26')
        ->and(LetterResource::getEloquentQuery()->pluck('id')->sort()->values()->all())
        ->toBe(collect([$agreement->id, $legal->id, $contract->id])->sort()->values()->all());

    Livewire::test(ViewLetter::class, ['record' => $agreement->getRouteKey()])
        ->callAction(TestAction::make('downloadLetter'))
        ->assertFileDownloaded();
});

it('gives the Company Admin baseline both letter and agreement rights', function () {
    expect(CompanyAdminRoleProvisioner::BASE_PERMISSIONS)
        ->toContain(...LETTERS_TEST_AGREEMENT_PERMISSIONS)
        ->toContain('view_any_support_letter', 'create_support_letter', 'update_support_letter');
});

it('prints the edited letterhead escaped, and the company record until something is edited', function () {
    $admin = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($admin, $this->companyA);

    $letter = lettersWrite($this->companyA);

    // Nothing saved: the company record, exactly as before.
    expect(CompanyLetterhead::values($this->companyA->id)['company_name'])->toBe('Letterhead A Ltd');

    app(LetterheadWriter::class)->save($this->companyA->id, [
        'company_name'  => 'Letterhead A Ltd',
        'tagline'       => '<script>alert(1)</script>Tracking you can trust',
        'address'       => "Plot 5\nAccra",
        'registration'  => 'TIN C0001',
        'footer'        => 'Bank: <b>GCB</b>',
        'accent_color'  => '#0f766e',
        'logo_position' => 'center',
    ]);

    $html = view('support::pdfs.document', ['document' => LetterDocument::data($letter)])->render();

    expect($html)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;Tracking you can trust')
        ->not->toContain('<script>alert(1)</script>')
        ->toContain('Plot 5')
        ->toContain('TIN C0001')
        ->toContain('Bank: &lt;b&gt;GCB&lt;/b&gt;')
        ->toContain('#0f766e');

    // A value equal to the company record is stored empty, so it keeps
    // following the company record.
    expect(Letterhead::query()->where('company_id', $this->companyA->id)->value('company_name'))->toBeNull();
});

it('previews a letter being typed on its own company letterhead, escaped, above the editor', function () {
    $admin = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($admin, $this->companyA);

    $html = view('support::pdfs.document', ['document' => LetterDocument::preview($this->companyA->id, [
        'type'    => 'letter',
        'subject' => '<img src=x onerror=alert(1)>Offer',
        'body'    => '<script>alert(2)</script>Dear partner',
    ])])->render();

    expect($html)->toContain('Letterhead A Ltd')
        ->not->toContain('Letterhead B Ltd')
        ->toContain('&lt;img src=x onerror=alert(1)&gt;Offer')
        ->not->toContain('<img src=x onerror=alert(1)>')
        ->toContain('&lt;script&gt;alert(2)&lt;/script&gt;Dear partner')
        ->not->toContain('<script>alert(2)</script>');

    // The form's frame takes the letter's own company, even while the
    // person works in another one.
    $letter = lettersWrite($this->companyA);
    lettersSignIn(lettersUser($this->companyB, [lettersCompanyAdminRole()]), $this->companyB);

    $preview = (string) LetterForm::previewFor($letter, ['subject' => 'Typed now']);

    expect($preview)->toContain('<iframe sandbox=""')
        ->toContain('Letterhead A Ltd')
        ->toContain('Typed now')
        ->not->toContain('Letterhead B Ltd');
});

it('refuses a letterhead edit from another company\'s member and a colour that is not #rrggbb', function () {
    $adminOfB = lettersUser($this->companyB, [lettersCompanyAdminRole()]);
    lettersSignIn($adminOfB, $this->companyB);

    expect(fn () => app(LetterheadWriter::class)->save($this->companyA->id, ['tagline' => 'Taken over']))
        ->toThrow(AuthorizationException::class);

    $admin = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($admin, $this->companyA);

    expect(fn () => app(LetterheadWriter::class)->save($this->companyA->id, ['accent_color' => 'red;} body{display:none']))
        ->toThrow(ValidationException::class);

    expect(Letterhead::query()->where('company_id', $this->companyA->id)->exists())->toBeFalse();
});

it('leaves invoices and other printed documents on the company record', function () {
    $admin = lettersUser($this->companyA, [lettersCompanyAdminRole()]);
    lettersSignIn($admin, $this->companyA);

    app(LetterheadWriter::class)->save($this->companyA->id, ['company_name' => 'Letters Only Name', 'tagline' => 'Letters only tagline']);

    $company = Company::withoutGlobalScopes()->find($this->companyA->id);

    expect(PrintedDocument::company($company)['name'])->toBe('Letterhead A Ltd')
        ->and(PrintedDocument::company($company))->not->toHaveKey('tagline')
        ->and(CompanyLetterhead::forLetters($this->companyA->id)['company']['name'])->toBe('Letters Only Name');
});
