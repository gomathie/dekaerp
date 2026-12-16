<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\DocumentResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Systems365\Fleet\Enums\ContractPeriod;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Fleet\Support\FleetFiles;
use Systems365\Support\Support\CompanyStorage;

class DocumentForm
{
    protected const LANG = 'fleet::records';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ToggleButtons::make('subject')
                    ->label(__(self::LANG.'.fields.subject'))
                    ->options([
                        'vehicle' => __(self::LANG.'.fields.subject-vehicle'),
                        'driver'  => __(self::LANG.'.fields.subject-driver'),
                    ])
                    ->inline()
                    ->default('vehicle')
                    ->live()
                    ->dehydrated(false)
                    ->disabledOn('edit')
                    ->afterStateHydrated(function (ToggleButtons $component, ?Document $record): void {
                        if ($record) {
                            $component->state($record->driver_id ? 'driver' : 'vehicle');
                        }
                    })
                    ->afterStateUpdated(function (Set $set): void {
                        $set('vehicle_id', null);
                        $set('driver_id', null);
                        $set('type', null);
                    })
                    ->columnSpanFull(),
                Select::make('vehicle_id')
                    ->label(__(self::LANG.'.fields.vehicle'))
                    ->options(fn (): array => static::vehicleOptions())
                    ->searchable()
                    ->required()
                    ->disabledOn('edit')
                    ->visible(fn (Get $get): bool => $get('subject') !== 'driver'),
                Select::make('driver_id')
                    ->label(__(self::LANG.'.fields.driver'))
                    ->options(fn (): array => static::driverOptions())
                    ->searchable()
                    ->required()
                    ->disabledOn('edit')
                    ->visible(fn (Get $get): bool => $get('subject') === 'driver'),
                Select::make('type')
                    ->label(__(self::LANG.'.fields.type'))
                    ->options(fn (Get $get): array => DocumentType::options(
                        $get('subject') === 'driver' ? DocumentType::forDriver() : DocumentType::forVehicle(),
                    ))
                    ->required(),
                TextInput::make('number')
                    ->label(__(self::LANG.'.fields.number'))
                    ->maxLength(255),
                DatePicker::make('issued_at')
                    ->label(__(self::LANG.'.fields.issued-at'))
                    ->native(false),
                DatePicker::make('expires_at')
                    ->label(__(self::LANG.'.fields.expires-at'))
                    ->helperText(__(self::LANG.'.fields.expires-at-helper'))
                    ->native(false)
                    ->afterOrEqual('issued_at'),
                FileUpload::make('file_path')
                    ->label(__(self::LANG.'.fields.file'))
                    ->disk('public')
                    ->preserveFilenames(false)
                    ->preventFilePathTampering()
                    ->fetchFileInformation(false)
                    ->acceptedFileTypes(array_keys(FleetFiles::TYPES))
                    ->maxSize(FleetFiles::MAX_KB)
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file, Get $get, ?Document $record): string => FleetFiles::store(
                        $file,
                        static::companyId($get, $record),
                        Document::FILE_DIRECTORY,
                    ))
                    ->getUploadedFileUsing(fn (string $file, Get $get, ?Document $record): array => [
                        'name' => basename($file),
                        'size' => 0,
                        'type' => null,
                        'url'  => (string) FleetFiles::url(static::companyId($get, $record), $file),
                    ])
                    ->deleteUploadedFileUsing(fn (string $file, Get $get, ?Document $record): bool => CompanyStorage::run(
                        static::companyId($get, $record),
                        fn (): bool => Storage::disk('public')->delete($file),
                    ))
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label(__(self::LANG.'.fields.notes'))
                    ->rows(2)
                    ->columnSpanFull(),

                // O1. Money: shown only with the financial permission, and the
                // model refuses the change without it as well.
                Section::make(__(self::LANG.'.fields.contract'))
                    ->description(__(self::LANG.'.fields.contract-helper'))
                    ->compact()
                    ->columns(2)
                    ->visible(fn (): bool => (bool) auth()->user()?->can(Document::FINANCIALS_PERMISSION))
                    ->schema([
                        TextInput::make('recurring_amount')
                            ->label(__(self::LANG.'.fields.recurring-amount'))
                            ->numeric()
                            ->minValue(0.01)
                            ->live(onBlur: true),
                        Select::make('period')
                            ->label(__(self::LANG.'.fields.period'))
                            ->options(ContractPeriod::class)
                            ->required(fn (Get $get): bool => filled($get('recurring_amount'))),
                    ])
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    /**
     * The company the file is stored under: the chosen vehicle's or driver's.
     */
    protected static function companyId(Get $get, ?Document $record): int
    {
        if ($record?->company_id) {
            return (int) $record->company_id;
        }

        $companyId = $get('subject') === 'driver'
            ? Driver::query()->whereKey($get('driver_id'))->value('company_id')
            : Vehicle::query()->whereKey($get('vehicle_id'))->value('company_id');

        if (! $companyId) {
            throw ValidationException::withMessages(['file_path' => __(self::LANG.'.errors.document-one-subject')]);
        }

        return (int) $companyId;
    }

    /**
     * @return array<int, string>
     */
    protected static function vehicleOptions(): array
    {
        return Vehicle::query()
            ->whereIn('company_id', FleetAccess::enabledCompanyIds())
            ->orderBy('registration_no')
            ->get(['id', 'registration_no', 'name'])
            ->mapWithKeys(fn (Vehicle $vehicle): array => [$vehicle->id => trim($vehicle->registration_no.' '.($vehicle->name ? '· '.$vehicle->name : ''))])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected static function driverOptions(): array
    {
        return Driver::query()
            ->whereIn('company_id', FleetAccess::enabledCompanyIds())
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
