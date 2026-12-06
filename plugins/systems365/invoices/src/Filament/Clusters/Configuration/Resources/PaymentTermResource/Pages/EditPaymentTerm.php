<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\PaymentTermResource\Pages;

use Systems365\Account\Filament\Resources\PaymentTermResource\Pages\EditPaymentTerm as BaseEditPaymentTerm;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PaymentTermResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditPaymentTerm extends BaseEditPaymentTerm
{
    use HasRecordNavigationTabs;

    protected static string $resource = PaymentTermResource::class;
}
