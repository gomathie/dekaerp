<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\ListTracks;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Schemas\TrackForm;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Tables\TracksTable;
use Systems365\Procedure\Models\Track;

/**
 * Registered in Task 1 so Shield generates manage_procedure_track, the one
 * permission for training tracks (D-SOP-14). Readers see their own tracks
 * through ProceduresAccess::mayRead, not through this resource. The track
 * screens arrive in plan 14 Task 8.
 */
class TrackResource extends Resource
{
    protected static ?string $model = Track::class;

    protected static ?string $cluster = Procedures::class;

    protected static ?string $slug = 'tracks';

    protected static bool $shouldRegisterNavigation = false;

    protected static bool $isGloballySearchable = false;

    /**
     * Refuses every visit until Task 8 builds the screens: the
     * procedures_tracks table only exists from Task 8, so an open list would
     * answer 500 instead of a refusal.
     */
    public static function canAccess(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('procedures::procedures.resources.track.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('procedures::procedures.resources.track.plural-label');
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
            'index' => ListTracks::route('/'),
        ];
    }
}
