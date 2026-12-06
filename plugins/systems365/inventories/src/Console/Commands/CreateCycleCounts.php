<?php

namespace Systems365\Inventory\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Systems365\Inventory\Services\StockCounts;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Models\Company;
use Throwable;

#[Signature('inventories:cycle-counts')]
#[Description('Create the stock counts due by ABC class (I5) for every company with Inventory.')]
class CreateCycleCounts extends Command
{
    public function handle(StockCounts $counts): int
    {
        // An uninstalled module has no count tables.
        if (! Schema::hasTable('inventories_stock_counts')) {
            return self::SUCCESS;
        }

        $companies = Company::query()->withoutGlobalScopes()->pluck('id');

        foreach ($companies as $companyId) {
            if (! PluginEntitlement::enabledForCompany('inventories', (int) $companyId)) {
                continue;
            }

            // One company's failure must not stop the others; it is
            // reported without client data.
            try {
                $made = $counts->createCycleCounts((int) $companyId);
                $this->line("Company {$companyId}: {$made->count()} cycle count(s).");
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return self::SUCCESS;
    }
}
