<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\MaterialCheck;

class ShiftInfolist
{
    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/shift';

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__(static::$lang.'.infolist.sections.shift'))
                ->columns(3)
                ->schema([
                    TextEntry::make('produced_on')->label(__(static::$lang.'.form.fields.produced-on'))->date(),
                    TextEntry::make('shift_name')->label(__(static::$lang.'.form.fields.shift-name')),
                    TextEntry::make('state')->label(__(static::$lang.'.form.fields.state'))->badge(),
                    // Who started the shift and when (owner, 2027-01-02).
                    // operator_id is set from the signed-in user on create
                    // (CreateShift), never from the form.
                    TextEntry::make('operator.name')->label(__(static::$lang.'.form.fields.started-by'))->placeholder('—'),
                    TextEntry::make('created_at')->label(__(static::$lang.'.form.fields.started-at'))->dateTime(),
                    TextEntry::make('product.name')->label(__(static::$lang.'.form.fields.product'))->placeholder('—'),
                    TextEntry::make('good_bags')->label(__(static::$lang.'.form.fields.good-bags')),
                    TextEntry::make('rejected_sachets')->label(__(static::$lang.'.form.fields.rejected-sachets')),
                    TextEntry::make('film_used_kg')->label(__(static::$lang.'.form.fields.film-used')),
                    TextEntry::make('lot.name')->label(__(static::$lang.'.form.fields.lot'))->placeholder('—'),
                    TextEntry::make('order.name')->label(__(static::$lang.'.form.fields.order'))->placeholder('—'),
                    TextEntry::make('notes')->label(__(static::$lang.'.form.fields.notes'))->placeholder('—')->columnSpanFull(),
                ]),
            // Plan 13 GF-3: issued = finished + waste + returned, shown, never forced.
            Section::make(__(static::$lang.'.infolist.sections.materials'))
                ->columns(4)
                ->visible(fn (Shift $record): bool => CompanySetting::forCompany((int) $record->company_id)->uses('material_check'))
                ->schema([
                    TextEntry::make('materials_issued')
                        ->label(__(static::$lang.'.infolist.materials.issued'))
                        ->state(fn (Shift $record): float => app(MaterialCheck::class)->bagsIssued($record)),
                    TextEntry::make('packaging_waste')
                        ->label(__(static::$lang.'.form.fields.packaging-waste')),
                    TextEntry::make('materials_expected')
                        ->label(__(static::$lang.'.infolist.materials.expected'))
                        ->state(fn (Shift $record): float => app(MaterialCheck::class)->expectedReturn($record)),
                    TextEntry::make('materials_variance')
                        ->label(__(static::$lang.'.infolist.materials.variance'))
                        ->state(fn (Shift $record): ?string => app(MaterialCheck::class)->latestBagCheck($record)?->variance)
                        ->placeholder(__(static::$lang.'.infolist.materials.none'))
                        ->badge()
                        ->color(fn (?string $state): string => $state === null ? 'gray' : ((float) $state == 0.0 ? 'success' : 'warning')),
                ]),
        ]);
    }
}
