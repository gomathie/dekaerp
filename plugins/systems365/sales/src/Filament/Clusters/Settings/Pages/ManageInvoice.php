<?php

namespace Systems365\Sale\Filament\Clusters\Settings\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Radio;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Schema;
use Systems365\Account\Enums\InvoicePolicy;
use Systems365\Sale\Settings\InvoiceSettings;
use Systems365\Sale\Support\SalesAccess;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use UnitEnum;

class ManageInvoice extends SettingsPage
{
    public static function canAccess(): bool
    {
        return SalesAccess::enabledForCurrent()
            && static::hasPagePermission();
    }

    use ChecksPagePermission;
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $slug = 'sale/manage-invoicing';

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 2;

    protected static string $settings = InvoiceSettings::class;

    protected static ?string $cluster = Settings::class;

    protected static function getPagePermission(): ?string
    {
        return 'page_sale_manage_invoice';
    }

    public function getBreadcrumbs(): array
    {
        return [
            __('sales::filament/clusters/settings/pages/manage-invoice.breadcrumb'),
        ];
    }

    public function getTitle(): string
    {
        return __('sales::filament/clusters/settings/pages/manage-invoice.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('sales::filament/clusters/settings/pages/manage-invoice.navigation.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Radio::make('invoice_policy')
                    ->options(InvoicePolicy::class)
                    ->default('delivery')
                    ->label(__('sales::filament/clusters/settings/pages/manage-invoice.form.invoice-policy.label'))
                    ->helperText(__('sales::filament/clusters/settings/pages/manage-invoice.form.invoice-policy.label-help'))
                    ->enum(InvoicePolicy::class),
            ]);
    }
}
