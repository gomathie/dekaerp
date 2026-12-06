<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource\Pages;

use Systems365\Account\Filament\Resources\PaymentResource\Pages\EditPayment as BaseEditPayment;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource;

class EditPayment extends BaseEditPayment
{
    protected static string $resource = PaymentResource::class;
}
