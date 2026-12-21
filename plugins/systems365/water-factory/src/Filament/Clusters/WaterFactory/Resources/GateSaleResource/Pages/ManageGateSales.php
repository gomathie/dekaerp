<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateSaleResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Journal;
use Systems365\Inventory\Models\Product;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateSaleResource;
use Systems365\WaterFactory\Models\GateDriver;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Services\GateDrivers;
use Systems365\WaterFactory\Services\GateSales;
use Systems365\WaterFactory\Services\StarterCatalog;

class ManageGateSales extends ManageRecords
{
    protected static string $resource = GateSaleResource::class;

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/gate-sale';

    /** One key per open form: a double click sells once (plan 13 A-GF-6). */
    public ?string $saleKey = null;

    public function mount(): void
    {
        parent::mount();

        $this->saleKey = (string) Str::uuid();
    }

    protected function getHeaderActions(): array
    {
        $companyId = (int) app(CompanyContext::class)->currentId();

        return [
            Action::make('sell')
                ->label(__(static::$lang.'.actions.sell.label'))
                ->icon('heroicon-o-banknotes')
                ->visible(fn (): bool => auth()->user()?->can('create', GateSale::class) ?? false)
                ->schema([
                    Select::make('customer_id')
                        ->label(__(static::$lang.'.actions.sell.customer'))
                        ->helperText(__(static::$lang.'.actions.sell.customer-help'))
                        ->options(fn (): array => Partner::query()->orderBy('name')->limit(500)->pluck('name', 'id')->all())
                        ->searchable(),
                    Select::make('gate_driver_id')
                        ->label(__(static::$lang.'.actions.sell.driver'))
                        ->helperText(__(static::$lang.'.actions.sell.driver-help'))
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => app(GateDrivers::class)->search($companyId, $search)
                            ->mapWithKeys(fn (GateDriver $driver): array => [$driver->id => trim($driver->name.' · '.($driver->last_vehicle_registration ?? ''), ' ·')])
                            ->all())
                        ->getOptionLabelUsing(fn ($value): ?string => GateDriver::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($value)->value('name'))
                        ->createOptionForm([
                            TextInput::make('name')->label(__(static::$lang.'.actions.sell.driver'))->required()->maxLength(255),
                            TextInput::make('phone')->label(__(static::$lang.'.actions.sell.driver-phone'))->tel()->maxLength(30),
                        ])
                        // Loader and cashier may both add a driver (owner, D-GF-15).
                        ->createOptionUsing(fn (array $data): int => GateDriver::query()->create([
                            'company_id' => $companyId,
                            'name'       => $data['name'],
                            'phone'      => $data['phone'] ?? null,
                        ])->id)
                        ->live()
                        ->afterStateUpdated(function ($state, $set, $get) use ($companyId): void {
                            if (blank($get('customer_id')) && filled($state)) {
                                $set('customer_id', GateDriver::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($state)->value('customer_id'));
                            }
                        }),
                    TextInput::make('vehicle_registration')->label(__(static::$lang.'.columns.vehicle'))->maxLength(50),
                    Select::make('product_id')
                        ->label(__(static::$lang.'.actions.sell.product'))
                        ->options(fn (): array => Product::query()->where('enable_sales', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->default(fn () => Product::query()->where('name', StarterCatalog::SACHET)->value('id'))
                        ->required(),
                    TextInput::make('quantity')->label(__(static::$lang.'.columns.sold'))->integer()->minValue(1)->required(),
                    Toggle::make('on_credit')->label(__(static::$lang.'.actions.sell.on-credit'))->live(),
                    Select::make('journal_id')
                        ->label(__(static::$lang.'.actions.sell.paid-into'))
                        ->options(fn (): array => Journal::query()
                            ->where('company_id', $companyId)
                            ->whereIn('type', [JournalType::CASH, JournalType::BANK])
                            ->pluck('name', 'id')
                            ->all())
                        ->hidden(fn ($get): bool => (bool) $get('on_credit'))
                        ->required(fn ($get): bool => ! $get('on_credit')),
                ])
                ->action(function (array $data, Action $action) use ($companyId): void {
                    try {
                        app(GateSales::class)->sell(Company::query()->findOrFail($companyId), $data, (string) $this->saleKey);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                        $action->halt();

                        return;
                    }

                    $this->saleKey = (string) Str::uuid();

                    Notification::make()->success()->title(__(static::$lang.'.actions.sell.notification'))->send();
                }),
        ];
    }
}
