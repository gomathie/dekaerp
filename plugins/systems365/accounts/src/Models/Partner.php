<?php

namespace Systems365\Account\Models;

use Systems365\Account\Casts\CompanyProperty;
use Systems365\Account\Database\Factories\PartnerFactory;
use Systems365\Partner\Database\Factories\PartnerFactory as BasePartnerFactory;
use Systems365\Partner\Models\Partner as BasePartner;
use Systems365\Support\Models\Currency;

class Partner extends BasePartner
{
    public function __construct(array $attributes = [])
    {
        $this->mergeFillable([
            'message_bounce',
            'supplier_rank',
            'customer_rank',
            'invoice_warning',
            'autopost_bills',
            'credit_limit',
            'ignore_abnormal_invoice_date',
            'ignore_abnormal_invoice_amount',
            'invoice_sending_method',
            'invoice_edi_format_store',
            'trust',
            'invoice_warn_msg',
            'debit_limit',
            'peppol_endpoint',
            'peppol_eas',
            'sale_warn',
            'comment',
            'sale_warn_msg',
            'property_account_payable_id',
            'property_account_receivable_id',
            'property_account_position_id',
            'property_payment_term_id',
            'property_supplier_payment_term_id',
            'property_outbound_payment_method_line_id',
            'property_inbound_payment_method_line_id',
            'default_currency_id',
        ]);

        parent::__construct($attributes);
    }

    public function companyPropertyValue(string $field, ?int $companyId = null): mixed
    {
        return CompanyProperty::valueFor($this, PartnerCompanyProperty::class, 'partner_id', $field, $companyId);
    }

    public function propertyAccountPayable()
    {
        return $this->belongsTo(Account::class, 'property_account_payable_id');
    }

    public function propertyAccountReceivable()
    {
        return $this->belongsTo(Account::class, 'property_account_receivable_id');
    }

    public function propertyAccountPosition()
    {
        return $this->belongsTo(FiscalPosition::class, 'property_account_position_id');
    }

    /**
     * The currency this contact's invoices, bills and purchase orders open
     * in (DocumentCurrency). Null: the journal's or the company's currency.
     */
    public function defaultCurrency()
    {
        return $this->belongsTo(Currency::class, 'default_currency_id');
    }

    public function propertyPaymentTerm()
    {
        return $this->belongsTo(PaymentTerm::class, 'property_payment_term_id');
    }

    public function propertySupplierPaymentTerm()
    {
        return $this->belongsTo(PaymentTerm::class, 'property_supplier_payment_term_id');
    }

    public function propertyOutboundPaymentMethodLine()
    {
        return $this->belongsTo(PaymentMethodLine::class, 'property_outbound_payment_method_line_id');
    }

    public function propertyInboundPaymentMethodLine()
    {
        return $this->belongsTo(PaymentMethodLine::class, 'property_inbound_payment_method_line_id');
    }

    protected static function newFactory(): BasePartnerFactory
    {
        return PartnerFactory::new();
    }
}
