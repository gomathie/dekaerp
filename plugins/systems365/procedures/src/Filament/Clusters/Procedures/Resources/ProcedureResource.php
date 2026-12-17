<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages\ListProcedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Schemas\ProcedureForm;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Schemas\ProcedureInfolist;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Tables\ProceduresTable;
use Systems365\Procedure\Models\Procedure;

/**
 * Registered in Task 1 so Shield generates the procedure permissions
 * (view_any/view/create/update/delete/publish_procedure_procedure) that
 * ProceduresAccess and the role templates use. The editor, library and read
 * pages arrive in plan 14 Task 5.
 */
class ProcedureResource extends Resource
{
    protected static ?string $model = Procedure::class;

    protected static ?string $cluster = Procedures::class;

    protected static ?string $slug = 'procedures';

    protected static bool $shouldRegisterNavigation = false;

    protected static bool $isGloballySearchable = false;

    /**
     * Refuses every visit until Task 5 builds the screens. The table exists
     * since Task 2, but the list, form and table here are empty stubs, and
     * an open page would show readers drafts with no draft rule applied.
     */
    public static function canAccess(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('procedures::procedures.resources.procedure.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('procedures::procedures.resources.procedure.plural-label');
    }

    public static function form(Schema $schema): Schema
    {
        return ProcedureForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProcedureInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProceduresTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProcedures::route('/'),
        ];
    }
}
