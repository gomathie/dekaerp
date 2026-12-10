<?php

namespace Systems365\Logistics\Policies;

use Illuminate\Database\Eloquent\Model;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;

/**
 * Configuration (service, vehicle and package types, expense categories) is set
 * up before a company switches Logistics on, so it doesn't depend on the switch.
 *
 * Rows with no company are shared by every company: only users who see all
 * companies may change them. A company's own rows can be changed by users
 * allowed in that company.
 *
 * It does depend on the company's Logistics grant (company_plugin), which is
 * not the switch: without it, a company whose plan has no Logistics still saw
 * Logistics → Configuration in its menu and could create service types
 * (investor demo dry run, 2026-12-10, U136).
 */
abstract class ConfigurationPolicy extends LogisticsPolicy
{
    protected function canList(): bool
    {
        return PluginEntitlement::enabledForCurrent('logistics');
    }

    protected function canCreate(): bool
    {
        return PluginEntitlement::enabledForCurrent('logistics');
    }

    protected function writable(Model $record): bool
    {
        $context = app(CompanyContext::class);

        if ($record->company_id === null) {
            return $context->seesAllCompanies();
        }

        return PluginEntitlement::enabledForCompany('logistics', (int) $record->company_id)
            && in_array((int) $record->company_id, array_map('intval', $context->allowedIds()), true);
    }

    public function reorder(User $user): bool
    {
        return $this->allows($user, 'reorder');
    }
}
