<?php

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Clusters\Settings\Pages\Integrations;
use Systems365\Support\Models\PlatformIntegration;
use Systems365\Support\Services\PlatformIntegrations;

require_once __DIR__.'/../../Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

/**
 * Settings › Integrations (owner, 2026-12-16): DEKA-wide service keys,
 * managed only by an active Super Admin and stored encrypted.
 */
beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();
    FilamentHelper::bootAdminPanel();

    $this->superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
});

it('opens the integrations page for a Super Admin only', function () {
    $this->actingAs($this->superAdmin);

    expect(Integrations::canAccess())->toBeTrue();

    $this->get(Integrations::getUrl())->assertOk();

    // A role that holds every permission is still not enough: the keys
    // serve every client company.
    FilamentHelper::actingAs(['view_any_support_company', 'page_support_manage_branding']);

    expect(Integrations::canAccess())->toBeFalse();
});

it('stores a key encrypted, hides it, and reads it back only through the service', function () {
    PlatformIntegrations::save('example', ['api_key' => 'Synthetic-key-123'], ['mode' => 'drive'], $this->superAdmin);

    $row = PlatformIntegration::query()->where('name', 'example')->firstOrFail();
    $raw = (string) DB::table('support_platform_integrations')->where('name', 'example')->value('secrets');

    expect($raw)->not->toContain('Synthetic-key-123')
        ->and($row->toArray())->not->toHaveKey('secrets')
        ->and($row->tested_at)->not->toBeNull()
        ->and($row->updated_by_id)->toBe($this->superAdmin->id)
        ->and(PlatformIntegrations::secret('example', 'api_key'))->toBe('Synthetic-key-123')
        ->and(PlatformIntegrations::secret('example', 'missing'))->toBeNull()
        ->and(PlatformIntegrations::secret('unknown', 'api_key'))->toBeNull();
});

it('reads a key that no longer decrypts as none', function () {
    PlatformIntegrations::save('example', ['api_key' => 'Synthetic-key-123'], [], $this->superAdmin);

    DB::table('support_platform_integrations')->where('name', 'example')
        ->update(['secrets' => 'not-a-valid-payload']);

    expect(PlatformIntegrations::secret('example', 'api_key'))->toBeNull();

    // Sanity: a payload from another key does not decrypt either.
    expect(fn () => Crypt::decryptString('not-a-valid-payload'))->toThrow(Exception::class);
});

it('refuses anyone but an active Super Admin, in the service as well as the page', function () {
    $clerk = FilamentHelper::actingAs(['view_any_support_company']);

    expect(fn () => PlatformIntegrations::save('example', ['api_key' => 'x'], [], $clerk))
        ->toThrow(ValidationException::class, __('support::filament/clusters/integrations.errors.not-allowed'))
        ->and(fn () => PlatformIntegrations::forget('example', $clerk))
        ->toThrow(ValidationException::class)
        ->and(fn () => PlatformIntegrations::save('example', ['api_key' => 'x'], [], null))
        ->toThrow(ValidationException::class);

    $this->superAdmin->forceFill(['is_active' => false]);

    expect(PlatformIntegrations::mayManage($this->superAdmin))->toBeFalse()
        ->and(PlatformIntegration::query()->where('name', 'example')->exists())->toBeFalse();
});
