<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanyMailServer;
use Systems365\Support\Services\CompanyMailer;

require_once __DIR__.'/../../Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

/**
 * D16 (user 2026-11-11, built 2026-11-30): a company may send all its mail
 * through its own server. Only a Super Admin sets it; the record's company
 * decides; a failure on the company's server never falls back to DEKA's.
 * No test opens a network connection: failures are raised by the closure.
 */
beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();
    Mail::fake();

    $this->company = Company::factory()->create(['is_active' => true]);
    $this->superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
});

function activeMailServer(Company $company, array $overrides = []): CompanyMailServer
{
    $server = new CompanyMailServer;
    $server->forceFill([
        'company_id'   => $company->getKey(),
        'is_active'    => true,
        'host'         => 'smtp.example.com',
        'port'         => 587,
        'encryption'   => 'tls',
        'username'     => 'mailer',
        'password'     => 'Synthetic-secret-123',
        'from_address' => 'billing@client.example.com',
        'from_name'    => 'Client billing',
        'verified_at'  => now(),
        ...$overrides,
    ])->save();

    return $server;
}

it('keeps the application mailer and From address for a company without its own server', function () {
    expect(CompanyMailer::server($this->company->id))->toBeNull()
        ->and(CompanyMailer::fromAddress($this->company->id))->toBe(config('mail.from.address'))
        ->and(CompanyMailer::fromAddress(null))->toBe(config('mail.from.address'))
        ->and(CompanyMailer::for($this->company->id))->toBe(Mail::mailer());

    activeMailServer($this->company, ['is_active' => false]);

    expect(CompanyMailer::fromAddress($this->company->id))->toBe(config('mail.from.address'));
});

it('sends a company\'s mail as its own address on its own server, chosen by that company only', function () {
    activeMailServer($this->company);
    $other = Company::factory()->create(['is_active' => true]);

    $mailer = CompanyMailer::for($this->company->id);
    $from = (new ReflectionProperty($mailer, 'from'))->getValue($mailer);

    expect(CompanyMailer::fromAddress($this->company->id))->toBe('billing@client.example.com')
        ->and($from['address'])->toBe('billing@client.example.com')
        ->and($mailer)->not->toBe(Mail::mailer())
        ->and(CompanyMailer::fromAddress($other->id))->toBe(config('mail.from.address'));
});

it('records a failure on the company\'s server and never falls back to the application mailer', function () {
    $server = activeMailServer($this->company);

    expect(fn () => CompanyMailer::deliver($this->company->id, function (): void {
        throw new RuntimeException('535 Authentication failed for mailer Synthetic-secret-123');
    }))->toThrow(RuntimeException::class, 'mail server refused the message');

    $server->refresh();

    expect($server->last_failed_at)->not->toBeNull()
        ->and($server->last_failure)->toBe('delivery-failed:RuntimeException')
        ->and($server->is_active)->toBeTrue();
    Mail::assertNothingSent();

    try {
        CompanyMailer::deliver($this->company->id, fn () => throw new RuntimeException('Synthetic-secret-123'));
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->not->toContain('Synthetic-secret-123');
    }
});

it('stores the password encrypted and never puts it into an array or the page', function () {
    $server = activeMailServer($this->company);
    $raw = DB::table('support_company_mail_servers')->where('id', $server->id)->value('password');

    expect($raw)->not->toContain('Synthetic-secret-123')
        ->and($server->refresh()->password)->toBe('Synthetic-secret-123')
        ->and($server->toArray())->not->toHaveKey('password');
});

it('lets only an active Super Admin set or switch off a company\'s server', function () {
    $clerk = FilamentHelper::actingAs(['view_any_support_company']);

    expect(CompanyMailer::mayManage($clerk))->toBeFalse()
        ->and(fn () => app(CompanyMailer::class)->saveAndTest($clerk, $this->company, ['host' => 'smtp.example.com', 'port' => 587, 'from_address' => 'a@example.com']))
        ->toThrow(ValidationException::class, __(CompanyMailer::LANG.'.denied'))
        ->and(fn () => app(CompanyMailer::class)->turnOff($clerk, $this->company))
        ->toThrow(ValidationException::class, __(CompanyMailer::LANG.'.denied'))
        ->and(CompanyMailer::mayManage($this->superAdmin))->toBeTrue()
        ->and(CompanyMailServer::query()->count())->toBe(0);
});

it('refuses a local or private server address before any connection', function (string $host) {
    Auth::guard('web')->login($this->superAdmin);

    expect(fn () => app(CompanyMailer::class)->saveAndTest($this->superAdmin, $this->company, [
        'host' => $host, 'port' => 587, 'encryption' => 'tls', 'from_address' => 'billing@client.example.com',
    ]))->toThrow(ValidationException::class, __(CompanyMailer::LANG.'.host-not-public'))
        ->and(CompanyMailServer::query()->count())->toBe(0);
})->with(['localhost', '127.0.0.1', '10.0.0.5', '192.168.1.20', '172.16.4.1', '169.254.169.254']);

it('switches a company back to the application mailer and keeps its settings', function () {
    activeMailServer($this->company);

    app(CompanyMailer::class)->turnOff($this->superAdmin, $this->company);

    expect(CompanyMailer::server($this->company->id))->toBeNull()
        ->and(CompanyMailServer::query()->where('company_id', $this->company->id)->value('host'))->toBe('smtp.example.com');
});

it('names the mail server dialog in every support locale', function () {
    foreach (['ar', 'en', 'es', 'fr', 'pt_BR', 'ru', 'sw'] as $locale) {
        foreach (['title', 'save-and-test', 'denied', 'host-not-public', 'test-failed', 'state.none', 'state.active'] as $key) {
            expect(Lang::hasForLocale(CompanyMailer::LANG.'.'.$key, $locale))->toBeTrue();
        }
    }
});
