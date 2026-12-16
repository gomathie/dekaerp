<?php

namespace Systems365\Support\Filament\Clusters\Settings\Support;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanyMailServer;
use Systems365\Support\Models\CompanySmsProvider;

/**
 * Every outside service a client company has connected, listed on
 * Settings › Integrations so none is forgotten (owner, 2026-12-16: "keep a
 * record of them in the integrations section in the superadmin"). Read-only:
 * each row says where the connection is changed; nothing is changed here.
 *
 * Support lists its own email server and SMS provider. Every other module
 * adds its rows through register(), so support never names a module. A row
 * carries a status and a time only, never a key, password, token or a
 * platform's own error text: the page shows every client company at once.
 *
 * @phpstan-type IntegrationRow array{company_id: int, service: string, service_label: string, provider: ?string, set_where: string, status: string, checked_at: ?CarbonInterface}
 */
final class CompanyIntegrations
{
    public const WORKING = 'working';

    public const FAILING = 'failing';

    public const WAITING = 'waiting';

    public const OFF = 'off';

    public const STATUSES = [self::FAILING, self::WAITING, self::WORKING, self::OFF];

    /**
     * Keyed by source, so a second boot of a provider replaces its source
     * instead of listing its rows twice (packageBooted() can run again).
     *
     * @var array<string, Closure(): iterable<IntegrationRow>>
     */
    private static array $sources = [];

    /**
     * @param  Closure(): iterable<IntegrationRow>  $rows
     */
    public static function register(string $source, Closure $rows): void
    {
        self::$sources[$source] = $rows;
    }

    /**
     * Rows of live companies only, with the company name added, failing
     * first. A source that throws is reported and skipped, so one broken
     * module cannot take the page down.
     *
     * @return Collection<string, IntegrationRow&array{company: string}>
     */
    public static function rows(): Collection
    {
        $rows = collect(self::supportRows());

        foreach (self::$sources as $source => $resolve) {
            try {
                $rows = $rows->merge(collect($resolve())->values());
            } catch (\Throwable $exception) {
                report(new \RuntimeException("Company integrations source [{$source}] failed (".class_basename($exception).').'));
            }
        }

        // Read past the scopes: the page is Super Admin only and lists every
        // client. Soft-deleted companies are left out.
        $names = Company::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereIn('id', $rows->pluck('company_id')->unique()->all())
            ->pluck('name', 'id');

        $order = array_flip(self::STATUSES);

        return $rows
            ->filter(fn (array $row): bool => $names->has($row['company_id']))
            ->map(fn (array $row): array => $row + ['company' => (string) $names[$row['company_id']]])
            ->sortBy([
                fn (array $a, array $b): int => $order[$a['status']] <=> $order[$b['status']],
                fn (array $a, array $b): int => strcasecmp($a['company'], $b['company']),
                fn (array $a, array $b): int => strcmp($a['service'], $b['service']),
            ])
            ->keyBy(fn (array $row): string => $row['service'].'-'.$row['company_id']);
    }

    /**
     * Failing when the last failure came after the last passed test; off
     * when switched off with no failure. Shared by every source that keeps
     * those two times.
     */
    public static function statusFrom(bool $isActive, ?CarbonInterface $verifiedAt, ?CarbonInterface $lastFailedAt): string
    {
        if ($lastFailedAt !== null && ($verifiedAt === null || $lastFailedAt->greaterThan($verifiedAt))) {
            return self::FAILING;
        }

        return $isActive ? self::WORKING : self::OFF;
    }

    /**
     * @return list<IntegrationRow>
     */
    private static function supportRows(): array
    {
        if (! Schema::hasTable('support_company_mail_servers')) {
            return [];
        }

        $setWhere = __('support::filament/clusters/integrations.companies.company-page');
        $rows = [];

        foreach (CompanyMailServer::query()->get() as $server) {
            $rows[] = [
                'company_id'    => (int) $server->company_id,
                'service'       => 'email',
                'service_label' => __('support::filament/clusters/integrations.companies.services.email'),
                'provider'      => $server->host,
                'set_where'     => $setWhere,
                'status'        => self::statusFrom($server->is_active, $server->verified_at, $server->last_failed_at),
                'checked_at'    => self::latest($server->verified_at, $server->last_failed_at),
            ];
        }

        foreach (CompanySmsProvider::query()->get() as $provider) {
            $rows[] = [
                'company_id'    => (int) $provider->company_id,
                'service'       => 'sms',
                'service_label' => __('support::filament/clusters/integrations.companies.services.sms'),
                'provider'      => __('support::filament/company-mail-server.sms.providers.'.$provider->provider),
                'set_where'     => $setWhere,
                'status'        => self::statusFrom($provider->is_active, $provider->verified_at, $provider->last_failed_at),
                'checked_at'    => self::latest($provider->verified_at, $provider->last_failed_at),
            ];
        }

        return $rows;
    }

    public static function latest(?CarbonInterface ...$times): ?CarbonInterface
    {
        $times = array_filter($times);

        return $times === [] ? null : max($times);
    }
}
