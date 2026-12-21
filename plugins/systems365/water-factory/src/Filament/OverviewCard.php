<?php

namespace Systems365\WaterFactory\Filament;

use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Models\Lot;
use Systems365\WaterFactory\Enums\CloseoutState;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\FactoryReports;
use Systems365\WaterFactory\Models\Closeout;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

class OverviewCard
{
    public static function visible(): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && FactoryReports::canAccess();
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $lang = 'water-factory::filament/overview-card';

        return [
            'label' => __($lang.'.label'),
            'url'   => FactoryReports::getUrl(),
            'items' => [
                ['label' => __($lang.'.bags-today'), 'value' => (string) Shift::query()->where('state', ShiftState::SUBMITTED)->whereDate('produced_on', now()->toDateString())->sum('good_bags')],
                ['label' => __($lang.'.held-lots'), 'value' => (string) Lot::query()->where('quality_state', LotQualityState::HELD)->count()],
                ['label' => __($lang.'.open-closeouts'), 'value' => (string) Closeout::query()->where('state', CloseoutState::OPEN)->count()],
                // Plan 13 §6.4 Route B step 3: loads still waiting for their invoice.
                ['label' => __($lang.'.loads-waiting'), 'value' => (string) GateLoad::query()->where('invoice_state', 'waiting')->count()],
            ],
        ];
    }
}
