<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources;

use Filament\Navigation\NavigationItem;
use Filament\Resources\Pages\Page;
use Systems365\Account\Filament\Resources\PaymentResource as BasePaymentResource;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Pages\ViewJournalEntry;
use Systems365\Accounting\Filament\Clusters\Vendors;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource\Pages\CreatePayment;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource\Pages\EditPayment;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource\Pages\ListPayments;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource\Pages\ManageBills;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource\Pages\ViewPayment;
use Systems365\Accounting\Models\Payment;

class PaymentResource extends BasePaymentResource
{
    protected static ?string $model = Payment::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = Vendors::class;

    public static function getModelLabel(): string
    {
        return __('accounting::filament/clusters/vendors/resources/payment.model-label');
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/vendors/resources/payment.navigation.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return null;
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        $navigationItems = $page->generateNavigationItems([
            ViewPayment::class,
            EditPayment::class,
            ManageBills::class,
        ]);

        if (($record = $page->getRecord())?->move_id) {
            $navigationItems[] = NavigationItem::make(__('accounting::filament/clusters/vendors/resources/payment.record-sub-navigation.journal-entry'))
                ->icon('heroicon-o-receipt-percent')
                ->url(ViewJournalEntry::getUrl(['record' => $record->move_id]));
        }

        return $navigationItems;
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListPayments::route('/'),
            'create' => CreatePayment::route('/create'),
            'view'   => ViewPayment::route('/{record}'),
            'edit'   => EditPayment::route('/{record}/edit'),
            'bills'  => ManageBills::route('/{record}/bills'),
        ];
    }
}
