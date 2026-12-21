<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Journal;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateLoadResource\Pages\ManageGateLoads;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Services\GateSales;

/** Every load at the gate; the waiting list is loads without an invoice (plan 13 §6.4 Route B). */
class GateLoadResource extends Resource
{
    protected static ?string $model = GateLoad::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-on-square-stack';

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = WaterFactory::class;

    protected static ?string $slug = 'gate-loads';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/gate-load';

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = GateLoad::query()->where('invoice_state', 'waiting')->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['customer', 'gateDriver']))
            ->defaultSort('loaded_at', 'desc')
            ->columns([
                TextColumn::make('loaded_at')->label(__(static::$lang.'.columns.loaded-at'))->dateTime()->sortable(),
                TextColumn::make('customer.name')->label(__(static::$lang.'.columns.customer'))->searchable(),
                TextColumn::make('driver_name')->label(__(static::$lang.'.columns.driver'))->placeholder('—')->searchable(),
                TextColumn::make('vehicle_registration')->label(__(static::$lang.'.columns.vehicle'))->placeholder('—')->searchable(),
                TextColumn::make('quantity')->label(__(static::$lang.'.columns.quantity'))->numeric(),
                TextColumn::make('invoice_state')
                    ->label(__(static::$lang.'.columns.invoice'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __(static::$lang.'.invoice-states.'.$state))
                    ->color(fn (string $state): string => $state === 'waiting' ? 'warning' : 'success'),
                TextColumn::make('payment_state')
                    ->label(__(static::$lang.'.columns.payment'))
                    ->formatStateUsing(fn (string $state): string => __(static::$lang.'.payment-states.'.$state)),
                IconColumn::make('went_below_stock')->label(__(static::$lang.'.columns.below-stock'))->boolean()->trueColor('warning'),
            ])
            ->filters([
                Filter::make('waiting')
                    ->label(__(static::$lang.'.filters.waiting'))
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->where('invoice_state', 'waiting')),
            ])
            ->recordActions([
                Action::make('invoice')
                    ->label(__(static::$lang.'.actions.invoice.label'))
                    ->icon('heroicon-o-document-text')
                    ->visible(fn (GateLoad $record): bool => $record->invoice_id === null
                        && (auth()->user()?->can('invoice', $record) ?? false))
                    ->schema(fn (GateLoad $record): array => [
                        Toggle::make('on_credit')->label(__('water-factory::filament/clusters/water-factory/resources/gate-sale.actions.sell.on-credit'))->live(),
                        Select::make('journal_id')
                            ->label(__('water-factory::filament/clusters/water-factory/resources/gate-sale.actions.sell.paid-into'))
                            ->options(fn (): array => Journal::query()
                                ->where('company_id', $record->company_id)
                                ->whereIn('type', [JournalType::CASH, JournalType::BANK])
                                ->pluck('name', 'id')
                                ->all())
                            ->hidden(fn ($get): bool => (bool) $get('on_credit'))
                            ->required(fn ($get): bool => ! $get('on_credit')),
                    ])
                    ->action(function (GateLoad $record, array $data, Action $action): void {
                        try {
                            app(GateSales::class)->invoiceLoad(
                                $record,
                                filled($data['journal_id'] ?? null) ? (int) $data['journal_id'] : null,
                                (bool) ($data['on_credit'] ?? false),
                            );
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                            $action->halt();

                            return;
                        }

                        Notification::make()->success()->title(__(static::$lang.'.actions.invoice.notification'))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGateLoads::route('/'),
        ];
    }
}
