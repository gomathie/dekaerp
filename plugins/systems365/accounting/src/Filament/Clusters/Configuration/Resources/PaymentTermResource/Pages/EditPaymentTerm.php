<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\PaymentTermResource\Pages;

use Systems365\Account\Filament\Resources\PaymentTermResource\Pages\EditPaymentTerm as BaseEditPaymentTerm;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\PaymentTermResource;

class EditPaymentTerm extends BaseEditPaymentTerm
{
    protected static string $resource = PaymentTermResource::class;
}
