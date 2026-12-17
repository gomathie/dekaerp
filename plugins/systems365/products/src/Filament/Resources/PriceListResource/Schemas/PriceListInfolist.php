<?php

namespace Systems365\Product\Filament\Resources\PriceListResource\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PriceListInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $lang = 'products::filament/resources/price-list.infolist';

        return $schema
            ->components([
                TextEntry::make('name')->label(__($lang.'.name')),
                TextEntry::make('currency.name')->label(__($lang.'.currency')),
                TextEntry::make('kind')
                    ->label(__($lang.'.kind'))
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? (string) $state),
                TextEntry::make('percentage')
                    ->label(__($lang.'.percentage'))
                    ->visible(fn ($record): bool => filled($record?->percentage)),
                IconEntry::make('is_active')->label(__($lang.'.active'))->boolean(),
                RepeatableEntry::make('items')
                    ->label(__($lang.'.items'))
                    ->schema([
                        TextEntry::make('product.name')->label(__($lang.'.product')),
                        TextEntry::make('min_quantity')->label(__($lang.'.min-quantity')),
                        TextEntry::make('fixed_price')->label(__($lang.'.price')),
                    ])
                    ->columns(3),
            ]);
    }
}
