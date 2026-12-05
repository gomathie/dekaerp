<?php

namespace Systems365\Account\Filament\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Account\Filament\Resources\TaxGroupResource\Pages\CreateTaxGroup;
use Systems365\Account\Filament\Resources\TaxGroupResource\Pages\EditTaxGroup;
use Systems365\Account\Filament\Resources\TaxGroupResource\Pages\ListTaxGroups;
use Systems365\Account\Filament\Resources\TaxGroupResource\Pages\ViewTaxGroup;
use Systems365\Account\Filament\Resources\TaxGroupResource\Schemas\TaxGroupForm;
use Systems365\Account\Filament\Resources\TaxGroupResource\Schemas\TaxGroupInfolist;
use Systems365\Account\Filament\Resources\TaxGroupResource\Tables\TaxGroupsTable;
use Systems365\Account\Models\TaxGroup;

class TaxGroupResource extends Resource
{
    protected static ?string $model = TaxGroup::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-group';

    protected static bool $shouldRegisterNavigation = false;

    protected static bool $isGloballySearchable = false;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return TaxGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TaxGroupsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TaxGroupInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListTaxGroups::route('/'),
            'create' => CreateTaxGroup::route('/create'),
            'view'   => ViewTaxGroup::route('/{record}'),
            'edit'   => EditTaxGroup::route('/{record}/edit'),
        ];
    }
}
