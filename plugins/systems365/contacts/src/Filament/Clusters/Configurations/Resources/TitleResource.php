<?php

namespace Systems365\Contact\Filament\Clusters\Configurations\Resources;

use Systems365\Contact\Filament\Clusters\Configurations;
use Systems365\Contact\Filament\Clusters\Configurations\Resources\TitleResource\Pages\ManageTitles;
use Systems365\Contact\Models\Title;
use Systems365\Partner\Filament\Resources\TitleResource as BaseTitleResource;

class TitleResource extends BaseTitleResource
{
    protected static ?string $model = Title::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static bool $shouldRegisterNavigation = true;

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = Configurations::class;

    public static function getPages(): array
    {
        return [
            'index' => ManageTitles::route('/'),
        ];
    }
}
