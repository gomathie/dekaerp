<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateSaleResource\Pages\ManageGateSales;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Services\GateLoading;

class GateSaleResource extends Resource
{
    protected static ?string $model = GateSale::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = WaterFactory::class;

    protected static ?string $slug = 'gate-sales';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/gate-sale';

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['customer', 'invoice'])
                ->withSum('loads as loaded', 'quantity'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__(static::$lang.'.columns.date'))->dateTime(),
                TextColumn::make('customer.name')->label(__(static::$lang.'.columns.customer'))->searchable(),
                TextColumn::make('vehicle_registration')->label(__(static::$lang.'.columns.vehicle'))->placeholder('—')->searchable(),
                TextColumn::make('quantity')->label(__(static::$lang.'.columns.sold'))->numeric(),
                TextColumn::make('loaded')->label(__(static::$lang.'.columns.loaded'))->numeric()->default(0),
                TextColumn::make('invoice.name')->label(__(static::$lang.'.columns.invoice'))->placeholder('—'),
                IconColumn::make('on_credit')->label(__(static::$lang.'.columns.on-credit'))->boolean(),
            ])
            ->filters([
                Filter::make('to_load')
                    ->label(__(static::$lang.'.filters.to-load'))
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->whereRaw(
                        'quantity > (select coalesce(sum(l.quantity), 0) from water_factory_gate_loads l where l.gate_sale_id = water_factory_gate_sales.id)'
                    )),
            ])
            ->recordActions([
                Action::make('load')
                    ->label(__(static::$lang.'.actions.load.label'))
                    ->icon('heroicon-o-arrow-up-on-square')
                    ->visible(fn (GateSale $record): bool => $record->remaining() > 0
                        && (auth()->user()?->can('load', $record) ?? false))
                    ->schema(fn (GateSale $record): array => [
                        TextInput::make('quantity')
                            ->label(__(static::$lang.'.actions.load.quantity'))
                            ->integer()
                            ->minValue(1)
                            ->maxValue($record->remaining())
                            ->default($record->remaining())
                            ->required(),
                        TextInput::make('vehicle_registration')
                            ->label(__(static::$lang.'.columns.vehicle'))
                            ->default($record->vehicle_registration)
                            ->maxLength(50),
                    ])
                    ->action(function (GateSale $record, array $data, Action $action): void {
                        try {
                            $load = app(GateLoading::class)->load(
                                $record,
                                $data['quantity'],
                                (string) Str::uuid(),
                                $data['vehicle_registration'] ?? null,
                            );
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                            $action->halt();

                            return;
                        }

                        static::notifyLoaded($load);
                    }),
            ]);
    }

    public static function notifyLoaded(GateLoad $load): void
    {
        $notification = Notification::make()->title(__(static::$lang.'.actions.load.notification', ['quantity' => $load->quantity]));

        // D-GF-13: never a refusal, but the office must know the count is ahead of the stock.
        $load->went_below_stock
            ? $notification->warning()->body(__(static::$lang.'.actions.load.below-stock'))
            : $notification->success();

        $notification->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGateSales::route('/'),
        ];
    }
}
