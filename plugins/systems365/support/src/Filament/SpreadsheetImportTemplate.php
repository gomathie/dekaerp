<?php

namespace Systems365\Support\Filament;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Systems365\Support\Services\SpreadsheetImport;

/**
 * The DEKA template offered beside a spreadsheet import, built from the
 * importer's own columns, so the template and the validation cannot drift
 * (the ContactTemplateExport rule). Headings stay the machine keys: the file
 * comes back as input, and a translated heading would not import.
 */
class SpreadsheetImportTemplate implements FromArray, WithCustomCsvSettings, WithHeadings, WithStyles
{
    /**
     * @param  class-string<SpreadsheetImport>  $importer
     */
    public function __construct(protected string $importer) {}

    /**
     * The byte-order mark makes Excel open the CSV as UTF-8.
     *
     * @return array<string, mixed>
     */
    public function getCsvSettings(): array
    {
        return ['use_bom' => true, 'delimiter' => ','];
    }

    public function headings(): array
    {
        return array_keys($this->importer::allColumns());
    }

    public function array(): array
    {
        $columns = array_values($this->importer::allColumns());

        return array_map(
            fn (int $example): array => array_map(fn (array $column): string => $column['example'][$example] ?? '', $columns),
            [0, 1],
        );
    }

    public function styles(Worksheet $sheet): array
    {
        $styles = [1 => ['font' => ['bold' => true]]];
        $required = $this->importer::requiredColumns();

        foreach (array_keys($this->importer::allColumns()) as $index => $column) {
            if (in_array($column, $required, true)) {
                $styles[Coordinate::stringFromColumnIndex($index + 1).'1'] = ['font' => ['bold' => true, 'color' => ['rgb' => 'B91C1C']]];
            }
        }

        return $styles;
    }
}
