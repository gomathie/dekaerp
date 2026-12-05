<?php

namespace Systems365\Contact\Filament\Clusters\Configurations\Resources;

use Systems365\Contact\Filament\Clusters\Configurations;
use Systems365\Contact\Filament\Clusters\Configurations\Resources\TagResource\Pages\ManageTags;
use Systems365\Contact\Models\Tag;
use Systems365\Partner\Filament\Resources\TagResource as BaseTagResource;

class TagResource extends BaseTagResource
{
    protected static ?string $model = Tag::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static bool $shouldRegisterNavigation = true;

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = Configurations::class;

    public static function getNavigationLabel(): string
    {
        return __('contacts::filament/clusters/configurations/resources/tag.navigation.title');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTags::route('/'),
        ];
    }
}
