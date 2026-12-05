<?php

namespace Systems365\Inventory\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\OperationType as OperationTypeEnum;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Receipt;
use Systems365\Inventory\Policies\ReceiptPolicy;
use Systems365\PluginManager\Support\PluginEntitlement;

class LotSerialImporter
{
    public const MAX_ROWS = 500;

    public const MAX_FILE_KILOBYTES = 2048;

    /** Why: these prefixes can execute as formulas when exported; plus and minus remain valid supplier number prefixes. */
    public const FORMULA_TRIGGERS = ['=', '@', "\t", "\r", "\n"];

    /**
     * The headings are machine-readable because staff upload the example
     * file back into the same form. Keep paste and file columns aligned.
     *
     * @return array<string, array{required: bool, example: string}>
     */
    public static function columns(): array
    {
        return [
            'number'         => ['required' => true, 'example' => 'LOT-001'],
            'quantity'       => ['required' => false, 'example' => '1'],
            'expiration_date'=> ['required' => false, 'example' => ''],
        ];
    }

    /**
     * @return array{imported: int, line: string, quantity: float, planned: float, over: float, unit: string}
     */
    public function import(Receipt $receipt, int $moveId, ?string $paste = null, ?string $filePath = null): array
    {
        /** Why: one source avoids silently ignoring pasted or uploaded rows. */
        if (($paste === null) === ($filePath === null)) {
            $this->refuse('paste', 'one-source', $this->lineName($receipt));
        }

        return DB::transaction(function () use ($receipt, $moveId, $paste, $filePath): array {
            $receipt = Receipt::withoutGlobalScopes()
                ->whereKey($receipt->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertReceiptAccess($receipt);

            /** Why: drafts have not entered the receiving flow; done or cancelled receipts cannot be changed. */
            if (in_array($receipt->state, [OperationState::DRAFT, OperationState::CANCELED, OperationState::DONE], true)) {
                $this->refuse('receipt', 'closed', $receipt->name);
            }

            $move = Move::withoutGlobalScopes()
                ->with(['lines.lot', 'lines.uom', 'uom', 'product.uom'])
                ->whereKey($moveId)
                ->where('operation_id', $receipt->getKey())
                ->where('company_id', $receipt->company_id)
                ->lockForUpdate()
                ->first();

            if (! $move) {
                throw ValidationException::withMessages([
                    'move_id' => __('inventories::services/lot-serial-import.errors.line-not-found'),
                ]);
            }

            $product = Product::withoutGlobalScopes()
                ->whereKey($move->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lineName = $this->lineName($move);

            if ((int) $product->company_id !== (int) $receipt->company_id) {
                $this->refuse('company', 'company', $lineName);
            }

            if (! in_array($product->tracking, [ProductTracking::LOT, ProductTracking::SERIAL], true)) {
                $this->refuse('move_id', 'untracked', $lineName);
            }

            $operationType = $receipt->operationType()->withoutGlobalScopes()->first();

            if (! $operationType || $operationType->type !== OperationTypeEnum::INCOMING) {
                $this->refuse('move_id', 'not-receipt', $lineName);
            }

            if (! $operationType->use_create_lots && ! $operationType->use_existing_lots) {
                $this->refuse('move_id', 'tracking-disabled', $lineName);
            }

            $rows = $filePath !== null
                ? $this->fileRows($filePath, $lineName)
                : $this->pasteRows((string) $paste, $lineName);

            $rows = $this->validateRows($rows, $product->tracking, $product, $lineName);

            $existingLines = MoveLine::withoutGlobalScopes()
                ->with('lot')
                ->where('move_id', $move->getKey())
                ->lockForUpdate()
                ->get();

            $trackedLines = $existingLines->filter(fn (MoveLine $line): bool => $line->lot_id || filled($line->lot_name));
            $emptyLines = $existingLines->reject(fn (MoveLine $line): bool => $line->lot_id || filled($line->lot_name));

            $existingNumbers = $trackedLines
                ->map(fn (MoveLine $line): ?string => $line->lot?->name ?? $line->lot_name)
                ->filter()
                ->map(fn (string $number): string => mb_strtolower(trim($number)))
                ->all();

            if ($product->tracking === ProductTracking::SERIAL) {
                foreach ($rows as $row) {
                    if (in_array($row['key'], $existingNumbers, true)) {
                        $this->refuse('paste', 'duplicate-existing', $lineName, $row['row']);
                    }
                }
            }

            /** Why: repeated lot rows are one lot with a summed quantity; serial rows stay distinct. */
            $rows = $this->groupLotRows($rows, $product->tracking, $lineName);

            $newQuantity = array_sum(array_column($rows, 'quantity'));
            $pickedEmptyQuantity = $emptyLines
                ->where('is_picked', true)
                ->sum(fn (MoveLine $line): float => (float) $line->uom->computeQuantity($line->qty, $product->uom, round: false));

            /** Why: replacing blank placeholders must retain a quantity the receiver already picked. */
            if (float_compare($newQuantity, $pickedEmptyQuantity, precisionRounding: $product->uom->rounding) < 0) {
                $this->refuse('paste', 'below-picked-quantity', $lineName);
            }

            if ($product->tracking === ProductTracking::SERIAL) {
                $this->assertNoDuplicateSerials($rows, $product->getKey(), (int) $receipt->company_id, $lineName);
            }

            if (! $operationType->use_create_lots) {
                foreach ($rows as $row) {
                    $exists = Lot::withoutGlobalScopes()
                        ->where('product_id', $product->getKey())
                        ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $receipt->company_id))
                        ->whereRaw(db_dialect()->caseInsensitiveEquals('name'), [$row['number']])
                        ->exists();

                    if (! $exists) {
                        $this->refuse('paste', 'lot-creation-disabled', $lineName, $row['row']);
                    }
                }
            }

            $previousQuantity = $trackedLines->sum(
                fn (MoveLine $line): float => (float) $line->uom->computeQuantity($line->qty, $product->uom, round: false)
            );
            $quantity = round($previousQuantity + $newQuantity, 4);
            $planned = (float) $move->product_qty;
            $over = max(0, round($quantity - $planned, 4));

            foreach ($rows as $row) {
                $lot = $this->lotFor($product, (int) $receipt->company_id, $row, $operationType->use_create_lots, $lineName);

                $lineAttributes = $product->tracking === ProductTracking::SERIAL
                    ? array_merge($move->buildLineAttributes(0), ['qty' => 1, 'uom_id' => $product->uom_id])
                    : $move->buildLineAttributes($row['quantity']);

                $lineAttributes['lot_name'] = $lot->name;
                $lineAttributes['lot_id'] = $lot->getKey();
                $lineAttributes['is_picked'] = true;

                $move->lines()->create($lineAttributes);
            }

            $emptyLines->each(function (MoveLine $line): void {
                /** Preserve numbered rows already entered on the receipt. */
                $line->delete();
            });

            return [
                'imported' => count($rows),
                'line'     => $lineName,
                'quantity' => $quantity,
                'planned'  => $planned,
                'over'     => $over,
                'unit'     => $product->uom?->name ?? '',
            ];
        });
    }

    /** @return list<string> */
    public static function formulaColumnsIn(array $attributes): array
    {
        $columns = [];

        foreach ($attributes as $column => $value) {
            $value = ltrim((string) $value);

            foreach (static::FORMULA_TRIGGERS as $trigger) {
                if ($value !== '' && str_starts_with($value, $trigger)) {
                    $columns[] = (string) $column;
                    break;
                }
            }
        }

        return $columns;
    }

    /** @return list<array{number: string, quantity: float, expiration_date: ?string, key: string, row: int}> */
    protected function pasteRows(string $paste, string $lineName): array
    {
        if (trim($paste) === '') {
            $this->refuse('paste', 'empty', $lineName);
        }

        $rows = [];

        foreach (preg_split('/\r\n|\n|\r/', $paste) ?: [] as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $delimiter = str_contains($line, "\t") ? "\t" : ',';
            $rows[] = [...str_getcsv($line, $delimiter), '__row' => $index + 1];
        }

        $rows = $this->removePasteHeading($rows);

        if (count($rows) > static::MAX_ROWS) {
            $this->refuse('paste', 'max-rows', $lineName);
        }

        return $rows;
    }

    /** @return list<array<int|string, mixed>> */
    protected function fileRows(string $path, string $lineName): array
    {
        if (! is_file($path) || filesize($path) === false) {
            $this->refuse('file', 'unreadable', $lineName);
        }

        if (filesize($path) > static::MAX_FILE_KILOBYTES * 1024) {
            $this->refuse('file', 'file-size', $lineName);
        }

        $file = new UploadedFile($path, 'lot-serial-import', null, null, true);
        try {
            Validator::make(['file' => $file], [
                'file' => ['required', 'file', File::types(['csv', 'txt', 'xls', 'xlsx'])->max(static::MAX_FILE_KILOBYTES)],
            ])->validate();
        } catch (ValidationException) {
            $this->refuse('file', 'file-type', $lineName);
        }

        $mime = $file->getMimeType();
        $reader = match ($mime) {
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ExcelFormat::XLSX,
            'application/vnd.ms-excel'                                          => ExcelFormat::XLS,
            'text/csv', 'text/plain', 'application/csv'                         => ExcelFormat::CSV,
            default                                                             => null,
        };

        if ($reader === null) {
            $this->refuse('file', 'file-type', $lineName);
        }

        $rows = Excel::toArray(new class {}, $path, null, $reader)[0] ?? [];

        if ($rows === []) {
            $this->refuse('file', 'empty', $lineName);
        }

        $headingMap = $this->headingMap(array_shift($rows), $lineName);
        $mappedRows = [];

        foreach ($rows as $index => $row) {
            $mapped = ['__row' => $index + 2];

            foreach ($headingMap as $column => $offset) {
                $mapped[$column] = $row[$offset] ?? null;
            }

            $mappedRows[] = $mapped;
        }

        return $mappedRows;
    }

    /** @param array<int, mixed> $headings
     * @return array<string, int>
     */
    protected function headingMap(array $headings, string $lineName): array
    {
        $known = array_keys(static::columns());
        $map = [];

        foreach ($headings as $index => $heading) {
            $key = str($heading)->lower()->trim()->replace([' ', '-'], '_')->toString();

            if ($key === '') {
                continue;
            }

            if (! in_array($key, $known, true) || isset($map[$key])) {
                $this->refuse('file', 'headings', $lineName);
            }

            $map[$key] = $index;
        }

        if (! isset($map['number'])) {
            $this->refuse('file', 'headings', $lineName);
        }

        return $map;
    }

    /** @param list<array<int|string, mixed>> $rows
     * @return list<array<int|string, mixed>>
     */
    protected function removePasteHeading(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $first = array_map(fn (mixed $value): string => str($value)->lower()->trim()->replace([' ', '-'], '_')->toString(), array_slice($rows[0], 0, 3));

        return ($first[0] ?? null) === 'number' ? array_slice($rows, 1) : $rows;
    }

    /** @param list<array<int|string, mixed>> $rows
     * @return list<array{number: string, quantity: float, expiration_date: ?string, key: string, row: int}>
     */
    protected function validateRows(array $rows, ProductTracking $tracking, Product $product, string $lineName): array
    {
        $valid = [];

        foreach ($rows as $index => $row) {
            $rowNumber = (int) ($row['__row'] ?? $index + 1);
            $values = ! array_key_exists('number', $row)
                ? ['number' => $row[0] ?? null, 'quantity' => $row[1] ?? null, 'expiration_date' => $row[2] ?? null]
                : ['number' => $row['number'] ?? null, 'quantity' => $row['quantity'] ?? null, 'expiration_date' => $row['expiration_date'] ?? null];

            $formulaColumns = static::formulaColumnsIn($values);

            if ($formulaColumns !== []) {
                $this->refuse('paste', 'formula', $lineName, $rowNumber);
            }

            if (collect($values)->every(fn (mixed $value): bool => blank($value))) {
                continue;
            }

            $number = trim((string) ($values['number'] ?? ''));
            $quantityValue = $values['quantity'] ?? null;
            $quantity = blank($quantityValue) ? 1.0 : filter_var($quantityValue, FILTER_VALIDATE_FLOAT);
            $expirationDate = $this->expirationDate($values['expiration_date'] ?? null, $lineName, $rowNumber);

            if ($number === '' || mb_strlen($number) > 255 || $quantity === false || ! is_finite((float) $quantity) || (float) $quantity <= 0) {
                $this->refuse('paste', 'row', $lineName, $rowNumber);
            }

            $quantity = (float) $quantity;
            $rounding = $product->uom->rounding;

            if (float_compare($quantity, 0, precisionRounding: $rounding) <= 0) {
                $this->refuse('paste', 'row', $lineName, $rowNumber);
            }

            if ($tracking === ProductTracking::SERIAL && float_compare($quantity, 1, precisionRounding: $rounding) !== 0) {
                $this->refuse('paste', 'serial-quantity', $lineName, $rowNumber);
            }

            $valid[] = [
                'number'         => $number,
                'quantity'       => $quantity,
                'expiration_date'=> $expirationDate,
                'key'            => mb_strtolower($number),
                'row'            => $rowNumber,
            ];

            if (count($valid) > static::MAX_ROWS) {
                $this->refuse('paste', 'max-rows', $lineName);
            }
        }

        if (count($valid) > static::MAX_ROWS) {
            $this->refuse('paste', 'max-rows', $lineName);
        }

        if ($valid === []) {
            $this->refuse('paste', 'empty', $lineName);
        }

        return $valid;
    }

    /** @param list<array{number: string, quantity: float, expiration_date: ?string, key: string, row: int}> $rows
     * @return list<array{number: string, quantity: float, expiration_date: ?string, key: string, row: int}>
     */
    protected function groupLotRows(array $rows, ProductTracking $tracking, string $lineName): array
    {
        if ($tracking === ProductTracking::SERIAL) {
            $seen = [];

            foreach ($rows as $row) {
                if (isset($seen[$row['key']])) {
                    $this->refuse('paste', 'duplicate', $lineName, $row['row']);
                }

                $seen[$row['key']] = true;
            }

            return $rows;
        }

        $grouped = [];

        foreach ($rows as $row) {
            if (! isset($grouped[$row['key']])) {
                $grouped[$row['key']] = $row;

                continue;
            }

            if ($row['expiration_date'] && $grouped[$row['key']]['expiration_date'] && $row['expiration_date'] !== $grouped[$row['key']]['expiration_date']) {
                $this->refuse('paste', 'conflicting-expiration', $lineName, $row['row']);
            }

            $grouped[$row['key']]['quantity'] += $row['quantity'];
            $grouped[$row['key']]['expiration_date'] ??= $row['expiration_date'];
        }

        return array_values($grouped);
    }

    /** @param list<array{number: string, quantity: float, expiration_date: ?string, key: string, row: int}> $rows */
    protected function assertNoDuplicateSerials(array $rows, int $productId, int $companyId, string $lineName): void
    {
        $seen = [];

        foreach ($rows as $row) {
            if (isset($seen[$row['key']])) {
                $this->refuse('paste', 'duplicate', $lineName, $row['row']);
            }

            $seen[$row['key']] = true;

            $lot = Lot::withoutGlobalScopes()
                ->where('product_id', $productId)
                ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $companyId))
                ->whereRaw(db_dialect()->caseInsensitiveEquals('name'), [$row['number']])
                ->first();

            if (! $lot) {
                continue;
            }

            $inStock = ProductQuantity::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('product_id', $productId)
                ->where('lot_id', $lot->getKey())
                ->whereHas('location', fn ($query) => $query
                    ->where('company_id', $companyId)
                    ->where('type', LocationType::INTERNAL)
                    ->where('is_scrap', false))
                ->sum('quantity');

            if ((float) $inStock > 0) {
                $this->refuse('paste', 'already-in-stock', $lineName, $row['row']);
            }
        }
    }

    /** @param array{number: string, quantity: float, expiration_date: ?string, key: string, row: int} $row */
    protected function lotFor(Product $product, int $companyId, array $row, bool $canCreate, string $lineName): Lot
    {
        $lot = Lot::withoutGlobalScopes()
            ->where('product_id', $product->getKey())
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $companyId))
            ->whereRaw(db_dialect()->caseInsensitiveEquals('name'), [$row['number']])
            ->first();

        if ($lot) {
            /** Why: an explicit supplier date takes precedence over an automatically derived I7 date. */
            if ($row['expiration_date'] !== null && $lot->expiration_date?->toDateString() !== $row['expiration_date']) {
                $lot->update(['expiration_date' => $row['expiration_date']]);
            }

            return $lot;
        }

        if (! $canCreate) {
            $this->refuse('paste', 'lot-creation-disabled', $lineName, $row['row']);
        }

        return Lot::create([
            'name'            => $row['number'],
            'expiration_date' => $row['expiration_date'],
            'product_id'      => $product->getKey(),
            'company_id'      => $companyId,
        ]);
    }

    protected function expirationDate(mixed $value, string $lineName, int $row): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
            }

            $date = Carbon::createFromFormat('!Y-m-d', trim((string) $value));

            if ($date && $date->format('Y-m-d') === trim((string) $value)) {
                return $date->toDateString();
            }
        } catch (\Throwable) {
            /** Keep malformed supplier dates as row validation errors. */
        }

        $this->refuse('paste', 'expiration-date', $lineName, $row);
    }

    protected function assertReceiptAccess(Receipt $receipt): void
    {
        /** Why: enforce tenant and module access even when Gate::before skips the policy. */
        $companyId = (int) $receipt->company_id;
        $actor = Auth::user();

        if ($companyId <= 0 || (int) current_company_id() !== $companyId) {
            $this->refuse('receipt', 'receipt-company', $receipt->name);
        }

        PluginEntitlement::assertForCompany('inventories', $companyId);

        if (! $actor || ! $actor->allowedCompanies()->whereKey($companyId)->exists()) {
            $this->refuse('receipt', 'not-allowed', $receipt->name);
        }

        if (! app(ReceiptPolicy::class)->update($actor, $receipt)) {
            $this->refuse('receipt', 'not-allowed', $receipt->name);
        }

        if (in_array($receipt->state, [OperationState::DONE, OperationState::CANCELED], true)) {
            $this->refuse('receipt', 'closed', $receipt->name);
        }
    }

    protected function lineName(Move|Product $record): string
    {
        return filled($record->name ?? $record->display_name)
            ? trim((string) ($record->name ?? $record->display_name))
            : (string) $record->getKey();
    }

    protected function refuse(string $field, string $reason, string $line, ?int $row = null): never
    {
        $suffix = $row === null ? '' : ' '.__('inventories::services/lot-serial-import.errors.row-number', ['row' => $row]);

        throw ValidationException::withMessages([
            $field => __('inventories::services/lot-serial-import.errors.'.$reason, ['line' => $line]).$suffix,
        ]);
    }
}
