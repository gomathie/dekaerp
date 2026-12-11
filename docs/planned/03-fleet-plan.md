# Fleet: vehicles, drivers, GPS tracking and vehicle bookings

Status: **planning**. Plan drafted 2026-12-05 (user: "this plugin should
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
| B1 | `VehicleAvailability`, off-the-road periods, Bookable switch | F0 | partly done 2026-12-11: `VehicleAvailability`, `logistics_vehicle_downtimes` (`VehicleDowntime`, `VehicleDowntimeService`) and the Off the road / Back in service actions were built in Fleet by Logistics WP-25 (plan 07 §6c, K5); the Bookable switch is still todo |
| B2 | Bookings model, policy, permissions, request and decide | B1 | todo |
| B3 | Booking screens | B2 | todo |
| B4 | Pick-up and return, damage to Maintenance | B3 | todo |
| B5 | Calendar, no-show and late-return command | B3 | todo |
| B6 | Fleet figures integration, dashboard tiles, translations | B5 | todo |
| T1-T6 | GPS providers (§5) | F0 | planned; TQ1-TQ8 open |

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
| TQ1 | PILOT | How is a v3 Bearer token obtained (endpoint, lifetime, renewal)? Please send the full v3 Swagger list, especially vehicles, mileage, trips and drivers. |
| TQ2 | PILOT | Is v2 being retired, and if so, when? Which of `/api/CRIT/api.php` and `/api/api.php?cmd=` is current? |
| TQ3 | ProTrack365 | Does the API answer over HTTPS? Which account types may use it, and what are the request limits? |
| TQ4 | Wialon / clients | Do our clients use Wialon Hosting or their own Wialon Local server? Which profile field holds the registration plate? |

### Decisions needed (user)

| # | Question | Recommendation |
|---|---|---|
| TQ5 | Plain HTTP: ProTrack365's docs only show `http://`, which would send the account name and a reusable signature unencrypted | HTTPS only. If ProTrack has no HTTPS, ask them before building T4. Never send credentials over plain HTTP. |
| TQ6 | Sync frequency | Fleet once a day, positions every 15 minutes, and "Sync now" at any time |
| TQ7 | Order of T2-T4 | The platform our clients use first. Without that information: PILOT v3 (existing PILOT users), then Wialon (the most widely used), then ProTrack365 |
| TQ8 | Default version for a new PILOT setup | v2 until v3 has been proven on a live account, then v3 |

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
