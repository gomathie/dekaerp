<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources;

use Filament\Resources\Pages\Page;
use Systems365\Account\Filament\Resources\CreditNoteResource as BaseCreditNoteResource;
use Systems365\Accounting\Filament\Clusters\Customers;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages\CreateCreditNote;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages\EditCreditNote;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages\ListCreditNotes;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages\ManagePayments;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages\ViewCreditNote;
use Systems365\Accounting\Livewire\InvoiceSummary;
use Systems365\Accounting\Models\CreditNote;

class CreditNoteResource extends BaseCreditNoteResource
{
    protected static ?string $model = CreditNote::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static ?string $cluster = Customers::class;

    protected static ?int $navigationSort = 2;

    public static function getModel(): string
    {
        return static::$model ?? CreditNote::class;
    }

    public static function getModelLabel(): string
    {
        return __('accounting::filament/clusters/customers/resources/credit-note.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/customers/resources/credit-note.navigation.title');
    }

    public static function getSummaryComponent()
    {
        return InvoiceSummary::class;
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewCreditNote::class,
            EditCreditNote::class,
            ManagePayments::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'    => ListCreditNotes::route('/'),
            'create'   => CreateCreditNote::route('/create'),
            'edit'     => EditCreditNote::route('/{record}/edit'),
            'view'     => ViewCreditNote::route('/{record}'),
            'payments' => ManagePayments::route('/{record}/payments'),
        ];
    }
}
