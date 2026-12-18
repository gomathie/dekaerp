<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Policies\SpacePolicy;

class EditSpace extends EditRecord
{
    protected static string $resource = SpaceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (Space $record): bool => (bool) auth()->user()?->can('delete', $record) && SpacePolicy::isEmpty($record)),
        ];
    }
}
