<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource;
use Systems365\Inventory\Models\Location;
use Systems365\Support\Filament\CompanyMembers;

class StockCountForm
{
    public static function configure(Schema $schema): Schema
    {
        $lang = StockCountResource::LANG.'.form';

        return $schema
            ->components([
                Section::make()
                    ->schema([
                        // A warehouse (its view location) or one place in it;
                        // StockCounts::create() refuses another company's.
                        Select::make('location_id')
                            ->label(__($lang.'.location'))
                            ->helperText(__($lang.'.location-help'))
                            ->options(fn (): array => Location::query()
                                ->whereIn('type', [LocationType::INTERNAL, LocationType::VIEW])
                                ->where('company_id', current_company_id())
                                ->orderBy('full_name')
                                ->pluck('full_name', 'id')
                                ->all())
                            ->searchable()
                            ->required(),
                        Select::make('counter_id')
                            ->label(__($lang.'.counter'))
                            ->options(fn (): array => CompanyMembers::options())
                            ->searchable(),
                        DatePicker::make('scheduled_at')
                            ->label(__($lang.'.scheduled-at'))
                            ->default(now())
                            ->native(false),
                        Textarea::make('note')
                            ->label(__($lang.'.note'))
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
            ])
            ->columns(1);
    }
}
