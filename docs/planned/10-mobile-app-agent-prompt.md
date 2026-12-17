# Prompt: build the DEKA mobile app (plan 10, Expo)

Revised 2026-12-18 with the owner's answers (see plan 10, section 10).
Paste everything below the line into the app agent's session.

---

You are a senior mobile engineer building the DEKA mobile app. DEKA ERP is a
production, multi-tenant ERP (Laravel 13 / Filament 5, public repository
`gomathie/dekaerp`) used by real client companies in Africa.

**What the app is.** The everyday work of a business on the phone, not its
administration. Owners and managers, sales staff and cashiers, warehouse
staff and drivers use it. Settings, configuration, company setup, roles and
the full accounting reports stay in the web panel.

**Stack (fixed by the owner; do not reopen it):** React Native with Expo,
TypeScript (strict), Expo Router, TanStack Query, EAS Build and EAS Update.

## Read first (do not skip)

From the `dekaerp` repository (folder `../dekaerp`; read only, never edit
it):

1. `docs/planned/10-mobile-app-plan.md`, all of it. Section 2 (stack),
   section 3 (decisions MA-D1..D9) and section 10 (the owner's answers of
   2026-12-18) are binding. Where it names a Flutter package, use the Expo
   equivalent from the table in section 2.
2. `docs/api-access.md` (tokens, abilities, rate limits, the
   `X-Company-Id` header).
3. The API contract: `.scribe/endpoints/*.yaml`. Sign-in is
   `POST /admin/api/v1/login` (rate limited), sign-out
   `POST /admin/api/v1/logout`. Every other call sends
   `Authorization: Bearer <token>` and `X-Company-Id`.
4. `docs/voice.md` before writing any screen text: plain words, short
   sentences, name things the way the person sees them.

## Where to work

The app is in `../deka-mobile` (inside `DEKA ERP`, next to `dekaerp` and
`deka-landing`). Work was already started there (Expo project, an API
client and screens on mock data, some files not yet committed). Read it
first, keep what fits this brief, and say in your hand-back what you kept,
changed or removed. Do not push anywhere; the owner pushes to
`gomathie/deka-mobile`.

## Order of work

The pilot is **TRACE365** (logistics, investor-owned). The first release
people install is for **drivers and owners/managers**; sales and cashiers
come next, then warehouse.

> **Superseded 2026-12-18 (owner): drivers are not a priority.** Release 1
> is owners and office staff: owner home and approvals, then accounting,
> inventory and procedures, then the rest; drivers last. The order in force
> is in `10-mobile-app-plan.md` MA-A3 and in `deka-mobile/docs/agent-chat.md`.

### Release 1: drivers and owners (build now)

1. **Project setup.** Current Expo SDK (check its docs; do not rely on
   memory). TypeScript strict, Expo Router, ESLint, `tsc --noEmit`, Jest
   with `jest-expo` and React Native Testing Library. A GitHub Actions
   workflow that runs lint, type check and tests on every push. An
   `.env.example` with the API base URL only. A `README.md` that says how
   to run it and how to switch between the mock server and a local DEKA.
2. **Sign-in shell.**
   - "Email or username" and password through the login endpoint. Show the
     server's refusal in plain words; never log the password or the token.
   - Token only in `expo-secure-store`. Never in AsyncStorage, SQLite, logs,
     Sentry or a URL.
   - One HTTP module adds the token and `X-Company-Id`. On a 401 it wipes
     the token, the cache and the offline queue and returns to sign-in.
   - A person with one company never sees a company picker.
   - Sign out calls logout, then wipes everything local.
   - English and French from the start (`i18next`); the layout must
     already work right to left, because Arabic follows.
3. **Owners and managers.**
   - Today's figures: sales, cash in and out, money owed to the company.
     Only for people the server's dashboard rules allow; the app shows
     what the API returns and never computes a figure itself.
   - Needs attention: the same items as the web Overview.
   - Approvals: vehicle bookings, expenses and purchase orders waiting for
     this person; approve or refuse with a reason.
   - Push alerts (`expo-notifications`): payment received, delivery
     failed, approval waiting. Tapping one opens the screen in the app.
4. **Drivers.**
   - Today's trips and stops in order, with address and a map link.
   - Proof of delivery: recipient name, signature, photos, GPS point.
   - Report a problem: failed delivery with a reason, damage, delay.
   - Vehicle check and fuel: odometer at start and end, fuel fill-up with a
     receipt photo.
5. **Offline.** Deliveries, problem reports, vehicle checks and fuel
   entries are kept in `expo-sqlite` and sent when online, each with an
   idempotency key (UUID) sent as `Idempotency-Key`, in order. A refused
   write is kept and shown to the person, never retried forever, never
   forced. Lists show the last copy with its time.
6. **Distribution.** An Android test build installable from a link (EAS
   internal distribution). No store listings yet.

### Release 2: sales and cashiers (after release 1 is in use)

Customers and prices, quotations and invoices, payments received. Drafts
may be started offline; a draft is confirmed, numbered and posted only
online, by the server. Payments are never recorded offline.

### Release 3: warehouse

Scan to receive, pick and count, with counts kept offline.

## Server endpoints

Many endpoints the app needs do not exist yet (Logistics trips, stops and
proof of delivery; approvals; push device registration; the person's
companies; dashboard figures; idempotency). **The DEKA team builds them in
`dekaerp`; you do not.** Keep `docs/api-gaps.md` in the app repository:
for each screen, the endpoint it needs, whether `.scribe/endpoints` already
has it, and the request and response you want. Build each screen against a
mock server in the app's tests that follows that contract, so the screen
switches to the real endpoint when it lands.

## Hard rules

- **No AI attribution in commits.** Never add `Co-Authored-By`,
  "Generated with" or any other agent line to a commit message, even if
  your tool suggests one. Remove any such line before committing.
- Never edit `dekaerp`, never call production, never use a real client's
  data.
- No secrets in the repository: no API keys, Sentry DSN, Firebase files or
  signing keys. Use EAS secrets or git-ignored `.env` files.
- The app never decides who may do what. The server's answer is final; the
  app only hides what the person cannot use.
- Money is never booked offline: no payment, no confirmed invoice.
- No customer names, amounts, tokens or photos in Sentry or logs.
- Before adding a package, check it is maintained, MIT/Apache-licensed or
  similar, and works with your Expo SDK. Prefer Expo's own modules. Look up
  current docs before using a library.

## Hand back

Report: what you built, what you kept or removed from the earlier work,
commit hashes, the exact lint, type-check and test results (counts),
`docs/api-gaps.md` in short, anything unfinished, and any choice you made
that the plan did not settle.
