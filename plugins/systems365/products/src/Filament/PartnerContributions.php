<?php

namespace Systems365\Product\Filament;

use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Systems365\Partner\Filament\Resources\PartnerResource\Support\PartnerSchemaRegistry;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Models\CustomerPriceList;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Support\ProductsAccess;

/**
 * Price list on the contact form (plan 11 PL-4 / PL-D6). Partners never
 * names Products. The assignment is per company, so a shared contact can
 * buy at a different list in each company.
 */
class PartnerContributions
{
    /**
     * packageBooted() can run more than once and SchemaRegistry is static.
     * A second register() would draw the field twice.
     */
    protected static bool $registered = false;

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        PartnerSchemaRegistry::form('general.after', fn (): array => [static::field()]);
    }

    protected static function field(): Select
    {
        return Select::make('price_list_id')
            ->label(__('products::filament/resources/price-list.customer'))
            ->options(fn (): array => PriceList::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->searchable()
            ->nullable()
            ->dehydrated(false)
            ->visible(function (): bool {
                // Fail closed: a role that cannot read price lists or update
                // the contact must not see or write the assignment.
                $user = auth()->user();

                if (! ProductsAccess::enabledForCurrent() || ! $user) {
                    return false;
                }

                $mayReadLists = $user->can('view_any_product_price::list');
                $mayUpdate = $user->can('update_partner_partner')
                    || $user->can('update_contact_partner');

                return $mayReadLists && $mayUpdate;
            })
            ->afterStateHydrated(function (Select $component, ?Partner $record): void {
                if (! $record) {
                    return;
                }

                $companyId = (int) ($record->company_id ?: current_company_id());
                $listId = CustomerPriceList::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('partner_id', $record->id)
                    ->value('price_list_id');

                $component->state($listId);
            })
            ->saveRelationshipsUsing(function (Partner $record, mixed $state): void {
                if (! auth()->user()?->can('view_any_product_price::list')) {
                    return;
                }

                $companyId = (int) ($record->company_id ?: current_company_id());

                $existing = CustomerPriceList::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('partner_id', $record->id)
                    ->first();

                if (blank($state)) {
                    $existing?->delete();

                    return;
                }

                $list = PriceList::withoutGlobalScopes()
                    ->whereKey((int) $state)
                    ->where('company_id', $companyId)
                    ->first();

                if (! $list) {
                    return;
                }

                if ($existing) {
                    $existing->forceFill(['price_list_id' => $list->id])->save();

                    return;
                }

                CustomerPriceList::query()->create([
                    'partner_id'    => $record->id,
                    'price_list_id' => $list->id,
                ]);
            });
    }
}
