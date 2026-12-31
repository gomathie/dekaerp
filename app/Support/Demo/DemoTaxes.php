<?php

namespace App\Support\Demo;

use Systems365\Account\Enums\AmountType;
use Systems365\Account\Enums\TaxIncludeOverride;
use Systems365\Account\Enums\TypeTaxUse;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Tax;
use Systems365\Account\Models\TaxGroup;
use Systems365\Account\Models\TaxPartition;

/** Create the profile's sale tax from this company's own chart distribution. */
class DemoTaxes
{
    public function run(DemoPopulator $demo): string
    {
        $config = $demo->profile()->extras()['sale_tax'] ?? null;
        $companyId = (int) $demo->company()->id;

        if (! $config) {
            return 'skipped: this profile has no configured sale tax.';
        }

        if ($this->find($demo)) {
            return 'skipped: the demo sale tax already exists.';
        }

        if (Tax::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $config['name'])->exists()) {
            throw new \RuntimeException('The demo tax name is already in use by a different tax.');
        }

        $source = Tax::withoutGlobalScopes()->where('company_id', $companyId)
            ->where('amount_type', AmountType::PERCENT->value)
            ->where('type_tax_use', TypeTaxUse::SALE->value)
            ->orderBy('id')->first();

        if (! $source) {
            throw new \RuntimeException('No company sale tax to copy: run the accounting section first.');
        }

        $partitions = TaxPartition::withoutGlobalScopes()->where('company_id', $companyId)->where('tax_id', $source->id)->orderBy('sort')->get();

        if ($partitions->isEmpty()) {
            throw new \RuntimeException('The company sale tax has no distribution lines.');
        }

        $this->assertOwnDistribution($source, $companyId);

        $tax = $source->replicate();
        $tax->forceFill([
            'name'                             => $config['name'],
            'invoice_label'                    => $config['name'],
            'amount'                           => $config['rate'],
            'country_id'                       => $demo->company()->country_id,
            'description'                      => null,
            'invoice_legal_notes'              => null,
            'formula'                          => null,
            'cash_basis_transition_account_id' => null,
            'tax_exigibility'                  => 'on_invoice',
            'creator_id'                       => $demo->user()->id,
            'price_include_override'           => TaxIncludeOverride::TAX_EXCLUDED,
            'is_active'                        => true,
        ])->save();

        foreach ($partitions as $partition) {
            $copy = $partition->replicate();
            $copy->forceFill(['tax_id' => $tax->id, 'company_id' => $companyId, 'creator_id' => $demo->user()->id])->save();
        }

        TaxPartition::validateRepartitionLines($tax->id);

        return 'demo sale tax and its distribution created.';
    }

    public function find(DemoPopulator $demo): ?Tax
    {
        $config = $demo->profile()->extras()['sale_tax'] ?? null;

        $tax = $config ? Tax::withoutGlobalScopes()->where('company_id', $demo->company()->id)
            ->where('name', $config['name'])->where('type_tax_use', TypeTaxUse::SALE->value)
            ->where('amount_type', AmountType::PERCENT->value)->where('amount', $config['rate'])
            ->where('country_id', $demo->company()->country_id)->where('is_active', true)
            ->where('tax_exigibility', 'on_invoice')->whereNull('cash_basis_transition_account_id')
            ->where('price_include_override', TaxIncludeOverride::TAX_EXCLUDED->value)->first() : null;

        if ($tax) {
            $this->assertOwnDistribution($tax, (int) $demo->company()->id);
        }

        return $tax;
    }

    protected function assertOwnDistribution(Tax $tax, int $companyId): void
    {
        if ($tax->tax_group_id && ! TaxGroup::withoutGlobalScopes()->whereKey($tax->tax_group_id)->where('company_id', $companyId)->exists()) {
            throw new \RuntimeException('The company sale tax group does not belong to this company.');
        }

        $partitions = TaxPartition::withoutGlobalScopes()->where('tax_id', $tax->id)->get();
        if ($partitions->isEmpty() || $partitions->contains(fn (TaxPartition $line): bool => (int) $line->company_id !== $companyId)) {
            throw new \RuntimeException('The company sale tax has invalid distribution lines.');
        }

        foreach ($partitions as $partition) {
            if ($partition->account_id && ! Account::withoutGlobalScopes()->whereKey($partition->account_id)
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('accounts_account_companies')
                    ->whereColumn('accounts_account_companies.account_id', 'accounts_accounts.id')
                    ->where('accounts_account_companies.company_id', $companyId))->exists()) {
                throw new \RuntimeException('A sale tax distribution account does not belong to this company.');
            }
        }

        TaxPartition::validateRepartitionLines($tax->id);
    }
}
