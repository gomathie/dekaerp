<?php

namespace Systems365\Fleet\Services\Imports;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Systems365\Fleet\Enums\VehicleOwnership;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleType;
use Systems365\Fleet\Services\FleetImporter;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\SpreadsheetImport;

/**
 * Vehicles from a spreadsheet (Logistics WP-21, D20): a DEKA template, an
 * ERPNext Vehicle export or an Odoo Fleet export, all into one company.
 *
 * Imported vehicles are hand-entered vehicles, so they start bookable (VB11);
 * only the GPS sync creates vehicles that are not. Vehicle papers have
 * their own import, DocumentImport, one row per paper.
 *
 * ERPNext and Odoo headings come from knowledge of ERPNext v15 and Odoo 17,
 * not from a client's file: check them against the first real export.
 */
class VehicleImport extends SpreadsheetImport
{
    public function __construct(protected ?int $companyId) {}

    public static function columns(): array
    {
        return [
            'registration_no'       => ['required' => true,  'rules' => 'required|string|max:64', 'example' => ['GT-4521-24', 'ALB-1234']],
            'name'                  => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['Isuzu NQR 14', 'Toyota Hilux 3']],
            'vehicle_type'          => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['Truck', 'Pickup']],
            'ownership'             => ['required' => false, 'rules' => 'nullable|in:owned,leased,third_party', 'example' => ['owned', 'leased']],
            'capacity_kg'           => ['required' => false, 'rules' => 'nullable|numeric|min:0', 'example' => ['8000', '1000']],
            'capacity_m3'           => ['required' => false, 'rules' => 'nullable|numeric|min:0', 'example' => ['32', '4']],
            'telematics_device_ref' => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['', '']],
            'is_active'             => ['required' => false, 'rules' => 'nullable|string|max:16', 'example' => ['yes', 'yes']],
        ];
    }

    public static function sources(): array
    {
        return [
            self::SOURCE_DEKA    => [],
            self::SOURCE_ERPNEXT => [
                'license_plate' => 'registration_no',
                'model'         => 'name',
            ],
            self::SOURCE_ODOO => [
                'license_plate' => 'registration_no',
                'model'         => 'name',
                'category'      => 'vehicle_type',
                'active'        => 'is_active',
            ],
        ];
    }

    /**
     * Same as DriverImport::authorize(), for vehicles.
     */
    protected function authorize(): void
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $this->companyId
            || ! $user->can('create', Vehicle::class)
            || ! FleetAccess::enabledFor($this->companyId)
            || ! app(CompanyContext::class)->mayWriteTo($this->companyId)
        ) {
            throw new AuthorizationException;
        }
    }

    protected function normalise(array $attributes): array
    {
        $attributes['ownership'] = str_replace([' ', '-'], '_', strtolower($attributes['ownership']));

        return $attributes;
    }

    protected function importRow(array $attributes, int $rowNumber): ?string
    {
        if (FleetImporter::registrationTaken((int) $this->companyId, $attributes['registration_no'])) {
            return __('fleet::imports.errors.duplicate-registration', ['row' => $rowNumber, 'registration' => $attributes['registration_no']]);
        }

        $typeId = null;

        if (filled($attributes['vehicle_type'])) {
            $typeId = $this->vehicleTypeId($attributes['vehicle_type']);

            if ($typeId === null) {
                return __('fleet::imports.errors.unknown-vehicle-type', ['row' => $rowNumber, 'type' => $attributes['vehicle_type']]);
            }
        }

        DB::transaction(function () use ($attributes, $typeId): void {
            $vehicle = Vehicle::query()->create([
                'registration_no'       => $attributes['registration_no'],
                'name'                  => $attributes['name'] ?: null,
                'vehicle_type_id'       => $typeId,
                'ownership'             => $attributes['ownership'] ?: VehicleOwnership::OWNED->value,
                'capacity_kg'           => $attributes['capacity_kg'] !== '' ? $attributes['capacity_kg'] : null,
                'capacity_m3'           => $attributes['capacity_m3'] !== '' ? $attributes['capacity_m3'] : null,
                'telematics_device_ref' => $attributes['telematics_device_ref'] ?: null,
                'is_active'             => static::booleanValue($attributes['is_active']),
                'company_id'            => $this->companyId,
            ]);

            $this->afterRow($vehicle, $attributes);
        });

        return null;
    }

    /**
     * A type of this company or a shared one, by name or code. Read past the
     * scopes and filtered by the import's company, never the session's.
     */
    protected function vehicleTypeId(string $type): ?int
    {
        $key = mb_strtolower($type);

        $id = VehicleType::withoutGlobalScopes()
            ->where(fn ($query) => $query->where('company_id', $this->companyId)->orWhereNull('company_id'))
            ->where(fn ($query) => $query->whereRaw('LOWER(name) = ?', [$key])->orWhereRaw('LOWER(code) = ?', [$key]))
            ->orderByRaw('company_id IS NULL')
            ->value('id');

        return $id === null ? null : (int) $id;
    }
}
