<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource;
use Systems365\Fleet\Filament\Widgets\ExpiringDocumentsWidget;

class ManageDocuments extends ManageRecords
{
    protected static string $resource = DocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ExpiringDocumentsWidget::class,
        ];
    }
}
