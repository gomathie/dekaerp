<?php

namespace Systems365\Accounting\Filament\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The DEKA statement template as a file (plan #9 R-4, 2026-11-25). The rows
 * come from BankReconciliation::templateRows(), which checks the journal
 * belongs to the user's company; this class only lays them out.
 */
class StatementTemplateExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithCustomCsvSettings, WithStyles
{
    /**
     * @param  list<list<string>>  $rows
     */
    public function __construct(protected array $rows) {}

    public function array(): array
    {
        return $this->rows;
    }

    /**
     * The byte-order mark makes Excel open the CSV as UTF-8, so an account
     * name with accents survives the round trip.
     *
     * @return array<string, mixed>
     */
    public function getCsvSettings(): array
    {
        return [
            'use_bom'   => true,
            'delimiter' => ',',
        ];
    }

    /**
     * Every column as text: Excel would otherwise turn 2026-11-30 into a
     * date number and drop a reference's leading zeros. The importer reads
     * those too, but text is what the file's rules describe.
     *
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return array_fill_keys(['A', 'B', 'C', 'D', 'E', 'F', 'G'], NumberFormat::FORMAT_TEXT);
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return ['A' => 18, 'B' => 32, 'C' => 18, 'D' => 22, 'E' => 14, 'F' => 14, 'G' => 14];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            'A1:A3' => ['font' => ['bold' => true]],
            'C2:C3' => ['font' => ['bold' => true]],
            'E2'    => ['font' => ['bold' => true]],
            4       => ['font' => ['bold' => true]],
        ];
    }
}
