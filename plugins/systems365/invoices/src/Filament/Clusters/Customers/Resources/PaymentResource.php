<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources;

use Filament\Resources\Pages\Page;
use Systems365\Account\Filament\Resources\PaymentResource as BasePaymentResource;
use Systems365\Invoice\Filament\Clusters\Customers;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource\Pages\CreatePayment;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource\Pages\EditPayment;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource\Pages\ListPayments;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource\Pages\ManageInvoices;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource\Pages\ViewPayment;
use Systems365\Invoice\Models\Payment;

class PaymentResource extends BasePaymentResource
{
    protected static ?string $model = Payment::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?int $navigationSort = 4;

    protected static ?string $cluster = Customers::class;

    public static function getModelLabel(): string
    {
        return __('invoices::filament/clusters/customers/resources/payment.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('invoices::filament/clusters/customers/resources/payment.navigation.title');
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewPayment::class,
            EditPayment::class,
            ManageInvoices::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'    => ListPayments::route('/'),
            'create'   => CreatePayment::route('/create'),
            'view'     => ViewPayment::route('/{record}'),
            'edit'     => EditPayment::route('/{record}/edit'),
            'invoices' => ManageInvoices::route('/{record}/invoices'),
        ];
    }
}
