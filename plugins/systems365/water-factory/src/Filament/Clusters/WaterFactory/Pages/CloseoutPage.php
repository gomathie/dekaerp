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
use Systems365\Account\Models\Move;
use Systems365\Logistics\Models\Trip;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Services\CloseoutService;
use Systems365\WaterFactory\Support\TruckDeliveries;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * End of trip: collections and the driver's cash. canAccess() replaces
 * HasPageShield's. CloseoutService repeats the company and permission checks.
 */
class CloseoutPage extends Page implements HasForms
{
    use ChecksPagePermission;
    use HasPageShield;
    use InteractsWithForms;

    public ?array $data = [];

    protected static ?string $cluster = WaterFactory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'closeout';

    protected string $view = 'water-factory::filament.clusters.water-factory.pages.closeout';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/pages/closeout';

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
        return 'page_water_factory_closeout_page';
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
            'method'         => 'cash',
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
                    ->required(),
                Select::make('invoice_id')
                    ->label(__(static::$lang.'.fields.invoice'))
                    ->options(fn (): array => Move::query()->where('company_id', $companyId)->where('move_type', 'out_invoice')->pluck('name', 'id')->all())
                    ->required(),
                Select::make('method')
                    ->label(__(static::$lang.'.fields.method'))
                    ->options([
                        'cash'   => __(static::$lang.'.methods.cash'),
                        'momo'   => __(static::$lang.'.methods.momo'),
                        'credit' => __(static::$lang.'.methods.credit'),
                    ])
                    ->required(),
                TextInput::make('amount')->label(__(static::$lang.'.fields.amount'))->numeric()->required(),
                TextInput::make('reference')->label(__(static::$lang.'.fields.reference')),
                TextInput::make('counted_cash')->label(__(static::$lang.'.fields.counted'))->numeric()->required(),
                TextInput::make('submission_key')->label(__(static::$lang.'.fields.key'))->required(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('close')
                ->label(__(static::$lang.'.actions.close'))
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);

                    $data = $this->form->getState();
                    $trip = Trip::query()->where('company_id', app(CompanyContext::class)->currentId())->findOrFail($data['trip_id']);

                    try {
                        app(CloseoutService::class)->close($trip, [[
                            'invoice_id' => (int) $data['invoice_id'],
                            'amount'     => (float) $data['amount'],
                            'method'     => (string) $data['method'],
                            'reference'  => $data['reference'] ?? null,
                        ]], (float) $data['counted_cash'], (string) $data['submission_key']);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                        return;
                    }

                    Notification::make()->success()->title(__(static::$lang.'.notifications.closed'))->send();
                }),
        ];
    }
}
