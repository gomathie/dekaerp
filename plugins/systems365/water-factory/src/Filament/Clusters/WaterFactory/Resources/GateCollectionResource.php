<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateCollectionResource\Pages\ManageGateCollections;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Services\GateCollections;

/** Money security took at the gate, and the office's handover (plan 13 §6.5). */
class GateCollectionResource extends Resource
{
    protected static ?string $model = GateCollection::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 4;

    protected static ?string $cluster = WaterFactory::class;

    protected static ?string $slug = 'gate-collections';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/gate-collection';

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    /**
     * A guard sees only money he holds or typed in; the office, who counts it
     * in, sees everyone's (§6.5: "see its own collections, nothing else").
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && ! $user->can(GateCollections::PERMISSION_HANDOVER)) {
            $query->where(fn (Builder $mine) => $mine
                ->where('collected_by_id', $user->id)
                ->orWhere('recorded_by_id', $user->id));
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['customer', 'collectedBy', 'gateLoad']))
            ->defaultSort('collected_at', 'desc')
            ->columns([
                TextColumn::make('collected_at')->label(__(static::$lang.'.columns.collected-at'))->dateTime()->sortable(),
                TextColumn::make('holder')
                    ->label(__(static::$lang.'.columns.held-by'))
                    ->state(fn (GateCollection $record): string => $record->holderName())
                    ->description(fn (GateCollection $record): ?string => $record->source === 'phone' ? __(static::$lang.'.reported-by-phone') : null),
                TextColumn::make('customer.name')->label(__(static::$lang.'.columns.customer'))->searchable(),
                TextColumn::make('gateLoad.vehicle_registration')->label(__(static::$lang.'.columns.vehicle'))->placeholder('—'),
                TextColumn::make('method')->label(__(static::$lang.'.columns.method'))->formatStateUsing(fn (string $state): string => __(static::$lang.'.methods.'.$state)),
                TextColumn::make('reference')->label(__(static::$lang.'.columns.reference'))->placeholder('—'),
                TextColumn::make('amount')->label(__(static::$lang.'.columns.amount'))->numeric(2),
                TextColumn::make('state')
                    ->label(__(static::$lang.'.columns.state'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __(static::$lang.'.states.'.$state))
                    ->color(fn (string $state): string => $state === 'held' ? 'warning' : 'success'),
            ])
            ->filters([
                Filter::make('held')
                    ->label(__(static::$lang.'.filters.held'))
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->where('state', 'held')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGateCollections::route('/'),
        ];
    }
}
