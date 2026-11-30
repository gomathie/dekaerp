<?php

namespace Webkul\Support\Filament\Resources;

use Webkul\Support\Filament\Clusters\Settings;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Webkul\Support\Enums\NavigationGroup;
use Webkul\Support\Filament\Resources\SequenceResource\Pages\ManageSequences;
use Webkul\Support\Filament\Resources\SequenceResource\Schemas\SequenceForm;
use Webkul\Support\Filament\Resources\SequenceResource\Tables\SequencesTable;
use Webkul\Support\Models\Sequence;

class SequenceResource extends Resource
{
    /**
     * One Settings list (TRACE365, user 2026-11-30): company and user pages
     * sit in the Settings cluster under "Company and users", so clicking
     * Settings opens one list instead of a second Settings menu on top.
     */
    protected static ?string $cluster = Settings::class;

    protected static ?string $model = Sequence::class;

    // Negative: "Company and users" leads the Settings list.
    protected static ?int $navigationSort = -85;

    public static function getModelLabel(): string
    {
        return __('support::filament/resources/sequence.model-label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support::filament/resources/sequence.plural-model-label');
    }

    public static function getNavigationLabel(): string
    {
        return __('support::filament/resources/sequence.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return __('support::filament/clusters/settings/pages/settings.groups.company-and-users');
    }

    public static function form(Schema $schema): Schema
    {
        return SequenceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SequencesTable::configure($table);
    }

    public static function scopeLabel(Sequence $record): ?string
    {
        if (! $record->scope_type) {
            return null;
        }

        $label = $record->scope?->name ?? "#{$record->scope_id}";

        if ($record->variant) {
            $label .= ' — '.__("support::filament/resources/sequence.table.variants.{$record->variant}");
        }

        return $label;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSequences::route('/'),
        ];
    }
}
