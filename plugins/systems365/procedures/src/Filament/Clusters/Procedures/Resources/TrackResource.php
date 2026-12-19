<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\CreateTrack;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\EditTrack;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\ListTracks;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Schemas\TrackForm;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Tables\TracksTable;
use Systems365\Procedure\Models\Track;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * Training tracks (plan 12 Task 8, D-SOP-9, D-SOP-14). One permission,
 * manage_procedure_track (Shield affix "manage"), for the people who build
 * tracks and follow their team's progress. Readers never open this
 * resource: their tracks reach them in the Library through
 * Training::tracksFor(). Every save and delete goes through Training, which
 * repeats the checks.
 */
class TrackResource extends Resource
{
    protected static ?string $model = Track::class;

    protected static ?string $cluster = Procedures::class;

    protected static ?string $slug = 'tracks';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?int $navigationSort = 4;

    protected static bool $isGloballySearchable = false;

    /**
     * The module, then manage_procedure_track in the current company.
     * Explicit, because the super-admin Gate::before would answer the policy
     * for anyone, and a role is true for every company id.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ProceduresAccess::enabledForCurrent()
            && ProceduresAccess::mayManageTracks($user, ProceduresAccess::currentCompanyId());
    }

    /**
     * The current company's tracks only, even in "All companies" mode: a
     * track names a company's people and roles.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes()
            ->where('company_id', ProceduresAccess::currentCompanyId());
    }

    public static function getModelLabel(): string
    {
        return __('procedures::procedures.resources.track.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('procedures::procedures.resources.track.plural-label');
    }

    public static function getNavigationLabel(): string
    {
        return __('procedures::training.navigation');
    }

    public static function form(Schema $schema): Schema
    {
        return TrackForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TracksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListTracks::route('/'),
            'create' => CreateTrack::route('/create'),
            'edit'   => EditTrack::route('/{record}/edit'),
        ];
    }
}
