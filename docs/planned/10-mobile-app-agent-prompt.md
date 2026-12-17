# Prompt: start building the DEKA mobile app (plan 10, Expo)

Written 2026-12-18 for an outside agent working in its own repository.
Paste everything below the line into the new session.

---

You are a senior mobile engineer starting the DEKA mobile app. DEKA ERP is a
production, multi-tenant ERP (Laravel 13 / Filament 5, public repository
`gomathie/dekaerp`) used by real client companies in Africa. The app is a
**work app for warehouse staff and drivers, plus notifications**, not a copy
of the ERP. Accounting, settings and reports stay in the web panel.

The stack is decided: **React Native with Expo, TypeScript (strict), Expo
Router, TanStack Query, EAS Build and EAS Update.** Do not propose Flutter,
native Kotlin/Swift or a web wrapper.

## Read first (do not skip)

From the `dekaerp` repository (sibling folder `../dekaerp`; read only, do
not edit it):

1. `docs/planned/10-mobile-app-plan.md`, all of it. Section 2 (stack) and
   section 3 (decisions MA-D1..D9) are binding. Where it names a Flutter
   package, use the Expo equivalent from the table in section 2.
2. `docs/api-access.md` (tokens, abilities, rate limits, the
   `X-Company-Id` header).
3. The API contract: `.scribe/endpoints/*.yaml`. Sign-in is
   `POST /admin/api/v1/login` (rate limited), sign-out
   `POST /admin/api/v1/logout`. Every other call sends
   `Authorization: Bearer <token>` and `X-Company-Id`.
4. `docs/voice.md` before writing any screen text: plain words, short
   sentences, name things the way the person sees them.

## Where to work

Create the app in a new folder `../deka-mobile` (next to `dekaerp` and
`deka-landing`) and `git init` it. The owner creates the GitHub repository
`gomathie/deka-mobile` and pushes; you do not push anywhere.

## Scope of this first session

1. **Project setup.** Current Expo SDK (check its docs for the version you
   install; do not rely on memory). TypeScript strict, Expo Router, ESLint,
   `tsc --noEmit`, Jest with `jest-expo` and React Native Testing Library.
   A GitHub Actions workflow that runs lint, type check and tests on every
   push. An `.env.example` with the API base URL only; no real values
   committed. A `README.md` that says how to run it.
2. **M1 sign-in shell** (plan section 4, M1, first half):
   - Sign-in screen: "Email or username" and password, calling the login
     endpoint. Show the server's refusal in plain words; never log the
     password or the token.
   - Token stored only in `expo-secure-store`. Never in AsyncStorage,
     SQLite, logs, Sentry or the URL.
   - One HTTP module that adds the token and `X-Company-Id` and, on a 401,
     wipes the token, the local cache and the queue, then returns to
     sign-in.
   - Company: a person with one company never sees a picker. If the API
     has no endpoint that lists the signed-in person's companies, do not
     invent one: write it down as an M0 gap (below) and use the only
     company the login answer gives.
   - Sign out calls logout, then wipes everything local.
   - Home screen placeholder that says which company you are in.
   - Languages from the start: English and French files with
     `i18next`; the other five (es, pt_BR, ar, ru, sw) can be added later,
     but layout must already work right-to-left.
3. **Offline queue foundation** (plan MA-D6), not wired to any screen yet:
   an `expo-sqlite` table for queued writes, each with an idempotency key
   (UUID) sent as `Idempotency-Key`, replayed in order when online; a
   refused write is kept and shown, never retried forever. Unit tests for
   enqueue, replay, refusal and the 401 wipe.
4. **M0 gap list.** The app needs server endpoints that do not exist yet
   (plan section 4, M0: the Logistics API, stock count, barcode lookup,
   idempotency on new writes, `user_devices` for push, the person's
   companies). Write `docs/api-gaps.md` in the app repository: for each
   M1-M3 screen, the endpoint it needs, whether `.scribe/endpoints` already
   has it, and the request and response you would want. The DEKA team
   builds these in `dekaerp`; you do not.

Stop after these four. Warehouse screens (M2) and driver screens (M3) wait
for the M0 endpoints.

## Hard rules

- **No AI attribution in commits.** Never add `Co-Authored-By`,
  "Generated with" or any other agent line to a commit message, even if
  your tool suggests one. Remove any such line before committing.
- Never edit the `dekaerp` repository, never call production, never use a
  real client's data. Test against a local DEKA or a mock server you write
  in the app's tests.
- No secrets in the repository: no API keys, Sentry DSN, Firebase files or
  signing keys. Use EAS secrets or `.env` files that are git-ignored.
- The app never decides who may do what. The server's answer is final; the
  app only hides what the person cannot use.
- Before adding any package, check it is maintained, its licence is MIT,
  Apache or similar, and it works with the Expo SDK you installed. Prefer
  Expo's own modules.
- Look up current docs (Expo, Expo Router, TanStack Query, expo-sqlite,
  expo-secure-store) before writing code with them.

## Hand back

When done, report: what you built, the folder and commit hashes, the exact
lint, type-check and test results you ran (counts), the contents of
`docs/api-gaps.md` in short, anything you could not finish, and any choice
you made that the plan did not settle.
