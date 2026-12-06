<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\StockCount;
use Systems365\Inventory\Models\StockCountLine;
use Systems365\Inventory\Services\StockCounts;

/**
 * The count's lines: what to count, and the counted quantity typed in while
 * the count is open. Every entry goes through StockCounts::recordCount(),
 * which refuses a closed count whatever the screen shows.
 */
class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __(StockCountResource::LANG.'.lines.title');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $lang = StockCountResource::LANG.'.lines';
        $counting = fn (): bool => $this->getOwnerRecord()->state->isCounting()
            && auth()->user()->can('update', $this->getOwnerRecord());

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['product', 'location', 'lot', 'package']))
            ->columns([
                TextColumn::make('location.full_name')
                    ->label(__($lang.'.location'))
                    ->searchable(),
                TextColumn::make('product.name')
                    ->label(__($lang.'.product'))
                    ->searchable(),
                TextColumn::make('lot.name')
                    ->label(__($lang.'.lot'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('expected_quantity')
                    ->label(__($lang.'.expected'))
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd(),
                TextInputColumn::make('counted_quantity')
                    ->label(__($lang.'.counted'))
                    ->type('number')
                    ->rules(['nullable', 'numeric', 'min:0'])
                    ->disabled(fn (): bool => ! $counting())
                    ->updateStateUsing(function (StockCountLine $record, $state): ?float {
                        $quantity = $state === null || $state === '' ? null : (float) $state;

                        app(StockCounts::class)->recordCount($record, $quantity);

                        return $quantity;
                    }),
                TextColumn::make('difference')
                    ->label(__($lang.'.difference'))
                    ->state(fn (StockCountLine $record): ?float => $record->difference)
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('—')
                    // A sign beside the colour, never the colour alone.
                    ->formatStateUsing(fn ($state): string => $state === null ? '—' : ($state > 0 ? '+' : '').number_format((float) $state, 2))
                    ->color(fn ($state): ?string => $state === null || (float) $state == 0.0 ? null : ((float) $state > 0 ? 'success' : 'danger'))
                    ->alignEnd(),
                TextColumn::make('applied_difference')
                    ->label(__($lang.'.applied'))
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('counted')
                    ->label(__($lang.'.counted-filter'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('counted_quantity'),
                        false: fn (Builder $query) => $query->whereNull('counted_quantity'),
                    ),
            ])
            ->headerActions([
                Action::make('add-line')
                    ->label(__($lang.'.add.label'))
                    ->icon('heroicon-o-plus')
                    ->visible($counting)
                    ->schema([
                        Select::make('product_id')
                            ->label(__($lang.'.product'))
                            ->options(fn (): array => Product::query()
                                ->where('is_storable', true)
                                ->where('company_id', $this->getOwnerRecord()->company_id)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->live()
                            ->required(),
                        Select::make('location_id')
                            ->label(__($lang.'.location'))
                            ->options(fn (): array => $this->locationOptions())
                            ->default(fn () => $this->getOwnerRecord()->location_id)
                            ->searchable()
                            ->required(),
                        Select::make('lot_id')
                            ->label(__($lang.'.lot'))
                            ->options(fn ($get): array => filled($get('product_id'))
                                ? Lot::query()->where('product_id', $get('product_id'))->pluck('name', 'id')->all()
                                : [])
                            ->searchable(),
                        TextInput::make('counted_quantity')
                            ->label(__($lang.'.counted'))
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        app(StockCounts::class)->addLine(
                            $this->getOwnerRecord(),
                            (int) $data['product_id'],
                            (int) $data['location_id'],
                            filled($data['lot_id'] ?? null) ? (int) $data['lot_id'] : null,
                            (float) $data['counted_quantity'],
                        );
                    }),
            ])
            ->paginated([25, 50, 100]);
    }

    /**
     * The count's location and the internal places under it.
     *
     * @return array<int, string>
     */
    protected function locationOptions(): array
    {
        /** @var StockCount $count */
        $count = $this->getOwnerRecord();
        $root = Location::query()->withoutGlobalScopes()->find($count->location_id);

        if (! $root) {
            return [];
        }

        return Location::query()->withoutGlobalScopes()
            ->where('company_id', $count->company_id)
            ->whereIn('type', [LocationType::INTERNAL])
            ->where('parent_path', 'like', $root->parent_path.'%')
            ->orderBy('full_name')
            ->pluck('full_name', 'id')
            ->all();
    }
}
