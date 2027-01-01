# Giving clients API access

DEKA ERP exposes a token-authenticated REST API under `/admin/api/v1/*`,
contributed by the sales, purchases, accounts, inventories, partners,
products, projects, security and support plugins. Reference docs live at
`/api/docs` (sign-in only) and, for Company Admins and up, under **Help ›
Developers** - see "Reference docs" below.

**This is the only API clients should ever be given.** The database also sits
behind Supabase's Data API, which is deliberately closed - see
[supabase-database.md](supabase-database.md). Never reopen that as a
shortcut: it bypasses every permission, policy and company scope below.

## Onboarding a client

A token inherits the permissions of the user it belongs to, so access is
granted by creating a user, not by creating a token.

1. **Create a dedicated user** for the client - never reuse a human's
   account, and never an admin's.
2. **Give it a role** (Filament Shield) carrying only the resources that
   client needs.
3. **Restrict its companies** if the client should only see one tenant.
4. **Issue a token** by calling `login` as that user, scoping it to what the
   integration actually does. Send `login` (email or username, as on the
   sign-in page; since 2026-12-18) or `email` (kept for existing
   integrations). A wrong username or password answers 422 with the same
   message; five attempts a minute per name and address.

```bash
curl -X POST https://cloud.dekacentral.com/admin/api/v1/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
        "email": "integration@acme.example",
        "password": "...",
        "token_name": "acme-warehouse-sync",
        "abilities": ["read"]
      }'
```

```bash
curl https://cloud.dekacentral.com/admin/api/v1/sales/orders \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

`Accept: application/json` matters: without it some framework-level errors
render as HTML rather than JSON.

Price lists are read-only: `GET /admin/api/v1/products/price-lists` and
`GET /admin/api/v1/products/price-lists/{id}`. Creating or editing a list
stays on the screens. On a sales order or customer invoice, a line may omit
`price_unit`; the customer's list or the product price is filled in. A sent
price is kept. The document returns `price_list_id`.

### Mobile app endpoints (2026-12-18)

The endpoints the mobile app needs. Each runs under `auth:sanctum`, the
`X-Company-Id` selector and its plugin's module switch, like every plugin route.

- `GET /admin/api/v1/me` (read): the person (`id`, `name`, `email`,
  `username`, `language`), the companies they are a **member** of (`id`,
  `name`, `currency`, `timezone`: the application's zone, as companies have
  none of their own yet), `default_company_id` and `capabilities` per company id:
  booleans `owner_home`, `approvals`, `push`, `driver`, `accounting`,
  `payments`, `expenses`, `inventory`, `transfers`, `stock_count`,
  `manufacturing`, `quality_check`, `procedures`; false hides that area.
  Each is the web's own rule for that company, registered by the plugin that
  owns it in `Support\Services\AppCapabilities`; a rule that cannot be
  decided reads false. `push` and `driver` have no server rule yet;
  `procedures` is true for whoever may read that company's procedures. A Super
  Admin with no membership gets an empty company list.
- `GET /admin/api/v1/accounts/customers/{id}/balance` (read): `total_due`,
  `overdue` and `oldest_due_date` in the company's own currency, from the
  customer statement's reader of posted, unpaid receivable lines
  (`CustomerStatement::openReceivableLines()`). Another company's customer
  answers 404. Needs the contact's `view` and the invoices `viewAny`.
- `GET /admin/api/v1/invoices/expenses/form-options` (read) and
  `POST /admin/api/v1/invoices/expenses` (write, multipart): every write goes
  through `ExpenseRecorder` and the receipt through `storeReceipt()`. Send an
  `Idempotency-Key` header (at most 255 characters): the same key and body
  return the first expense with 200; another body answers 409. Form options
  also give `defaults` (`currency_id`, `journal_id`, `account_id`): the web
  form's starting values, null where it has none. Keys are kept
  per company in `support_api_idempotency_keys`; a refused request does not
  spend its key. Needs `create_invoice_expense`.
- `GET /admin/api/v1/manufacturing/orders` (read): `filter[scheduled]=today`
  or a date, `filter[state]=confirmed,progress`, `per_page` up to 100.
  `reference` is the order number, `quantity_done` the quantity being
  produced, `scheduled_at` the scheduled start, `components` the planned raw
  materials (`product_id`, `name`, `uom`, `quantity`). Needs the manufacturing order
  `viewAny`.

Added 2026-12-19. **Every write below and the expense above takes an
`Idempotency-Key`** except phones (the address is the key): one store,
`Support\Services\IdempotentWrites`, per company and kind of write. The same
key and body answer with the first result; another body answers 409; a refused
request stores nothing.

- `GET /admin/api/v1/accounts/invoices/{id}/pdf` (read): the printed document
  the web makes, inline `application/pdf`, `private, no-store`, never a public
  link. Customer invoices and credit notes the person may `view`.
- `GET /admin/api/v1/accounts/invoices/{id}/payment-options` (read): `journals`
  (`id`, `name`, `type`), `default_journal_id` (last used, else the first),
  `amount_due` (text) and `currency`: what Record payment offers on the web,
  for the same people.
- `POST /admin/api/v1/accounts/{invoices|bills|credit-notes|refunds}/{id}/pay`
  takes the `Idempotency-Key` too (2026-12-20). A repeated part payment
  answers with the document and books nothing. Without a key every request is
  a new payment.
- `filter[search]` (2026-12-20): `inventories/products` finds part of the
  name, reference or barcode; `accounts/invoices` part of the number or the
  customer's name. `inventories/products` also takes the exact
  `filter[barcode]`, a product's own or one of its packagings' (one rule,
  `BarcodeFilter`). The `inventory` flag of `/me` needs both
  `view_any_inventory_product` and `view_any_inventory_quantity`.
- `GET /admin/api/v1/attention` (read): the Overview's Needs attention items the
  person sees: `id` (a stable key the app maps to its own screen), `type`,
  `label`, `count`. Never an admin address.
- `GET /admin/api/v1/dashboard/today` (read): `currency`, `as_of`, and
  `sales`, `cash_in`, `cash_out`, `owed_to_you`, each left out when the person
  may not see that section. Both answer 403 to a person without the Overview.
  Since 2026-12-30 (owner's Home), also, each only when allowed and absent
  otherwise: `yesterday` `{sales, cash_in, cash_out}` (today's own closures
  over yesterday); `factory` `{produced: {today, yesterday}, uom, stock,
  held_batches}` (Factory reports page; `ClosingReports::day()`, stock =
  finished bags expected on the floor); `gate` `{sales: {today, yesterday},
  loads: {today, yesterday}, waiting_invoice, money_held}` (Closing report
  page and gate sales on; sales money, loads in bags, waiting and held over
  all days); `trips` `{on_road, delivered: {today, yesterday}, failed:
  {today, yesterday}, vehicles_out}` (Logistics dashboard and its trip and
  shipment tiles). Money is text with 2 decimals, bags text, counts numbers.
  Blocks are registered in support's `HomeBlockRegistry` by the owning
  module and sent only to a member of the company (or staff).
- `GET /admin/api/v1/dashboard/overview?group=all|sales-purchases|operations|accounting`
  (read, 2026-12-29; optional `start_date`, `end_date` as `Y-m-d`, default the
  year to date as on the web): the web Overview board. `groups` (only tabs the
  person has a section in, `all` first), `period`, `figures` (`key` such as
  `sales.1`, `section`, `module`, `label`, `value` and `note` as the web prints
  them, `tone`, `trend` `{text, direction}` or null), `attention` (the shape of
  `/attention`), `money` (`currency`, `in`, `out` numbers, or null when the
  person may not see the cash chart or money), `charts` (`key`, `module`,
  `title`, `summary`, `months` of `{month: YYYY-MM, label, value, axis_value}`).
  Read through `OverviewBoard::boardFor()`, the board's own reader: the app
  computes nothing. A group the person may not see answers 404; 403 as
  `dashboard/today`.
- `GET /admin/api/v1/approvals` (read) and
  `POST /admin/api/v1/approvals/{type}/{id}/decision` (write; `decision`
  approve or refuse, `reason` required to refuse): `vehicle_booking`,
  `purchase_order` and `expense` (a **Logistics** expense; expenses of the
  Expenses screen have no approval). Each item lists the `actions` open to the
  person. An item they may not decide answers 404.
- `GET /admin/api/v1/water-factory/batches` (`filter[quality_state]`),
  `GET .../batches/{lot}`, `POST .../batches/{lot}/release` and `/hold`: for a
  person with `release_inventory_lot`. A failed check answers 422 under
  `errors.results`, an already decided batch under `errors.lot`. `reason` is
  what a person wrote when they last held or rejected the batch, and null for
  one that only waits after production.
- `GET /admin/api/v1/water-factory/shifts/form-options` and
  `POST /admin/api/v1/water-factory/shifts`: the body's `submission_key` is the
  idempotency key. Needs create and submit on shifts. The shift makes its own
  manufacturing order, so `manufacturing_order_id` is refused.
  `rejected_quantity` counts single sachets, never bags.
- `GET /admin/api/v1/procedures` (`filter[search]`) and
  `GET /admin/api/v1/procedures/{id}` (read): published procedures only, for a
  person who may read them. `body_html` is built by the server from plain text
  with small photos inside it; an attachment's `url` works for ten minutes
  without a token and stops when the person loses access.
- `POST /admin/api/v1/me/devices` (`platform`, `token`) and
  `DELETE /admin/api/v1/me/devices/{id}`: the phone's push address, stored
  encrypted, for a member of the company. Signing out removes it. Nothing is
  sent yet, so `push` stays false in `/me`.

## Token scopes

`abilities` accepts `read`, `write` and `*`, enforced by
`App\Http\Middleware\EnforceApiTokenAbilities`, which maps the HTTP method
onto an ability - safe methods need `read`, everything else needs `write`.
A `["read"]` token cannot POST, PATCH or DELETE anything.

**`abilities` defaults to `["*"]`**, so a caller that omits it gets a
full-access token, and every token issued before scoping existed keeps
working. Always pass `["read"]` for an integration that only reports.

Scoping is coarse by design: it is a blast-radius control, not a replacement
for the role. A `write` token can still write anything its *user* may write,
so the role is what limits which resources are reachable at all.

## Rate limiting

Every plugin API route runs under the `api` limiter
(`App\Providers\AppServiceProvider`), keyed on the token id so one client
cannot spend another's budget. The default is 120 requests/minute per token,
set with `API_RATE_LIMIT`.

The routes are grouped in `Systems365\PluginManager\PackageServiceProvider`
rather than in each plugin's route file - a plugin added later inherits the
throttle automatically, and no route file can forget it.

## Revoking access

**Settings -> API Tokens** issues and revokes them. Issuing asks which user the
token acts as, a label to recognise it by, and its scopes; the token is shown
once, because Sanctum stores only a hash. The table shows every live token,
which user it speaks for, when it was last used and when it expires.

The page is gated on `view_any_security_user` - whoever administers users
administers their tokens.

Revoking is also possible without the screen:

- the client's own `POST /admin/api/v1/logout` drops the token it presented;
- deleting the row in `personal_access_tokens` kills a specific token;
- disabling the user kills every token they hold, which is the reliable
  lever when a client relationship ends.

Tokens expire after `SANCTUM_TOKEN_EXPIRATION` minutes. **Production sets
1440 - 24 hours** (the framework default is 43200). A machine-to-machine
integration therefore has to re-authenticate daily, storing the client's
password to do it. That is a deliberate trade-off, but if long-lived
integrations are the goal, raise it for the API and accept the longer-lived
credential, or build refresh into the client.

## Reference docs

Both references are built from one source: the Scribe endpoint files committed
in `.scribe/endpoints/*.yaml`, read by `Systems365\Support\Services\ApiReference`.

- **Help › Developers** (in the app). Visible to Company Admin, Multi-Company
  Admin and Super Admin - the same rule as the administrator guide
  (`GuideAudience::Admin`). Everyone else sees no tab, and the page refuses it
  even when `?tab=developers` is in the URL. It lists only the modules the
  **current company** has (`PluginEntitlement`, the same check
  `plugin.entitlement:<plugin>` applies to the API routes), with the core
  Contacts and Settings APIs always present and sign-in/sign-out under Getting
  started. Getting started states the base URL, the rate limit
  (`API_RATE_LIMIT`), the token lifetime (`SANCTUM_TOKEN_EXPIRATION`) and the
  current company's id for `X-Company-Id`, all read from configuration.
- **`/api/docs`** (Scalar, full reference, every module). **Sign-in only, always**
  (user decision, 2026-11-25): a guest is redirected to `/admin/login`, and so
  is a guest asking for `/api/docs.openapi` or `/api/docs.postman`. Served by
  `Systems365\Support\Http\Controllers\ApiDocsController`; Scribe's own routes are
  off (`scribe.laravel.add_routes = false`). `SCRIBE_DOCS_PRIVATE` no longer
  exists. Scalar is loaded from jsDelivr at a pinned version with a
  Subresource Integrity hash, with telemetry off and no request proxy.

The OpenAPI document and the Postman collection are generated from the
committed files on first request and kept under `storage/framework/cache/api-docs/`
(per container, rebuilt when the files change). Nothing runs at deploy, and no
database or network is needed. Before 2026-11-25 `/api/docs.openapi` read
`storage/app/private/scribe/openapi.yaml`, which only exists where someone ran
`scribe:generate`, so production answered 500 (Sentry DEKAERP-26).

### Regenerating after an API change

Run Scribe locally against a seeded development database (its response calls
send real GET requests to the app inside a transaction), then commit the
changed `.scribe/` files:

```bash
docker compose run --rm laravel.test php artisan scribe:generate
```

That one command is all: the Developers tab and `/api/docs` pick up the new
files by their content hash. The files Scribe also writes
(`storage/app/private/scribe/*`, `resources/views/scribe/index.blade.php`) are
unused and ignored. Example responses come from that database, so generate
against seed data, never a copy of a customer's. A new Scribe group must be
mapped to its plugin in `ApiReference::MODULES`, or the Developers tab will not
show it (`DevelopersSectionTest` fails until it is).
