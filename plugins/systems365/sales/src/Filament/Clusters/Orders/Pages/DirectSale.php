<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource as CustomerInvoiceResource;
use Systems365\Sale\Filament\Clusters\Orders;

/**
 * "Direct sale" in the Sales menu, after Customers (user, 2026-12-11).
 *
 * It is only a link: it opens the same invoice form as "New direct sale" on
 * the Orders and Invoices lists, which makes the order, delivery and payment
 * in one save. Sales has no second sale path, so do not build a form here.
 *
 * It has no Shield permission of its own (excluded in the plugin's Shield
 * config): who may open it is exactly who may create a customer invoice in
 * a company with the Invoices module. The Orders cluster adds the Sales
 * module switch.
 */
class DirectSale extends Page
{
    protected string $view = 'filament-panels::pages.page';

    protected static ?string $cluster = Orders::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'direct-sale';

    public static function canAccess(): bool
    {
        return Orders::canAccess()
            && CustomerInvoiceResource::canAccess()
            && CustomerInvoiceResource::canCreate();
    }

    /**
     * The menu goes straight to the invoice form, so a click is one request.
     */
    public static function getNavigationUrl(): string
    {
        return static::invoiceFormUrl();
    }

    /**
     * Someone who opens this page's own address (bookmark, history) lands on
     * the same form. canAccess() has already been checked by Filament.
     */
    public function mount(): void
    {
        $this->redirect(static::invoiceFormUrl());
    }

    public static function invoiceFormUrl(): string
    {
        return CustomerInvoiceResource::getUrl('create', ['direct_sale' => 1]);
    }

    public static function getNavigationLabel(): string
    {
        return __('sales::filament/clusters/orders.direct-sale.title');
    }

    public function getTitle(): string
    {
        return __('sales::filament/clusters/orders.direct-sale.title');
    }
}
