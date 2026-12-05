<?php

namespace Systems365\TimeOff\Filament\Clusters\Reporting\Resources;

use BackedEnum;
use Filament\Tables\Table;
use Systems365\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource as BaseByEmployeeResource;
use Systems365\TimeOff\Filament\Clusters\Reporting;
use Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource\Pages\CreateByEmployee;
use Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource\Pages\EditByEmployee;
use Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource\Pages\ListByEmployees;
use Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource\Pages\ViewByEmployee;
use Systems365\TimeOff\Models\Leave;

class ByEmployeeResource extends BaseByEmployeeResource
{
    protected static ?string $model = Leave::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $cluster = Reporting::class;

    public static function getModelLabel(): string
    {
        return __('time-off::filament/clusters/reporting/resources/by-employee.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('time-off::filament/clusters/reporting/resources/by-employee.navigation.title');
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->defaultGroup('employee.name');
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListByEmployees::route('/'),
            'create' => CreateByEmployee::route('/create'),
            'edit'   => EditByEmployee::route('/{record}/edit'),
            'view'   => ViewByEmployee::route('/{record}'),
        ];
    }
}
