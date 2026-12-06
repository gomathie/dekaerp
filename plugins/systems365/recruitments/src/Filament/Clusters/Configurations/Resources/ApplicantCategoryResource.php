<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Recruitment\Filament\Clusters\Configurations;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ApplicantCategoryResource\Pages\ListApplicantCategories;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ApplicantCategoryResource\Schemas\ApplicantCategoryForm;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ApplicantCategoryResource\Schemas\ApplicantCategoryInfolist;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ApplicantCategoryResource\Tables\ApplicantCategoriesTable;
use Systems365\Recruitment\Models\ApplicantCategory;

class ApplicantCategoryResource extends Resource
{
    protected static ?string $model = ApplicantCategory::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $cluster = Configurations::class;

    public static function getModelLabel(): string
    {
        return __('recruitments::filament/clusters/configurations/resources/applicant-category.navigation.title');
    }

    public static function getNavigationGroup(): string
    {
        return __('recruitments::filament/clusters/configurations/resources/applicant-category.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('recruitments::filament/clusters/configurations/resources/applicant-category.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return ApplicantCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApplicantCategoriesTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ApplicantCategoryInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApplicantCategories::route('/'),
        ];
    }
}
