<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\PaymentTermResource\Pages;

use Systems365\Account\Filament\Resources\PaymentTermResource\Pages\ListPaymentTerms as BaseListPaymentTerms;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PaymentTermResource;

class ListPaymentTerms extends BaseListPaymentTerms
{
    protected static string $resource = PaymentTermResource::class;
}
