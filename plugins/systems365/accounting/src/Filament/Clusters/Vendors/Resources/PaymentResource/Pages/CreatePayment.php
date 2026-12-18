<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource\Pages;

use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Filament\Resources\PaymentResource\Pages\CreatePayment as BaseCreatePayment;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource;

class CreatePayment extends BaseCreatePayment
{
    protected static string $resource = PaymentResource::class;

    protected ?string $partnerType = 'supplier';

    public function mount(): void
    {
        parent::mount();

        $this->data['payment_type'] ??= PaymentType::SEND;

        $this->form->fill($this->data);
    }
}
