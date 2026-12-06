<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Settings\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Systems365\Purchase\Models\CompanySetting;
use Systems365\Purchase\Settings\OrderSettings;
use Systems365\Purchase\Support\PurchasesAccess;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;

class ManageOrders extends SettingsPage
{
    public static function canAccess(): bool
    {
        return PurchasesAccess::enabledForCurrent()
            && static::hasPagePermission();
    }

    use ChecksPagePermission;
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $slug = 'purchase/manage-orders';

    protected static string|\UnitEnum|null $navigationGroup = 'Purchase';

    protected static ?int $navigationSort = 1;

    protected static string $settings = OrderSettings::class;

    protected static ?string $cluster = Settings::class;

    protected static function getPagePermission(): ?string
    {
        return 'page_purchase_manage_orders';
    }

    public function getBreadcrumbs(): array
    {
        return [
            __('purchases::filament/admin/clusters/settings/pages/manage-orders.title'),
        ];
    }

    public function getTitle(): string
    {
        return __('purchases::filament/admin/clusters/settings/pages/manage-orders.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('purchases::filament/admin/clusters/settings/pages/manage-orders.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Toggle::make('enable_order_approval')
                            ->label(__('purchases::filament/admin/clusters/settings/pages/manage-orders.form.enable-order-approval'))
                            ->helperText(__('purchases::filament/admin/clusters/settings/pages/manage-orders.form.enable-order-approval-helper-text'))
                            ->live(),
                        TextInput::make('order_validation_amount')
                            ->label(__('purchases::filament/admin/clusters/settings/pages/manage-orders.form.min-amount'))
                            ->inlineLabel()
                            ->numeric()
                            ->default(0)
                            ->required()
                            ->visible(fn (Get $get): bool => $get('enable_order_approval')),
                    ]),

                Toggle::make('enable_lock_confirmed_orders')
                    ->label(__('purchases::filament/admin/clusters/settings/pages/manage-orders.form.enable-lock-confirmed-orders'))
                    ->helperText(__('purchases::filament/admin/clusters/settings/pages/manage-orders.form.enable-lock-confirmed-orders-helper-text')),

                Toggle::make('enable_purchase_agreements')
                    ->label(__('purchases::filament/admin/clusters/settings/pages/manage-orders.form.enable-purchase-agreements'))
                    ->helperText(__('purchases::filament/admin/clusters/settings/pages/manage-orders.form.enable-purchase-agreements-helper-text')),

                Toggle::make('goods_received_on_confirm')
                    ->label(__('purchases::filament/admin/clusters/settings/pages/manage-orders.form.goods-received-on-confirm'))
                    ->helperText(__('purchases::filament/admin/clusters/settings/pages/manage-orders.form.goods-received-on-confirm-helper-text')),
            ]);
    }

    /**
     * "Goods received" starts ticked or not, per company (TRACE365, user
     * 2026-11-30). It is not an OrderSettings field: those are shared by
     * every company. It lives in purchases_company_settings and is read and
     * written for the current company only.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $companyId = current_company_id();

        $data['goods_received_on_confirm'] = $companyId
            ? CompanySetting::forCompany($companyId)->goods_received_on_confirm
            : true;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $value = (bool) ($data['goods_received_on_confirm'] ?? true);
        unset($data['goods_received_on_confirm']);

        if ($companyId = current_company_id()) {
            $setting = CompanySetting::forCompany($companyId);
            $setting->goods_received_on_confirm = $value;
            $setting->save();
        }

        return $data;
    }
}
