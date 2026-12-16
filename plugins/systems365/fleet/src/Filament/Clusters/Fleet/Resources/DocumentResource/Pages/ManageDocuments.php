<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource;
use Systems365\Fleet\Filament\Widgets\ExpiringDocumentsWidget;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Services\Imports\DocumentImport;
use Systems365\Support\Filament\SpreadsheetImportAction;
use Systems365\Support\Services\CompanyContext;

class ManageDocuments extends ManageRecords
{
    protected static string $resource = DocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Rows go to the current company; the importer repeats every
            // check, this only hides the button.
            SpreadsheetImportAction::make(
                'importDocuments',
                DocumentImport::class,
                'deka-fleet-documents-template',
                fn (): bool           => auth()->user()?->can('create', Document::class) ?? false,
                fn (): DocumentImport => new DocumentImport(app(CompanyContext::class)->currentId()),
            ),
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
