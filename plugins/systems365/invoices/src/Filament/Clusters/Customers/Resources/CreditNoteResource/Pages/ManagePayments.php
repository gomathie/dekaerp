<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;
use Systems365\Account\Filament\Resources\CreditNoteResource\Pages\ManagePayments as BaseManagePayments;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CreditNoteResource;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ManagePayments extends BaseManagePayments
{
    use HasRecordNavigationTabs;

    protected static string $resource = CreditNoteResource::class;

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => PaymentResource::getUrl('view', ['record' => $record]))
                    ->openUrlInNewTab(false),

                EditAction::make()
                    ->url(fn ($record) => PaymentResource::getUrl('edit', ['record' => $record]))
                    ->openUrlInNewTab(false),
            ])
            ->toolbarActions([]);
    }
}
