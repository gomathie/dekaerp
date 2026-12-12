# DEKA mobile app (Expo)

Status: **approved 2026-12-12** (user: "accept all as recommended"):
MA-D1..D9 and MA-Q1..Q5 as answered in section 9. Nothing is built yet;
M0 (server-side API work in this repository) comes first, **when the user
starts the app later in its own repository** (user, 2026-12-12: "ill do
mobile app later in another repo"). Do not start M0 before then.
Asked by the user the same day: "write the Expo plan in docs/planned".

## 1. Why a native app, and why only for some jobs

The admin panel already works on a phone: one-column dashboards, a menu
drawer, the 13 widest lists trimmed for narrow screens, an installable web
app (manifest and icons), and the public proof-of-delivery page built for
390 px (`docs/planned/mobile-view-plan.md`). A native app does not replace
that. It earns its place only where the browser is weak:

| Job | Why the browser is not enough |
| --- | --- |
| Warehouse: receive, pick, count with a scanner | Camera scanning in a web view is slow and unreliable on cheap Android phones. Warehouses often have patchy Wi-Fi |
| Driver: stops, proof of delivery, photos, signature | No signal on the road. The stop link page needs a connection for every step |
| Approvals and alerts: expense approvals, payments received, overdue invoices | The web app cannot reliably send push notifications, least of all on iOS |
| Owner glance: today's sales, cash, what needs attention | Opening the full panel on a phone to read three numbers is too much |

The first version is therefore a **work app for warehouse staff and drivers,
plus notifications**. It is not a copy of the ERP. Accounting, settings,
reports and configuration stay in the web panel.

## 2. Stack

**Expo (React Native, TypeScript), Expo Router, EAS Build and EAS Update.**

Compared on 2026-12-12 (user asked about FlutterFlow, Flutter, Expo, native
Kotlin and native Swift):

| Option | Verdict |
| --- | --- |
| **Expo** | **Chosen.** One TypeScript codebase for Android and iOS. EAS Update pushes JavaScript fixes to installed apps without a store review, which fits the hotfix release train. Agents write TypeScript reliably. Libraries cover what is needed: `expo-camera` (barcodes), `expo-secure-store`, `expo-notifications`, `expo-sqlite`, `expo-image-picker`, `expo-location` |
| Flutter | Close second. Smoother on very low-end Android. Costs: Dart, which agents write less reliably, and no built-in over-the-air updates (Shorebird is a paid extra). Revisit only if field tests on clients' phones show Expo is too slow |
| FlutterFlow | Rejected. A visual builder: the app lives in its editor, not in a repository agents can work on, and exported code is hard to maintain. Fine for a demo mock-up only |
| Native Kotlin + Swift | Rejected for now. Two codebases and two languages: every screen, rule and fix is written twice, and every fix waits for two store reviews. The performance gain does not matter for lists, forms and scanning. If one feature ever needs native code (Bluetooth receipt printer, telematics device), write that single module in Kotlin/Swift as an Expo native module |
| NativePHP shell (what `barcode` does today) | Keep for now, do not extend. It wraps the hosted web page, so it inherits the web's weak points (no offline, web scanner). The Expo warehouse screens replace it in M2 |
| NativePHP with Laravel on the phone (asked 2026-12-12) | Rejected. It runs a second Laravel app on the device with its own SQLite: DEKA's server code (company scoping, policies, stock and accounting rules) cannot run there safely, so the phone app would still have to call the same API, with a PHP runtime added to every install. Screens are Blade/Livewire in a web view, so scanning and long lists feel like the web on cheap Android phones. Younger ecosystem with fewer libraries, and some native features (its scanner) are paid add-ons. PHP knowledge is the only gain, and agents write the app either way |

## 3. Decisions (approved 2026-12-12)

- **MA-D1 Repository.** A separate repository, `gomathie/deka-mobile`,
  like the landing page (`gomathie/deka-landing`). It shares no code with
  this one, has its own CI, and an app build never touches a server deploy.
  The API contract lives here (Scribe, `.scribe/endpoints`).
- **MA-D2 One API, no shortcut.** The app talks only to `/admin/api/v1/*`
  with Sanctum tokens, exactly like any client (`docs/api-access.md`).
  Never the Supabase Data API, never a private endpoint that skips policies.
  Missing endpoints are added to the plugins' `routes/api.php` with Form
  Requests, policies and company checks, and with tests.
- **MA-D3 Company.** The app sends `X-Company-Id` on every request. A user
  who belongs to one company never sees a picker. Installation staff pick
  from `CompanyContext::allowedIds()`, the same rule as the web switcher.
- **MA-D4 Sign-in.** Username or email plus password, through the existing
  login endpoint, which returns a token with `read` and `write` abilities.
  The token lives only in `expo-secure-store`, never in AsyncStorage or
  logs. Production tokens last 24 hours (`SANCTUM_TOKEN_EXPIRATION=1440`):
  the app asks for the password again when the token expires. Phone unlock
  (biometrics) may unlock the stored token, never store the password. A
  refresh-token scheme is a later, separate decision.
- **MA-D5 Module switches.** The app shows a work area only when the
  company has that module (`PluginEntitlement`) and the user has the
  permission. The server refuses regardless; the app only hides.
- **MA-D6 Offline.** Only for the field jobs: counts, receipts, picks and
  delivery stops are queued in SQLite and sent when the phone is online.
  Every queued write carries an idempotency key, so a retry never books
  stock or a delivery twice. Reading lists offline shows the last copy with
  its time. Money (payments, invoices) is never written offline.
- **MA-D7 Languages.** The same languages as the panel (English, French,
  Spanish, Portuguese, Arabic, Russian, Swahili), right-to-left for Arabic.
  App texts are the app's own files; record data comes translated from the
  API as it already is.
- **MA-D8 Versions.** Android first (most clients' staff), iOS in the same
  build from M3. Minimum Android 8. EAS Update channel per release; a store
  build only when native code or permissions change.
- **MA-D9 Errors and privacy.** Sentry for React Native, its own project.
  No customer names, amounts, tokens or photos in events, the same rule as
  the server. Delivery photos and signatures upload to the record's company
  storage through the API, never to a third party.

## 4. Milestones

Each milestone ships to a pilot company before the next starts. HiTrace and
TRACE365 are the obvious pilots (warehouse, and logistics for TRACE365).

### M0. Groundwork (server side, this repository)

- API inventory: list what each M1-M3 screen needs and what
  `routes/api.php` already offers. Known gaps: Logistics has **no API** at
  all (shipments, stops, proof of delivery); inventories needs a count
  endpoint that books through `ProductStock` / the adjustment path, never a
  bare quantity write; barcode lookup by product, lot and package.
- Idempotency for the new write endpoints (header `Idempotency-Key`, one
  stored result per key and company). Same pattern as platform payments.
- Push: a `user_devices` table (user, company, platform, Expo push token,
  last seen), registered and removed through the API. A notification goes
  only to the record company's members, the same rule as chatter mentions
  (`ChatterNotificationService::mayBeToldAbout()`).
- Tests per endpoint: permission, module switch, another company's id
  refused, read-only company refused on write.

### M1. Sign-in shell and notifications

- Sign in, company choice for staff, sign out (revokes the token).
- Home: what needs attention for this user (the existing attention rules),
  and today's figures only for users the dashboard rules allow
  (`DashboardAccess`).
- Push notifications for approvals and payments received; tapping one opens
  the record in the web panel until the app has its own screen.

### M2. Warehouse

- Receipts, deliveries and internal transfers assigned to the warehouse:
  scan to pick, scan to receive, validate. Validate repeats
  `Operation::mayBeProcessedBy()` on the server.
- Stock count: scan location and product, enter quantity, queue offline.
- Lots and serial numbers where the product needs them.
- Replaces the NativePHP barcode shell for these flows.

### M3. Driver

- Today's trips and stops (needs the Logistics API from M0).
- Proof of delivery: recipient name, signature, photos, GPS point. Works
  offline and uploads later. The stop link page stays for drivers without
  the app.
- iOS build joins here.

### Later (not planned in detail)

Owner dashboard, expense capture with a receipt photo (`ExpenseRecorder`
rules apply), customer lookup for sales staff, Fleet vehicle checks.

## 5. Security (read as if an attacker will)

- A phone is lost or stolen: tokens expire in 24 hours, the user's Company
  Admin can disable the user (kills every token), and the app wipes its
  local queue and cache on sign-out or when the server answers 401.
- Every endpoint the app uses is a normal API endpoint: policies,
  `BelongsToCompany`, `CompanyContext::mayWriteTo()`, the read-only company
  guard and the rate limit all apply. The app never decides access.
- Queued offline writes are replayed as the signed-in user; a write whose
  user lost the permission in the meantime is refused and shown, never
  forced.
- Uploaded photos are checked by content type and size on the server and
  stored under the company prefix, as expense receipts are.
- Certificate pinning: not in M1 (it breaks on certificate renewal);
  revisit if a client asks.

## 6. Costs and accounts

- Google Play developer account: one-time USD 25. Apple Developer Program:
  USD 99 a year (from M3).
- Expo EAS: the free tier covers M0-M1. The production plan (about USD 99
  a month in 2026; check current pricing before buying) is needed once
  builds and updates are frequent.
- Store listings need a privacy policy page; the landing page repository
  can host it.

## 7. Testing

- Server: Pest feature tests for every new endpoint (section 4, M0).
- App: unit tests for the offline queue and idempotency keys; component
  tests for sign-in and scanning screens; a short manual script per
  milestone, run on a cheap Android phone of the kind pilot staff use.
- Each milestone records what could look better or be easier in
  `docs/ux-findings.md`, as for every test session.

## 8. Risks

- **The API is the bottleneck.** M2 and M3 depend on endpoints that do not
  exist. M0 is most of the work, and it lives in this repository.
- **Offline conflicts.** Two people counting the same shelf, or a delivery
  cancelled while the driver is offline. Rule: the server decides, the app
  shows the refusal and keeps the local entry for the user to redo.
- **Two release trains.** Server hotfixes and app updates must not break
  each other: API changes are additive; a field is removed only after the
  oldest supported app version stops using it.

## 9. Questions, answered 2026-12-12

User: "accept all as recommended".

- **MA-Q1** Expo and a separate `gomathie/deka-mobile` repository:
  **approved** (MA-D1, section 2).
- **MA-Q2** First pilot: **HiTrace warehouse, M2 before M3**, because its
  API gap is smaller. TRACE365 drivers follow with M3.
- **MA-Q3** App name in the stores: **"DEKA"**, the product name people
  already see in the panel (no recommendation was given when asked; this is
  the agent's default, change it before the first store listing if wanted).
- **MA-Q4** Store accounts: **owned by DEKA's company**, not a person
  (Google Play organisation account, Apple organisation enrolment, which
  needs a D-U-N-S number; apply early, it can take weeks).
- **MA-Q5** Owner dashboard: **later**, not in M1.
