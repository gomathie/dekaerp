<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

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
                    TextEntry::make('product.name')->label(__(static::$lang.'.form.fields.product'))->placeholder('—'),
                    TextEntry::make('good_bags')->label(__(static::$lang.'.form.fields.good-bags')),
                    TextEntry::make('rejected_sachets')->label(__(static::$lang.'.form.fields.rejected-sachets')),
                    TextEntry::make('film_used_kg')->label(__(static::$lang.'.form.fields.film-used')),
                    TextEntry::make('lot.name')->label(__(static::$lang.'.form.fields.lot'))->placeholder('—'),
                    TextEntry::make('order.name')->label(__(static::$lang.'.form.fields.order'))->placeholder('—'),
                    TextEntry::make('notes')->label(__(static::$lang.'.form.fields.notes'))->placeholder('—')->columnSpanFull(),
                ]),
        ]);
    }
}
