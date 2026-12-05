<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources;

use BackedEnum;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Systems365\Purchase\Enums\RequisitionType;
use Systems365\Purchase\Filament\Admin\Clusters\Orders;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages\CreateQuotation;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages\EditQuotation;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages\ListQuotations;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages\ManageBills;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages\ManageReceipts;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages\ViewQuotation;
use Systems365\Purchase\Models\Quotation;
use Systems365\Purchase\Models\RequisitionLine;

class QuotationResource extends OrderResource
{
    protected static ?string $model = Quotation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentText;

    /*
     * One purchase-order list for everything (TRACE365, user 2026-11-30): a
     * draft sat here while confirmed orders sat under Purchase Orders, so a
     * new order and the old ones were never on the same screen. The pages
     * stay, so existing links keep working; the menu item and the duplicate
     * search results go.
     */
    protected static bool $shouldRegisterNavigation = false;

    protected static bool $isGloballySearchable = false;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = Orders::class;

    public static function getNavigationLabel(): string
    {
        return __('purchases::filament/admin/clusters/orders/resources/quotation.navigation.title');
    }

    public static function getModelLabel(): string
    {
        return __('purchases::filament/admin/clusters/orders/resources/quotation.navigation.title');
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewQuotation::class,
            EditQuotation::class,
            ManageBills::class,
            ManageReceipts::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'      => ListQuotations::route('/'),
            'create'     => CreateQuotation::route('/create'),
            'view'       => ViewQuotation::route('/{record}'),
            'edit'       => EditQuotation::route('/{record}/edit'),
            'bills'      => ManageBills::route('/{record}/bills'),
            'operations' => ManageReceipts::route('/{record}/receipts'),
        ];
    }

    protected static function getAgreementDefaultQuantity(RequisitionLine $line): float|int
    {
        $type = $line->requisition?->type;

        if ($type == RequisitionType::BLANKET_ORDER->value) {
            return (float) 0;
        }

        return (float) ($line->ordered_qty ?? 0);
    }
}
