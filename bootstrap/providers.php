<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\CustomerPanelProvider;
use App\Providers\TenantFilesystemServiceProvider;
use Systems365\Account\AccountServiceProvider;
use Systems365\Accounting\AccountingServiceProvider;
use Systems365\Analytic\AnalyticServiceProvider;
use Systems365\Assistant\AssistantServiceProvider;
use Systems365\Attendance\AttendanceServiceProvider;
use Systems365\Barcode\BarcodeServiceProvider;
use Systems365\Chatter\ChatterServiceProvider;
use Systems365\Contact\ContactServiceProvider;
use Systems365\CustomerMessage\CustomerMessageServiceProvider;
use Systems365\Employee\EmployeeServiceProvider;
use Systems365\Field\FieldServiceProvider;
use Systems365\Fleet\FleetServiceProvider;
use Systems365\FullCalendar\FullCalendarServiceProvider;
use Systems365\Inventory\InventoryServiceProvider;
use Systems365\Invoice\InvoiceServiceProvider;
use Systems365\Logistics\LogisticsServiceProvider;
use Systems365\Maintenance\MaintenanceServiceProvider;
use Systems365\Manufacturing\ManufacturingServiceProvider;
use Systems365\Partner\PartnerServiceProvider;
use Systems365\Payment\PaymentServiceProvider;
use Systems365\PlatformBilling\PlatformBillingServiceProvider;
use Systems365\PluginManager\PluginManagerServiceProvider;
use Systems365\Procedure\ProcedureServiceProvider;
use Systems365\Product\ProductServiceProvider;
use Systems365\Project\ProjectServiceProvider;
use Systems365\Purchase\PurchaseServiceProvider;
use Systems365\Recruitment\RecruitmentServiceProvider;
use Systems365\Sale\SaleServiceProvider;
use Systems365\Security\SecurityServiceProvider;
use Systems365\Support\SupportServiceProvider;
use Systems365\TableViews\TableViewsServiceProvider;
use Systems365\TimeOff\TimeOffServiceProvider;
use Systems365\Timesheet\TimesheetServiceProvider;
use Systems365\WaterFactory\WaterFactoryServiceProvider;
use Systems365\Website\WebsiteServiceProvider;

return [
    AppServiceProvider::class,
    TenantFilesystemServiceProvider::class,
    AdminPanelProvider::class,
    CustomerPanelProvider::class,
    AccountingServiceProvider::class,
    AccountServiceProvider::class,
    AnalyticServiceProvider::class,
    AssistantServiceProvider::class,
    AttendanceServiceProvider::class,
    BarcodeServiceProvider::class,
    ChatterServiceProvider::class,
    ContactServiceProvider::class,
    CustomerMessageServiceProvider::class,
    EmployeeServiceProvider::class,
    FleetServiceProvider::class,
    FieldServiceProvider::class,
    InventoryServiceProvider::class,
    InvoiceServiceProvider::class,
    LogisticsServiceProvider::class,
    MaintenanceServiceProvider::class,
    ManufacturingServiceProvider::class,
    PartnerServiceProvider::class,
    PaymentServiceProvider::class,
    PlatformBillingServiceProvider::class,
    ProcedureServiceProvider::class,
    ProductServiceProvider::class,
    ProjectServiceProvider::class,
    PurchaseServiceProvider::class,
    RecruitmentServiceProvider::class,
    SaleServiceProvider::class,
    SecurityServiceProvider::class,
    SupportServiceProvider::class,
    TableViewsServiceProvider::class,
    TimeOffServiceProvider::class,
    FullCalendarServiceProvider::class,
    TimesheetServiceProvider::class,
    WaterFactoryServiceProvider::class,
    // Still named "website" but now only the customer/vendor portal: the CMS
    // and blog were removed on 2026-10-22. It owns the `customer` guard's
    // Partner model and the portal's login and password-reset pages, so the
    // customer panel cannot register its routes without it.
    WebsiteServiceProvider::class,
    PluginManagerServiceProvider::class,
];
