<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\PaymentResource\Pages;

use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Filament\Resources\PaymentResource\Pages\CreatePayment as BaseCreatePayment;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\PaymentResource;

class CreatePayment extends BaseCreatePayment
{
    protected static string $resource = PaymentResource::class;

    protected ?string $partnerType = 'customer';

    public bool $allocatesOpenInvoices = true;

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }

    public function mount(): void
    {
        parent::mount();

        $this->data['payment_type'] ??= PaymentType::RECEIVE;

        $this->form->fill($this->data);
    }
}
