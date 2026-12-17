<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\CloseoutResource\Pages\ListCloseouts;
use Systems365\WaterFactory\Models\Closeout;

/**
 * Exists so Shield generates close_water_factory_closeout. The closeout
 * screen itself is CloseoutPage.
 */
class CloseoutResource extends Resource
{
    protected static ?string $model = Closeout::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = WaterFactory::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'closeouts';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('trip.name'),
            TextColumn::make('state'),
            TextColumn::make('shortage'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCloseouts::route('/'),
        ];
    }
}
