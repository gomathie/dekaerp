<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\PaymentTermResource\Pages;

use Systems365\Account\Filament\Resources\PaymentTermResource\Pages\ManagePaymentDueTerm as BaseManagePaymentDueTerm;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PaymentTermResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ManagePaymentDueTerm extends BaseManagePaymentDueTerm
{
    use HasRecordNavigationTabs;

    protected static string $resource = PaymentTermResource::class;
}
