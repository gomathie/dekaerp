<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource\Pages;

use Systems365\Account\Filament\Resources\PaymentResource\Pages\ViewPayment as BaseViewPayment;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource;

class ViewPayment extends BaseViewPayment
{
    protected static string $resource = PaymentResource::class;
}
