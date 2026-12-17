# Fleet: vehicles, drivers, GPS tracking and vehicle bookings

Status: **complete, moved to completed 2026-12-17.** F0, B0-B6 and T1-T6 are in production (v1.21.x to v1.23.0). Still open, outside the code: trying the GPS connectors against a real PILOT v3, Wialon and ProTrack365 account, vendor questions TQ1-TQ4, and offering iTrackCare once its HTTPS certificate is fixed. *Superseded:* "planning". Plan drafted 2026-12-05 (user: "this plugin should
have its own plan"). The plugin's name (Fleet) and the booking decisions
VB1-VB12 were decided the same day (user: "go with Fleet, use your
recommendations"). The mockup is published for review. User, 2026-12-10: "build plan 2 and 5 in its
entirety" (F0 started). GPS decisions TQ6-TQ8 decided 2026-12-10; TQ5 answered
"both" (to confirm before T4, see below). Vendor questions TQ1-TQ4 are still
open with the vendors.

Mockup (private artifact): https://claude.ai/artifact/6WcgizfAtx9MEVZ62AMyWp

## 1. Why

Vehicles live inside Logistics today, but a fleet is not a freight idea.
NGOs, schools, churches, mining companies and government offices run
vehicles with no shipments. They need staff to request a vehicle for a
period with a reason, a supervisor to approve it, and a record of who had
which car, where and for how many kilometres. Forcing them to switch on
Logistics brings sale and purchase journals, service products, shipments
and waybills they will never use. The analysis and the options compared are
in §4 under "Where it lives" (VB10).

## 2. What the Fleet plugin owns

| Area | Where it is today | Where it goes |
|---|---|---|
| Vehicles, vehicle types, ownership, Bookable switch | Logistics | Fleet (F0; Bookable in B1) |
| Drivers, licence class and expiry | Logistics | Fleet (F0) |
| Vehicle and driver documents | Logistics plan WP-14 (spec, no code) | Fleet, built after F0 |
| GPS settings, PILOT v2 client, fleet import | Logistics | Fleet (F0) |
| GPS providers PILOT v3, ProTrack365, Wialon | Logistics plan WP-26 (planned) | Fleet, §5 below |
| Off-the-road periods | Logistics plan WP-25 (planned) | Fleet (built in B1 if WP-25 has not) |
| Vehicle availability rule | none | Fleet `VehicleAvailability` (B1); Logistics dispatch calls it |
| Vehicle bookings | none | Fleet, §4 below |
| Fleet figures: availability, utilisation, empty running, productive time | Logistics plan WP-25 | Fleet; load factor and on-time stay in Logistics (they need shipments) |
| Shipments, trips, stops, proof, charges, expenses, waybills | Logistics | stay in Logistics, which depends on Fleet |

## 3. Order of work and status board

| Step | What | Depends on | Status |
|---|---|---|---|
| B0 | Mockup and decisions | — | done 2026-12-05 (mockup published; VB1-VB12 decided) |
| F0 | Extract the Fleet plugin from Logistics (details in §4, "Where it lives") | — | done 2026-12-10 (handoff in §6) |
| B1 | `VehicleAvailability`, off-the-road periods, Bookable switch | F0 | partly done 2026-12-11: `VehicleAvailability`, `logistics_vehicle_downtimes` (`VehicleDowntime`, `VehicleDowntimeService`) and the Off the road / Back in service actions were built in Fleet by Logistics WP-25 (plan 07 §6c, K5); the Bookable switch was built 2026-12-14 (handoff in §6); B1 done |
| B2 | Bookings model, policy, permissions, request and decide | B1 | done 2026-12-14 (tests: see handoff) |
| B3 | Booking screens | B2 | done 2026-12-14 (handoff in §6; vehicle Bookings tab deferred to B5) |
| B4 | Pick-up and return, damage to Maintenance | B3 | done 2026-12-14 (handoff in §6; photos and the licence warning deferred to B5) |
| B5 | Calendar, no-show and late-return command | B3 | done 2026-12-14: no-show and late-return follow-up, vehicle Bookings tab, email notices, licence check, calendar with drag to reschedule, booking settings, SMS, pick-up and return photos (handoff in §6) |
| B6 | Fleet figures integration, dashboard tiles, translations | B5 | done 2026-12-14 (handoff in §6) |
| T1-T6 | GPS providers (§5) | F0 | done, shipped in v1.22.4 (2026-12-16); built 2026-12-15 with VB12 (handoff "T1-T6 GPS providers" in §6); not yet tried against a real PILOT v3, Wialon or ProTrack365 account; iTrackCare built but not offered |

Every step follows AGENTS.md: own test database (`aureuserp_testing_fleet`),
migrations listed in `hasMigrations`, why comments, tests named after the
behaviour, change-log entry, and a protected decision for each guard.

## 4. Vehicle bookings (was Logistics WP-27; user request, 2026-12-05)

**Why:** the user asked for staff to request or book one of the company's
vehicles for a period, with a reason, and for a supervisor to review and
accept or refuse it. Today a vehicle is only ever used through a Logistics
trip. A pool car taken for a bank run, a site visit or an airport pick-up
leaves no record, so nobody knows who has the car, two people promise it
to the same day, and the fleet KPIs (Logistics WP-25) count that car as idle.

**Status:** planned. VB10 decided: Fleet plugin (user, 2026-12-05). Mockup published 2026-12-05 for review (private artifact: https://claude.ai/artifact/6WcgizfAtx9MEVZ62AMyWp): request form and My bookings, Bookings to review with clash and change/refuse dialogs, calendar, pick-up and return on a phone, vehicle page with Bookable switch and GPS source. VB1-VB12 decided 2026-12-05 (user: the recommendations); next is F0.

### Benchmark (researched 2026-12-05)

| Product | What it does that we should match | What we skip |
|---|---|---|
| [Fleetio Motor Pool](https://help.fleetio.com/en_US/motor-pool-overview) | Vehicles grouped into pools; per-pool choice of manual approval or auto-approval rules; requester notified; itemised charges per reservation for cost allocation; only users with a role permission may request | Charge-back pricing (later, VB9) |
| [Avrios corporate car sharing](https://avrios.com/add-on/corporate-car-sharing) | Instant booking or manager review, chosen per fleet; a booking calendar where the manager drags a booking to change its time or vehicle | Keyless app unlock |
| [EROAD BookIt](https://www.eroad.com/en-au/products/eroad-bookit) | When a booked vehicle is late back or off the road, offers another suitable vehicle and tells the booker | Fully automatic reassignment (we propose, the approver confirms) |
| [Fleetster](https://www.nyc.gov/assets/dcas/downloads/pdf/fleet/nyc-fleet-how-to-start-and-finish-a-booking-via-fleetster-mobile-app.pdf) (used by NYC, UC San Diego) | Start of a booking = check-out with a damage check; end = check-in; odometer from telematics when available; electronic key cabinet | Key cabinet hardware |
| [Agile FleetCommander](https://www.agilefleet.com/blog/11-enterprise-fleet-software-needs-for-shared-pools) (US state motor pools) | Pools per site, key kiosk, return of keys and fuel card recorded | Kiosk hardware |
| Odoo add-ons ([Cerevantix](https://apps.odoo.com/apps/modules/18.0/cerevantix_employee_fleet_vehicle_request), [Probuse](https://apps.odoo.com/apps/modules/18.0/employee_fleet_request)) | Request with dates and purpose; one-step approval; **approval refused when the vehicle overlaps an approved or in-use booking**; a refusal needs a reason; check-out and return odometer; states New → Approved → Assigned → Returned | Paid, closed modules; Odoo core Fleet has no booking at all |

Common pattern across all of them: **request (period + purpose) →
approval (manual or automatic) → conflict check → check-out (odometer,
condition) → check-in (odometer, fuel, damage) → history and cost.**
Where DEKA can be ahead: the same availability rule for bookings, trips
and off-the-road periods (no other product above shares one with freight
dispatch), approval by the requester's own manager from Employees, and
utilisation KPIs that count bookings.

### What exists (checked 2026-12-05)

- `Logistics\Models\Vehicle`: company-scoped, `is_active`, `ownership`,
  `vehicle_type_id`, `default_driver_id`, `equipment_id` (Maintenance),
  telematics fields and last position.
- `Logistics\Models\Driver`: optional `employee_id`, licence class and
  expiry (`isLicenseExpired()`, `licenseExpiresWithin()`). WP-14 adds
  driver documents.
- Trips: `vehicle_id`, planned and actual start/end, odometer start/end.
- Logistics WP-25 (planned): `logistics_vehicle_downtimes` for off-the-road periods.
- Employees: `parent_id` (manager) with `user_id` on each employee, and
  `leave_manager_id`. Time Off already has a request → approve/refuse
  flow (`State`: confirm, validate_one, validate, refuse; validation by
  manager, HR or both). We copy its shape, not its code: leave rules
  (allocations, accruals) do not apply to vehicles.
- `full-calendar` plugin: a calendar widget we can reuse for the booking
  calendar.
- Chatter on records; `CompanyMailer` and `CompanySms` for notices.

### Flow

1. **Request.** A staff member opens "Book a vehicle", chooses dates and
   times, a purpose (VB3 list) and a reason (required text), optionally
   destination, passengers and "I will drive" / "I need a driver". They
   may pick a vehicle or a vehicle type; only vehicles free for the whole
   period are offered. State **Requested**.
2. **Review.** The approver (VB1) sees it in "Bookings to review" and on
   the calendar with any conflict shown. They **Approve** (may change the
   vehicle or the times, and must when the requested one is taken),
   **Refuse** (reason required) or **Ask for change**. The requester is
   told by in-app notice and email (SMS optional, VB7). Approval re-checks
   availability inside a row lock: the second of two approvals for the
   same slot is refused, never both granted.
3. **Check-out.** At pick-up the driver or the fleet keeper records
   odometer and fuel level, and optionally a condition note and photos.
   State **In use**. A booking not checked out within N minutes of its
   start (VB6) becomes **No-show** and frees the vehicle.
4. **Check-in.** At return: odometer, fuel, damage yes/no with note and
   photos, key returned. State **Returned**. Damage can open a Maintenance
   request on the vehicle's `equipment_id` (VB8). Late return notifies the
   approver and the next booker of that vehicle.
5. **Cancel.** The requester cancels before check-out; the approver may
   cancel an approved booking with a reason (the vehicle is needed
   elsewhere), and the requester is told.

States: Draft → Requested → Approved → In use → Returned; side exits
Refused, Cancelled, No-show. Every transition is one method on one
service and leaves a chatter line with who and why.

### Design

- **Where it lives (VB10, analysed 2026-12-05 after the user asked
  about NGOs and other companies with a fleet but no freight business):**
  *Superseded draft: "inside Logistics, controlled by permissions".*

  | | A. Inside Logistics | B. Logistics "fleet only" mode | C. New **Fleet** plugin; Logistics depends on it |
  |---|---|---|---|
  | NGO gets | Shipments, trips, charges, waybills in the module list; must enable Logistics | Same module, half of it hidden | Fleet only: vehicles, drivers, documents, GPS, bookings, fleet figures |
  | Set-up an NGO must pass | Logistics `readiness()`: currency, **sale and purchase journals**, product defaults; creates LOG-* service products and sequences it will never use | Same, unless readiness learns the mode | Vehicles and Employees only; no journals, no service products |
  | Dependencies | products, employees, accounts | same | Fleet: employees (and support); Logistics adds products, accounts |
  | Plan pricing | Fleet booking sold only as part of Logistics | Same | Fleet sold alone (NGOs, schools, churches, mines, government) and inside Logistics plans |
  | Gating risk | Low | **High:** a module switched on with parts hidden breaks the "gating is all-or-nothing" rule; every Logistics policy and API route must learn the mode | Low: each plugin is gated whole, the usual way |
  | Work | None now | Medium, and lasting complexity | One extraction step (F0) before the booking code |
  | Production data to move | — | — | Small today (15 vehicles, 0 drivers, 1 trip, 1 company enabled; read-only query 2026-12-05). Grows with every client |

  **Recommendation: C.** Bookings follow vehicles, and vehicles are not a
  freight concept: an NGO, a school or a mining company has a fleet with
  no shipments. B is the trap (looks gated, is not). A sells the wrong
  module. C costs one step, and it is cheapest now, while production holds
  15 vehicles; later every client's data and roles move too.

  **F0, the extraction (its own hotfix-sized change, before B1):**
  - New plugin `plugins/systems365/fleet` (namespace `Systems365\Fleet`), own
    per-company switch through `company_plugin`/`PluginEntitlement`, own
    `fleet_company_settings` (never the shared settings store).
  - Moves: Vehicle, VehicleType, Driver, VehicleOwnership, telematics
    settings and client(s), `FleetImporter`, driver/vehicle documents
    (WP-14), downtime (Logistics WP-25), bookings (WP-27), GPS drivers (WP-26), the
    fleet figures of WP-25 that do not need shipments. Logistics keeps
    shipments, trips, stops, proof, charges, expenses, waybills and the
    shipment-based KPIs (load factor, on time).
  - **Tables keep their names** (`logistics_vehicles`, ...): models set
    `$table`, so no data is copied, foreign keys from trips stay valid,
    and rollback is a code revert. Renaming tables is a later, optional
    cosmetic step.
  - Telematics settings columns move to `fleet_company_settings` by a data
    migration (per company, its own transaction, read-only companies
    skipped and logged, the CR-6 pattern); secrets copied encrypted as
    they are.
  - **Permissions:** Shield names change (`view_any_logistics_vehicle` →
    `view_any_fleet_vehicle`, etc.). A migration copies every role's old
    grant to the new name in the same transaction, then `erp:sync-permissions`
    on deploy. Test: a role that could open vehicles before still can.
  - **Grants:** every company granted Logistics is granted Fleet by the
    same migration; Logistics declares `fleet` as a dependency, so the
    existing "refuse unticking a dependency" rule keeps them together.
    Platform-billing plans that contain Logistics gain Fleet.
  - Old vehicle and driver URLs redirect (301) to the Fleet ones, plain
    path segments only (the Settings-move pattern).
  - Services in Logistics that read vehicles (`DispatchService`,
    `FleetStatsWidget`, reports, waybill) import `Systems365\Fleet\Models\...`;
    a Logistics-only test suite run proves nothing else references the old
    names (41 files reference vehicles or drivers in Logistics today,
    none outside it).
  - Verification: LogisticsFeature and the new FleetFeature suites on their
    own databases, `MigrationRegistrationTest`, Shield page/resource
    names generated, a full-page render of the vehicle list, and a
    read-only production check after deploy that the 15 vehicles and the
    enabled company's grant are intact.
  - Every B-step below then lands in `Systems365\Fleet` (read
    `Fleet\Services\VehicleAvailability` as `Fleet\Services\...`);
    Logistics' dispatch calls it.
- **One availability rule, `Fleet\Services\VehicleAvailability`:**
  a vehicle is busy in a period when it has an approved or in-use booking,
  a planned or running trip, or an open off-the-road period that overlaps
  it (half-open intervals, so 08:00-12:00 and 12:00-14:00 do not clash).
  Bookings, dispatch (`DispatchService`) and WP-25's KPIs all call it.
  Dispatch warns or refuses on a booked vehicle with the `capacity_check`
  warn/block pattern (K3).
- **Tables (all with `company_id`, company-scoped, listed in
  `hasMigrations`):**
  - `logistics_vehicle_bookings`: `vehicle_id` (nullable while only a
    type is asked for), `vehicle_type_id`, `requester_id` (user),
    `employee_id`, `driver_id` (nullable), `approver_id`, `starts_at`,
    `ends_at`, `purpose`, `reason`, `destination`, `passengers`,
    `needs_driver`, `state`, `decided_by`, `decided_at`,
    `decision_note`, `checked_out_at`, `checked_out_by`, `odometer_out`,
    `fuel_out`, `checked_in_at`, `checked_in_by`, `odometer_in`,
    `fuel_in`, `damage_reported`, `return_note`, `maintenance_request_id`,
    creator, timestamps, soft deletes.
  - Indexes on `(vehicle_id, starts_at, ends_at)` and `(company_id,
    state)`. A database check `ends_at > starts_at`. Overlap is enforced
    in the service under a vehicle row lock (`lockForUpdate`), not by an
    exclusion constraint, so MySQL installs keep working.
  - Booking photos through the existing media/attachment pattern, stored
    by content type under the company prefix (`CompanyStorage`), as
    expense receipts are.
  - Per-company settings on `logistics_company_settings` (never the shared
    settings store): approval mode (VB2), lead time, maximum length,
    no-show minutes, whether SMS is sent.
- **Who approves (VB1), resolved by one method
  `VehicleBookingService::approverFor()`:** the requester's manager
  (`employees.parent_id` → that employee's `user_id`), if that user is a
  member of the company and holds `approve_logistics_vehicle::booking`;
  otherwise every holder of that permission in the company (the fleet
  keeper). Nobody approves their own booking unless they hold the
  permission and no other approver exists (VB4).
- **Permissions (Shield, resource `VehicleBookingResource`):**
  `view_any`/`create` for staff, and custom `approve` and `manage`
  (check-out/check-in for others, cancel any). Staff see only their own
  bookings; approvers see bookings they may decide; `manage` sees all in
  the company. The policy decides, and the service repeats the checks,
  because `Gate::before` lets a Super Admin skip policies.
- **Screens:**
  - "Book a vehicle" (simple form; icon-only secondary actions per U128).
  - "My bookings" list with state badges.
  - "Bookings to review": list with Approve / Refuse inline, and the
    conflict shown on the row.
  - Calendar of all vehicles (full-calendar), colour by state; an
    approver can drag an approved booking to another time or vehicle,
    which re-runs the availability check.
  - Vehicle page: "Bookings" tab and "Book this vehicle".
  - Dashboard tiles: requests waiting, vehicles out now, late returns.
- **Notices:** submitted (to approvers), decided (to the requester),
  reminder before pick-up, late return. In-app database notifications
  plus email through `CompanyMailer`; SMS through `CompanySms` only when
  the company has its own provider. No company provider: no SMS, never
  MSG91 fallback (the customer-messages rule).
- **Scheduled command** each minute (like `customer-messages:send-due`):
  marks no-shows and late returns. Writes by query update, because there
  is no user and the read-only guard refuses no-user model saves.
- **KPIs:** WP-25 counts a day with an in-use booking as deployed, and
  booking distance (odometer in - out) in total km. Booking distance is
  never counted as empty running.
- **Where bookable vehicles come from (user, 2026-12-05):** entered by
  hand on the vehicle form, **or** brought in from the company's GPS
  platform (PILOT v2/v3, ProTrack365, Wialon) by `TelematicsFleetSync`
  (WP-26, D21 rules: match on device id then plate, inside the company;
  GPS owns only its own fields; a vehicle gone from the platform is
  deactivated, never deleted). Bookings read the one `logistics_vehicles`
  table, so both sources are bookable the same way.
  - A new flag `is_bookable` (default **false** for synced vehicles, true
    for vehicles entered by hand, VB11) decides which vehicles staff may
    request: a GPS account often lists lorries and generators that must
    never appear in a pool-car list. The sync never changes this flag.
  - A synced vehicle deactivated by the sync loses its future bookings'
    approval: they return to Requested and the requester and approver are
    told, never silently kept.
  - Until WP-26 lands, PILOT v2 sync (already built) supplies vehicles; the
    booking code depends only on the vehicle table, not on any provider.
- **GPS during a booking (when the vehicle has a device):**
  - Check-out and check-in odometer and position fill from the platform's
    latest reading; the person may correct them, and the source is
    labelled "GPS" or "entered".
  - "Where is it now" on an in-use booking shows the last position
    (`last_latitude/longitude/located_at`), visible to the approver and
    `manage` holders only, never to other staff.
  - Booking distance can be taken from the platform for the booked period
    (`TelematicsDriver::distance()`), preferred over the odometer gap.
  - Later (VB12): flag a vehicle that moved with no booking and no trip
    (unrecorded use), from the position history.
- **Mobile:** the request and the check-in/check-out screens must work on
  a phone (most bookers are not at a desk). Cards on phone lists, as R-9.

### Security (checked before each step ships)

- Another company's vehicle, employee, driver or booking id is refused by
  the service, whatever the form sends (`company_id` taken from the
  vehicle, `InheritsParentCompany`).
- `state`, `decided_by`, `approver_id`, `checked_*` are not fillable;
  only the service writes them.
- The approver is re-resolved on the server at decision time; an id in the
  request is never trusted. A requester cannot approve by changing a URL.
- Photo uploads are typed from content and size-limited; the reason and
  notes are escaped wherever shown (chatter, email).
- Rate limit on booking requests per user (say 20 an hour) to stop a
  script filling the calendar.

### Steps (each hotfix-sized, with its own tests)

| Step | Content |
|---|---|
| B0 | Mockup (request, review list, calendar, check-out/in on a phone); user answers VB1-VB12 |
| F0 | Extract the Fleet plugin from Logistics, if VB10 = C (tables keep their names; permissions, grants and URLs carried over) |
| B1 | `VehicleAvailability` service and the downtime table (if WP-25 has not built it); dispatch uses it; `is_bookable` on vehicles (form toggle; sync leaves it alone) |
| B2 | Bookings table, model, policy, Shield permissions; request and approve/refuse/cancel in `VehicleBookingService`; notices |
| B3 | Screens: book, my bookings, to review, vehicle tab |
| B4 | Check-out/check-in with odometer, fuel, damage, photos; Maintenance request on damage |
| B5 | Calendar with drag to reschedule; scheduled no-show and late-return command |
| B6 | KPI integration (Logistics WP-25), dashboard tiles, translations (fr, es, pt_BR, ar, ru, sw) |

### Decisions (all decided 2026-12-05, user: "go with Fleet, use your recommendations")

The plugin is named **Fleet** (`plugins/systems365/fleet`, `Systems365\Fleet`, permissions `<affix>_fleet_<model>`). Each recommendation below is the decision.

| # | Question | Decision |
|---|---|---|
| VB1 | Who approves? | The requester's manager (Employees), falling back to the company's fleet keepers (permission holders) |
| VB2 | Manual approval always, or automatic for some? | Per company: manual by default; optional auto-approve for bookings up to N hours |
| VB3 | Fixed purpose list or free text? | A short list per company (Client visit, Delivery, Bank, Airport, Training, Other) plus the required reason text |
| VB4 | Can an approver approve their own booking? | No, unless they are the only approver in the company; then it is recorded as self-approved |
| VB5 | Must the booker be a registered driver with a valid licence when "I will drive" is ticked? | Yes when the company has drivers on record; warn only otherwise |
| VB6 | No-show after how long? | 60 minutes, editable per company |
| VB7 | SMS notices? | Email and in-app by default; SMS only when the company has its own SMS provider and switches it on |
| VB8 | Damage on check-in opens a Maintenance request? | Yes when Maintenance is installed and the vehicle has `equipment_id` |
| VB9 | Charge bookings to a department or project (cost allocation)? | Not in the first version; record km per booking so it can be added |
| VB10 | Bookings inside Logistics, or a Fleet plugin of their own? | **Decided 2026-12-05 (user): C, "go with Fleet plugin, mockup first".** A separate **Fleet** plugin (vehicles, drivers, GPS, bookings) that Logistics depends on; extracted first as step F0 (see "Where it lives") |
| VB11 | Are vehicles from the GPS sync bookable by default? | No: a manager ticks "Bookable" per vehicle. Vehicles entered by hand start bookable |
| VB12 | Flag GPS movement with no booking or trip? | Later step after B6, once position history is stored (WP-26 T5) |
| VB13 | Who may move a booking to another time (calendar drag)? | **Decided 2026-12-14 (user: "VB13 confirmed"):** only someone who manages bookings, while it is requested or approved, with the clash check; staff cancel and book again |

### Verification plan

- Two approvals racing for the same vehicle and slot: one wins, the other
  is refused with a message naming the conflict.
- Booking overlaps with a trip and with an off-the-road period are
  refused; touching ends (12:00/12:00) are allowed.
- Manager resolution: manager is an approver; manager not a company
  member falls back to fleet keepers; no self-approval.
- Requester sees only own bookings; another company's booking is 404 or
  refused, also for an API-style direct call to the service.
- No-show and late-return command with nobody signed in, in a read-only
  company.
- Odometer in lower than out is refused; KPIs count booking km.
- A vehicle from the GPS sync is not offered until ticked bookable; a sync
  run never changes the flag; a vehicle the sync deactivates sends its
  approved future bookings back to Requested (with `Http::fake()` provider
  responses, no live calls).
- GPS odometer at check-out is used when present and labelled; without a
  device the entered value is required.
- Page and resource permissions are generated (`FilamentShield`
  assertion).
- LogisticsFeature on its own database; full-page render of the calendar.

## 5. GPS providers: PILOT v2 and v3, ProTrack365, Wialon (was Logistics WP-26; user request, 2026-12-05)

Other class and table names below are written as they were in Logistics; after F0 the GPS code lives in `Systems365\Fleet` and its settings in `fleet_company_settings`.

**Why:**
- The user asked for this: "integrate their API v3 as well so that when
  setting per company, the company can choose the v2 or version 3", and to
  add ProTrack365 and Wialon (Gurtam).
- Clients already use these GPS platforms. D21 lets a company keep its
  vehicles in its GPS platform instead of typing them twice. D18 and WP-25
  need the actual distance driven.

**Status:** planned, research done 2026-12-05, no code.

### What exists (checked 2026-12-05)

- `Logistics\Services\PilotClient` talks to PILOT User API v2:
  - `POST https://{server}/api/CRIT/api.php?node={node}`, with username,
    password and `functionName` sent as multipart fields on every request.
  - `testConnection()` and `syncFleet()` (match on plate within the
    company; create or update name, IMEI and last position) are both behind
    "Sync now" on Logistics settings.
- Settings are provider-agnostic, as the vendor-agnostic rule asks:
  - `logistics_company_settings` holds `telematics_provider` (enum, only
    `pilot` today), `telematics_server`, `telematics_username` and
    `telematics_password` (encrypted) and `telematics_options` (JSON; PILOT
    keeps `node` there).
  - Vehicles carry `telematics_device_ref`, `telematics_agent_id`,
    `last_latitude`, `last_longitude` and `last_located_at`.
- *Superseded 2026-12-05:* §4 said "No adapter was built" and that
  `src/Contracts/TelematicsProvider.php` does not exist. A PILOT v2 client has
  existed since 2026-10-21. There is still no contract: the settings page
  calls `PilotClient` directly, and "Sync now" shows only for PILOT.

### Research (2026-12-05; read from the vendors' public documentation)

| | PILOT v2 | PILOT v3 | ProTrack365 | Wialon (Gurtam) |
|---|---|---|---|---|
| Docs | docs.pilot-gps.africa, "User API v2" | docs.pilot-gps.africa, "User API v3"; the full method list is only in Swagger (pilot-swagger.pilot-gps.com, not read yet) | protrack365.com/api.html | sdk.wialon.com. Its landing page says it is no longer supported and points to help.wialon.com/en/api, which must be read before building |
| Address | `/api/CRIT/api.php?node=` (also `/api/api.php?cmd=` with Basic Auth on another page; confirm on a live server) | `/api/v3/...`, REST | `api.protrack365.com/api/...`. The docs show **plain HTTP** | Wialon Hosting, or a client's own Wialon Local host; `ajax.html?svc=<name>&params=<JSON>` |
| Sign-in | Login and password on every call | `Authorization: Bearer <token>` plus `X-Node`. **How a token is obtained, how long it lasts and how it is renewed are not documented** | `GET /api/authorization?account&time&signature`, where signature = md5(md5(password) + time). The token lasts 2 h, and **a new token cancels the old one** | `token/login` with a user-made access token (72 characters, up to 100 days) gives a session id (`eid`), which **dies after 5 minutes without a request** |
| Vehicles | `api_objectlist`: IMEI, PLATE, NAME, LATITUDE, LONGITUDE | Only `vehicles/track-and-trace` (one vehicle, by exact name) is documented | `device/list` (500 max): imei, devicename, platenumber | `core/search_items`, `avl_unit`: name `nm`, IMEI `uid` (flag 256), last position `pos.y`/`pos.x`/`pos.t` (flag 1024), odometer counter `cnm` (flag 8192). The plate is a profile field (`pflds`, flag 8388608) whose name must be looked up |
| Last positions | from the object list | track-and-trace | `/api/track` (100 IMEIs per call) | flag 1024 on the unit search |
| Distance over a period | "Mileage for selected period" and "Trip report" pages exist (fields not read yet) | not documented | **none**: compute from `/api/playback` points (1,000 per call, paged by time) | trips report (`report/exec_report`), or work it out from `messages/load_interval` |
| Drivers | "Drivers list" page (not read yet) | not documented | **none** | Drivers live in resources (`avl_resource`, "drivers") |
| Geofence in/out | "Geofence visit history" page | not documented | alarm types 5 and 6 through `/api/alarm/list` | zones and notifications |
| Limits | not stated | not stated | error 10009 "too frequent"; no figures | stated: at most 10 failed logins per minute per IP, 10 requests at once per session, 3 heavy requests, 200 reports per 5 minutes |

### Design

- **One contract**, `Fleet\Contracts\TelematicsDriver`, with these
  methods: `testConnection()`, `vehicles()`, `positions()`, and
  `distance(Vehicle, from, to)`, which returns null when the platform cannot
  say. `capabilities()` tells the screens what this platform offers
  (vehicles, positions, distance, drivers, geofence events), so a button is
  shown only for what works.
- **One driver per platform and version:**
  - `PilotV2Driver` is today's `PilotClient`, moved behind the contract with
    no change in behaviour, pinned by tests first.
  - The others are `PilotV3Driver`, `ProTrack365Driver` and `WialonDriver`.
  - `TelematicsDrivers::for(CompanySetting)` picks the driver from
    `telematics_provider` and, for PILOT, `telematics_options.api_version`
    (`v2` or `v3`; a missing value means `v2`, so every existing company
    keeps working).
- **No new columns.** The enum gains `protrack365` and `wialon`. Each
  platform's own values go in `telematics_options`, e.g. PILOT
  `node`/`api_version`, or a Wialon profile field name for the plate. The
  vendor-agnostic rule: never a column named after a vendor.
- **Credentials:**
  - ProTrack365 stores account and password.
  - Wialon stores the **access token** in the encrypted password field.
    Ask for a read-only token (view and online tracking), never the
    unlimited `-1`. A token for a sub-user, made in Wialon, is preferred.
  - PILOT v3 stores whatever PILOT confirms as its token method (TQ1).
- **Session tokens** (PILOT v3, ProTrack365, Wialon):
  - Kept in the cache, encrypted, under a per-company key.
  - Renewed by one request at a time under a lock: ProTrack365 cancels the
    old token whenever a new one is made, so two workers renewing at once
    would sign each other out.
  - On the "session expired" codes (ProTrack 10010-10012, Wialon 1), sign
    in again once, then fail.
- **Fleet sync moves out of the PILOT client** into one service,
  `TelematicsFleetSync`. It applies D21's rules for every platform:
  - Match on the device or agent id first, then on the plate, within the
    company only.
  - The GPS platform owns only its own fields.
  - A vehicle that disappears from the platform is deactivated, never
    deleted.
  - Each run is recorded with its counts and any error, without secrets.
- **Distance:** where the platform has no mileage figure (ProTrack365),
  distance is summed from the track points (haversine), with jumps that are
  physically impossible left out. It is labelled "GPS (from track)" in
  WP-25.
- **Security** (a public repository serving unrelated companies):
  - The server address is refused when it is local or private, as for the
    company mail server (SSRF).
  - HTTPS is required (TQ5).
  - A connection test must pass before the settings are saved active.
  - No password, token or signature in logs, Sentry or errors.
  - Only a Logistics settings manager of that company may set it up.
  - Every call carries the record's company, never the session's.
  - Rate limits are respected: back off on "too frequent".

### Steps (each a hotfix-sized piece with its own tests)

1. **T1 contract and refactor:** pin today's PILOT v2 behaviour with tests,
   then move it behind `TelematicsDriver` and `TelematicsFleetSync`. Nothing
   changes for a company already using PILOT.
2. **T2 PILOT version choice:** add a "v2 / v3" setting on Logistics
   settings, then build v3 once TQ1 and TQ2 are answered. Until then v3 can
   be chosen only after its connection test passes.
3. **T3 Wialon:** sign-in, the unit list with plate and position, and
   distance through the trips report.
4. **T4 ProTrack365:** sign-in with the signature, the device list,
   positions, and distance from playback points.
5. **T5 scheduled sync:** a queued job per company (D21), fleet once a day
   and positions every 15 minutes (TQ6), plus "Sync now".
6. **T6 distance for trips:** fill actual km on completed trips, for WP-25
   and D18.
7. **Later:** geofence in/out → stop arrival and departure (§4, the PILOT
   geofence idea), and drivers where the platform has them.

### Questions to the vendors (before the step that needs them)

| # | To | Question |
|---|---|---|
| TQ1 | PILOT | How is a v3 Bearer token obtained (endpoint, lifetime, renewal)? Please send the full v3 Swagger list, especially vehicles, mileage, trips and drivers. *Answered 2026-12-14 from PILOT's public spec (`https://pilot-gps.com/doc/api/v3.en.yaml`, v7.10, linked from docs.pilot-gps.africa):* `POST /api/v3/auth/token` with `username`, `password` and optional `long_lived` (30 days after the last request, sliding; otherwise the server session lifetime, `expires_in` in seconds); response `token`, `expires_in`, `node_id`. Send `Authorization: Bearer` and, when `node_id` is not 0, the `X-Node` header. `DELETE /api/v3/auth/token` revokes it. Servers include `https://pilot-gps.africa` and `https://pilot-gps.com` (HTTPS). Vehicles `GET /api/v3/vehicles` (`agentid`, `imei`, `vehiclenumber` = plate, `name`, `current_mileage`), drivers `GET /api/v3/drivers`, trips `GET /api/v3/vehicles/trips` and distance `GET /api/v3/vehicles/distance` (max 31 days), odometer `GET /api/v3/vehicles/odo-fuel`, positions `GET /api/v3/vehicles/status`. No rate limit stated. |
| TQ2 | PILOT | Is v2 being retired, and if so, when? Which of `/api/CRIT/api.php` and `/api/api.php?cmd=` is current? *Partly answered 2026-12-14:* every v3 endpoint names the v2 command it replaces (`x-legacy: cmd`), and the docs show `/api/api.php?cmd=` as the v2 form; `/api/CRIT/` is not mentioned. No retirement date is stated. *Answered 2026-12-16 (owner, from PILOT):* v2 will not be retired; PILOT will only stop adding to it. v2 and v3 both keep working as each company chooses (`telematics_options.api_version`). |
| TQ3 | ProTrack365 | Does the API answer over HTTPS? Which account types may use it, and what are the request limits? *HTTPS answered 2026-12-14:* `https://api.protrack365.com/api/track` answers over HTTPS (checked: JSON error asking for `access_token`), so TQ5's HTTPS-only rule can be met. Token from account, Unix time and `md5(md5(password) + time)`, valid 2 hours (cache it). Positions `GET /api/track` (imeis), playback `GET /api/playback` (1,000 points a call, page by the last `gpstime`), alarms `GET /api/alarm/list`. No odometer endpoint named in the summary the owner sent. Account types and limits still unknown. |
| TQ4 | Wialon / clients | Do our clients use Wialon Hosting or their own Wialon Local server? Which profile field holds the registration plate? *Answered 2026-12-14 (owner): Wialon Hosting. The plate field is still to confirm on a client account.* |

### Decisions needed (user)

| # | Question | Recommendation |
|---|---|---|
| TQ5 | Plain HTTP: ProTrack365's docs only show `http://`, which would send the account name and a reusable signature unencrypted | HTTPS only. If ProTrack has no HTTPS, ask them before building T4. Never send credentials over plain HTTP. |
| TQ6 | Sync frequency | Fleet once a day, positions every 15 minutes, and "Sync now" at any time |
| TQ7 | Order of T2-T4 | The platform our clients use first. Without that information: PILOT v3 (existing PILOT users), then Wialon (the most widely used), then ProTrack365 |
| TQ8 | Default version for a new PILOT setup | v2 until v3 has been proven on a live account, then v3 |

**Decided 2026-12-14 (owner, after reading PILOT's v3 spec and ProTrack's summary):**
- PILOT server: the company types the PILOT link it signs in with on the GPS
  settings form, and DEKA takes the server from that link. Security: the host
  must be one of PILOT's own servers (`pilot-gps.africa`, `pilot-gps.com`,
  `blade.`, `ksa.`, `global.`, `boooch.` sandbox) over HTTPS; any other
  address is refused before a request is made (the form is otherwise a way to
  make DEKA call an address of the attacker's choosing).
- PILOT token: the 30-day renewing token (`long_lived: true`), kept
  encrypted, renewed by signing in again when PILOT answers 401.
- ProTrack365 km: added up from route playback points (paged by 1,000),
  over HTTPS only. *Superseded the same day (owner):* use
  `GET /api/device/mileage` (km per IMEI, at most 7 days a call, times on
  :00 or :30, end exclusive); checked that ProTrack365 answers it. Playback
  stays for drawing a route.
- iTrackCare (`api.itrackcare.com`, owner 2026-12-14) is the same platform
  family as ProTrack365: same token (`/api/authorization`, account + time +
  `md5(md5(password) + time)`, 2 hours, a new token voids the old one, so
  share one per account), `/api/track` (max 100 IMEIs; `mileage`,
  `todaymileage` in metres, RFID `driver`), `/api/playback`,
  `/api/device/list` (`devicename`, `platenumber` = plate, max 500),
  `/api/device/mileage`, `/api/alarm/list2` (`/api/alarm/list` deprecated
  2025-02-14). No trips or drivers endpoint; error 10009 = too frequent.
  Decided: one shared connector for this family, a provider choice per
  company with its own address. iTrackCare's HTTPS certificate is for another
  name (checked: SEC_E_WRONG_PRINCIPAL), so only plain HTTP works; under TQ5
  iTrackCare stays switched off until they fix HTTPS (owner: ask them first).
- GPS work T1-T6 starts after the UX hotfix, PILOT v3 first; v2 stays the
  default until v3 works on one real client account (TQ8).

**Decided 2026-12-15 (owner, all open Fleet questions asked):**
- **T2 PILOT:** build both v2 and v3. When the company chooses PILOT on the
  GPS settings form, a "v2 / v3" drop-down follows, and the form shows only
  the fields that version needs (v2: today's fields; v3: the PILOT link,
  username, password). v2 stays the default for a new setup until v3 has
  synced one real client account, then v3 becomes the default. No retirement
  question goes to PILOT (TQ2 closed).
- **TQ7 order confirmed:** PILOT v3, then Wialon, then ProTrack365/iTrackCare.
- **TQ4 Wialon plate (researched, Wialon Remote API):** there is no fixed
  plate field. The plate is a profile field (`pflds`, flag 0x00800000, entries
  `n` name / `v` value) whose name the account chooses. DEKA reads the field
  named `registration_plate` by default; the company may name another field
  on the GPS form (`telematics_options.plate_field`). Matching stays unit id
  first, then plate. Other facts for T3: sign-in `token/login` (72-character
  token, returns `eid`); session errors 1 and 1011 mean sign in again once;
  odometer `cnm` (counters flag 0x00002000; unit from `mu`, `cnm_km` per the
  help page); limits: at most 10 requests at once per session and 120
  sign-ins a minute per IP; error 1003 or 10 = too many, back off. Sources:
  sdk.wialon.com remote API reference (format/unit, core/search_items,
  limits, errors) and help.wialon.com/en/api.
- **TQ3 ProTrack365:** build without asking the vendor; back off on error
  10009. iTrackCare stays switched off until its HTTPS certificate is fixed.
- **VB12:** built right after T5, once positions are stored; a warning only,
  never a block.
- **Browser check of the booking screens:** run on production demo company
  #10 as the Super Admin (request, approve, pick up, return), then cancel or
  clean up the test booking.

**Decided 2026-12-10 (user):** TQ6, TQ7 and TQ8 as recommended. TQ5 answered
"both": read as HTTPS by default, plain HTTP only as a fallback the company
switches on knowingly, with a warning, and only when ProTrack365 has no HTTPS.
*Confirmed 2026-12-10 (user): "HTTPS, HTTP opt-in".* Every other platform
stays HTTPS only.

**Billing (user, 2026-12-10): Fleet is its own module.** Every plan that
contains Logistics includes Fleet (F0 migration), Logistics depends on Fleet
(unticking Fleet while Logistics is granted is refused), and Fleet-only
plans may be sold to companies without Logistics.

### Verification plan

- Each driver tested against `Http::fake()` responses copied from the
  documented shapes, including the error and expired-session cases.
- One test proves two renewals at once do not sign each other out
  (ProTrack).
- A test checks that no credential or token appears in a logged or
  reported message.
- Another company's vehicle is never matched.
- The existing PILOT v2 tests stay green without changes.
- Before each platform is switched on for a client, one live connection
  test on a real account, run by the user.

---

## 6. Handoff log

Each step appends a block here when it moves to review: files, migrations,
tests and results (command, database, pass count), deviations, risks.

### B1 Bookable switch — 2026-12-14

- **What:** `logistics_vehicles.is_bookable` (Fleet migration
  `2026_12_14_000001`, listed in `hasMigrations`), default true, cast and
  `$attributes` default on `Vehicle`, scope `Vehicle::bookable()` (active
  and ticked; bookings must read this, never the flag alone). Form toggle
  with helper text, list column (toggleable), vehicle page entry, seven
  languages.
- **VB11:** `PilotClient::syncFleet()` creates new vehicles with
  `is_bookable = false` and never touches the flag on update. The
  migration sets existing vehicles that carry a GPS device reference to
  not bookable (the 15 production vehicles came from PILOT); vehicles with
  no device stay bookable. A query update, so a read-only company cannot
  stop the deploy.
- **Tests:** fleet `BookableVehicleTest` (hand-entered starts bookable and
  the form saves the switch; GPS vehicles start not bookable and a
  manager's choice survives the next sync; an inactive vehicle is never
  bookable). Results: see the change-log entry.
- **Next:** B2 (bookings table, model, policy, permissions,
  `VehicleBookingService` request/approve/refuse/cancel).

### B2 Bookings: request and decide — 2026-12-14

- **What:** table `logistics_vehicle_bookings` (Fleet migration
  `2026_12_14_000002`; CHECK `ends_at > starts_at` on PostgreSQL and
  MySQL), booking settings on `fleet_company_settings` (migration
  `000003`: auto-approve hours, maximum hours, no-show minutes, SMS), both
  listed in `hasMigrations`. Enums `BookingState` (requested, approved,
  in_use, returned, refused, cancelled, no_show; `holdingVehicle()` =
  approved and in use) and `BookingPurpose`. Model `VehicleBooking`
  (company, requester, state, decision fields not fillable), factory,
  policy (subject `vehicle::booking`; update and delete always false:
  bookings change only through the service), Shield resource entry with
  `approve` and `manage` beside `view_any`, `view`, `create`.
- **One writer:** `Fleet\Services\VehicleBookingService` (request,
  approve, refuse, cancel, `approversFor`, `mayDecide`, `mayManage`).
  Every check is repeated there (membership of the vehicle's company first,
  Fleet switched on, the permission in that company), because the
  super-admin `Gate::before` skips policies. 20 requests per person per
  hour. Approval locks the vehicle row, then the booking, and re-checks the
  clash, so two approvals of one slot cannot both pass.
- **One availability rule:** `VehicleAvailability::clashFor()` (holding
  bookings, then off-the-road periods, then registered checks). Logistics
  registers a `trip` check (`busyWhen('trip', ...)`) in its provider;
  Fleet never names a Logistics class. Periods are half-open: a booking
  ending at 12:00 and one starting at 12:00 do not clash.
- **VB1/VB4:** approvers are the requester's manager (Employee
  `parent_id`) when that person may approve, else every member who may.
  Nobody approves their own booking unless they are the only approver;
  then `self_approved` is stored.
- **Notices:** in-app (database) notifications, bodies escaped with `e()`.
- **Deviations from §4:** settings live on `fleet_company_settings`, not
  `logistics_company_settings` (Fleet works without Logistics, VB10); the
  purpose list is fixed in code, not per company; no Draft state (a
  request is made in one step); email and SMS notices deferred to B5; the
  resource is registered but hidden from navigation until B3 builds the
  screens.
- **Tests:** fleet `VehicleBookingTest` (permissions generated; request
  tells approvers; not bookable and other company refused; overlap and
  off-the-road refused, touching ends allowed; one slot granted once;
  manager then fallback approvers; self-approval only when alone;
  reasons for refuse and cancel; auto-approve; period checks). Results:
  see the change-log entry.
- **Found by the tests:** `LogisticsServiceProvider` boots where Logistics
  is not installed, so the registered trip check queried a missing
  `logistics_trips` and stopped every booking in a Fleet-only company. The
  check now asks `LogisticsAccess::enabledFor()` first (pinned by
  logistics `Dispatch/TripBookingClashTest`).
- **Next:** B3 screens (book, my bookings, to review, vehicle tab).

### B3 Booking screens — 2026-12-14

- **What:** the bookings resource is in the Fleet menu. "Book a vehicle"
  (`CreateVehicleBooking`, form `VehicleBookingForm`): dates, purpose,
  destination, reason, driver, passengers, and a vehicle list filled only
  by `VehicleBookingService::freeVehicles()` (bookable, no clash: the same
  rule the request and approval check). Saving calls `request()`; refusals
  land on the field and as a notice. List `ListVehicleBookings` with tabs
  My bookings, To review (badge) and All; the last two only for someone
  who may review in the current company. Row actions Approve (keep or
  change to another free vehicle, optional note), Refuse (reason), Cancel
  (own: confirm; someone else's: reason), each shown and run through the
  service (`mayDecide`, new `mayCancel`/`isOwnBooking`, so the button and
  `cancel()` share one rule). "Book this vehicle" on a bookable vehicle's
  page opens the form with it preselected. Seven languages.
- **Also:** the resource reads memberships through
  `TenantRoleResolver::membershipIds()`, no longer the table directly.
- **Deviations from the mockup:** no booking number yet (VB/2026/0042);
  no "Save as draft" (no Draft state, B2); no "who reviews it" side panel
  or company rules panel; the vehicle page's Bookings tab moves to B5
  with the calendar. Licence warning (VB5) waits for B4, with drivers.
- **Tests:** fleet `VehicleBookingScreensTest` (form offers only free,
  bookable vehicles and saves a request; staff see only their own, no
  Approve; an approver approves from the list and a blank refusal reason
  is refused with the service's message). Results: see the change-log
  entry.
- **Next:** B4 pick-up and return.

### B4 Pick-up and return — 2026-12-14

- **What:** `VehicleBookingService::checkOut()` (approved to in use) and
  `checkIn()` (in use to returned), both only for the person who booked or
  someone who manages bookings in that company (`mayHandOver()`, which the
  Pick up and Return row actions also use). Odometer required (km, one
  decimal), fuel optional (0-100 %).
- **Guards (why):** pick-up opens at most 60 minutes before the start
  (`PICKUP_OPENS_MINUTES`), so a vehicle is not taken a day early while
  another booking still holds it. The pick-up reading may not be below the
  vehicle's last recorded return, and the return reading not below the
  pick-up reading: either would make the distance driven wrong (VB9 needs
  km per booking). Damage needs a note.
- **VB8:** on damage, when Maintenance is installed and granted to the
  booking's company and the vehicle is linked to that company's equipment
  with a team, a corrective maintenance request is opened in that company
  (equipment read past the scopes, filtered by company; the note escaped)
  and its id stored on the booking. Otherwise nothing is created. Either
  way the fleet keepers (managers, else approvers) get an in-app notice.
- **Deviations:** no photos yet (upload rules in §4 apply when they come,
  B5); the licence warning (VB5) moves to B5 with the calendar; the
  vehicle's own odometer is not updated (the vehicle has no such column;
  readings live on bookings).
- **Tests:** fleet `VehicleBookingTest` B4 cases (pick-up and return
  recorded; colleague, too early, missing or low odometer and fuel out of
  range refused, a manager may record it; return below pick-up and damage
  without a note refused; damage notifies keepers without Maintenance;
  damage opens a corrective request on linked equipment). Results: see
  the change-log entry.
- **Next:** B5 calendar, no-show and late-return command, vehicle
  Bookings tab, email notices, photos, licence warning.

### B5 (part 1) Follow-up and vehicle Bookings tab — 2026-12-14

- **What:** `fleet:booking-follow-up`, every 15 minutes
  (`FleetServiceProvider`, only while Fleet is installed), runs
  `VehicleBookingService::markNoShows()` and `reportLateReturns()`.
  - No-show (VB6): an approved booking not picked up within the company's
    `booking_no_show_minutes` (default 60) of its start becomes no-show,
    which frees the vehicle; the person who booked is told.
  - Late return: a booking still in use after its end tells the driver and
    the fleet keepers once (`late_return_notified_at`, new column,
    migration `2026_12_14_000004`); the booking stays in use.
  - Both are conditional query updates (the run has no user; a pick-up at
    the same moment wins; nothing is marked twice) and skip companies with
    Fleet switched off.
- **Vehicle page:** a read-only Bookings tab (`BookingsRelationManager`)
  with dates, who, purpose, status, distance driven and damage; shown only
  to someone who may review bookings in the vehicle's company
  (`mayReview`), because it lists other people's bookings.
- **Tests:** fleet `VehicleBookingTest` follow-up cases (no-show after the
  company's minutes and the vehicle freed, another company's longer
  setting respected, second run marks nothing; late return told once to
  driver and keeper; switched-off company left alone);
  `VehicleBookingScreensTest` (tab for reviewers only, distance shown).
  Results: see the change-log entry.
- **Email (VB7):** every booking notice also goes by email
  (`BookingNoticeMail`, body escaped) through `CompanyMailer::deliver()`
  with the booking's company, so a company with its own mail server sends
  from it. A mail failure is reported and never stops the booking. SMS
  (company provider, `booking_sms`) is not built yet.
- **Licence (VB5):** someone who will drive themselves ("I need a
  driver" off) must, in a company that keeps driver records, be an active
  driver linked to their employee record whose licence is valid when the
  booking ends (`Driver::isLicenseExpired()`, the existing rule); the
  driver is stored on the booking. A company with no driver records is not
  blocked, only reminded on the form. A licence with no expiry on record is
  accepted.
- **Calendar:** Vehicle bookings › Calendar (`BookingCalendar`, a page of
  the bookings resource, so no page permission to forget), widget
  `BookingCalendarWidget` on Full Calendar. The base widget's Edit/Delete
  and select handlers are switched off, and drag/resize call only the
  service (below), because the base versions save a booking without
  `VehicleBookingService`.
  Events and clicked records come from
  `VehicleBookingResource::getEloquentQuery()` (own bookings, or all for a
  reviewer), current company only.
- **Booking settings:** Fleet › Configurations › Settings now has a
  Bookings section (approve at once up to N hours, longest booking,
  no-show minutes 15-480, SMS on/off). B2 created the columns but no
  screen edited them. Saved through the page's validated form, this
  company only.
- **SMS (VB7):** sent only when the company switched booking SMS on and
  has its own active SMS provider (never DEKA's MSG91), to the mobile
  number on the person's employee record in that company.
- **Drag to reschedule:** `VehicleBookingService::reschedule()`, called by
  the calendar's drag and resize (refused moves snap back). **VB13,
  confirmed by the owner 2026-12-14:** only someone who manages
  bookings in that company moves a booking, only while requested or
  approved, through the same period and clash checks under the vehicle
  lock; the person who booked is told. Staff cancel and book again,
  because an approved booking moved by its requester would skip the
  approver. Dragging is offered only to booking managers.
- **Photos:** up to four on pick-up and four on return (`photos_out`,
  `photos_in`, migration `2026_12_14_000005`). Stored only by
  `VehicleBookingService::storePhoto()`: the person who may hand over,
  type read from the content (JPEG, PNG or WebP, 8 MB), our own random
  name under the company's storage prefix; `checkOut()` / `checkIn()`
  accept only paths `isPhotoPath()` recognises, so a forged path such as
  `../../.env` is refused. The vehicle's Bookings tab lists them as
  escaped links. B5 is complete.
- **Next:** B6 (Fleet figures in Logistics, dashboard tiles).

### B6 Fleet figures and Overview tiles — 2026-12-14

- **Fleet figures (Logistics WP-25):** `Logistics\Services\FleetKpis`
  reads picked-up bookings (in use or returned) of the period's vehicles,
  company-scoped. A day a booking used the car is deployed, as a trip day
  is; a booking picked up in the period adds its distance (odometer in -
  out) to the vehicle's km (`booking_km`, `bookings` in the counts). A
  booking driven between two trips is taken out of the odometer gap, so it
  is never empty running; only a booking whose readings sit inside the gap
  counts, so a wrong reading cannot remove more than the gap. Booking time
  is not trip time: productive time is unchanged (agent default, it measures
  delivery work). Logistics reads Fleet here; Fleet never reads Logistics.
- **Overview:** `Fleet\Filament\OverviewCard` on the All tab and under
  Operations (requests waiting, vehicles out now, late returns, and a
  six-month chart of bookings picked up), with requests waiting and late
  returns in Needs attention. Only for a booking reviewer of the current
  company (`mayReview()`: membership, the Fleet switch, approve or manage),
  counted through `VehicleBookingResource::getEloquentQuery()` narrowed to
  that company. Registered in `FleetServiceProvider::packageBooted()`
  (keyed, so a second boot replaces it); the Overview section only when
  Invoices' registry exists, since Fleet does not depend on Invoices.
- **Fix found by the B6 test:** `mayReview()` asked the Fleet switch only
  through `mayManage()`, so an approver still passed after the company
  switched Fleet off. The bookings list was safe (its query adds the
  switch), but the Overview card and the vehicle's Bookings tab rely on
  `mayReview()` alone. It now asks the switch first, for both branches.
- **Translations:** every booking screen, notice, error and setting from
  B2 to B6 is in the seven languages (en, fr, es, pt_BR, ar, ru, sw).
- **Not done (needs the owner):** GPS steps T1-T6 wait on TQ1-TQ8. No
  browser check of the booking screens has been run yet. VB13 was
  confirmed by the owner on 2026-12-14 ("VB13 confirmed, ship it as a
  hotfix"); B1-B6 shipped as hotfix v1.21.14 (Fleet 1.1.0, Logistics
  1.12.0).


### T1-T6 GPS providers and VB12 — 2026-12-15

- **Why:** plan 03 §5 (WP-26) and the owner's decisions of 2026-12-10
  (TQ5-TQ8, "HTTPS, HTTP opt-in") and 2026-12-15 (T2 both PILOT versions,
  TQ7 order, TQ4 Wialon plate field, TQ3 ProTrack365 without asking the
  vendor and iTrackCare off, VB12 a warning only).
- **How (T1):** `Fleet\Contracts\TelematicsDriver` (test connection,
  vehicles, positions, distance, capabilities), one driver per platform
  under `Fleet\Services\Telematics\`, chosen only by
  `TelematicsDrivers::for()`. Today's PILOT v2 request is pinned by a test
  (`PilotV2Driver`) and `PilotClient` stays as a thin wrapper for old
  callers. `TelematicsFleetSync::syncFleet()` is the one writer of GPS
  fields: agent id, then device id, then plate, inside the company; GPS
  owns name, ids, plate and last position; a vehicle the platform no
  longer lists is deactivated, never deleted (only vehicles carrying a
  GPS id; an empty list deactivates nothing); a match on a deleted vehicle
  is skipped; new vehicles are not bookable (VB11). Each run is a
  `fleet_telematics_runs` row (counts, status, a translated reason; no
  secret, URL or platform text).
- **How (T2):** PILOT v2/v3 select on the GPS form
  (`telematics_options.api_version`, missing = v2, so every existing
  company is unchanged), only that version's fields. v3 signs in with a
  long-lived token (POST `/api/v3/auth/token`), sends `X-Node` when the
  node is not 0, re-signs once on 401 under a lock, and asks distance in
  pieces of at most 31 days. v3 accepts only PILOT's own servers over
  HTTPS (`TelematicsAddress::PILOT_DOMAINS`). A changed GPS setup is saved
  only after its connection test passes; a failed test saves nothing.
- **How (T3, T4):** Wialon Hosting (`WialonDriver`, read-only token in the
  password field, units with counters and profile fields, plate from
  `registration_plate` or `telematics_options.plate_field`, sign in again
  once on errors 1/1011, back off on 1003/10). ProTrack365
  (`ProTrackDriver`: signed sign-in, token shared per account under a
  lock, devices, track, mileage in pieces of at most 7 days on half
  hours, back off on 10009). Both on fixed hosts; plain HTTP only for the
  ProTrack family with the company's own `allow_http` switch and a
  warning. iTrackCare uses the same connector but is not offered
  (`TelematicsProvider::isOffered()`) until its certificate is fixed.
- **How (T5):** `fleet:telematics-sync` daily at 02:30 and
  `--positions` every 15 minutes queue `SyncTelematics` per company with
  Fleet on and GPS set up (unique per company and kind; skipped for a
  read-only company; released 15 minutes on "too frequent"). "Sync now"
  on the GPS settings page works for every platform. Positions are stored
  in `fleet_vehicle_positions` (one per vehicle and time) and pruned after
  90 days by the daily run.
- **How (T6):** Logistics migration `2026_12_15_000010` adds
  `logistics_trips.actual_distance_km` (not fillable).
  `DispatchService::complete()` queues `FillTripDistance` after commit; it
  reads the trip and vehicle past the scopes by key, asks
  `TelematicsFleetSync::distance()`, checks `CompanyWrites::assertAllowed()`
  and writes once by a conditional update. `FleetKpis` counts it only for a
  trip without odometer readings. Planned distance is not part of this
  slice (lg-inventory-routes).
- **How (VB12):** a stored position that moved 0.5 km or more since the
  previous one is flagged `without_cover` when
  `VehicleAvailability::isAccountedFor()` finds no booking or trip.
  Logistics adds trips (finished ones too) through the new
  `usedWhen('trip')`; Fleet never reads trips. Fleet's Needs attention
  lists "moved without a booking or trip" for the last 7 days, only to
  booking reviewers of the current company and only when there is one.
- **Security checked:** SSRF (fixed hosts; PILOT v3 allow-list; PILOT v2
  refuses private, reserved, loopback, numeric and userinfo addresses,
  plus a DNS check on save), HTTPS only except the opt-in, no credentials
  or tokens in errors, logs or runs (tokens cached encrypted), the
  settings page and Sync now re-check `TelematicsFleetSync::mayManage()`
  (membership, Fleet grant, `page_fleet_manage_settings` in that company),
  every call uses the record's company settings, jobs skip a read-only
  company.
- **Benefit:** companies on PILOT v3, Wialon or ProTrack365 can connect;
  trips get GPS km where no odometer was entered; managers see vehicles
  used without a booking.
- **Trade-off / risk (assumptions to check against a real account):**
  PILOT v3's distance object has no documented field, so the first numeric
  `distance`/`total`/`km`/`mileage`/`value` is read; Wialon distance is
  summed from the message track (`messages/load_interval`), not a trips
  report, so it can differ slightly from Wialon's own report; ProTrack
  mileage is assumed to be km; PILOT v2 now also deactivates vehicles the
  platform stopped listing (it used to leave them); a deactivated vehicle
  is not re-activated by a later sync; a VB12 flag is set when the
  position is stored, so a booking entered afterwards does not clear it.
  None of the three new platforms has been tried against a real account.
- **Translations:** every new text in en, fr, es, pt_BR, ar, ru, sw;
  `services/pilot-client.php` replaced by `services/telematics.php`.
- **Verification actually run** (database `aureuserp_testing_fleetgps`,
  Sail image, focused files only): fleet `TelematicsDriversTest`,
  `TelematicsSyncTest`, `TelematicsSettingsTest`,
  `CompanyScopingInvariantsTest` (count 6 to 8): 41 passed (200
  assertions). Then fleet `TelematicsDriversTest` (after the iTrackCare
  change), `FleetModuleTest`, `BookableVehicleTest`,
  `VehicleBookingScreensTest`; logistics `Dispatch/TripGpsDistanceTest`,
  `Dispatch/TripBookingClashTest`, `Dispatch/DispatchServiceTest`,
  `Reports/FleetUtilisationTest`, `Foundation/FleetHandoverTest`; support
  `Plugins/MigrationRegistrationTest`: 76 passed, 1 failed (353
  assertions); the failure was the pinned two-item Needs attention list in
  `VehicleBookingScreensTest`, fixed by listing the GPS item only when its
  count is above 0. Re-run of `VehicleBookingScreensTest` and
  `TelematicsSyncTest`: 17 passed (107 assertions). Pint run on every changed PHP file; `php -l`
  on every changed PHP and locale file. Not run: the full Fleet and
  Logistics suites, and no browser check.
- **Rollback:** revert the files; roll back fleet migrations
  `2026_12_15_000001`/`000002` and logistics `2026_12_15_000010` (drop the
  two tables and the column). Existing PILOT v2 settings keep working
  because a missing `api_version` means v2.
