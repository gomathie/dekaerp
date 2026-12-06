<?php

namespace Systems365\Account\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\AmountType;
use Systems365\Account\Enums\TypeTaxUse;
use Systems365\Account\Models\TaxGroup;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

class TaxSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('accounts_taxes')->delete();

        $user = User::first();

        $company = Company::first();

        $taxGroup = TaxGroup::first();

        $taxes = [
            [
                'company_id'                       => $company?->id,
                'sort'                             => 1,
                'tax_group_id'                     => $taxGroup?->id,
                'cash_basis_transition_account_id' => null,
                'country_id'                       => 233,
                'creator_id'                       => $user?->id,
                'type_tax_use'                     => TypeTaxUse::SALE,
                'tax_scope'                        => null,
                'amount_type'                      => AmountType::PERCENT,
                'price_include_override'           => null,
                'tax_exigibility'                  => 'on_invoice',
                'name'                             => '15 %',
                'description'                      => '<p>CESS 5%</p>',
                'invoice_label'                    => 'Tax 15 %',
                'invoice_legal_notes'              => null,
                'amount'                           => 15,
                'is_active'                        => true,
                'include_base_amount'              => true,
                'is_base_affected'                 => false,
                'analytic'                         => null,
                'created_at'                       => now(),
                'updated_at'                       => now(),
                'formula'                          => 'price_unit * 0.10',
            ], [
                'company_id'                       => $company?->id,
                'sort'                             => 1,
                'tax_group_id'                     => $taxGroup?->id,
                'cash_basis_transition_account_id' => null,
                'country_id'                       => 233,
                'creator_id'                       => $user?->id,
                'type_tax_use'                     => TypeTaxUse::PURCHASE,
                'tax_scope'                        => null,
                'amount_type'                      => AmountType::PERCENT,
                'price_include_override'           => null,
                'tax_exigibility'                  => 'on_invoice',
                'name'                             => '15 %',
                'description'                      => null,
                'invoice_label'                    => 'Tax 15 %',
                'invoice_legal_notes'              => null,
                'amount'                           => 15,
                'is_active'                        => true,
                'include_base_amount'              => true,
                'is_base_affected'                 => false,
                'analytic'                         => null,
                'created_at'                       => now(),
                'updated_at'                       => now(),
                'formula'                          => 'price_unit * 0.10',
            ],
        ];

        DB::table('accounts_taxes')->insert($taxes);
    }
}
