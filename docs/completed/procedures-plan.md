# Procedures (SOP library) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

Status: **planned 2026-12-17**, mockup approved by the owner the same day
("mock up approved. create the plan"). Not started. Q1-Q3 answered the same
day (§4): staff only, every plan, no private spaces. Built one task at a
time, each checked by a fresh reviewer.

**Goal:** a per-company library of written procedures (how a device is
configured, how a tracker is installed in a given vehicle, how the company
does a task), with photos per step, linked products, owners who re-check
them, field notes, version history, training tracks, a phone step view, a
Google Docs import, and Deka AI answering from them.

**Architecture:** a new optional plugin `procedures` (namespace
`Systems365\Procedure`), granted per company through `company_plugin` like
every module. Records are company-scoped (`BelongsToCompany`, no
`OwnershipScope`: everyone in the company with the read permission reads
everything). One service per write path repeats every guard, because the
super-admin `Gate::before` skips policies. Products, Deka AI and the
Overview receive contributions through their existing registries; nothing
in a core plugin names `procedures` except Deka AI's tool list, which
already names modules (protected decision, Deka AI).

**Tech stack:** Laravel 13, Filament 5, Livewire 4, Pest 4, PostgreSQL. No
new dependency: HTML import uses PHP's `ZipArchive`, `DOMDocument` and the
installed `ezyang/htmlpurifier`.

**Spec:** this document §1-§4, and the approved mockup
<https://claude.ai/artifact/FDVR3r8xFG1g7ty1feSywQ> (screens 1 Library,
2 One procedure, 3 Installer's phone). The mockup's words are the screen
copy unless §3 says otherwise.

## 1. Why, and for whom

- **TRACE365** (user, 2026-12-17): "how to configure certain devices - their
  staff learn and use as a doc to support sales".
- **HiTrace** (same day): "also does installation, so how certain vehicles
  are installed". Today they keep this in one Google Doc with tabs.
- Benchmarks merged (owner's list): iFixit / Dozuki (steps as the unit,
  photos per step, tools, difficulty, time, comments per step), Teltonika
  Wiki (device pages, copyable commands), Trainual (training tracks and
  progress), Odoo Knowledge (linked to ERP records), Confluence / Jira wiki
  (spaces, page tree, history and restore), plus Guru (an owner re-checks
  each procedure on a schedule).
- Not Zoho Books: Zoho has this only as a separate app (Zoho Learn). Our edge
  is that a procedure sits next to the product, the invoice and Deka AI.

**Goals:** staff find the right procedure in seconds (search by product,
make, model, year), follow it on a phone beside the vehicle, add what they
learn in the field, and managers know who has learnt what and which
procedures are out of date.

**Non-goals (v1):** quizzes, screen recording, approval workflows before
publishing, per-space read permissions, customer-facing pages (§4 Q1),
real-time co-editing, comments on single words.

**Anti-goals:** a file dump nobody opens (every procedure is steps, not just
an attachment); one company ever seeing another's procedures, photos or
notes (HiTrace and TRACE365 work in the same trade); Deka AI quoting a
procedure to someone who may not read it, or learning a shared saved answer
from it.

## 2. Decisions (D-SOP-n)

Each is the default the plan builds. "Owner" marks one the owner may still
change (§4).

| # | Decision | Why |
| --- | --- | --- |
| D-SOP-1 | New plugin `procedures`, namespace `Systems365\Procedure`, Shield plugin key `procedure` (namespace segment). Granted to every company on first install, like other modules; no extra company switch. | Same shape as every module; a switch would be one more setting (voice: "extra settings"). |
| D-SOP-2 | Structure: **Space** → **Folder** (nested, `parent_id`) → **Procedure**. A space has a name, icon and sort. | Confluence page tree; matches the mockup's "Vehicle installs › Toyota". |
| D-SOP-3 | A procedure is a header (title, summary, difficulty easy/medium/hard, minutes, tools text, safety note, tags, products, owner, check interval) and ordered **steps**. A step has a title, text lines, up to 6 photos with captions, and an optional **command** (plain text shown with a Copy button). | iFixit steps + Teltonika commands. A command is text so it can be copied, never only in a screenshot. |
| D-SOP-4 | States: `draft` and `published`. Readers see only the published version. Publishing writes an immutable **version** snapshot (JSON of header and steps, photo paths included). Restore copies a snapshot into the draft; it never edits a version. | Confluence history; a wrong edit is undone without losing the old text. |
| D-SOP-5 | Tags are per company (`unique(company_id, name)`, like product and contact tags). A tag that is a year range (`2016–2020` or `2016-2020`) also matches any year inside it in search. | HiTrace searches "Hilux 2018"; TRACE365 needs no years, so years are just tags. |
| D-SOP-6 | Products: a procedure links to products of its own company or shared ones; another company's product is refused, never dropped silently. The product page shows "How to set this up" (published procedures only) through `ProductSchemaRegistry`. | Odoo-style link; the tenant rule from §4k of the company-admin plan. |
| D-SOP-7 | Owner and check: each procedure has an owner (a member of its company) and `check_every_days` (default 90; 0 = never). "Mark as still correct" sets `checked_at`. Due and overdue procedures appear in Needs attention and the Overview card for the owner and for editors. No email in v1. | Guru. |
| D-SOP-8 | Field notes: anyone who can read may add a note to a step (text, optional one photo). Editors see open notes, "Add to the steps" (opens the editor at that step and marks the note used) or "Dismiss". Notes are not chatter messages. | Per-step notes; chatter is per record and would mix them with history. |
| D-SOP-9 | Training tracks: an ordered list of published procedures, assigned to roles and/or users of the company. A reader confirms "I have read this" at the end of a procedure; the read is stored against the version. Publishing may tick "Ask everyone to read it again", which makes earlier reads of that procedure no longer count. Progress: per person, per track. | Trainual, without quizzes. |
| D-SOP-10 | Files: photos (jpg, png, webp) and attachments (pdf, jpg, png, webp, docx, xlsx, txt, csv, zip), type read from the content, random name, company prefix, max 20 MB per attachment and 10 MB per photo, through one support rule `Support\Support\CompanyFiles` (Fleet's `FleetFiles` becomes a subclass). Attachments are always served as downloads, never inline. | One rule, one place (FleetFiles, receipts). Settings files travel as .txt or .zip. |
| D-SOP-11 | Phone: the read page has a "Step by step" mode (one step per screen, big photo, Back / Next, progress dots, add a note), used automatically below 640 px and by a button on desktop. Print uses a print stylesheet on the same page. | Mockup screen 3; no separate PDF layout to maintain. |
| D-SOP-12 | Deka AI: two tools, `search_procedures` and `read_procedure`, offered only when the company has agreed to send company data (`data_tools_enabled`) and the person may read procedures in that company. An answer that used them is marked `used_company_data = true`, so `AnswerLearning` never learns from it, and `guideToolsOnly` never includes them. | Company text leaves for the AI provider only with the company's consent (protected decision, Deka AI). *Superseded in part 2026-12-19 (coordinator):* the figures agreement promises counts and totals only, never names or notes, so procedure text has its own agreement, `procedures_text_enabled` (off by default, given by a Company Admin of the company, who and when stored). Without it, or without AI, the person gets matching titles and links from our own code and the model only the number found. |
| D-SOP-13 | Google Docs import: the user downloads the Doc as **Web page (.html, zipped)** and uploads the zip. Each top-level heading (or each tab, if the export carries tabs) becomes a **draft** procedure in a chosen folder; second-level headings or numbered items become steps; each image goes to the step it follows. Nothing is published by the import. | No new dependency (docx would need phpword). Draft-only so a person checks each one. |
| D-SOP-14 | Permissions (Shield, key `procedure`): `view_any`/`view` read; `create`/`update` edit; `delete` (a published procedure is archived, never hard-deleted while a track or a version references it); `publish_procedure_procedure` publishes; `manage_procedure_track` manages tracks. Role templates: every template gets read; Company Admin gets all. Existing roles get read once, on the plugin's first install (`ProcedureServiceProvider::grantReadToExistingRoles()`, like Deka AI; *changed 2026-12-17 from "from a migration"*: until the plugin is installed the Roles screen has no Procedures boxes, so saving a role deleted a grant written at deploy). | Readers are everyone; writers are few. |

## 3. Screens (from the approved mockup)

- **Procedures** top-level menu (cluster `Procedures`), pages: Library (mockup 1), a procedure's read page (mockup 2, with Step by step = mockup 3), the edit form, Tracks, Import from Google Docs, Spaces (configuration).
- Library: left column "New procedure" (editors), space tree with counts, "Your training" card; main: breadcrumb, title, search with "Ask Deka AI" (opens the Deka AI panel with the query), chips for the folder's most used tags, list rows (thumbnail of the first photo, title, "N steps · M min · Difficulty · Owner · checked <date>", tags, badge Checked / Draft / Due soon / Overdue), then "Due for a check" and "Team training" (managers only).
- Read page: as mockup 2. Share link is **not** built in v1 (§4 Q1); its button is left out.
- Words: the mockup's copy; "Procedures" is the menu name (not "SOP").

## 4. Questions for the owner (answered 2026-12-17)

Answered by the owner on 2026-12-17: Q1 staff only, Q2 every plan, Q3 no private spaces (all three as recommended). Build method: one agent per task with a fresh reviewer before the next task.

- **Q1. Customers:** should customers ever see a procedure (a share link or a print sent with an invoice)? *Default: staff only in v1.* If yes later, reuse the share-link pattern of `InvoiceShareLinks` (hashed token, expiry, noindex, one 404).
- **Q2. Plans:** which billing plans include Procedures? *Default: every plan* (granted on first install like other modules).
- **Q3. Private spaces:** should a space be limited to some roles (for example "Company rules" for managers)? *Default: no; every reader reads every space.*

## Global Constraints

- PHP ≥ 8.4.1, Laravel 13, Filament 5, Livewire 4, Pest 4; tests in the Sail image, one database per run (`aureuserp_testing_sop`), never `artisan test` inside the container; `php -d max_execution_time=0 vendor/bin/pest`.
- Plugin folder `plugins/systems365/procedures`, composer name `365systems/procedures`, version `1.0.0`, provider `Systems365\Procedure\ProcedureServiceProvider`, plugin id and `$name` `procedures`, icon `procedures`.
- Table prefix `procedures_`. Every migration listed literally in `hasMigrations([...])`; run support `Plugins/MigrationRegistrationTest`.
- New resources split into `Schemas/XForm.php`, `Schemas/XInfolist.php`, `Tables/XsTable.php`.
- Never gate in `ProcedurePlugin::register()` beyond `Package::isPluginInstalled`; per-company gating in `canAccess()`, `canViewAny()`, policies and services.
- A page with its own `canAccess()` checks its permission explicitly (`auth()->user()?->can(...)`), never `parent::canAccess()`.
- Translations: en, ar, es, fr, pt_BR, ru, sw; quoted numeric keys; apostrophes escaped `\'`; `php -l` each locale file.
- Why-comments at every guard; CHANGELOG under "## Unreleased"; `docs/change-log.md` entry per package; AGENTS.md protected decision when the plugin ships.
- No AI attribution in commits.

## Review Focus

1. **Another company's ids in a request** (folder, product, tag, owner, track member, photo path) → refused with a validation error naming the field, never saved and never silently dropped. Pinned in Tasks 2, 4, 7.
2. **A reader who is not an editor** opens a draft-only procedure by URL → 404, and Deka AI never returns its text. Pinned in Tasks 5, 9.
3. **Uploaded file lying about its type** (a script named `.jpg`, an SVG with script, a 25 MB PDF) → refused before storage. Pinned in Task 3.
4. **Publishing twice at the same moment** (double click) → one version, numbered once. Pinned in Task 4.
5. **Two companies with the same tag name or the same folder name** → independent; search in one never returns the other's procedures. Pinned in Tasks 2, 6.

---

## File structure

```
plugins/systems365/procedures/
  composer.json
  config/filament-shield.php
  database/migrations/2026_12_18_00000{1..6}_*.php
  database/factories/{Space,Folder,Procedure,Step,Track}Factory.php
  resources/lang/{en,ar,es,fr,pt_BR,ru,sw}/*.php
  resources/views/filament/pages/{library,read-procedure,import-google-doc}.blade.php
  resources/views/filament/pages/partials/{step,step-by-step}.blade.php
  src/ProcedureServiceProvider.php, src/ProcedurePlugin.php
  src/Enums/{ProcedureState,Difficulty,NoteState}.php
  src/Models/{Space,Folder,Procedure,Step,StepPhoto,Attachment,Tag,Version,FieldNote,Track,TrackItem,Read}.php
  src/Policies/{ProcedurePolicy,SpacePolicy,TrackPolicy}.php
  src/Support/ProceduresAccess.php
  src/Services/{ProcedureWriter,Publisher,ProcedureSearch,ProcedureChecks,FieldNotes,Training,GoogleDocImport,ProcedureFiles}.php
  src/Filament/Clusters/Procedures.php
  src/Filament/Clusters/Procedures/Pages/{Library,ReadProcedure,ImportGoogleDoc}.php
  src/Filament/Clusters/Procedures/Resources/{ProcedureResource,TrackResource,SpaceResource}/...
  src/Filament/{OverviewCard,ProductContributions}.php
  tests/Feature/*.php, tests/Helpers/ProcedureHelper.php
plugins/systems365/support/src/Support/CompanyFiles.php            (new, Task 3)
plugins/systems365/fleet/src/Support/FleetFiles.php               (calls CompanyFiles, Task 3)
plugins/systems365/assistant/src/Ai/Tools/{SearchProcedures,ReadProcedure}.php (Task 9)
plugins/systems365/assistant/src/Ai/DekaAgent.php                  (Task 9)
plugins/systems365/security/src/Services/RoleTemplateProvisioner.php (Task 1)
plugins/systems365/plugin-manager/config/plugin-manager.php        (Task 1, if a list needs it)
plugins/systems365/support/resources/guides/guide-procedures.json  (Task 11)
plugins/systems365/support/src/Services/GuideLibrary.php           (Task 11, SOURCE_FILES)
bootstrap/providers.php, phpunit.xml, composer.json (merge-plugin include)
```

---

### Task 1: Plugin skeleton, access rule, permissions and role templates

**Files:**
- Create: the plugin folder above (provider, plugin, cluster, `ProceduresAccess`, shield config, migration 000001 `create_procedures_spaces_and_folders_table`, en lang `procedures.php`), test `tests/Feature/ProceduresModuleTest.php`.
- Modify: `bootstrap/providers.php`, `phpunit.xml` (suite `ProceduresFeature`), `security/src/Services/RoleTemplateProvisioner.php`. *(The planned security migration `2026_12_18_000001_grant_procedures_read_to_roles.php` was built, then replaced before release on 2026-12-17 by a first-install grant in `ProcedureServiceProvider`; see D-SOP-14.)*

**Interfaces:**
- Produces: `ProceduresAccess::enabledFor(?int $companyId): bool` (grant only, `PluginEntitlement::enabledForCompany('procedures', $id)`), `enabledForCurrent(): bool`, `ensureEnabled(?int $companyId): void` (throws `ProceduresNotEnabledException`), `mayRead(User $user, int $companyId): bool` (membership first, read through `TenantRoleResolver::membershipIds()`, the one reader of memberships; a global role is true for every company id. Then `view_any_procedure_procedure`), `mayEdit(User, int): bool` (`update_procedure_procedure`), `mayPublish(User, int): bool`, `mayManageTracks(User, int): bool`.
- Produces: models `Space` (`company_id`, `name`, `icon`, `sort`), `Folder` (`company_id`, `space_id`, `parent_id`, `name`, `sort`), both `BelongsToCompany`; `Folder` uses `InheritsParentCompany` from its space.

Status 2026-12-18: **done** on `feature/procedures` (minimal `ProcedureResource` and `TrackResource` registered only so Shield generates the names, both refusing every visit until Tasks 5 and 8; details in `docs/change-log.md`).

- [x] **Step 1: Write the failing tests** in `ProceduresModuleTest.php`:
  - `it('is off for a company without the grant')` → `ProceduresAccess::enabledFor($company->id)` false after removing the `company_plugin` row.
  - `it('lets a member with the read permission read, and refuses a non-member holding the same role')`.
  - `it('generates the permissions the screens check')` → `FilamentShield` resources include `view_any_procedure_procedure`, `publish_procedure_procedure`, `manage_procedure_track`.
  - `it('gives every role template read and the Company Admin everything')`.
  - `it('files a folder under its space\'s company, whoever creates it')`.
- [x] **Step 2:** run `vendor/bin/pest plugins/systems365/procedures/tests/Feature/ProceduresModuleTest.php` → FAIL (class not found).
- [x] **Step 3:** build the skeleton by copying the shape of `water-factory` (provider with literal `hasMigrations`, install command `->installDependencies()->runsMigrations()`, dependencies `['products']`), `ProceduresAccess` as above, `RoleTemplateProvisioner`: add `'procedure' => self::VIEW` to every template, and procedure FULL to the administrators' business role (`BUSINESS_ROLE_PLUGINS`, through `coverBusinessRole()`); the Company Admin role itself stays free of business permissions, and `ProceduresAccess` admits a member Company Admin directly. Existing non-system roles (not Company Admin) get `view_any_procedure_procedure` and `view_procedure_procedure` once, on the plugin's first install (`ProcedureServiceProvider::grantReadToExistingRoles()`; built first as a security migration, replaced 2026-12-17, see D-SOP-14).
- [x] **Step 4:** regenerate the autoloader (`composer dump-autoload --no-scripts` in the Sail image), run the test file, plus security `RoleTemplateTest` and support `Plugins/MigrationRegistrationTest` → PASS. *(Note 2026-12-17: `RoleTemplateTest` "keeps factory templates narrow" fails on develop too, pre-existing and unrelated; the reviewer saw 8 passed, 1 failed on develop.)*
- [x] **Step 5:** commit "Procedures: plugin skeleton, access and permissions".

### Task 2: Procedures, steps, tags, products and the writer

**Files:**
- Create: migrations 000002 `create_procedures_table` (procedures, steps, tags, `procedures_procedure_tag`, `procedures_procedure_product`), models `Procedure`, `Step`, `Tag`, enums `ProcedureState` (`draft`, `published`, `archived`), `Difficulty` (`easy`, `medium`, `hard`), service `ProcedureWriter`, policy `ProcedurePolicy`, factories, test `tests/Feature/ProcedureWriterTest.php`.

**Interfaces:**
- Consumes: Task 1 `ProceduresAccess`.
- Produces: `ProcedureWriter::save(?Procedure $procedure, array $data, User $actor): Procedure` where `$data` = `{folder_id:int, title:string, summary:?string, difficulty:Difficulty, minutes:?int, tools:?string, safety_note:?string, owner_id:int, check_every_days:int, tags:string[], product_ids:int[], steps: list<{id:?int, title:string, body:string, command:?string, photos: list<{path:string, caption:?string}>}>}`. Always saves the **draft** (columns on `procedures_procedures` and `procedures_steps`); never touches a published version.
- Produces: `Procedure::published()` scope (state published), `Procedure::currentVersion(): ?Version` (Task 4).

Status 2026-12-17: **done** on `feature/procedures` (details in `docs/change-log.md`). As built: `ProcedureWriter` is resolved from the container (`app(ProcedureWriter::class)->save(...)`); `owner_id` defaults to the actor and `check_every_days` to 90; a non-empty `photos` list is refused (`steps.N.photos`) until Task 3 stores photos through `ProcedureFiles`, which replaces that refusal with the path check. Refusals: `folder_id` (missing, another company's, or moving a procedure to another company), `owner_id` (not an active member), `product_ids` (any id not the company's or shared), `steps.N.id` (another procedure's step), `AuthorizationException` (no edit permission), `ProceduresNotEnabledException` (no grant, Super Admin included). Migration 000002 also holds `state`, `published_at`, `checked_at`, `check_every_days` and `search_text`, so Tasks 4, 6 and 7 need no migration of this table. `Folder` refuses a parent in another space and a loop (`parent_id`); `Space.company_id` is no longer fillable. `ProcedurePolicy` (registered in the provider): a draft or archived procedure is visible only to editors. `currentVersion()` is left to Task 4.

- [x] **Step 1: Write the failing tests:**
  - `it('saves a draft with its steps in order and its company from the folder')`.
  - `it('refuses a product of another company, naming the field')` → `ValidationException` with key `product_ids`.
  - `it('refuses a folder or owner of another company')` (the owner must be a member of the folder's company). Photo paths are checked in Task 3, which adds `it('refuses a step photo path it did not store')` to this file once `ProcedureFiles::isPath()` exists.
  - `it('creates tags per company, so the same name in two companies stays two tags')`.
  - `it('refuses a reader without update permission, even a super admin acting in a company without the grant')`.
  - `it('keeps a command exactly as typed, spaces included')` → `'  setparam 2001:internet'` round-trips.
  - Added: `it('refuses a folder whose parent is in another space, or inside itself')`.
- [x] **Step 2:** run → FAIL. *(Not run separately: the tests were written with the code, and their first run passed.)*
- [x] **Step 3:** implement `ProcedureWriter::save()` in one transaction: `ProceduresAccess::ensureEnabled`, `mayEdit`, every id re-read past the scopes and checked against the folder's company; steps replaced by sort order (existing ids kept so field notes stay attached); tags `firstOrCreate` by `(company_id, name)`.
- [x] **Step 4:** run → PASS.
- [x] **Step 5:** commit "Procedures: procedures, steps, tags, products and the writer".

### Task 3: One rule for company files (photos and attachments)

**Files:**
- Create: `support/src/Support/CompanyFiles.php`, `procedures/src/Services/ProcedureFiles.php`, migration 000003 `create_procedures_photos_and_attachments_table`, models `StepPhoto`, `Attachment`, test `procedures/tests/Feature/ProcedureFilesTest.php`.
- Modify: `fleet/src/Support/FleetFiles.php` (extends `CompanyFiles`, keeps its constants and `FleetAccess` check), `config/livewire.php` only if a listed type is missing (it is not: all D-SOP-10 types are there).

**Interfaces:**
- Produces: `CompanyFiles::storeFile(UploadedFile $file, int $companyId, string $directory, array $types, int $maxKb, string $field): string` (types = content type ⇒ our extension), `CompanyFiles::isStoredPath(mixed $path, string $directory, array $extensions): bool`, `CompanyFiles::urlFor(int $companyId, ?string $path): ?string`.
- Produces: `ProcedureFiles::storePhoto(UploadedFile, int $companyId): string` (dir `procedures/photos`, 10240 KB, jpg/png/webp), `ProcedureFiles::storeAttachment(UploadedFile, int $companyId): string` (dir `procedures/files`, 20480 KB, D-SOP-10 list), `ProcedureFiles::isPath(mixed, string $kind): bool`, `ProcedureFiles::downloadResponse(Attachment): StreamedResponse` (always `Content-Disposition: attachment`, original name sanitised).

Status 2026-12-17: **done** on `feature/procedures` (details in `docs/change-log.md`). As built: `CompanyFiles::storeFile()` has an optional last `?string $message` (Fleet keeps its own message) and refuses SVG/HTML/XML/scripts even if a caller lists them; `ProcedureFiles` adds `attach(Procedure, UploadedFile, User): Attachment` (the guarded write path the Task 5 editor calls) and `photoExists()`; `ProcedureWriter` now saves step photos (path shape and existence on that company's disk checked, `steps.N.photos.M.path`; a step sent without `photos` keeps them); the download route is `/procedures/attachments/{id}` (outside `/admin`) and judges with `ProcedurePolicy::view()` called directly, so a draft's attachment is a 404 for readers. Expense receipts and booking photos keep their own copies (separate change).

Review follow-up 2026-12-17: `FleetFiles` calls `CompanyFiles` instead of extending it (a subclass inherited a public `storeFile()` that skipped `FleetAccess`); a refused attachment insert deletes the stored file; tests added for CSP and Cache-Control on the download, a guest redirect with no file, a zip named `.docx`, and another company's photo path on the tenant disk (local stand-in with the tenant prefix rule; S3 is not used in tests). **Next step, separate later change:** attachments sit on the public disk, so on tenant-s3 `/secure-storage/...` serves one to any signed-in member of that company who knows its 40-character key, skipping the Procedures permission and the draft rule (no page shows the key; same exposure as Fleet scans). Moving attachments to a non-public disk closes that.

- [x] **Step 1: Write the failing tests:**
  - `it('stores a real photo under the company prefix with a random name')`.
  - `it('refuses a script named photo.jpg and an svg')`.
  - `it('refuses an attachment over 20 MB')`.
  - `it('never accepts a stored path it did not write')` → `isPath('../../.env', 'photo')` false.
  - `it('serves an attachment as a download, never inline')`.
  - `it('refuses a download of another company\'s attachment with 404')`.
  - Added: `it('downloads a text file named as HTML as text, under its own extension')`; in `ProcedureWriterTest`, `it('refuses a step photo path it did not store')`.
- [x] **Step 2:** run → FAIL. *(Not run separately: tests written with the code; the first combined run had 3 test-side failures, fixed.)*
- [x] **Step 3:** move FleetFiles' body into `CompanyFiles` (finfo on content, random name, `CompanyStorage::run`), make FleetFiles delegate; build `ProcedureFiles`; a download route `procedures.attachment` (web, auth, `ProceduresAccess::mayRead` on the attachment's company, else 404).
- [x] **Step 4:** run this file **and** fleet `VehicleDocumentsTest`, `VehicleLogTest`, `VehicleBookingTest` → PASS.
- [x] **Step 5:** commit "Support: one rule for company files; Procedures photos and attachments".

### Task 4: Publish, versions and restore

**Files:**
- Create: migration 000004 `create_procedures_versions_table` (`procedure_id`, `number`, `snapshot` jsonb, `published_by_id`, `published_at`, `note`, `asks_reread` bool; unique `(procedure_id, number)`), model `Version` (immutable: `updating`/`deleting` hooks throw), service `Publisher`, test `PublishingTest.php`.

**Interfaces:**
- Consumes: Task 2 draft columns.
- Produces: `Publisher::publish(Procedure $p, User $actor, ?string $note, bool $askReread): Version`; `Publisher::restore(Version $v, User $actor): Procedure` (copies the snapshot into the draft, state stays as is); `Procedure::currentVersion(): ?Version` (highest number).

Status 2026-12-18: **done** on `feature/procedures` (details in `docs/change-log.md`). As built: `Publisher` is resolved from the container; `procedures_versions` also carries `company_id` (every Procedures row does; `Version` takes it from its procedure through `InheritsParentCompany`); `procedure_id` has no ON DELETE action, so a procedure with versions cannot be hard-deleted while a company delete still cascades. Beyond the plan: publish refuses an archived procedure (`procedure`) and one with no steps (`steps`), and a note over 2,000 characters (`note`); `publish()` also fills `search_text` from the published text (title, summary, tools, safety note, step titles, bodies, commands) for Task 6. Restore brings back the content (header text, difficulty, tags, products, steps, photos) through `ProcedureWriter::save()`, so every draft check applies; it keeps the procedure's current folder, owner and check interval, keeps a step's row when that step still exists, and needs `update` (not publish). A product or photo no longer valid refuses the restore naming the field. `Procedure::currentVersion()` reads past the scopes by the procedure's key. The read page (Task 5) must show `currentVersion()->snapshot` to readers, never the draft columns.

Review follow-up 2026-12-18: a publish of a procedure that is already published, whose draft equals the newest version's snapshot (compared as arrays, since jsonb reorders keys), with no note and no re-read request, returns that version instead of making another, so a double click gives **one** version (Review Focus 4); a note or a re-read request always makes a new one. Migration 000005 adds a PostgreSQL trigger on `procedures_versions` that refuses any UPDATE except clearing `published_by_id` (the users foreign key's SET NULL) and any DELETE sent directly; a DELETE fired by the company foreign-key cascade passes (`pg_trigger_depth() > 1`, checked on PostgreSQL 17). `publish()` and `restore()` first ask `ProceduresAccess::worksIn()` and answer someone outside the company with the same not-found message as a missing id. Finding on hard company deletes (reviewer note on `procedures_procedures.folder_id` restrictOnDelete): companies are soft-deleted; a hard delete exists only as Force delete on the Archived tab of Settings › Companies (`CompaniesTable`, `force_delete_support_company`, never for a Multi-Company Admin, never the default company). It catches `QueryException` and shows "could not be deleted", so a restrict foreign key there refuses the delete cleanly with no partial removal. Whether a company with procedures can be force-deleted depends on PostgreSQL's order of cascades (folder restrict versus procedure cascade). Many other tables reference companies too, so this is not specific to Procedures and no change was made.

- [x] **Step 1: Write the failing tests:**
  - `it('publishes version 1, then 2, and readers see the newest')`.
  - `it('numbers a double publish once')` → two `publish()` calls inside the same second under a row lock give numbers 1 and 2, never 1 and 1; the unique key is the backstop.
  - `it('never edits a version: restore copies it into the draft')`.
  - `it('refuses publish without publish_procedure_procedure')`.
  - `it('keeps a published procedure readable while its draft changes')`.
- [x] **Step 2:** run → FAIL. *(Not run separately: tests written with the code; the first run passed.)*
- [x] **Step 3:** `publish()` locks the procedure row, numbers `max+1`, snapshots header, steps, tags, product ids and photo paths, sets `state=published`, `published_at`; the read page reads the snapshot, not the draft columns. *(As built: nothing displays the snapshot yet; the read page is Task 5, which must read `currentVersion()->snapshot`.)*
- [x] **Step 4:** run → PASS.
- [x] **Step 5:** commit "Procedures: publish, versions and restore".

### Task 5: Library, read page and editor (Filament)

**Files:**
- Create: cluster `Procedures`, pages `Library`, `ReadProcedure`, resource `ProcedureResource` (form with a step repeater: title, body, command, photos via `ProcedureFiles::storePhoto` in `saveUploadedFileUsing`), `SpaceResource` (spaces and folders), blades `library`, `read-procedure`, partials `step`, `step-by-step`, en lang, test `ScreensTest.php`.

**Interfaces:**
- Consumes: Tasks 1-4; `ProcedureSearch` from Task 6 (the library calls `ProcedureSearch::search(int $companyId, string $query, ?int $folderId, array $tags): Collection`; until Task 6 lands, a plain title filter).
- Produces: route names `filament.admin.procedures.pages.library`, `...read-procedure` (`?procedure=<id>&step=<n>`); never hardcode them (use `getUrl()`).

Status 2026-12-18: **done** on `feature/procedures` (details in `docs/change-log.md`). As built: readers see only the published snapshot (`Support\ProcedureDocument::fromVersion()`); editors preview the draft with `?draft=1` under a banner; every refusal of the read page is one 404. `canAccess()` checks `ProceduresAccess::mayRead()` (membership, grant, then the permission) rather than a bare `can()`, and Library, ReadProcedure and `SpaceResource` are in the plugin's Shield exclude lists (a test asserts no `page_procedure_*` or space permission is generated). Spaces and folders open to editors (`update_procedure_procedure`, `SpacePolicy`) and delete only when empty. The module has its own sidebar entry (`NavigationGroup::Procedures`, Operations section). The resource list route redirects to the Library. The editor posts through `ProcedureWriter`; photos through `ProcedureFiles::storePhoto()` (removed photos are not deleted from storage: versions still show them); "Add a file" through `ProcedureFiles::attach()`. Publish and Restore sit on the read page (Restore per version in History). Styles are a scoped partial (no new Tailwind classes, no CSS build). Not built here: Mark as still correct, field notes and Due for a check (Task 7), Share link (Q1), other locales (Task 11).

Review fixes 2026-12-18 (after f057d4b8d): a version's snapshot also lists `attachment_ids`; readers see and download only those (`ProcedureFiles::mayDownload()`, shared by the read page and the download route), editors previewing the draft see every file. Attachments are stored on the private company disk (`CompanyStorage::PRIVATE_DISK`), served only through `procedures.attachment`; photos stay on the public disk. The Library sorts readers by the snapshot title. Folder, owner and next check date are procedure-level metadata read from the procedure, not the snapshot (intended, matches Task 4 restore, which keeps them).

- [x] **Step 1: Write the failing tests:**
  - `it('shows the library with spaces, counts and published procedures only to readers')`.
  - `it('shows a draft to an editor and answers 404 to a reader')`.
  - `it('opens the read page with steps, photos, products, tools, safety note and copyable command')` → assert the command text is inside a `<code>` and the Copy button exists.
  - `it('opens step 2 in step-by-step mode and moves to step 3 with Next')`.
  - `it('refuses the library to a member of a company without the grant')`.
  - `it('renders the whole admin page without error')` (full-page render, as support `SequencePolicyTest`).
- [x] **Step 2:** run → FAIL. *(Not run on its own: the tests were written with the screens; one batched run per task.)*
- [x] **Step 3:** build the pages to the mockup; `canAccess()` = `ProceduresAccess::enabledForCurrent() && auth()->user()?->can('view_any_procedure_procedure')`; print stylesheet in `read-procedure` (`@media print`: hide navigation and side panels, one step per block, photos 50% width).
- [x] **Step 4:** run → PASS; build support CSS from the project root if new utility classes are used, copy to `public/css/support/support.css`. *(No new utility classes: scoped CSS partial, no build.)*
- [x] **Step 5:** commit "Procedures: library, read page, step by step and editor".

### Task 6: Search (titles, steps, tags, products, year ranges)

**Files:**
- Create: `Services/ProcedureSearch.php`, test `SearchTest.php`.

**Interfaces:**
- Produces: `ProcedureSearch::search(int $companyId, string $query, ?int $folderId = null, array $tags = [], bool $includeDrafts = false): Collection<Procedure>` (max 50, best first); `ProcedureSearch::yearInRange(int $year, string $tag): bool`.

Status 2026-12-18: **done** on `feature/procedures` (details in `docs/change-log.md`). As built: `search()` has one more optional last parameter, `?int $spaceId` (the Library filters by space when no folder is chosen); a folder includes the folders below it (`Folder::subtreeIds()`, now also the Library's walker). It returns an Eloquent collection in ranked order. A **published** procedure is matched and ranked only on its newest version (snapshot title, tags, product ids, and `search_text`); a draft-state procedure only with `includeDrafts`, on its draft. An editor therefore does not find a published procedure by a word that is only in its unpublished draft either (the Library shows editors the published row, so a match would show text without the word). Every word must be found (AND); points per word: title 3, tag 2, other text or a product name 1; ties by the shown title. A year word (1950-2100) matches a tag of that year or a range with a hyphen, an en dash or an em dash, any tag containing it ("Hilux 2018", "MY2018"; review fix), and also the ordinary text fields (beyond the plan: "Hilux 2018 install" in a title should match "2018"). Year tags are looked up from the company's tag names, filtered in PHP by `yearInRange()`, and matched as bound values, so the range rule exists once. Query capped at 100 characters and 8 words (`words()`). No index: `ILIKE '%…%'` cannot use a btree, and `pg_trgm` is not justified at a company's library size. The Library uses the search whenever there is a query; with no query it keeps its title-sorted listing.

- [x] **Step 1: Write the failing tests:**
  - `it('finds "hilux 2018" in a procedure tagged Hilux and 2016–2020')`.
  - `it('accepts both an en dash and a hyphen in a year range')`.
  - `it('matches words in step text and linked product names')`.
  - `it('never returns another company\'s procedure with the same tag')`.
  - `it('ranks a title match above a step-text match')`.
  - Added: a reader (and an editor, for a published procedure) never matches a draft-only title, step, tag, product or year range, and the rank does not move; an editor finds a draft by its draft title, step, tag and product; wildcards are literal; caps on query, words and results; the Library searches through `ProcedureSearch`, best first.
- [x] **Step 2:** run → FAIL. *(Not run separately: tests written with the code. The first run of SearchTest alone: 9 passed, 1 failed, the Library test, because `search()` returned a plain collection the Library could not eager-load; fixed.)*
- [x] **Step 3:** query `Procedure::withoutGlobalScopes()->where('company_id', $companyId)` explicitly; split the query into words; a four-digit word between 1950 and 2100 matches either an equal tag or a range tag via `yearInRange`; other words `ILIKE` on title, summary, published snapshot text (a generated `search_text` column refreshed by `Publisher`), tag names and product names; score: title 3, tag 2, other 1.
- [x] **Step 4:** run → PASS.
- [x] **Step 5:** commit "Procedures: search by product, make, model and year".

### Task 7: Owners, checks and field notes

**Files:**
- Create: migration 000005 `create_procedures_field_notes_table` (`company_id`, `procedure_id`, `step_id` nullable, `body`, `photo_path` nullable, `author_id`, `state` open/used/dismissed, `handled_by_id`, `handled_at`), model `FieldNote`, enum `NoteState`, services `ProcedureChecks`, `FieldNotes`, `Filament/OverviewCard.php`, test `ChecksAndNotesTest.php`.

**Interfaces:**
- Produces: `ProcedureChecks::markChecked(Procedure, User): void` (owner or editor); `ProcedureChecks::due(int $companyId): Collection` (published, `check_every_days > 0`, `coalesce(checked_at, published_at) + interval <= now() + 7 days`), `overdue(int $companyId)`.
- Produces: `FieldNotes::add(Procedure, ?Step, string $body, ?UploadedFile $photo, User): FieldNote` (readers), `FieldNotes::markUsed(FieldNote, User)`, `dismiss(FieldNote, User)` (editors).
- Contributes: `DashboardCardRegistry::card('procedures', ...)` (visible to editors of the current company), Needs attention items "N procedures overdue for a check" and "N field notes to review".

Status 2026-12-18: **done** on `feature/procedures` (details in `docs/change-log.md`). As built, with deviations: the migration is **000006** (000005 was already `make_procedures_versions_immutable`), so Task 8's tracks migration becomes 000008 (review follow-up: 000007 adds `checked_by_id`, set only by `markChecked()` and shown as "Checked by X on <date>"; notes are refused on an archived procedure; the notes limit is one `RateLimiter::attempt()`). `markChecked()` returns the procedure rather than void; `due()`/`overdue()` take an optional owner id (Needs attention shows a non-editor only their own procedures) and `overdueCount()` was added. Owners were already set and checked in Task 2 (`ProcedureWriter::ownerFor`, an active member), so no owner change here. Note photos go to the **private** company disk (`ProcedureFiles::storeNotePhoto()`) and are served by their own route `procedures.note-photo` (editors of the company or the note's author, every refusal one 404, `nosniff`, sandbox CSP). Notes: body 1-2000 characters, 30 per person per hour. A note on a step the draft has since removed becomes a procedure-level note. "Add to the steps" marks the note used and opens the editor (no anchor to the step). The Library gets a "To review" panel (overdue checks; for editors, procedures with open notes). Needs attention is registered through invoices' `OverviewRegistry` when present (as Fleet does). No email (D-SOP-7), so `CompanyMailer` is not used; all writes are model saves (read-only guard applies), so no `CompanyWrites::assertAllowed()`. Translations in a new `checks-and-notes.php` for all seven locales.

- [x] **Step 1: Write the failing tests:**
  - `it('lists a procedure as overdue 90 days after its last check')`.
  - `it('never lists a procedure whose interval is 0')` (also a draft and another company's).
  - `it('lets a reader add a note with a photo to a step, and refuses a step of another procedure')`.
  - `it('refuses Add to the steps to a reader')`.
  - `it('shows the overview card only to editors of the current company')`.
  - Added: owner or editor may mark checked, another reader and a draft refused; a note on a draft or another company's procedure refused, rate limit; another company's editor neither sees nor handles a note; notes on the read page escaped, added and dismissed from the page; the photo route.
- [x] **Step 2:** run → FAIL. *(Not run separately: tests written with the code.)*
- [x] **Step 3:** implement; notes and checks are company models (`BelongsToCompany`), the note's company is the procedure's (`InheritsParentCompany`).
- [x] **Step 4:** run → PASS.
- [x] **Step 5:** commit "Procedures: owners, checks and field notes".

### Task 8: Training tracks and reads

**Files:**
- Create: migration 000008 (renumbered 2026-12-18: field notes took 000006, `checked_by_id` 000007) `create_procedures_tracks_table` (`procedures_tracks`, `procedures_track_items` (track, procedure, sort), `procedures_track_assignees` (track, `role_id` nullable, `user_id` nullable), `procedures_reads` (`company_id`, `user_id`, `procedure_id`, `version_number`, `read_at`, unique `(user_id, procedure_id, version_number)`)), models `Track`, `TrackItem`, `Read`, service `Training`, resource `TrackResource`, test `TrainingTest.php`.

**Interfaces:**
- Consumes: Task 4 `Version::asks_reread`.
- Produces: `Training::confirmRead(Procedure, User): Read` (idempotent per version); `Training::hasRead(User, Procedure): bool` (a read counts if its version ≥ the newest version with `asks_reread`); `Training::progress(Track, User): array{done:int,total:int,next:?Procedure}`; `Training::teamProgress(Track): list<array{user:User, done:int, total:int, started_at:?Carbon}>`; `Training::tracksFor(User, int $companyId): Collection` (assigned by role in that company or by user).

- [x] **Step 1: Write the failing tests:**
  - `it('counts 4 of 7 after four confirmed reads')`.
  - `it('counts a read again only once per version')`.
  - `it('asks everyone to read again when a version asks for it')`.
  - `it('assigns a track by role only within the company')` (a role is global; membership decides).
  - `it('refuses a procedure of another company in a track')`.
  - `it('shows team progress only to someone who may manage tracks')`.
- [x] **Step 2:** run → FAIL.
- [x] **Step 3:** implement; the read page shows "I have read this" at the end when the procedure is in one of the person's tracks; Library shows "Your training" and, for track managers, "Team training".
- [x] **Step 4:** run → PASS.
- [x] **Step 5:** commit "Procedures: training tracks and reads".
- [x] **Review follow-up (2026-12-19):** shown version compared on confirm, deleted people and support staff left out, stale assignees dropped on the form, "no access", fixed number of queries. Details in `docs/change-log.md`.

Status 2026-12-19: **done** on `feature/procedures` (test results in `docs/change-log.md`). As built, with deviations: migration **000008**; a `TrackAssignee` model was added; `teamProgress(Track, User $actor)` takes the actor, because the service repeats the `manage_procedure_track` check; `confirmRead()` also requires the procedure to be in one of the person's tracks; a track may name only roles someone holds in that company; a procedure already on a track may stay after it is archived (not counted), so the track can still be saved; `Training` also has `save()`, `delete()`, `assignedCount()`, `isAssigned()`. The button also shows on the last step of step by step. Reads stay when a track is deleted. Translations in a new `training.php` for all seven locales.

### Task 9: Deka AI answers from procedures

*Built 2026-12-19.* Differences from the text below: the separate agreement
(D-SOP-12 as amended), `search_procedures` is offered without it but then
tells the model only the number found, and the rules live in
`Assistant\Support\ProcedureAnswers`.

**Files:**
- Create: `assistant/src/Ai/Tools/SearchProcedures.php`, `ReadProcedure.php`, test `assistant/tests/Feature/ProcedureToolsTest.php`.
- Modify: `assistant/src/Ai/DekaAgent.php` (tool list and one instruction line), `assistant/src/Ai/ToolContext.php` only if a flag for "used company data" needs setting from these tools (it exists for figure tools: reuse it).

**Interfaces:**
- Consumes: Task 6 `ProcedureSearch::search`, Task 4 published snapshot.
- Produces: tool `search_procedures(query: string)` → up to 5 `{id, title, summary}`; tool `read_procedure(id: int)` → the published snapshot as text (steps numbered, commands as text, no photo paths, no notes, no owner names). Both: `available()` = `class_exists(ProceduresAccess::class) && ProceduresAccess::enabledFor(company) && mayRead(user, company)`; both mark the turn as company data; sources link to the read page through `ToolContext::addSource` with `Route::has` checked.

- [ ] **Step 1: Write the failing tests:**
  - `it('offers the procedure tools only when the company agreed to send its data')`.
  - `it('never offers them to a person who may not read procedures')`.
  - `it('never reads a draft or another company\'s procedure, even by id')` → returns "not found".
  - `it('never learns a saved answer from an answer that used a procedure')`.
  - `it('leaves the procedure tools out of guide-only preparation')`.
- [ ] **Step 2:** run → FAIL.
- [ ] **Step 3:** implement; instruction line: "For questions about how this company itself does something (its devices, installations, rules), use search_procedures and read_procedure before the guide."
- [ ] **Step 4:** run this file plus assistant `ToolsTest`, `AnswersWithoutAiTest` → PASS.
- [ ] **Step 5:** commit "Deka AI: answers from the company's own procedures".

### Task 10: Products show "How to set this up", and Google Docs import

*Built 2026-12-19.* Differences from the text below: `preview()` also takes
the person (the service repeats its own guards) and returns how many
pictures cannot be used; text leaves the page as plain lines through the DOM,
so there is no HTML for HTMLPurifier to clean; the test zips are built in the
tests, so no binary file is committed. **Still unverified: whether Google puts
every tab of a Doc in its HTML export** (it needs a Google account). The
import handles one or several pages and every Heading 1, shows what it found
before saving, and the page says to download a missing tab on its own. Check
it with the HiTrace Doc at rollout (§5 step 3).

**Files:**
- Create: `Filament/ProductContributions.php`, service `GoogleDocImport`, page `ImportGoogleDoc` + blade, tests `ProductLinkTest.php`, `GoogleDocImportTest.php`, fixtures `tests/Fixtures/google-doc-two-tabs.zip`, `google-doc-script.zip`.

**Interfaces:**
- Produces: `GoogleDocImport::preview(UploadedFile $zip, int $companyId): list<array{title:string, steps:int, photos:int}>`; `GoogleDocImport::import(UploadedFile $zip, Folder $folder, User $actor): list<Procedure>` (drafts only, through `ProcedureWriter::save` and `ProcedureFiles::storePhoto`).
- Contributes: `ProductSchemaRegistry` infolist slot (the product view's tabs/sections slot) "How to set this up": published procedures linked to that product in the product's company, only when `ProceduresAccess::mayRead`; registered once (static guard, packageBooted runs twice).

- [ ] **Step 1: Write the failing tests:**
  - `it('lists the published procedures of a product on its page, for readers only')`.
  - `it('turns each tab or main heading of the export into a draft with its steps and photos')` (fixture: two headings, four numbered items, two images).
  - `it('never publishes anything on import')`.
  - `it('drops scripts, styles and links from the imported text')` (fixture with `<script>` and `onclick`).
  - `it('refuses a zip with a path outside the archive, a file over 50 MB, or no html')`.
- [ ] **Step 2:** run → FAIL.
- [ ] **Step 3:** implement with `ZipArchive` (reject entries containing `..` or absolute paths, total uncompressed ≤ 200 MB), `DOMDocument`, text through HTMLPurifier to plain lines; images read from the archive and stored with `storePhoto` (content-checked). Before coding, export a real Google Doc with tabs and record in this plan whether tabs appear in the HTML export (unverified today); if they do not, the import works per heading and the guide says to export each tab.
- [ ] **Step 4:** run → PASS.
- [ ] **Step 5:** commit "Procedures: product link and Google Docs import".

### Task 11: Translations, guide article, records and full run

*Built 2026-12-19.* Guide file is `support/resources/data/guide-procedures.json`
(that is where GuideLibrary reads); administrators' articles are a category of
their own, because the guide gates by category.

**Files:**
- Create: lang files in ar, es, fr, pt_BR, ru, sw for every en file; `support/resources/guides/guide-procedures.json` (articles: "Write a procedure", "Follow a procedure on your phone", "Training tracks", "Import from Google Docs"; audience user and admin).
- Modify: `GuideLibrary::SOURCE_FILES`, `CHANGELOG.md` (Unreleased, Features: "Procedures: ..."), `docs/change-log.md`, `AGENTS.md` (protected decision "Procedures"), this plan (handoff), `docs/planned/README.md` status.

- [ ] **Step 1:** write the translations with the editor (never sed), `php -l` each.
- [ ] **Step 2:** write the guide articles; run support `Help/GuideLibraryTest` (or the existing guide tests) → PASS.
- [ ] **Step 3:** run the whole `ProceduresFeature` suite, then assistant, fleet, products, security and support suites, one at a time on `aureuserp_testing_sop` → all PASS; record counts in the handoff.
- [ ] **Step 4:** Pint on every changed PHP file; review the diff as an attacker (§Review Focus).
- [ ] **Step 5:** commit "Procedures: translations, guide and records".

## 5. Rollout

1. Merge into develop; ships in the next monthly release, or as a hotfix if TRACE365 or HiTrace need it sooner (release train, 2026-11-25 rule).
2. After deploy: install `procedures` from the Plugins page (owner action), which grants it to every company. Deploy runs `migrate` and `erp:sync-permissions`.
3. HiTrace: export the Google Doc as Web page (.html, zipped), import into "Vehicle installs", split drafts into steps, publish. TRACE365: create the "Device setup" space and write the first three device procedures with them.
4. Check Sentry before and after.

## 6. Handoff

**2026-12-19, Tasks 1 to 11 built** on branch `feature/procedures`, each
reviewed by the coordinator. What changed, why and the counts per task are in
`docs/change-log.md`; the rules nobody should undo are in AGENTS.md
("Procedure ..." entries and the Ask DEKA widening of 2026-12-19).

Full suites (Sail image, databases `aureuserp_testing_sop` and
`aureuserp_testing_sop2`): Procedures 116 passed (1025 assertions), Assistant 66 (327),
Fleet 128 (584), Product 311 (741), Security 240 passed and 1 failed
(1033), Support 431 passed over two runs. The Security failure
(`RoleTemplateTest` "keeps factory templates narrow", Water factory not
installed in that suite) is not from this work and is already fixed on
develop. Support found three things, all settled:
- the structure snapshots were behind develop (price lists and lot release,
  2026-12-14) and lacked our "How to set this up" section on product pages.
  Nine fixtures were re-recorded: additions only (three empty product lists are now filled).
  If develop changes a resource after this branch point, record them again
  from the Support suite after the merge;
- `CurrencyPickerScopeTest`: the price list form offered every currency. It
  now offers the company's own list, like every other form (CR-6);
- `NamespaceRebrandTest` failed only on a file permission in the test copy.

Edits outside the plugin: `support` (company files on the private disk,
GuideLibrary and the guide file), `security` (role templates,
`SeatCapacityService::activeMembersQuery()`, `TenantRoleResolver::preload()`),
`assistant` (Task 9), `fleet` (its files use the shared company file rule).

Left for later:
- Export a real Google Doc with tabs and see whether every tab is in the
  file (Task 10 note). Do it with the HiTrace Doc at rollout.
- No browser check was done on any Procedures screen: check the Library, the
  editor, step by step and the import on a computer and a phone (and in
  Arabic) before or right after the release.
- The translations have not been read by native speakers.
- A Google Doc with hundreds of pictures is stored while the person waits. If
  that reaches the time limit in use, move the import to the queue.
- Deka AI, accepted by the coordinator on 2026-12-19, no change now: a mixed
  answer (procedure sources plus figures without blocks) is sent again as
  conversation history under the procedure agreement alone.
