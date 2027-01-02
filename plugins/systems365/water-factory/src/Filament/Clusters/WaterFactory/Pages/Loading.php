<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Models\Operation;
use Systems365\Logistics\Enums\StopType;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\StopLoading;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Support\TruckDeliveries;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Load deliveries onto a trip. canAccess() replaces HasPageShield's, so
 * the page permission is checked explicitly. Loading goes through
 * StopLoading, which refuses held lots.
 */
class Loading extends Page implements HasForms
{
    use ChecksPagePermission;
    use HasPageShield;
    use InteractsWithForms;

    public ?array $data = [];

    protected static ?string $cluster = WaterFactory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'loading';

    protected string $view = 'water-factory::filament.clusters.water-factory.pages.loading';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/pages/loading';

    public static function canAccess(): bool
    {
        // Truck loading and closeout run on Logistics trips: only for a
        // company that delivers with its own trucks (TruckDeliveries).
        return WaterFactoryAccess::enabledForCurrent()
            && TruckDeliveries::usedBy((int) current_company_id())
            && static::hasPagePermission();
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_water_factory_loading';
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    public function mount(): void
    {
        $this->form->fill([
            'submission_key' => (string) str()->uuid(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $companyId = app(CompanyContext::class)->currentId();

        return $schema
            ->statePath('data')
            ->components([
                Select::make('trip_id')
                    ->label(__(static::$lang.'.fields.trip'))
                    ->options(fn (): array => Trip::query()->where('company_id', $companyId)->pluck('name', 'id')->all())
                    ->required()
                    ->live(),
                Select::make('stop_id')
                    ->label(__(static::$lang.'.fields.stop'))
                    ->options(function () use ($companyId): array {
                        $tripId = $this->data['trip_id'] ?? null;

                        return Stop::query()
                            ->where('company_id', $companyId)
                            ->where('type', StopType::DELIVERY)
                            ->when($tripId, fn ($query) => $query->where(function ($inner) use ($tripId): void {
                                $inner->where('trip_id', $tripId)->orWhereNull('trip_id');
                            }))
                            ->pluck('contact_name', 'id')
                            ->all();
                    })
                    ->required(),
                Select::make('operation_id')
                    ->label(__(static::$lang.'.fields.delivery'))
                    ->options(fn (): array => Operation::query()
                        ->where('company_id', $companyId)
                        ->whereNotIn('state', [OperationState::DONE, OperationState::CANCELED])
                        ->pluck('name', 'id')
                        ->all())
                    ->required(),
                TextInput::make('submission_key')
                    ->label(__(static::$lang.'.fields.key'))
                    ->required(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('load')
                ->label(__(static::$lang.'.actions.load'))
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);

                    $data = $this->form->getState();
                    $trip = Trip::query()->where('company_id', app(CompanyContext::class)->currentId())->findOrFail($data['trip_id']);

                    try {
                        app(StopLoading::class)->load($trip, [[
                            'stop_id'      => (int) $data['stop_id'],
                            'operation_id' => (int) $data['operation_id'],
                        ]], (string) $data['submission_key']);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                        return;
                    }

                    Notification::make()->success()->title(__(static::$lang.'.notifications.loaded'))->send();
                }),
        ];
    }
}
