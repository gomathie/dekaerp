<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources\RefundResource\Pages;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ListInvoices as BaseListInvoices;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\RefundResource;
use Systems365\TableViews\Filament\Components\PresetView;
use Systems365\TableViews\Filament\Concerns\HasTableViews;

class ListRefunds extends BaseListInvoices
{
    use HasTableViews;

    protected static string $resource = RefundResource::class;

    public function getPresetTableViews(): array
    {
        $predefinedViews = parent::getPresetTableViews();

        return [
            'in_refund' => PresetView::make(__('Refunds'))
                ->favorite()
                ->setAsDefault()
                ->icon('heroicon-s-receipt-percent')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('move_type', MoveType::IN_REFUND)),
            ...Arr::except($predefinedViews, ['invoice', 'in_refund']),
        ];
    }
}
