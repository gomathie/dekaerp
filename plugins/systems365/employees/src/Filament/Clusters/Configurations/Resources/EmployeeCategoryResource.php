<?php

namespace Systems365\Employee\Filament\Clusters\Configurations\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Employee\Filament\Clusters\Configurations;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\EmployeeCategoryResource\Pages\ListEmployeeCategories;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\EmployeeCategoryResource\Schemas\EmployeeCategoryForm;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\EmployeeCategoryResource\Schemas\EmployeeCategoryInfolist;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\EmployeeCategoryResource\Tables\EmployeeCategoriesTable;
use Systems365\Employee\Models\EmployeeCategory;

class EmployeeCategoryResource extends Resource
{
    protected static ?string $model = EmployeeCategory::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $cluster = Configurations::class;

    public static function getModelLabel(): string
    {
        return __('employees::filament/clusters/configurations/resources/employee-category.title');
    }

    public static function getNavigationGroup(): string
    {
        return __('employees::filament/clusters/configurations/resources/employee-category.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('employees::filament/clusters/configurations/resources/employee-category.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return EmployeeCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeeCategoriesTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EmployeeCategoryInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeCategories::route('/'),
        ];
    }
}
