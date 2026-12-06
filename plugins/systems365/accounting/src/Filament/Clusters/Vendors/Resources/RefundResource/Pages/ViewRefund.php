<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource\Pages;

use Systems365\Account\Filament\Resources\RefundResource\Pages\ViewRefund as BaseViewRefund;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource;

class ViewRefund extends BaseViewRefund
{
    protected static string $resource = RefundResource::class;
}
