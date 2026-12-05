<?php

namespace Systems365\Security\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Security\Filament\Resources\TeamResource\Pages\ManageTeams;
use Systems365\Security\Filament\Resources\TeamResource\Schemas\TeamForm;
use Systems365\Security\Filament\Resources\TeamResource\Schemas\TeamInfolist;
use Systems365\Security\Filament\Resources\TeamResource\Tables\TeamsTable;
use Systems365\Security\Models\Team;
use Systems365\Support\Filament\Clusters\Settings;

class TeamResource extends Resource
{
    /**
     * One Settings list (TRACE365, user 2026-11-30): company and user pages
     * sit in the Settings cluster under "Company and users", so clicking
     * Settings opens one list instead of a second Settings menu on top.
     */
    protected static ?string $cluster = Settings::class;

    protected static ?string $model = Team::class;

    // Negative: "Company and users" leads the Settings list.
    protected static ?int $navigationSort = -87;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->ownership();
    }

    public static function getNavigationLabel(): string
    {
        return __('security::filament/resources/team.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return __('support::filament/clusters/settings/pages/settings.groups.company-and-users');
    }

    public static function form(Schema $schema): Schema
    {
        return TeamForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TeamsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TeamInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTeams::route('/'),
        ];
    }
}
