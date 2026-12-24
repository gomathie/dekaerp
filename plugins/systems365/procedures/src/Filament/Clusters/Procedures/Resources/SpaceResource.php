<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\Pages\EditSpace;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\Pages\ListSpaces;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\RelationManagers\FoldersRelationManager;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\Schemas\SpaceForm;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\Tables\SpacesTable;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * Spaces and their folders (plan 12 Task 5, D-SOP-2): the shelves of the
 * library, arranged by editors. No Shield permission of its own (excluded
 * in config/filament-shield.php); SpacePolicy asks the procedure edit
 * permission in the record's company.
 */
class SpaceResource extends Resource
{
    protected static ?string $model = Space::class;

    protected static ?string $cluster = Procedures::class;

    protected static ?string $slug = 'spaces';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-folder';

    protected static ?int $navigationSort = 3;

    protected static bool $isGloballySearchable = false;

    /**
     * The icons a space may carry, as icon => label key. A fixed list: an
     * icon name that does not exist stops the page (blade-icons throws), so
     * the library never renders one it does not know.
     */
    public const ICONS = [
        'heroicon-o-folder'                 => 'folder',
        'heroicon-o-truck'                  => 'vehicle',
        'heroicon-o-device-phone-mobile'    => 'device',
        'heroicon-o-wrench-screwdriver'     => 'tools',
        'heroicon-o-cpu-chip'               => 'electronics',
        'heroicon-o-shield-check'           => 'rules',
        'heroicon-o-chat-bubble-left-right' => 'support',
        'heroicon-o-academic-cap'           => 'training',
        'heroicon-o-beaker'                 => 'production',
        'heroicon-o-building-storefront'    => 'sales',
        'heroicon-o-scale'                  => 'legal',
        'heroicon-o-envelope'               => 'letters',
        'heroicon-o-book-open'              => 'guides',
    ];

    /**
     * The module, then an editor of the current company. Explicit, because
     * the super-admin Gate::before would answer the policy for anyone.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ProceduresAccess::enabledForCurrent()
            && ProceduresAccess::mayEdit($user, ProceduresAccess::currentCompanyId());
    }

    public static function getModelLabel(): string
    {
        return __('procedures::procedures.spaces.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('procedures::procedures.spaces.plural-label');
    }

    public static function getNavigationLabel(): string
    {
        return __('procedures::procedures.spaces.navigation');
    }

    /**
     * The current company's spaces only, even in "All companies" mode: the
     * shelves of two clients must never be arranged on one screen.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes()
            ->where('company_id', ProceduresAccess::currentCompanyId());
    }

    public static function form(Schema $schema): Schema
    {
        return SpaceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SpacesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            FoldersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSpaces::route('/'),
            'edit'  => EditSpace::route('/{record}/edit'),
        ];
    }
}
