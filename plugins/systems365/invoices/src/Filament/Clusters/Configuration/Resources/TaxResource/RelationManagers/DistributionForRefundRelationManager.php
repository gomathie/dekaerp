<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Systems365\Account\Enums\DocumentType;
use Systems365\Account\Traits\TaxPartition;

class DistributionForRefundRelationManager extends RelationManager
{
    use TaxPartition;

    protected static string $relationship = 'refundRepartitionLines';

    protected static ?string $title = 'Distribution for Refund';

    public function getDocumentType(): string
    {
        return DocumentType::INVOICE->value;
    }
}
