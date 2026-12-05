<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Logistics\Filament\Clusters\Configurations;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\Concerns\ConfiguresCompanyScope;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\ExpenseCategoryResource\Pages\ManageExpenseCategories;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\ExpenseCategoryResource\Schemas\ExpenseCategoryForm;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\ExpenseCategoryResource\Tables\ExpenseCategoriesTable;
use Systems365\Logistics\Models\ExpenseCategory;

class ExpenseCategoryResource extends Resource
{
    use ConfiguresCompanyScope;

    protected static ?string $model = ExpenseCategory::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?int $navigationSort = 4;

    protected static ?string $cluster = Configurations::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static string $lang = 'logistics::filament/clusters/configurations/resources/expense-category';

    public static function getModelLabel(): string
    {
        return __('logistics::models/expense-category.title');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return ExpenseCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExpenseCategoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageExpenseCategories::route('/'),
        ];
    }
}
