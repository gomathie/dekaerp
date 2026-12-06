<?php

namespace Systems365\Logistics\Filament\Clusters\Finance\Resources\ExpenseResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Systems365\Logistics\Enums\ExpensePaidBy;
use Systems365\Logistics\Models\ExpenseCategory;
use Systems365\Logistics\Support\CompanyStorage;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

class ExpenseForm
{
    protected static string $lang = 'logistics::filament/clusters/finance/resources/expense';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__(static::$lang.'.form.sections.details'))
                    ->columns(2)
                    ->schema([
                        Select::make('company_id')
                            ->label(__(static::$lang.'.form.fields.company'))
                            ->options(fn (): array => static::enabledCompanyOptions())
                            ->default(fn (): ?int => app(CompanyContext::class)->currentId())
                            ->required()
                            ->live()
                            ->disabledOn('edit'),
                        DatePicker::make('date')
                            ->label(__(static::$lang.'.form.fields.date'))
                            ->default(now())
                            ->required()
                            ->native(false),
                        TextInput::make('amount')
                            ->label(__(static::$lang.'.form.fields.amount'))
                            ->numeric()
                            ->minValue(0.0001)
                            ->required(),
                        Select::make('currency_id')
                            ->label(__(static::$lang.'.form.fields.currency'))
                            // CR-6: only the company's permitted currencies, when it has a list.
                            ->relationship('currency', 'name', fn (Builder $query) => $query->active()->permittedFor(current_company_id()))
                            ->searchable()
                            ->preload(),
                        Select::make('category_id')
                            ->label(__(static::$lang.'.form.fields.category'))
                            ->options(fn (): array => ExpenseCategory::query()->active()->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required(),
                        Select::make('paid_by')
                            ->label(__(static::$lang.'.form.fields.paid-by'))
                            ->options(ExpensePaidBy::class)
                            ->default(ExpensePaidBy::COMPANY)
                            ->required()
                            ->live()
                            ->native(false),
                        Select::make('employee_id')
                            ->label(__(static::$lang.'.form.fields.employee'))
                            ->relationship('employee', 'name', fn (Builder $query, Get $get) => $query->when($get('company_id'), fn (Builder $q, $companyId) => $q->where('company_id', $companyId)))
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('paid_by') === ExpensePaidBy::EMPLOYEE || $get('paid_by') === ExpensePaidBy::EMPLOYEE->value),
                        Select::make('payee_id')
                            ->label(__(static::$lang.'.form.fields.payee'))
                            ->relationship('payee', 'name', fn (Builder $query) => $query->where('account_type', '!=', 'address'))
                            ->searchable()
                            ->preload(),
                    ]),
                Section::make(__(static::$lang.'.form.sections.reference'))
                    ->columns(2)
                    ->schema([
                        Select::make('shipment_id')
                            ->label(__(static::$lang.'.form.fields.shipment'))
                            ->relationship('shipment', 'name', fn (Builder $query, Get $get) => $query->when($get('company_id'), fn (Builder $q, $companyId) => $q->where('company_id', $companyId)))
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get): bool => ! $get('trip_id') && ! $get('vehicle_id')),
                        Select::make('trip_id')
                            ->label(__(static::$lang.'.form.fields.trip'))
                            ->relationship('trip', 'name', fn (Builder $query, Get $get) => $query->when($get('company_id'), fn (Builder $q, $companyId) => $q->where('company_id', $companyId)))
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get): bool => ! $get('shipment_id') && ! $get('vehicle_id')),
                        Select::make('vehicle_id')
                            ->label(__(static::$lang.'.form.fields.vehicle'))
                            ->relationship('vehicle', 'registration_no', fn (Builder $query, Get $get) => $query->when($get('company_id'), fn (Builder $q, $companyId) => $q->where('company_id', $companyId)))
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get): bool => ! $get('shipment_id') && ! $get('trip_id')),
                        TextInput::make('vendor_reference')
                            ->label(__(static::$lang.'.form.fields.vendor-reference'))
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label(__(static::$lang.'.form.fields.description'))
                            ->rows(3)
                            ->columnSpanFull(),
                        FileUpload::make('receipt_path')
                            ->label(__(static::$lang.'.form.fields.receipt'))
                            ->disk('public')
                            ->directory('logistics/expenses')
                            ->preserveFilenames(false)
                            ->preventFilePathTampering()
                            ->fetchFileInformation(false)
                            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file, Get $get): string => static::storeReceipt(
                                $file,
                                (int) $get('company_id'),
                            ))
                            ->getUploadedFileUsing(fn (string $file, string|array|null $storedFileNames, Get $get): array => static::receiptInfo(
                                $file,
                                $storedFileNames,
                                (int) $get('company_id'),
                            ))
                            ->deleteUploadedFileUsing(fn (string $file, Get $get): bool => CompanyStorage::run(
                                (int) $get('company_id'),
                                fn (): bool => Storage::disk('public')->delete($file),
                            ))
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(10240)
                            ->required(fn (Get $get): bool => (bool) ExpenseCategory::query()->whereKey($get('category_id'))->value('requires_receipt'))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected static function storeReceipt(TemporaryUploadedFile $file, int $companyId): string
    {
        LogisticsAccess::ensureEnabled($companyId);

        $path = CompanyStorage::run(
            $companyId,
            fn (): string|false => $file->store('logistics/expenses', 'public'),
        );

        if (! is_string($path) || blank($path)) {
            throw ValidationException::withMessages([
                'receipt_path' => __('logistics::expenses.validation.upload-failed'),
            ]);
        }

        return $path;
    }

    /**
     * @param  string|array<string, string>|null  $storedFileNames
     * @return array{name: string, size: int, type: null, url: string}
     */
    protected static function receiptInfo(string $file, string|array|null $storedFileNames, int $companyId): array
    {
        return [
            'name' => (is_array($storedFileNames) ? ($storedFileNames[$file] ?? null) : $storedFileNames) ?? basename($file),
            'size' => 0,
            'type' => null,
            'url'  => CompanyStorage::url($companyId, $file),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected static function enabledCompanyOptions(): array
    {
        return Company::query()
            ->whereIn('id', LogisticsAccess::enabledCompanyIds())
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
