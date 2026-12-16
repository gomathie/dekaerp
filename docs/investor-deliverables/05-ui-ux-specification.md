# Deliverable 5: UI/UX specification, company onboarding and administration

Prepared 2026-12-14 against production v1.21.12, updated for v1.22.0 (2026-12-15). Requirement: comprehensive
review brief, Deliverable 5 ("describe the proposed screens, field behavior,
validation rules, and state transitions").

## How to read this document

- Each screen is labelled **Built (version)** or **Planned**. "Built" means
  the screen is in production. Where only automated tests have exercised it
  (no browser check yet), it says so.
- Refusal messages are quoted from the source code (English locale). Where
  a message could not be found in code, the rule is described instead.
- Roles used below:
  - **Super Admin**: DEKA installation staff with full platform rights.
  - **Multi-Company Admin**: staff limited to an assigned set of companies.
  - **Company Admin**: a client's own administrator, inside one company.
  - **"Staff"**: Super Admin plus Multi-Company Admin.
- Every rule named here is enforced on the server, not only by hiding a
  button. Most rules are repeated inside the service that does the work,
  because a Super Admin skips the ordinary permission policies.

## 1. Screen inventory

| # | Screen | Who sees it | Status |
|---|---|---|---|
| S1 | Create company | Staff | Built: five-field core v1.7.1 to v1.18.44; hidden-field fix v1.21.3 |
| S2 | Company page (tabs) | Staff get tabs; others get the read-only details view | Built v1.21.3 |
| S3 | Administrators panel | Staff | Built 2026-11-22 |
| S4 | Users and logins | Staff | Built 2026-11-05; Impersonate added 2026-11-10 |
| S5 | Add user (short form) | Company Admin and staff | Built 2026-11-29 |
| S6 | Invitation acceptance and first sign-in | The invited person | Built (SAAS-06/07); email text revised 2026-11-16 |
| S7 | Modules tab / module boxes | Super Admin only | Built; plan ticking v1.18.44 |
| S8 | Currencies (permitted list, base currency) | Staff; base-currency change is Super Admin only | Built 2026-11-13 (CR-6 part 1, D-CR-4) |
| S9 | Company billing (client view) and Billing panel (staff view) | Company Admin of that company; staff | Built (SAAS-12/13), 2026-11-10 |
| S10 | Impersonation: start, banner, end | Super Admin; Multi-Company Admin with a grant | Built 2026-11-10 (SAAS-15) |
| S11 | Activity log | Company Admin of that company, holders of the page permission, staff | Built 2026-11-13 (CR-11) |
| S12 | Companies list with setup status | Staff | Built: status 2026-11-13 (CR-7); list redesign v1.21.2 |

## 2. Company setup status (state model, used by S1, S2, S12)

The status is **derived on every read, never stored**, so it cannot drift
away from the user and invitation records it summarises. The acceptance rule
(CR-7) is: no company shows Active while its administrator cannot sign in.

| Status | Condition (checked in this order) |
|---|---|
| Closed | Company archived (soft-deleted) or switched off |
| Active | At least one Company Admin account that exists and is enabled |
| Invited | No usable administrator, but an invitation is still pending |
| Expired | No usable administrator; invitations exist but every one lapsed unaccepted and unrevoked |
| No administrator | None of the above |

Transitions: create with password → **Active** immediately. Create without
password → **Invited** → (acceptance) **Active**, or (7 days pass) **Expired**.
From Expired, Resend gives a new 7-day window → **Invited**. Archiving from
any state → **Closed**.

The companies list "Needs attention" tab collects Invited, Expired, No
administrator, and Test accounts whose trial has ended.

The originally proposed "Draft" state was dropped (a company only exists once
created). "Suspended" lives on the subscription screens, not here.

## 3. S1, Create company (Built)

**Purpose:** create a working company, its first administrator, its plan and
its modules from one form, in one database transaction.

**Who:** staff only. A tenant Company Admin cannot choose the account type
("Only installation staff may choose the account type.").

| Field | Required | Default / fills itself | Behaviour |
|---|---|---|---|
| Company name | Yes | | First card |
| Country | No | | Next to the name (U22). Choosing it fills the base currency after a short server round trip (U21, U125 were timing, not bugs) |
| Base currency | Yes | Filled from country | |
| Administrator email | No | Placeholder shows the company email | Blank means the company email is invited. Required when a password is typed |
| Administrator password | No | | Typed: the account is created at once and **no email is sent**; the person setting it hands it over. Must meet the default password rule |
| Administrator name | No | | Shown only once a password is typed. Invited people give their own name on acceptance (U23, by design) |
| Must change password | | On | Shown only with a password |
| Account type | Yes | Commercial | Test or Commercial. Staff only |
| Trial days | Yes for Test | 14 (since v1.18.44, U123) | Shown only for Test. Minimum 1 |
| Plan (price) | Yes when any price exists | | Shown only for Commercial. An empty list explains that no plans exist yet, with a link (U25) |
| Modules | | Every installed module ticked; choosing a plan ticks exactly its modules (U124) | Display names, not internal keys (U24). Super Admin only |
| Seat limit | No | Empty (no limit) | Super Admin only |
| Address, Branding, Contact | No | | Collapsed on create (U1, built in part; "Additional information" is still open) |

**Validation and refusals:**

| Rule | Message (from code) |
|---|---|
| Trial without a day count | "A test company needs a number of days." |
| Account type not test or commercial | "The account type must be test or commercial." |
| A plan module unticked | "The chosen plan includes modules that are not ticked. Tick them, or choose another plan." |
| Seat limit set by someone other than a Super Admin | "Only a Super Admin may set a seat limit." |
| Not allowed to create companies | "You may not create a company." |
| Invitation could not be created | "Company onboarding could not create the administrator invitation." |
| Seat limit reached by the creator's seat | "This company has reached its :limit user seats (:used in use, including pending invitations). Raise the seat limit to add more users." |

**Transitions:** any refusal rolls back the company, its contact record and the
administrator together; nothing half-made is left behind. On success the
notice reads "Invitation sent to …" or "Password set for …" (U5), and the
company page opens. The invitation email leaves only after the database commit.

**Fixed defect (v1.21.3):** picking a plan, then switching to Test, hid the
plan but still submitted it; the server refused it and Create appeared to do
nothing. The form now submits only visible fields.

**Fixed defect (v1.18.36, CRITICAL):** companies created from this form got
no chart of accounts, journals or taxes. Company events reached no plugin.
Fixed at the root and repaired in production by data migrations.

## 4. S2, Company page on tabs (Built v1.21.3)

**Purpose:** one page that shows a company's state and its next step.

- **Staff** see status chips under the title, then tabs. Each tab is supplied
  by the module that owns its rules:
  - Overview: cards for plan, modules, users and setup.
  - Details.
  - Users (S4).
  - Branches.
  - Billing (S9 staff panel).
  - Modules (S7).
  - Money: currencies and base currency (S8).
- The chosen tab is kept in the address, so a refresh stays on it.
- **Anyone else** with access to the company record sees the plain read-only
  details view. They see no tabs, no billing and no modules.
- An empty contribution produces no tab.

## 5. S3, Administrators panel (Built 2026-11-22)

**Purpose:** see and repair who administers the company, without the edit
form ever sending an invitation by accident.

| Element | Behaviour |
|---|---|
| Administrator rows | Each Company Admin, with **Set password** and **Manage** |
| Add administrator | Invite by email, or set a password now. Same two services as S1 |
| Pending invitations | Listed with **Resend** (renews the 7-day window, audited) and **Copy link** (read on demand, never written into the page) |
| Saving the edit form | Never invites and never resets a password (superseded 2026-11-22) |

**Refusal:** a password can be set only for a **member of this company**.
Any other existing email is refused rather than re-pointed. Without this rule,
an administrator of one company could take over another client's user by
typing their email. A new administrator receives "Company Admin" plus the
configured business role. A system or super-admin role is never handed out.

## 6. S4, Users and logins (Built)

Embedded in the company page. Staff only.

| Column / action | Behaviour |
|---|---|
| Active, Must change password | Read-only columns |
| Copy invitation link | Staff; for when emails do not arrive |
| Set password | Members only. The password is never emailed |
| Show password | Active Super Admin only, after re-entering their own password. Only for Company Admin accounts. Every read is audited without the value |
| Impersonate | See S10 |

## 7. S5, Add user, short form (Built 2026-11-29)

**Purpose:** let a Company Admin add a colleague in one dialog
(acceptance: "name, email, role → invite").

| Field | Required | Default | Behaviour |
|---|---|---|---|
| Sign-in setup | Yes | Send invitation | "They choose their own name and password when accepting." Or "Set a password now": "They must change this password at their next sign-in." |
| Email | Yes | | Duplicate check is case-insensitive |
| What they do (role) | Yes | Empty, must be chosen (U137, v1.22.0) | Only ready-made role templates the administrator may assign. There are eight templates (Finance Manager, Accountant, HR Manager, Payroll Officer, Sales Manager, Inventory Manager, Logistics Manager, Standard Employee) |
| More options | | | Opens the full user form for custom roles |

**Refusals:** "You cannot add a user to this company."; "User invitations are
switched off."; "This address already has a pending invitation for this
company."; the seat message from S1. Seat refusals appear as a notification,
because the short form has no seat field. Pending invitations count against
seats.

## 8. S6, Invitation acceptance and first sign-in (Built)

| Step | Behaviour |
|---|---|
| Email | Names the company and the person who invited them. Shows an expiry date and a plain copyable link (U31 to U34) |
| Link | Signed. Valid 7 days. An accepted, revoked or expired link answers 404. Links to a deleted company are revoked automatically (v1.21.5) |
| Choose password page | Name and password. Two clicks on the same link cannot both succeed (row lock) |
| Late refusal | If the inviter has since lost the right to invite, or the seats are gone: "This invitation is no longer authorized. Ask an administrator to send a new invitation." |
| After accepting | Signed in on the web session with a fresh session id, so a session id fixed before sign-in cannot be reused. Lands on the dashboard |
| Password set by staff instead | First sign-in lands on Profile with a "Choose your own password" banner (U26). Changing it signs the person out with a notice (U27) |

**Invitation states:** Pending → Accepted (row kept, `accepted_at` set), or
Revoked (by an administrator, or by company deletion), or Expired (after 7
days). Only Pending can be resent.

## 9. S7, Modules (Built)

- **Who:** Super Admin only. A Multi-Company Admin cannot change grants.
- **Behaviour:** boxes show the company's granted modules. Saving goes through
  one service, the same as the edit form.
- **Refusals:**
  - Unticking a module that a still-ticked module depends on is refused, not
    silently re-granted.
  - Unticking a module in the active plan is refused (message in S1).
- **State:** granted ≠ switched on. Some modules (Logistics, Attendance) have
  a second, company-side switch. Their settings screens open only with the
  grant (U136, fixed v1.21.0).
- **Effect:** the client's menu changes on their next page load. Gating is all
  or nothing: menu, pages, API and policies.

## 10. S8, Currencies (Built 2026-11-13)

| Element | Who | Behaviour |
|---|---|---|
| Base currency | Fixed after posting | Changing it is refused once journal items exist, except through "Change base currency": Super Admin only, with a reason. The change is audited. Posted entries keep their own currency and rate |
| Additional currencies | Staff | Multi-select of active currencies. The helper line lists what the company can use now. An empty list means every active currency |
| New invoice currency | Company users | When the company sells in several currencies, chips appear with nothing preselected and are required. The customer's last used currency is marked on its chip but not chosen |
| Rate rules | System | The company's own currency is always rate 1. Rates are stored to 12 decimals. An invoice in another currency with a zero or missing rate cannot be confirmed |

## 11. S9, Company billing (Built 2026-11-10)

**Client view, the Company billing page.** Who: a Company Admin who is a
member of the current company. The company is resolved from the session on
every request, never from a browser-supplied id.

- Summary lines:
  - Seats used / limit (or unlimited).
  - Unapplied credit.
  - Subscription status and plan.
  - Pending invitations.
- A list of the company's own invoices.
- Actions:
  - **Extend**: once per overdue invoice, exactly 10 days. A second request
    is refused: "This invoice already has its company-admin extension."
  - **Resend invitation** and **Revoke invitation**.

**Staff panel, on the company page:**

- Add trial days.
- Switch to commercial (needs a plan price).
- Set seat limit.
- The panel is read-only for anyone else.

**Subscription states:**

- Draft → Active → (cancel at period end) → Expired.
- Overdue is a mark on Active, not a separate state:
  - The invoice is due 7 days after the period starts.
  - Overdue from day 8.
  - Read-only 10 days after the overdue mark, plus any extensions.
- Paying the invoice clears the mark.
- An expired test account is read-only with or without a subscription.

**Read-only** means writes are refused. Reads and payment still work.

## 12. S10, Impersonation (Built 2026-11-10)

| Phase | Behaviour |
|---|---|
| Who | A Super Admin, always. A Multi-Company Admin only with a grant from a Super Admin, and only in assigned companies. Any other user is refused even with the permission |
| Target | Only an active tenant member of that company. Never a Super Admin, a Multi-Company Admin or the company's administrator |
| Start dialog | "Sign in as :name". Text: "You will act as this user, with their permissions only, for at most 60 minutes. Everything you do is recorded with your name." Fields **Reason** and **Your password**, both required |
| Refusals | "The password is incorrect." / "Give a reason for the impersonation." / "You are not allowed to impersonate users in this company." / "This user cannot be impersonated. Only active tenant users of this company can be." / "End the current impersonation before starting another." |
| Banner | "You are signed in as :target (:company). Impersonated by :impersonator." with "Ends at HH:MM UTC" and **End impersonation** |
| Automatic end | Every panel request re-checks. The session ends at 60 minutes ("…reached its time limit and has ended.") or when the grant, an account or the membership disappears ("…no longer allowed and has ended.") |
| End | Back to the staff account. The session id is renewed at each switch |

## 13. S11, Activity log (Built 2026-11-13)

- **Location:** Settings. Read-only; nothing can be edited or deleted.
- **Columns:** when, who, module, record (name kept for deleted records,
  U30), action, changes (old → new), reason.
- **Filters and export:** user, module, action, date range; export to Excel.
- **Scope:**
  - Always the active company, read by company id.
  - Rows with no company are excluded on purpose, so one client's history
    never shows to all.
- **Access:** the page permission, or Company Admin and member of the current
  company.
- **Records:** creates, updates and deletes. Deletes have been recorded since
  CR-11.
- **Support sign-ins (settled 2026-12-14):** impersonation start and end
  are on this page. A production query found both rows for demo company
  #10 (2026-12-10); the dry-run note missed them because they showed the
  raw event name. Since v1.22.0:
  - they read "Support sign-in started" and "Support sign-in ended", with
    how the session ended, in all seven languages;
  - the Action filter has "Support sign-ins";
  - a change made during the session shows the employee and the DEKA
    support person ("Ada Mensah (by DEKA support: …)");
  - the reason the administrator typed is never shown: a Company Admin
    reads this page, and the reason is DEKA's internal note.
  Tested: `ActivityLogTest`, `TenantImpersonationTest`.

## 14. Open UX issues (from the 2026-12-10 dry run and later)

| Id | Screen | Issue | Proposed fix | Status |
|---|---|---|---|---|
| U136 | S7 | Module settings visible without the module grant | Require the grant | **Fixed v1.21.0** |
| U137 | S5 | Role defaults to Standard Employee, easy to leave unchanged | Empty and required | **Fixed v1.22.0** |
| U138 | S9 / users page | Resend and Revoke shown with no pending invitation | Show only while one is pending | **Fixed v1.22.0** |
| U139 | Billing lists | Subscriptions, Invoices and Payments follow the company switcher, so a Super Admin may read "No subscriptions yet" | Say which company is shown and offer All companies | Open (follows the switcher rule) |
| U140 | S9 staff panel | "Switch to commercial" offered on a commercial company | Shown only on a test company | **Fixed v1.22.0** |
| U141 | S7 | After a Logistics grant, the client sees only Configuration until someone presses Enable | The grant confirmation says it must still be enabled in its Settings | **Fixed v1.22.0** |
| U142 | S8 | Additional currencies listed by name only; typing "USD" finds nothing | Search and show the ISO code | **Fixed v1.22.0** |
| U143 | Notifications | Old "created" notifications re-shown on every save, with no actor | Name the actor or "System" | Part fixed v1.22.0 ("System" named); why old ones reappear still open |
| U144 | New invoice | Invoice date starts empty | Start on today | Open (check against the date rule) |
| U126 | Menu | Staff switched into a company see modules the company lacks | Staff keep the full menu; a module the company lacks is tagged "Not in plan" | **Fixed v1.22.0** (owner decision) |
| U127 | S2 | No on-screen notice when a company has no accounting set up | "Accounting is not set up" notice, with a set-up button for staff | **Fixed v1.22.0** |
| P1 | S11 | Conflicting evidence on impersonation rows (see S11) | Settled: rows are on the page; labels and the support name added | **Fixed v1.22.0** |
| P2 | S1 | "Additional information" section still open on create | Collapse it like the others | Open |

## 15. Planned (not built)

| Item | Source | Notes |
|---|---|---|
| Language and timezone from country | CR-4 | Companies have no such columns; postponed |
| Per-company editable roles (option B) | CR-5 | Shared templates (option A) are built; B only if a client asks |
| Partners / resellers | CR-8 | Needs its own design; a Multi-Company Admin covers the case today |
| Row menu (Open + ⋯) on the companies list | v1.21.2 mockup | Not built |
