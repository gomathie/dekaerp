<?php

namespace Systems365\Support\Services;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;

/**
 * One import of one record type from a spreadsheet (Logistics WP-21, D20).
 *
 * The shape is Partner's ContactImporter, made reusable because three record
 * types (drivers, vehicles, opening shipments) needed the same loop: one
 * columns() definition drives the downloadable template and the validation,
 * every row is validated and written on its own, rejected rows are reported
 * by their spreadsheet row number, and the formula guard below runs first.
 *
 * D20 (user, 2026-11-11): a file may come from a DEKA template, an ERPNext
 * export or an Odoo export. Each source is only a heading map onto the same
 * columns (sources()); there is never a second set of rules per source.
 *
 * Every subclass checks the acting user in authorize() before the file is
 * read: imports run from a Filament action, and the super-admin Gate::before
 * skips policies, so the importer repeats the module, permission and
 * membership checks itself and refuses when unsure.
 */
abstract class SpreadsheetImport
{
    /**
     * Rows are imported inside the web request, so the upload is capped (same
     * reason as ContactImporter::MAX_ROWS).
     */
    public const MAX_ROWS = 2000;

    /**
     * A cell starting with one of these is read as a formula by Excel. Such a
     * row is refused, never rewritten: a stored `=cmd|...` would run on the
     * desk of whoever opens a later export. `+` and `-` are deliberately not
     * here: phone numbers start with `+`, and refusing them would reject
     * ordinary data. ContactImporter reads this same list.
     */
    public const FORMULA_TRIGGERS = ['=', '@', "\t", "\r", "\n"];

    public const SOURCE_DEKA = 'deka';

    public const SOURCE_ERPNEXT = 'erpnext';

    public const SOURCE_ODOO = 'odoo';

    /**
     * Extra columns other packages add (for example vehicle documents, WP-14),
     * keyed by importer class, then by extension key.
     *
     * @var array<class-string, array<string, array{columns: array<string, array<string, mixed>>, after: Closure}>>
     */
    protected static array $extensions = [];

    /**
     * The canonical columns, in template order.
     *
     * @return array<string, array{required: bool, rules: string, example: array<int, string>}>
     */
    abstract public static function columns(): array;

    /**
     * Heading aliases per source, normalised (lower case, spaces as
     * underscores) and mapped onto a canonical column. The canonical name is
     * always accepted, so the DEKA template needs no entry.
     *
     * @return array<string, array<string, string>>
     */
    public static function sources(): array
    {
        return [self::SOURCE_DEKA => []];
    }

    /**
     * Refuse the whole import before anything is read. Throw to refuse.
     */
    abstract protected function authorize(): void;

    /**
     * Write one validated row, or return why it was not written.
     *
     * @param  array<string, string>  $attributes
     */
    abstract protected function importRow(array $attributes, int $rowNumber): ?string;

    /**
     * Add columns and a step that runs after each row this importer writes,
     * inside the same transaction. Keyed, so booting twice replaces it.
     *
     * @param  array<string, array{required: bool, rules: string, example: array<int, string>}>  $columns
     * @param  Closure(Model, array<string, string>): void  $after
     */
    public static function extend(string $key, array $columns, Closure $after): void
    {
        static::$extensions[static::class][$key] = ['columns' => $columns, 'after' => $after];
    }

    /**
     * columns() plus every extension's columns.
     *
     * @return array<string, array{required: bool, rules: string, example: array<int, string>}>
     */
    public static function allColumns(): array
    {
        $columns = static::columns();

        foreach (static::$extensions[static::class] ?? [] as $extension) {
            $columns += $extension['columns'];
        }

        return $columns;
    }

    /**
     * @return array<int, string>
     */
    public static function requiredColumns(): array
    {
        return array_keys(array_filter(static::allColumns(), fn (array $column): bool => $column['required']));
    }

    /**
     * The first column whose value would be read as a formula, if any.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function formulaColumnIn(array $attributes): ?string
    {
        foreach ($attributes as $column => $value) {
            $value = (string) $value;

            if ($value === '') {
                continue;
            }

            foreach (self::FORMULA_TRIGGERS as $trigger) {
                if (str_starts_with($value, $trigger)) {
                    return $column;
                }
            }
        }

        return null;
    }

    /**
     * The uploaded file sits in Livewire's temporary folder, whose path does
     * not carry a reliable extension, so the reader is named explicitly.
     */
    public static function readerTypeFor(?string $extension): string
    {
        return match (strtolower((string) $extension)) {
            'csv', 'txt' => ExcelFormat::CSV,
            'xls'        => ExcelFormat::XLS,
            default      => ExcelFormat::XLSX,
        };
    }

    /**
     * @return array{created: int, skipped: int, errors: array<int, string>}
     */
    public function import(string $path, ?string $readerType = null, string $source = self::SOURCE_DEKA): array
    {
        $this->authorize();

        if (! array_key_exists($source, static::sources())) {
            return $this->failure(__('support::spreadsheet-import.errors.unknown-source'));
        }

        $rows = Excel::toArray(new class {}, $path, null, $readerType)[0] ?? [];

        if ($rows === []) {
            return $this->failure(__('support::spreadsheet-import.errors.empty'));
        }

        $map = $this->resolveHeadingMap(array_shift($rows), $source);

        if ($map === []) {
            return $this->failure(__('support::spreadsheet-import.errors.no-columns', [
                'columns' => implode(', ', array_keys(static::allColumns())),
            ]));
        }

        $missing = array_diff(static::requiredColumns(), array_keys($map));

        if ($missing !== []) {
            return $this->failure(__('support::spreadsheet-import.errors.missing-columns', [
                'columns' => implode(', ', $missing),
            ]));
        }

        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            // +2: the heading row was shifted off, and spreadsheets are 1-based.
            $rowNumber = $index + 2;

            if ($this->rowIsBlank($row)) {
                continue;
            }

            if (($created + $skipped) >= static::MAX_ROWS) {
                $errors[] = __('support::spreadsheet-import.errors.max-rows', ['max' => static::MAX_ROWS]);

                break;
            }

            $attributes = $this->extract($row, $map);

            if (($formulaColumn = static::formulaColumnIn($attributes)) !== null) {
                $skipped++;
                $errors[] = __('support::spreadsheet-import.errors.formula', ['row' => $rowNumber, 'column' => $formulaColumn]);

                continue;
            }

            $attributes = $this->normalise($attributes);

            $validator = Validator::make(
                $attributes,
                array_map(fn (array $column): string => $column['rules'], static::allColumns()),
            );

            if ($validator->fails()) {
                $skipped++;
                $errors[] = __('support::spreadsheet-import.errors.row', [
                    'row'    => $rowNumber,
                    'reason' => implode(' ', $validator->errors()->all()),
                ]);

                continue;
            }

            $reason = $this->importRow($attributes, $rowNumber);

            if ($reason === null) {
                $created++;

                continue;
            }

            $skipped++;
            $errors[] = $reason;
        }

        return compact('created', 'skipped', 'errors');
    }

    /**
     * Run every extension's step for a record this importer just wrote.
     *
     * @param  array<string, string>  $attributes
     */
    protected function afterRow(Model $record, array $attributes): void
    {
        foreach (static::$extensions[static::class] ?? [] as $extension) {
            ($extension['after'])($record, $attributes);
        }
    }

    /**
     * Adjust values before validation (dates from Excel serials, yes/no).
     *
     * @param  array<string, string>  $attributes
     * @return array<string, string>
     */
    protected function normalise(array $attributes): array
    {
        return $attributes;
    }

    /**
     * Excel stores a date cell as a day count, and the reader hands it back
     * as a number; a text cell is parsed as written. Anything unreadable is
     * returned unchanged so validation reports it.
     */
    protected static function dateValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (is_numeric($value)) {
            return SpreadsheetDate::excelToDateTimeObject((float) $value)->format('Y-m-d H:i:s');
        }

        return $value;
    }

    /**
     * yes/no, true/false, 1/0 and the empty cell (taken as the default).
     */
    protected static function booleanValue(string $value, bool $default = true): bool
    {
        if ($value === '') {
            return $default;
        }

        return in_array(strtolower($value), ['1', 'yes', 'y', 'true', 'active', 'oui', 'sí', 'si', 'sim', 'ndiyo'], true);
    }

    /**
     * @return array{created: int, skipped: int, errors: array<int, string>}
     */
    protected function failure(string $message): array
    {
        return ['created' => 0, 'skipped' => 0, 'errors' => [$message]];
    }

    /**
     * Headings are matched case-insensitively, with spaces and hyphens read
     * as underscores. The canonical name always wins; then the source's
     * aliases. Unknown columns are ignored, so an export with extra columns
     * still imports.
     *
     * @return array<string, int>
     */
    protected function resolveHeadingMap(mixed $headingRow, string $source): array
    {
        if (! is_array($headingRow)) {
            return [];
        }

        $known = array_keys(static::allColumns());
        $aliases = static::sources()[$source] ?? [];
        $map = [];

        foreach ($headingRow as $position => $heading) {
            $normalised = static::normaliseHeading((string) $heading);

            $column = in_array($normalised, $known, true) ? $normalised : ($aliases[$normalised] ?? null);

            if ($column !== null && in_array($column, $known, true) && ! array_key_exists($column, $map)) {
                $map[$column] = $position;
            }
        }

        return $map;
    }

    public static function normaliseHeading(string $heading): string
    {
        $heading = strtolower(trim($heading));

        // ERPNext data exports mark required headings with an asterisk, and
        // Odoo exports relational columns as "Field/Sub field".
        $heading = rtrim($heading, ' *');

        return (string) preg_replace('/[\s\-\/]+/', '_', $heading);
    }

    /**
     * @param  array<string, int>  $map
     * @return array<string, string>
     */
    protected function extract(mixed $row, array $map): array
    {
        $row = is_array($row) ? $row : [];
        $attributes = [];

        foreach (array_keys(static::allColumns()) as $column) {
            $value = array_key_exists($column, $map) ? ($row[$map[$column]] ?? null) : null;

            $attributes[$column] = trim((string) $value);
        }

        return $attributes;
    }

    protected function rowIsBlank(mixed $row): bool
    {
        if (! is_array($row)) {
            return true;
        }

        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
