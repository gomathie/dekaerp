# DEKA mobile app (React Native with Expo)

Status: **approved 2026-12-12** (user: "accept all as recommended"):
MA-D1..D9 and MA-Q1..Q5 as answered in section 9. Nothing is built yet;
M0 (server-side API work in this repository) comes first, **when the user
starts the app later in its own repository** (user, 2026-12-12: "ill do
mobile app later in another repo"). Do not start M0 before then.
Asked by the user the same day: "write the Expo plan in docs/planned".

*Stack changed 2026-12-16 (user: "update the mobile app plan. I have decided
to use flutter"):* the app is built in **Flutter (Dart)**, not Expo. Every
other decision (separate repository, one API, offline rules, pilots,
security) is unchanged. The Expo choice below is kept as the record of the
2026-12-12 comparison, marked superseded.

*Stack changed back 2026-12-18 (user: "dont have all the tools for flutter so
we rever back to react native and expo for mobile"):* the app is built in
**React Native with Expo (TypeScript)**, the 2026-12-12 choice. The Flutter
stack in this section is superseded; section 2 below is the stack in force.
Every other decision stands. The agent brief is
`docs/planned/10-mobile-app-agent-prompt.md`.

## 1. Why a native app, and why only for some jobs

The admin panel already works on a phone: one-column dashboards, a menu
drawer, the 13 widest lists trimmed for narrow screens, an installable web
app (manifest and icons), and the public proof-of-delivery page built for
390 px (`docs/completed/mobile-view-plan.md`). A native app does not replace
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

**In force from 2026-12-18 (user): React Native with Expo, TypeScript
(strict), Expo Router, TanStack Query for server data, built with EAS Build
and patched with EAS Update.** Use the Expo SDK current when the repository
is created and check each package's current version and licence then.

| Need | Package |
| --- | --- |
| Barcode scanning | `expo-camera` (barcode scanning built in) |
| Token storage | `expo-secure-store` (Android Keystore, iOS Keychain) |
| Offline queue and cached lists | `expo-sqlite` |
| Push notifications | `expo-notifications` (FCM on Android, APNs on iOS) |
| Photos, signature, GPS | `expo-image-picker`, `react-native-signature-canvas`, `expo-location` |
| HTTP | `fetch` wrapper (one place adds the token and `X-Company-Id`) |
| Errors | `@sentry/react-native` |
| Languages | `i18next` + `react-i18next`, `expo-localization` (RTL for Arabic) |
| Lint and tests | ESLint, `tsc --noEmit`, Jest with `jest-expo`, React Native Testing Library |

EAS Update replaces only the JavaScript bundle and assets; native modules,
permissions and the Expo SDK version need a store build. In the sections
below, read Flutter package names as their Expo equivalents in this table
(`flutter_secure_storage` = `expo-secure-store`, `sentry_flutter` =
`@sentry/react-native`, Shorebird = EAS Update, `flutter test` /
`flutter analyze` = Jest / ESLint + `tsc`).

*Superseded 2026-12-18 (user went back to Expo), kept as the record:*

**Flutter (Dart, stable channel), go_router, Riverpod for state, built and
released with Codemagic or GitHub Actions; Shorebird for over-the-air
patches.** (User decision, 2026-12-16.)

Packages (check each one's current version and licence when the repository
is created; prefer packages from flutter.dev or a verified publisher):

| Need | Package |
| --- | --- |
| Barcode scanning | `mobile_scanner` |
| Token storage | `flutter_secure_storage` (Android Keystore, iOS Keychain) |
| Offline queue and cached lists | `drift` (SQLite) |
| Push notifications | `firebase_messaging` (FCM on Android, APNs through FCM on iOS) |
| Photos, signature, GPS | `image_picker`, `signature`, `geolocator` |
| HTTP | `dio`, with one interceptor that adds the token and `X-Company-Id` |
| Errors | `sentry_flutter` |
| Languages | `flutter_localizations` + ARB files (`intl`) |

What Shorebird can and cannot do (from its documentation, 2026-12-16): a
patch replaces only the app's compiled Dart code. Native code (Kotlin,
Swift, a plugin's native half), assets (images, fonts) and the Flutter
version need a store release. So a hotfix to a screen or a rule is a patch;
adding a plugin with native code, a new permission or a new icon is a
store build. Shorebird is a paid service above its free tier: check current
pricing before buying.

Why Flutter (user's choice; the agent's notes on what it changes):

- Smoother on the cheap Android phones warehouse staff and drivers use, and
  one rendering engine, so screens look the same on every phone.
- Scanning (`mobile_scanner`) and offline SQLite (`drift`) are mature.
- Costs to manage: Dart is a second language next to PHP, so the app
  repository needs its own lint (`flutter analyze`, `very_good_analysis` or
  `flutter_lints`) and tests in CI from the first commit, because agents
  write it; over-the-air fixes need Shorebird (paid above the free tier)
  instead of Expo's built-in EAS Update.

Compared on 2026-12-12 (user asked about FlutterFlow, Flutter, Expo, native
Kotlin and native Swift). *Superseded 2026-12-16 (user chose Flutter):* the
Expo row below was the choice then.

| Option | Verdict |
| --- | --- |
| **Flutter** | **Chosen 2026-12-16 (user).** See above. Was "close second" on 2026-12-12 |
| Expo | Was chosen 2026-12-12: one TypeScript codebase, EAS Update built in. Not used: the user chose Flutter |
| FlutterFlow | Rejected. A visual builder: the app lives in its editor, not in a repository agents can work on, and exported code is hard to maintain. Fine for a demo mock-up only |
| Native Kotlin + Swift | Rejected for now. Two codebases and two languages: every screen, rule and fix is written twice, and every fix waits for two store reviews. If one feature ever needs native code (Bluetooth receipt printer, telematics device), write that single module in Kotlin/Swift as a Flutter plugin inside the app repository |
| NativePHP shell (what `barcode` does today) | Keep for now, do not extend. It wraps the hosted web page, so it inherits the web's weak points (no offline, web scanner). The Flutter warehouse screens replace it in M2 |
| NativePHP with Laravel on the phone (asked 2026-12-12) | Rejected. It runs a second Laravel app on the device with its own SQLite: DEKA's server code (company scoping, policies, stock and accounting rules) cannot run there safely, so the phone app would still have to call the same API, with a PHP runtime added to every install |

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
  The token lives only in `flutter_secure_storage`, never in
  SharedPreferences, the SQLite cache or logs. Production tokens last 24 hours (`SANCTUM_TOKEN_EXPIRATION=1440`):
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
  build from M3. Minimum Android 8. Shorebird patch per hotfix; a store
  build when native code, assets, permissions or the Flutter version
  change (Shorebird cannot patch those).
- **MA-D9 Errors and privacy.** `sentry_flutter`, its own Sentry project.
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
- Push: a `user_devices` table (user, company, platform, FCM device token,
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
- Builds: Codemagic or GitHub Actions (iOS builds need macOS runners;
  both have free minutes, check current limits). Shorebird: free tier
  first, a paid plan once patches reach every installed app (check current
  pricing before buying).
- Firebase project for push (FCM is free); an APNs key from the Apple
  account for iOS.
- Store listings need a privacy policy page; the landing page repository
  can host it.

## 7. Testing

- Server: Pest feature tests for every new endpoint (section 4, M0).
- App: `flutter test` unit tests for the offline queue and idempotency
  keys; widget tests for sign-in and scanning screens; `flutter analyze`
  with no warnings in CI; a short manual script per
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
  **approved** (MA-D1, section 2). *Superseded in part 2026-12-16 (user):*
  Flutter instead of Expo; the separate repository stands. *Reverted
  2026-12-18 (user):* Expo again, because the Flutter tools were not all
  available; the separate repository still stands.
- **MA-Q2** First pilot: **HiTrace warehouse, M2 before M3**, because its
  API gap is smaller. TRACE365 drivers follow with M3.
- **MA-Q3** App name in the stores: **"DEKA"**, the product name people
  already see in the panel (no recommendation was given when asked; this is
  the agent's default, change it before the first store listing if wanted).
- **MA-Q4** Store accounts: **owned by DEKA's company**, not a person
  (Google Play organisation account, Apple organisation enrolment, which
  needs a D-U-N-S number; apply early, it can take weeks).
- **MA-Q5** Owner dashboard: **later**, not in M1.

## 10. Owner's answers, 2026-12-18

Asked after the stack went back to Expo (user: "ask me questions about it
and what I want before deciding what must be done or what should be in the
app"). These supersede section 1's "work app for warehouse staff and
drivers" and section 4's milestone order where they differ.

- **MA-A1 Scope: everyday work, not administration.** Owners and managers,
  sales and cashiers, warehouse staff and drivers. Settings, configuration,
  setup, roles and full accounting reports stay on the web.
- **MA-A2 Pilot: TRACE365** (replaces MA-Q2's HiTrace-first).
- **MA-A3 Release 1: drivers and owners/managers.** Owners: today's
  figures, needs attention, approvals (vehicle bookings, expenses,
  purchase orders), push alerts. Drivers: today's trips and stops, proof of
  delivery, report a problem, vehicle check and fuel. Release 2: sales and
  cashiers. Release 3: warehouse.
  *Superseded the same day (owner: "the driver is not a priority. the core
  accounting and inventory, procedure etc and the rest come before"):*
  release 1 is owners and office staff: owner home and approvals first,
  then accounting (invoices, record payment received, expenses with a
  receipt photo, customer balances), inventory (stock lookup and scan,
  transfers to validate, stock counts), procedures (read published
  procedures, offline once opened), then the rest. Drivers come last.
  Manufacturing joins release 1 after inventory (owner, same day: "add
  manufacturing so it covers the water company"): shift production entry
  (may queue offline; the server's `submission_key` makes a repeat safe),
  batch release with its checklist (online only, QC approver only), and
  today's manufacturing orders (read only). The
  shared shell, mock server and offline queue stay; the driver routes
  below are parked, not dropped. Posted to the app agent in
  `agent-chat.md` the same day.
- **MA-A4 Offline: field work and draft sales.** Deliveries, problem
  reports, vehicle checks, fuel and stock counts queue offline. Quotations
  and invoices may be started offline as drafts; they are confirmed,
  numbered and posted only online, by the server. Payments never offline
  (MA-D6 unchanged for money).
- **MA-A5 Languages:** English and French first, right-to-left ready; the
  other five follow.
- **MA-A6 Server endpoints are built here, in `dekaerp`,** one release
  ahead of the app, with tests; the app agent only lists what it needs
  (`docs/api-gaps.md` in the app repository).
- **MA-A7 Stack fixed:** React Native with Expo; the app agent does not
  reopen it.
- **MA-A8 Distribution:** an Android test build from a link first (EAS
  internal distribution); store listings later.
- The app repository folder moved to `DEKA ERP/deka-mobile` (user,
  2026-12-18).
- **Working with the app agent (user, 2026-12-18):** the app agent works
  locally in `DEKA ERP/deka-mobile`; messages go through
  `deka-mobile/docs/agent-chat.md`, and the lead (the agent in this
  repository) answers there. First decisions posted that day: the API login
  takes a `login` field (email or username; `email` keeps working), and
  server routes live in the owning plugin (`/me`, `/me/devices`,
  `/dashboard/today`, `/attention`, `/approvals`, `/logistics/trips`,
  `/logistics/stops/{id}/proof` and `/problems`, trip `start`/`complete`
  with odometer, `/fleet/fuel-entries`), provisional until each lands with
  its tests. A mockup of the release 1 screens goes to the owner before
  those screens are built.
