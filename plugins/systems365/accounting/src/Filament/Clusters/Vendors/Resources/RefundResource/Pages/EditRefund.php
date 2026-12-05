<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource\Pages;

use Systems365\Account\Filament\Resources\RefundResource\Pages\EditRefund as BaseEditRefund;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource;

class EditRefund extends BaseEditRefund
{
    protected static string $resource = RefundResource::class;
}
