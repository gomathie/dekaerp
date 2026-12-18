<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages\CreateProcedure;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages\EditProcedure;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages\ListProcedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Schemas\ProcedureForm;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Schemas\ProcedureInfolist;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Tables\ProceduresTable;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Support\Services\CompanyContext;

/**
 * Registered in Task 1 so Shield generates the procedure permissions
 * (view_any/view/create/update/delete/publish_procedure_procedure) that
 * ProceduresAccess and the role templates use. Since Task 5 it carries the
 * editor (create and edit). Reading is the Library and ReadProcedure pages:
 * the list route only sends people to the Library, because a table here
 * would show readers draft rows with no draft rule applied.
 */
class ProcedureResource extends Resource
{
    protected static ?string $model = Procedure::class;

    protected static ?string $cluster = Procedures::class;

    protected static ?string $slug = 'procedures';

    protected static bool $shouldRegisterNavigation = false;

    protected static bool $isGloballySearchable = false;

    /**
     * The company's grant and the read permission (policy viewAny). Each
     * page then asks create or update on the record, and ProcedureWriter
     * repeats both because the super-admin Gate::before skips policies.
     */
    public static function canAccess(): bool
    {
        return ProceduresAccess::enabledForCurrent() && static::canViewAny();
    }

    /**
     * Records are read past the scopes and limited to the companies active
     * in this session: the ownership scope must not hide a colleague's
     * procedure from an editor, and nothing outside the session's companies
     * is ever found (an edit link for another company's id answers 404).
     */
    public static function getEloquentQuery(): Builder
    {
        return Procedure::withoutGlobalScopes()
            ->whereIn('company_id', array_map('intval', app(CompanyContext::class)->activeIds()));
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
            'index'  => ListProcedures::route('/'),
            'create' => CreateProcedure::route('/create'),
            'edit'   => EditProcedure::route('/{record}/edit'),
        ];
    }
}
