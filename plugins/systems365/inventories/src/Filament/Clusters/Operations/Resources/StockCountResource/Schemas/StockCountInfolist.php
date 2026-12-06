<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource;
use Systems365\Inventory\Models\StockCount;

class StockCountInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $lang = StockCountResource::LANG.'.infolist';

        return $schema
            ->components([
                Section::make()
                    ->schema([
                        TextEntry::make('name')
                            ->label(__($lang.'.name'))
                            ->weight('bold'),
                        TextEntry::make('state')
                            ->label(__($lang.'.state'))
                            ->badge(),
                        TextEntry::make('kind')
                            ->label(__($lang.'.kind'))
                            ->formatStateUsing(fn (?string $state): string => __($lang.'.kinds.'.($state === StockCount::CYCLE ? 'cycle' : 'manual'))),
                        TextEntry::make('location.full_name')
                            ->label(__($lang.'.location')),
                        TextEntry::make('counter.name')
                            ->label(__($lang.'.counter'))
                            ->placeholder('—'),
                        TextEntry::make('scheduled_at')
                            ->label(__($lang.'.scheduled-at'))
                            ->date()
                            ->placeholder('—'),
                        TextEntry::make('appliedBy.name')
                            ->label(__($lang.'.applied-by'))
                            ->placeholder('—'),
                        TextEntry::make('applied_at')
                            ->label(__($lang.'.applied-at'))
                            ->dateTime()
                            ->placeholder('—'),
                        TextEntry::make('note')
                            ->label(__($lang.'.note'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(4),
            ])
            ->columns(1);
    }
}
