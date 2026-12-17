<?php

use Livewire\Livewire;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Clusters\Settings\Pages\Integrations;
use Systems365\Support\Filament\Clusters\Settings\Support\CompanyIntegrations;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanyMailServer;
use Systems365\Support\Models\CompanySmsProvider;

require_once __DIR__.'/../../Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

/**
 * Settings › Integrations, company connections (owner, 2026-12-16: keep a
 * record of every client's outside services so none is forgotten). A
 * read-only list for the Super Admin: status and time, never a secret.
 */
beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();
    FilamentHelper::bootAdminPanel();

    $this->superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
});

afterEach(function () {
    // The registry is static: leave the test sources empty for later tests.
    CompanyIntegrations::register('test.source', fn (): array => []);
    CompanyIntegrations::register('test.broken', fn (): array => []);
});

function integrationsMailServer(Company $company, array $values): CompanyMailServer
{
    $server = (new CompanyMailServer)->forceFill($values + [
        'company_id'   => $company->id,
        'host'         => 'smtp.example.test',
        'port'         => 587,
        'from_address' => 'billing@example.test',
        'password'     => 'Synthetic-pass-1',
    ]);
    $server->save();

    return $server;
}

it('lists each company\'s email server and SMS provider, failing first, and never their secrets', function () {
    $failing = Company::factory()->create(['name' => 'Alpha Failing Co']);
    $working = Company::factory()->create(['name' => 'Beta Working Co']);
    $deleted = Company::factory()->create(['name' => 'Gamma Deleted Co']);

    integrationsMailServer($failing, ['is_active' => true, 'verified_at' => now()->subDays(2), 'last_failed_at' => now()->subHour(), 'last_failure' => 'delivery-failed:TransportException']);
    integrationsMailServer($deleted, ['is_active' => true, 'verified_at' => now()]);

    (new CompanySmsProvider)->forceFill([
        'company_id'  => $working->id,
        'provider'    => 'twilio',
        'options'     => ['account_sid' => 'AC-synthetic', 'auth_token' => 'Synthetic-token-2'],
        'is_active'   => true,
        'verified_at' => now()->subDay(),
    ])->save();

    $deleted->delete();

    $rows = CompanyIntegrations::rows()->values();

    expect($rows->pluck('company')->all())->toBe(['Alpha Failing Co', 'Beta Working Co'])
        ->and($rows[0])->toMatchArray(['service' => 'email', 'provider' => 'smtp.example.test', 'status' => CompanyIntegrations::FAILING])
        ->and($rows[1])->toMatchArray(['service' => 'sms', 'provider' => 'Twilio', 'status' => CompanyIntegrations::WORKING])
        ->and(json_encode($rows))->not->toContain('Synthetic-pass-1')
        ->not->toContain('Synthetic-token-2')
        ->not->toContain('TransportException');

    $this->actingAs($this->superAdmin);

    Livewire::test(Integrations::class)
        ->assertSee('Alpha Failing Co')
        ->assertSee('Beta Working Co')
        ->assertDontSee('Gamma Deleted Co')
        ->assertDontSee('Synthetic-pass-1')
        ->assertDontSee('Synthetic-token-2')
        // One section per service, named for it, with the companies using
        // it; the service with a failing company comes first.
        ->assertSeeInOrder(['Email server', '1 company', 'Alpha Failing Co', 'SMS', '1 company', 'Beta Working Co']);
});

it('takes rows from each module, once per source, and keeps the list up when one source fails', function () {
    $company = Company::factory()->create(['name' => 'Delta Module Co']);

    $row = [
        'company_id'    => $company->id,
        'service'       => 'example',
        'service_label' => 'Example service',
        'provider'      => 'Example provider',
        'set_where'     => 'Example › Settings',
        'status'        => CompanyIntegrations::WAITING,
        'checked_at'    => null,
    ];

    // A second boot registers the same source again: it replaces, never doubles.
    CompanyIntegrations::register('test.source', fn (): array => [$row]);
    CompanyIntegrations::register('test.source', fn (): array => [$row]);
    CompanyIntegrations::register('test.broken', fn (): array => throw new RuntimeException('boom'));

    expect(CompanyIntegrations::rows()->where('company', 'Delta Module Co')->values()->all())
        ->toHaveCount(1)
        ->and(CompanyIntegrations::rows()->get('example-'.$company->id))
        ->toMatchArray(['provider' => 'Example provider', 'status' => CompanyIntegrations::WAITING]);
});

it('judges a connection failing only when its last failure came after its last passed test', function () {
    expect(CompanyIntegrations::statusFrom(true, now(), now()->subHour()))->toBe(CompanyIntegrations::WORKING)
        ->and(CompanyIntegrations::statusFrom(true, now()->subHour(), now()))->toBe(CompanyIntegrations::FAILING)
        ->and(CompanyIntegrations::statusFrom(false, null, now()))->toBe(CompanyIntegrations::FAILING)
        ->and(CompanyIntegrations::statusFrom(false, now(), null))->toBe(CompanyIntegrations::OFF);
});
