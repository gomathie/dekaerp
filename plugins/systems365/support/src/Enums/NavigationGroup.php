<?php

namespace Systems365\Support\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum NavigationGroup: string implements HasIcon, HasLabel
{
    case Dashboard = 'dashboard';

    case Contact = 'contact';

    case Sale = 'sale';

    case Purchase = 'purchase';

    case Invoice = 'invoice';

    // Bills and expenses, apart from purchasing (TRACE365, 2026-11-30).
    case Expenditure = 'expenditure';

    case Accounting = 'accounting';

    case Maintenance = 'maintenance';

    case Manufacturing = 'manufacturing';

    case Inventory = 'inventory';

    case Logistics = 'logistics';

    // Vehicles, drivers, GPS and bookings, sold apart from Logistics
    // (docs/planned/03-fleet-plan.md, VB10).
    case Fleet = 'fleet';

    // Optional water factory workspace (plan 13 WF-1).
    case WaterFactory = 'water-factory';

    case Barcode = 'barcode';

    // The company's own written procedures (plan 14, D-SOP-1).
    case Procedures = 'procedures';

    case Project = 'project';

    case Employee = 'employee';

    case TimeOff = 'time-off';

    // Its own HR module entry (user, 2026-11-12: Attendance was not in the
    // sidebar; its screens sat inside Employees).
    case Attendance = 'attendance';

    case Recruitment = 'recruitment';

    case Plugin = 'plugin';

    case Setting = 'setting';

    case Help = 'help';

    public function getLabel(): string
    {
        return __('admin.navigation.'.$this->value);
    }

    /**
     * The heading this module sits under in the module sidebar (user,
     * 2026-11-10). Modules stay where users know them; the heading only
     * groups them. Case order is the sidebar order, so the cases of one
     * section must stay next to each other, or its heading prints twice.
     * Null means no heading (the top of the list).
     */
    public function section(): ?string
    {
        return match ($this) {
            self::Dashboard => null,
            // Contacts under its own heading (user, 2026-11-11), where a CRM
            // module will join it (docs/planned/08-crm-plan.md).
            self::Contact                                                                                                                              => 'contacts-crm',
            self::Sale, self::Purchase, self::Invoice, self::Expenditure                                                                               => 'sales-purchases',
            self::Accounting                                                                                                                           => 'finance',
            self::Maintenance, self::Manufacturing, self::Inventory, self::Logistics, self::Fleet, self::WaterFactory, self::Barcode, self::Procedures => 'operations',
            self::Project                                                                                                                              => 'projects',
            self::Employee, self::TimeOff, self::Attendance, self::Recruitment                                                                         => 'human-resources',
            self::Plugin, self::Setting, self::Help                                                                                                    => 'administration',
        };
    }

    /**
     * The plugin a company must be granted to use this module, or null for a
     * part of the installation every company has. Only a name: support must
     * not reference plugin-manager, which reads it (U126, staff menu tag).
     */
    public function plugin(): ?string
    {
        return match ($this) {
            self::Sale                         => 'sales',
            self::Purchase                     => 'purchases',
            self::Invoice, self::Expenditure   => 'invoices',
            self::Accounting                   => 'accounting',
            self::Maintenance                  => 'maintenance',
            self::Manufacturing                => 'manufacturing',
            self::Inventory                    => 'inventories',
            self::Logistics                    => 'logistics',
            self::Fleet                        => 'fleet',
            self::WaterFactory                 => 'water-factory',
            self::Barcode                      => 'barcode',
            self::Procedures                   => 'procedures',
            self::Project                      => 'projects',
            self::Employee                     => 'employees',
            self::TimeOff                      => 'time-off',
            self::Attendance                   => 'attendances',
            self::Recruitment                  => 'recruitments',
            default                            => null,
        };
    }

    public function getSectionLabel(): ?string
    {
        $section = $this->section();

        return $section === null ? null : __('admin.navigation-sections.'.$section);
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Dashboard     => 'icon-dashboard',
            self::Contact       => 'icon-contacts',
            self::Sale          => 'icon-sales',
            self::Purchase      => 'icon-purchases',
            self::Maintenance   => 'icon-maintenance',
            self::Manufacturing => 'icon-manufacturing',
            self::Inventory     => 'icon-inventories',
            self::Logistics     => 'icon-logistics',
            self::Fleet         => 'heroicon-o-truck',
            self::WaterFactory  => 'heroicon-o-beaker',
            self::Invoice       => 'icon-invoices',
            self::Expenditure   => 'heroicon-o-banknotes',
            self::Accounting    => 'icon-accounting',
            self::Project       => 'icon-projects',
            self::Employee      => 'icon-employees',
            self::TimeOff       => 'icon-time-offs',
            self::Attendance    => 'icon-attendance',
            self::Recruitment   => 'icon-recruitments',
            self::Barcode       => 'icon-barcode',
            self::Procedures    => 'heroicon-o-book-open',
            self::Plugin        => 'icon-plugin',
            self::Setting       => 'icon-settings',
            self::Help          => 'icon-help',
        };
    }
}
