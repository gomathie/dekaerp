<?php

namespace Systems365\Fleet\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Jobs\SyncTelematics;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\TelematicsRun;
use Systems365\Fleet\Services\TelematicsPositions;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Support\Models\Scopes\CompanyScope;

/**
 * Queues one GPS sync per company with Fleet on and a GPS platform set up
 * (Fleet plan T5, TQ6): vehicles once a day, positions every 15 minutes. The
 * daily run also prunes positions past their retention.
 */
class TelematicsSync extends Command
{
    protected $signature = 'fleet:telematics-sync {--positions : Sync last positions instead of the vehicle list}';

    protected $description = 'Queue the GPS sync of every company that has a GPS platform set up';

    /**
     * @return Builder<CompanySetting>
     */
    public static function connectedCompanies(): Builder
    {
        return CompanySetting::withoutGlobalScope(CompanyScope::class)
            ->whereNotNull('telematics_provider')
            ->where('is_enabled', true);
    }

    public function handle(TelematicsPositions $positions): int
    {
        $kind = $this->option('positions') ? TelematicsRun::KIND_POSITIONS : TelematicsRun::KIND_FLEET;
        $queued = 0;

        $settings = static::connectedCompanies()->get();

        foreach ($settings as $setting) {
            if ($setting->hasTelematics() && FleetAccess::enabledFor((int) $setting->company_id)) {
                SyncTelematics::dispatch((int) $setting->company_id, $kind);
                $queued++;
            }
        }

        $pruned = $kind === TelematicsRun::KIND_FLEET ? $positions->prune() : 0;

        $this->info("Queued: {$queued}. Positions pruned: {$pruned}.");

        return self::SUCCESS;
    }
}
