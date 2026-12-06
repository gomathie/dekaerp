<?php

namespace Systems365\Account\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Systems365\Account\Enums\AmountType;
use Systems365\Account\Enums\DocumentType;
use Systems365\Account\Models\Tax;
use Systems365\Account\Models\TaxPartition;

/**
 * UF-033 (2026-11-30): TRACE365 had two taxes created before setup copied
 * distribution lines. An invoice using one shows the tax and books it to no
 * account. This lists every such tax so it is found before a document uses
 * it. Read-only: the repair is a deliberate, approved data change.
 */
#[Signature('accounts:check-tax-lines {--company= : Only this company id}')]
#[Description('List taxes that have no distribution lines for invoices or refunds.')]
class CheckTaxDistributionLines extends Command
{
    public function handle(): int
    {
        $missing = $this->taxesWithoutLines();

        if ($missing->isEmpty()) {
            $this->info('Every tax has distribution lines for invoices and refunds.');

            return self::SUCCESS;
        }

        $this->table(
            ['Company', 'Tax id', 'Name', 'Active', 'Missing'],
            $missing->map(fn (array $row): array => [
                $row['company_id'],
                $row['id'],
                $row['name'],
                $row['is_active'] ? 'yes' : 'no',
                implode(', ', $row['missing']),
            ])->all(),
        );

        $this->error($missing->count().' tax(es) would book their amount to no account.');

        return self::FAILURE;
    }

    /**
     * @return Collection<int, array{company_id: ?int, id: int, name: string, is_active: bool, missing: list<string>}>
     */
    public function taxesWithoutLines(): Collection
    {
        // No company context in the console: read every company explicitly.
        $taxes = Tax::withoutGlobalScopes()
            ->where('amount_type', '!=', AmountType::GROUP->value)
            ->when($this->option('company'), fn ($query, $companyId) => $query->where('company_id', (int) $companyId))
            ->orderBy('company_id')
            ->orderBy('id')
            ->get(['id', 'company_id', 'name', 'is_active']);

        $documentsByTax = TaxPartition::withoutGlobalScopes()
            ->whereIn('tax_id', $taxes->pluck('id'))
            ->get(['tax_id', 'document_type'])
            ->groupBy('tax_id')
            ->map(fn (Collection $lines): array => $lines
                ->map(fn ($line): string => $line->document_type instanceof DocumentType ? $line->document_type->value : (string) $line->document_type)
                ->unique()
                ->values()
                ->all());

        return $taxes
            ->map(function (Tax $tax) use ($documentsByTax): array {
                $present = $documentsByTax->get($tax->id, []);

                return [
                    'company_id' => $tax->company_id,
                    'id'         => $tax->id,
                    'name'       => (string) $tax->name,
                    'is_active'  => (bool) $tax->is_active,
                    'missing'    => array_values(array_filter(
                        [DocumentType::INVOICE->value, DocumentType::REFUND->value],
                        fn (string $document): bool => ! in_array($document, $present, true),
                    )),
                ];
            })
            ->filter(fn (array $row): bool => $row['missing'] !== [])
            ->values();
    }
}
