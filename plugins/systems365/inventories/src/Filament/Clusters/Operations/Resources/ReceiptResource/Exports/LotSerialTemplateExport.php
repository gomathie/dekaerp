<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Systems365\Inventory\Services\LotSerialImporter;

class LotSerialTemplateExport implements FromArray, WithHeadings
{
    public function array(): array
    {
        return [[
            'LOT-001',
            '1',
            '',
        ]];
    }

    public function headings(): array
    {
        return array_keys(LotSerialImporter::columns());
    }
}
