<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Filament\Clusters\Fleet;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource\Pages\ManageDocuments;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource\Schemas\DocumentForm;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource\Tables\DocumentsTable;
use Systems365\Fleet\Models\Document;

/**
 * Vehicle and driver papers, and fleet contracts (Logistics plan WP-14, O1).
 * Every rule is in the Document model's saving hook and DocumentChecker.
 */
class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static ?int $navigationSort = 4;

    protected static ?string $cluster = Fleet::class;

    public static function getModelLabel(): string
    {
        return __('fleet::records.models.document');
    }

    public static function getNavigationLabel(): string
    {
        return __('fleet::records.navigation.documents');
    }

    public static function form(Schema $schema): Schema
    {
        return DocumentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DocumentsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['vehicle:id,registration_no,name', 'driver:id,name', 'currency:id,name,symbol', 'company:id,name']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDocuments::route('/'),
        ];
    }
}
