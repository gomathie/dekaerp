<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\PaymentTermResource\Pages;

use Systems365\Account\Filament\Resources\PaymentTermResource\Pages\CreatePaymentTerm as BaseCreatePaymentTerm;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PaymentTermResource;

class CreatePaymentTerm extends BaseCreatePaymentTerm
{
    protected static string $resource = PaymentTermResource::class;

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }
}
