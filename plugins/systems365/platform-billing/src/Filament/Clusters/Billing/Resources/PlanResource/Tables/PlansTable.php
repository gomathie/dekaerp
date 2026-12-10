<?php

namespace Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource\Actions\PlanRecordActions;
use Systems365\PlatformBilling\Models\Plan;

class PlansTable
{
    protected static string $lang = 'platform-billing::filament/billing.plans';

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__(static::$lang.'.columns.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__(static::$lang.'.columns.code'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__(static::$lang.'.columns.active'))
                    ->boolean(),
                TextColumn::make('seat_limit')
                    ->label(__(static::$lang.'.columns.seats'))
                    ->placeholder(__(static::$lang.'.infolist.unlimited')),
                TextColumn::make('prices_count')
                    ->counts('prices')
                    ->label(__(static::$lang.'.columns.prices')),
            ])
            ->recordActions([
                ViewAction::make()
                    // Why (user, 2026-12-10): open the record beside the list instead of
                    // leaving it. The list page drops the default link to the view page
                    // (getDefaultActionUrl), and the panel carries the same buttons.
                    ->slideOver()
                    ->extraModalFooterActions(fn (Plan $record): array => PlanRecordActions::make($record)),
            ])
            ->defaultSort('name')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading(__(static::$lang.'.empty'));
    }
}
