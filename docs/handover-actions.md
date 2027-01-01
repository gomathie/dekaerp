# What is left, and who does it

Everything below needs a person with access this session does not have -
Supabase's dashboard, Laravel Cloud, or production data. Ordered by urgency.

---

### DONE 2026-11-16 (later): e-mail works

*Fixed:* `hello@dekacentral.com` verified in SMTP2GO as a single sender; an
invitation then arrived in the user's Gmail. DEKAERP-1N and -1P resolved.
The whole `dekacentral.com` domain is now verified in SMTP2GO and the SMTP
password has been rotated (user, 2026-11-16). Nothing left on this item.

### (history) production could not send any e-mail

*Update:* an invitation sent at 14:33 UTC on 2026-11-16 failed again with the
same 550 (Sentry DEKAERP-1P), after `dekacentral.com` was added in SMTP2GO.
"Resolved" earlier the same day was premature: no new send had happened.
Check in SMTP2GO that every DNS record shows verified, that the verified
domain is in the same account as the SMTP user in `MAIL_USERNAME`, and that
the Cloudflare CNAMEs are DNS-only (grey cloud). Quick workaround: verify
`hello@dekacentral.com` as a single sender. Also rotate the SMTP password
(it was shared in chat) and update `MAIL_PASSWORD` in Laravel Cloud.

Found while testing invitations: the mail relay refuses every message with
`550 From header sender domain not verified (dekacentral.com)` (Sentry
DEKAERP-1N). The From address is `config('mail.from.address')`
(`MAIL_FROM_ADDRESS` in Laravel Cloud), now on `@dekacentral.com`, a domain
the relay has not verified. Invitations, password resets, invoice and order
e-mails all fail.

Fix one of two ways:
1. **Verify `dekacentral.com` at the mail provider** (add its SPF/DKIM DNS
   records), then retry an invitation. Keeps the new brand address.
2. **Or** set `MAIL_FROM_ADDRESS` in Laravel Cloud back to an address on a
   domain the relay already verifies, and redeploy. No `#` comment on the
   env line.

Then: re-send the CR-3 test invitation (Users → Invite User,
`gochairman2+cr3invite@gmail.com`, company CR3 Test Ghana Ltd) and resolve
DEKAERP-1N. The code is right: mail leaves as the application, never as the
person (protected decision, 2026-11-04).

---
---


### How to complete 0b and 0c, step by step (added 2026-09-30)

Both gates need a running environment, so neither can be settled from the
repository. What follows is written to be executed in order, and to **measure**
rather than assume - the one thing nobody can tell you from here is how Laravel
Cloud's edge actually behaves with `X-Forwarded-For`.

---

#### 0c. TRUSTED_PROXIES - do this one first

0c is first because 0b's verification step is easier once you can see real client
addresses.

**Step 1 - add a temporary diagnostic route.**

In `routes/web.php`, and remove it again at step 6:

```php
Route::get('/__proxy-check/{secret}', function (\Illuminate\Http\Request $request, string $secret) {
    abort_unless($secret === env('PROXY_CHECK_SECRET'), 404);

    return response()->json([
        'remote_addr'     => $request->server('REMOTE_ADDR'),
        'x_forwarded_for' => $request->header('X-Forwarded-For'),
        'laravel_ip'      => $request->ip(),
    ]);
});
```

Set `PROXY_CHECK_SECRET` to a long random string in the Laravel Cloud environment
variables, and deploy. The secret is in the path only so the route is not
guessable; it returns no customer data either way.

**Step 2 - see what the app currently receives.**

From your own machine:

```
curl https://<your-host>/__proxy-check/<secret>

reponse :
PS C:\WINDOWS\system32> curl.exe -sS "https://cloud.dekacentral.com/__proxy-check/46900fb2557524b1104039985510740ded5d14b9be33c7be75c53474a8cc679d"
{"remote_addr":"2a05:d014:145b:561c:1fa3::42","x_forwarded_for":"154.161.102.55","laravel_ip":"154.161.102.55"}
PS C:\WINDOWS\system32>

PS C:\WINDOWS\system32> curl.exe -sS -H "X-Forwarded-For: 1.2.3.4" "https://cloud.dekacentral.com/__proxy-check/46900fb2557524b1104039985510740ded5d14b9be33c7be75c53474a8cc679d"
{"remote_addr":"2a05:d014:145b:561c:1fa3::42","x_forwarded_for":"154.161.102.55","laravel_ip":"154.161.102.55"}
PS C:\WINDOWS\system32>

TRUSTED_PROXIES=*

mobile test confirms that Laravel correctly identifies a different client IP when connecting through mobile data.
DekaERP proxy verification results
Field	Computer	Mobile LTE
remote_addr	2a05:d014:145b:561c:1fa3::42	2a05:d014:145b:561d:496f::1b
x_forwarded_for	154.161.102.55	154.161.118.242
laravel_ip	154.161.102.55	154.161.118.242
```

Read the result:

- `remote_addr` is the address that actually connected - the Laravel Cloud load
  balancer or router. **Write it down; this is the value 0c needs.**
- `laravel_ip` will currently equal `remote_addr`. That is the bug: every visitor
  looks like the balancer, so the POD throttle's per-IP limit is one bucket shared
  by every driver on every tenant.
- `x_forwarded_for` shows what the edge passes through. Your real address should
  appear in it.

**Step 3 - find out whether the edge lets clients forge that header.** This is the
question that decides whether `*` is safe, and the only way to know is to try:

```
curl -H 'X-Forwarded-For: 1.2.3.4' https://<your-host>/__proxy-check/<secret>
```

Look at `x_forwarded_for` in the response:

- If it reads `1.2.3.4, <your real address>` the edge **appends**. Good - a forged
  value can be told apart from the real one by position.
- If it reads only `<your real address>` the edge **overwrites**. Also good.
- If it reads only `1.2.3.4`, the edge passes client input through untouched.
  **Do not use `*` in step 4** - it would let anyone claim any address and the
  per-IP limit would stop existing.

**Step 4 - set the value.**

In Laravel Cloud's environment variables for the production environment:

```
TRUSTED_PROXIES=<the remote_addr from step 2>
```

Prefer the specific address or CIDR you measured. With a specific proxy trusted,
Laravel walks the `X-Forwarded-For` chain from the right and stops at the first
entry that is not a trusted proxy - which is the real client, and which a forged
left-hand entry cannot displace.

Use `TRUSTED_PROXIES=*` only if step 3 showed appending or overwriting **and** the
balancer's address is not stable enough to pin. If `remote_addr` varies between
requests, capture several and use the covering CIDR, or ask Laravel Cloud support
for the range rather than guessing it.

Deploy after changing the variable - environment changes do not take effect until
the next deploy.

**Step 5 - verify, twice.**

Re-run both curls from step 2 and step 3:

- Plain request: `laravel_ip` must now be **your** address, not the balancer's.
- Forged-header request: `laravel_ip` must **still** be your address. If it has
  become `1.2.3.4`, the configuration is unsafe - go back to step 4 and pin the
  specific proxy instead of `*`.

Then confirm the throttle actually separates clients: open a stop link repeatedly
from two different networks (office wifi and a phone on mobile data). Exhausting
the limit on one must not return 429 on the other.

**Step 6 - remove the diagnostic route**, delete `PROXY_CHECK_SECRET`, and deploy
again. Leaving it costs nothing in data terms but it is one more public route than
the application needs.

**Step 7 - close the gate.** Note the value you set and the date in this file, and
move WP-5b to `done` on the board in `docs/completed/logistics-plan.md` if 0b is also
settled.

---

#### 0b. POD tokens in edge logs

**Step 1 - list the layers that see the URL.** At minimum Laravel Cloud itself.
Check whether anything sits in front: look up your production hostname
(`nslookup` or `dig`) and see whether it resolves to Laravel Cloud directly or to
a CDN such as Cloudflare. If a CDN is in the path, it logs request URIs too.

**Step 2 - for each layer, answer two questions.** Does it store the full request
path, and for how long? Laravel Cloud's HTTP access logs and Cloudflare's HTTP
request logs both keep the full URI by default.

**Step 3 - apply whichever of these the layer supports**, in order of preference:

1. Scrub the path segment after `/logistics/pod/` before the entry is stored.
   Cloudflare can do this with a Transform Rule or Logpush field redaction.
2. Shorten retention for access logs to the minimum the platform allows.
3. If neither is possible, record it here as accepted risk. The compensating
   control is the link lifetime: set the company's stop-link TTL to 4 hours, the
   shortest option, under Logistics > Configuration > Settings.

**Step 4 - verify with a real link.** In a test company: issue a stop link from a
shipment, open it, then search that layer's logs for the path. You are looking to
confirm the token is absent, shortened, or that the entry ages out when you
expect. Revoke the link afterwards from the shipment page.

**Step 5 - record the outcome here** - which layers scrub, which retain, what
retention window, and the date.

---

#### If the log gates cannot be met

The durable fix is to stop putting the credential in the path at all: serve the
capture page at a static URL and carry the token in the URL **fragment**
(`/logistics/pod#<token>`), which browsers never send to the server, with a small
amount of JavaScript reading `location.hash` and posting it. No layer that logs
request lines would ever see it.

That is a real change to WP-5b - new page flow, new tests, and it breaks any link
already issued - so it is not worth doing pre-emptively. It is the right answer if
you find you cannot scrub logs and the 4-hour lifetime is not acceptable to a
customer.

---

## 0f. Give the server more memory, and install Procedures and Water factory in a deployment (2026-12-20)

**Found:** the app instance very probably runs out of memory during an install; the Metrics page can confirm it (`docs/change-log.md`, 2026-12-20).

**Do, in the Laravel Cloud dashboard (environment, App cluster):**
1. Stay on 1 GB, the most the current plan allows (owner, 2026-12-20). The owner moves to the $25 plan when real customers start using DEKA, or at about 50 to 100 users.
   Set the managed queue to 512 MB: it peaks at 95% of 256 MB.
2. For one deployment, add these lines to the Deploy commands after `php artisan migrate --force`, then remove them:
   `php artisan procedures:install --no-interaction`
   `php artisan water-factory:install --no-interaction`
3. Watch Metrics > Compute > Resources for a day. Memory should stay under about 75%.

## 0e. Turn on a queue worker (and check the scheduler) in Laravel Cloud (2026-11-12) — DONE (queue) 2026-11-12

**Done:** worker clusters need the Growth plan, so a Laravel Cloud **managed
queue** was created (queue `default`, 256 MiB, backoff 30 s, timeout 60 s,
3 tries, scale to zero, max 1; cost ceiling $13.26/mo). `QUEUE_CONNECTION`
is `cloud`. The 6 old jobs were drained once with
`queue:work database --queue=default --stop-when-empty`. Verified read-only:
`jobs` 0, `failed_jobs` 0, 6 notifications created. A future queued plugin
install (up to 5 minutes) needs its own queue with a longer timeout.
**Still to confirm:** the scheduler is enabled.

**Found:** production's `jobs` table holds 6 jobs that were never attempted
(`attempts = 0`), the oldest from 2026-08-26. All are
`Chatter\Notifications\ChatterDatabaseNotification`: in-app chatter
notifications (mentions and messages) have never been delivered in production.
Nothing processes the `database` queue (`QUEUE_CONNECTION` default).

**Do, in the Laravel Cloud dashboard (application → environment):**
1. Enable a queue worker for the `database` connection (`php artisan
   queue:work --tries=3`), or Laravel Cloud's worker toggle.
2. Confirm the scheduler is enabled (`schedule:run` every minute). Attendance's
   auto check-out (every 15 minutes) and the platform invoice run depend on it.

**Check afterwards (read-only):**
`SELECT count(*) FROM jobs;` should drop to 0 within a minute;
`SELECT count(*) FROM failed_jobs;` should stay 0.

**Also related:** the Plugins page installs a plugin inside the web request
(up to 5 minutes, because it regenerates every permission). The browser gives
up first, so the install dialog stays open although the install finishes
(Attendance, 2026-11-12 01:04 UTC). Until the install runs as a queued job,
wait a minute and refresh the Plugins page.

## 0c. Set TRUSTED_PROXIES, or the POD throttle is one shared bucket (2026-09-30)

**Found by the second WP-5b security pass** (`docs/completed/logistics-plan.md`, handoff log).

`bootstrap/app.php` calls `trustProxies()` only when `TRUSTED_PROXIES` is non-empty,
and `.env.example` ships it **empty**. With nothing trusted, `$request->ip()` returns
the address of whatever connected - on Laravel Cloud, the platform's proxy - for
every request.

The public POD capture route is throttled on two keys. The token key is fine. The
second one:

```php
Limit::perMinute(config('logistics.stop_link.per_ip_per_minute', 120))
    ->by('logistics-stop-link:ip:'.$request->ip()),
```

becomes **a single 120-per-minute bucket shared by every driver on every tenant**.

Why it matters:

- 120 unauthenticated requests a minute - one script, or one busy tenant - returns
  429 to every driver on the platform. POD capture is the step a driver cannot skip
  at the door.
- It contradicts the design. The token limiter is keyed on the token precisely so one
  tenant cannot spend another's budget, but the per-IP limiter sits alongside it and
  lets exactly that happen, at 120/min instead of the tenant's own limit.
- The config comment claims this limit exists "to blunt someone walking the token
  space from one address". When every address is the same address, it cannot tell that
  attacker from the drivers.

This is an availability problem, not a confidentiality one: the token is 64 random
characters and cannot be walked at any rate.

**What to do.** Set `TRUSTED_PROXIES` to the proxy range Laravel Cloud puts in front
of the app, so `$request->ip()` is the real client again.

**Do not reach for `TRUSTED_PROXIES=*` as a shortcut** unless you have confirmed that
the platform overwrites client-supplied `X-Forwarded-For`. If it does not, `*` makes
the header attacker-controlled: every request can present a fresh address and the
per-IP limit is bypassed entirely, which is worse than the shared bucket.

Code follow-ups completed in the independent WP-5b review on 2026-09-30: a test now
proves the per-IP limit applies across distinct tokens, and
`plugins/systems365/logistics/config/logistics.php` calls that layer best-effort and names
its `TRUSTED_PROXIES` dependency. What remains here is the production proxy value and
a live check that Laravel Cloud reports the real client address without trusting a
caller-supplied one.

---

## 0a. Check who is left narrower than their colleagues (2026-09-29)

**Do this after deploying the company-wide visibility change**
(`2026_09_28_090000_default_users_to_company_wide_visibility`).

That migration set `users.resource_permission` to `global` for everyone who was
`individual`, so people in a company now see that company's invoices, bills,
orders, stock moves, projects and tasks. It deliberately left `group` rows alone:
nobody ever *chose* `individual` - it was a column default and a hard-coded value in
`UserInvitationService` - whereas `group` had to be selected in the form **and**
given a team, so it is somebody's real decision.

Run this and look at what comes back:

```sql
select id, email, resource_permission
from users
where resource_permission <> 'global'
order by resource_permission, email;
```

Every row is now a deliberate exception rather than an accident. For each one,
decide whether that narrower view is still wanted; if it is not, change it on the
user's record in the admin panel. An empty result is the expected outcome for most
installations.

Two related notes:

- **Tenant isolation is not affected.** `CompanyScope` is a separate scope and this
  change does not touch it. Nobody can see another company's data as a result.
- A `group` user with **no team** used to see everything, because an empty
  authorized-id list was read as "no restriction". That is fixed in code, but such a
  user now sees only their own rows - so if the query above returns `group` users,
  confirm each still has a team, or the fix will look like a regression to them:

```sql
select u.id, u.email
from users u
left join user_team ut on ut.user_id = u.id
where u.resource_permission = 'group' and ut.user_id is null;
```

Background: `docs/completed/company-admin-role-plan.md` sections 4f-4h.

---

## 0b. Stop POD link tokens being retained in edge logs — RESOLVED 2026-10-20

*Correction 2026-11-10.* The resolution below is not what the current tree
does. `StopLinkService::issue()` returns
`route('logistics.stop-link.show', ['token' => $token])`, and
`routes/web.php` still registers `GET` and `POST /logistics/pod/{token}`.
There is no landing page and no exchange route. The token is still in the
request path. Section 9 stays pending for the fragment work.

**Resolved in code by WP-5b (fragment-based POD). No production configuration
needed.**

The original concern was that `/logistics/pod/<token>` put a credential in the
request path, where every HTTP access log layer would retain it.

**What changed.** The link issued to dispatchers is now:

    https://<host>/logistics/pod#<64-character-token>

The token is in the URL fragment. Browsers strip the fragment before sending the
HTTP request — it is never transmitted to the server and never appears in any
access log, edge CDN log, or load-balancer log at any layer. The landing page
(`GET /logistics/pod`) reads `location.hash`, immediately clears the fragment
from the browser URL with `history.replaceState`, and POSTs the token to
`/logistics/pod/exchange` as a form field. From that point the token travels
only in POST bodies, never in a URL.

Backward-compatible path-based routes (`/logistics/pod/{token}`) are still
registered for links that were issued before this change, but `issue()` no
longer generates that URL pattern. All new links use the fragment form.

Sentry redaction (`AppServiceProvider::redactStopLinkTokensFromSentry`) remains
in place as defence-in-depth; it now covers the path-based backward-compat
URLs rather than the primary flow.

**Supabase Security + Performance advisors: passed 2026-10-20.** The 19 new
logistics tables produced no new findings.

---

## 0d. Verify the sending domain, or every notification email bounces (2026-11-04)

**You must do this in the mail provider and in Laravel Cloud.** Sentry 158147606
is a hard failure, not a warning: `550-From header sender domain not verified`,
answered by the relay for a chatter notification on 2026-11-02 21:38 UTC.

The code now sends every chatter and document email from
`config('mail.from.address')` instead of the acting user's own address (see
`docs/change-log.md`, 2026-11-04). That fixes the "tenant domain can never be
verified" half. The remaining half is configuration:

1. In the SMTP provider (the 550 text is Brevo's), add and verify **the domain
   used in `MAIL_FROM_ADDRESS`** - SPF and DKIM records on that domain, not just
   a verified single address.
2. In Laravel Cloud's `production` environment, set
   `MAIL_FROM_ADDRESS` to an address on that verified domain (for example
   `no-reply@<verified domain>`), and confirm `MAIL_FROM_NAME`.
3. Deploy, then post one chatter message on a record with a follower and
   confirm the follower receives it. Until step 1 is done the 550 repeats and
   Sentry keeps reporting it - correctly.

**Reply-To.** Chatter notification and follower mail carry `Reply-To: <author>`,
so replying reaches the person who wrote the message even though the envelope
sender is the application. Invoice, quotation and applicant mail do not yet -
replies to those go to `MAIL_FROM_ADDRESS`.

## 0. Point production Sentry at the DEKA ERP project DONE (2026-09-20)

**You must do this in the Laravel Cloud dashboard.** Editing
`.env.laravel-cloud` locally changes nothing in production; that file is a
gitignored local copy, not the deployed environment.

Set, for the `production` environment:

```
SENTRY_LARAVEL_DSN=https://63cac95eb616de29acc760043c3d4288@o4511967103811584.ingest.de.sentry.io/4512018100322384
```

Verified, not assumed: `php artisan sentry:test` with this DSN produced event
`06dcfd82e8dd4b1caf3e51c2dc013e5f`, and the Sentry MCP then found it in
`365-s3/dekaerp` as `DEKAERP-1`. So this DSN provably reaches the DEKA ERP
project.

**Why it needs changing.** Production was configured with a different project
(id `4512018098815056`; the DEKA ERP project is `4512018100322384`). The
organisation holds only two projects, `dekaerp` and `osworksheet`, so
production has most likely been reporting into `osworksheet`. That matches what
the review found: `dekaerp` had **zero events in ninety days** for a live ERP
with real customers.

Not fully proven, and worth thirty seconds of your time: the MCP exposes issues
and events but not project keys, so compare the two ids under **Settings →
Client Keys (DSN)** in Sentry, or simply set this DSN and watch `dekaerp` start
receiving events.

Leave the other Sentry values in Laravel Cloud as they are - they are already
correct for production, and the local ones must **not** be copied over them:

| Key | Production | Local | Note |
|---|---|---|---|
| `SENTRY_TRACES_SAMPLE_RATE` | `0.1` | `1.0` | 1.0 would trace every request |
| `SENTRY_PROFILES_SAMPLE_RATE` | `0.1` | `1.0` | same |
| `SENTRY_SEND_DEFAULT_PII` | `false` | `false` | keep false |
| `SENTRY_ENABLE_LOGS` | `true` | `true` | keep - it is the only reason the plugin-install `logger()->error()` reaches Sentry at all |

`SENTRY_ENVIRONMENT` is optional. When empty the SDK falls back to
`$this->app->environment()`
(`vendor/sentry/sentry-laravel/src/Sentry/Laravel/ServiceProvider.php:301-303`),
which is already `production` there.

Afterwards: resolve `DEKAERP-1`, which is the test exception sent from here.

Still open even once the DSN is right - the intermittent plugin-install
failures will **not** appear as Sentry issues, because those catch blocks do not
report. See `docs/change-log.md` (2026-09-20) for the two `report($e)` lines
that would fix it.

---

## 1. Supabase - DONE (2026-09-03)

Closed out. For the record, what was done and what it means:

- Grants revoked from `anon`/`authenticated` on all 206 tables, and
  `alter default privileges` changed so future migrations cannot re-grant.
  Verified empirically: a throwaway table came back with zero grants.
- Data API shut. The repeating `schema "pg_pgrst_no_exposed_schemas" does not
  exist` errors in the Postgres log are the *expected* consequence of removing
  every exposed schema - PostgREST cannot build a schema cache and reports
  itself unready. Harmless here, since nothing uses that API, but it will keep
  logging. If a "disable Data API" toggle is available, prefer it over
  no-exposed-schemas to stop the noise.
- `password_reset_tokens` truncated, so any token harvested while the table
  was readable is dead.
- JWT secret rotated, invalidating every previously issued `anon` and
  `service_role` key. This did not touch the database connection - Laravel
  authenticates with `DB_USERNAME`/`DB_PASSWORD` over the Postgres protocol,
  a separate credential path - and the app was confirmed working afterwards.

**The forensic question stays formally open.** Free-tier log retention is one
day and the exposure was closed the day before, so whether anyone read those
tables cannot now be established. The two steps above make it moot rather than
answered: harvested tokens are void and old keys are dead. Worth remembering
the distinction if this is ever written up.

Also note the log filter that hid the answer: `Pathname = /rest/v1/` is an
exact match and never matches a real request such as
`/rest/v1/password_reset_tokens`. Use *contains*, or filter by the Postgrest
log type alone.

## 2. Rotate the Nightwatch token - DONE (2026-09-03)

Deleted from Cloud, but it is still a live credential for a service you no
longer run, and it appeared in a chat transcript. Rotate or revoke it at
Nightwatch.

---

## 3. Verify logging actually works

Needs a redeploy first, since Cloud does not pick up env changes without one.

```php
Log::info('logging check');
```

| Where it appears | Meaning |
| --- | --- |
| Cloud Logs tab **and** Sentry Logs | Correct. Done. |
| Sentry only | `laravel-cloud-socket` is not resolving in your runtime. |
| Cloud Logs only | `SENTRY_ENABLE_LOGS` is still not parsing as a boolean. |
| Neither | `LOG_CHANNEL` is wrong again - check for stray trailing comments. |

Do not put `#` comments on the same line as a value in the Cloud env editor.
That is what silently disabled `SENTRY_ENABLE_LOGS` before.

---

## 4. Before deploying the backport

Two things no test here can reach.

**4a. Multi-tax invoices - now covered by tests, except one flag.**

`TaxInclusiveBatchTest` (added 2026-09-03, passing) covers the `price_include`
branch of `sharesBatch()`: an inclusive tax is carved out of the entered price,
two inclusive taxes share one base, and inclusive and exclusive taxes stay in
separate batches. The manual staging check for tax-inclusive pricing is no
longer needed.

**Still worth a look only if your invoices use `include_base_amount`**
(a tax that compounds onto the base of the next). The test helper has no
affordance for it, so it is untested. If you use it, build one such invoice on
staging and compare the tax total against the same invoice before the change.

**4b. Sequence numbering against real data - the remaining deploy gate.**

Numbering moves from `{prefix}/{database id}` to a sequence. Continuity relies
on `initialFromNames()` reading existing names and starting above the highest.
A fresh database has no such history, so this cannot be tested by the suite.

There is no staging environment, but this does not need one - only a throwaway
database, and the local Docker Postgres already running is enough. Rehearse
there, never against production.

**Step 1 - dump production.** Session pooler on 5432; the transaction pooler
on 6543 will not produce a clean dump.

```bash
docker run --rm -v "C:\Users\gomat\Downloads:/backup" postgres:17-alpine \
  pg_dump "postgresql://postgres.<ref>:<pw>@aws-0-eu-central-1.pooler.supabase.com:5432/postgres" \
  --no-owner --no-acl -Fc -f /backup/prod.dump
```

**Step 2 - restore into a throwaway local database.** Name it something that
could never be confused with the dev or test database.

```bash
docker exec dekaerp-pgsql-1 psql -U sail -d postgres \
  -c "CREATE DATABASE seq_rehearsal OWNER sail;"

docker run --rm --network dekaerp_sail -v "C:\Users\gomat\Downloads:/backup" \
  postgres:17-alpine pg_restore --no-owner --no-acl \
  -d "postgresql://sail:password@pgsql:5432/seq_rehearsal" /backup/prod.dump
```

**Step 3 - note the numbers the old scheme produced**, before migrating.

```sql
select journal_id, max(name) from accounts_account_moves
where name is not null group by journal_id;
```

**Step 4 - run the migration against the copy.** Every DB_* value is passed
explicitly so nothing can fall back to the production connection in `.env`.

```bash
docker compose run --rm --no-deps \
  -e DB_URL= -e DATABASE_URL= -e DB_CONNECTION=pgsql -e DB_HOST=pgsql \
  -e DB_PORT=5432 -e DB_DATABASE=seq_rehearsal -e DB_USERNAME=sail \
  -e DB_PASSWORD=password \
  laravel.test php artisan migrate --force
```

**Step 5 - check continuity.** This is the whole point of the exercise.

```sql
select code, scope_type, scope_id, company_id, prefix, next_number, padding
from sequences order by id;
```

For each journal, `next_number` must be **greater than** the highest number
already used by that journal in step 3. If it comes back 1 while invoices
exist, `initialFromNames()` did not read the existing names and deploying
would reissue numbers already on real documents. Stop and say so if that
happens.

**Step 6 - post one invoice on the copy** through the UI or tinker, and
confirm the number continues the run rather than colliding. Expect the
zero-padded form: `INV/2026/00043`.

**Step 7 - drop the rehearsal database.**

```bash
docker exec dekaerp-pgsql-1 psql -U sail -d postgres \
  -c "DROP DATABASE seq_rehearsal;"
```

Do not paste the production connection string into a chat - it carries the
database password.

## 5. Optional, no urgency

- ~~**Filament 5.7.6** - needs `composer update`~~ - **DONE (2026-09-19).**
  `composer.lock` holds Filament `v5.7.6`; see upstream-adoption Package A in
  `docs/upstream-fix-adoption-plan.md`.
- **Restructure backlog** - `docs/completed/restructure-backlog.md`. After the Website and
  Blogs removal on 2026-10-21 the real totals are 68 mechanically safe to adopt
  and 49 that hold local changes to carry over by hand (the lists themselves
  predate the removal and still count those four entries). Pure merge-debt
  reduction; nothing breaks by leaving it.
- ~~**Remaining suites** - most of `AccountFeature`, plus project and product.~~
  **SUPERSEDED 2026-09-29.** All thirteen suites have run green together since
  then - `AccountFeature` 526, `ProjectFeature` 86, `ProductFeature` 250, zero
  failures across 2,551+ tests; the table is in `docs/change-log.md` under the
  company-wide visibility entry. Website and Blogs were removed on 2026-10-21.
  What remains is running the suite you touched, not a backlog of unrun suites;
  see `docs/running-tests.md`.


# DekaERP — Production POD Security Verification & Handover Report

**Date:** 20 October 2026  
**Application:** DekaERP  
**Production URL:** https://cloud.dekacentral.com  
**Infrastructure:** Laravel Cloud, Supabase PostgreSQL  
**DNS Provider:** Cloudflare  
**Module:** Logistics — Proof of Delivery (POD)  
**References:** `docs/handover-actions.md` §§0b–0c, `docs/completed/logistics-plan.md` WP-5b

**Overall Status: PROXY DIAGNOSTICS COMPLETED — POD TOKEN REMEDIATION REQUIRED**

---

## 1. Executive Summary

A production security review was completed to verify Laravel's trusted proxy behavior and investigate possible exposure of sensitive Proof of Delivery tokens in infrastructure access logs.

The review confirmed that:

1. Laravel correctly resolves client IP addresses through Laravel Cloud's proxy infrastructure.
2. The tested forged `X-Forwarded-For` header was rejected or sanitized before reaching Laravel.
3. Clients connecting from separate desktop and mobile networks were identified by different IP addresses.
4. The temporary diagnostic route and environment variable were removed, and the cleanup deployed.
5. The diagnostic endpoint was confirmed inaccessible with HTTP 404.
6. Laravel Cloud Access Logs retain complete HTTP request paths, including token-bearing URLs.
7. Laravel Cloud support confirmed that path redaction and configurable log retention are unavailable.
8. Laravel Cloud's internal Cloudflare edge logs can retain request-path metadata for up to 90 days.

**Security decision:** Retain the current working proxy configuration provisionally and migrate the POD workflow to fragment-based token URLs before customer release.

## 2. Production Network Architecture

The production application's DNS configuration was verified as follows:

| Property | Verified value |
|---|---|
| Hostname | cloud.dekacentral.com |
| DNS target | to.laravel.cloud |
| Resolved IPv4 addresses | 103.133.1.1, 103.133.1.2 |
| HTTP response | 302 Found |
| Redirect destination | /admin/login |
| HTTP server header | cloudflare |
| Cloudflare edge header | CF-RAY present |

The `server: cloudflare` header confirms Cloudflare infrastructure participates in serving the application. It does not, by itself, establish that the customer's own Cloudflare zone is proxying HTTP traffic.

The DNS results were consistent with a DNS-only CNAME pointing to Laravel Cloud. The Cloudflare DNS proxy status was not independently confirmed in the dashboard.

## 3. TRUSTED_PROXIES Verification — §0c

**Status: DIAGNOSTIC TESTS PASSED; CLEANUP COMPLETED**

### Production configuration

```env
TRUSTED_PROXIES=*
```

Laravel Cloud's observed proxy behavior was tested before making any change to this configuration.

### Test 1 — Desktop network

**Result: PASS**

```json
{
  "remote_addr": "2a05:d014:145b:561c:1fa3::42",
  "x_forwarded_for": "154.161.102.55",
  "laravel_ip": "154.161.102.55"
}
```

Laravel correctly identified the forwarded client IP rather than the connecting proxy IP.

### Test 2 — Forged X-Forwarded-For header

**Result: PASS**

The following header was supplied manually:

```http
X-Forwarded-For: 1.2.3.4
```

The application returned:

```json
{
  "remote_addr": "2a05:d014:145b:561c:1fa3::42",
  "x_forwarded_for": "154.161.102.55",
  "laravel_ip": "154.161.102.55"
}
```

The forged IP address was not propagated to Laravel.

This confirms the tested request path prevented that specific forwarded-header spoofing attempt.

### Test 3 — Mobile LTE network

**Result: PASS**

```json
{
  "remote_addr": "2a05:d014:145b:561d:496f::1b",
  "x_forwarded_for": "154.161.118.242",
  "laravel_ip": "154.161.118.242"
}
```

The mobile request used a separate client IP and reached a different Laravel Cloud IPv6 proxy endpoint.

### Consolidated proxy test results

| Test | Result |
|---|---|
| Diagnostic endpoint operational | PASS |
| Desktop client IP resolution | PASS |
| Forged X-Forwarded-For rejection | PASS |
| Mobile network IP resolution | PASS |
| Different networks identified separately | PASS |
| Multiple infrastructure proxy endpoints observed | CONFIRMED |
| Actual POD rate-limit isolation | NOT YET TESTED |
| Direct-origin bypass protection | NOT YET VERIFIED |

### Configuration decision

The existing `TRUSTED_PROXIES=*` configuration was retained because it produced correct results through the tested request paths.

No specific proxy address was hardcoded because multiple Laravel Cloud proxy endpoints were observed.

Wildcard trust remains conditional on the infrastructure preventing untrusted direct-origin access and sanitizing forwarded headers.

## 4. Temporary Diagnostic Cleanup

**Status: COMPLETED**

The following cleanup actions were completed:

- Removed `/__proxy-check/{secret}` from `routes/web.php`.
- Removed `PROXY_CHECK_SECRET` from Laravel Cloud environment variables.
- Deployed the cleanup to production.
- Executed a follow-up diagnostic URL request.

### Final cleanup verification

Command:

```powershell
curl.exe -sS -o NUL -w "%{http_code}`n" "https://cloud.dekacentral.com/__proxy-check/test"
```

Actual result:

```text
404
```

**Outcome: PASS**

The temporary diagnostic endpoint is no longer accessible at the tested location.

Historical access-log entries still contain the diagnostic secret, but the route and configured secret have been removed.

## 5. POD Token Exposure Investigation — §0b

**Status: INVESTIGATION COMPLETED — VULNERABILITY CONFIRMED IN CURRENT URL DESIGN**

### Existing POD URL format

The existing Logistics module generates Proof of Delivery links using:

```text
https://cloud.dekacentral.com/logistics/pod/<64-character-token>
```

The token acts as a temporary bearer credential granting access to the associated delivery confirmation workflow.

### Laravel Cloud access-log findings

Production Access Logs were inspected.

The logs contained complete request paths for the temporary proxy diagnostic endpoint, including its 64-character secret.

Observed log format:

```text
[200] GET /__proxy-check/<REDACTED_SECRET> HTTP/1.1
```

This demonstrates that Laravel Cloud records secret-bearing URL paths without automatically removing the secret segment.

Consequently, POD credentials placed in equivalent URL-path positions would be exposed to infrastructure access logging.

No real POD token was used for this verification.

## 6. Official Laravel Cloud Support Findings

A support inquiry was submitted to Laravel Cloud concerning access-log redaction, retention and sensitive URL tokens.

Laravel Cloud support confirmed the following:

| Question | Confirmed response |
|---|---|
| Can path segments be redacted before storage? | No |
| Can access-log retention be shortened per application? | No |
| Application/access-log storage retention | Up to 30 days |
| Starter plan dashboard/API visibility | 1 day |
| Growth plan dashboard/API visibility | 7 days |
| Business/Enterprise dashboard/API visibility | 30 days |
| Internal Cloudflare edge-log retention | Up to 90 days |
| Are full request paths retained at the edge? | Yes |
| Are edge logs accessible through the customer dashboard? | No |

Support also confirmed that the Laravel Cloud edge can record requests blocked before reaching the Laravel application.

### Security implication

Application-side logging redaction alone cannot eliminate the exposure because infrastructure layers retain the original HTTP request path before Laravel processes the request.

Reducing the POD token lifetime mitigates exposure but cannot prevent the token from entering these logs.

## 7. Recommended Security Remediation

**Status: REQUIRED — IMPLEMENTATION PENDING**

### Approved technical direction for implementation

Replace the current token-in-path design:

```text
/logistics/pod/<token>
```

With a fragment-based design:

```text
/logistics/pod#<token>
```

URL fragments are not transmitted in HTTP request lines.

Therefore, the token will not appear in access or edge logs solely because the landing-page URL was requested.

### Required implementation behavior

1. Generate new POD links using a URL fragment.
2. Serve a token-free public capture page at `/logistics/pod`.
3. Read the fragment using client-side JavaScript.
4. Immediately clear the fragment from the visible browser URL.
5. Exchange the token through a secure POST request body.
6. Validate the token through the existing Laravel Logistics token services.
7. Preserve expiry, revocation, company isolation and one-time completion rules.
8. Establish a short-lived, scoped authorization session for the delivery capture process.
9. Preserve IP-based and token-based throttling.
10. Prevent token exposure through application logs, Sentry, analytics, JavaScript error reporting and third-party scripts.
11. Apply `Referrer-Policy: no-referrer` and `Cache-Control: no-store`.
12. Update all POD link-generation and sharing mechanisms.
13. Implement compatibility handling for previously issued token-in-path links.
14. Extend automated security and regression tests.

### Alternative identified by Laravel Cloud support

The existing token-in-path URL can be exchanged for a short-lived session and redirected to a token-free URL.

However, the initial request would still expose the token to infrastructure logs. For this reason, the fragment-based approach is preferred for new POD links.

## 8. Current POD Security Controls

The existing implementation and original handover documentation describe the following controls:

- Tokens generated with high entropy.
- Only SHA-256 token hashes stored in the application database.
- One-time POD completion.
- Token expiry and revocation support.
- Company-configurable stop-link lifetime.
- `noindex` and `no-referrer` behavior.
- Application-side Sentry token redaction.
- Token-based and IP-based throttling.

These controls should be retained during the migration.

The fragment-based approach is an additional protection against infrastructure URL logging and should not replace existing server-side authorization controls.

## 9. Outstanding Actions

| Action | Status |
|---|---|
| Desktop proxy verification | COMPLETED |
| Forged-header verification | COMPLETED |
| Mobile proxy verification | COMPLETED |
| Diagnostic endpoint removal | COMPLETED |
| Diagnostic secret removal | COMPLETED |
| Cleanup deployment | COMPLETED |
| HTTP 404 cleanup verification | COMPLETED |
| Laravel Cloud access-log inspection | COMPLETED |
| Laravel Cloud support inquiry | COMPLETED |
| Infrastructure retention confirmed | COMPLETED |
| Fragment-based POD implementation | PENDING |
| POD security regression testing | PENDING |
| Existing POD link compatibility review | PENDING |
| Actual rate-limit isolation test | PENDING |
| Final origin trust-boundary confirmation | PENDING |
| Production rollout of revised POD flow | PENDING |

## 10. Final Handover Decision

**Section 0c — TRUSTED_PROXIES**

Status: **DIAGNOSTIC VERIFICATION AND CLEANUP COMPLETED**

The production infrastructure correctly identified separate client IPs and rejected the tested forged-header request.

The existing wildcard trust configuration remains in place provisionally, subject to final origin-access verification.

**Section 0b — POD TOKEN LOGGING**

Status: **INVESTIGATION COMPLETED — REMEDIATION OPEN**

The exposure mechanism was confirmed through actual Laravel Cloud access-log entries.

Laravel Cloud support confirmed that neither URL-path redaction nor reduced infrastructure log retention is available.

The recommended remediation is to move POD credentials from the HTTP request path into a browser URL fragment and exchange them using a secure POST request.

**Production release decision:** New customer-facing POD stop links should remain disabled until the revised flow has been implemented, tested and approved.

**Next responsible party:** DekaERP Development Team / Coding Agent

**Next milestone:** Implement and test fragment-based POD tokens, then update `docs/handover-actions.md` and the WP-5b release status.

---

**Report conclusion:** The production proxy diagnostic work is complete. The POD logging investigation has identified a confirmed architectural risk and a defined remediation approach. No further Laravel Cloud logging configuration is expected to resolve the issue; remediation must be implemented in the application.

---

## §4b Rehearsal — COMPLETED 2026-10-20

**Performed by:** Claude Sonnet 4.6  
**Database:** `seq_rehearsal` (local Sail pgsql) — dropped after verification.

### Procedure

1. Production Supabase dumped to scratchpad via `rehearsal.ps1`.
2. Restored into `seq_rehearsal` using `pg_restore` within the `dekaerp_sail` network.
3. Ran `php artisan migrate --force` against `seq_rehearsal`, passing all `DB_*` overrides explicitly. No production connection was used at any point.

### Migration batch 24 — first run

The first `migrate` run executed 15 migrations (batch 24). The two migrations below were **absent** — they did not appear in `migrate:status` at all, as Pending or Ran:

- `2026_08_04_100000_share_default_time_off_leave_types` (time-off plugin)
- `2026_09_24_000001_provision_company_admin_role` (security plugin)

**Root cause:** Both migrations were written to disk but never added to their plugin's `hasMigrations([...])` list in the respective `PackageServiceProvider`. The `PackageServiceProvider` base class uses `hasMigrations()` as an explicit whitelist; files not listed are invisible to the migration runner regardless of whether the plugin is installed.

**Fix applied:** Both migration names were appended to their providers:
- `plugins/systems365/time-off/src/TimeOffServiceProvider.php`
- `plugins/systems365/security/src/SecurityServiceProvider.php`

After the fix, both appeared as `Pending` in `migrate:status` and ran cleanly against `seq_rehearsal` (batch 25). `migrate:status` then showed zero pending migrations.

### Sequence continuity — PASS

Post-migration sequences table (key rows):

| scope | journal_id | company_id | prefix | next_number | verdict |
|---|---|---|---|---|---|
| Journal | 7 | 2 | INV/%(year)/ | 2 | **OK** — `INV/2026/1` exists; next is 2 |
| Journal | 7 | 2 | RINV/%(year)/ | 2 | OK |
| (global) | — | — | SO/ | 3 | OK — two sales orders exist |
| (global) | — | — | PO/ | 1 | OK — no purchase orders |
| All other journals | — | 1 or 2 | various | 1 | OK (no existing documents) |

`initialFromNames()` correctly read the highest document name for each journal and set `next_number = highest + 1`. No collision risk was found.

### Deployment verdict

**SAFE TO DEPLOY** — with the `hasMigrations` fix committed. All 17 pending migrations (15 original + the 2 now registered) will run in order. Sequence numbering is continuous: the single in-use journal (`INV/2026/1`) will continue from `/2` as expected.

### What `provision_company_admin_role` does on production

`CompanyAdminRoleProvisioner::provision()` creates a `Company Admin` role for each company that does not already have one, assigns it the same permissions as the existing Admin role, and wires it to the company settings as the default. It is idempotent. On production this is a first-time run, so it will create one role per company.

### What `share_default_time_off_leave_types` does on production

Sets `company_id = NULL` on the six default leave-type names (`Paid Time Off`, `Sick Time Off`, etc.), making them shared across all companies rather than company-owned. This is a simple UPDATE with no risk of data loss; names not in the list are untouched.

### Rehearsal database

`seq_rehearsal` was dropped after the report was written.yes

## SaaS administration + per-company data: production deploy, 2026-10

The user performs these steps in the production environment. They are a
runbook only; no production commands are run from this session.

### Pre-flight check, 2026-11-03 (Claude; read-only)

**Tests.** All 17 suites passed on `develop` at the last code commit
`7bbf65741`: 2,904 tests, 0 failed, each suite on its own database. Commits
after it change only documentation. Per-suite counts are in
docs/completed/company-admin-role-plan.md §4k Verification.

**Repository.**

- `production` is an ancestor of `develop` (48 commits behind), so step 2 is a
  clean `git fetch . develop:production`.
- `main` is 182 commits behind `develop`. It is not needed for this deploy.
- All 9 new migrations are registered in their plugin's `hasMigrations` list.
  This was checked because the 2026-10-20 rehearsal found two that were not.
- No new environment variables are needed.
- `platform-billing` is a new core plugin with migrations only, no routes or
  pages. Its missing `plugins` row is normal for core plugins.

**Production state** (Supabase, `SELECT`s only):

| Check | Found | Meaning |
|---|---|---|
| The 9 migrations already applied | 0 | Last applied is `2026_10_22_000001_create_company_plugin_table`; all 9 are pending as expected |
| Duplicate `(user_id, company_id)` memberships | 0 | `000001` will not refuse |
| Users with no company membership | 0 of 4 | `000003` moves every tenant role (5 assignments in total) into memberships; none stays global |
| Companies / categories / products | 5 / 10 / 7 | Matches the dry-run plan in step 4 |
| Product 1 | shared, category 2 | The only product the backfill moves (to company 2). Products 2–7 are already company 1, category 1. |
| Product tags / contact tags | 0 / 0 | No tag backfill needed |

**Verdict:** ready to deploy. Steps 1–7 below stand as written.

**Not done:** a full restore-and-migrate rehearsal on a copy of production,
like the 2026-10-20 one, was not repeated. The two constraint migrations
guard their own preconditions, and those preconditions were checked above.

1. **Back up Supabase.** Take a point-in-time backup or a manual dump, and
   record its provider identifier, timestamp and retention. If the backup fails,
   stop here; there is no application rollback until a usable backup exists.

2. **Merge develop into production.** The user performs the merge. If the
   branch can be fast-forwarded, use `git fetch . develop:production`; otherwise
   use the normal reviewed merge process. Rollback: stop deployment and restore
   the previous production commit through the repository's reviewed revert
   process; do not rewrite the shared branch history.

3. **Deploy and confirm migrations.** After deployment, confirm the migration
   log and that no expected migration is pending. The new migration files, in
   timestamp order, are:

   - `plugins/systems365/support/database/migrations/2026_10_26_000001_activate_zambian_kwacha_currency.php`
   - `plugins/systems365/security/database/migrations/2026_10_28_000001_add_unique_membership_to_user_allowed_companies.php`
   - `plugins/systems365/security/database/migrations/2026_10_28_000002_create_company_membership_roles_table.php`
   - `plugins/systems365/security/database/migrations/2026_10_28_000003_scope_tenant_roles_to_company_memberships.php`
   - `plugins/systems365/support/database/migrations/2026_10_28_000004_add_seat_limit_to_companies_table.php`
   - `plugins/systems365/security/database/migrations/2026_10_28_000005_add_lifecycle_to_user_invitations_table.php`
   - `plugins/systems365/platform-billing/database/migrations/2026_10_28_000006_create_platform_billing_document_numbers_table.php`
   - `plugins/systems365/products/database/migrations/2026_10_29_120000_add_company_id_to_products_categories_and_tags_tables.php`
   - `plugins/systems365/partners/database/migrations/2026_10_29_120001_add_company_id_to_partners_tags_table.php`

   This list was produced from `git diff --name-only production develop --
   '*/migrations/*'`. Rollback: if deployment fails, redeploy the last known
   good application release. Do not down-migrate production blindly; the
   membership and tenant-data migrations are additive and require a reviewed,
   data-aware rollback decision.

4. **Review and run the catalogue backfill.** Run it only after step 3 shows
   the migrations applied, from a console on the **new** deployment.
   *2026-11-04:* the command now refuses up front, naming the missing column and
   this step, instead of failing inside `alreadyApplied()` (Sentry 158146393).
   *2026-11-03:* the first attempt ran before the deploy's migrations reached
   `products_categories`. Both the dry run and the real run then failed at
   their first query with `column "company_id" does not exist`
   (`alreadyApplied()`), and nothing was written. A later read-only check
   showed the column present, batch 28 holding all 9 migrations, and the
   categories and product 1 unchanged. Re-running is safe.
   *Applied 2026-11-03* after a dry run that matched the plan row for row:
   - categories 1–10 → company 1;
   - copies #11 (of #1) and #12 (of #2, under #11) → company 2;
   - product 1 → company 2, category #12;
   - root categories #13, #14 and #15 → companies 3, 4 and 5.

   **Rollback for this production run** (as printed by the command):

   ```sql
   update products_products set category_id = 2, company_id = null where id = 1;
   delete from products_categories where id in (11, 12, 13, 14, 15);
   update products_categories set company_id = null where id in (1, 2, 3, 4, 5, 6, 7, 8, 9, 10);
   ```

   Step 5 (Claude, read-only, 2026-11-03): **all checks passed.** No
   duplicate memberships, no seat limits, product 1 is company 2 / category
   12, no shared categories, every company has a category, contacts 5–14 and
   employees 1–10 still shared. Two extra checks also passed: no product
   other than #1 uses categories 11–15, and no product sits in another
   company's category.

   First run
   `php artisan products:company-backfill --dry-run`, review every planned row,
   then run `php artisan products:company-backfill` for real. Save the command
   output, including the generated category ids and rollback summary. Rollback:
   restore product 1's `category_id = 2` and `company_id = NULL` first, then
   use the exact `products_categories` ids printed by the command to delete the
   newly copied/default roots, and set the original category rows' `company_id`
   back to `NULL`. Product 1's category foreign key cascades on delete, so
   reversing that order would delete the product. Before deleting those roots,
   verify that no other products reference them; if any do, stop for a
   data-aware rollback. Do not guess ids.

5. **Run these read-only verification queries.** An empty result is expected for
   each exception query unless stated otherwise:

   ```sql
   SELECT user_id, company_id, COUNT(*) AS memberships
   FROM user_allowed_companies
   GROUP BY user_id, company_id
   HAVING COUNT(*) > 1;

   SELECT id, name, seat_limit
   FROM companies
   WHERE seat_limit IS NOT NULL;

   SELECT id, company_id, category_id
   FROM products_products
   WHERE id = 1 AND company_id = 2;

   SELECT id, name, company_id
   FROM products_categories
   WHERE company_id IS NULL;

   SELECT c.id, c.name
   FROM companies AS c
   LEFT JOIN products_categories AS pc ON pc.company_id = c.id
   WHERE c.deleted_at IS NULL AND pc.id IS NULL;

   SELECT id, company_id
   FROM partners_partners
   WHERE id BETWEEN 5 AND 14 AND company_id IS NOT NULL;

   SELECT id, company_id
   FROM employees_employees
   WHERE id BETWEEN 1 AND 10 AND company_id IS NOT NULL;
   ```

   The product query should return product 1 with `company_id = 2`; the other
   six queries should return no rows. Rollback: these are read-only checks, so
   there is no database rollback. Stop the rollout and restore the previous
   application release or backup if any result is unexpected.

6. **Run the throwaway-company isolation check from the SaaS administration
   plan.** Create a throwaway company through the normal application path,
   create one contact, product, category and tag in it, and verify as a normal
   user of an existing company that list queries, direct URLs, relations,
   search/export and API reads do not expose those rows. Verify the throwaway
   user's own company can read its rows, then remove the throwaway company and
   confirm its tenant rows were removed by the normal cascade/cleanup path.
   Do not use customer data. Rollback: if any isolation assertion fails, stop
   onboarding, disable the affected entry point, delete the throwaway records
   only, and restore the pre-deploy application/backup after investigation.

7. **Rollback per the incident decision.** For an application defect, redeploy
   the previous release and keep the backup identifier attached to the incident.
   For a migration or backfill defect, stop writes first, preserve the failing
   output and database snapshot, and use the reviewed data rollback from steps 3
   and 4. Re-run steps 5 and 6 before accepting production again.
