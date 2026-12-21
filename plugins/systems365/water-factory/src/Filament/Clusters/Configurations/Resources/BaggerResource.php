<?php

namespace Systems365\WaterFactory\Filament\Clusters\Configurations\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Systems365\WaterFactory\Filament\Clusters\Configurations;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource\Pages\ManageBaggers;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource\Schemas\BaggerForm;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource\Tables\BaggersTable;
use Systems365\WaterFactory\Models\Bagger;

/** The factory's baggers (plan 13 GF-2): added, edited and removed by the admin. */
class BaggerResource extends Resource
{
    protected static ?string $model = Bagger::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 20;

    protected static ?string $cluster = Configurations::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static string $lang = 'water-factory::filament/clusters/configurations/resources/bagger';

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return BaggerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BaggersTable::configure($table);
    }

    /** Removed baggers are listed only under the trashed filter. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBaggers::route('/'),
        ];
    }
}
