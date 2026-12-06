<?php

namespace Systems365\Support\Services;

use Closure;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanyMailServer;
use Throwable;

/**
 * D16 (user, 2026-11-11, built 2026-11-30): a company may send all its mail
 * through its own server. One rule, one place: every sender asks this class
 * for the mailer and the From address, by the **record's** company, never
 * the acting user's.
 *
 * - No server, or an inactive one: the application's mailer and
 *   `mail.from.address`, exactly as before.
 * - A company's server that fails is never replaced by the application's
 *   (user, 2026-11-11): the failure is recorded as a safe code, reported
 *   without secrets, and the message stays failed.
 * - Only an active Super Admin sets, tests or switches it off.
 */
class CompanyMailer
{
    public const LANG = 'support::filament/company-mail-server';

    /** Mail over SMTP only; a test connection must not take minutes. */
    public const TIMEOUT_SECONDS = 15;

    public static function server(?int $companyId): ?CompanyMailServer
    {
        if (! $companyId) {
            return null;
        }

        return CompanyMailServer::query()->where('company_id', $companyId)->where('is_active', true)->first();
    }

    public static function for(?int $companyId): Mailer
    {
        $server = static::server($companyId);

        if (! $server) {
            return Mail::mailer();
        }

        $mailer = static::build($server->only(['host', 'port', 'encryption', 'username']) + ['password' => $server->password]);
        // A message that names no sender leaves as the company's address,
        // the only one its relay may send as.
        $mailer->alwaysFrom($server->from_address, $server->from_name);

        return $mailer;
    }

    /** The envelope From: the company's own address only on its own server. */
    public static function fromAddress(?int $companyId): string
    {
        return static::server($companyId)?->from_address ?? (string) config('mail.from.address');
    }

    /**
     * Send through the company's mailer. A failure on the company's own
     * server is recorded and rethrown without its message (transport errors
     * can quote the server); the application's mailer fails as before.
     */
    public static function deliver(?int $companyId, Closure $send): mixed
    {
        $server = static::server($companyId);

        if (! $server) {
            return $send(Mail::mailer());
        }

        try {
            return $send(static::for($companyId));
        } catch (Throwable $exception) {
            $server->forceFill(['last_failed_at' => now(), 'last_failure' => 'delivery-failed:'.class_basename($exception)])->save();
            $failure = new RuntimeException("Company {$server->company_id} mail server refused the message (".class_basename($exception).').');
            report($failure);

            throw $failure;
        }
    }

    public static function mayManage(mixed $actor): bool
    {
        return is_object($actor) && method_exists($actor, 'isSuperAdmin')
            && ($actor->is_active ?? false) && ! (method_exists($actor, 'trashed') && $actor->trashed())
            && $actor->isSuperAdmin();
    }

    /**
     * Send a test message to the Super Admin with these settings, and save
     * them, active, only when it went through. A failed test saves nothing
     * (only the failure time on an existing row), so mail keeps leaving
     * exactly as before. A blank password keeps the stored one.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveAndTest(mixed $actor, Company $company, array $data): CompanyMailServer
    {
        if (! static::mayManage($actor)) {
            throw ValidationException::withMessages(['host' => __(self::LANG.'.denied')]);
        }

        $data = Validator::make($data, [
            'host'         => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'port'         => ['required', 'integer', Rule::in([25, 465, 587, 2525])],
            'encryption'   => ['nullable', Rule::in(['tls', 'ssl'])],
            'username'     => ['nullable', 'string', 'max:255'],
            'password'     => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name'    => ['nullable', 'string', 'max:255'],
        ])->validate();

        // The test opens a connection from our servers: never to this
        // network or a private one, whoever asks (server-side request forgery).
        if (! static::isPublicHost($data['host'])) {
            throw ValidationException::withMessages(['host' => __(self::LANG.'.host-not-public')]);
        }

        $server = CompanyMailServer::query()->firstOrNew(['company_id' => $company->getKey()]);
        $password = filled($data['password'] ?? null) ? $data['password'] : $server->password;

        $server->forceFill([
            'company_id'   => $company->getKey(),
            'host'         => $data['host'],
            'port'         => (int) $data['port'],
            'encryption'   => $data['encryption'] ?? null,
            'username'     => $data['username'] ?? null,
            'password'     => $password,
            'from_address' => $data['from_address'],
            'from_name'    => $data['from_name'] ?? null,
            'updated_by'   => $actor->getKey(),
        ]);

        try {
            static::build($server->only(['host', 'port', 'encryption', 'username']) + ['password' => $password])
                ->raw(__(self::LANG.'.test-body', ['company' => $company->name]), function ($message) use ($actor, $data, $company): void {
                    $message->to($actor->email)
                        ->from($data['from_address'], $data['from_name'] ?: $company->name)
                        ->subject(__(self::LANG.'.test-subject', ['company' => $company->name]));
                });
        } catch (Throwable $exception) {
            // Nothing is saved from a failed test: a working server stays
            // exactly as it was, and a new one is not created.
            if ($server->exists) {
                CompanyMailServer::query()->whereKey($server->getKey())
                    ->update(['last_failed_at' => now(), 'last_failure' => 'test-failed:'.class_basename($exception)]);
            }

            throw ValidationException::withMessages(['host' => __(self::LANG.'.test-failed')]);
        }

        $server->forceFill(['is_active' => true, 'verified_at' => now(), 'last_failed_at' => null, 'last_failure' => null])->save();

        return $server;
    }

    public function turnOff(mixed $actor, Company $company): void
    {
        if (! static::mayManage($actor)) {
            throw ValidationException::withMessages(['host' => __(self::LANG.'.denied')]);
        }

        CompanyMailServer::query()->where('company_id', $company->getKey())
            ->update(['is_active' => false, 'updated_by' => $actor->getKey(), 'updated_at' => now()]);
    }

    public static function isPublicHost(string $host): bool
    {
        if (in_array(strtolower($host), ['localhost', 'localhost.localdomain'], true)) {
            return false;
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($addresses === []) {
            return false;
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array{host: string, port: int, encryption: ?string, username: ?string, password: ?string}  $settings
     */
    protected static function build(array $settings): Mailer
    {
        return Mail::build([
            'transport' => 'smtp',
            'scheme'    => $settings['encryption'] === 'ssl' || (int) $settings['port'] === 465 ? 'smtps' : 'smtp',
            'host'      => $settings['host'],
            'port'      => (int) $settings['port'],
            'username'  => $settings['username'],
            'password'  => $settings['password'],
            'timeout'   => self::TIMEOUT_SECONDS,
        ]);
    }
}
