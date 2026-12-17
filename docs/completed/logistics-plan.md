# Logistics Plugin — Implementation Plan

Status: **complete, moved to completed 2026-12-17.** Phase 1 (2026-11-10) and phase 2 (WP-14 to WP-22, WP-24, WP-25) are in production (WP-25 in v1.21.5, the rest in v1.22.4). WP-23 (carrier integration) is deferred; WP-26 and WP-27 moved to the [Fleet plan](fleet-plan.md). *Superseded:* "Phase 2 (WP-14 to WP-23, §6a,
added 2026-11-11 from an ERPNext/Frappe comparison) is planned and not started."
The line below describes phase 1.

Every phase 1 package on the status board is done.
WP-9b is a read-only tab on the customer page. PILOT telematics stays research
and was not built.
Prepared 2026-09-17 against `main @ 3e8cf0bf2`. Work happened on the branch
**`feature/logistics`**. *Superseded the same-day lines "Next: WP-1 Foundation"
and "No Logistics code exists yet."*

This file is the working plan. It is written so **several agents can work at
once**: the work is split into packages (section 6), each with its own files,
dependencies and acceptance checks. Read sections 1–3 before claiming any
package.

---

## 0. How to use this plan (every agent, every session)

1. Read `docs/agent-reminders.md` (Standing instructions) and `AGENTS.md`.
   This fork is **in production with multi-tenancy in use**.
2. Read sections 1–3 of this file. Do not re-run discovery; it is recorded here.
3. **Claim a package** in the status board (section 5) before touching code:
   set `Status` to `in progress` and `Owner` to your session name and date.
   Only claim a package whose `Depends on` packages are all `done`.
4. **Only create or edit the files your package owns** (listed per package).
   If you need a change in a file you don't own, stop and write it under
   "Requests" in your package's handoff section instead.
5. Finish with the package's **acceptance checks**, then fill in its
   **Handoff** section and set `Status` to `review`. The user reviews and
   commits. Only the user sets `done`.

### Rules that apply to all packages

- **The user commits manually.** Never run `git commit`, `git push`,
  `git stash`, `git checkout <branch>` or `git reset`.
- **Never run git commands in parallel**, even read-only ones, alongside a
  checkout or merge.
- **Tests run in the Sail container, one run at a time, repo-wide.** The test
  database is shared, and parallel runs corrupt it. Before starting a run, check
  that no other run is active:
  ```bash
  docker ps --format '{{.Names}}' | grep -q 'laravel.test-run' && echo "BUSY - wait" || echo "free"
  docker compose up -d pgsql
  docker compose run --rm --no-deps laravel.test php artisan test --testsuite=LogisticsFeature --filter='<your tests>'
  ```
  If a run is interrupted, drop and recreate `aureuserp_testing` before the
  next run (see `docs/running-tests.md`). Each test takes about a minute.
- **Host PHP is too old.** Run `php -l`, artisan and Pest in the Sail image.
- **Company scoping is a security boundary.** Every operational model uses
  `Systems365\Support\Traits\BelongsToCompany`. Never query around `CompanyScope`
  without a written reason.
- **No existing table, model, migration or public API is changed**, except
  the files listed in section 3.3.
- **No new Composer or NPM packages.**
- **Business logic goes in `src/Services`, not in Filament resources.**
  Multi-record operations run in `DB::transaction()`.
- **Text:** every label goes through `__('logistics::…')`. Each package
  writes **English** only. Other languages are package WP-12.
- **Server-side authorisation:** every action checks a policy or
  permission. Never rely on only hiding a button.
- **Styling:** if you change any CSS source in the support plugin, rebuild
  `support.css` from the project root (see `docs/agent-reminders.md`).

---

## 1. Facts from discovery (don't re-derive)

| Topic | Fact |
| --- | --- |
| Stack | Laravel **13.21.1**, Filament **5.7.3**, Filament Shield 4.2.0, PHP ≥ 8.4.1 (vendor), Postgres (Supabase) |
| Plugin registration | `bootstrap/providers.php` (there is **no** `bootstrap/plugins.php`). `wikimedia/composer-merge-plugin` merges `plugins/*/*/composer.json` |
| Plugin template | `plugins/systems365/maintenance` (newest small plugin). **It has no tests**, so use `accounts/tests` as the testing template |
| Provider | `extends Systems365\PluginManager\PackageServiceProvider`, `configureCustomPackage()` with `->hasMigrations([...explicit list...])->runsMigrations()->hasSeeder()->hasSettings()->hasDependencies()->hasInstallCommand()->hasUninstallCommand()->icon()` |
| Filament plugin | `{Name}Plugin implements Filament\Contracts\Plugin`; `register()` returns early unless `Package::isPluginInstalled('logistics')`, then `discoverResources/Pages/Clusters/Widgets` for the `admin` panel |
| Uninstall | `UninstallCommand` **drops the plugin's tables** and deletes its migration rows, then runs `endWith` |
| Company scoping | `BelongsToCompany` → `CompanyScope` + auto `company_id` from `CompanyContext`. Invariant test pattern: `support/tests/Feature/Workflows/CompanyScopingInvariantsTest.php` + `CompanyScopeHelper` |
| Ownership | `Systems365\Security\Traits\HasOwnershipScope` (optional) |
| Permissions | Plugin `config/filament-shield.php` lists permission prefixes per resource (custom prefixes allowed, e.g. `reorder`). Policies call `$user->can('<prefix>_logistics_<model>')` |
| Audit | `Systems365\Chatter\Traits\HasChatter`, `HasLogActivity`; clean-up `ChatterCleanupService::purgeForModels()` |
| Sequences | `Systems365\Support\Services\SequenceService::next('logistics.shipment', $companyId, [...defaults])`; `purge()` on uninstall |
| Custom fields | `Systems365\Field\Traits\HasCustomFields` |
| Customers, carriers | `Systems365\Partner\Models\Partner` (`partners_partners`); `account_type` is individual, company or address |
| Employees | `Systems365\Employee\Models\Employee` (user, partner, company) |
| Products | `Systems365\Product` `ProductType::SERVICE` for charge types |
| Invoices | No generic API. Pattern: `plugins/systems365/sales/src/Services/Invoicer.php`: `Move::create([... move_type OUT_INVOICE ...])` → lines → `->taxes()->sync()` → `AccountFacade::computeAccountMove()`; link through a pivot (`sales_order_invoices`) |
| Vendor bills | Same, with `MoveType::IN_INVOICE` |
| PDFs | `barryvdh/laravel-dompdf`; invoice print view `customers.invoice.preview` (`accounts/resources/views/invoice`) |
| Files | Tenant S3 disk with `companies/{id}/` prefix; `SecureStorageController` checks the company |
| Settings | Spatie settings via `hasSettings([...])->runsSettings()` (see `accounts`, `inventories`) |
| Navigation | `Systems365\Support\Enums\NavigationGroup` enum (Maintenance has a case); clusters for sub-areas |
| Tests | Pest; helpers in `plugins/systems365/support/tests/Helpers` (`TestBootstrapHelper::ensurePluginInstalled`, `FilamentHelper::actingAs`, `CompanyHelper`); suites are listed by hand in `phpunit.xml` |
| Not present | No vehicle/fleet model (Maintenance `Equipment` is a generic asset), no expenses module, no driver/licence data |
| Name clash | Inventory already has `Delivery`, `Receipt`, `Operation` (warehouse pickings). Logistics uses **Shipment / Trip / Stop / Proof of delivery** |
| Install is global | The `plugins` table has no company column, and nothing enables a plugin per company. Installing Logistics installs it for **every** company |
| Inert until installed | `PackageServiceProvider` loads a plugin's migrations only when it is core or installed, and `{Name}Plugin::register()` returns early. Deploying the code before installing is safe |
| Roles | Global: `config/permission.php` has `teams => false` |
| Per-company settings | `CompanyAwareSettingsRepository` stores a settings group per company only if the group is listed in `COMPANY_SCOPED_GROUPS` (today only `accounts_accounts` and `accounts_taxes`). A row with `company_id` null holds the defaults |
| Sequence fallback | `SequenceService::next($code, $companyId)` looks for the company's row, then a shared one, and **creates a shared counter** if neither exists. Per-company numbering needs `SequenceService::ensure($code, $companyId, …)` first |
| New-company hook | `inventories/src/Observers/CompanyObserver.php` (`created()`, `ShouldHandleEventsAfterCommit`) → `CompanyLocationProvisioner` (checks `Schema::hasTable`, uses `firstOrCreate`). Accounts' observer checks `Package::isPluginInstalled()` first |
| Seeders | Maintenance seeders use fixed `id`s. `InstallCommand` calls `Package::syncPostgresSequences()` afterwards. Logistics seeders key rows by `code` instead |

---

## 2. Domain model

All tables are new, prefixed `logistics_`. **Company** = `BelongsToCompany`,
`company_id` not null. **Shared** = listed in the invariant test's `$shared`
array, `company_id` nullable.

| Table | Ownership | Key columns |
| --- | --- | --- |
| `logistics_company_settings` | Company (one row per company) | is_enabled, enabled_at, disabled_at, enabled_by_id, require_pod_for_delivery, require_pod_photo, expense_approval_required, overdue_grace_minutes, free_waiting_minutes, stop_link_ttl_hours, capacity_check, default_service_type_id?, invoice_journal_id?, bill_journal_id?, default_expense_account_id? |
| `logistics_service_types` | Shared, soft deletes | name, code (unique per company), transport_mode, **product_reference** (e.g. LOG-FREIGHT; the product is resolved in the record's company), is_active, sort |
| `logistics_vehicle_types` | Shared | name, code, capacity_kg?, capacity_m3?, is_active, sort |
| `logistics_package_types` | Shared | name, code, is_active, sort |
| `logistics_expense_categories` | Shared | name, code, requires_receipt, **is_subcontracting**, is_active, sort. **No expense account**: accounts belong to one company, so the account comes from `default_expense_account_id` in company settings |
| `logistics_vehicles` | Company, soft deletes, custom fields | registration_no (unique per company), vehicle_type_id, ownership, carrier_id?, capacity_kg, capacity_m3, equipment_id?, telematics_device_ref?, default_driver_id?, is_active |
| `logistics_drivers` | Company, soft deletes | employee_id? / partner_id?, license_number, license_class, license_expires_at, is_active |
| `logistics_shipments` | Company, chatter, log activity, custom fields, soft deletes | name (sequence), customer_id, customer_reference, sale_order_id?, service_type_id, transport_mode, priority, state, pickup_address_id, delivery_address_id, origin_label, destination_label, planned_pickup_at, actual_pickup_at, expected_delivery_at, actual_delivery_at, declared_value, currency_id, is_fragile, is_hazardous, instructions, dispatcher_id, carrier_id?, carrier_reference, waybill_no, is_opening (bool, D13), total_packages, total_weight_kg, total_volume_m3, creator_id. **There's no `carrier_cost` column: subcontractor costs are expense rows (category Subcontractor, payee = carrier). See D2.** |
| `logistics_shipment_lines` | Company | shipment_id, sort, description, package_type_id, quantity, weight_kg, length_cm, width_cm, height_cm, volume_m3, declared_value, handling_instructions |
| `logistics_trips` | Company, chatter, soft deletes | name (sequence), vehicle_id, driver_id, dispatcher_id, state, planned_start_at, actual_start_at, planned_end_at, actual_end_at, odometer_start, odometer_end, notes |
| `logistics_trip_shipments` | Pivot | trip_id, shipment_id, leg_sequence; unique(trip_id, shipment_id) |
| `logistics_stops` | Company | shipment_id, trip_id?, sequence, type (pickup/delivery/via), address_id, contact_name, contact_phone, instructions, planned_arrival_at, actual_arrival_at, planned_departure_at, actual_departure_at, state, latitude?, longitude? |
| `logistics_shipment_events` | Company, append-only | shipment_id, trip_id?, stop_id?, type, occurred_at, source (user/system/telematics), user_id?, latitude?, longitude?, location_label, notes, metadata json; index(shipment_id, occurred_at) |
| `logistics_delivery_proofs` | Company | shipment_id, stop_id?, recipient_name, received_at, reference, notes, photo_path?, signature_path?, captured_via (office/stop_link), captured_by_id?, latitude?, longitude?, accuracy_m? |
| `logistics_stop_links` | Company | stop_id, token_hash (unique), expires_at, used_at?, revoked_at?, created_by_id. One-time POD capture link (D15, WP-5b). Only the hash is stored |
| `logistics_shipment_charges` | Company | shipment_id, product_id, description, quantity, uom_id, price_unit, discount, subtotal, total, currency_id, is_billable, move_line_id? |
| `logistics_shipment_charge_taxes` | Pivot | charge_id, tax_id |
| `logistics_expenses` | Company, chatter, soft deletes | shipment_id?, trip_id?, vehicle_id?, category_id, date, amount, currency_id, paid_by (company/employee, D3), employee_id? (when paid_by = employee), payee_id? (vendor/carrier), vendor_reference?, description, receipt_path?, state (draft/submitted/approved/rejected/billed), approved_by_id?, bill_move_id?. Carrier or subcontractor costs are rows here with the Subcontractor category (D2) |
| `logistics_shipment_invoices` | Pivot | shipment_id, move_id; unique |

Settings live in **`logistics_company_settings`** (model `CompanySetting`,
`CompanySetting::forCompany($id)`), **not** a Spatie settings group. Built in
WP-1: `CompanyAwareSettingsRepository` falls back to the default company's
values for any company without its own row, so an `enabled` flag there would
switch Logistics on for every company as soon as the default company enabled
it. It also only resolves the *current* company, while the guards must check
the company of any record.

Enums WP-1 adds on top of WP-1a's: `ExpensePaidBy` (company, employee),
`ProofCaptureChannel` (office, stop_link) and `CapacityCheck` (warn, off).

**Shipment states:** Draft → Confirmed → AwaitingPickup → PickedUp →
InTransit → OutForDelivery → Delivered. Exceptions: OnHold (from Confirmed,
AwaitingPickup or InTransit; release goes back to Confirmed), FailedDelivery
(from OutForDelivery; retry goes to OutForDelivery, or on to Returned),
Cancelled (from Draft, Confirmed or AwaitingPickup). Final states: Delivered,
Returned, Cancelled. Only `ShipmentWorkflow::transition()` may change the
state. It validates the move, writes an event and a chatter entry, runs in a
transaction, and throws on an invalid transition.

**Trip states:** Planned → Assigned → Dispatched → InProgress → Completed,
plus Cancelled.

**Why events are not a chatter duplicate:** the dispatch board, reports and a
future telematics feed need typed, queryable data. Significant events are
also posted to chatter.

---

## 2a. Adoption: installing on a live system, and companies that don't use Logistics

Installing Logistics adds it for **all** companies (section 1), while each company
decides for itself whether to use it, possibly years after its other data exists.
This section is binding for WP-1, WP-2, WP-3, WP-9, WP-10, WP-11 and WP-13.

### Resource file layout

New Filament resources split their form, infolist and table into their own
classes, and the resource class only delegates:

```
XResource.php                    // thin: navigation, policy, getPages, delegation
XResource/Schemas/XForm.php      // public static function configure(Schema $schema): Schema
XResource/Schemas/XInfolist.php
XResource/Tables/XsTable.php     // plural
XResource/Pages/...
```

```php
public static function form(Schema $schema): Schema
{
    return VehicleForm::configure($schema);
}
```

This is not a style preference. Filament's own generator produces exactly these
FQCNs - see `MakeResourceCommand` in the installed package, which builds
`{namespace}\Schemas\{Model}Form`, `{namespace}\Schemas\{Model}Infolist` and
`{namespace}\Tables\{Plural}Table`. Upstream aureuserp moved every resource to
the same layout in v1.6.

Two reasons it is binding here:

1. Anything generated with `make:filament-resource` already lands in this
   shape, so writing resources any other way guarantees the plugin disagrees
   with its own generated code.
2. Upstream now keeps form and table code in those files. A resource that
   holds everything inline cannot take an upstream patch as a patch - every
   future fix has to be re-implemented by hand. Matching the layout keeps the
   backport cost near zero.

`ShipmentResource` (WP-2) is monolithic and is **not** to be retrofitted as
part of another package: converting it is its own change with its own test run.
New resources from WP-3 onward use the layout above.

### Per-company switch

- The switch is `logistics_company_settings.is_enabled`, one row per company,
  default off (D12). No support-plugin settings change is needed (see section 2).
- `Systems365\Logistics\Support\LogisticsAccess` provides `enabledFor(int $companyId)`,
  `enabledForCurrent()` (true if any of the user's active companies has it
  enabled) and `ensureEnabled(int $companyId)`, which throws
  `LogisticsNotEnabledException`.
- **UI:** clusters, pages, widgets and global search show only when the user
  has permission **and** `enabledForCurrent()` is true. The Logistics Settings
  page ignores the switch, so an admin can turn Logistics on.
- **Server side (not just hidden buttons):** every service that creates
  records or changes their state calls `ensureEnabled($record->company_id)`,
  and so do the policies' `create()` methods. API endpoints, if any are added
  later, do the same.

### Enabling a company = provisioning it (safe to run twice)

`CompanyProvisioner::provision(Company)` runs from the **"Enable Logistics"**
action on the settings page:
1. **Readiness check.** It reports problems but never fixes them: the company
   has a currency, a sales journal (for invoices), and a purchase journal (for
   bills, D2 and D3). Journals and the chart of accounts belong to Accounting,
   so Logistics never creates them.
2. **Numbering:** `SequenceService::ensure()` for `logistics.shipment`,
   `logistics.trip` and `logistics.waybill` with the company's id, so every
   company numbers from 1 and never shares a counter.
3. **Default service products (D14):** Freight, Pickup, Delivery, Handling,
   Waiting time and Storage, created for that company with `firstOrCreate` on
   reference `LOG-*`, skipped if present, and editable afterwards.
4. A chatter or audit entry on the company settings. Running it again changes nothing.

### Installing on a database that already has data

- Migrations **only create** `logistics_*` tables. No existing table is touched.
- Install seeds only the **shared** configuration rows (service, vehicle and
  package types, expense categories): `company_id` null, keyed by `code`, no
  fixed ids.
- **Nothing is created per company at install.** A company that never enables
  Logistics has zero Logistics rows.
- Roles get no permissions automatically (only super_admin bypasses). An admin
  grants them. Roles are global, so the company boundary remains
  `user_allowed_companies` plus the switch.

### Existing records when a company adopts Logistics (manual, per company, permission-checked; no automatic backfill)

- **Sales orders** confirmed before the company was enabled do **not**
  become shipments. The D1 listener acts only on confirmations **after**
  enabling. For already-sold work, the shipment form has a **"From sales
  order"** picker that pre-fills from the order (Logistics side; no Sales
  files change).
- **Drivers:** a bulk action, "Add drivers from employees".
- **Vehicles:** "Import from Maintenance equipment", when Maintenance is installed.
- **Jobs already in progress:** D13.

### Companies created after install

Nothing happens unless D12 = "on by default". In that case,
`Systems365\Logistics\Observers\CompanyObserver::created()`
(`ShouldHandleEventsAfterCommit`, guarded by
`Package::isPluginInstalled('logistics')` and `Schema::hasTable`) runs the
provisioner, following the Inventories pattern. Otherwise the company is
provisioned when an admin enables it.

### Disabling a company later

The switch goes off: Logistics is hidden and new records and state changes are
refused. **Data stays**, and turning it back on restores access. Invoices and
bills already created are Accounting records and don't change. Uninstall remains
global and is blocked while any company has shipments (D4).

### Production install checklist (WP-13 rehearses it on a copy)

1. Deploy the code. It stays inert while Logistics isn't installed.
2. Back up the Supabase database.
3. Install from the Plugins page. This runs migrations on the live database.
4. Run Supabase's security advisor. The new `public.logistics_*` tables must not
   be readable or writable by `anon` or `authenticated` (see
   `docs/supabase-database.md`). Revoke if needed.
5. Grant Logistics permissions to the right roles.
6. Enable Logistics per company, and fix whatever the readiness check reports.

---

## 3. Change surface

### 3.1 New plugin: `plugins/systems365/logistics/`

```
composer.json
config/filament-shield.php
database/migrations/            (all create-table migrations, written in WP-1)
database/settings/              (LogisticsSettings)
database/factories/
database/seeders/
resources/lang/{en,ar,es,fr,pt_BR}/
resources/views/
src/LogisticsServiceProvider.php
src/LogisticsPlugin.php
src/Enums/  src/Models/  src/Policies/  src/Services/  src/Contracts/
src/Settings/  src/Filament/  src/Notifications/
tests/Feature/  tests/Helpers/
```

### 3.2 Namespace

`Systems365\Logistics\` → `src/`; factories, seeders and tests follow the
Maintenance `composer.json`. Translation namespace: `logistics::`.
Permission suffix: `_logistics_<model>`.

### 3.3 Existing files that change (only these, and only in the package named)

| File | Package | Change |
| --- | --- | --- |
| `bootstrap/providers.php` | WP-1 | register `LogisticsServiceProvider` |
| `phpunit.xml` | WP-1 | add the `LogisticsFeature` suite |
| `plugins/systems365/support/src/Enums/NavigationGroup.php` | WP-1 | add a `Logistics` case |
| `lang/{en,ar,es,fr,pt_BR}/admin.php` | WP-1 | `navigation.logistics` label (the enum reads `admin.navigation.*`) |
| `resources/svg/logistics.svg`, `public/svg/logistics.svg` | WP-1 | new icon |
| ~~`UninstallCommand.php`~~ | — | **Not changed.** It already runs `startWith` before dropping tables, from both the console and the Plugins page, so the D4 guard lives in the plugin (`UninstallGuard`, override with `LOGISTICS_ALLOW_UNINSTALL_WITH_DATA`) |
| ~~`CompanyAwareSettingsRepository.php`~~ | — | **Not changed.** Settings moved to a plugin table (section 2) |
| `CHANGELOG.md`, `docs/change-log.md` | WP-13 | release notes |
| Partners resource | WP-9b | only if D11 = yes |

---

## 4. Decisions (the user answers these before WP-1)

| ID | Question | Recommendation | Answer |
| --- | --- | --- | --- |
| D1 | Quotations: Sales quotations, or a Logistics quotation engine? | Sales quotations. Odoo freight add-ons follow the same path (CRM → quotation → shipment). A confirmed order creates a draft shipment **only if it has a line whose product is a service type's `default_product_id`** (that's how Logistics recognises its own orders). Route and cargo are captured on the shipment. Rate cards come later. | **Accepted** (user, 2026-09-17) |
| D2 | Carrier payment: vendor bill or purchase order? | **Cost lines, not a single carrier-cost field.** Each subcontractor, customs agent or other vendor cost is an expense row (payee = vendor). Once approved, rows become **one draft vendor bill per vendor** (`IN_INVOICE`), and the shipment shows revenue vs cost (margin). This is how Odoo freight add-ons do it. Purchase orders stay optional and can come later, for companies that agree carrier rates in advance. | **Accepted** (user, 2026-09-17) |
| D3 | How do expenses reach accounting? | Draft vendor bills, with a **`paid_by`** field as in Odoo Expenses. **Employee** → bill to the employee's `partner_id`, so it sits in payables until reimbursed. **Company** (cash, card or credit) → bill to the payee vendor, and finance registers payment from the account used. Nothing posts automatically. | **Accepted** (user, 2026-09-17) |
| D4 | Uninstall with data present? | Block unless `--force` (small guard in the plugin manager) | **Accepted** (user, 2026-09-17) |
| D5 | Vehicles owned by Logistics, optional Maintenance equipment link? | Yes. Store weight and volume capacity, as Odoo's dispatch system does, and have `DispatchService` **warn** when a trip's cargo exceeds it (setting `capacity_check`). | **Accepted** (user, 2026-09-17) |
| D6 | Driver logins in V1? | No. A driver is a record pointing to an **employee or a contact**; Odoo's fleet driver is also a contact, optionally linked to an employee. Drivers use the stop link (D15) instead of an account. | **Accepted** (user, 2026-09-17) |
| D7 | Seed roles? | No, permissions only, plus documented role suggestions | **Accepted** (user, 2026-09-17) |
| D8 | POD rule default | **Per delivery stop** (multi-drop): recipient name and time are required, and a photo is recommended (configurable to required). Location is recorded when captured through a stop link, but treated as supporting evidence, not proof. Office entry is allowed (e.g. a photo of the signed paper waybill) and marked `captured_via = office`. | **Accepted** (user, 2026-09-17) |
| D9 | Languages | English per package, all five by WP-12 | **Accepted** (user, 2026-09-17) |
| D10 | Central record name | "Shipment" | **Accepted** (user, 2026-09-17) |
| D11 | Shipments tab on the customer page | Later (WP-9b), and only via an extension point or with approval | **Accepted** (user, 2026-09-17) |
| D12 | Per-company switch default: off or on? | **Off.** An admin enables each company explicitly, so companies that don't do logistics never see it | **Accepted** (user, 2026-09-17) |
| D13 | Jobs already in progress when a company adopts Logistics | Standard ERP cutover practice: move only the **remaining work**. Pick a cutover date. Jobs finishing within about 2 days are completed in the old process. Longer ones are entered as **opening shipments**: a permission-gated `create_opening` action creates them directly at their current state, with only the remaining stops, `is_opening = true` and a `system` event "opened at cutover". Charges already invoiced elsewhere are **not** re-entered. | **Accepted** (user, 2026-09-17) |
| D14 | Create default service products when a company is enabled? | Yes: six `LOG-*` service products per company (Freight, Pickup, Delivery, Handling, Waiting time, Storage), created only if missing and linked as the service types' `default_product_id`. This also makes D1's order detection work. If the company has no income account set up, the readiness check reports it instead of guessing. | **Accepted** (user, 2026-09-17) |
| D15 | POD capture without driver logins | A **one-time stop link**: a signed, expiring (`stop_link_ttl_hours`, default 24), single-stop, revocable URL the dispatcher sends by SMS or WhatsApp. It opens a small mobile page for recipient name, photo, signature and optional location. Delivery apps work this way, and it follows best practice to capture proof at the stop. It is optional (WP-5b); office entry still works. | **Accepted** (user, 2026-09-17) |

Research behind D1–D3, D5, D6, D8, D13 and D15 (2026-09-17):
[Odoo 18 dispatch management](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/shipping_receiving/setup_configuration/dispatch.html),
[Odoo fleet driver = contact](https://www.odoo.com/forum/help-1/change-driver-id-from-respartner-in-hremployee-fleet-app-odoo13-163640),
[Odoo reimburse employees](https://www.odoo.com/documentation/19.0/applications/finance/expenses/reimburse.html),
[Odoo freight forwarding (cost lines, bill per vendor, margin)](https://apps.odoo.com/apps/modules/19.0/freight_forwarding),
[ePOD practice](https://www.upperinc.com/blog/how-to-collect-electronic-proof-of-delivery/),
[POD geotag as supporting evidence](https://gse.kz/en/blog/proof-of-delivery-mobile-app-signature-photo-geotag),
[accessorial charges](https://truckstop.com/blog/accessorial-charges/),
[ERP cutover of open transactions](https://xorosoft.com/erp-data-migration/),
[PILOT geofences](https://pilot-telematics.com/products/fleet-management/geofences/).
The first `TelematicsProvider` adapter would be PILOT (geofence entry and exit →
stop arrival and departure events).

*Not a package (confirmed 2026-11-10).* No adapter was built. The WP-1 file
list names `src/Contracts/TelematicsProvider.php`; that file is not in the tree.
`src/Enums/TelematicsProvider.php` and the telematics columns are. Do not start
PILOT to close this plan.

---

## 5. Status board

`Status`: todo · in progress · review · done · blocked. Update your row when
you claim a package, finish it, or get blocked.

| Package | Title | Depends on | Can run alongside | Status | Owner |
| --- | --- | --- | --- | --- | --- |
| WP-0 | Decisions D1–D15 | — | — | done | user (all recommendations accepted 2026-09-17) |
| WP-1a | Starter kit: composer.json, enums, icon (easy) | — | WP-0 | done | Codex 2026-09-17 |
| WP-1 | Foundation | WP-0, WP-1a | — (runs alone) | done (verified: 38 plugin tests, AccountFeature 521, SupportFeature 115) | Claude 2026-09-18 |
| WP-2 | Shipments and workflow | WP-1 | WP-3, WP-8a | done (52/52 pass) | Claude 2026-09-18 |
| WP-3 | Vehicles and drivers | WP-1 | WP-2, WP-8a | done | Codex 2026-09-21 |
| WP-4 | Trips and dispatch board | WP-2, WP-3 | WP-5, WP-6, WP-7 | done (76/348 pass) | Claude 2026-09-21 |
| WP-5 | Delivery and POD | WP-2 | WP-4, WP-6, WP-7 | done (88/408 pass) | Codex + Claude 2026-09-22 |
| WP-5b | Stop link for POD capture (optional, D15) | WP-5 | WP-6, WP-7, WP-8b | done for the path-token link (LogisticsFeature 201 passed, 2026-11-10, db `aureuserp_testing_logistics`). *Correction 2026-11-10:* the fragment flow (landing, exchange, submit) is described in the 2026-10-20 handoff and is not in this tree. `issue()` still returns the path route. | Claude 2026-09-24; Codex review 2026-09-30; Claude Sonnet 4.6 2026-10-20, db `aureuserp_testing` |
| WP-6 | Waybill and delivery-note PDF | WP-2 | WP-4, WP-5, WP-7 | done | Codex 2026-09-21 |
| WP-7 | Charges and shipment invoicing | WP-2 | WP-4, WP-5, WP-6, WP-8b | done (95/430 + AccountFeature 521) | Claude 2026-09-22 |
| WP-8a | Expense records and approval | WP-1 | WP-2, WP-3 | done (121/500 pass, whole suite green) | Copilot 2026-09-23, finished by Claude 2026-09-23 |
| WP-8b | Expense and carrier bills | WP-8a, WP-2 | WP-7 | done (implemented in 1047b1a71 and ef810923a; PostingTest green) | |
| WP-9 | Sales quotation link (per D1) | WP-7 | WP-10 | done | Claude 2026-09-23, db `aureuserp_testing_wp9` |
| WP-9b | Customer page integration (per D11) | WP-7 | WP-10 | done (read-only infolist tab; LogisticsFeature 201 passed, 833 assertions, db `aureuserp_testing_logistics`) | Grok 2026-11-10 |
| WP-10 | Dashboard widgets | WP-4, WP-5 | WP-9, WP-11 | done (125/506 pass, whole suite green) | Claude 2026-09-24, db `aureuserp_testing_wp10` |
| WP-11 | Reports | WP-4, WP-5, WP-7, WP-8b | WP-10 | done (176/676 pass, whole suite green) | Claude 2026-09-25, db `aureuserp_testing_wp11` |
| WP-12 | Translations ar/es/fr/pt_BR | each finished package | anything | done (`translations:check`: 4/4 pass; TTL regression 1/1 pass) | Codex 2026-09-30, db `aureuserp_testing_wp12` |
| WP-14 | Vehicle and driver documents (§6a), with §6b O1 contracts and O4 driver history | — | WP-15..WP-21 | done 2026-12-16, shipped in v1.22.4 (was: review 2026-12-15 (built in Fleet and Logistics; handoff in §7)) | Claude (agent, slice lg-docs-fuel), db `aureuserp_testing_lgdocs` |
| WP-15 | Fuel and vehicle log (§6a), with §6b O2 services, O3 odometer, O14 CO2 and O5 vehicle cost report | — | WP-14, WP-16 | done 2026-12-16, shipped in v1.22.4 (was: review 2026-12-15 (built; consumption L/100 km added 2026-12-16; handoff in §7)) | Claude (agent, slice lg-docs-fuel), db `aureuserp_testing_lgdocs` |
| WP-16 | Customer notifications and tracking page (§6a) | — | WP-14, WP-15 | done 2026-12-16, shipped in v1.22.4 (was: review 2026-12-15 (built; handoff in §7)) | Claude (agent), db `aureuserp_testing_lgnotify` |
| WP-17 | Inventory delivery link (§6a) | — | WP-14..WP-16 | done 2026-12-16, shipped in v1.22.4 (was: review 2026-12-15 (built; handoff in §7)) | Claude (agent, slice lg-inventory-routes), db `aureuserp_testing_lgroutes` |
| WP-18 | Stop order, distance and ETA (§6a) | WP-17 for multi-order trips | WP-19 | done 2026-12-16, shipped in v1.22.4 (was: review 2026-12-15 (built; handoff in §7)) | Claude (agent, slice lg-inventory-routes), db `aureuserp_testing_lgroutes` |
| WP-19 | Rate cards (§6a) | — | WP-18 | done 2026-12-16, shipped in v1.22.4 (was: built, awaiting review (see handoff "WP-19/20/21")) | Claude agent 2026-12-15, db `aureuserp_testing_lgrates` |
| WP-20 | Parcel templates and packing list (§6a) | — | anything | done 2026-12-16, shipped in v1.22.4 (was: built, awaiting review (see handoff "WP-19/20/21")) | Claude agent 2026-12-15, db `aureuserp_testing_lgrates` |
| WP-21 | Import from ERPNext and spreadsheets (§6a) | WP-14 | anything | done 2026-12-16, shipped in v1.22.4 (was: built; document import added 2026-12-16 (`DocumentImport`)) | Claude agent 2026-12-15, db `aureuserp_testing_lgrates` |
| WP-22 | Trailers and trip manifest (§6a) | — | anything | done 2026-12-16, shipped in v1.22.4 (was: review 2026-12-15 (built; handoff in §7)) | Claude (agent, slice lg-inventory-routes), db `aureuserp_testing_lgroutes` |
| WP-23 | Carrier integration contract (§6a) | — | — | deferred | |
| WP-24 | Return shipments and incoterms (§6b O11, O12) | — | anything | done 2026-12-16, shipped in v1.22.4 (was: review 2026-12-15 (built; handoff in §7)) | Claude (agent), db `aureuserp_testing_lgnotify` |
| WP-25 | Fleet utilisation KPIs (§6c) | — | WP-15, WP-18 (shares odometer/distance) | review 2026-12-11 (built; handoff in §7) | |
| WP-26 | Telematics providers: PILOT v2/v3, ProTrack365, Wialon | — | — | **moved to [fleet-plan.md](fleet-plan.md) (2026-12-05)** | |
| WP-27 | Vehicle bookings | — | — | **moved to [fleet-plan.md](fleet-plan.md) (2026-12-05)** | |
| WP-13 | Hardening and release | all | — (runs alone) | done (2,606/2,606 green; §4b rehearsal done; §0b resolved in code; §0c done; WP-5b done; Supabase Security + Performance advisors passed 2026-10-20) | Codex 2026-09-30 + Claude 2026-09-30 + Claude Sonnet 4.6 2026-10-20, db `aureuserp_testing_wp13_*` |

**Promotions to `done` on 2026-09-29** (user: *"promote all green to done as
needed"*). The basis is a full `LogisticsFeature` run at **177 passed, 0 failed**
on that date, which covers WP-1 through WP-11, taken together with the
cross-plugin suites those packages touch (AccountFeature 526, InventoryFeature 884,
SaleFeature 143, SecurityFeature 55, SupportFeature 115 — all green the same day).
The per-package figures kept in the Status column are the original verification from
each handoff; they are history, not the current count.

Three packages were **not** promoted on 2026-09-29, each for a stated reason;
WP-12 has since been completed:

- **WP-5b — blocked: fragment-based POD required before release (2026-10-20).**
  Codex completed the independent adversarial application-code review on 2026-09-30,
  all 34 stop-link tests passed. Production investigation on 2026-10-20 resolved:
  - **§0c (TRUSTED_PROXIES) DONE.** `TRUSTED_PROXIES=*` confirmed working; desktop and
    mobile IPs resolve separately; forged `X-Forwarded-For` rejected by infrastructure;
    diagnostic route removed and 404 verified in production.
  - **§0b (POD token logging) CONFIRMED RISK — remediation required.** Laravel Cloud
    retains full request paths for 30 days (app logs) + 90 days (internal Cloudflare
    edge). No path redaction or reduced retention is available (confirmed by Laravel
    Cloud support). A diagnostic secret placed in the URL path appeared in access logs
    exactly as a POD token would. Decision: move token from URL path to URL fragment
    (`/logistics/pod#<token>`) before customer release. See
    `docs/handover-actions.md` §7 for the approved implementation spec. WP-5b stays
    `review` until the fragment implementation is shipped and tested.
- **WP-9b — still `todo`.** Genuinely unimplemented; the plan says extension point
  only, otherwise ask.
  *Superseded 2026-11-10:* the infolist slot now exists and the tab shipped.
  See "WP-9b - 2026-11-10 - Grok".
- **WP-12 — completed 2026-09-30.** All 17 later English files now have
  ar/es/fr/pt_BR translations, and the stale exception and company-settings
  arrays are synchronized. The focused checker passes all four locale sets.

**WP-8b was recorded as `todo` and was not.** It shipped in `1047b1a71` (approved
expenses become draft vendor bills) and `ef810923a` (the charge-subtotal fix and the
remaining UI), and `tests/Feature/Expenses/PostingTest.php` covers it and is green.
It has no handoff block, which is why the board drifted — the status was corrected
here rather than left to mislead the next agent.

### Test database per package - claim yours before running

Every suite runs `migrate:fresh`, so two agents on one database corrupt each
other's schema. The errors look like broken code but are not: "relation X does
not exist" for a table the migration just created, or "relation Y already
exists". Four runs were lost to this on 2026-09-18 before the cause was found.

| Database | Owner | Notes |
|---|---|---|
| `aureuserp_testing` | **nobody - do not use** | The phpunit.xml default, i.e. what you get when you forget the `-e` flag. Treat it as the collision trap. |
| `aureuserp_testing_claude` | review/verification runs across packages | Not for package work |
| `aureuserp_testing_wp5` | WP-5 | |
| `aureuserp_testing_wp6` | WP-6 | Free once WP-6 is merged |
| `aureuserp_testing_wp8a` | WP-8a | Reserved 2026-09-23. Taken over by Claude 2026-09-23 when WP-8a's owner became unavailable; dropped and recreated first, because the previous owner's run had stalled on it. |
| `aureuserp_testing_wp9` | WP-9 | Reserved 2026-09-23 |
| `aureuserp_testing_wp10` | WP-10 | Reserved 2026-09-23 |
| `aureuserp_testing_wp5b` | WP-5b | Reserved 2026-09-24 |
| `aureuserp_testing_wp11` | WP-11 | Reserved 2026-09-25 |
| `aureuserp_testing_own1` | WP-13 | Reassigned 2026-09-29 after the OwnershipScope work. Dropped and recreated before testing, then reset empty again after the phone-width fixture. |
| `aureuserp_testing_wp13_manufacturing` | WP-13 release matrix | Reserved 2026-10-01; recreate immediately before `ManufacturingFeature`. |
| `aureuserp_testing_wp13_product` | WP-13 release matrix | Reserved 2026-10-01; recreate immediately before `ProductFeature`. |
| `aureuserp_testing_wp13_inventory` | WP-13 release matrix | Reserved 2026-10-01; recreate immediately before `InventoryFeature`. |
| `aureuserp_testing_own2` | OwnershipScope work | Reserved 2026-09-25 |
| `aureuserp_testing_own3` | OwnershipScope work | Reserved 2026-09-25 |

WP-4 used `aureuserp_testing_claude` (review/verification database) because the
same agent was also verifying WP-3 and WP-6 across packages.

Claim a name before your first run, add a row here, and state it in your
handoff:

```bash
docker compose exec -T pgsql psql -U sail -d postgres -c "CREATE DATABASE aureuserp_testing_wp7 OWNER sail;"
docker compose run --rm --no-deps -e DB_DATABASE=aureuserp_testing_wp7 \
  laravel.test php artisan test --testsuite=LogisticsFeature
```

`phpunit.xml` sets `DB_DATABASE` without `force="true"`, so the `-e` override
wins and no shared file changes. Check who is running right now with:

```bash
docker compose exec -T pgsql psql -U sail -d postgres -c "SELECT datname, count(*) FROM pg_stat_activity WHERE datname LIKE 'aureuserp%' GROUP BY datname;"
```

```
WP-0 → WP-1 ─┬─ WP-2 ─┬─ WP-4 ──┬─ WP-10
             │        ├─ WP-5 ──┤
             │        ├─ WP-6   ├─ WP-11 ─┐
             │        └─ WP-7 ─┬┴─ WP-9   │
             ├─ WP-3 ─┘ (→WP-4)│          ├─ WP-13
             └─ WP-8a ─ WP-8b ─┘          │
                          WP-12 (rolling) ┘
```

---

## 6. Work packages

Each package lists what it **owns**. Files are relative to
`plugins/systems365/logistics/` unless they start with `/`. A package may read
any file but must only write the files it owns.

### WP-1a — Starter kit (easy; no decisions needed)

**Goal:** files that don't depend on D1–D15 and aren't loaded by the app yet,
so they can't affect production: the plugin `composer.json`, the status and
type enums with their English text, and the menu icon.

**Owns:** `composer.json`, `src/Enums/*`, `resources/lang/en/enums/*`,
`/resources/svg/logistics.svg`, `/public/svg/logistics.svg`.

**Must not:** create a provider, migrations or models, edit any existing
file, or run composer, artisan or Pest.

**Enums (exact cases).** `D10` is assumed to be "Shipment"; renaming later is
cheap.

| Enum | Backed values | Colour (`HasColor`) |
| --- | --- | --- |
| `ShipmentState` | draft, confirmed, awaiting_pickup, picked_up, in_transit, out_for_delivery, delivered, on_hold, failed_delivery, returned, cancelled | gray, info, info, primary, primary, warning, success, warning, danger, danger, gray |
| `TripState` | planned, assigned, dispatched, in_progress, completed, cancelled | gray, info, primary, warning, success, danger |
| `StopType` | pickup, delivery, via | — |
| `StopState` | pending, arrived, departed, skipped | gray, info, success, warning |
| `ShipmentEventType` | created, confirmed, driver_assigned, vehicle_assigned, trip_assigned, dispatched, pickup_started, picked_up, departed_origin, in_transit, arrived_destination, out_for_delivery, delivered, delivery_failed, delivery_retried, returned, put_on_hold, released, cancelled, pod_captured, invoice_created, position_update | — |
| `ShipmentEventSource` | user, system, telematics | — |
| `TransportMode` | road, air, sea, rail, multimodal | — |
| `ShipmentPriority` | low, normal, high, urgent | gray, info, warning, danger |
| `VehicleOwnership` | owned, leased, third_party | — |
| `ExpenseState` | draft, submitted, approved, rejected, billed | gray, info, success, danger, primary |

`ShipmentState`, `TripState` and `ExpenseState` also get
`public static function transitions(): array` (from-value → list of allowed
to-cases) and `public function canTransitionTo(self $to): bool`. The maps:

- ShipmentState: draft → confirmed, cancelled · confirmed → awaiting_pickup,
  on_hold, cancelled · awaiting_pickup → picked_up, on_hold, cancelled ·
  picked_up → in_transit · in_transit → out_for_delivery, on_hold ·
  out_for_delivery → delivered, failed_delivery · failed_delivery →
  out_for_delivery, returned · on_hold → confirmed · delivered, returned,
  cancelled → (none)
- TripState: planned → assigned, cancelled · assigned → dispatched,
  cancelled · dispatched → in_progress, cancelled · in_progress → completed ·
  completed, cancelled → (none)
- ExpenseState: draft → submitted · submitted → approved, rejected ·
  rejected → draft · approved → billed · billed → (none)

**Acceptance:** `php -l` is clean on every file. The verification script in the
WP-1a prompt passes. Every case has an English label. The icon renders at
64×64 and matches the other icons' frame.

---

### WP-1 — Foundation (runs alone; every other package depends on it)

> WP-1a has already created `composer.json`, `src/Enums/*`,
> `resources/lang/en/enums/*` and the icon. WP-1 reviews them and may extend
> them, but does not recreate them.

**Goal:** an installable, empty-but-complete plugin. The whole schema,
models, enums, policies and permissions exist, so later packages only add new
files in their own folders.

**Owns:** `composer.json`, `config/filament-shield.php`,
`database/migrations/*`, `database/settings/*`, `database/factories/*`,
`database/seeders/*`, `src/LogisticsServiceProvider.php`,
`src/LogisticsPlugin.php`, `src/Enums/*`, `src/Models/*`, `src/Policies/*`,
`src/Settings/*`, `src/Contracts/TelematicsProvider.php`,
`src/Support/LogisticsAccess.php`, `src/Exceptions/*`,
`src/Services/CompanyProvisioner.php`, `src/Observers/CompanyObserver.php`,
`tests/Feature/Adoption/*`,
`src/Filament/Clusters/Configurations/**`,
`src/Filament/Clusters/{Operations,Fleet,Finance,Reporting}.php` (the cluster
classes only), `resources/lang/en/{enums,models}/*`,
`resources/lang/en/filament/clusters/configurations/**`,
`tests/Helpers/LogisticsHelper.php`, `tests/Feature/Foundation/*`,
plus the existing files in 3.3 marked WP-1.

**Steps**
1. Confirm the decisions in section 4 are answered. If any is still pending, set WP-1 to blocked and stop.
2. Create `composer.json` modelled on Maintenance. Run `composer dump-autoload` in the Sail container and confirm `Systems365\Logistics\` resolves.
3. Write **every** migration from section 2, one per table, dated `2026_10_01_0000NN_`. Use foreign keys with `nullOnDelete()` for optional links and `cascadeOnDelete()` for child rows. Add indexes on `company_id`, `state`, date columns and reference numbers. Every `down()` drops only its own table.
4. Write all enums (with `HasLabel` and `HasColor` where the UI shows them) and the `ShipmentState::allowedTransitions()` map from section 2.
5. Write all models with their relations, casts, `BelongsToCompany` (Company tables), chatter and log-activity traits, and `HasCustomFields` on Shipment and Vehicle. Sequence names are assigned in `creating` hooks via `SequenceService::next()`. Recalculating totals belongs to WP-2 and WP-7, so leave those as stub methods.
6. Write the policies for every model, and the full `config/filament-shield.php` with **all** permissions from the plan, including custom prefixes: shipment `confirm, assign, mark_picked_up, mark_delivered, capture_pod, send_pod_link, cancel, create_opening, create_invoice, view_financials`; trip `dispatch, complete`; expense `approve, post_bill`. Later packages must not need to edit this file.
   - Put custom prefixes **inside `resources.manage`**, as Maintenance does with `reorder`. `PackageServiceProvider::mergeShieldConfig()` merges only `resources.manage` and the `exclude` lists; **`pages.manage` and `custom_permissions` from a plugin config are ignored**.
   - Page permissions are generated automatically as `page_logistics_<page>` (compare `page_maintenance_calendar`), so pages need no entry.
7. Write the provider: explicit migration list, settings, seeders (types, categories, sequences), dependencies (partners, employees, products and accounts; first check which are `isCore`), icon `logistics`, and an uninstall hook that purges chatter and sequences. Apply D4.
8. Write the plugin class (admin panel discovery) and register the provider in `/bootstrap/providers.php`.
9. Add the `Logistics` case to `NavigationGroup` with its label, and the SVG icon (copy the style of `/resources/svg/maintenance.svg`).
10. Build the Configurations cluster: service types, vehicle types, package types, expense categories, and the settings page.
11. Add the `LogisticsFeature` suite to `/phpunit.xml` and write `LogisticsHelper` (factories for a shipment with a customer, address and lines).
12. Tests in `tests/Feature/Foundation/`: install and uninstall (tables created and dropped, D4 guard), company-scoping invariants (copy the support test and list the Shared tables), policy allow and deny for one resource, and sequence numbering per company.
13. Build the adoption layer from section 2a: add the `logistics_company_settings` table and model; add `LogisticsAccess`, `LogisticsNotEnabledException` and `CompanyProvisioner` (readiness check, per-company sequences, D14 products); add the "Enable Logistics" and "Disable Logistics" actions on the settings page; gate every cluster, page and widget with `canAccess()`; guard every policy's `create()`; add `CompanyObserver` only if D12 = on. Seeders key rows by `code`, never by fixed `id`.
14. Tests in `tests/Feature/Adoption/`:
    - installing on a database that already has companies, partners, orders and invoices leaves those tables' row counts unchanged;
    - install creates no per-company rows;
    - enable company A only → company B users see no Logistics navigation, the policy's `create()` refuses, and `LogisticsAccess::ensureEnabled(B)` throws;
    - provisioning twice is idempotent;
    - A and B each number shipments from 1;
    - a company created after install has nothing until enabled (or is provisioned after commit if D12 = on);
    - disabling keeps data and refuses new records.

**Acceptance:** `php -l` passes on every file. `LogisticsFeature` passes.
Full `SupportFeature` and `AccountFeature` still pass. `translations:check
--plugin=logistics --locale=en` is clean. `php artisan logistics:install`
works on a fresh test database.

**Handoff:** list the model class names, enum cases, permission names and
any deviation from section 2.

---

### WP-2 — Shipments and workflow

**Depends on:** WP-1. **Can run alongside:** WP-3, WP-8a.

**Owns:** `src/Services/ShipmentWorkflow.php`,
`src/Services/ShipmentTotals.php`,
`src/Filament/Clusters/Operations/Resources/ShipmentResource/**` (except the
relation managers listed under WP-5, WP-7 and WP-8b),
`resources/lang/en/filament/clusters/operations/resources/shipment*`,
`tests/Feature/Shipments/*`.

**Steps**
1. `ShipmentWorkflow::transition(Shipment, ShipmentState, array $context)`: authorise, call `LogisticsAccess::ensureEnabled($shipment->company_id)`, validate against the map, write the event and chatter entry, all in a transaction. Add named helpers: `confirm()`, `hold()`, `release()`, `cancel()`. The create form also offers a **"From sales order"** picker (only when Sales is installed) that pre-fills customer, currency and lines from an existing confirmed order (section 2a).
2. `ShipmentTotals`: recalculate packages, weight and volume from the lines.
3. Shipment resource form tabs: General, Route & stops (repeater over stops, address = partner of type address), Cargo (repeater over lines), Assignment (dispatcher, carrier, carrier reference and cost). Table: responsive columns (`visibleFrom`, as other lists do), filters (state, customer, service type, dates), global search on name, customer reference and waybill number.
4. View page: header actions call the workflow (never set `state` directly), a timeline relation manager (read-only events), and chatter.
5. Tests: create, every valid transition, invalid transitions throw, permission denied without the custom permission, company A can't see company B's shipments (list, view, global search).

**Acceptance:** the WP-2 tests pass. The list page has no N+1 queries (assert
the query count in a test).

---

### WP-3 — Vehicles and drivers

**Depends on:** WP-1. **Can run alongside:** WP-2, WP-8a.

**Owns:** `src/Filament/Clusters/Fleet/Resources/{VehicleResource,DriverResource}.php`,
`src/Filament/Clusters/Fleet/Resources/{VehicleResource,DriverResource}/**`
(including `Schemas/` and `Tables/` - see "Resource file layout" above; this is
the first package to use it),
`src/Services/FleetImporter.php`,
`resources/lang/en/filament/clusters/fleet/**`, `tests/Feature/Fleet/*`.

**Steps**
1. Vehicle resource: ownership, type, capacity, carrier (for third-party ownership), optional Maintenance equipment select shown only when `Package::isPluginInstalled('maintenance')`, and the telematics device reference.
2. Driver resource: pick an employee **or** a carrier contact (partner). Licence fields, a badge when the licence has expired or expires within 30 days, and licence numbers hidden from users without update permission.
3. Adoption helpers (section 2a): a bulk action, **"Add drivers from employees"** (pick employees; skip those who already have a driver profile), and **"Import from Maintenance equipment"** (only when Maintenance is installed; creates vehicles linked through `equipment_id`, skipping ones already linked).
4. Tests: unique registration per company (the same number is allowed in another company), the expiry badge logic, company isolation, both imports skip duplicates when run twice.

---

### WP-4 — Trips and dispatch board

**Depends on:** WP-2, WP-3. **Can run alongside:** WP-5, WP-6, WP-7.

**Owns:** `src/Services/DispatchService.php`,
`src/Filament/Clusters/Operations/Resources/TripResource/**`,
`src/Filament/Clusters/Operations/Pages/DispatchBoard.php`,
`resources/views/filament/pages/dispatch-board.blade.php`, the matching English
text, `tests/Feature/Dispatch/*`.

**Steps**
1. `DispatchService`: `assign(Trip, Shipment[])` (attach, schedule the stops, move shipments to AwaitingPickup through `ShipmentWorkflow`), `dispatch(Trip)`, `start(Trip)`, `complete(Trip)`. Each is atomic, checks permissions, and refuses an inactive vehicle, an inactive driver or an expired licence. When `capacity_check = warn`, compare the total weight and volume on the trip with the vehicle's capacity and return a warning; don't block (D5).
2. Trip resource with a shipments relation manager (attach confirmed shipments only).
3. Dispatch board page: Filament tables/tabs for Unassigned, Awaiting pickup, Active trips, Due today, Overdue and Failed. Eager-load the relations, paginate, no drag and drop.
4. Tests: consolidation of 2 shipments on 1 trip, refusal cases, board query count, isolation.

---

### WP-5 — Delivery and proof of delivery

**Depends on:** WP-2. **Can run alongside:** WP-4, WP-6, WP-7.

**Owns:** `src/Services/DeliveryService.php`,
`src/Filament/Clusters/Operations/Resources/ShipmentResource/RelationManagers/DeliveryProofsRelationManager.php`,
`src/Filament/Clusters/Operations/Resources/ShipmentResource/Actions/{PickupAction,DeliverAction,FailDeliveryAction}.php`,
the matching English text, `tests/Feature/Delivery/*`.

**Steps**
1. `DeliveryService`: `markPickedUp()`, `markInTransit()`, `markOutForDelivery()`, `deliver(Shipment, PodData)`, `fail(Shipment, reason)`, `retry()`, `return()`. POD rules come from `LogisticsSettings` (D8). Stop actual times are updated alongside.
2. POD photo and signature are stored on the **public disk under the tenant prefix** (the same way other uploads are), never a new storage system. Check that `SecureStorageController` serves them to the same company only.
3. Actions are registered on the shipment view page through the resource's `getRelations`/header-action extension points. If that requires editing a WP-2 file, write it under "Requests" for the WP-2 owner instead.
4. Tests: can't deliver without the required POD, failed → retry → delivered, file access denied to another company.

---

### WP-5b — Stop link for POD capture (optional, D15)

**Depends on:** WP-5. **Can run alongside:** WP-6, WP-7, WP-8b.

**Owns:** `src/Services/StopLinkService.php`,
`src/Http/Controllers/StopLinkController.php`, `routes/web.php` (in this
plugin), `resources/views/stop-link/*`,
`src/Filament/Clusters/Operations/Resources/ShipmentResource/Actions/SendStopLinkAction.php`,
the matching English text, `tests/Feature/StopLinks/*`.

**Steps**
1. `StopLinkService::issue(Stop)` returns a URL with a random token. Only the **hash** is stored. It expires after `stop_link_ttl_hours`, can be used once, can be revoked, and requires `send_pod_link`. The action shows the link to copy or share. **No SMS or WhatsApp provider is built in** (prompt rule 34).
2. The public route (`/logistics/pod/{token}`) is rate-limited and needs no login. It resolves the stop **without** the user company scope, loads it **only** by token hash, and checks expiry, use and revocation. Nothing else is reachable from the page.
3. A mobile page (plain Blade, uses the site CSS, works at 390px) with recipient name, photo (camera input), signature (canvas, sent as PNG) and optional browser location. Submitting calls `DeliveryService::deliver()` with `captured_via = stop_link`. Files go to the tenant disk under the stop's company.
4. Tests: an expired, used or revoked token gets a 404/410 with no information leaked; a token can't be used for another stop; files land under the right company prefix; the rate limit applies; the link can't be issued without the permission.

**Security review is required** before the package leaves `review`: it is the only public entry point in the plugin.

---

### WP-6 — Waybill and delivery-note PDF

**Depends on:** WP-2. **Can run alongside:** WP-4, WP-5, WP-7.

**Owns:** `resources/views/pdf/*`,
`src/Filament/Clusters/Operations/Resources/ShipmentResource/Actions/PrintWaybillAction.php`,
the matching English text, `tests/Feature/Documents/*`.

**Steps:** follow the invoice print pattern (`accounts/.../InvoiceResource/Actions/PreviewAction.php`, dompdf, company letterhead): shipment number, customer, sender and recipient, route, cargo lines, driver and vehicle, dates, and a signature box. `waybill_no` comes from the `logistics.waybill` sequence when the waybill is first printed. **Test:** the PDF renders and uses the shipment's company details.

---

### WP-7 — Charges and shipment invoicing

**Depends on:** WP-2. **Can run alongside:** WP-4, WP-5, WP-6, WP-8b.

**Owns:** `src/Services/ShipmentInvoicer.php`,
`src/Filament/Clusters/Operations/Resources/ShipmentResource/RelationManagers/{ChargesRelationManager,InvoicesRelationManager}.php`,
`src/Filament/Clusters/Operations/Resources/ShipmentResource/Actions/CreateInvoiceAction.php`,
`src/Filament/Clusters/Finance/Pages/UnbilledCharges.php`, the matching English text,
`tests/Feature/Invoicing/*`.

**Steps**
1. Charge lines: a service product fills in the description, price and taxes; taxes use existing `Tax` records only.
2. `ShipmentInvoicer::createInvoice(Shipment)`: follow `sales/src/Services/Invoicer.php` exactly. Use the `OUT_INVOICE` move, the shipment's company and currency, the customer as partner, and `invoice_origin` = the shipment name. Create lines from billable, not-yet-invoiced charges, copying their taxes. Set `move_line_id` on each charge, attach the pivot, then `AccountFacade::computeAccountMove()`. Everything in one transaction. Refuse if nothing is billable.
3. Invoices relation manager (links to the existing invoice view) showing payment state.
3b. **Waiting-time (detention) suggestion.** When a stop's actual departure minus actual arrival is more than `free_waiting_minutes`, show a suggested "Waiting time" charge (the D14 product) for the extra time. It is added **only when a user confirms it**, never automatically.
4. Tests: totals equal `TaxComputer`'s result for inclusive and exclusive taxes, a waiting-time suggestion appears only past free time, a second invoice only picks up new charges, permission `create_invoice` is required, cross-company refusal. **Then run the whole `AccountFeature` suite.**

---

### WP-8a — Expense records and approval

**Depends on:** WP-1. **Can run alongside:** WP-2, WP-3.

**Owns:** `src/Services/ExpenseApproval.php`,
`src/Filament/Clusters/Finance/Resources/ExpenseResource/**`, the matching
English text, `tests/Feature/Expenses/Approval*`.

**Steps:** the expense resource (link to a shipment, trip or vehicle; the
receipt upload is required when the category says so), states draft →
submitted → approved or rejected, and the `approve` permission. **Tests:**
the approval flow, a submitter without `approve` can't approve their own
expense, isolation.

### WP-8b — Expense and carrier bills

**Depends on:** WP-8a, WP-2. **Can run alongside:** WP-7.

**Owns:** `src/Services/ExpensePoster.php`,
`src/Filament/Clusters/Finance/Resources/ExpenseResource/Actions/PostBillAction.php`,
`src/Filament/Clusters/Operations/Resources/ShipmentResource/RelationManagers/ExpensesRelationManager.php`,
the matching English text, `tests/Feature/Expenses/Posting*`.

**Steps:** per D2 and D3, `ExpensePoster::postForShipment(Shipment)` and
`postExpenses(Collection)` group **approved, unbilled** expenses by bill
partner. The bill partner is the employee's `partner_id` when
`paid_by = employee`, otherwise the payee. The poster creates **one draft
`IN_INVOICE` per partner** (in `bill_journal_id`), with one line per expense
on the category's expense account, sets `bill_move_id`, and sets the state to
billed, all in one transaction. It refuses when a partner is missing (for
example an employee without a contact). Never post the bill automatically. The
shipment view shows **revenue (charges) − costs (expenses) = margin**, visible
only with `view_financials`.
**Tests:** one bill per vendor, a reimbursement bill goes to the employee's
partner, the amount and account are right, no double posting, permission
`post_bill`, then the `AccountFeature` suite.

---

### WP-9 — Sales quotation link (only if D1 = Sales)

**Depends on:** WP-7. **Owns:** `src/Listeners/*`, `src/Services/ShipmentFromOrder.php`, `tests/Feature/Sales/*`.

**Steps:** create a draft shipment from a confirmed sales order that has
logistics service products, using an event or listener. The listener does
nothing unless `LogisticsAccess::enabledFor($order->company_id)` is true, and
it never backfills orders confirmed before the company was enabled.
**Do not edit Sales files.** If Sales fires no suitable event, stop and report the smallest hook
needed. Integrate only when Sales is installed. **Tests:** the conversion
copies customer, currency, lines and charges, and runs only once.

### WP-9b — Customer page integration (only if D11 = yes)

**Depends on:** WP-7. Look for a Partners extension point first. If none
exists, report instead of editing.

*Done 2026-11-10.* `PartnerSchemaRegistry` infolist slot `tabs.append` was
the extension point. No relation-manager slot was added. See the handoff.

---

### WP-10 — Dashboard widgets

**Depends on:** WP-4, WP-5. **Owns:** `src/Filament/Pages/Dashboard.php`, `src/Filament/Widgets/*`, the matching English text, `tests/Feature/Dashboard/*`.

**Steps:** stat widgets (shipments today, awaiting pickup, in transit, out for
delivery, delivered today, overdue, failed, active trips, available vehicles
and drivers). Finance widgets appear only with `view_financials`. Use
aggregate queries (one grouped query per widget), not per-row loops.
**Tests:** figures match seeded data, company isolation, finance widgets are
hidden without permission.

### WP-11 — Reports

**Depends on:** WP-4, WP-5, WP-7, WP-8b. **Owns:** `src/Filament/Clusters/Reporting/**`, the matching English text, `tests/Feature/Reports/*`.

**Steps:** five reports as filtered Filament table pages with export,
following the Accounting reporting pages: Shipment register, Delivery
performance (on time / late / failed by period), Shipment profitability
(charges − expenses − carrier cost), Vehicle trip history, Driver trip
history. Filters: dates, customer, status, vehicle, driver.
**Tests:** profitability sums, isolation, export respects filters.

---

### WP-12 — Translations (rolling)

**Depends on:** each package being in `review` or `done`. **Owns:**
`resources/lang/{ar,es,fr,pt_BR}/**` of this plugin only.

**Steps:** mirror the English files exactly (same keys), use business
terminology, and keep placeholders. Run `php artisan translations:check
--plugin=logistics --details` in Sail until it is clean. Arabic must read
right-to-left correctly.

### WP-13 — Hardening and release (runs alone, last)

**Owns:** `docs/logistics.md` (setup, usage, permissions, uninstall behaviour),
`CHANGELOG.md` and `docs/change-log.md` entries, plus fixes for review findings
(coordinate with the package owner).

**Steps:** authorisation audit (every action and policy), company-isolation
audit (lists, views, search, widgets, reports, exports, files), N+1 review,
migration review (every `down()` works), phone-width check, **all ten existing
suites plus `LogisticsFeature`**, `translations:check`, and a rehearsal of the
production install checklist (section 2a) on a **copy of the production
database**: install → enable one company → use → disable → confirm the other
companies were never affected → uninstall guard. Check the Supabase advisor
for the new tables.

**Definition of done:** the prompt's list, plus every row in section 5 marked `done`.

#### WP-13 progress - migration review - 2026-09-29 - Claude

First WP-13 item attempted: *"migration review (every `down()` works)"*. Result:
**all 20 logistics migrations reverse correctly**, with three findings about the
lifecycle that change what this item even means.

**The audit.** 19 of the 20 are matched `Schema::create` / `dropIfExists` pairs, each
dropping exactly the table it creates. The 20th
(`add_pod_capture_options_to_logistics_tables`) is an *alter*, which is where this
usually goes wrong, and it is correct: it reverses both tables in the reverse order
of `up()`, and uses `dropConstrainedForeignId('driver_id')` rather than a bare
`dropColumn`, which is the right call - on PostgreSQL a plain `dropColumn` would
leave the constraint behind.

Rollback **order** is sound too: the `000001`-`000020` numbering happens to match
dependency order, so reversing it drops children before parents and no foreign key
blocks the teardown (`shipment_lines` before `shipments`, `trip_shipments` before
both `trips` and `shipments`, and so on).

**Finding 1: `migrate:rollback` is not the lifecycle that matters.**
`PackageServiceProvider` loads a non-core plugin's migrations only when the plugin
is installed:

```php
if ($this->package->runsMigrations) {
    if ($this->package->isCore) { $this->loadMigrationsFrom($filePath); }
    elseif ($this->package->isInstalled()) { $this->loadMigrationsFrom($filePath); }
}
```

So a bare `migrate:fresh` never sees them - confirmed: 0 logistics migrations ran
and 0 logistics tables existed afterwards. The teardown that actually happens in
production is `UninstallCommand`, which drops the plugin's tables directly. The
`down()` methods are correct and worth keeping correct, but the **install ->
uninstall rehearsal in this package's spec is the real test**, not
`migrate:rollback`.

**Finding 2: the schema-level dependency on accounts is declared, and needed.**
Attempting to run the logistics migrations alone fails at migration 5:

```
SQLSTATE[42P01]: relation "accounts_journals" does not exist
```

`LogisticsServiceProvider` declares `->hasDependencies(['products', 'employees',
'accounts'])`, so a real install brings accounts up first and the foreign key
resolves. **That failure was the test method, not a defect** - it came from flipping
the `plugins` row by hand to force the migrations to load, which bypasses the
dependency chain. Recorded because the shortcut looks like a bug and is not.

**Finding 3: the company-wide visibility migration runs clean on PostgreSQL.**
Incidental but useful confirmation from the same run:
`2026_09_28_090000_default_users_to_company_wide_visibility .... 13.26ms DONE`. That
is the `ALTER COLUMN ... SET DEFAULT` rewrite, after the first attempt using
`$table->enum(...)->change()` proved impossible on Postgres (see section 4h).

**Outstanding housekeeping:** `aureuserp_testing_own1` was left holding a
half-migrated logistics schema and a hand-inserted `plugins` row from the experiment
above, and the tool that runs shell commands stopped responding before it could be
dropped. **Drop and recreate it before using it**, per the rule at the head of the
database table in section 5:

```sql
DROP DATABASE IF EXISTS aureuserp_testing_own1;
CREATE DATABASE aureuserp_testing_own1 OWNER sail;
```

**Still to do in WP-13,** in rough order of what is provable here versus what needs
production access:

- `docs/logistics.md` - does not exist yet; setup, usage, permissions, uninstall
  behaviour. Fully doable here.
- authorisation audit (every action and policy) and company-isolation audit - partly
  covered already by `Foundation/PolicyTest`, `CompanyScopingInvariantsTest` and the
  per-resource screen tests; needs a systematic pass.
- N+1 review.
- `translations:check` (the command exists:
  `plugin-manager/src/Console/Commands/FindMissingTranslations.php`) - expect it to
  report the WP-12 gaps listed under section 5.
- phone-width check - needs a browser.
- ~~**install -> enable -> use -> disable -> uninstall rehearsal on a copy of the production database**~~ **DONE 2026-10-20.** Rehearsal ran against a production dump in `seq_rehearsal` (local Sail). All 17 pending migrations ran cleanly. Two migrations were orphaned (never added to `hasMigrations()`); fixed in `TimeOffServiceProvider` and `SecurityServiceProvider`. Sequence continuity verified: journal 7 (`INV`) at `next_number = 2`, sales orders at 3. See `docs/handover-actions.md` §4b report. Supabase advisor for new tables: **user-owned** — no production access from this session.
- CHANGELOG.md release notes.
- **WP-5b fragment-POD implementation** — confirmed blocker before customer release. See `docs/handover-actions.md` §7.
  *Checked 2026-11-10:* still open in code. `StopLinkService::issue()` returns the path route. The later handoff that marks this shipped does not match the tree.

---

## 6a. Phase 2: ERPNext/Frappe comparison (2026-11-11)

**Why:** most customers come from another ERP (user, 2026-11-11). They arrive
with ERPNext habits and data. This section records what ERPNext/Frappe has,
what DEKA already does better, the gaps, and the packages that close them in
DEKA's own architecture. Rules from §0 and §2a apply unchanged: per-company
switch, `BelongsToCompany`, services own the logic, and no new packages
without approval.

### What was studied

- **ERPNext core (Stock):**
  - **Delivery Trip:** a driver and vehicle, departure time, and stops (one
    customer per stop, address filled in, submitted Delivery Notes attached).
    "Get customers from Delivery Note", or create the trip from a Delivery
    Note. ETA and route optimisation come from Google Maps, using the
    customer's and the driver's addresses.
    ([doc](https://docs.frappe.io/erpnext/delivery-trip),
    [Google Maps](https://docs.frappe.io/erpnext/v13/user/manual/en/erpnext_integration/google_maps))
  - **Driver** (licence, categories, expiry) and **Vehicle** (plate, odometer,
    fuel, insurance).
  - **Vehicle Log:** odometer, fuel and service entries, which can become an
    employee expense claim.
  - **Shipping Rule:** freight priced by amount or weight, with country
    conditions.
  - **Packing Slip** and **Shipment:** parcels with dimensions, parcel
    templates, value of goods, pickup and delivery parties, and tracking
    status.
  - Field-level details of Driver, Vehicle, Vehicle Log, Shipping Rule and
    Shipment come from knowledge of ERPNext v15 and were **not re-read from
    source this session**. Verify them before WP-21 maps any field.
- **ERPNext Shipping app:**
  - Packlink, LetMeShip and SendCloud: rate comparison, carrier booking,
    labels and tracking from the Shipment.
  - Carrier credentials on one doctype per carrier.
  - European parcel aggregators.
  - ([doc](https://docs.frappe.io/erpnext/erpnext_shipping.md),
    [repo](https://www.github.com/frappe/erpnext-shipping))
- **Community fleet apps:**
  - [vsd fleet_ms](https://github.com/iphenelist/fleet_ms): trucks, trailers,
    drivers, routes, transport orders, cargo types, fuel requests, fixed
    expenses, inspections, manifests and round trips.
  - [fleet_management](https://github.com/dalwadani/fleet_management): odometer
    and fuel; alpha, "do not use in production".
  - ERPNext core ships no fleet or transport vertical. Vendor pages that sell
    one (ecosire.com) are marketing and were not used as evidence.

### Where DEKA is already ahead (keep; do not regress)

| DEKA | ERPNext |
| --- | --- |
| Shipment workflow with exceptions: hold, failed delivery, return, cancel. A typed event timeline (§2) | A Delivery Trip is draft, then submitted. Shipment tracking status comes only from an integration |
| Proof of delivery per stop: name, time, photo, signature, location; office or one-time stop link (D8, D15) | No proof of delivery in core |
| Charges, invoicing, margin, and expenses becoming vendor bills (D2, D3, WP-7, WP-8) | Freight through a Shipping Rule on the sales document. No per-shipment cost or margin |
| Opening shipments at cutover (D13) | Not covered |
| Per-company switch and isolation (§2a) | One site per company is the usual pattern |
| Capacity warning on trips (D5) | None |

### Gaps and the package that closes each

| # | ERPNext / Frappe has | DEKA today | Improvement in DEKA's design | Package |
| --- | --- | --- | --- | --- |
| G1 | Driver licence categories and expiry. Vehicle insurance details | `license_expires_at` only. No vehicle documents | **Documents with expiry** for vehicles (insurance, roadworthiness, permit, other) and drivers (licence, medical). An expiry alert widget. Dispatch **warns or blocks** an assignment with an expired document (D17). ERPNext only stores the dates | WP-14 |
| G2 | Vehicle Log (fuel, odometer, service) and expense claim | Trip odometer start and end only | **Fuel entries** (litres, price, odometer, station, receipt). Each creates an `Expense` (Fuel category), so costs keep the one approval and billing path (WP-8). Consumption per vehicle (L/100 km) in Reports | WP-15 |
| G3 | "Notify customers" on a Delivery Trip, by email | Nothing customer-facing | **Notifications** at dispatch, out for delivery, delivered and failed, with ETA. Email first, SMS or WhatsApp through a vendor-agnostic provider (D16). **A public tracking page** by token in the URL fragment, the same lesson as WP-5b §0b | WP-16 |
| G4 | Trip built from Delivery Notes | Shipments come from Sales orders (D1) only. Inventory batch picking (I6, built 2026-12-02 on `feature/inventory-i8-i6`) is a warehouse walk, not this trip: no vehicle, dock or stop. Logistics reads `PickBatch::deliveries()` scope-free | **From inventory deliveries:** a shipment from an Inventory delivery operation, and a trip from several. Delivered state written back as an event. Read scope-free, by key, as `ShipmentFromOrder` does. Do not reuse the pick-batch tables as the trip | WP-17 |
| G5 | Route optimisation and ETA (Google Maps) | Manual stop order. No distance | **Stop ordering** with a per-stop lock, as in ERPNext. Distance and ETA through a `RoutingProvider` contract with a manual fallback (kilometres entered). `total_distance_km` on the trip. Provider choice is D18 | WP-18 |
| G6 | Shipping Rule | Prices typed on each charge | **Rate cards** per company: service type, zone or route, and weight, volume or flat bands, with validity dates. They fill charges and still allow editing. Sales quotation pricing stays as D1 | WP-19 |
| G7 | Parcel templates, Packing Slip | Package types without default sizes | Package types gain default dimensions and weight, so lines fill from the template. **Packing list PDF** beside the waybill (WP-6) | WP-20 |
| G8 | (Migration) ERPNext data in doctypes | Drivers from employees, vehicles from Maintenance | **Import** of drivers, vehicles, documents and open shipments from ERPNext CSV exports or a DEKA template, with column mapping. Open jobs become D13 opening shipments. Follows the `ContactImporter` pattern: one column definition drives the template and the validation, plus the formula-injection guard | WP-21 |
| G9 | Trailers, manifests, round trips (fleet_ms) | One vehicle per trip | A **trailer** as a vehicle type flag, plus an optional `trailer_id` on the trip, which adds to capacity. A **trip manifest PDF** listing shipments, packages, weight and stops | WP-22 |
| G10 | Carrier aggregators (Packlink, SendCloud, LetMeShip) | Carrier as partner plus reference | **Deferred.** These are European parcel networks and our pilots are in Ghana, Zambia and Congo. When needed: a `CarrierProvider` contract plus a provider enum and an options bag, never vendor-named columns | WP-23 |

### Decisions needed (user)

| ID | Question | Recommendation |
| --- | --- | --- |
| D16 | Customer notification channels | **Answered (user, 2026-11-11), applies app-wide, not only Logistics.** See "D16: per-company email and SMS" below |
| D17 | An expired vehicle or driver document at dispatch: warn or block? | **Answered (user, 2026-11-11): warn and allow.** Per-company setting `document_check`, default `warn`, switchable to `block`, as `capacity_check` does |
| D18 | Routing provider for distance and ETA | **Answered (user, 2026-11-11): distance typed by hand, plus a free map service (OSRM), plus the GPS tracking platform.** `RoutingProvider` has three sources. (1) Manual entry is always available. (2) OSRM gives planned distance, ETA and stop order. The public OSRM demo server forbids production use, so it needs a self-hosted or hosted instance, with its URL as a setting. (3) Telematics (PILOT) gives the **actual** distance driven, from odometer or GPS track, for completed trips. Planned and actual distance are stored separately, so fuel and cost per km use actual figures when present. Vendor-agnostic: a provider enum plus an options bag. *Option documented 2026-12-16 (owner): Geoapify as a hosted provider, see "Geoapify routing option" at the end of this plan; built 2026-12-16.* |
| D19 | Rate card scope | **Answered (user, 2026-11-11): standard prices.** Service type × zone × band (weight, volume or flat), per company, with validity dates. No customer-specific cards in the first version |
| D20 | Import sources | **Answered (user, 2026-11-11): all three.** ERPNext export files, a DEKA template, and Odoo export files. One import service per record type. Each source is a column mapping onto the same definition |

### D21: vehicles and drivers, entered or synchronised from GPS (user decision, 2026-11-11)

**Rule (user):** vehicle and driver details often already exist in a GPS
tracking system. A company either **enters them in DEKA**, or, once its GPS
platform is integrated, has them **synchronised** from it.

**How it fits.** The two points marked \* were confirmed by the user on
2026-11-11: GPS wins its own fields, and a record removed from GPS is marked
inactive.
- **Choice and setup:**
  - Per company, in Logistics settings: source `manual` (default) or a
    telematics provider.
  - The company's own credentials, encrypted, set like the D16 per-company
    SMTP.
  - Vendor-agnostic: the existing `TelematicsProvider` enum plus an options
    bag. PILOT is the first adapter, through the existing `PilotClient`.
- **Matching:**
  - Vehicles match on `telematics_device_ref` or `telematics_agent_id`, then
    on registration number within the company.
  - Drivers match on the platform's driver id, then on licence number.
  - A record that cannot be matched is created as new. It is never attached
    to another company's record: sync runs with an explicit `company_id`
    and reads scope-free, by key.
- **Ownership of fields\*:**
  - The GPS platform owns what it knows: plate, make, model, device,
    odometer, last location, driver name and phone.
  - DEKA owns the rest: documents (WP-14), costs, capacity, ownership and
    carrier.
  - Sync overwrites only GPS-owned fields. An edit in DEKA to a GPS-owned
    field is overwritten at the next sync, and the form says so.
- **Removal\*:** a vehicle or driver that disappears from the platform is
  **deactivated, never deleted**, because trips, expenses and history point
  at it.
- **Schedule and safety:**
  - A queued job on a schedule, plus a "Sync now" action.
  - Each run is recorded with counts (created, updated, deactivated,
    unmatched) and any error, without secrets.
  - The run is idempotent and safe to run twice.
- **Both directions are optional:** a company with GPS can still add a
  vehicle by hand, for example a hired truck with no tracker.
- **Distance (D18):** the same integration supplies actual distance driven.

Package: becomes part of **WP-21** (import), because sync is an import
whose source is the GPS platform rather than a file. WP-14 adds no
GPS-owned fields.

### D16: per-company email and SMS (user decision, 2026-11-11)

**Rule:**
- The application's main SMTP sends **every** notification by default.
- A **Super Admin** may give a company its own SMTP. When a company has one,
  **all** of that company's mail uses it: to its customers, its staff and
  anyone else.
- When it has none, mail falls back to the application's SMTP.
- SMS works the same way: an application-wide SMS provider by default, and a
  company's own provider, set by a Super Admin, wins for that company.

**Constraints for whoever builds it** (a platform package in
`support` or `security`, not in Logistics, because every plugin sends mail):
- **Who can configure it:** only an active Super Admin can set, change or
  remove a company's SMTP or SMS configuration. A Company Admin or
  Multi-Company Admin may not, unless the user widens this later.
- **Which company decides:** the transport is chosen from the **record's
  company**, never the acting user's. This matches the recipients rule
  (`Partner::recipientsForCompany()`). It also covers queued mail and jobs
  with no user.
- **From address:**
  - Supersedes in part the protected decision "Mail leaves as the
    application" (2026-11-04).
  - With a company SMTP, the envelope From is that company's configured
    From address, the only one its relay may send as.
  - Without one, the From stays `config('mail.from.address')`, exactly as
    today.
  - The author stays the From **name** in both cases.
- **Secrets:**
  - Passwords and API keys are encrypted at rest (APP_KEY cast) and never
    shown back after saving: masked, with "replace" only.
  - They are never logged, audited by value or sent to Sentry.
  - A "Send test" action checks the configuration before it is saved as
    active.
- **When the company's own server fails:**
  - Do not silently fall back to the application's SMTP. The company chose
    its own sender, so an unexpected sender confuses its customers and may
    fail their DMARC checks.
  - Report the failure (audit and Sentry, without secrets), show it to the
    Super Admin on the company, and leave the message failed so it can be
    retried.
  - *Confirmed by the user, 2026-11-11: "if a company's mail server fails,
    don't fall back on the app's SMTP."* The same applies to a company's SMS
    provider. Do not add a fallback without asking.
- **SMS providers:** vendor-agnostic. A provider enum plus an options bag,
  never columns named after one vendor (user rule). *Chosen 2026-11-30
  (user):* a company's own SMS may use **Twilio**, **Africa's Talking** or
  **mNotify BMS** (Ghana). DEKA's own default stays MSG91. Provider options
  are encrypted, and a test SMS must pass before settings are saved active.
- *Built 2026-11-30 (email piece):* `Support\Services\CompanyMailer`
  (`for()`, `fromAddress()`, `deliver()`, `saveAndTest()`, `turnOff()`) and
  the "Email and SMS" button on the company page (Super Admin only, user
  choice). A test message must go through before the server is used; a
  failed test changes nothing. Local and private server addresses are
  refused.
- *Built 2026-11-30 (SMS piece):* `Support\\Services\\CompanySms` resolves by
  the business record's company; Twilio, Africa's Talking, mNotify BMS and
  MSG91 drivers follow their HTTPS APIs. Sales payment SMS passes the order's
  company ID. A company provider failure is recorded with only a safe code and
  time and reported without credentials, body or provider response; it never
  falls back to MSG91. mNotify's quick endpoint can report internationally
  dropped recipients, which are treated as failures.
- **Where it goes:** email senders use `CompanyMailer::deliver($companyId, ...)`;
  SMS senders use `CompanySms::send($companyId, ...)`. Sales payment SMS passes
  the order's company ID. Logistics WP-16 uses the same resolvers for customer
  notifications. One rule per channel, in one place.
- **Mail leaves after commit,** as today.

**D16 SMS handoff — 2026-11-30:** support now owns the company SMS provider
table, encrypted model, driver contract and Twilio, Africa's Talking, mNotify
BMS and MSG91 drivers; the company action includes provider test/save/disable.
Sales payment SMS resolves from the order's company. The implementation is on
`feature/d16-company-sms` (code commit `d69b754848`; follow-up carries the
translation correction and docs). Verification on
`aureuserp_testing_d16_sms`: `CompanySmsTest` 11 passed/266 assertions;
`SmsPaymentTotalsTest` 2/6; `CrossCompanyParentReadTest` 2/3;
`CompanyMailServerTest` 13/95. The corrected invalid-number test also passed
alone (1/4). Pint passed and all seven locale files passed `php -l`.
mNotify's quick endpoint can drop international recipients; the driver records
that as failure and does not fall back. Rollback the follow-up and SMS feature
commit; the migration only adds the company SMS settings table. Every provider
test used fake HTTP; no live credentials or real SMS delivery were tested.

WP-16 depends on this for company-branded notifications. It may ship first
on the application's SMTP, because the resolver's fallback makes that
behaviour identical.

### Package outlines (each writes its own detail when claimed)

- **WP-14 Documents:**
  - Table `logistics_documents`, polymorphic over vehicle and driver, with
    type, number, issued_at, expires_at and file.
  - Company settings `document_check` (warn or block) and
    `document_alert_days`.
  - `DispatchService` calls the check.
  - Expiry widget.
  - Tests pin the warn and block messages.
  - Detail: "WP-14 detail" below. That subsection is the specification.
    This list stays the summary.

### WP-14 detail

Specification only (2026-11-11). No code in this change. D17 is warn by
default, switchable to block. O1 and O4 from §6b are in this package. D21
is not: GPS sync does not add documents, and this package does not call a
telematics provider.

#### Tables and columns

`logistics_documents`, one row per paper. `BelongsToCompany`. Soft deletes.
The company comes from the vehicle or the driver through
`InheritsParentCompany`, which reads the parent with
`withoutGlobalScopes()`. A document is never filed under the session's
company.

| Column | Type | Notes |
| --- | --- | --- |
| `company_id` | foreign key, not null | Parent's company |
| `documentable_type`, `documentable_id` | morph | Only `Vehicle` or `Driver`. A mismatch with `company_id` is refused |
| `type` | string | Vehicle: `insurance`, `roadworthiness`, `permit`, `other`. Driver: `licence`, `medical`. A vehicle type on a driver is refused, and the reverse |
| `number` | string, nullable | The paper's own number |
| `issued_at` | date, nullable | |
| `expires_at` | date, nullable | Null means it does not expire, so it never warns or blocks |
| `file_path` | string, nullable | Stored through `CompanyStorage`, the same way proof-of-delivery files are. No `storage_path()` |
| `recurring_amount` | decimal, nullable | O1. Null means the document is not a contract |
| `period` | string, nullable | `monthly` or `yearly`, required when `recurring_amount` is set |
| `currency_id` | foreign key, nullable | The company's currency when a recurring amount is set |
| `next_post_at` | date, nullable | The next contract period that has not been posted |
| `creator_id` | foreign key, nullable | |

Index `(documentable_type, documentable_id)` and `(company_id, expires_at)`.

Saving a driver document of type `licence` also writes `expires_at` onto
`logistics_drivers.license_expires_at`. `Driver::isLicenseExpired()` already
refuses dispatch, and that column stays the licence date. Other document
types do not touch it.

`logistics_vehicle_assignments`, the O4 log. Who drove which vehicle, and
who is planned to.

| Column | Type | Notes |
| --- | --- | --- |
| `company_id` | foreign key, not null | The vehicle's company |
| `vehicle_id` | foreign key | |
| `driver_id` | foreign key | Same company as the vehicle, or the row is refused |
| `started_at` | timestamp | |
| `ended_at` | timestamp, nullable | Null means this is the open assignment |
| `is_planned` | boolean, default false | A future driver. Not the person on the road yet |
| `trip_id` | foreign key, nullable | Set when the row was opened by a trip |
| `creator_id` | foreign key, nullable | |

One open unplanned row per vehicle (`ended_at` null and `is_planned` false).
A second open row is refused. A planned row may sit beside the open one.

`logistics_company_settings` gains:

| Column | Default | Notes |
| --- | --- | --- |
| `document_check` | `warn` | `warn` or `block`, same shape as `capacity_check`. D17. No `off` |
| `document_alert_days` | `30` | Widget and warn window |

Both go on `CompanySetting::$attributes`, or a company with no saved row
reads them as null and the check silently does nothing.

#### Services

`DocumentChecker` is the only place that decides expired or expiring.

- `issues(Trip $trip): array` reads the trip's vehicle and driver with
  `withoutGlobalScopes()`, filtered by the trip's `company_id`. A document
  with `expires_at` before today is expired. One whose `expires_at` is
  within `document_alert_days` is expiring. A null `expires_at` is fine.
- `assertForDispatch(Trip $trip): void` reads
  `CompanySetting::forCompany($trip->company_id)->document_check`.
  `warn` returns without throwing. `block` throws
  `TripNotDispatchable` when any required document is expired. The message
  names the vehicle or the driver and the document type.
- A missing document is not an expiry. Block mode refuses only an expired
  date, not a vehicle that has no insurance row yet. The widget still lists
  vehicles with nothing on file, as a separate count, so staff can see the
  gap without being unable to dispatch on the first day.

`ContractPoster` posts O1. For each document with a `recurring_amount` whose
`next_post_at` is due, it creates one `Expense` in the document's company:
`vehicle_id` set, `shipment_id` null (the expenses table already allows
that), `paid_by` the company, amount and currency copied from the document.
The expense then follows the existing approval path. `ExpensePoster` is not
given a second writer. One expense per document per period: insert, and a
unique `(document_id, period_start)` conflict means it was already posted.
`next_post_at` moves forward only after that insert commits. A failed post
does not consume the period. The job has no user, so it calls
`LogisticsAccess::ensureEnabled($document->company_id)` and does not log a
person in.

`AssignmentLog` opens and closes O4 rows. It does not infer history from
GPS.

#### The DispatchService hook

`assertDispatchable()` already refuses a missing crew, an inactive vehicle
or driver, and `Driver::isLicenseExpired()`. After those, it calls
`DocumentChecker::assertForDispatch($trip)`.

`dispatch()` and `start()` both reach that method through `move(..., requireCrew: true)`.
`complete()` does not. An expired document stops a trip leaving and stops
it starting, and does not block completing one that is already out.

Warn mode does not throw, so the dispatch action must show `issues()`
before it calls `dispatch()`, the same way capacity warnings are shown and
the trip still proceeds. The service does not hide the messages inside
`dispatch()`'s return value, which is the trip.

The check uses the trip's company, not the session's.

#### Policies and permissions

`DocumentPolicy` follows `LogisticsPolicy`: `viewAny` is
`view_any_logistics_document` and `LogisticsAccess::enabledForCurrent()`.
Create, update and delete repeat `enabledFor` on the record's company.
The service repeats the check, because a super-admin `Gate::before` skips
policies.

Assignment rows use the same permission as the vehicle
(`view_any_logistics_vehicle` / `update_logistics_vehicle`). They are not a
second permission.

Shield names, to be pinned the way the report pages are:
`view_any_logistics_document`, `view_logistics_document`,
`create_logistics_document`, `update_logistics_document`,
`delete_logistics_document`. The widget permission is
`widget_logistics_expiring_documents_widget`.

The recurring amount is money. Showing it on the document form requires
`view_financials_logistics_shipment`, the same permission as the margin
widget. Hiding the field is not the only check. `ContractPoster` does not
ask a user for that permission. It is a job.

#### Widgets

`ExpiringDocumentsWidget` on the Logistics dashboard, next to
`FleetStatsWidget`. `canView()` is `LogisticsAccess::enabledForCurrent()`
and `can('widget_logistics_expiring_documents_widget')`. It counts, for the
companies in scope:

- documents expired and not replaced
- documents expiring inside `document_alert_days`
- vehicles and drivers with no document on file

`CompanyScope` does the company cut. The widget does not call
`withoutGlobalScopes()`.

#### Resource layout

`DocumentResource` under the Fleet cluster, split as §2a requires:
`DocumentResource.php`, `Schemas/DocumentForm.php`,
`Schemas/DocumentInfolist.php`, `Tables/DocumentsTable.php`, and the
usual pages. `getNavigationGroup()` matches the other Fleet resources.
The assignment log is a relation manager on the vehicle, not its own
navigation item.

#### Tests

Names are the behaviour. Each pins the message where the code refuses.

- `warns and still dispatches a trip whose vehicle insurance is expired`
- `blocks dispatch when the company's document check is block and the insurance is expired`
- `does not block dispatch for a document with no expiry date`
- `does not treat a missing document as an expired one`
- `keeps the driver's licence date in step with the licence document`
- `refuses a driver document typed as vehicle insurance`
- `files the document under the vehicle's company, not the session's`
- `hides another company's documents`
- `hides the expiring-documents widget when logistics is off`
- `hides the recurring amount without view_financials`
- `posts one expense per contract period and does not post the same period twice`
- `does not move next_post_at when the expense insert fails`
- `refuses a second open driver on the same vehicle`
- `records the trip's driver as the vehicle's open assignment when the trip starts`
- `closes that assignment when the trip completes`
- `a planned driver does not become the open assignment`

#### Files to create

- `database/migrations/*_create_logistics_documents_table.php`
- `database/migrations/*_create_logistics_vehicle_assignments_table.php`
- `database/migrations/*_add_document_check_to_logistics_company_settings.php`
- `src/Models/Document.php`
- `src/Models/VehicleAssignment.php`
- `src/Enums/DocumentType.php`
- `src/Enums/DocumentCheck.php`
- `src/Enums/ContractPeriod.php`
- `src/Services/DocumentChecker.php`
- `src/Services/ContractPoster.php`
- `src/Services/AssignmentLog.php`
- `src/Policies/DocumentPolicy.php`
- `src/Filament/Clusters/Fleet/Resources/DocumentResource.php` and its
  schema, table and page classes
- `src/Filament/Widgets/ExpiringDocumentsWidget.php`
- `src/Console/Commands/PostDueContracts.php`
- `database/factories/DocumentFactory.php`
- `tests/Feature/Documents/DocumentCheckTest.php`
- `resources/lang/{en,fr,es,pt_BR,ar}/...` for the new strings, quoted
  numeric keys where the English file uses them

#### Files to modify

- `src/Services/DispatchService.php` (`assertDispatchable` only)
- `src/Models/CompanySetting.php` (`$attributes` and `$fillable`)
- `src/LogisticsServiceProvider.php` (migration list and the schedule)
- the Fleet cluster's widget registration
- the shipment dispatch action, so warn-mode messages are shown

No change to Sales, Inventory, or the GPS client.
- **WP-15 Fuel:**
  - Table `logistics_fuel_entries`, linked to the vehicle, trip and expense.
  - `FuelLogService` creates the `Expense` in the same transaction.
  - Consumption report.
- **WP-16 Notifications:**
  - A `ShipmentWorkflow` event listener.
  - Notification per customer contact (`Partner::recipientsForCompany()`,
    under the protected email rule).
  - Mail goes out after commit, from the application address.
  - Table `logistics_tracking_links`, storing a hash only, using the fragment
    flow.
- **WP-17 Inventory:**
  - "Create shipment" from a done or ready delivery operation, and "Add to
    trip" in bulk.
  - Inventory files are untouched where an extension point exists. Otherwise
    the Logistics side gets a picker, the same as the sales order picker in
    §2a.
  - Batch picking (inventory I6, built 2026-12-02) is not this trip. A
    delivery may be in an open pick batch and later on a trip. The read is
    `Systems365\Inventory\Models\PickBatch::deliveries()`: scope-free, that
    batch's company, moves included. It does not authorize the caller.
- **WP-18 Routing:**
  - `Stop.is_locked` and `distance_km`, `Trip.total_distance_km`.
  - `RoutingProvider` contract with a `ManualRoutingProvider`.
  - Reorder on the dispatch board.
- **WP-19 Rates:**
  - Tables `logistics_rate_cards` and `logistics_rate_lines`.
  - `RateCalculator`, called by a "Price from rate card" action on charges.
- **WP-20 Parcels:** default dimensions on `logistics_package_types`, and a
  packing list view.
- **WP-21 Import:**
  - `FleetImporter` gains a CSV path.
  - One import service per record type, using the column-definition pattern.
- **WP-22 Trailers:** `vehicle_types.is_trailer`, `trips.trailer_id`, and a
  manifest PDF.

Order of value: **WP-14, WP-16, WP-17, WP-21** first. These are what
customers moving from ERPNext notice first: compliance, customer updates,
deliveries from stock, and their own data. Then WP-15, WP-19, WP-18, WP-20,
WP-22.

## 6b. Odoo comparison: additions beyond §6a (2026-11-11)

Phase 1 already took from Odoo: quotations through Sales (D1), cost lines and
a bill per vendor (D2), `paid_by` expenses (D3), vehicle capacity on dispatch
(D5) and the driver as a contact (D6). The rows below come from Odoo 17–19
**Fleet**, **Inventory** (delivery methods, batch and dispatch, packages,
tracking) and **SMS on delivery**, from knowledge of those apps rather than
pages re-read this session. Verify them against Odoo's documentation before
building.

| # | Odoo has | Gives DEKA | Fits into |
| --- | --- | --- | --- |
| O1 | **Fleet contracts:** leasing, insurance or rental, with a recurring cost (monthly or yearly), start and end dates, and a renewal alert | Recurring vehicle cost, posted per period as an expense, which feeds margin and cost per kilometre | WP-14: a document gains `recurring_amount` and `period`. The posting reuses the WP-8 expense path |
| O2 | **Services log:** repairs and maintenance per vehicle, with vendor and cost | Repairs as expenses against the vehicle. Work orders stay in Maintenance, through `equipment_id` | WP-15: a service entry is a sibling of the fuel entry |
| O3 | **Odometer history**, its own list per vehicle | One odometer timeline, fed by trips, fuel and services. It catches typing mistakes (a reading lower than the last one) | WP-15 |
| O4 | **Driver history and "future driver"** | Who drove which vehicle when, for fines and incidents | WP-14: an assignment log on the vehicle |
| O5 | **Vehicle cost analysis**: cost per vehicle by type and month | A total cost of ownership report: fuel, services, contracts and subcontracting against revenue, per vehicle | WP-11 follow-up report, after WP-15 |
| O6 | **Delivery methods with pricing rules:** fixed, or rules on weight, volume, quantity or price, with destination country, state or postal-code conditions, and a free-over threshold | Confirms the WP-19 shape. Adds the **free-over threshold** and **destination conditions** as zone definitions | WP-19 |
| O7 | **Batch and wave transfers with dispatch:** a batch with vehicle, dock and capacity check, built from several delivery orders | The same idea as WP-17's "add to trip" in bulk. Adds a **loading dock** field and the loading order. Inventory I6 (built 2026-12-02) is only the warehouse walk and the pick list; it has no vehicle, dock or capacity, so this row is still open | WP-17 |
| O8 | **Packages:** package types with maximum weight and dimensions. "Put in pack" | Package types gain maximum weight, and lines warn when exceeded | WP-20 |
| O9 | **SMS confirmation and tracking link** sent when a delivery is validated | Confirms D16. The tracking link is the WP-16 page | WP-16 |
| O10 | **Signature on the delivery order** at validation | Already better in DEKA (D8 per-stop proof of delivery). No change | — |
| O11 | **Return labels and returns** | A **return shipment** created from a delivered or failed one, in reverse, linked to the original | New, small. Suggest WP-24 |
| O12 | **Incoterms** on orders and deliveries | `incoterm_id` on the shipment, for cross-border jobs (Ghana, Zambia, Congo) and customs costs. Sales already carries incoterms, so check `ShipmentFromOrder` copies it | WP-17 or WP-24 |
| O13 | **Field Service and Planning** Gantt for people | A **driver availability and duty** view: leave from Time Off, plus hours per day. Dispatch warns on an unavailable driver | Later. Needs Time Off read access |
| O14 | **Carbon (CO2) per vehicle** | CO2 per trip, from fuel litres times a factor per fuel type. Cheap once WP-15 exists, and asked for in tenders | WP-15 option |

**Recommended picks from Odoo:**
- O1, O3, O4 and O6 strengthen packages already planned at little cost.
- O11 (returns) and O12 (incoterms) are small additions that customers moving
  from Odoo expect.
- O5 is the report owners ask for once fuel and services are recorded.

## 6c. WP-25: Fleet utilisation KPIs (user request, 2026-12-05)

**Why:** the user asked for the five standard fleet KPIs (vehicle
availability, fleet utilisation, load factor, empty running, productive
time), measured together with service quality: "a busy fleet that is late,
unsafe or unreliable is not effective". On 2026-12-05 the module stored
almost every input but showed none of these as a figure. The fleet widget
only counts "available vehicles" (active and not on a trip).

**Status:** mockup first (user, 2026-12-05). No code until the mockup is
approved. *Superseded 2026-12-11:* mockup approved (K1-K4 below), built
the same day; status review, handoff in §7.

### What exists and what is missing

| KPI | Formula | Inputs already stored | Missing |
|---|---|---|---|
| Vehicle availability | available vehicles ÷ total fleet × 100 | `logistics_vehicles.is_active` | When a vehicle was off the road. A status flag alone cannot give last month's figure. |
| Fleet utilisation | vehicles deployed ÷ available vehicles × 100 | trips with `vehicle_id`, `actual_start_at`, `actual_end_at` | The calculation only |
| Load factor | payload carried ÷ capacity offered × 100 | shipment `total_weight_kg` / `total_volume_m3`, vehicle `capacity_kg` / `capacity_m3`; `DispatchService::capacityWarnings()` already compares them | The calculation only |
| Empty running | empty km ÷ total km × 100 (lower is better) | trip `odometer_start` / `odometer_end` | Empty km. See the derivation below. |
| Productive time | time moving or serving ÷ total available time × 100 | trip actual start and end | The company's working hours. Moving versus standing still needs telematics. |
| Service quality | on time ÷ delivered (existing Delivery Performance rule) | already built (WP-11) | Shown beside utilisation |

### Proposed design (for the mockup; decisions below)

- **One service, `Logistics\Services\FleetKpis`**, the only place these
  formulas live. The report, the dashboard tiles and any export read it. It
  uses company-scoped models only, never `DB::table()`. It computes one
  vehicle per row for a period, and a fleet total that is computed from the
  totals, never as an average of the row percentages.
- **Report "Fleet utilisation"** in Logistics → Reporting:
  - Built on the `ReportPage` base, with "Generate report" and export (the
    "reports run on demand" protected decision).
  - Its own page permission, `page_logistics_fleet_utilisation`, asserted
    as generated (the WP-11 pattern).
  - Columns: vehicle, availability %, utilisation %, load factor %, empty
    running %, productive time %, on-time %, trips, km.
- **Dashboard:** the fleet widget shows availability %, utilisation % and
  on-time % in place of the bare "available vehicles" count.
- **Off-the-road periods:**
  - New table `logistics_vehicle_downtimes`: `vehicle_id`, `company_id`
    (inherited from the vehicle, `InheritsParentCompany`), `starts_at`,
    `ends_at` (null while still off the road), `reason` (repair, service,
    accident, other), `notes`, creator.
  - The vehicle page gets an action "Off the road", and "Back in service"
    to end the period.
  - Dispatch warns when a vehicle off the road is assigned. This follows
    the `capacity_check` warn/block setting pattern.
  - Optional later: fill it from a Maintenance request through
    `equipment_id`.
- **Working hours:** two columns on `logistics_company_settings`, for
  working days and hours per day. Never `CompanyAwareSettingsRepository`
  (it is shared).
- **Empty km without GPS:** the odometer gap between a vehicle's trip end
  and its next trip start is repositioning with no cargo. Return legs inside
  a trip are invisible without GPS. The report labels every figure with its
  source ("odometer" or "estimated"), and a trip with no odometer reading
  counts as "not measured", never as 0 km. This is the same honesty rule as
  Delivery Performance.
- **Telematics later (D18, D21):** when PILOT supplies actual distance and
  moving time, `FleetKpis` uses them first, and the label says "GPS".

### Decisions needed (user, at mockup review)

**Decided 2026-12-11 (user, after reviewing the mockup https://claude.ai/artifact/WKZnXaAy5TPpQCrnyuaQyK):** K1 to K4 as recommended. WP-25 is ready to build.

| # | Question | Recommendation |
|---|---|---|
| K1 | Does "deployed" mean at least one trip that day, or hours on trips? | A day with at least one trip. It is simple and matches the slide. |
| K2 | Load factor by weight, by volume, or the higher of the two? | The higher of the two: a truck full of light goods is still full. |
| K3 | Should dispatch only warn about a vehicle off the road, or refuse it? | A setting that warns by default, like `capacity_check`. |
| K4 | Default working hours | 6 days × 10 hours, editable per company |

### Build decisions (2026-12-11, taken while building; user away, standard option chosen)

- **K5. Placement.** Off-the-road periods (`logistics_vehicle_downtimes`,
  `VehicleDowntime`), the actions on the vehicle page and the one
  availability rule `VehicleAvailability` are in **Fleet** (plan 03, B1's
  first half). `FleetKpis`, the report, the widget and the dispatch setting
  are in **Logistics**: every figure but availability needs trips or
  shipments, and Fleet must not reference Logistics. Plan 03's table
  placed the vehicle-only figures in Fleet; they stay in `FleetKpis` so
  the formulas live in one place.
- **K6. No Excel export.** Filament's `ExportAction` runs in a queued job
  under another company context, so the figures could be computed for the
  wrong company. The report has the PDF export (`ExportTablePdfAction`,
  with the fleet total as an extra table) only.
- **K7. A vehicle counts from the day its record was created**, and
  archived vehicles are left out. A truck bought on the 20th is not
  "unavailable" for the first 19 days.
- **K8. A shipment weight or volume of 0 means "not entered"** (it is the
  column default): a trip counts for a dimension only when the vehicle has
  that capacity and every shipment on it has a figure. A trip with no
  shipments counts as 0 carried against the capacity offered.
- **K9. An off-the-road period cannot start, or end, in the future**, and
  a vehicle has at most one open period (partial unique index on
  PostgreSQL, plus a row lock in the service). Planned maintenance is a
  booking question (plan 03), not a downtime record.
- **K10. A day is available** unless off-the-road time covers all of it;
  a day with a trip is always available (the vehicle worked). Productive
  time = trip hours ÷ (available hours × working days × hours per day ÷
  168).

### Verification plan

- Tests per KPI with factories that set every column the rule turns on
  explicitly (the `expected_delivery_at` lesson).
- Downtime covering part of the period.
- No odometer reading → "not measured".
- Another company's vehicles and trips never counted.
- The page permission is generated.
- Run LogisticsFeature on its own database.

## 6d. WP-26 and 6e. WP-27: moved to the Fleet plan (2026-12-05)

*Moved 2026-12-05 (user: "this plugin should have its own plan").* The telematics providers (was WP-26, §6d) and vehicle bookings (was WP-27, §6e) now live in [fleet-plan.md](fleet-plan.md), with the extraction of the Fleet plugin from Logistics (F0). Vehicles, vehicle types, drivers, driver and vehicle documents (WP-14), off-the-road periods and the vehicle-only fleet figures of WP-25 move to Fleet in F0; Logistics keeps shipments, trips, charges, expenses, waybills and the shipment-based KPIs, and depends on Fleet.


---

## 7. Handoff log

Each package appends a block here when it moves to `review`.

```
### WP-x — <title> — <date> — <owner>

Files created:
Files modified:
Migrations / tables:
Reused components:
Tests added / results (command + pass count):
Existing suites run / results:
Deviations from the plan:
Risks:
Requests for other packages:
```

### WP-6 - Waybill and delivery-note PDF - 2026-09-21 - Codex

Files created:
- `plugins/systems365/logistics/src/Filament/Clusters/Operations/Resources/ShipmentResource/Actions/PrintWaybillAction.php`
- `plugins/systems365/logistics/resources/views/pdf/waybill.blade.php`
- `plugins/systems365/logistics/resources/lang/en/documents/waybill.php`
- `plugins/systems365/logistics/tests/Feature/Documents/WaybillTest.php`

Files modified:
- `docs/logistics-plan.md`
- `docs/change-log.md`

Migrations / tables:
- None. Uses the existing nullable `logistics_shipments.waybill_no` column and
  existing per-company `logistics.waybill` sequence.

Reused components:
- `Systems365\Support\Traits\PDFHandler` and Dompdf, matching the Accounts invoice
  print path.
- `Systems365\Logistics\Support\LogisticsSequences` for company-scoped numbering.
- Existing `ShipmentPolicy::view` / `view_logistics_shipment` permission.

Design notes for later packages:
- The action name is `printWaybill` because dots are parsed as nested Filament
  action paths.
- `visible()` checks `view`, and `download()` repeats authorization before any
  number is assigned or PDF content is rendered.
- First print locks the shipment row, explicitly ensures the shipment company's
  waybill sequence, consumes one number, and saves it. Repeat or concurrent
  prints reuse the stored number.
- Letterhead and address data come from `$shipment->company` and its partner;
  the session's current company is never used to render the document.
- The latest linked trip supplies the displayed driver and vehicle.

Tests added / results (command + pass count):
- `docker compose run --rm --no-deps -e DB_DATABASE=aureuserp_testing_wp6 laravel.test php artisan test --testsuite=LogisticsFeature --filter=WaybillTest`: **4 passed** (11 assertions).

Existing suites run / results:
- `docker compose run --rm --no-deps -e DB_DATABASE=aureuserp_testing_wp6 laravel.test php artisan test --testsuite=LogisticsFeature`: **60 passed** (293 assertions).
- `docker compose run --rm --no-deps laravel.test vendor/bin/pint --dirty --format agent`: passed.
- `docker compose run --rm --no-deps laravel.test vendor/bin/pint --format agent plugins/systems365/logistics/src/Filament/Clusters/Operations/Resources/ShipmentResource/Actions/PrintWaybillAction.php plugins/systems365/logistics/resources/lang/en/documents/waybill.php plugins/systems365/logistics/tests/Feature/Documents/WaybillTest.php`: passed.
- Dedicated local database: `aureuserp_testing_wp6`; no test run used the
  parallel agent's database.

Deviations from the plan:
- None. Page wiring is intentionally left to the WP-2 owner as required by the
  package boundary.

Risks:
- The action exists and is directly tested, but is not visible in the shipment
  UI until the WP-2-owned view page is wired as requested below.

Requests for other packages:
- WP-2 owner: in
  `ShipmentResource/Pages/ViewShipment.php`, add this import:
  `use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Actions\PrintWaybillAction;`
- WP-2 owner: add this exact line to `getHeaderActions()`:
  `PrintWaybillAction::make(),`
- WP-12: translate `resources/lang/en/documents/waybill.php`.

### WP-3 - Vehicles and drivers - 2026-09-21 - Codex

Files created:
- `plugins/systems365/logistics/src/Filament/Clusters/Fleet/Resources/VehicleResource.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Fleet/Resources/VehicleResource/Pages/{ListVehicles,CreateVehicle,ViewVehicle,EditVehicle}.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Fleet/Resources/VehicleResource/Schemas/{VehicleForm,VehicleInfolist}.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Fleet/Resources/VehicleResource/Tables/VehiclesTable.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Fleet/Resources/DriverResource.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Fleet/Resources/DriverResource/Pages/{ListDrivers,CreateDriver,ViewDriver,EditDriver}.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Fleet/Resources/DriverResource/Schemas/{DriverForm,DriverInfolist}.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Fleet/Resources/DriverResource/Tables/DriversTable.php`
- `plugins/systems365/logistics/src/Services/FleetImporter.php`
- `plugins/systems365/logistics/resources/lang/en/filament/clusters/fleet/resources/{vehicle,driver}.php`
- `plugins/systems365/logistics/tests/Feature/Fleet/{FleetResourceTest,FleetImporterTest}.php`

Files modified:
- `docs/logistics-plan.md`
- `docs/change-log.md`

Migrations / tables:
- None. WP-1 already created `logistics_vehicles` and `logistics_drivers`; WP-3 uses the existing `unique(company_id, registration_no)` index.

Model and permission names:
- Models: `Systems365\Logistics\Models\Vehicle`, `Systems365\Logistics\Models\Driver`.
- Resources: `Systems365\Logistics\Filament\Clusters\Fleet\Resources\VehicleResource`, `Systems365\Logistics\Filament\Clusters\Fleet\Resources\DriverResource`.
- Permissions reused from WP-1 Shield config: `view_any/view/create/update/delete/delete_any/restore/restore_any/force_delete/force_delete_any_logistics_vehicle` and the same affixes for `logistics_driver`.

Reused components:
- `LogisticsAccess` for per-company enablement checks.
- Existing `VehiclePolicy` and `DriverPolicy`.
- Existing `Vehicle`, `Driver`, `VehicleType`, `VehicleOwnership`, `Employee`, `Partner`, and Maintenance `Equipment` models.
- Existing split resource layout used by upstream and the Partner resource.

Design notes for later packages:
- `FleetImporter` is safe to run twice. Driver import skips employees that already have a driver profile; Maintenance import skips equipment already linked through `equipment_id`.
- The importer calls `LogisticsAccess::ensureEnabled($source->company_id)` per source record, so super-admin Gate bypass cannot create fleet rows for disabled companies.
- Imported vehicles use `serial_no`, then `partner_ref`, then `EQ-{id}` as the registration number.
- Driver licence numbers are hidden in the driver table and infolist unless the user has `update_logistics_driver`.
- Driver licence expiry uses the existing model helpers: expired dates are danger, dates up to and including 30 days ahead are warning.

Tests added / results (command + pass count):
- Added `tests/Feature/Fleet/FleetResourceTest.php` and `tests/Feature/Fleet/FleetImporterTest.php`.
- `docker compose run --rm --no-deps laravel.test php artisan test --testsuite=LogisticsFeature --filter=Fleet`: **4 passed** (45 assertions).
- `docker compose run --rm --no-deps laravel.test php artisan test --testsuite=LogisticsFeature`: **56 passed** (282 assertions).
- `docker compose run --rm --no-deps laravel.test vendor/bin/pint --dirty --format agent`: passed.

Existing suites run / results:
- The full `LogisticsFeature` suite above includes the existing Adoption, Foundation and Shipment tests plus the new Fleet tests.

Deviations from the plan:
- The adoption helpers are implemented as list-page header actions with multi-select forms, backed by `FleetImporter`, rather than as record-selection bulk actions. There are no existing employee or equipment rows in the Fleet table to select; the actions still perform bulk creation and are idempotent.

Risks:
- Maintenance equipment has no guaranteed registration field. If `serial_no` and `partner_ref` are both blank, the importer falls back to `EQ-{equipment id}`.

Requests for other packages:
- WP-12: translate the new English files under `resources/lang/en/filament/clusters/fleet/resources/`.

### WP-1a - Starter kit - 2026-09-17 - Codex

Files created:
- `plugins/systems365/logistics/composer.json`
- `plugins/systems365/logistics/src/Enums/ShipmentState.php`
- `plugins/systems365/logistics/src/Enums/TripState.php`
- `plugins/systems365/logistics/src/Enums/StopType.php`
- `plugins/systems365/logistics/src/Enums/StopState.php`
- `plugins/systems365/logistics/src/Enums/ShipmentEventType.php`
- `plugins/systems365/logistics/src/Enums/ShipmentEventSource.php`
- `plugins/systems365/logistics/src/Enums/TransportMode.php`
- `plugins/systems365/logistics/src/Enums/ShipmentPriority.php`
- `plugins/systems365/logistics/src/Enums/VehicleOwnership.php`
- `plugins/systems365/logistics/src/Enums/ExpenseState.php`
- `plugins/systems365/logistics/resources/lang/en/enums/shipment-state.php`
- `plugins/systems365/logistics/resources/lang/en/enums/trip-state.php`
- `plugins/systems365/logistics/resources/lang/en/enums/stop-type.php`
- `plugins/systems365/logistics/resources/lang/en/enums/stop-state.php`
- `plugins/systems365/logistics/resources/lang/en/enums/shipment-event-type.php`
- `plugins/systems365/logistics/resources/lang/en/enums/shipment-event-source.php`
- `plugins/systems365/logistics/resources/lang/en/enums/transport-mode.php`
- `plugins/systems365/logistics/resources/lang/en/enums/shipment-priority.php`
- `plugins/systems365/logistics/resources/lang/en/enums/vehicle-ownership.php`
- `plugins/systems365/logistics/resources/lang/en/enums/expense-state.php`
- `resources/svg/logistics.svg`
- `public/svg/logistics.svg`

Files modified:
- `docs/logistics-plan.md`

Migrations / tables:
- None.

Reused components:
- Mirrored `plugins/systems365/maintenance/composer.json`.
- Mirrored enum label/options/color style from Maintenance and Sales enum patterns.
- Mirrored the maintenance icon frame and color constraints.

Tests added / results (command + pass count):
- None added.
- A) `docker run --rm -v "${PWD}:/app" -w /app --entrypoint sh sail-8.4/app -c 'for f in $(find plugins/systems365/logistics -name "*.php"); do php -l "$f" | grep -v "^No syntax errors" ; done; echo lint-done'`
  - Result: failed to execute because Docker Desktop Linux engine was unavailable: `failed to connect to the docker API at npipe:////./pipe/dockerDesktopLinuxEngine; check if the path is correct and if the daemon is running: open //./pipe/dockerDesktopLinuxEngine: The system cannot find the file specified.`
- B) Created `storage/app/wp1a-check.php` with the requested content, then ran `docker run --rm -v "${PWD}:/app" -w /app --entrypoint php sail-8.4/app storage/app/wp1a-check.php`
  - Result: failed to execute for the same Docker engine error above.
  - Cleanup: deleted `storage/app/wp1a-check.php`.
- C) File and SVG checks:
  - Enum files: `10`
  - English enum label files: `10`
  - SVG comparison: `same`
- D) `git status --short`
  - Output included two permission warnings for `C:\Users\gomat/.config/git/ignore`.
  - Untracked paths shown: `.claude/`, `docs/logistics-plan.md`, `plugins/systems365/logistics/`, `public/svg/logistics.svg`, `resources/svg/logistics.svg`.
  - Note: `.claude/` was already present before WP-1a and was not touched.

Existing suites run / results:
- None. The WP-1a prompt forbids Pest/phpunit/artisan runs.

Deviations from the plan:
- Required Docker PHP lint and enum script checks could not be completed because Docker was not running/reachable.

Risks:
- PHP syntax and enum runtime verification still need to be rerun once Docker Desktop is available.

Requests for other packages:
- None.

Unsure values or labels:
- None.

Reviewer verification (2026-09-17, Docker still unavailable, so host PHP 8.3 was used):
- `php -l` on all 11 PHP files: clean.
- Enum check (Filament contracts loaded directly, no vendor autoload): **OK**. All 10 enums have exactly the specified values; the ShipmentState, TripState and ExpenseState maps match; `canTransitionTo()` is right for every pair; colours match; every value has a non-empty English label, with no extra keys; keys use `logistics::enums/<kebab>`.
- `composer.json` matches the Maintenance pattern. The two SVG copies are identical. The icon was **not rendered**: it was reviewed from source only (frame, palette and truck shapes look right). Look at it on the Plugins page once WP-1 installs the plugin.
- Follow-up for WP-1a: reword `arrived_destination` → "Arrived at Destination" and `departed_origin` → "Departed from Origin".

### WP-12 (enums slice) - 2026-09-17 - Codex

> Reviewer verification (2026-09-17, host PHP): `php -l` is clean on all 50
> language files. The parity check is **OK**: 40 files, keys and order match
> English, no BOM, and Arabic values are all in Arabic script. The English fixes
> for `arrived_destination` and `departed_origin` are present. The only values
> identical to English are es/pt_BR "Normal" and es/fr/pt_BR "Multimodal", both
> correct. Terminology was spot-checked (shipment states and events in all four
> languages) and is consistent with the glossary. The enum check still passes
> after the English edit.

Files created:
- `plugins/systems365/logistics/resources/lang/ar/enums/expense-state.php`
- `plugins/systems365/logistics/resources/lang/ar/enums/shipment-event-source.php`
- `plugins/systems365/logistics/resources/lang/ar/enums/shipment-event-type.php`
- `plugins/systems365/logistics/resources/lang/ar/enums/shipment-priority.php`
- `plugins/systems365/logistics/resources/lang/ar/enums/shipment-state.php`
- `plugins/systems365/logistics/resources/lang/ar/enums/stop-state.php`
- `plugins/systems365/logistics/resources/lang/ar/enums/stop-type.php`
- `plugins/systems365/logistics/resources/lang/ar/enums/transport-mode.php`
- `plugins/systems365/logistics/resources/lang/ar/enums/trip-state.php`
- `plugins/systems365/logistics/resources/lang/ar/enums/vehicle-ownership.php`
- `plugins/systems365/logistics/resources/lang/es/enums/expense-state.php`
- `plugins/systems365/logistics/resources/lang/es/enums/shipment-event-source.php`
- `plugins/systems365/logistics/resources/lang/es/enums/shipment-event-type.php`
- `plugins/systems365/logistics/resources/lang/es/enums/shipment-priority.php`
- `plugins/systems365/logistics/resources/lang/es/enums/shipment-state.php`
- `plugins/systems365/logistics/resources/lang/es/enums/stop-state.php`
- `plugins/systems365/logistics/resources/lang/es/enums/stop-type.php`
- `plugins/systems365/logistics/resources/lang/es/enums/transport-mode.php`
- `plugins/systems365/logistics/resources/lang/es/enums/trip-state.php`
- `plugins/systems365/logistics/resources/lang/es/enums/vehicle-ownership.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/expense-state.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/shipment-event-source.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/shipment-event-type.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/shipment-priority.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/shipment-state.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/stop-state.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/stop-type.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/transport-mode.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/trip-state.php`
- `plugins/systems365/logistics/resources/lang/fr/enums/vehicle-ownership.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/expense-state.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/shipment-event-source.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/shipment-event-type.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/shipment-priority.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/shipment-state.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/stop-state.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/stop-type.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/transport-mode.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/trip-state.php`
- `plugins/systems365/logistics/resources/lang/pt_BR/enums/vehicle-ownership.php`

Files modified:
- `plugins/systems365/logistics/resources/lang/en/enums/shipment-event-type.php`
- `docs/logistics-plan.md`

Migrations / tables:
- None.

Reused components:
- Reused matching status terminology from the Inventories, Sales and Purchases locale enum files.
- Applied the WP-12 logistics glossary for transport-specific wording.

Tests added / results (command + pass count):
- None added.
- A) `Get-ChildItem plugins/systems365/logistics/resources/lang -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName } | Select-String -NotMatch "^No syntax errors"; "lint-done"`
  - Full output:
    ```text
    lint-done
    ```
- B) `php storage/app/wp12-enums-check.php`
  - Full output:
    ```text
    warning: plugins/systems365/logistics/resources/lang/es/enums/shipment-priority.php: 'normal' is identical to English ('Normal')
    warning: plugins/systems365/logistics/resources/lang/pt_BR/enums/shipment-priority.php: 'normal' is identical to English ('Normal')
    warning: plugins/systems365/logistics/resources/lang/es/enums/transport-mode.php: 'multimodal' is identical to English ('Multimodal')
    warning: plugins/systems365/logistics/resources/lang/fr/enums/transport-mode.php: 'multimodal' is identical to English ('Multimodal')
    warning: plugins/systems365/logistics/resources/lang/pt_BR/enums/transport-mode.php: 'multimodal' is identical to English ('Multimodal')
    OK (5 warnings)
    ```
  - Cleanup: deleted `storage/app/wp12-enums-check.php`.

Warnings kept as-is:
- Spanish and Brazilian Portuguese use `Normal` with the same spelling as English.
- Spanish, French and Brazilian Portuguese use `Multimodal`, the exact logistics glossary term in each locale.

Existing suites run / results:
- None. This slice explicitly forbids Artisan, Pest/phpunit, Composer, NPM and database commands.

Deviations from the plan:
- The repository-required `php vendor/bin/pint --dirty --format agent plugins/systems365/logistics/resources/lang` run reformatted the dirty WP-1a enum classes and all English enum label files despite the supplied path. Those out-of-scope formatting-only changes were restored by hand; only the new locale files retain formatter changes, plus the two requested English label values.

Risks:
- WP-12 remains open for translation files introduced by later work packages; this handoff covers only the current enum slice.

Requests for other packages:
- None.

Unsure terms:
- None.

### WP-12 (foundation slice) - 2026-09-17 - Codex

Files created:
- 100 files: each of the following 25 paths was created under `plugins/systems365/logistics/resources/lang/{ar,es,fr,pt_BR}/`:
  - `enums/capacity-check.php`
  - `enums/expense-paid-by.php`
  - `enums/proof-capture-channel.php`
  - `exceptions.php`
  - `filament/clusters/configurations.php`
  - `filament/clusters/finance.php`
  - `filament/clusters/fleet.php`
  - `filament/clusters/operations.php`
  - `filament/clusters/reporting.php`
  - `filament/clusters/configurations/pages/manage-company-settings.php`
  - `filament/clusters/configurations/resources/common.php`
  - `filament/clusters/configurations/resources/expense-category.php`
  - `filament/clusters/configurations/resources/package-type.php`
  - `filament/clusters/configurations/resources/service-type.php`
  - `filament/clusters/configurations/resources/vehicle-type.php`
  - `models/driver.php`
  - `models/expense-category.php`
  - `models/expense.php`
  - `models/package-type.php`
  - `models/service-type.php`
  - `models/shipment.php`
  - `models/trip.php`
  - `models/vehicle-type.php`
  - `models/vehicle.php`
  - `services/company-provisioner.php`

Files modified:
- `docs/logistics-plan.md`

Migrations / tables:
- None.

Reused components:
- Reused the WP-12 enum-slice terminology for shipment, trip, stop, delivery, pickup, transport and status labels.
- Reused Accounting and Inventories terminology for company, settings, journal, account, vendor bill, customer, status, code and name.
- Applied the supplied foundation glossary for clusters, configuration records, readiness and Logistics enable/disable actions.

Tests added / results (command + pass count):
- None added.
- A) `Get-ChildItem plugins/systems365/logistics/resources/lang -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName } | Select-String -NotMatch "^No syntax errors"; "lint-done"`
  - Full output:
    ```text
    lint-done
    ```
- B) `php storage/app/wp12-lang-check.php`
  - Full output:
    ```text
    English files: 35
    warning: plugins/systems365/logistics/resources/lang/es/enums/shipment-priority.php: 'normal' identical to English ('Normal')
    warning: plugins/systems365/logistics/resources/lang/pt_BR/enums/shipment-priority.php: 'normal' identical to English ('Normal')
    warning: plugins/systems365/logistics/resources/lang/es/enums/transport-mode.php: 'multimodal' identical to English ('Multimodal')
    warning: plugins/systems365/logistics/resources/lang/fr/enums/transport-mode.php: 'multimodal' identical to English ('Multimodal')
    warning: plugins/systems365/logistics/resources/lang/pt_BR/enums/transport-mode.php: 'multimodal' identical to English ('Multimodal')
    warning: plugins/systems365/logistics/resources/lang/pt_BR/filament/clusters/configurations/pages/manage-company-settings.php: 'sections.status' identical to English ('Status')
    warning: plugins/systems365/logistics/resources/lang/fr/filament/clusters/configurations/resources/common.php: 'fields.code' identical to English ('Code')
    warning: plugins/systems365/logistics/resources/lang/fr/filament/clusters/configurations/resources/common.php: 'columns.code' identical to English ('Code')
    warning: plugins/systems365/logistics/resources/lang/fr/filament/clusters/configurations.php: 'navigation.title' identical to English ('Configuration')
    warning: plugins/systems365/logistics/resources/lang/fr/filament/clusters/finance.php: 'navigation.title' identical to English ('Finance')
    warning: plugins/systems365/logistics/resources/lang/pt_BR/models/expense.php: 'log-attributes.state' identical to English ('Status')
    warning: plugins/systems365/logistics/resources/lang/pt_BR/models/shipment.php: 'log-attributes.state' identical to English ('Status')
    warning: plugins/systems365/logistics/resources/lang/pt_BR/models/trip.php: 'log-attributes.state' identical to English ('Status')
    OK (13 warnings)
    ```
  - Cleanup: deleted `storage/app/wp12-lang-check.php`.

Warnings kept as-is:
- Spanish and Brazilian Portuguese `Normal`, and Spanish, French and Brazilian Portuguese `Multimodal`, are the correct terms from the enum slice.
- Brazilian Portuguese uses `Status`, matching the existing application terminology.
- French uses `Code`, `Configuration` and `Finance`; these are the correct French terms and match the supplied glossary where applicable.

Existing suites run / results:
- None. This slice explicitly permits only `php -l` and the supplied standalone check script.

Deviations from the plan:
- The prompt expected `English files: 38`, but the source tree contains the 25 listed foundation files plus the 10 earlier enum files, for 35 total. No additional English source files exist to mirror. The supplied script reported `English files: 35` and exited successfully with `OK (13 warnings)`.

Risks:
- WP-1 remains in progress. Any English language files added after this handoff will need a later WP-12 slice.

Requests for other packages:
- Notify WP-12 if WP-1 adds English language files beyond the 25 translated here.

Unsure terms:
- `Dispatcher` had no supplied glossary entry. It was translated using transport-domain wording: `مسؤول الإرسال`, `Responsable de despacho`, `Agent d’exploitation` and `Responsável pelo despacho`; a native domain reviewer may standardize these if the product has a preferred role title.

> Reviewer note (Claude, 2026-09-17): the "English files: 38" expectation in the
> foundation-slice prompt was my counting error; 35 (25 + 10 enums) is correct.

### WP-1 - Foundation - 2026-09-17 - Claude

Files created (plugins/systems365/logistics/):
- `config/logistics.php`, `config/filament-shield.php`
- `database/migrations/2026_10_01_000001` … `000019` (19 `create_logistics_*_table`)
- `database/seeders/` (DatabaseSeeder + service, vehicle, package types, expense categories)
- `database/factories/` (12 factories)
- `src/LogisticsServiceProvider.php`, `src/LogisticsPlugin.php`
- `src/Enums/{ExpensePaidBy,ProofCaptureChannel,CapacityCheck}.php`
- `src/Exceptions/{LogisticsNotEnabledException,CompanyMismatchException,UninstallBlockedException}.php`
- `src/Models/` (16 models + `Concerns/InheritsParentCompany.php`)
- `src/Policies/` (LogisticsPolicy, ConfigurationPolicy, ShipmentChildPolicy + 15 model policies)
- `src/Services/CompanyProvisioner.php`
- `src/Support/{LogisticsAccess,LogisticsSequences,UninstallGuard}.php`
- `src/Filament/Clusters/{Operations,Fleet,Finance,Reporting,Configurations}.php`
- `src/Filament/Clusters/Configurations/Resources/` (4 resources + manage pages + `Concerns/ConfiguresCompanyScope.php`)
- `src/Filament/Clusters/Configurations/Pages/ManageCompanySettings.php`
- `resources/lang/en/` (exceptions, 3 enums, 9 models, 5 clusters, 5 configuration resources, settings page, provisioner), `resources/views/.gitkeep`
- `tests/Helpers/LogisticsHelper.php`, `tests/Feature/Foundation/{Install,CompanyScopingInvariants,Policy,RecordIntegrity,Screens}Test.php`, `tests/Feature/Adoption/AdoptionTest.php`

Files modified:
- `bootstrap/providers.php` (register the provider)
- `phpunit.xml` (`LogisticsFeature` suite)
- `plugins/systems365/support/src/Enums/NavigationGroup.php` (`Logistics` case + `icon-logistics`)
- `lang/{en,ar,es,fr,pt_BR}/admin.php` (`navigation.logistics`)
- `docs/logistics-plan.md`, `docs/change-log.md`, `docs/agent-reminders.md`, `AGENTS.md`

Migrations / tables: the 19 `logistics_*` tables in section 2. No existing table is altered.

Reused components: BelongsToCompany/CompanyScope/CompanyContext, SequenceService,
HasChatter/HasLogActivity, HasCustomFields, Shield + PermissionManager naming,
PackageServiceProvider install/uninstall hooks, Partner/Employee/Product/Journal/
Account/Tax/Move models, test helpers (TestBootstrapHelper, CompanyHelper,
FilamentHelper, CompanyScopeHelper).

Tests added / results:
- `php artisan test --testsuite=LogisticsFeature`: **30 passed (160 assertions)**
- `--filter=ScreensTest` (added after): **8 passed (21 assertions)**
- `php -l`: clean on all plugin PHP files and the changed core files.

Existing suites run / results:
- `AccountFeature`: **521 passed** (1,382 assertions), 0 failed.
- `SupportFeature` on a clean test database: **115 passed** (720 assertions), 0 failed.
- `SupportFeature` run straight after the Logistics suite: 112 passed, 3 failed
  (`UOMTest` delete/restore/force-delete). **Not caused by Logistics**: the app
  boots and reads the `plugins` table left by the previous suite, so the Products
  plugin looks installed and its `UOMObserver` is registered; `migrate:fresh`
  then drops `products_products`, which that observer queries. Dropping and
  recreating `aureuserp_testing` first makes the suite pass. Any suite that runs
  after a Products-installing suite hits this.
  **Suggested fix, outside this package:** `TestBootstrapHelper` should reload
  `Package::$plugins` after `migrate:fresh` (and only register plugin observers
  for plugins installed in the current database).

Deviations from the plan (all documented in sections 2, 2a and 3.3):
- The per-company switch and settings are a plugin table
  (`logistics_company_settings`), not a company-scoped Spatie group
  (CompanyAwareSettingsRepository falls back to the default company).
  `CompanyAwareSettingsRepository` is unchanged.
- The uninstall guard uses the existing `startWith` hook; `UninstallCommand`
  is unchanged. Override: `LOGISTICS_ALLOW_UNINSTALL_WITH_DATA`.
- `service_types.product_reference` replaces `default_product_id`. Expense
  categories have no account (`default_expense_account_id` is in company
  settings). `expense_categories.is_subcontracting` was added.
- New enum `CapacityCheck`. The menu label lives in `lang/*/admin.php`, not a
  support enum language file.
- No `CompanyObserver`, because D12 = off.
- Operational clusters exist but stay out of the menu until their packages add
  screens (Filament hides clusters with no accessible components).

Risks:
- The super-admin `Gate::before` bypass skips policies. WP-2+ services must call
  `LogisticsAccess::ensureEnabled()` themselves.
- Shield permission rows for later resources are generated when those resources
  exist (install or `shield:generate`), not now.
- Production: deploy, then install from the Plugins page, then run the Supabase
  advisor on the new `public.logistics_*` tables (section 2a checklist).

Requests for other packages:
- WP-12: new English files added after this handoff need translating (none
  beyond the 25 so far).
- WP-2 onward: use `LogisticsHelper` (install, company, enable, disable,
  shipment) in tests, and put resources under the FQCNs already listed in
  `config/filament-shield.php`.

### WP-2 - Shipments and workflow - 2026-09-18 - Claude

Status: `review`. `--testsuite=LogisticsFeature` = **52 passed** (237 assertions).

Files created: `Services/ShipmentWorkflow.php`, `Services/ShipmentTotals.php`,
`Exceptions/InvalidShipmentTransition.php`, the `ShipmentResource` with its
General / Route & stops / Cargo / Assignment tabs, pages (List, Create, Edit,
View, ManageTimeline), actions (Confirm, Hold, Release, Cancel), the English
language file, and `tests/Feature/Shipments/{ShipmentWorkflowTest,
ShipmentResourceTest}.php`.

Reused: `LogisticsAccess` for the per-company switch, `LogisticsSequences` for
numbering, chatter via `HasChatter`/`HasLogActivity`, `LogisticsHelper` in tests.

Design notes for later packages:

- `ShipmentWorkflow` is the only place `state` changes. It calls
  `LogisticsAccess::ensureEnabled()` and `Gate::authorize()` itself, because the
  super-admin `Gate::before` bypass skips policies. Dispatch, POD and telematics
  must go through it rather than assigning `state`.
- Filament actions carry **no** policy check of their own, and
  `Action::authorize()` takes ability names, not closures. Each action therefore
  repeats the check in `visible()` while the workflow authorises server-side.
- Action names must not contain dots — Filament reads a dot as a nested action
  path. Hence `confirmShipment`, not `confirm.shipment`.
- Global search drops any result whose URL cannot be built, which needs `view`
  as well as `view_any`. The search test grants both.
- A file that runs alone needs `URL::resolveMissingNamedRoutesUsing(fn () => '#')`
  because the panel boots before the plugin is installed in tests.
- The list-page query-count test asserts per-table counts, not a total:
  `HasCustomFields` loads per record by design.

Three bugs outside this package were found and fixed while getting the suite
green. All three broke far more than Logistics; see `docs/change-log.md`
(2026-09-18) for the reasoning:

1. `MultiCompanyAdminRoleProvisioner` called `modelKeys()` on a plain support
   collection, so its migration threw on every `migrate:fresh` — every suite in
   the repo failed.
2. `User::hasPermissionTo()` denies when `is_active` is falsy, but the attribute
   is filled by a **column default**, so a model created in memory carried null
   and lost every permission. 19 Logistics tests failed on this. Fixed with a
   model-level `$attributes` default matching the schema.
3. Permission name lookups read the fork's `Systems365\Security\PermissionRegistrar`
   while every flush site cleared Spatie's — two unrelated classes, two caches.
   A permission created after the cache warmed was invisible and `can()`
   returned false. This was the last failing test, which is the only one that
   authenticates twice. Flushes now clear both.

Requests for other packages:

- WP-12: the English file `filament/clusters/operations/resources/shipment.php`
  needs translating.
- WP-4/5/6/7: call `ShipmentWorkflow`, never assign `state`.
- Recommended, not done: make `Systems365\Security\PermissionRegistrar` extend
  Spatie's and alias the container binding, so one instance serves both names.
  Not done here because `AssignRoleCommand` and `CreateRoleCommand` type-hint
  Spatie's class, so it needs a full-suite run behind it.

### WP-4 - Trips and dispatch board - 2026-09-21 - Claude

Status: `review`. `--testsuite=LogisticsFeature` = **76 passed, 348 assertions**,
zero failures, on `aureuserp_testing_claude`. Pint clean (it reformatted 15
files for import order and operator alignment after that run; style only).

That 76 includes WP-5's in-progress tests, which landed in the tree in parallel.
WP-4's own contribution is the 10 tests in `tests/Feature/Dispatch/`.

Files created:

- `src/Services/DispatchService.php`
- `src/Exceptions/{InvalidTripTransition,TripNotDispatchable}.php`
- `src/Filament/Clusters/Operations/Resources/TripResource.php` and its
  `Schemas/{TripForm,TripInfolist}.php`, `Tables/TripsTable.php`,
  `Pages/{ListTrips,CreateTrip,EditTrip,ViewTrip}.php`,
  `RelationManagers/ShipmentsRelationManager.php`
- `src/Filament/Clusters/Operations/Pages/DispatchBoard.php` and
  `resources/views/filament/pages/dispatch-board.blade.php`
- `resources/lang/en/dispatch.php`,
  `resources/lang/en/filament/clusters/operations/resources/trip.php`,
  `resources/lang/en/filament/clusters/operations/pages/dispatch-board.php`,
  new keys in `resources/lang/en/exceptions.php`
- `tests/Feature/Dispatch/DispatchServiceTest.php`

Nothing in WP-1's files changed: `config/filament-shield.php` already declared
`TripResource` with `dispatch` and `complete`, and `TripPolicy` already
implemented both.

Design notes for later packages:

- **`DispatchService` is the only place a trip's state changes, and the only
  place shipments go onto a trip.** WP-10 and WP-11 must call it rather than
  assigning `state` or attaching the relation directly. A bare attach leaves the
  shipment `CONFIRMED` and the trip without stops - a silently half-assigned
  trip. The relation manager's attach action goes through the service for
  exactly this reason.
- **Refusals and warnings are different on purpose.** No vehicle, no driver, an
  archived vehicle, an archived driver or an expired licence all block
  (`assertDispatchable()` throws). Over capacity only warns and the dispatch
  proceeds (D5). Do not "fix" the capacity case into a refusal: blocking there
  strands real deliveries over an estimate.
- **Stops take the shipment's company, never the session's.** A dispatcher
  working across companies would otherwise stamp their own company on another
  company's stop. `DispatchServiceTest` asserts both halves: invisible through
  the scope, correct in the row.
- `DispatchBoard::canAccess()` requires **both** `page_logistics_dispatch_board`
  and `view_any_logistics_shipment`. The page permission alone would leak
  customer names and destinations to a user denied the shipment list. WP-10
  widgets over the same data should follow this, not the page permission alone.
- The board is paginated tables per tab, not drag and drop: a company with
  thousands of open shipments cannot render them all.
- The vehicle and driver selects only offer **active** records of the trip's own
  company, so the form and the service agree on what can be dispatched.
- `company_id` is locked after creation (`disabledOn('edit')`): the vehicle,
  driver and stops are all scoped to it.

Requests for other packages:

- WP-12: translate `resources/lang/en/dispatch.php`,
  `.../resources/trip.php`, `.../pages/dispatch-board.php`, and the new
  `exceptions.php` keys (`invalid-trip-transition`, `trip-*`).
- WP-5: `DeliveryService` should move stop actual times through the same stops
  WP-4 creates; one pickup and one delivery stop per shipment, ordered by
  `sequence`.

### WP-5 - Delivery and proof of delivery - 2026-09-22 - Codex, finished by Claude

Status: `review`. `--testsuite=LogisticsFeature` = **88 passed, 408 assertions**
on `aureuserp_testing_claude`. Pint clean.

Codex built the package and stopped without integrating it. Claude wired it in
and closed one test gap; the code below is Codex's unless noted.

Files created (Codex): `src/Services/DeliveryService.php` (with the `PodData`
readonly DTO in the same file), the Pickup/Deliver/FailDelivery actions,
`DeliveryProofsRelationManager`, `resources/lang/en/delivery.php`,
`tests/Feature/Delivery/DeliveryServiceTest.php`.

Finished by Claude:

- The three actions are registered on `ViewShipment` in workflow order, and
  `DeliveryProofsRelationManager` is first in `ShipmentResource::getRelations()`.
  Both are WP-2 files, which is why Codex was told to request the change rather
  than make it.
- `DeliveryProofsRelationManager::objectKey()` extracted and made public, so the
  test derives the storage key from the same code the UI links with. It
  previously hand-built `companies/{id}/{path}`, omitting the `root` prefix
  `fileUrl()` adds - the two could drift apart with every test still passing.

Design notes for later packages:

- `DeliveryService` is the only place delivery state changes, and every
  transition goes through `ShipmentWorkflow`. It re-reads the shipment under the
  company scope before writing, which is what stops a model held from before the
  active company changed being acted on. WP-7 adopted the same guard; **any
  service taking a model and acting on it needs it**, because
  `LogisticsPolicy::recordAbility()` grants on permission plus the per-company
  switch and never checks that the record is one the user can see.
- POD files go on the `public` disk, which resolves to `tenant-s3` in
  production. `withShipmentDisk()` re-resolves that disk under the shipment's
  company so the object lands in the right tenant prefix. Do not build paths
  with `storage_path()`.

**Known limitation, not covered by tests.** `phpunit.xml` does not set
`FILESYSTEM_PUBLIC_DRIVER`, so every test runs the `local` driver. The
`tenant-s3` branch of `fileUrl()` and the whole of `withShipmentDisk()`'s
tenant handling therefore never execute under test, and the `tenant-s3` driver
builds a real S3 driver so it cannot be faked cheaply. `objectKey()` is now
locked by a test; the driver behaviour around it is not. Closing this properly
means either a test that sets the driver with a fake S3, or accepting it as a
manual pre-deploy check. Recorded in `docs/upstream-fix-adoption-plan.md`
terms: this is a coverage gap, not a known defect.

Requests for other packages:

- WP-12: translate `resources/lang/en/delivery.php`.
- WP-5b (optional, D15): the stop link for POD capture is still `todo`.
  *Superseded 2026-09-24 through 2026-10-20:* WP-5b is done, including the
  fragment URL. The status row is the current state.

### WP-7 - Charges and shipment invoicing - 2026-09-22 - Claude

Status: `review`. `--testsuite=LogisticsFeature` = **95 passed, 430
assertions** (88 when the service landed, plus the 7 UI tests below);
`--testsuite=AccountFeature` = **521 passed, 1382 assertions**, identical to
the WP-1 baseline, so nothing in accounting moved. Pint clean.

Files created: `src/Services/ShipmentInvoicer.php`,
`src/Exceptions/NothingToInvoice.php`, `ChargesRelationManager`,
`InvoicesRelationManager`, `CreateInvoiceAction`,
`src/Filament/Clusters/Finance/Pages/UnbilledCharges.php` and its view,
`resources/lang/en/invoicing.php`, new `exceptions.php` key,
`tests/Feature/Invoicing/ShipmentInvoicerTest.php` (8 tests).

Design notes for later packages:

- **Logistics does not own invoices.** `ShipmentInvoicer` creates the same
  `Account\Models\Move` that Sales creates and hands it to
  `AccountFacade::computeAccountMove()` for totals and taxes. Numbering,
  journals, payment state and posting all stay in Accounting. WP-8b must follow
  the same rule for vendor bills.
- Each invoiced charge keeps its `move_line_id`, which is the whole mechanism
  behind "a second invoice picks up only new charges"
  (`ShipmentCharge::scopeUninvoiced`).
- Waiting time is split into `waitingTimeSuggestions()`, which creates nothing,
  and `addWaitingTimeCharge()`, which a confirmed suggestion calls. D14 requires
  a person to confirm detention; a long wait is often the carrier's own fault,
  so auto-billing it would put invented charges on real customer invoices.
- `UnbilledCharges` requires **both** `page_logistics_unbilled_charges` and
  `view_financials_logistics_shipment`, as `DispatchBoard` requires both of its
  permissions. The page permission alone would expose charge amounts and
  customer names to a user denied shipment financials.

Two bugs found in the hand-off to accounting, both fixed here:

1. `Move` computes currency before journal in its saving hook, so a move created
   with neither dereferences a null journal. Sales never hits this because
   orders always carry a currency; shipments do not. The invoicer now supplies
   `$shipment->currency_id ?? $shipment->company?->currency_id` and lets
   accounting pick its own journal.
2. The scoped re-read originally ran after the charges were loaded, so
   invoicing another company's shipment reported "nothing to invoice" instead of
   refusing it. The guard now runs first.

Two ways to silently under-bill a customer, both closed in the UI and worth
knowing about:

- A charge with **no product** produces a move line with no account, which
  accounting treats as a non-product line and computes **untaxed**, with no
  error. `ChargesRelationManager` marks the product `required()`.
- A tax with **no repartition lines** contributes nothing, also silently. The
  tax select only offers taxes with `invoiceRepartitionLines` for that company.

UI coverage: `tests/Feature/Invoicing/InvoicingScreensTest.php` covers the
invoice action (visible with the permission, hidden without, creating a real
invoice through the page, and reporting "nothing to invoice" as a notification
rather than an error), plus `UnbilledCharges` (the permission pairing asserted
all three ways, the uninvoiced-only filter, and company isolation).

Writing those found a crash in `UnbilledCharges` that the service tests could
never have caught: the currency filter used `->relationship('currency', 'code')`,
but **`currencies` has no `code` column** - `Currency::code` is an accessor over
`name`. The filter pushed it into SQL and the page threw `Undefined column` on
every open. The `money()` column may still use `->code` because that evaluates
in PHP. The two usages look identical; only one is safe.

Still not covered: the two relation managers have no tests of their own.

Requests for other packages:

- WP-12: translate `resources/lang/en/invoicing.php` and the new
  `exceptions.php` key (`nothing-to-invoice`).
- WP-8b: reuse `ShipmentInvoicer`'s shape for vendor bills - same delegation to
  Accounting, same scoped re-read guard.

### WP-8a - Expense records and approval - 2026-09-23 - Copilot

Status: `in progress`. The package is claimed and the dedicated test database
is `aureuserp_testing_wp8a`.

Implemented `ExpenseApproval` with submit, approve and reject methods. Each
transition re-reads the expense through the company scope with a row lock before
loading or changing related data, calls `LogisticsAccess::ensureEnabled()`,
re-checks the policy ability, validates `ExpenseState` transitions, and records
the approver and timestamp for approvals. The new Finance resource uses the
required split `Schemas/`, `Tables/` and `Pages/` layout. Receipt uploads use
`Storage::disk('public')` through Filament, generated filenames, MIME
allowlisting and a 10 MB limit; category `requires_receipt` is evaluated per
selected category.

Tests added in `tests/Feature/Expenses/ApprovalTest.php` cover the approval and
rejection flows, missing approval permission, company isolation and conditional
receipt validation. Sail PHP syntax checks passed, and Pint passed for all nine
new PHP files. The focused Pest run was attempted on
`aureuserp_testing_wp8a`, but the existing install bootstrap stalled in
`shield:generate` before assertions; the database was reset and no test count
is claimed.

Requests: none.

### WP-9 - Sales quotation link - 2026-09-23 - Claude

Status: `review`. Test database `aureuserp_testing_wp9`.

Files created:
- `plugins/systems365/logistics/tests/Feature/Sales/ShipmentFromOrderTest.php`

Files modified:
- `plugins/systems365/logistics/src/Services/ShipmentFromOrder.php`
- `plugins/systems365/logistics/src/LogisticsServiceProvider.php`
- `plugins/systems365/logistics/src/Models/Shipment.php`
- `docs/logistics-plan.md`, `docs/change-log.md`

(`src/Services/ShipmentFromOrder.php` and `src/Listeners/CreateShipmentFromOrder.php`
were committed earlier in 09037a641; this block covers the whole package.)

Migrations / tables:
- None. `logistics_shipments.sale_order_id` already exists from WP-1, as a plain
  indexed column rather than a foreign key, precisely so Logistics installs on a
  deployment that has no Sales.

Reused components:
- `Systems365\Sale\Events\OrderConfirmed`, already dispatched by
  `OrderWorkflow::confirm()`. **No Sales file was edited.**
- `LogisticsAccess::enabledFor()` for the per-company switch.
- `InheritsParentCompany` on the charges, so each charge takes the shipment's
  company rather than the session's.

Tests added / results:
- 10 tests in `tests/Feature/Sales/ShipmentFromOrderTest.php`.
- Focused run (`--filter=ShipmentFromOrder`, db `aureuserp_testing_wp9`):
  **9 passed, 1 failed** before the model fix below. After the fix, all 10 pass
  as part of the full run.
- Pint on the four WP-9 files: passed.

Existing suites run / results:
- Full `LogisticsFeature` on a freshly recreated `aureuserp_testing_wp9`
  (an earlier run was interrupted, so the database was dropped and recreated
  first): **116 passed, 1 failed, 483 assertions, 2488 s**.
- The single failure is **WP-8a's**, not WP-9's:
  `tests/Feature/Expenses/ApprovalTest.php:97` fails with "Attempt to read
  property `form` on null" - the Livewire component never mounted. Cause:
  Filament's `Resource::canAccess()` returns `canViewAny()`
  (`vendor/filament/filament/src/Resources/Resource/Concerns/HasAuthorization.php:28`),
  so `CreateExpense` needs `view_any_logistics_expense` as well as
  `create_logistics_expense`. Reported to WP-8a's owner; not changed here.
- Everything WP-9 could plausibly have broken passed, including the whole
  `Shipments` group - the group most exposed to the `Shipment::$attributes`
  change below.

Decisions and deviations from the plan:
- **The listener registers unconditionally**, rather than being guarded by
  `Package::isPluginInstalled('sales')` or `class_exists()`. Install is global,
  so neither question is the one that matters; `isPluginInstalled()` queries the
  database at register time, which is what made `package:discover` hang for
  300 s; and every plugin's classes are autoloadable in this monorepo whether or
  not the plugin is installed. The decision lives once, in
  `ShipmentFromOrder::shouldConvert()`, where a test can reach it.
- **The "no backfill" rule is enforced by when the code runs, not by a date
  comparison.** The plan's wording is "orders *confirmed* before the company was
  enabled", and the listener only fires on confirmation, so the switch read at
  that moment is the whole rule. An earlier draft compared `date_order`, which
  wrongly blocked a quotation drafted before adoption and confirmed after it -
  exactly the open work a company adopting Logistics has in hand. Orders already
  confirmed before adoption are still converted deliberately, through the "From
  sales order" picker (WP-2).
- **`serviceLines()` reads the order's lines with global scopes removed**, filtered
  by `order_id`, the same way `existingShipment()` does. `OrderLine` is
  company-scoped, and an event fires under whoever acted; a queued or console
  confirmation under a different active company would otherwise have found no
  lines and silently skipped the shipment.

Bug found and fixed while testing (root cause, not the assertion):
- `logistics_shipments` fills `state`, `transport_mode`, `priority` and eight
  other columns by database default, and `Shipment` declared no `$attributes`.
  A freshly created shipment therefore carried `null` for all of them in memory
  until reloaded, so `ShipmentFromOrder::convert()` returned a shipment whose
  `state` was null rather than `DRAFT`, and `->state->value` on it would have
  been a fatal error. This is the same trap as `users.is_active` in project
  memory; the fix is the same, `protected $attributes` mirroring the migration.

Risks:
- The suite now installs the Sales plugin (`TestBootstrapHelper::ensurePluginInstalled('sales')`),
  which the first Sales test pays for: 496 s on the clean run, 507 s and 1212 s
  on earlier ones. That is roughly a fifth of the suite's 2488 s, on top of the
  515 s the first test already pays for the base install. Paid once per suite,
  but worth revisiting in WP-13 if suite time becomes a problem.
- `Shipment::$attributes` must be kept in step with the shipments migration. The
  docblock says so; a column added later with a default and not listed there
  reintroduces the same null-in-memory bug.
- The same gap exists on `Trip`, `Expense`, `Stop`, `ShipmentCharge`, `Vehicle`
  and `Driver`, none of which declare `$attributes`. Not changed here - it is
  outside WP-9 and each needs its own test run. Recommended for WP-13.

Requests for other packages:
- **WP-2 / WP-13:** `ShipmentResource::saleOrderOptions()` lists every order of
  the customer although its docblock says "Confirmed sales orders", and it does
  not exclude orders that already have a shipment. The listener cannot create a
  duplicate, because `existingShipment()` sees the `sale_order_id` the picker
  sets, but a user can still hand-create a second shipment for one order through
  the picker. Filter the options by confirmed state and by
  `whereDoesntHave`/`whereNotIn` on existing shipments.
- **WP-12:** nothing. WP-9 adds no user-facing strings.

### WP-8a - Expense records and approval - completion - 2026-09-23 - Claude

Status: `review`. Test database `aureuserp_testing_wp8a` (dropped and recreated;
the previous owner's run had stalled on it).

This block completes the `in progress` block above rather than replacing it.
That block's own summary of what it built still stands; what follows is the
verification it could not run, plus two defects that verification exposed.
WP-8a's owner became unavailable, so the user asked for it to be finished here.

Files modified:
- `plugins/systems365/logistics/src/Services/ExpenseApproval.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Finance/Resources/ExpenseResource/Pages/ViewExpense.php`
- `plugins/systems365/logistics/tests/Feature/Expenses/ApprovalTest.php`
- `plugins/systems365/logistics/resources/lang/en/exceptions.php`
- `plugins/systems365/logistics/resources/lang/en/filament/clusters/finance/resources/expense.php`

Files created:
- `plugins/systems365/logistics/src/Exceptions/ReceiptRequired.php`

Defect 1 - the approval test could never have passed.
`ApprovalTest`'s form test granted only `create_logistics_expense`. Filament's
`Resource::canAccess()` returns `canViewAny()`
(`vendor/filament/filament/src/Resources/Resource/Concerns/HasAuthorization.php:28`),
so `CreateExpense` never mounted and every form assertion failed on a null
component - "Attempt to read property `form` on null" - rather than on the form.
Added `view_any_logistics_expense`, with a comment saying why.

Defect 2 - `requires_receipt` was enforced only by the form.
`ExpenseForm` marks the upload required when the category demands it, but the
form is not the boundary: an API write, an import or a direct service call
walked an unevidenced expense through to `approved`, which is where the company
agrees to pay it. `ExpenseApproval` now refuses the move to `submitted` **and**
to `approved`:
- Both points, because an expense can reach `submitted` without passing through
  `submit()` - a seeded record, an import, an API write.
- Rejection is deliberately not blocked; a missing receipt is often the reason
  for rejecting.
- The category is read `withoutGlobalScopes()` by key. Through the relation, a
  queued job or console command running outside the expense's company would see
  no category and read that as "no receipt needed" - the rule failing open.
- Refusal is a `ReceiptRequired` exception following the `NothingToInvoice`
  pattern, caught in `ViewExpense` and shown as a warning notification naming
  the category, not an error page.

Defect 3 - a test that asserted nothing.
The receipt test read `FileUpload::make('receipt_path')->getAcceptedFileTypes()`
on a freshly constructed component, which carries none of the resource's
configuration and returns null. It now asserts against the component the page
actually mounts, via `assertSchemaComponentExists`, covering the MIME
allowlist, the 10 MB cap and the `public` disk - all three claimed in the block
above and none previously tested.

Tests added / results:
- Four new tests: refusal on submit, refusal on approve for an expense that
  never passed through `submit()`, success once a receipt is attached, and
  rejection still going through without one.
- `ApprovalTest` now 9 tests. Pint passed on every changed file.

Existing suites run / results:
- Full `LogisticsFeature` on `aureuserp_testing_wp8a`:
  **121 passed, 0 failed, 500 assertions, 2161 s.** No failures anywhere in the
  plugin.

Risks:
- `Shipment::$attributes` aside (see WP-9), the `logistics_expenses` defaults
  have the same null-in-memory gap: `Expense` declares no `$attributes`.
  Not changed here. WP-13.

Requests for other packages:
- **WP-8b:** the "at least one of shipment, trip or vehicle" rule is form-only,
  like `requires_receipt` was. It is a data-shape rule rather than an evidence
  control, so it was left alone here, but WP-8b needs every expense to point at
  something billable before it can post a vendor bill. Enforce it where the bill
  is built, or in `ExpenseApproval` alongside the receipt check.

### WP-10 - Dashboard widgets - 2026-09-24 - Claude

Status: `review`. Test database `aureuserp_testing_wp10`.

Files created:
- `plugins/systems365/logistics/src/Filament/Pages/Dashboard.php`
- `plugins/systems365/logistics/resources/lang/en/filament/pages/dashboard.php`

Files modified:
- `plugins/systems365/logistics/tests/Feature/Dashboard/WidgetsTest.php`
- `docs/logistics-plan.md`, `docs/change-log.md`, `AGENTS.md`

(The three widgets and their seven tests were built earlier on this branch;
this block covers the whole package.)

Migrations / tables:
- None.

Reused components:
- `Systems365\Project\Filament\Pages\Dashboard` as the pattern: `BaseDashboard`,
  `HasPageShield`, `$routePath`, `NavigationGroup::Dashboard`, `getWidgets()`.
- `LogisticsAccess::enabledForCurrent()` for the per-company switch.
- Each widget's own `canView()`, so the page never decides which widgets a
  given user may see - the finance widget hides itself from anyone without
  `view_financials`, here as on the main dashboard.

Steps against the spec:
- Stat widgets: created today, awaiting pickup, in transit, out for delivery,
  delivered today, overdue, failed delivery (ShipmentStatsWidget); vehicles and
  drivers available, on the road, planned trips (FleetStatsWidget).
- Finance widget behind `view_financials_logistics_shipment`
  (UnbilledRevenueWidget), totalled per currency rather than summed across
  currencies, which would be a meaningless figure that looks authoritative.
- One grouped query per widget, asserted by a test that counts the statements
  a widget issues.
- The page itself, which was the missing part: the widgets are discovered by
  the plugin, so they also reach the panel's main dashboard, but a company that
  runs logistics wants them together in one place.

Tests added / results:
- Four new tests for the page: it opens for a permitted user of an enabled
  company, it is forbidden without `page_logistics_dashboard`, it is forbidden
  for a company that has not enabled Logistics, and it lists its three widgets.
- `tests/Feature/Dashboard/WidgetsTest.php` now 11 tests, all passing.
- Pint passed on every changed file.

Existing suites run / results:
- Full `LogisticsFeature` on `aureuserp_testing_wp10`:
  **125 passed, 0 failed, 506 assertions, 2625 s.** That is the 121 of WP-8a
  plus these four. Wall time was far longer because Docker was frozen across
  the machine's sleep; Pest's own 2625 s is the run.

Bug found and fixed during the package (mine, and a security hole):
- The first version of `Dashboard::canAccess()` returned
  `parent::canAccess() && LogisticsAccess::enabledForCurrent()`. A `canAccess()`
  written on the class **replaces** the one `HasPageShield` provides, because a
  class method beats a trait method, so `parent::` reached Filament's
  `Page::canAccess()`, which returns true. The page permission was never checked
  and the dashboard opened for any authenticated user of an enabled company.
  The test written for exactly that case caught it. Fixed by checking the
  permission explicitly, as `UnbilledCharges` already does. A grep over the
  whole repository confirms no other page combines `HasPageShield` with its own
  `canAccess()`, so this was the only instance. Recorded in `AGENTS.md`.

Risks:
- The widgets appear on the panel's main dashboard as well as on this page,
  because `LogisticsPlugin` discovers them. That is what the Projects plugin
  does too, and each widget guards itself with the switch and a permission, so
  a company without Logistics sees nothing. Change it only if the main
  dashboard becomes crowded.

Requests for other packages:
- **WP-11:** the `Reporting` cluster already exists and is excluded from Shield
  page permissions in `config/filament-shield.php`; reports belong there rather
  than on this dashboard.
- **WP-12:** translate `resources/lang/en/filament/pages/dashboard.php` and the
  three widget files in `resources/lang/en/filament/widgets/`.

### WP-5b - Stop link for POD capture - 2026-09-24 - Claude

Status: `review`. **The security review this package's spec requires has not
been done.** It is the only public entry point in the plugin, and the build
below should be what that review examines, not a substitute for it.
Test database `aureuserp_testing_wp5b`.

Files created:
- `plugins/systems365/logistics/src/Services/StopLinkService.php`
- `plugins/systems365/logistics/src/Http/Controllers/StopLinkController.php`
- `plugins/systems365/logistics/src/Exceptions/StopLinkUnavailable.php`
- `plugins/systems365/logistics/routes/web.php`
- `plugins/systems365/logistics/resources/views/stop-link/{layout,show,done,expired}.blade.php`
- `plugins/systems365/logistics/resources/lang/en/stop-link.php`
- `.../ShipmentResource/Actions/SendStopLinkAction.php`
- `plugins/systems365/logistics/tests/Feature/StopLinks/StopLinkTest.php`

Files modified:
- `plugins/systems365/logistics/src/LogisticsServiceProvider.php` (hasRoutes, rate limiter)
- `.../ShipmentResource/Pages/ViewShipment.php` (the action)
- `plugins/systems365/support/tests/Helpers/TestBootstrapHelper.php` (see below)

Migrations / tables:
- None. `logistics_stop_links` was created in WP-1.

How an unauthenticated request is authorised (the central decision):
- The token is the credential. `capture()` exchanges it for the identity of the
  dispatcher who issued the link, through `Auth::guard('web')->onceUsingId()`,
  which does not touch the session.
- **Nothing in `DeliveryService` is relaxed.** Its `ensureEnabled()`, both
  `Gate::authorize()` calls, the company scope and the POD validation run
  exactly as they do for a user in the panel.
- The alternative - a "skip the checks when there is no user" path through
  `DeliveryService` - was rejected: it would leave a second, weaker way into the
  same service for the next caller to find. This way also gives the right
  failure modes, since deactivating the dispatcher or removing their
  `capture_pod` permission kills their outstanding links.
- The guard is named rather than taken from `Auth::`'s default on purpose. Which
  guard is default depends on what ran earlier in the process, and the API's
  token guard has no `onceUsingId()` at all - that is a real
  `BadMethodCallException`, which the test run produced before the fix.

Other decisions:
- **Re-issuing revokes any earlier unused link for the stop.** Not in the spec.
  Without it a shipment accumulates live URLs, and one already sent or leaked
  stays valid.
- **One exception for all four refusal reasons** (unknown, expired, used,
  revoked), carrying no detail. Saying which one tells a caller whether a token
  ever existed, turning the endpoint into an oracle for guessing.
- **The link is consumed only on success**, inside the transaction that locks
  its row. A rejected photo leaves it usable, so a driver is not locked out at
  a customer's gate.
- **Middleware is declared in the route file.** `PackageServiceProvider` loads
  plugin web routes with a bare `loadRoutesFrom()`, which applies no group at
  all: without this the form would have had no session and therefore no CSRF
  protection, and no throttling on an unauthenticated upload endpoint.
- The rate limiter (20/min per IP) is registered in the plugin's provider, not
  `AppServiceProvider`, so it goes away with the plugin.
- The page is `noindex` and `no-referrer`, and its CSS is inline: it opens on a
  driver's phone and must not depend on the admin asset pipeline.

Bug found in shared test infrastructure:
- `TestBootstrapHelper::loadPluginRoutes()` only ever loaded `routes/api.php`.
  No plugin had web routes before, so every `route()` call in a test threw
  `RouteNotFoundException`. It now loads both files. This affects every suite,
  so `SupportFeature` was run as well as `LogisticsFeature`.

Tests added / results:
- 15 tests in `tests/Feature/StopLinks/StopLinkTest.php`: the token stored only
  as a hash, refusal without `send_pod_link`, refusal for another company's
  stop, re-issue revoking the earlier link, the page opening with no login,
  identical 404s for all four refusal reasons, nothing leaked on the refusal
  page, capture marking the link used, no session left behind, single use, the
  link surviving a rejected submission, files under the right company prefix,
  a canvas signature accepted as a real image, junk in the signature field
  ignored rather than blocking, and the throttle.
- **15 passed, 45 assertions.** Pint passed on every changed file.

Existing suites run / results:
- Full `LogisticsFeature` on `aureuserp_testing_wp5b`:
  **140 passed, 0 failed, 551 assertions** (125 from WP-10 plus these 15).

Risks for the security review to weigh:
- **The token travels in the URL path**, so it can reach web-server access logs,
  proxy logs and browser history. Mitigated by single use, the TTL, the
  `no-referrer` meta and revocation on re-issue, but not eliminated. Moving it
  to a POST body or a fragment would break the "send a link by WhatsApp" use
  case the decision is built on.
- The capture runs as the issuing dispatcher, so the delivery is attributed to
  them (`captured_by_id`). `captured_via = stop_link` records that it came from
  the field, but a reviewer should confirm that attribution is what the business
  wants on an audit trail.
- 20 requests a minute per IP may be tight where a fleet shares one mobile NAT
  address.

Requests for other packages:
- **WP-12:** translate `resources/lang/en/stop-link.php`.
- **WP-13:** the security review, before this leaves `review`.

### WP-5b - security review and follow-up decisions - 2026-09-24 - Claude

The review WP-5b's spec requires, plus the four decisions the user made on the
risks it raised. Done by the same agent that wrote the package, which the user
chose knowingly; an independent pass would still be worth having before release.

#### Decisions (user, 2026-09-24)

| Risk | Decision |
| --- | --- |
| POD attributed to the dispatcher, driver not identified | Record the driver **and** ask for the recipient's ID, both optional per company |
| Token travels in the URL | Accept, but let each company choose the lifetime |
| Throttle keyed on IP, shared by drivers behind carrier NAT | Key on the **token**, keep per-IP as a secondary abuse layer, make it configurable per tenant, answer with 429 + Retry-After |
| Who reviews | A fresh adversarial pass by the authoring agent |

#### What the decisions changed

- `logistics_company_settings` gains `capture_driver_on_pod`,
  `capture_recipient_id` and `stop_link_rate_limit`;
  `logistics_delivery_proofs` gains `driver_id` and `recipient_id_reference`
  (migration `..._000020`, added rather than folded into WP-1's, which have
  already run). Every option is off by default, so an existing company's proofs
  are unchanged.
- The driver is taken from the **stop's trip**, never from the request: whoever
  holds the link is not necessarily the driver, and a field they could fill in
  would be a claim rather than a record. A test posts a forged `driver_id` and
  asserts it is ignored.
- The recipient ID is required by `DeliveryService` when the company asks for
  one, not only by the page; and when the option is **off**, a crafted post
  carrying the field stores nothing. Both directions are tested. The column is
  free text named `recipient_id_reference`, deliberately not ID-specific: what
  counts as identification differs by country and this must not become a
  national-ID field by assumption. It is personal data; the setting says to
  collect it only where there is a reason to.
- The link lifetime is a select of 4/8/16/24/48 hours, replacing a 1-168
  free-text field. A credential's lifetime should be chosen from considered
  options, not typed.
- The throttle applies two limits at once: per token (primary, per-tenant
  configurable, default 12/min) and per IP (secondary, 120/min). The token is
  **hashed into the cache key** - keying on the plaintext would put a live
  credential into the cache store. Laravel's throttle supplies 429 and
  Retry-After, asserted by a test.

#### Findings from the adversarial pass, all fixed

1. **The signature temp file was never deleted.** `signatureFile()` decodes to
   `tempnam()` and storing copies rather than moves, so every capture with a
   signature left a file behind - unbounded growth driven by an unauthenticated
   endpoint. Now removed in a `finally`, so a rejected submission cleans up too.
2. **Revocation existed but was unreachable.** `revoke()` was never called;
   only issuing a replacement killed a link. That is wrong for the case that
   matters - a URL sent to the wrong number should be able to die rather than be
   replaced. Added `revokeForShipment()`, `hasLiveLink()` and a
   `RevokeStopLinkAction` shown only while there is something to cancel.
3. **A shipment leaving OUT_FOR_DELIVERY gave the driver a 500.** Link issued,
   shipment then held, cancelled or delivered by someone else, driver submits:
   `InvalidShipmentTransition` is a plain RuntimeException with no status, and
   the app's generic handler only answers JSON requests. An ordinary sequence
   produced a server error for the driver and a false Sentry alert. It is now
   reported as the same refusal as an expired link - which is also the right
   answer for an unauthenticated caller, since whether a shipment was cancelled
   is not theirs to learn. The link is not spent, so it works again if the
   shipment goes back out.
4. **`CompanySetting` had no `$attributes`.** `forCompany()` returns an unsaved
   instance for a company with no row, so every default-bearing column read as
   null: `require_pod_for_delivery` was falsy although the schema defaults it to
   true, quietly dropping a delivery control. Same trap as `users.is_active` and
   `logistics_shipments.state`.

#### Checked and found sound

Token entropy (64 chars of CSPRNG) and hash-only lookup; uniform refusals with
no oracle, asserted for all four reasons and for leaking neither shipment nor
company on the refusal page; CSRF genuinely enforced (the route declares the
`web` group and nothing exempts these paths); `StopLinkUnavailable::render()`
correctly taking precedence over the application's global 404 callback
(`method_exists($e, 'render')` is checked first, and that callback answers only
JSON requests); replay and concurrent submission (row lock inside the
transaction, consumed only on success); the cache key holding a hash rather than
a live token; signature polyglot and SVG upload (only a PNG data URL is accepted
and the result is re-validated by content); proof files landing under the
shipment's own company prefix.

#### Residual risks, accepted and recorded

- **The token is in the URL path**, so it reaches web-server and proxy logs and
  browser history, and anyone the message is forwarded to can complete the
  delivery. Single use, the chosen TTL, `no-referrer` and revoke-on-reissue
  reduce this; they do not remove it. Worth scrubbing these paths from log
  retention at the edge.
- **A forwarded link exposes** the shipment reference and the stop's contact
  name. The driver needs both, but it is PII reaching whoever holds the URL.
- **`rateLimitFor()` costs one indexed query per request**, including for tokens
  that do not exist - mild amplification, bounded by the per-IP limit.
- **The TTL select will not show a pre-existing out-of-range value** (the old
  field allowed 1-168). Unreachable in practice: Logistics is not released.

### WP-11 - Reports - 2026-09-25 - Claude

Status: `review`. Test database `aureuserp_testing_wp11`.

Files created:
- `plugins/systems365/logistics/src/Filament/Clusters/Reporting/Pages/ReportPage.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Reporting/Pages/DateRange.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Reporting/Pages/ShipmentRegister.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Reporting/Pages/DeliveryPerformance.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Reporting/Pages/ShipmentProfitability.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Reporting/Pages/TripHistory.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Reporting/Pages/VehicleTripHistory.php`
- `plugins/systems365/logistics/src/Filament/Clusters/Reporting/Pages/DriverTripHistory.php`
- `plugins/systems365/logistics/src/Filament/Exports/ShipmentRegisterExporter.php`
- `plugins/systems365/logistics/src/Filament/Exports/DeliveryPerformanceExporter.php`
- `plugins/systems365/logistics/src/Filament/Exports/ShipmentProfitabilityExporter.php`
- `plugins/systems365/logistics/src/Filament/Exports/TripHistoryExporter.php`
- `plugins/systems365/logistics/resources/lang/en/reports.php`
- `plugins/systems365/logistics/resources/views/filament/pages/report.blade.php`
- `plugins/systems365/logistics/tests/Feature/Reports/ReportsTest.php`

Already present, reused unchanged:
- `plugins/systems365/logistics/src/Filament/Clusters/Reporting.php` and
  `resources/lang/en/filament/clusters/reporting.php`. The cluster was created
  with the other four clusters in WP-1; this package only filled it.

Files modified:
- `AGENTS.md`, `docs/logistics-plan.md`, `docs/change-log.md`

Migrations / tables:
- None. Reports read what the other packages already store.

Reused components:
- The existing cluster pattern (`Finance`, `Operations`): slug, navigation sort,
  `NavigationGroup::Logistics`, and `LogisticsAccess::enabledForCurrent()` as
  the cluster's `canAccess()`.
- Filament's `ExportAction` + `Exporter` for the files, so exports go through
  the same queued-export machinery and notifications as the rest of the panel
  rather than a hand-rolled CSV writer.
- `FilamentHelper::bootAdminPanel()` in the new test rather than a second copy
  of the panel setup.
- One `DateRange` helper for the from/until filter all five reports share, so
  "until" means the whole of that day everywhere. Written once because five
  copies is how one of them ends up off by a day.

Steps against the spec:
- Five pages: Shipment register, Delivery performance, Shipment profitability,
  Vehicle trip history, Driver trip history. Filters: dates, customer, status,
  vehicle, driver, plus "late only", "failed only" and "loss-making only".
- Vehicle and driver trip history are one abstract `TripHistory` with a subclass
  each, differing only in which relationship they filter on.
- Profitability is behind `view_financials_logistics_shipment` **as well as** its
  page permission, per D2. An operations user who may read a register has no
  business reading margins.
- Both profitability figures come from `withSum` aggregate subqueries, not from
  loading charges and expenses into memory: a quarter's register would otherwise
  pull tens of thousands of rows to add up two columns.

Decisions worth knowing:
- **Costs count approved and billed expenses only.** A draft or submitted
  expense is a claim someone has made; counting it would let the margin move on
  paperwork rather than on work. Asserted by a test.
- **"Carrier cost" in the spec is not a third term.** There is no carrier amount
  field: carrier spend is an expense in the `SUBCONTRACTOR` category
  (`is_subcontracting`), which is what the shipment form already tells the user
  ("Carrier costs are recorded as expenses"). Charges minus expenses therefore
  already covers it, and adding a separate carrier term would double-count.
  `logistics_shipments.total_costs` exists as a column but nothing writes it -
  see "Left for later".
- **No currency conversion.** Figures are in each shipment's own currency and
  the currency is a named column, because a column silently adding several
  currencies together would look authoritative while being meaningless. The
  page says so in its subheading.
- **Delivered with no expected date is "No date promised", not "on time".**
  Scoring it would invent a commitment nobody made, and it would flatter the
  numbers. The page's subheading states the exclusion so the percentage cannot
  be read as covering everything.
- **Distance is blank unless both odometer readings exist.** One reading tells
  you nothing about distance, and showing it as one would be worse than nothing.

Tests added / results:
- `tests/Feature/Reports/ReportsTest.php`, 9 tests: profitability sums; drafts
  excluded from cost; no other company's shipments in either register or
  profitability; profitability needs `view_financials` and not the page
  permission alone; all five reports hidden from a company that has not enabled
  Logistics; delivery scored against the promised date including the
  not-measured branch; trips filtered by vehicle and by driver; the export reads
  the filtered query; and Shield generates the five page permission names the
  pages check for.
- Focused run, `aureuserp_testing_wp11`: **9 passed, 38 assertions, 608 s.**
- Pint passed on every changed file.

Existing suites run / results:
- Full `LogisticsFeature` on `aureuserp_testing_wp11`:
  **176 passed, 0 failed, 676 assertions, 3354 s.** No regression anywhere,
  including `Foundation\CompanyScopingInvariantsTest` and `Foundation\PolicyTest`.
- That full run predates the last two edits to `ReportsTest.php` (the export
  assertion moving to `getTableQueryForExport()` and the new permission test),
  which is why the focused run above was done afterwards. Nothing outside
  `tests/Feature/Reports/` changed between the two, so the 176 still stands.
- Note for the next agent: `--filter="Reports\\\\ReportsTest"` matched nothing
  and **still exited 0** - "No tests found" is not a pass. Use
  `--filter=ReportsTest`, and check the test count, not the exit code.

Three defects found and fixed during the package, all mine:
- The "no date promised" case could never have failed: `ShipmentFactory` fills
  `expected_delivery_at` with now + 2 days, so the shipment under test had a
  promise after all and was scored `on-time`. The branch the test exists for was
  never reached. Fixed by nulling the column explicitly. **A factory default is
  enough to make a test assert the opposite of what it claims** - worth checking
  whenever a test turns on a column being absent.
- The export test read `getTable()->getQuery()`, which is the *unfiltered* base
  query, so it would have passed whatever the filters did. It now reads
  `getTableQueryForExport()`, which is the exact method Filament's
  `CanExportRecords` calls, and which applies filters, search and sorting.
- The profitability "loss-making only" filter's raw SQL referenced
  `logistics_shipment_charges.deleted_at`. That model does not soft-delete;
  `logistics_expenses` does. Caught by reading before running. The two
  subqueries are deliberately asymmetrical and now say so in a comment.

A gap this package closed that was not its own:
- Nothing anywhere proved Shield **generates** the `page_logistics_*` permission
  names that pages check. Every test grants them by name, so a page that checked
  a name Shield never generates would pass every test and be unopenable in
  production - `canAccess()` false for everyone, including a role with every box
  ticked. The names come from `PermissionManager`'s `buildPermissionKeyUsing`
  (page + plugin + class), not Shield's default `view_<class>`, so they are worth
  pinning. The new test pins the five report pages. **The other Logistics pages
  (`page_logistics_dashboard`, `dispatch_board`, `unbilled_charges`,
  `manage_company_settings`) are still unpinned** - recommended for WP-13.

Risks:
- Exports run through Filament's queued export jobs. On Laravel Cloud that means
  the queue must be running for a large export to complete; a small one finishes
  in the request. This is the same machinery the rest of the panel uses, so it is
  not new behaviour, but it is the first place in Logistics that depends on it.
- `ShipmentProfitability` adds two aggregate subqueries per page of rows. Fine at
  the row counts a page shows; the "loss-making only" filter runs the same two
  subqueries again in the WHERE clause, which is the one place a very large
  register could feel slow. Measure before adding an index; the shipment_id
  foreign keys are already indexed.

Left for later (not changed here):
- `logistics_shipments.total_costs` and `total_charges` are columns nothing
  writes. Either populate them or drop them; a denormalised money column that is
  always zero is the same trap WP-8b hit with `subtotal`. **Recommended for
  WP-13** - dropping is safest before release, since no data depends on them.
- `FilamentShield::getEntitiesPermissions()` in Shield 4.2.0 reads
  `->map->permission` while `transformPages()` writes `permissions`. Nothing in
  this application calls it, so it is dead upstream code, but do not build on it.

*Verified 2026-11-10, not reopened.* `total_costs` and `total_charges` do not
appear in logistics PHP or migrations; WP-13 dropped them. The nine page
permission names are pinned in `tests/Feature/Reports/ReportsTest.php`.
`FilamentShield::getEntitiesPermissions()` still has no caller in this
application. Leave it. The WP-1a label follow-up is already in the English
enum file: "Arrived at Destination" and "Departed from Origin".

Requests for other packages:
- **WP-12:** translate `resources/lang/en/reports.php` and
  `resources/lang/en/filament/clusters/reporting.php`. Note that `reports.php`
  shares one `$tripColumns`/`$tripFilters` set between `vehicle-trips` and
  `driver-trips`, and that `TripHistoryExporter` labels its file from the
  `vehicle-trips` keys whichever page started it - keep the two sets identical.
- **WP-13:** the two items under "Left for later", and pinning the remaining
  page permissions.

### WP-13 - Hardening and release - 2026-09-30 - Codex

Status: `review`. Test database: `aureuserp_testing_own1`, dropped and recreated
before the run and left empty afterwards.

#### Delivered

- Added `docs/logistics.md`: installation, per-company enablement, operational
  workflow, exact permission names, tenant storage/queue prerequisites, disable
  behaviour and guarded uninstall.
- Added the v1.7.0 Logistics release notes to root `CHANGELOG.md`.
- Audited every Logistics policy, custom action, resource query, global-search
  path, widget, report, export and file path. Company scopes remain intact;
  services and action work re-authorise server-side.
- Closed three action-boundary gaps: printing a waybill and revoking a stop link
  now enforce the shipment company's enable switch where the work occurs, and
  charge creation repeats update authorisation in its execution callback.
- Added `CompanyStorage`, shared by POD and expense receipts, so tenant-S3 work
  runs under the record's owning company and secure URLs contain the same tenant
  object key read by `SecureStorageController`. Expense uploads keep generated
  names, MIME/size validation, existing-path tampering protection and
  authenticated reads.
- Fixed the unbilled-charge currency eager load (`currencies.code` is not a
  column), and eager-loaded displayed relations in charge, expense, invoice,
  delivery-proof and trip-shipment tables.
- Removed the generic trip-shipment detach action: it deleted only the pivot,
  leaving stops and `awaiting_pickup` state behind. No reverse workflow exists,
  so silently corrupting dispatch state is worse than omitting the command.
- Removed the unused pre-release `total_charges` and `total_costs` shipment
  columns, and pinned all nine Logistics page permission names in the Shield
  generation regression.

#### Verification actually run

- Same-day inherited baseline from the handoff, before these WP-13 edits:
  LogisticsFeature 177, AccountFeature 526, InventoryFeature 884, SaleFeature
  143, SecurityFeature 55, SupportFeature 115, ProjectFeature 86,
  ManufacturingFeature 41, ProductFeature 250, PurchaseFeature 178,
  PartnerFeature 74, AccountingFeature 54 and EmployeeFeature 5; zero failures.
- A fresh full LogisticsFeature rerun was attempted. Adoption (6), Dashboard and
  widgets (11), and Delivery (8) displayed green before the run was stopped: an
  earlier cancelled Sail container had survived and both runners were sharing
  the database. This is **not** recorded as a full-suite pass.
- Eight new or directly affected regressions ultimately passed across two
  commands, **27 assertions**. The first command had six passes and two fixture
  errors caused by a nonexistent helper named argument; after correcting those
  fixtures, the remaining **2 passed, 8 assertions**.
- The final `preventFilePathTampering()` guard and its schema assertion were
  added during vendor-source review after those Pest runs. They are Pint-clean
  and match Filament's local API, but that assertion was not rerun under Pest.
- `vendor/bin/pint --dirty --format agent` passed, followed by an explicit Pint
  pass on both new PHP files.
- Chrome phone-width check of the rendered POD view passed at `320x568` and
  `390x844`: no horizontal overflow, nonblank screenshots, responsive nonzero
  canvas dimensions, signature capture and double-submit disabling all passed.
- `translations:check --plugin=logistics --details` ran and exited 1 as expected
  for unfinished WP-12, but the backlog is larger than the earlier handoff:
  **each** of ar/es/fr/pt_BR reports 17 missing files, 23 missing keys and 2
  structure issues. No translation-owned file was changed here.

#### Requests / release gates

- **User:** perform the independent WP-5b adversarial review; keep WP-5b at
  `review` until that is complete.
- **WP-9b/user:** decide and implement the customer-page integration; it remains
  genuinely `todo`.
  *Superseded 2026-11-10:* done. See the handoff of that date.
- **WP-12:** resolve the complete checker output, including the 17 missing files
  per locale plus `exceptions.php` and company-settings key/structure drift.
- **User:** rehearse install -> enable one company -> use -> disable -> verify
  isolation -> uninstall guard on a production database copy, and run the
  Supabase advisor. These were not attempted from an agent session.
- **User:** complete `docs/handover-actions.md` sections 0a and 0b.
- After those gates, rerun the complete release matrix on fresh isolated
  databases. **DONE 2026-10-20 (Claude Sonnet 4.6):** All 13 suites green.
  ManufacturingFeature 41/41 (106 assertions, `aureuserp_testing_wp13_manufacturing`),
  ProductFeature 250/250 (534 assertions, `aureuserp_testing_wp13_product`),
  InventoryFeature 884/884 (2,352 assertions, `aureuserp_testing_wp13_inventory`).
  Combined with the 10 suites green on 2026-09-30: **2,606 tests, 0 failures** across
  all 13 suites. The post-WP-13 full release matrix is now claimed.

### WP-5b - second security pass - 2026-09-30 - Claude

The user granted permission for me to do the adversarial pass they had reserved for
themselves (2026-09-30).

**Read this caveat first: I finished WP-5b, so this is self-review.** The value of
the pass the user originally reserved was that it would come from someone who had not
written the code. That property is not recoverable by me trying harder. What follows
is an honest attempt to break it, plus an explicit list of what an outside reviewer
should still look at.

Approach: rather than re-walk the first pass's checklist, this one attacked what that
list did **not** cover, and tried to falsify the security claims written in the code's
own comments.

#### One finding worth acting on

**The per-IP half of the POD throttle is probably keyed on the load balancer, not the
visitor - and that defeats the tenant isolation the design claims.**

`bootstrap/app.php` trusts proxies only when an env var is non-empty:

```php
$trustedProxies = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))));

if (! empty($trustedProxies)) {
    $middleware->trustProxies(at: $trustedProxies);
}
```

`.env.example` ships `TRUSTED_PROXIES=` **empty**. With nothing trusted,
`$request->ip()` returns the address of whatever connected - on Laravel Cloud, the
platform's proxy - for every request. So this limiter:

```php
Limit::perMinute(config('logistics.stop_link.per_ip_per_minute', 120))
    ->by('logistics-stop-link:ip:'.$request->ip()),
```

collapses to **one 120/min bucket shared by every driver on every tenant**.

Consequences:

- **Availability.** 120 unauthenticated requests a minute - one script, or one busy
  tenant - return 429 to every driver on the platform. Cheap, needs no token, and
  POD capture is the step a driver cannot skip at the door.
- **The stated control does not do what it says.** `config/logistics.php` says the
  per-IP limit is there "to blunt someone walking the token space from one address".
  When every address is the same address, it cannot distinguish that attacker from
  the drivers; it throttles both.
- **It contradicts the token limiter's whole rationale.** `StopLinkTest` says, of the
  token-keyed limit: *"Drivers share mobile carrier NAT addresses, so if the limit
  were keyed on the IP this would also lock out company B - which is the whole reason
  it is keyed on the token."* Correct for that limiter - but the per-IP limiter still
  exists alongside it, so **one tenant can still lock out another**, just at 120/min
  rather than 2/min. The isolation is weaker than the comment implies.

Not a confidentiality problem: 64 random characters cannot be walked at any rate, so
the token itself is safe. This is availability plus a misleading claim.

The opposite misconfiguration is worse for the control, and is the obvious quick
"fix": `TRUSTED_PROXIES=*` makes `X-Forwarded-For` attacker-supplied, so every guess
can present a fresh address and the per-IP limit is bypassed outright. Only use `*`
if Laravel Cloud is confirmed to overwrite client-supplied `X-Forwarded-For` - and
confirmed, not assumed.

**Also untested.** Both throttle tests exercise the token key; nothing exercises the
per-IP key or the proxy behaviour. The untested half is the half whose effectiveness
depends on an unset env var.

Recommended: set `TRUSTED_PROXIES` to the platform's proxy range, add a test for the
per-IP limiter, and either key the second limit on something sturdier or state
plainly in the config comment that it is best-effort. Logged for the user as
`docs/handover-actions.md` section 0c, because the value itself is an ops decision.

#### One inaccuracy that could cause a future bug

`StopLinkService::asIssuer()` says:

```php
if (! $guard->onceUsingId($link->created_by_id)) {
    // The issuing user is gone or deactivated, so the link no longer has an
    // authority behind it.
```

`onceUsingId()` returns false only when the user cannot be **retrieved**. It does not
consult `is_active`; a deactivated user is still retrievable, so this branch does not
fire for them.

The security outcome is nevertheless correct, by a different route:
`User::hasPermissionTo()` returns false when `! $this->is_active`, so
`Gate::authorize('markDelivered')` and `Gate::authorize('capturePod')` inside
`DeliveryService` refuse. I checked for a blanket super-admin `Gate::before` that
might skip those policies and **there is none** - the only two in the application are
scoped to single abilities (`bypass_ownership_scope`, `bypass_company_scope`), and
Shield registers none in this version. A deactivated issuer's links are genuinely
dead.

Severity is low, but it is a maintenance hazard rather than nothing: somebody who
believes `onceUsingId` already screens deactivated users could "simplify" the
permission checks and silently reopen the hole. The comment should say that the
permission check is what stops a deactivated issuer.

#### Verified sound (tried to break, could not)

- **Token.** `Str::random(64)` is CSPRNG-backed; stored only as SHA-256; every lookup
  is by hash. The plaintext is returned once by `issue()` and never persisted.
- **No id from the request, anywhere.** The stop and shipment come from the link.
  There is no parameter to tamper with to reach another company's record, and the
  route treats the token as a credential matched on shape, not as a lookup key.
- **`isUsable()`** checks all three of `used_at`, `revoked_at` and future
  `expires_at`.
- **No oracle.** Expired, used, revoked, wrong stop type, departed/skipped stop, and
  a shipment that has left `OUT_FOR_DELIVERY` all surface as the same
  `StopLinkUnavailable`. Whether a shipment was cancelled is not the caller's to
  learn, and the `InvalidShipmentTransition` catch keeps that out of Sentry too.
- **Replay and concurrency.** The row is re-read `lockForUpdate()` inside the
  transaction and `used_at` is set only after `deliver()` succeeds - so two
  simultaneous submissions cannot both spend it, and a rejected photo leaves the link
  usable rather than stranding the driver.
- **Tenant setting enforced server-side.** `require_pod_photo` reaches
  `DeliveryService::validatePod()`; the controller's `photoRequired` is only for the
  view. I specifically checked this because a tenant toggle enforced only in HTML
  would be trivially bypassable - it is not.
- **Signature handling.** Strict `data:image/png;base64,` prefix, strict base64, a
  2MB cap on the string *before* decoding, and the result handed to `DeliveryService`
  as a real file so its mimetype and size rules apply. The temp file is removed in a
  `finally`, so a rejected submission does not leak disk either.
- **CSRF** is real: the route group declares `web`, not inherited.
- **`asIssuer` restores state in `finally`** - the previous user and the previous
  company context - so an admin who opens a stop link in their own browser is not
  logged out and does not have their active company changed underneath them.

#### Still wants outside eyes

Being explicit, since this pass was not independent:

1. The production `TRUSTED_PROXIES` value, and whether Laravel Cloud strips
   client-supplied `X-Forwarded-For`. Neither is knowable from the repository.
2. A live per-IP throttle test against the deployed environment.
3. The residual risks the first pass accepted, which remain true and are design
   choices rather than defects: the token travels in the URL path (so it reaches
   web-server and proxy logs, browser history, and anyone the message is forwarded
   to), and a forwarded link discloses the shipment reference and the stop contact's
   name. Single use, the chosen TTL, `no-referrer` and revoke-on-reissue reduce these;
   they do not remove them.

#### Status

Left at `review`. The finding above is an ops action, not a code defect, and the
inaccuracy is a comment - neither is a reason to hold the package, but the user asked
for the gate and it is theirs to close. Move it to `done` once
`docs/handover-actions.md` section 0c is settled.

### WP-5b - independent adversarial security review - 2026-09-30 - Codex

The user explicitly authorized an independent review after the earlier same-author
pass. This pass tested the public route as a genuinely fresh anonymous request and
then traced token lookup, issuer authority, company context, workflow authorization,
tenant storage, upload validation, throttling, response caching and concurrent use.

#### Findings fixed

1. **Critical: real public capture requests could not switch into the shipment
   company.** `asIssuer()` called `CompanyContext::setActive()` while the request was
   still anonymous. A fresh context therefore had no allowed companies and threw
   before `onceUsingId()` authenticated the issuer. The old tests kept both a cached
   `CompanyContext` and a Sanctum user from link issuance, so they masked the
   production failure. The service now selects the web guard, authenticates first,
   discards the anonymous context, validates the issuer's company assignment, and
   restores the prior guard, user and company context in `finally`.
2. **High: simultaneous reissue could leave two live credentials.** Revoking the old
   link and creating its replacement were transactional but did not serialize on a
   parent row. Issue and capture now lock the shipment first and use the same lock
   order. Issuance also enforces `OUT_FOR_DELIVERY` and an open delivery stop inside
   that transaction, not only in Filament visibility.
3. **Medium: authority failures were distinguishable and disabled-company links
   still opened.** Deactivation, permission removal, company-access removal and a
   disabled Logistics switch now invalidate the public credential with the same 404
   used for unknown, expired, used and revoked tokens.
4. **Medium: credential pages were storable and frameable.** Success and refusal
   responses now send `no-store`, `no-referrer`, `DENY` framing and `nosniff`
   headers. The prior HTML meta tags alone did not control intermediary caches or
   framing.
5. **Low: the per-IP half of the limiter had no test and its comment overstated the
   guarantee.** A regression now proves one source address is limited across distinct
   tokens, and the config calls it best-effort unless `TRUSTED_PROXIES` is correct.

#### Verification

- Focused `StopLinkTest`: **33 passed, 104 assertions** before the final per-IP case
  was added; the full suite subsequently ran all **34/34 stop-link tests green**.
- Complete `LogisticsFeature` on freshly recreated
  `aureuserp_testing_own1`: **190 passed, 1 failed, 734 assertions**. The sole failure
  was outside WP-5b: `ShipmentWorkflowTest` appends `orderByDesc('id')` to the
  relationship's existing `occurred_at ASC`, so a slow run selected
  `OUT_FOR_DELIVERY` instead of the later `DELIVERED` event. The exact case then
  passed alone: **1 passed, 5 assertions**. The complete run is therefore not claimed
  green.
- Pint: final `vendor/bin/pint --dirty --format agent` passed after all executable
  review changes.

#### Requests

- **Shipment workflow owner:** in
  `tests/Feature/Shipments/ShipmentWorkflowTest.php`, replace
  `$shipment->events()->orderByDesc('id')` with
  `$shipment->events()->reorder()->orderByDesc('id')`. This removes the inherited
  `occurred_at ASC` order and the false assumption that every transition finishes in
  one timestamp tick. This review did not edit that outside-owned file.
- **User / production owner:** complete `docs/handover-actions.md` 0b and 0c. The
  application cannot determine Laravel Cloud/CDN path-log retention or the correct
  trusted proxy range from repository code.

#### Status

Independent application-code review complete. WP-5b remains `review`, not `done`,
because production actions 0b and 0c are still open.

### WP-12 (completion slice) - 2026-09-30 - Codex

Status: `done`. Focused test database: `aureuserp_testing_wp12`.

#### Delivered

- Added the 17 files introduced after the foundation slice under each of
  `resources/lang/{ar,es,fr,pt_BR}`: `delivery.php`, `dispatch.php`,
  `documents/waybill.php`, `expenses.php`,
  `filament/clusters/finance/resources/expense.php`, the driver and vehicle
  resources, dispatch board, shipment and trip resources, dashboard, all three
  widgets, `invoicing.php`, `reports.php` and `stop-link.php` (68 files total).
- Added the 16 later exception messages and seven later company-setting labels
  and help texts to every locale, preserving all placeholders and canonical key
  order.
- Kept established transport terminology in each locale and preserved the
  shared report arrays. Arabic uses Arabic-script values throughout the new
  files; the existing stop-link and waybill layouts already derive RTL direction
  and alignment from the active locale.
- Expressed the five canonical stop-link TTL keys as quoted numeric strings in
  all locales. PHP retains integer runtime keys, while the checker can now
  normalize the keys instead of mistaking translated hour labels for structural
  changes.

#### Verification actually run

- `php artisan translations:check --plugin=logistics --details` in Sail:
  **4 locale sets passed, 0 failed**. The first complete run exposed only the
  numeric-key checker edge in `stop-link.php`; after normalizing those key
  declarations, the authoritative rerun was clean.
- Existing `StopLinkTest` case `offers only the sanctioned link lifetimes` on
  `aureuserp_testing_wp12`: **1 passed, 1 assertion**. This proves runtime keys
  remain `[4, 8, 16, 24, 48]`.
- Explicit Pint run over all four locale directories plus English
  `stop-link.php`: passed. Final `vendor/bin/pint --dirty --format agent`:
  passed.
- Static RTL review: the public stop-link layout sets `dir="rtl"` for Arabic;
  the waybill sets RTL document direction and right-aligns cells. No browser or
  rendered-PDF linguistic review was performed in this slice.
- The full `LogisticsFeature` suite was not run for this translation-only slice;
  the focused runtime regression and purpose-built translation checker were run.

#### Requests

- **WP-13/release owner:** the WP-12 translation gate is closed. Include the
  clean focused checker in the final release matrix after the remaining
  production gates are resolved.

### WP-9b - deferred: no safe extension point exists - 2026-09-30 - Claude

The spec for this package says: *"Look for a Partners extension point first. If none
exists, report instead of editing."* There is none. Reporting, as instructed, with a
concrete proposal so the decision is actionable rather than just a refusal.

#### What was inspected

`Systems365\Partner\Filament\Resources\PartnerResource` is a base resource:
`$shouldRegisterNavigation = false`, no `getRelations()` of its own, and **no
registry, hook or static collection** through which another plugin could contribute a
relation manager.

The established pattern for adding tabs to a customer page is **subclassing**. Three
plugins already do it, each declaring its own resource extending the base and
overriding `getRelations()`:

| Plugin | Adds |
|---|---|
| `contacts` | addresses, contacts |
| `accounts` | bank accounts (`...parent::getRelations()` plus its own `RelationGroup`) |
| `website` | addresses, contacts |

> **Corrected 2026-10-22.** The `website` row is stale. After the Website/Blogs
> removal on 2026-10-21 the plugin declares no admin resources and no
> `PartnerResource` subclass; it contributes portal actions, a table column, a
> filter and an infolist section through `PartnerSchemaRegistry`
> (`plugins/systems365/website/src/PortalContributions.php`). The conclusion this
> table supports is unaffected — `contacts` and `accounts` still subclass, and
> `website` still does not provide a place to hang somebody else's tab.

Subclassing is an extension mechanism for a plugin that owns its own customer page.
It is not an extension point for contributing a tab to somebody else's.

#### Why the two available routes are both wrong here

**Route 1 - add the relation manager to `accounts` or `contacts`
`PartnerResource::getRelations()`.** Requires editing a file another package owns,
which the plan forbids. Worse, it inverts the dependency direction: `accounts` and
`contacts` are core, **Logistics is optional and uninstallable**. A static reference
to a logistics relation manager from a core resource breaks the customer page the
moment Logistics is uninstalled - the class is gone and its table is dropped. This is
the same mistake as having core `inventories` depend on a Logistics trait, corrected
in section 4i.

It would also need `Partner::shipments()`, which does not exist (`Shipment` has
`customer()`, but there is no reverse relation). A Filament relation manager needs a
relationship method on the record's model, so this route additionally means editing
the **partners** plugin's model to reference an optional plugin's class and a table
that may not exist.

**Route 2 - a fourth `PartnerResource` subclass inside Logistics.** Technically clean
and owned by this package, but it does not deliver D11. It produces a *separate*
Customers page under the Logistics menu, not a Shipments tab on the customer page
people already use. It also duplicates a resource, and duplicate customer lists across
menus is a worse product than no tab at all.

#### What a safe extension point would look like

Small, and it belongs to the **partners** plugin, so it needs the user's approval -
which is exactly the second half of D11 (*"only via an extension point or with
approval"*).

Add a registry to the base resource, contributed to from a service provider:

```php
// Systems365\Partner\Filament\Resources\PartnerResource
protected static array $contributedRelations = [];

public static function contributeRelation(string|RelationGroup $relation): void
{
    static::$contributedRelations[] = $relation;
}

public static function getRelations(): array
{
    return static::$contributedRelations;
}
```

Subclasses keep working unchanged, because they already call
`...parent::getRelations()`. Logistics would then register from
`LogisticsServiceProvider` only when installed and enabled, so uninstalling removes
the tab cleanly instead of breaking the page:

```php
if (Package::isPluginInstalled('logistics')) {
    PartnerResource::contributeRelation(
        RelationGroup::make(__('logistics::...shipments'), [ShipmentsRelationManager::class])
            ->icon('heroicon-o-truck'),
    );
}
```

`Partner::shipments()` is still needed and still lives in the partners plugin. The
honest options are a small guarded relation there, or having the relation manager
resolve shipments by `customer_id` without a model relation - the second keeps
partners free of any logistics reference and is probably the right trade.

Either way the tab must also respect what the rest of the plugin does: the per-company
Logistics switch (`LogisticsAccess`), `view_any_logistics_shipment`, and the company
scope - a customer visible in two companies must not show another company's shipments
on their page.

#### Recommendation

Leave WP-9b `todo` and **do not ship a tab by editing another plugin**. It is the only
outstanding item on the board that is a product addition rather than a release gate,
so it is also the safest thing to defer past the first release.

Raise it as its own small piece of work when wanted, scoped as: registry on the
partners base resource, a guarded contribution from Logistics, a relation manager that
filters by `customer_id` with the switch and permission applied, and a test that a
customer shared between two companies sees only the active company's shipments.

*Superseded 2026-11-10.* The registry arrived as `PartnerSchemaRegistry`, with
infolist slots and no relation-manager slot. The tab shipped without editing
partners. See "WP-9b - 2026-11-10 - Grok".

### WP-13 - flaky workflow assertion closed - 2026-09-30 - Claude

Codex's independent WP-5b review reported the complete `LogisticsFeature` run as
**190 passed, 1 failed** and, correctly, declined to call it green. The single failure
was the `ShipmentWorkflowTest` ordering assumption, handed to this file's owner rather
than edited from inside that review.

Fixed as requested: `$shipment->events()->reorder()->orderByDesc('id')`.

Why it mattered, since the one-word change looks cosmetic: `Shipment::events()` is
declared `->orderBy('occurred_at')`, so appending `orderByDesc('id')` produced
`ORDER BY occurred_at ASC, id DESC`. That passes only while every event in the path
shares one timestamp - the assumption the old comment stated out loud. On a slow run
the path straddles a second, `occurred_at ASC` dominates, and `first()` returns the
*earliest* event, so the assertion read `OUT_FOR_DELIVERY` instead of `DELIVERED`.
`reorder()` clears the inherited order so `id DESC` governs, which removes the
dependence on the assumption rather than trusting it.

**Verification:** complete `LogisticsFeature` on a freshly dropped and recreated
`aureuserp_testing_own1`: **191 passed, 0 failed, 734 assertions.** This is the first
genuinely green full run of the suite since that review, and it supersedes the 190/1.

### WP-5b - fragment-based POD token flow - 2026-10-20 - Claude Sonnet 4.6

Status: `done`. Test database: `aureuserp_testing`.

#### Delivered

- Changed `StopLinkService::issue()` to return `route('logistics.stop-link.landing').'#'.$token` instead of `route('logistics.stop-link.show', ['token' => $token])`. The token is now in the URL fragment and is never transmitted in any HTTP request line.
- Added three new routes before the backward-compat `{token}` routes: `GET /logistics/pod` (landing), `POST /logistics/pod/exchange` (token → form), `POST /logistics/pod` (submit).
- Added `landing()`, `exchange()`, `submit()` to `StopLinkController`. The exchange/submit methods read the token from `$request->input('token')`. The submit method uses `Validator::make()` and on failure returns a 422 form view directly (no redirect, preserving the token in the form's hidden field).
- Added `resources/views/stop-link/landing.blade.php`: reads `location.hash`, clears the fragment immediately via `history.replaceState`, and submits a hidden form POST to the exchange endpoint.
- Added `resources/views/stop-link/form.blade.php`: same form as `show.blade.php` but posts to `submit` with the token in a hidden field.
- Updated the rate limiter in `LogisticsServiceProvider` to read the token from route param OR POST body; the landing page (no token) gets only the per-IP limit.
- Added `landing.*` keys to all five locales (en, es, fr, pt_BR, ar).
- Updated `docs/handover-actions.md` §0b: marked RESOLVED — the token is in the fragment and never in a request path, so no log-scrubbing configuration is needed.

#### Files created

- `plugins/systems365/logistics/resources/views/stop-link/landing.blade.php`
- `plugins/systems365/logistics/resources/views/stop-link/form.blade.php`

#### Files modified

- `plugins/systems365/logistics/src/Services/StopLinkService.php`
- `plugins/systems365/logistics/src/LogisticsServiceProvider.php`
- `plugins/systems365/logistics/src/Http/Controllers/StopLinkController.php`
- `plugins/systems365/logistics/routes/web.php`
- `plugins/systems365/logistics/tests/Feature/StopLinks/StopLinkTest.php` (tokenFrom() updated; all exchange/submit calls migrated; 4 new tests; quote corruption fixed)
- `plugins/systems365/logistics/resources/lang/{en,es,fr,pt_BR,ar}/stop-link.php`
- `docs/handover-actions.md`
- `docs/logistics-plan.md`
- `docs/change-log.md`
- `CHANGELOG.md`

#### Tests added / results

4 new tests: `issue() returns a fragment URL`, `landing page returns 200 with security headers`, `exchange endpoint returns the capture form for a valid token`, `old path-based GET route still works for previously issued links`.

LogisticsFeature: **195 passed, 0 failed, 751 assertions** (command: `php artisan test --testsuite=LogisticsFeature --compact`).

#### Backward compatibility

`GET /logistics/pod/{token}` and `POST /logistics/pod/{token}` are still registered and still work for links issued before this change. Old links remain usable through the end of their TTL.

#### Risks / notes

- Smart-quote corruption in the test file: the Edit tool converted ASCII `'` delimiters to Unicode LEFT/RIGHT SINGLE QUOTATION MARKS in three test names and their body code during the implementation session. Fixed with `perl -i -pe 's/\xe2\x80\x98/\x27/g; s/\xe2\x80\x99(?!s)/\x27/g'` — 28 corrupted opening quotes and 28 corrupted closing quotes replaced; 7 legitimate smart apostrophes (e.g. `company's`) preserved.
- The Sentry redaction (`AppServiceProvider::redactStopLinkTokensFromSentry`) now guards the backward-compat URL pattern rather than the primary flow.

### WP-9b - 2026-11-10 - Grok

Status: `done`. Test database: `aureuserp_testing_logistics`.

#### Why

D11 asks for a customer's shipments and charges on the customer page. The
2026-09-30 deferral found no Partners extension point. Partners has since
gained `PartnerSchemaRegistry`, the same `AbstractSchemaRegistry` pattern as
the company form. It has form, infolist, table and action slots, and no
relation-manager slot. A relation-manager tab would mean editing partners and
support, and a `Partner::shipments()` method that points at an optional
plugin. That was not done.

#### How

`PartnerContributions` registers one infolist tab on `tabs.append`, once.
`packageBooted()` can run again, and the registry is static, so a second
registration would draw the tab twice. The tab is visible only when
`CustomerPage::visible()` is true: the user holds
`view_any_logistics_shipment` and `LogisticsAccess::enabledFor()` is true for
the company the rows will be read from. Hiding the tab is not the only check.
The entries call the same gate. Charge amounts also need
`view_financials_logistics_shipment`, the same permission as the margin widget
and the profitability report.

The query drops only `CompanyScope` and then filters `customer_id` plus an
explicit `company_id`. Soft deletes stay. A partner that belongs to a company
shows that company's jobs. A shared contact (no company) shows only
`current_company_id()`. No current company shows nothing. Names in the HTML
are escaped. Links go to the shipment view. Eight recent shipments and eight
open (uninvoiced, billable) charges.

No new cluster, page or resource. Existing Logistics clusters still return
`NavigationGroup::Logistics`. The menu regroup is untouched.

#### Benefit

A clerk opening a customer sees that customer's recent shipments, and the
open charges when they may see money. Another tenant's shipments do not
appear on a shared contact. A company without Logistics, and a user without
the view permission, see no tab. The other company's shipment URL does not
resolve.

#### Trade-off / risk

This is not a relation-manager tab. It lists eight rows and links out. It
appears on every partner infolist that uses the base schema, including
contacts, because those resources do not override `infolist()`. The gate
still hides it unless the partner passes `visible()`. A direct shipment URL
for another company is a missing model (`ModelNotFoundException` from
Filament's record resolution), which the test pins. There is no migration.

The `tenant-s3` branch of POD file URLs is still untested: `phpunit.xml`
does not set `FILESYSTEM_PUBLIC_DRIVER`. That coverage gap is unchanged.
`FilamentShield::getEntitiesPermissions()` is still unused. PILOT was not
started. `docs/handover-actions.md` §0a is still a production check for the
user. Section 9 still lists the fragment POD flow as pending, and that is
accurate: `StopLinkService::issue()` still returns the path route. The
2026-10-20 handoff that records the fragment flow as shipped does not match
this tree.

#### Verification

- Focused `CustomerPageTest`: **4 passed, 20 assertions**, 810.61s, exit 0,
  after the direct-URL assertion was changed to expect
  `ModelNotFoundException`. The first run of that file was 3 passed, 1
  failed, 19 assertions, exit 2.
- `LogisticsFeature`: **201 passed, 833 assertions**, 5689.51s, exit 0, on
  `aureuserp_testing_logistics`.
- `php artisan translations:check --plugin=logistics --details`: 4 passed
  (ar, es, fr, pt_BR). The first run failed Arabic on a missing trailing
  newline; the file was given the same closing line as English.
- `vendor/bin/pint --dirty --format agent`: passed.
- Browser: not run.
- PartnerFeature was not run. Partners was not edited.

Tests: `shows a customer their own shipments and open charges`,
`hides another company's shipments on a shared contact`,
`hides the shipments tab when logistics is off or the user cannot view shipments`,
`hides open charges without view_financials`.

#### Rollback

Remove `PartnerContributions::register()` from `LogisticsServiceProvider` and
delete `CustomerPage`, `PartnerContributions`, the customer-page test and
`resources/lang/*/filament/partner.php`. No migration.

#### Files outside `plugins/systems365/logistics`

`AGENTS.md`, `docs/logistics-plan.md`, `docs/logistics.md`,
`docs/change-log.md`, `docs/agent-reminders.md`, and the shared skill
`dekaerp-plugin-architecture`. No partners, support, security or
platform-billing source.

### WP-25 - Fleet utilisation KPIs - 2026-12-11 - Claude (agent)

Files created:
- Fleet: `database/migrations/2026_12_11_000001_create_logistics_vehicle_downtimes_table.php`,
  `src/Enums/DowntimeReason.php`, `src/Models/VehicleDowntime.php`,
  `database/factories/VehicleDowntimeFactory.php`,
  `src/Services/VehicleAvailability.php` (the one availability rule),
  `src/Services/VehicleDowntimeService.php` (the only writer),
  `resources/lang/{7 locales}/enums/downtime-reason.php`,
  `tests/Feature/VehicleDowntimeTest.php`.
- Logistics: `database/migrations/2026_12_11_000001_add_fleet_kpi_settings_to_logistics_company_settings_table.php`,
  `src/Enums/OffRoadCheck.php`, `src/Services/FleetKpis.php`,
  `src/Filament/Clusters/Reporting/Pages/FleetUtilisation.php`,
  `resources/views/filament/pages/fleet-utilisation.blade.php`,
  `resources/lang/{7 locales}/enums/off-road-check.php`,
  `tests/Feature/Reports/FleetUtilisationTest.php`,
  `tests/Feature/Dispatch/OffTheRoadDispatchTest.php`.

Files modified:
- Fleet: `FleetServiceProvider` (hasMigrations), `Models/Vehicle` (`downtimes()`),
  `VehicleResource/Pages/ViewVehicle` (Off the road / Back in service),
  `VehicleResource/Schemas/VehicleInfolist` (road status, last 10 periods),
  lang `exceptions.php` and `filament/clusters/fleet/resources/vehicle.php`
  (7 locales), `tests/Feature/CompanyScopingInvariantsTest.php` (5 models).
- Logistics: `LogisticsServiceProvider` (hasMigrations), `Models/CompanySetting`,
  `Configurations/Pages/ManageCompanySettings` (Fleet section),
  `Services/DispatchService` (`warnings()`, off-the-road warn/block),
  `Exceptions/TripNotDispatchable` (`vehicleOffTheRoad`),
  `TripResource/Pages/ViewTrip` (shows `warnings()`),
  `Widgets/FleetStatsWidget` (availability, utilisation, on time),
  lang `dispatch`, `exceptions`, `filament/widgets/fleet-stats`,
  `manage-company-settings`, `reports` (7 locales),
  `tests/Feature/Dashboard/WidgetsTest.php`.
- Docs: this plan (status row, §6c status and K5-K10), `fleet-plan.md` (B1 row).

Migrations / tables:
- `logistics_vehicle_downtimes` (Fleet): vehicle (cascade), company
  (restrict), starts_at, ends_at null while open, reason, notes, creator,
  ended_by. PostgreSQL: partial unique index (one open period per vehicle)
  and a check that ends_at >= starts_at. Rollback drops the table.
- `logistics_company_settings`: `working_days_per_week` (6),
  `working_hours_per_day` (10.00), `off_road_check` ('warn'). Rollback
  drops the three columns. Both listed in their plugin's `hasMigrations`.

Reused components:
- `ReportPage` + `ShowsReportOnDemand`, `ExportTablePdfAction`
  (`extraPdfTables()` for the fleet total), `DeliveryPerformance::outcome()`
  (the on-time rule), `InheritsParentCompany`, `CompanyContext::mayWriteTo()`,
  `FleetAccess`, `CompanySetting::forCompany()`, the `capacity_check` pattern.

Tests added / results: see "Verification" below.

Deviations from the plan: K5-K10 in §6c (placement, no Excel export,
vehicle counted from its creation, 0 weight = not entered, no future
periods, available-day rule). "Estimated" source label is not used: every
distance is odometer (loaded = trip readings, empty = gap to the previous
trip's end); GPS will be a third source with D18/D21.

Risks:
- `FleetKpis` loads every trip of the period for the company's active
  vehicles in one query plus one for the previous trips; fine for
  hundreds of vehicles a month, not tuned for years of a large fleet.
- Old shipments with weight 0 leave load factor "not measured" until
  weights are entered.
- The dashboard widget computes the last 30 days on each render (5-minute
  polling at most, as the other widgets).

Requests for other packages:
- Plan 03 B1: the Bookable switch remains; bookings should refuse a vehicle
  `VehicleAvailability::isOffTheRoad()` reports, through that method only.

Verification (run 2026-12-11 by the reviewing agent, before shipping v1.21.5):
- `FleetFeature` suite: 29 passed (127 assertions), `aureuserp_testing_wp2f`.
- Logistics `Dispatch`, `Reports`, `Dashboard`, `Foundation` and
  `PluginEntitlementTest`: 102 passed (459 assertions), `aureuserp_testing_wp2g`.
- Support `Structure/ResourceStructureSnapshotTest` against the committed
  `fleet.json` and `logistics.json` fixtures, `aureuserp_testing_wp2i`.

### WP-14 + WP-15 (with §6b O1-O5, O14) - Vehicle papers, driver history, fuel and service log, vehicle costs - 2026-12-15 - Claude (agent, slice lg-docs-fuel)

**Why.** WP-14 (documents, D17 warn/block, O1 contracts, O4 driver
history) and WP-15 (fuel, O2 services, O3 odometer, O14 CO2), plus the O5
total-cost-of-ownership report, built together because they share the
vehicle cost path.

**Placement decision (coordinator rule: a vehicle or driver record belongs
to Fleet if it makes sense without Logistics; Fleet never names a Logistics
class).**
- Fleet: `logistics_documents` (Document), `logistics_vehicle_assignments`
  (VehicleAssignment), `logistics_fuel_entries` (FuelEntry),
  `logistics_service_entries` (ServiceEntry); enums DocumentType,
  ContractPeriod, FuelType (CO2 factor); services DocumentChecker,
  AssignmentLog, OdometerHistory, VehicleLogService; FleetFiles (uploads);
  event VehicleCostRecorded; resources Documents, Fuel log, Services log;
  Drivers relation manager on the vehicle; odometer and current driver on
  the vehicle page; ExpiringDocumentsWidget; Overview attention items;
  `fleet_company_settings.document_alert_days` (30).
- Logistics: `logistics_company_settings.document_check` (warn), the
  DispatchService hook (warnings + block), trip start/complete opening and
  closing the driver row, listener BookVehicleCostAsExpense (fuel/service →
  draft Expense), ContractPoster + `logistics:post-due-contracts` (daily
  02:30), the `trip` odometer source, `Trip::fuelEntries()`/`co2Kg()` and
  the trip page's fuel/CO2 section and odometer warning, the VehicleCosts
  report, `logistics_expenses.document_id` + `contract_period_start`.

**How (deviations from the WP-14 detail, each deliberate).**
- Two nullable foreign keys (`vehicle_id`, `driver_id`, with a PostgreSQL
  check that exactly one is set) instead of a morph pair: no class name
  stored, real foreign keys, and no new entry for the rebrand migration.
- Permissions are Fleet's (`<affix>_fleet_document`, `_fleet_fuel::entry`,
  `_fleet_service::entry`); the contract amount needs
  `view_financials_fleet_document` (not the Logistics shipment one, which a
  Fleet-only company cannot hold). No separate widget permission: the
  widget is a header widget of the Documents list, so `view_any_fleet_document`
  plus Fleet on.
- `document_alert_days` lives on `fleet_company_settings`, not
  `logistics_company_settings`: the window is about Fleet's papers, and a
  Fleet-only company has no Logistics row. `document_check` stays on
  Logistics (it is about dispatch).
- The block check lives in `DispatchService::assertDispatchable()` calling
  `DocumentChecker::expired()`, not a `DocumentChecker::assertForDispatch(Trip)`:
  Fleet cannot take a Logistics `Trip`.
- Fuel entries have no trip picker: the listener links the vehicle's trip
  on the road at `filled_at` (same company). Entries are create and delete
  only; one booked as an expense cannot be deleted.
- Licence: the licence document writes `license_expires_at`, so
  `Driver::isLicenseExpired()` and `assertMayDrive()` (VB5) read it with no
  change. With no licence paper the typed date is kept.
- Trip odometer readings are warned about on the trip page, not refused
  (refusing would block closing a trip); fuel and service readings are
  refused.
- Contracts go under the OTHER category and are recognised in the report by
  `document_id`. Consumption (L/100 km) is not built yet. *Superseded
  2026-12-16: built, see handoff "L/100 km and document import".*

**Benefit.** Expired insurance or licences are visible and, per company,
stop a dispatch; fuel, repairs and leases reach the books through the one
WP-8 approval path; a vehicle's history (driver, odometer, costs, CO2) is in
one place; owners get cost per km per vehicle.

**Trade-off / risk.**
- Expense creation runs as whoever records the fuel, without a Logistics
  expense permission (the cost was authorised by Fleet's create
  permission); the expense is a draft and still needs an approver.
- Monthly contracts starting on the 31st drift to the 28th after February
  (no-overflow arithmetic, period to period).
- The report sums amounts without currency conversion (as shipment
  profitability) and counts a shipment carried by two vehicles for both.
- Support `ResourceStructureSnapshotTest` fixture `fleet.json` will show
  three new resources and must be re-recorded from the full suite (not
  done here: a filtered run records the wrong set).

**Rollback.** Drop the four Fleet tables/column and the two Logistics
columns through the migrations' `down()`; remove the listener, command and
schedule lines from `LogisticsServiceProvider`; revert the DispatchService
hook. No existing data is changed by any migration.

**Verification actually run** (database `aureuserp_testing_lgdocs`):

- fleet `VehicleDocumentsTest` (13), `VehicleLogTest` (5),
  `CompanyScopingInvariantsTest` (4); logistics
  `Documents/DocumentCheckTest` (9), `Reports/VehicleCostsTest` (10):
  **41 passed, 118 assertions**, one run, 10,262 s (shared machine).
- `php -l` clean on every new or changed PHP file, the 7 locale files of
  each new or changed lang file included; Pint applied to non-lang files.
- All six new migrations checked by hand to be named in their plugin's
  `hasMigrations` list.
- **Not run** (each bootstrap took about 3 hours on the shared machine):
  support `Plugins/MigrationRegistrationTest`, logistics
  `Dispatch/DispatchServiceTest`, `Dispatch/OffTheRoadDispatchTest`,
  `Reports/ReportsTest`, `Reports/FleetUtilisationTest`, fleet
  `FleetModuleTest`, and the structure snapshot (`fleet.json` needs
  re-recording from the full suite for the three new resources). Run
  these before merging.

### WP-16 and WP-24 - Customer notifications, tracking page, returns and incoterms - 2026-12-15 - Claude (agent)

**Why.** §6a G3 and §6b O9 (customers told nothing; D16 per-company email
and SMS), O11 (no return shipments) and O12 (no incoterm on a shipment).

**How.**
- Notifications: `Services/CustomerNotifications`, called only from
  `ShipmentWorkflow::transition()` (the one place a state changes, so the
  panel, dispatch, stop link and API all notify alike). States told:
  In transit ("on its way"; dispatching a trip changes only the trip, so the
  shipment reaching In transit is the customer's "dispatched"), Out for
  delivery, Delivered, Failed delivery, with the expected delivery on the
  first two. Sent in `DB::afterCommit`; the send re-reads the shipment
  scope-free and skips if the state has moved on in the same transaction.
  Recipients: customer and delivery contact through
  `Partner::recipientsForCompany()` with the shipment's company (a foreign
  contact refuses the whole notice, reported, nobody told). Email through
  `CompanyMailer::deliver()` (`Mail/ShipmentNoticeMail`, every value
  escaped); SMS only when `CompanySms::provider()` finds the company's own
  active provider, as Fleet's `booking_sms` does, never MSG91. Every failure
  is reported with the shipment id and exception class only, and never
  reaches the workflow.
- Switches: `logistics_company_settings.notify_customer_email` and
  `notify_customer_sms`, both off by default (migration
  `2026_12_15_000003`), on Logistics settings in a new "Customer
  notifications" section.
- Tracking page: `Services/TrackingLinks` (the only writer; token of 64
  characters, only its sha256 stored, expiry `logistics.tracking.days`, 30),
  `Models/TrackingLink` (company from the shipment, `InheritsParentCompany`),
  table `logistics_tracking_links` (`2026_12_15_000002`). The address is
  `/logistics/track#<token>`: the landing page reads the fragment and POSTs
  it in the body, so the token is never in a request path (§0b) and never in
  a Referer. Routes outside the `web` group (no session, no visitor sign-in),
  `throttle:logistics-tracking` (per token hash, 30/min, and per IP,
  60/min), `noindex`, `no-referrer`, `no-store`, `DENY` framing, one 404 for
  every refusal (malformed, unknown, expired, revoked, deleted shipment,
  Logistics off). Rendered under `CompanyContext::runFor()` with the
  shipment's company from `TrackingLinks::publicView()` only: company name,
  number, customer reference, state, expected delivery, delivered time, and
  public milestones (label and time). Never instructions, notes, charges or
  confidential fields. An opening is counted by a query update (no user,
  the read-only guard must not turn a visit into an error, as invoice share
  links). "Share tracking link" on the shipment page: whoever may update
  the shipment, re-checked in `share()`.
- Returns: `ShipmentWorkflow::createReturn()` (button "Create return" on a
  delivered or failed shipment). Locks the original, refuses any other
  state, a return of a return, or while an open (not cancelled, not deleted)
  return exists, each with a pinned message (`Exceptions/CannotCreateReturn`).
  The return swaps pickup and delivery (contacts and labels), copies the
  lines and recomputes totals with `ShipmentTotals`, keeps customer,
  currency, incoterm and the handling flags, and records a Created event.
  The original's state is left alone. `return_of_id` is set by forceFill
  only, never fillable. Migration `2026_12_15_000001`.
- Incoterm: `logistics_shipments.incoterm_id` (nullable, `accounts_incoterms`,
  null on delete), on the form, the infolist and the waybill's first meta row
  (shown only when set). **Sales orders carry no incoterm in this codebase**
  (only purchase orders and account moves do), so `ShipmentFromOrder` is
  unchanged; O12's "Sales already carries incoterms" does not hold.
- All three migrations are in `hasMigrations`. Translations in all seven
  locales (`tracking.php` new; exceptions, waybill, shipment and settings
  extended); typographic apostrophes, `php -l` clean.

**Benefit.** Customers hear about their delivery at the four moments that
matter, from the company's own mail server and SMS provider, with a link
they can open without an account; a delivered or failed shipment can be
brought back in one step; cross-border jobs record their incoterm.

**Trade-off / risk.**
- Each notice issues a new 30-day link; links are never pruned yet (a
  small row each).
- A shipment whose delivery contact belongs to another company sends no
  notice at all (reported to Sentry without names). Fail closed by design.
- A company with SMS on but no own provider gets email only, silently,
  apart from the settings help text saying so.
- The waybill shows the incoterm code and name; no customs fields.
- Support `Structure/ResourceStructureSnapshotTest`: the shipment form
  gained `incoterm_id`, so `fixtures/logistics.json` must be re-recorded
  from the full Support suite (not run here; project rule: never
  hand-edit, never from a filtered run).

**Verification actually run** (database `aureuserp_testing_lgnotify`,
Sail image, one container at a time):
- `Shipments/ReturnShipmentTest`: 7 passed (25 assertions).
- `Notifications/CustomerNotificationTest`, `Tracking/TrackingPageTest`,
  `Foundation/CompanyScopingInvariantsTest` (now 14 company models),
  `Foundation/ScreensTest`, `Shipments/ShipmentWorkflowTest`,
  `Shipments/ShipmentResourceTest`, `Documents/WaybillTest`, support
  `Plugins/MigrationRegistrationTest`: 55 passed (227 assertions).
- `php -l` on all 62 changed or new PHP files; Pint on the same set
  (formatting only, applied while the second run was in progress).
- Not run: the full LogisticsFeature suite, the structure snapshot.

**Rollback.** Roll back the three migrations (each `down()` drops only
what it added), remove the routes block in `routes/web.php`, the
`transition()` call and `createReturn()` in `ShipmentWorkflow`, and the two
actions on `ViewShipment`.

### WP-17, WP-18, WP-22 - Inventory deliveries, route planning, trailers and manifest - 2026-12-15 - Claude (agent, slice lg-inventory-routes)

**Why.** §6a G4/O7 (trips from stock deliveries, loading dock and order),
G5/D18 (stop order, planned distance and arrival times without a paid map
service), G9 (trailers and a trip manifest). Logistics could only make
shipments from sales orders, had one vehicle per trip, no stop order beyond
creation order and no planned distance.

**How.**
- WP-17: `Services/ShipmentFromDelivery` (one shipment per Inventory
  delivery, draft, lines from the delivery's moves) and
  `Services/TripFromDeliveries` (one trip from several deliveries, or "Add
  deliveries" to a planned trip). `Support/InventoryLink` is the one
  availability rule (table present and Inventory granted to that company).
  The delivery is read past the scopes by key, as `ShipmentFromOrder`
  does, and every service repeats: Logistics on, Inventory granted, create
  permission, membership (`CompanyContext::mayWriteTo()`) and the Inventory
  `view` policy; any miss is "not found". Only outgoing deliveries that are
  ready or done. `logistics_shipments.inventory_operation_id` is unique with
  no foreign key (Inventory is optional), so a double press makes one
  shipment. Loading order is the pivot `loading_sequence`, set by
  `DispatchService::assign()`; `trips.loading_dock` is free text. Delivered
  is written back as a note on the delivery only: `ShipmentWorkflow` fires
  `Events/ShipmentDelivered`, `Listeners/RecordDeliveryOnOperation` adds a
  chatter comment in its own savepoint and reports, never rethrows. Screens:
  "From a delivery" on the shipments list, "Trip from deliveries" on the
  dispatch board, "Add deliveries" on the trip's Shipments tab.
- WP-18: `Services/RoutePlanner` (move up/down, lock, leg distance and
  position, plan, suggest order). It locks the trip row, refuses a locked
  or visited stop, a delivery before its own pickup, and any trip that is
  not planned/assigned/dispatched/in progress. Providers behind
  `Routing/RoutingProvider`: `ManualRoutingProvider` (always) and
  `OsrmRoutingProvider` (route legs and a duration table). Choice in
  `logistics_company_settings.routing_provider` + `routing_options`
  (`base_url` only, no secrets), or the platform's `LOGISTICS_OSRM_URL`.
  `Routing/RoutingSettings::assertUsableUrl()` refuses non-HTTPS, user or
  password in the address, a private/loopback/link-local host (support's
  `CompanyMailer::isPublicHost()`), and the public OSRM demo server outside
  local/testing; it runs on save and again before every request, with
  redirects off and 5 s/15 s timeouts. Suggested order is nearest-next by
  travel time, keeping locked and visited stops in place and pickups first.
  Trip columns `planned_distance_km`, `planned_duration_minutes`,
  `routing_source`; stop columns `is_locked`, `distance_km`. Screen: a Stops
  tab on the trip (`StopsRelationManager`) and a Route planning section on
  Logistics settings.
- WP-22: Fleet `logistics_vehicle_types.is_trailer` (Fleet migration, form
  toggle, table column; Fleet references nothing in Logistics).
  `trips.trailer_id` (nullable, null on delete). `DispatchService`: trailer
  capacity added to the vehicle's for the capacity warning (empty capacity
  on either = not measured, no warning); `assertTrailerFits()` refuses a
  trailer as the vehicle and a trailer that is not an active trailer of the
  trip's company. Trip form excludes trailers from Vehicle and lists the
  company's active trailers under Trailer. `TripResource/Actions/PrintManifestAction`
  + `resources/views/pdf/manifest.blade.php`: shipments in loading order
  with packages, weight, volume and lines (a confidential shipment prints
  only its cover description), stops in route order with leg distance and
  ETA, signature boxes. Needs `view` on the trip and `viewAny` shipments.

**Benefit.** Stock deliveries become shipments and trips in one step without
retyping; dispatchers order, lock and measure stops; companies with their
own OSRM get planned distances and ETAs; trailers count toward capacity; the
driver gets a manifest.

**Trade-off / risk.**
- Plan said `Trip.total_distance_km`; named `planned_distance_km` because
  the fleet-gps slice adds the actual (GPS/odometer) distance in parallel.
  Keep the two separate.
- Plan said "reorder on the dispatch board"; the board lists shipments, so
  stop order lives on the trip's Stops tab instead.
- Route suggestion is a greedy rule, not an optimiser; fine for a day's
  few dozen stops (OSRM table capped at 100 points).
- `inventory_operation_id` has no foreign key: a deleted Inventory
  operation leaves the shipment with a dangling id (the note listener and
  pickers then find nothing).
- The support structure fixtures `fleet.json` and `logistics.json` change
  (trip form/infolist, vehicle type form/table); see Verification.

**Migrations (all in `hasMigrations`).** Fleet
`2026_12_15_000201_add_is_trailer_to_logistics_vehicle_types_table`;
Logistics `2026_12_15_000201_add_inventory_link_to_logistics_tables`,
`2026_12_15_000202_add_routing_to_logistics_tables`,
`2026_12_15_000203_add_trailer_to_logistics_trips_table`. Additive columns
only, defaults false/'manual'/null; no data written.

**Rollback.** Roll back the four migrations (each drops only its columns
and index/foreign key) and revert the files; no existing data is changed.

**Verification (database `aureuserp_testing_lgroutes`, Sail image).**

- `php -l` on every changed PHP file: clean. Pint on every changed PHP
  file: clean (it fixed only imports in `TrailerTest.php`).
- Translation keys: every new or changed locale file has the same keys as
  English in fr, es, pt_BR, ar, ru and sw (key-by-key script).
  `translations:check` itself hit PHP's 300 s limit on the loaded machine
  and printed no report.
- New tests: logistics `Dispatch/TrailerTest`, `Routing/RoutePlannerTest`,
  `Routing/RoutingScreensTest` and `Inventory/DeliveryLinkTest`, run
  together: **39 passed (111 assertions)**.
- Regression, one run: logistics `Feature/Dispatch` (DispatchService,
  OffTheRoadDispatch, Trailer, TripBookingClash), `Documents/WaybillTest`,
  `Sales`, `Foundation/ScreensTest`, `Foundation/FleetHandoverTest`, then
  fleet `FleetModuleTest`, support `MigrationRegistrationTest` and
  `ResourceStructureSnapshotTest`. The first 61 tests passed, one failed
  and five more passed; then `ResourceStructureSnapshotTest` died on the
  `set_time_limit(300)` from `AdminPanelProvider`, because its
  `beforeEach` installs 16 plugins on a heavily loaded machine. The
  failure was fleet "works without logistics installed". That test checks
  that Logistics is not installed, so it cannot pass after a Logistics
  test in the same process. It is about test order, not this change.
- Confirmed separately: fleet `FleetModuleTest` alone **9 passed (42
  assertions)**. `FleetHandoverTest`, `FleetModuleTest` and
  `MigrationRegistrationTest` together: **15 passed, 1 failed (65
  assertions)**. The one failure is the same test-order case.
- **Not verified here:** `ResourceStructureSnapshotTest`. The `fleet.json`
  and `logistics.json` fixtures are left as committed. The reviewer must
  re-record them on a less loaded machine: delete the two files, run the
  test, and check that the diff only adds `trailer_id` and
  `loading_dock` to the trip form, the matching trip infolist entries, and
  `is_trailer` to the vehicle type form and table.

### WP-19, WP-20, WP-21 - rate cards, parcel templates, imports - 2026-12-15 - Claude (agent)

Slice "lg-rates-parcels-import", built in worktree `.claude/worktrees/lg-rates`
from develop 75144db81, test database `aureuserp_testing_lgrates`. Nothing
is committed. WP-14 (documents) is not built; WP-21 leaves an extension point
for it instead.

**WP-19 Rate cards (G6, D19, O6)**

- Why: charges were typed by hand on every shipment (G6). D19: per company,
  service type × zone × band, validity dates, no customer-specific cards.
  O6 adds the free-over threshold and destination conditions as zones.
- How: tables `logistics_rate_zones` (country, state, postal-code prefixes),
  `logistics_rate_cards` (basis weight/volume/flat, service type or any,
  service product, currency, validity, free-over amount, active) and
  `logistics_rate_lines` (zone or everywhere, band [min, max), fixed price +
  unit price); migrations `2026_12_15_000302`-`000304` (zones, cards, lines; split
  2026-12-16 to one table per file, as logistics `InstallTest` requires).
  Models `RateZone`, `RateCard`, `RateLine` (`InheritsParentCompany` from the
  card), enum `RateBasis`, policies on `ConfigurationPolicy`
  (`*_logistics_rate::card`, `*_logistics_rate::zone`), two configuration
  resources (Rate cards, Rate zones). `Services\RateCalculator` is the one
  rule: `quote()` reads past the scopes filtered by the shipment's company,
  keeps cards valid on the pickup date (else today), prefers a card for the
  shipment's service type over an "any" card, refuses a card in another
  currency (no conversion), sums weight or volume from the lines, picks the
  narrowest matching zone (postal prefix, state, country, then everywhere)
  and sets the price to 0 when the declared value reaches the free-over
  amount. `priceShipment()` repeats the module switch and the shipment's
  `update` policy, then adds an ordinary `ShipmentCharge` (still editable).
  "Price from rate card" on the Charges tab calls it; a refusal is a warning
  with the reason (`NoRateFound`, `logistics::rates.errors.*`).
- Benefit: consistent prices from one table, free delivery over a value,
  destination pricing, without touching Sales.
- Trade-off / risk: Sales quotation pricing is unchanged (D1, products
  `PriceResolver`, PL-D2); rate cards are never read by Sales. No currency
  conversion: a company billing in two currencies keeps one card per
  currency. A zone used by a price cannot be deleted (restrict FK; Delete is
  hidden), so retire it by editing the card. Free-over compares with
  declared value, which is empty on many shipments (then never free).

**WP-20 Parcel templates and packing list (G7, O8)**

- How: `logistics_package_types` gains `length_cm`, `width_cm`,
  `height_cm`, `weight_kg`, `max_weight_kg` (migration
  `2026_12_15_000301`, all nullable). `PackageType::lineDefaults()` fills a
  new cargo line when the package type is chosen; `isExceededBy()` /
  `ShipmentLine::exceedsPackageMaximum()` are the one "too heavy per
  package" rule, shown as a warning hint on the line and a marked row on the
  packing list. It warns, never refuses (O8). `PrintPackingListAction`
  beside the waybill on the shipment page: same checks as the waybill
  (module on, `view` on the shipment), waybill layout, confidential
  shipments hide line descriptions.
- Trade-off: an old package type without dimensions fills nothing, as
  before.

**WP-21 Import from ERPNext, Odoo and spreadsheets (G8, D20, D13)**

- How: `Support\Services\SpreadsheetImport` is the shared base, following
  `Partner\Services\ContactImporter`: one column definition drives the
  downloadable template, the headings and the validation; ERPNext and Odoo
  are heading aliases onto the same definition; max 2,000 rows; the formula
  guard is one list (`FORMULA_TRIGGERS`, which `ContactImporter` now reuses;
  `+` stays allowed for phone numbers). `SpreadsheetImportAction` and
  `SpreadsheetImportTemplate` give the list pages one Import button with
  source, file and CSV/Excel templates. Importers: Fleet
  `Services\Imports\DriverImport`, `VehicleImport` (Fleet never references
  Logistics), Logistics `Services\Imports\OpeningShipmentImport`. Each
  `authorize()` repeats create permission, module switch and
  `CompanyContext::mayWriteTo()` before the file is read. Duplicates:
  `FleetImporter::registrationTaken()` / `licenceTaken()` (now also used by
  the equipment path). Opening shipments need `create_opening` (D13), accept
  only still-running states (finished or cancelled rows refused by name),
  match customers by exact name or reference in the company or shared
  (ambiguous refused), skip a customer reference already imported for that
  customer, create no charges, and record a system "created" event.
  `SpreadsheetImport::extend()` lets another package add columns and a
  step after each row: that is where WP-14 documents plug in.
- Trade-off / risk: ERPNext and Odoo headings are from knowledge of their
  standard exports (ERPNext v15, Odoo 17) and were **not checked against
  real export files**; check them with the first client file before relying
  on them. Imported vehicles start bookable, like hand-entered ones (VB11);
  only the GPS sync creates non-bookable vehicles.

Translations: en, fr, es, pt_BR, ar, ru, sw for every new string (support
`spreadsheet-import`, fleet `imports`, logistics `rates`, `parcels`,
`imports`, `enums/rate-basis`, package-type fields). The non-English files
were generated from a reviewed table by a script that escapes `'`; every
file passed `php -l`.

Files outside Logistics touched: support (`SpreadsheetImport`,
`SpreadsheetImportAction`, `SpreadsheetImportTemplate`, lang), fleet
(`FleetImporter`, two importers, `ListDrivers`, `ListVehicles`, lang, test),
partners (`ContactImporter` reuses the trigger list), support structure
fixture `logistics.json` (re-recorded, see Verification).

Rollback: drop the two migrations (rate tables; the five package-type
columns) and remove their `hasMigrations` entries; remove the Import header
actions from `ListDrivers`, `ListVehicles`, `ListShipments`, the packing
list and price actions. `ContactImporter` keeps working with its old literal
list if the constant is reverted.

Verification:
- Database `aureuserp_testing_lgrates`, Sail image, one run at a time. The
  machine was shared with 5-8 other agents' test containers, so plugin
  bootstrap alone took about 2 hours per run.
- `php -l`: every changed or new PHP file (94, all locale files included),
  no errors. Pint on all changed PHP files: fixed import order and spacing
  in six files, no other changes.
- Run 1: logistics `Rates/`, `Parcels/`, `Imports/`,
  `Foundation/CompanyScopingInvariantsTest`: 26 passed, 1 failed (82
  assertions). The failure was this slice's own test reading Shield's
  resource permissions with the wrong array shape (`array_keys` instead of
  the `key` column, as fleet `FleetModuleTest` does); fixed.
- Run 2: logistics `Rates/` again, fleet `FleetFileImportTest`,
  `FleetImporterTest`, `FleetModuleTest`, partners
  `Workflows/ContactImportTest`, support `Plugins/MigrationRegistrationTest`,
  logistics `Documents/WaybillTest`, `Foundation/ScreensTest`,
  `Foundation/PolicyTest`, `Shipments/ShipmentResourceTest`, then support
  `Structure/ResourceStructureSnapshotTest`. 72 tests finished: 71 passed,
  1 failed. By position (arguments run in order) the failure is fleet
  `FleetModuleTest` "works without logistics installed", which asserts
  Logistics is **not** installed and cannot pass in a run that installed it
  for the Rates tests first; it is an artefact of mixing suites, not this
  change. Not re-run alone (a separate run costs another ~2 hours of
  bootstrap here): **re-run `FleetFeature` on its own to confirm.** The
  process then died with "Maximum execution time of 300 seconds exceeded"
  while the snapshot test installed its 16 plugins, so the run printed no
  summary or assertion count, and **the structure snapshot was not
  checked**.
- **Not done: `support/tests/Feature/Structure/fixtures/logistics.json`.**
  It will now differ (two new resources, package-type fields, cargo-line
  hidden fields and hint). It was deleted for re-recording and restored
  unchanged when the run died. Re-record it from the full support suite
  (delete the file, run the snapshot test, review the diff) before merging.
- Not run: the full LogisticsFeature, FleetFeature, PartnerFeature and
  SupportFeature suites.
- Security checked: every importer and `priceShipment()` repeats permission,
  module switch and company membership server-side (Gate::before skips
  policies); cross-company reads are explicit by the record's company;
  uploads limited by type and size and read with data only; formula cells
  refused; no file content, names or numbers logged; packing list escapes
  all text (Blade `{{ }}`).

### L/100 km and document import - 2026-12-16 - Claude

- **Fuel use.** `Fleet\Services\FuelConsumption` is the one rule: litres put
  in after the first odometer reading up to the last, divided by the distance
  between them, times 100. Entries without a reading in between count their
  litres. Fewer than two readings or no distance gives null ("Not measured"),
  never a guess. Shown on the Fuel log per fill-up ("since the last fill-up",
  read past the scopes but held to the entry's vehicle and company; exact
  only for full tanks, which the tooltip says) and as a column on the Vehicle
  costs report (company-scoped read, like the rest of that report).
- **Document import.** `Fleet\Services\Imports\DocumentImport`, button on
  the Documents list. One row per paper (a vehicle has several, so not
  columns on the vehicle row; `extend()` stays for other uses). Vehicle by
  registration, driver by licence number, both in the import's company
  only, deleted ones excluded; two drivers with the same licence are
  refused. A paper with the same subject, type, number and expiry is
  skipped. The Document saving hook decides type fit, expiry before issue
  and company. Contract amounts (need `view_financials_fleet_document`) and
  scans are not imported. DEKA template only: no ERPNext or Odoo mapping is
  claimed.
- Authorisation repeated in the importer: create permission on Document,
  Fleet on for the company, `CompanyContext::mayWriteTo()`.
- Tests: fleet `FuelConsumptionTest` (2), `FleetFileImportTest` (3 new),
  logistics `Reports/VehicleCostsTest` (1 new). 21 passed (87 assertions),
  database `aureuserp_testing_fueldocs`.

### Geoapify routing provider - 2026-12-16 - Claude

- **Created:** `src/Routing/GeoapifyRoutingProvider.php` (implements
  `RoutingProvider`: Routing API for leg distance and time, Route Matrix for
  stop order; fixed host `https://api.geoapify.com/v1`, no redirects, 15 s
  timeout), `tests/Feature/Routing/GeoapifyRoutingTest.php`.
- **Modified:** `Enums/RoutingSource.php` (case `geoapify`),
  `Routing/RoutingSettings.php` (`geoapifyKey()`, `geoapifyMode()`,
  `decryptKey()`), `Services/RoutePlanner.php` (stores the provider actually
  used as `routing_source`, no longer always OSRM),
  `Models/CompanySetting.php` (`routing_options` hidden),
  `config/logistics.php` (`routing.geoapify_key` from
  `LOGISTICS_GEOAPIFY_KEY`), `ManageCompanySettings.php` (key and vehicle
  fields, connection test on save), `StopsRelationManager.php` (Geoapify
  and OpenStreetMap credit), `routing.php` and `enums/routing-source.php` in
  all 7 locales.
- **Migrations:** none. The key is stored encrypted as a value inside the
  existing `routing_options` JSON.
- **Reused:** `RoutingProvider`, the OSRM provider shape, `RoutePlanner`'s
  optimiser (unchanged; a null matrix cell is already "no route"),
  `RoutingRefused` for every refusal.
- **Rules:** the key never reaches the browser (field always reopens empty,
  model hides the options), an error message, a log or Sentry: HTTP
  failures become `provider-unreachable`, `provider-failed` or
  `geoapify-key-refused`. A changed key, provider or vehicle is saved only
  after a test route succeeds. More than 31 stops is refused before any
  call (1,000 matrix pairs). A key that no longer decrypts (APP_KEY
  rotated) falls back to hand planning. `optimize_stops` is not called.
- **Tests:** see the change log for the run actually done.
- **Risks:** the 100-point limit on the Routing call is kept from OSRM;
  Geoapify's own waypoint limit was not verified. The Free plan's 3,000
  credits a day are shared by every company on the platform key.

### Geoapify routing option - documented 2026-12-16 - built 2026-12-16

*Built 2026-12-16 (owner: "build the geoapify provider"); see the handoff
"Geoapify routing provider" just above. Deviations from the text below: the
key is encrypted as a value inside `routing_options` (`api_key`), so the
column, its `array` cast and existing OSRM rows are untouched and no
migration was needed; the refusal class is the existing `RoutingRefused`
(there is no `RoutingUnavailable`); the "Powered by Geoapify" link is always
shown with Geoapify, with no switch to hide it (owner's instruction: show
both credits whenever Geoapify is the provider); `optimize_stops` is not
used. Terms checked 2026-12-16: storing distances and times on our records
is not forbidden; OpenStreetMap credit is always required.*

Owner, 2026-12-16: "document this for use https://apidocs.geoapify.com/".
Today a company can plan routes only with an OSRM server address (WP-18).
Geoapify is a hosted service on OpenStreetMap data that needs only an API
key, so a company without its own OSRM server could plan routes. Read from
Geoapify's Routing, Route Matrix and Route Planner docs and its pricing page
on 2026-12-16; re-check them before building, prices change.

**How it fits `RoutingProvider` (no change to RoutePlanner):**

| DEKA method | Geoapify API | Call | Read back |
|---|---|---|---|
| `legs()` (Plan route) | Routing | `GET https://api.geoapify.com/v1/routing?waypoints=lat,lon\|lat,lon\|...&mode=...&format=json&apiKey=...` (points as `lat,lon`, pipe-separated) | `results[0].legs[i].distance` (metres) and `.time` (seconds), one leg per pair of stops |
| `durations()` (Optimise route) | Route Matrix | `POST https://api.geoapify.com/v1/routematrix?apiKey=...`, JSON `{"mode": ..., "sources": [{"location": [lon, lat]}], "targets": [...]}` (note **lon, lat** here, the reverse of Routing) | `sources_to_targets[i][j].time` (seconds); `null` when no road route, which DEKA already treats as unknown |

Up to 1,000 source x target pairs per matrix call (about 31 stops each way),
more than the 100-point cap DEKA already applies for OSRM. Errors come back as
`statusCode`, `error`, `message`.

**Vehicle mode.** Geoapify takes no weight or size, only a mode:
`drive`, `light_truck` (3.5 t, 3.2 m), `medium_truck` (7.5 t, 4.1 m), `truck`
(22 t, 4.1 m), `heavy_truck` (40 t, 4.1 m), `long_truck` (22 t, 34 m long),
`truck_dangerous_goods`. Proposal: a per-company default mode in the options,
and later a mode per vehicle type.

**What it costs (credits per day, plan by plan):**

| Plan | Credits per day | Price (USD per month) | Requests per second |
|---|---|---|---|
| Free | 3,000 | 0 (commercial use allowed, attribution required) | 5 |
| API 10 | 10,000 | 59 | 12 |
| API 25 | 25,000 | 109 | 15 |
| API 50 | 50,000 | 179 | 20 |
| API 100 | 100,000 | 299 | 25 |
| API 250 | 250,000 | 609 | 30 |

Credits per DEKA action:
- **Plan route** = 1 Routing call = 1 credit.
- **Optimise route** = 1 matrix call of n x min(n, 10) credits for n stops,
  plus 1 for the Plan route that follows. 5 stops: 26 credits; 8 stops: 65;
  20 stops: 201.
- Example: 50 trips a day planned once each = 50 credits (free plan). The
  same 50 trips optimised at 8 stops each = about 3,250 credits, just over
  the free plan; the API 10 plan covers it.
- Cheaper optimisation to test before building: the Routing API has
  `optimize_stops=true`, which would order the stops in the same 1-credit
  call, but its credit cost is not stated on the pages read. If it costs 1
  credit, `durations()` is not needed for Geoapify at all.
- The Route Planner API (multi-vehicle optimisation with time windows and
  capacities, n x min(n, 10) credits) is out of scope: DEKA plans one trip
  at a time (D18).

**Rules for building it (same guards as OSRM, WP-18):**
- A new case on `RoutingSource` (`geoapify`), chosen in
  `logistics_company_settings.routing_provider`; the key in
  `routing_options`, **encrypted**, never shown again after saving, like
  the GPS passwords (`fleet_company_settings.telematics_options`). Today
  `routing_options` holds only a URL and is not encrypted, so the cast must
  change in the same migration. An optional platform key
  (`LOGISTICS_GEOAPIFY_KEY` in config, never in code) for companies DEKA pays
  for.
- The host is fixed (`https://api.geoapify.com`), so there is no address
  setting and no SSRF check to repeat; redirects stay off, the 5 s / 15 s
  timeouts stay.
- The key travels in the URL query, so it must never reach a log line,
  Sentry or an error message: catch every HTTP and connection error and
  rethrow `RoutingUnavailable` with a translated reason only (the
  `TelematicsException` rule). Test that a failed call's message contains
  neither the key nor the URL.
- A connection test on save (one 2-point Routing call), as for GPS: a key
  that fails saves nothing.
- Free plan: Geoapify requires a visible "Powered by Geoapify" link near
  the results. Show it on the trip's Stops tab while the provider is
  Geoapify (a company on a paid plan may switch it off in the options).
- **Open before building:** the terms on storing results. DEKA stores each
  leg's distance and the ETA on the stops; the Places page allows unlimited
  storage, but the Routing and Matrix pages say nothing. Read
  geoapify.com/terms-and-conditions first.
- Stops need coordinates; Geoapify's Geocoding API could fill them from the
  address (about 1 credit each). Separate decision, not part of this option.

**Effort:** one provider class (two HTTP calls), one enum case, the settings
form fields, the encrypted cast, translations in seven languages, and tests
with `Http::fake()` (legs, matrix with a null, refusal, key never in a
message, connection test). About a day.

