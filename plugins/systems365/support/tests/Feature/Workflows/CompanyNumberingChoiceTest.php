<?php

use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Filament\Resources\SequenceResource\Pages\ManageSequences;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanyNumbering;
use Systems365\Support\Models\Sequence;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\CompanyNumberingChoice;
use Systems365\Support\Services\SequenceFormatUpgrade;
use Systems365\Support\Services\SequenceService;

require_once __DIR__.'/../../Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

/**
 * Owner, 2026-12-09: "ask the client whether they want to continue or
 * restart. Both should work, but restart by default." Orders, transfers,
 * scrap and manufacturing orders (sequences with follows_company_restart)
 * restart at 0001 each January unless the company chose to keep counting.
 * And a company skipped by the layout upgrade because it was read-only is
 * converted once it can be written again (sequences:finish-layout-upgrade).
 */
beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();

    Package::$plugins = Plugin::all()->keyBy('name');

    $this->company = Company::factory()->create(['name' => 'Counting A', 'is_active' => true]);
    $this->other = Company::factory()->create(['name' => 'Counting B', 'is_active' => true]);
});

function choiceSequence(Company $company, array $attributes = []): Sequence
{
    return CompanyHelper::asNobody(fn (): Sequence => Sequence::query()->create([
        'code'                    => 'sales.order',
        'name'                    => 'Sales Order',
        'prefix'                  => 'SO-%(y)',
        'padding'                 => 4,
        'step'                    => 1,
        'next_number'             => 412,
        'reset_frequency'         => SequenceResetFrequency::YEARLY,
        'follows_company_restart' => true,
        'company_id'              => $company->id,
        ...$attributes,
    ]));
}

function choiceUser(Company $company, array $permissions): User
{
    $user = User::withoutEvents(fn (): User => User::factory()->create([
        'default_company_id'  => $company->id,
        'resource_permission' => PermissionType::GLOBAL,
        'is_active'           => true,
        'is_default'          => false,
    ]));

    $user->allowedCompanies()->sync([$company->id]);

    $role = Role::query()->firstOrCreate(['name' => 'Numbering '.implode(',', $permissions), 'guard_name' => 'web']);
    $role->givePermissionTo(collect($permissions)->map(fn (string $permission) => Permission::query()
        ->firstOrCreate(['name' => $permission, 'guard_name' => 'web']))->all());

    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(ForkPermissionRegistrar::class)->forgetCachedPermissions();

    $user->syncRoles([$role->getKey()]);
    $user->unsetRelation('roles');

    return $user;
}

function choiceSignIn(User $user, Company $company): void
{
    Auth::forgetGuards();
    Auth::shouldUse('web');
    Auth::guard('web')->login($user);
    session([CompanyContext::SESSION_KEY => [$company->id]]);
    app()->forgetInstance(CompanyContext::class);
    FilamentHelper::bootAdminPanel();
}

it('restarts each January by default', function () {
    expect(CompanyNumbering::forCompany($this->company->id)->orders_restart_yearly)->toBeTrue()
        ->and(CompanyNumbering::restartFor($this->company->id))->toBe(SequenceResetFrequency::YEARLY)
        ->and(CompanyNumbering::restartFor(null))->toBe(SequenceResetFrequency::YEARLY);

    $sequence = choiceSequence($this->company, ['next_number' => 1]);

    expect($sequence->consumeNumber(CarbonImmutable::parse('2026-12-30')))->toBe('SO-260001')
        ->and($sequence->consumeNumber(CarbonImmutable::parse('2027-01-04')))->toBe('SO-270001');
});

it('keeps counting across the year for a company that chose to, and only its own following sequences', function () {
    $orders = choiceSequence($this->company, ['next_number' => 1]);
    $customised = choiceSequence($this->company, ['code' => 'purchases.order', 'prefix' => 'PO-', 'padding' => 5, 'reset_frequency' => SequenceResetFrequency::NEVER]);
    $invoices = choiceSequence($this->company, ['code' => 'accounts.test', 'prefix' => 'INV-%(y)', 'follows_company_restart' => false]);
    $otherCompany = choiceSequence($this->other);

    choiceSignIn(choiceUser($this->company, ['update_support_sequence']), $this->company);

    expect(app(CompanyNumberingChoice::class)->choose($this->company->id, false))->toBe(1)
        ->and($orders->refresh()->reset_frequency)->toBe(SequenceResetFrequency::NEVER)
        // SO- with no year: restarting it would hand out SO-00001 again.
        ->and($customised->refresh()->reset_frequency)->toBe(SequenceResetFrequency::NEVER)
        ->and($customised->prefix)->toBe('PO-')
        // Invoices always restart; the choice is only for orders and transfers.
        ->and($invoices->refresh()->reset_frequency)->toBe(SequenceResetFrequency::YEARLY)
        ->and($otherCompany->refresh()->reset_frequency)->toBe(SequenceResetFrequency::YEARLY)
        ->and(CompanyNumbering::forCompany($this->company->id)->orders_restart_yearly)->toBeFalse()
        ->and(CompanyNumbering::forCompany($this->other->id)->orders_restart_yearly)->toBeTrue();

    expect($orders->consumeNumber(CarbonImmutable::parse('2026-12-30')))->toBe('SO-260001')
        ->and($orders->consumeNumber(CarbonImmutable::parse('2027-01-04')))->toBe('SO-270002');

    // And back to restarting: the next number is kept, the year restarts.
    expect(app(CompanyNumberingChoice::class)->choose($this->company->id, true))->toBe(1)
        ->and($orders->refresh()->reset_frequency)->toBe(SequenceResetFrequency::YEARLY);
});

it('gives a company that keeps counting its own counter instead of the shared one, without starting it from an existing number\'s digits', function () {
    choiceSignIn(choiceUser($this->company, ['update_support_sequence']), $this->company);
    app(CompanyNumberingChoice::class)->choose($this->company->id, false);

    $year = now()->format('y');

    // The counter shared by every company without its own, as production
    // has for sales and purchase orders.
    $shared = CompanyHelper::asNobody(fn (): Sequence => Sequence::query()->create([
        'code'                    => 'test.counter',
        'name'                    => 'Test counter',
        ...SequenceService::modernFormat('TST', followsCompanyRestart: true),
        'follows_company_restart' => true,
        'next_number'             => 900,
        'company_id'              => null,
    ]));

    // A document already numbered this year (a sequence row stands in for it).
    CompanyHelper::asNobody(fn () => Sequence::query()->create([
        'scope_type' => 'test-document',
        'scope_id'   => 1,
        'name'       => "TST-{$year}0412",
        'company_id' => $this->company->id,
    ]));

    $number = SequenceService::next('test.counter', $this->company->id, [
        'name'         => 'Test counter',
        ...SequenceService::modernFormat('TST', followsCompanyRestart: true),
        'initial_from' => Sequence::query()->where('scope_type', 'test-document'),
    ]);

    $sequence = Sequence::withoutGlobalScopes()->where('code', 'test.counter')->where('company_id', $this->company->id)->firstOrFail();

    // Not TST-26260413: the digits of TST-260412 are the year and the counter.
    expect($number)->toBe("TST-{$year}0413")
        ->and($sequence->reset_frequency)->toBe(SequenceResetFrequency::NEVER)
        ->and($sequence->follows_company_restart)->toBeTrue()
        // The shared counter, which other companies still use, is untouched.
        ->and($shared->refresh()->next_number)->toBe(900)
        ->and($shared->reset_frequency)->toBe(SequenceResetFrequency::YEARLY);

    // A company that restarts (the default) keeps using the shared counter.
    expect(SequenceService::next('test.counter', $this->other->id, [
        'name' => 'Test counter',
        ...SequenceService::modernFormat('TST', followsCompanyRestart: true),
    ]))->toBe("TST-{$year}0900");
});

it('refuses the choice to a user without numbering rights or for another company', function () {
    choiceSequence($this->other);

    choiceSignIn(choiceUser($this->company, ['view_any_support_sequence']), $this->company);

    expect(fn () => app(CompanyNumberingChoice::class)->choose($this->company->id, false))
        ->toThrow(AuthorizationException::class);

    choiceSignIn(choiceUser($this->company, ['update_support_sequence']), $this->company);

    expect(fn () => app(CompanyNumberingChoice::class)->choose($this->other->id, false))
        ->toThrow(AuthorizationException::class)
        ->and(CompanyNumbering::forCompany($this->other->id)->orders_restart_yearly)->toBeTrue()
        ->and(DB::table('support_company_numbering')->where('company_id', $this->other->id)->exists())->toBeFalse();
});

it('offers the choice on the numbering page only to those who may make it', function () {
    $orders = choiceSequence($this->company);

    choiceSignIn(choiceUser($this->company, ['view_any_support_sequence']), $this->company);

    Livewire::test(ManageSequences::class)->assertActionHidden('chooseOrderRestart');

    choiceSignIn(choiceUser($this->company, ['view_any_support_sequence', 'view_support_sequence', 'update_support_sequence']), $this->company);

    Livewire::test(ManageSequences::class)
        ->assertActionVisible('chooseOrderRestart')
        ->mountAction('chooseOrderRestart')
        ->assertActionDataSet(['orders_restart_yearly' => 'restart']);

    Livewire::test(ManageSequences::class)
        ->callAction(TestAction::make('chooseOrderRestart'), ['orders_restart_yearly' => 'continue'])
        ->assertHasNoActionErrors();

    expect($orders->refresh()->reset_frequency)->toBe(SequenceResetFrequency::NEVER);
});

it('marks a company skipped while read-only and converts it once it can be written, in its chosen restart', function () {
    $readOnly = $this->other;

    $open = choiceSequence($this->company, ['prefix' => 'SO-', 'padding' => 5, 'reset_frequency' => SequenceResetFrequency::NEVER, 'next_number' => 13]);
    $locked = choiceSequence($readOnly, ['prefix' => 'SO-', 'padding' => 5, 'reset_frequency' => SequenceResetFrequency::NEVER, 'next_number' => 13]);

    // The read-only company had chosen to keep counting.
    CompanyHelper::asNobody(fn () => CompanyNumbering::query()->create(['company_id' => $readOnly->id, 'orders_restart_yearly' => false]));

    // What platform billing's read-only guard does to a write with no user.
    $refusing = true;
    Sequence::updating(function (Sequence $sequence) use (&$refusing, $readOnly): void {
        if ($refusing && (int) $sequence->company_id === $readOnly->id) {
            throw ValidationException::withMessages(['company_id' => 'This company is read-only.']);
        }
    });

    $result = CompanyHelper::asNobody(fn () => app(SequenceFormatUpgrade::class)->run());

    expect($result['skipped_companies'])->toContain($readOnly->id)
        ->and($open->refresh()->prefix)->toBe('SO-%(y)')
        ->and($locked->refresh()->prefix)->toBe('SO-')
        ->and(DB::table('support_company_numbering')->where('company_id', $readOnly->id)->value('layout_upgrade_pending'))->toBeTrue()
        ->and(DB::table('support_company_numbering')->where('company_id', $this->company->id)->value('layout_upgrade_pending'))->toBeNull();

    // Still read-only at the next run: left pending, never forced.
    $stillLocked = CompanyHelper::asNobody(fn () => app(SequenceFormatUpgrade::class)->finishPending());

    expect($stillLocked['still_read_only'])->toBe([$readOnly->id])
        ->and($locked->refresh()->prefix)->toBe('SO-');

    $refusing = false;

    $this->artisan('sequences:finish-layout-upgrade')->assertSuccessful();

    expect($locked->refresh()->prefix)->toBe('SO-%(y)')
        ->and($locked->reset_frequency)->toBe(SequenceResetFrequency::NEVER)
        ->and($locked->next_number)->toBe(13)
        ->and(DB::table('support_company_numbering')->where('company_id', $readOnly->id)->value('layout_upgrade_pending'))->toBeFalse()
        ->and(CompanyNumbering::forCompany($readOnly->id)->orders_restart_yearly)->toBeFalse();

    // A company that put a sequence back to its old layout afterwards is
    // not converted again: it is no longer pending.
    CompanyHelper::asNobody(fn () => $locked->update(['prefix' => 'SO-', 'padding' => 5]));

    expect(CompanyHelper::asNobody(fn () => app(SequenceFormatUpgrade::class)->finishPending())['converted'])->toBe(0)
        ->and($locked->refresh()->prefix)->toBe('SO-');
});
