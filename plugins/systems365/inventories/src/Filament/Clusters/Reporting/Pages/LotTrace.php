<?php

namespace Systems365\Inventory\Filament\Clusters\Reporting\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Systems365\Inventory\Filament\Clusters\Reporting;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Services\LotTrace as LotTraceService;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;

/**
 * Backward and forward lot trace (plan 13 WF-6). Reads go through LotTrace,
 * which stays inside the lot's own company.
 */
class LotTrace extends Page implements HasForms
{
    use ChecksPagePermission;
    use HasPageShield;
    use InteractsWithForms;

    public ?array $data = [];

    protected static ?string $cluster = Reporting::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'lot-trace';

    protected string $view = 'inventories::filament.clusters.reporting.pages.lot-trace';

    public ?int $lotId = null;

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('inventories') && static::hasPagePermission();
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_inventory_lot_trace';
    }

    public static function getNavigationLabel(): string
    {
        return __('inventories::filament/clusters/reporting/lot-trace.navigation.title');
    }

    public function getTitle(): string
    {
        return __('inventories::filament/clusters/reporting/lot-trace.title');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('lotId')
                    ->label(__('inventories::filament/clusters/reporting/lot-trace.lot'))
                    ->options(fn (): array => Lot::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn ($state) => $this->lotId = $state ? (int) $state : null),
            ]);
    }

    /**
     * @return array{backward: Collection<int, array<string, mixed>>, forward: Collection<int, array<string, mixed>>}|null
     */
    public function trace(): ?array
    {
        if (! $this->lotId) {
            return null;
        }

        $lot = Lot::query()->find($this->lotId);

        if (! $lot) {
            return null;
        }

        return app(LotTraceService::class)->forLot($lot);
    }
}
