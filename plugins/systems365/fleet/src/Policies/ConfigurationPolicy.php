<?php

namespace Systems365\Fleet\Policies;

use Illuminate\Database\Eloquent\Model;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;

/**
 * Fleet configuration (vehicle types) is set up before a company switches
 * Fleet on, so it needs the company's grant but not the switch (the U136 rule,
 * carried over from Logistics).
 *
 * Rows with no company are shared by every company: only users who see all
 * companies may change them.
 */
abstract class ConfigurationPolicy extends FleetPolicy
{
    protected function canList(): bool
    {
        return PluginEntitlement::enabledForCurrent(FleetAccess::PLUGIN);
    }

    protected function canCreate(): bool
    {
        return PluginEntitlement::enabledForCurrent(FleetAccess::PLUGIN);
    }

    protected function writable(Model $record): bool
    {
        $context = app(CompanyContext::class);

        if ($record->company_id === null) {
            return $context->seesAllCompanies();
        }

        return PluginEntitlement::enabledForCompany(FleetAccess::PLUGIN, (int) $record->company_id)
            && in_array((int) $record->company_id, array_map('intval', $context->allowedIds()), true);
    }

    public function reorder(User $user): bool
    {
        return $this->allows($user, 'reorder');
    }
}
