<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource\Pages;

use Systems365\Account\Filament\Resources\RefundResource\Pages\CreateRefund as BaseCreateRefund;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource;

class CreateRefund extends BaseCreateRefund
{
    protected static string $resource = RefundResource::class;
}
