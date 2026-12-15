<?php

namespace Systems365\Fleet\Services\Imports;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Services\FleetImporter;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\SpreadsheetImport;

/**
 * Drivers from a spreadsheet (Logistics WP-21, D20): a DEKA template, an
 * ERPNext Driver export or an Odoo contacts export, all into one company.
 *
 * Driver documents (licence scans, medical certificates) are WP-14's: that
 * package adds its columns with DriverImport::extend(), so this class does
 * not change when documents arrive.
 *
 * ERPNext and Odoo headings below come from knowledge of ERPNext v15 and
 * Odoo 17 exports, not from files a client sent: check them against the
 * first real export before relying on them (plan §6a).
 */
class DriverImport extends SpreadsheetImport
{
    public function __construct(protected ?int $companyId) {}

    public static function columns(): array
    {
        return [
            'name'               => ['required' => true,  'rules' => 'required|string|max:255', 'example' => ['Kwame Boateng', 'Amina Phiri']],
            'phone'              => ['required' => false, 'rules' => 'nullable|string|max:64', 'example' => ['+233 24 555 0101', '+260 97 555 0102']],
            'license_number'     => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['GH-DL-0012345', 'ZM-778812']],
            'license_class'      => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['C', 'C1']],
            'license_expires_at' => ['required' => false, 'rules' => 'nullable|date', 'example' => ['2027-06-30', '2026-12-31']],
            'is_active'          => ['required' => false, 'rules' => 'nullable|string|max:16', 'example' => ['yes', 'yes']],
        ];
    }

    public static function sources(): array
    {
        return [
            self::SOURCE_DEKA    => [],
            self::SOURCE_ERPNEXT => [
                'full_name'        => 'name',
                'cellphone_number' => 'phone',
                'cell_number'      => 'phone',
                'expiry_date'      => 'license_expires_at',
                'status'           => 'is_active',
            ],
            self::SOURCE_ODOO => [
                'mobile'  => 'phone',
                'active'  => 'is_active',
            ],
        ];
    }

    /**
     * The same check as the driver Create button (permission and Fleet on),
     * plus Fleet on for this company and membership of it: a role's
     * permission is true for every company id.
     */
    protected function authorize(): void
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $this->companyId
            || ! $user->can('create', Driver::class)
            || ! FleetAccess::enabledFor($this->companyId)
            || ! app(CompanyContext::class)->mayWriteTo($this->companyId)
        ) {
            throw new AuthorizationException;
        }
    }

    protected function normalise(array $attributes): array
    {
        $attributes['license_expires_at'] = static::dateValue($attributes['license_expires_at']);

        return $attributes;
    }

    protected function importRow(array $attributes, int $rowNumber): ?string
    {
        if (filled($attributes['license_number']) && FleetImporter::licenceTaken((int) $this->companyId, $attributes['license_number'])) {
            return __('fleet::imports.errors.duplicate-licence', ['row' => $rowNumber, 'licence' => $attributes['license_number']]);
        }

        DB::transaction(function () use ($attributes): void {
            $driver = Driver::query()->create([
                'name'               => $attributes['name'],
                'phone'              => $attributes['phone'] ?: null,
                'license_number'     => $attributes['license_number'] ?: null,
                'license_class'      => $attributes['license_class'] ?: null,
                'license_expires_at' => $attributes['license_expires_at'] ?: null,
                'is_active'          => static::booleanValue($attributes['is_active']),
                'company_id'         => $this->companyId,
            ]);

            $this->afterRow($driver, $attributes);
        });

        return null;
    }
}
