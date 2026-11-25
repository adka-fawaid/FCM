# Code Documentation

This guide documents the implementation present in this repository. It describes Laravel 8 application code and does not treat framework/vendor code as application-owned code.

## A. Architecture Overview

The application uses Laravel's conventional request lifecycle: `public/index.php` boots Laravel, the HTTP kernel runs global and web middleware, the router selects a controller, controllers coordinate Eloquent models and CMF services, and Blade renders the response. Document data is stored as JSON in one table per type. The UI assets are compiled with Laravel Mix.

```mermaid
flowchart TD
    Browser --> WebRoute[ routes/web.php ]
    WebRoute --> Middleware[Web session, CSRF, auth, admin, CSP]
    Middleware --> Controller[Application controller]
    Controller --> Services[CMF services]
    Controller --> Models[Eloquent models]
    Services --> Models
    Models --> MySQL[(MySQL)]
    Controller --> Blade[Blade views]
    Blade --> Assets[Mix-built CSS and JavaScript]
    Blade --> Browser
```

The global CSP middleware is applied before route handling and adds a nonce to shared view data. The `web` middleware group provides encrypted cookies, session startup, flashed validation errors, CSRF validation, and route binding. Authenticated routes then use Laravel session authentication; member routes add a role check.

## B. Directory and File Reference

| Path | Purpose and connections |
| --- | --- |
| `app/Http/Controllers/Auth` | Guest login, Turnstile validation, IP-keyed lockout, and logout/session invalidation. |
| `app/Http/Controllers/Cmf/DocumentController.php` | Routes document list, form, save, detail, print, XLSX export, and deletion operations. It delegates numbering and reference decisions to services. |
| `app/Http/Controllers/DashboardController.php` | Counts all configured document models and collects recent records for the dashboard. |
| `app/Http/Controllers/MasterAnggotaController.php` | Searches, reactivates, edits, shows, and disables records in the pre-existing `mst_anggota` table. |
| `app/Http/Middleware/EnsureAdmin.php` | Rejects non-admin sessions with HTTP 403. Registered as route middleware `admin`. |
| `app/Http/Middleware/AddContentSecurityPolicy.php` | Creates a per-request nonce and sets enforcing or report-only CSP. Registered in the global middleware stack. |
| `app/Models/Cmf` | Seven concrete table models extend `CmfDocument`, which casts JSON `data` to an array. |
| `app/Services/Cmf` | Sequence allocation, reference option/uniqueness rules, and XLSX package editing. |
| `config/cmf.php` | Single catalogue for type codes, model/table mappings, workflow order, field validation/rendering metadata, and member fields. |
| `database/migrations` | Laravel scaffold tables, CMF tables, status column, and an additive role migration for `mst_anggota`. |
| `resources/views` | Blade pages, shared layout/partials, and common print template. |
| `resources/js` | Vanilla JavaScript entry modules required by `resources/js/app.js` and the print-specific entry. |
| `resources/css` | Tailwind application entry and imported page/theme styles; `print.css` is compiled as a separate print asset. |
| `webpack.mix.js` | Mix entry points for `app.js`, `print.js`, `app.css`, and `print.css`. |
| `Form Change Management.xlsx` | Workbook template read by `DocumentWorkbookExportService`; it is not a Composer/NPM dependency. |

`resources/js/app.js` imports `cmf-form`, `sidebar-menu`, `delete-confirm`, `member-modals`, `member-autocomplete`, `auto-filter`, `history-back`, `theme-switch`, `login`, `document-references`, `document-detail-tabs`, and `account-menu`. These modules are event-driven and return early when their page-specific DOM hooks are absent. The print page uses the separate `resources/js/print.js` entry.

## C. Routes

All web routes use the `web` middleware group. Except for guest routes and the root redirect, the application routes below are authenticated. The member routes also use `admin`.

| Method | URI | Name | Controller/action | Additional middleware | Purpose |
| --- | --- | --- | --- | --- | --- |
| GET | `/` | — | Laravel redirect controller | `web` | Redirects to `/dashboard`. |
| GET | `/login` | `login` | `LoginController@index` | `guest` | Login form and IP lockout countdown. |
| POST | `/login` | `login.authenticate` | `LoginController@authenticate` | `guest` | Validates credentials and Turnstile, then logs in. |
| GET | `/dashboard` | `dashboard` | `DashboardController@index` | `auth` | Dashboard totals and recent records. |
| POST | `/logout` | `logout` | `LogoutController@logout` | `auth` | Ends the current session. |
| GET | `/entry-form` | `entry-form` | Redirect | `auth` | Redirects to CR creation. |
| GET | `/documents`, `/documents/all` | `documents.home`, `documents.all` | `DocumentController@all` | `auth` | CR-focused archive, related print choices, search, and month filter. |
| GET | `/documents/{type}` | `documents.module.index` | `DocumentController@index` | `auth` | Per-type list. |
| GET | `/documents/{type}/create` | `documents.module.create` | `DocumentController@create` | `auth` | New or session-resumed draft form. |
| POST | `/documents/{type}` | `documents.module.store` | `DocumentController@store` | `auth` | Validates and creates a document. |
| GET | `/documents/{type}/{id}` | `documents.module.show` | `DocumentController@show` | `auth` | Document detail; CR detail includes related tabs. |
| GET | `/documents/{type}/{id}/print` | `documents.module.print` | `DocumentController@printDocument` | `auth` | Renders a print view. `scope=all` is honored for a CR. |
| GET | `/documents/{type}/{id}/export.xlsx` | `documents.module.export` | `DocumentController@exportWorkbook` | `auth` | Downloads the workbook based on the related CR. |
| GET | `/documents/{type}/{id}/edit` | `documents.module.edit` | `DocumentController@edit` | `auth` | Loads a saved document into its form. |
| PUT | `/documents/{type}/{id}` | `documents.module.update` | `DocumentController@update` | `auth` | Updates a saved document and handles draft/workflow navigation. |
| DELETE | `/documents/{type}/{id}` | `documents.module.destroy` | `DocumentController@destroy` | `auth` | Deletes a document when dependency rules allow it. |
| GET | `/master-anggota` | `members.index` | `MasterAnggotaController@index` | `auth`, `admin` | Member search and available member list. |
| GET | `/master-anggota/create` | `members.create` | `MasterAnggotaController@create` | `auth`, `admin` | Conventional member form route. |
| POST | `/master-anggota` | `members.store` | `MasterAnggotaController@store` | `auth`, `admin` | Activates a selected existing member. |
| GET | `/master-anggota/{id}` | `members.show` | `MasterAnggotaController@show` | `auth`, `admin` | Member details. |
| GET | `/master-anggota/{id}/edit` | `members.edit` | `MasterAnggotaController@edit` | `auth`, `admin` | Conventional member edit form route. |
| PUT | `/master-anggota/{id}` | `members.update` | `MasterAnggotaController@update` | `auth`, `admin` | Updates name, role, and active state. |
| DELETE | `/master-anggota/{id}` | `members.destroy` | `MasterAnggotaController@destroy` | `auth`, `admin` | Soft-disables login by setting `status_hapus`. |

`routes/api.php` contains Laravel's scaffold `GET /api/user` route with `auth:api`; `RouteServiceProvider` applies the `api` group and its 60-per-minute throttle. `routes/channels.php` has no application-specific channels. `routes/console.php` contains the scaffold `inspire` command.

## D. Controller Reference

### `Auth\LoginController`

- `index(Request $request)`: reads configured Turnstile keys, checks the lockout timer for the request IP, and renders `auth.login`.
- `authenticate(Request $request)`: checks IP lockout before validating NIK/password; requires Turnstile settings and a valid token; loads an active, unfrozen member by NIK; checks `password_hash`; clears limiter state and authenticates on success; regenerates the session ID.
- `failedAttempt(Request $request, $limiterKey, $message)`: counts failures in cache. Initial lock is after three failures for 60 seconds; subsequent rounds use two failures and exponential lock duration, capped at 24 hours. The displayed message does not disclose the remaining attempt count.
- `limiterKey($ip)`: hashes the IP into the shared rate-limit key.
- `activeLockoutSeconds($limiterKey)`: returns the active cache limiter's remaining seconds.
- `lockoutResponse(Request $request, $seconds)`: redirects back with one generic lockout error and timer data.
- `verifyTurnstile($token, $secretKey, Request $request)`: POSTs to Cloudflare Siteverify with Guzzle; requires success, action `login`, and a hostname matching the current request. It fails closed on exceptions.

### `Auth\LogoutController`

- `logout(Request $request)`: calls `Auth::logout()`, invalidates the session, regenerates the CSRF token, and redirects to login.

### `DashboardController`

- `index()`: iterates `config('cmf.documents')`, counts each model, gathers up to five newest records per type, then sends the five newest overall to `dashboard.index`.

### `MasterAnggotaController`

- `index(Request $request)`: filters by NIK, name, or email; paginates 20; supplies disabled/frozen members as reactivation choices.
- `create()`: renders the conventional form with no selected member.
- `show($id)`: finds a member by the model primary key or returns 404.
- `store(Request $request)`: validates `id_anggota` as an existing `mst_anggota.id_anggota`, then sets `status_hapus` and `freeze` to false. It reactivates an existing master row; it does not create a new employee record.
- `edit($id)`: renders the conventional edit form.
- `update(Request $request, $id)`: validates `nama`, `aktif` (`0`/`1`), and `role` (`admin`/`user`). Prevents removing/deactivating the last active admin; persists name/role/status; sends a downgraded current admin to dashboard.
- `destroy($id)`: sets `status_hapus` to true and redirects to the member list.

### `Cmf\DocumentController`

- `all(Request $request, DocumentReferenceService $referenceService)`: queries CR only, applies text and `YYYY-MM` filters, paginates 15, and preloads related documents for print menu options.
- `index(Request $request, $type)`: validates the type against the configured catalogue, searches document number/reference/JSON text, filters by creation month, and paginates 15.
- `create(Request $request, $type, DocumentNumberService $numberService, DocumentReferenceService $referenceService)`: resumes the current user's saved draft ID from session when it is still a draft; resolves selected CR/DPR/RB references; prepares member/reference options and a non-reserving number preview.
- `store(Request $request, $type, DocumentNumberService $numberService, DocumentReferenceService $referenceService)`: validates schema-driven fields, validates references inside a DB transaction, allocates the number inside that transaction, and stores JSON, status, creator ID, and logical CR reference. Draft save redirects to edit; `continue_to` can advance to the next configured workflow type.
- `show($type, $id, DocumentReferenceService $referenceService)`: loads the type's document and, for CR, all related child collections for detail tabs.
- `printDocument($type, $id, Request $request, DocumentReferenceService $referenceService)`: loads one document; for CR plus `scope=all`, supplies its descendants; renders `documents.print` HTML.
- `exportWorkbook($type, $id, DocumentReferenceService $referenceService, DocumentWorkbookExportService $exportService)`: resolves a child to its CR when needed, supplies related records, creates a temporary workbook, and returns an XLSX download that is deleted after send.
- `edit($type, $id, DocumentReferenceService $referenceService)`: loads a document, selected references, options, member options, and current document number.
- `update(Request $request, $type, $id, DocumentReferenceService $referenceService)`: validates and writes the data/reference/status in a transaction; manages the draft session key and optional list/next-step navigation.
- `destroy($type, $id, DocumentReferenceService $referenceService)`: blocks deletion of a CR that has descendants, a DPR used by an RB, or an RB used by a BARB; otherwise deletes the selected row.
- `resolveReferences($type, array $values)`: looks up the chosen CR and, for RB/BARB, the selected DPR/RB.
- `applyReferences(array $data, array $references, array $meta)`: copies selected reference values only to fields in the configured schema.
- `documentType($type)`: returns catalogue metadata or aborts with 404.
- `validatedData(Request $request, array $meta)`: builds Laravel validation rules from field definitions, validates tables/choices/scalars, sanitizes known fields, and records member-reference metadata.
- `fieldRules(array $field)`: maps select/radio to allowed strings; dates to `date`; numbers to `numeric`; text/textarea to bounded nullable strings.
- `cleanData(array $input, array $sections)`: retains only schema-defined values and columns, normalizes checkbox arrays and table rows.
- `memberOptions()`: returns active, unfrozen master members for form autocomplete.
- `resolveMemberReferences(array $data, array $sections)` / `memberReference($members, $value)`: stores `_person_refs` metadata identifying a matched master member or free-text value. The field value itself remains in JSON.
- `nextStep(Request $request, $type)` / `requestedStep(Request $request, $type)`: constrain submitted navigation to the configured workflow order or `list:cr`.
- `draftSessionKey($type)`: creates the per-type session key for a saved draft.

## E. Model Reference

### User model

`App\Models\User` maps `mst_anggota`, primary key `id_anggota`, and disables timestamps. Fillable fields are NIK, name, sex, email, deletion/freeze flags, password hash, and role; `password_hash` is hidden from serialization. `status_hapus` and `freeze` are boolean casts. There are no Eloquent relationships. `getAuthPassword()` supplies the custom password column; `isAdmin()` checks for the exact role value `admin`.

The schema is owned outside this repository. Views and controllers also read `jenis_kelamin`, and member search reads `email`; preserve those columns when maintaining the external schema.

### CMF document models

All extend `App\Models\Cmf\CmfDocument`, which uses an unrestricted `$guarded = []` model and casts `data` to `array`. None defines Eloquent relationships; logical relationships are resolved by `DocumentReferenceService`.

| Model | Table | Type code |
| --- | --- | --- |
| `ChangeRequest` | `cmf_change_requests` | CR |
| `ImpactAnalysis` | `cmf_impact_analyses` | CIA |
| `ValidationDocument` | `cmf_validations` | VLD |
| `UatDocument` | `cmf_uat_documents` | UAT |
| `Deployment` | `cmf_deployments` | DPR |
| `RollbackPlan` | `cmf_rollback_plans` | RB |
| `RollbackCertificate` | `cmf_rollback_certificates` | BARB |

Each model uses Laravel's default integer `id` key and Eloquent timestamps. The common columns are described in [Database Documentation](#i-database-documentation).

## F. Service and Function Reference

### `DocumentNumberService`

- `preview($type)` reads the current sequence and highest persisted number for the current year, and returns the next formatted number without reserving it.
- `next($type)` inserts a sequence row if required, locks it for update, reconciles it with persisted numbers, increments the counter, and formats `NNN/CODE/TI/ROMAN_MONTH/YYYY`. Call it inside the document transaction, as `DocumentController` does.
- `highestPersistedNumber($type, $year)` finds the configured model, scans matching document numbers, and returns the highest valid numeric prefix. This helps recover when sequence state trails existing records.

The sequence uniqueness key is `(document_type, document_year)`. Numbering is per type and year; current month appears in the formatted number but is not a separate sequence key.

### `DocumentReferenceService`

- `formOptions($type, $document, $references)` builds CR choices that are not already used for that child type and adds same-CR deployment options for RB or rollback options for BARB. The current selection remains available during edits.
- `validateSelection($type, $data, $document, $allowIncomplete)` requires a valid CR for completed child documents, permits missing refs for drafts, enforces one document of each child type per CR, and validates RB/BARB child references.
- `relatedDocuments($crNumber)` queries every configured non-CR model by `related_document` or JSON `data->nomor_rfc`, in workflow order.
- `selectedReferences($type, $document, $request)` resolves submitted/old/stored references and the optional `cr_id` context.
- `childOptions(...)` removes already-consumed DPR/RB numbers while preserving the current edit selection and attaches the child CR number for client-side filtering.
- `validateChildSelection(...)` verifies existence, same-CR ownership, and single use of the selected deployment/rollback record.
- `referenceIsUsedByType(...)`, `usedCrNumbers(...)`, and `crNumberFor(...)` implement the uniqueness queries and legacy reference fallback.

### `DocumentWorkbookExportService`

`create($cr, array $relatedDocuments)` copies the repository's `Form Change Management.xlsx` to a temporary path, edits workbook package XML with `ZipArchive`, `DOMDocument`, and `DOMXPath`, fills the corresponding worksheet for the CR and first related record of each configured type, removes the template worksheet named `x`, and returns the temporary XLSX path. It has private helpers for relationship discovery, shared strings, worksheet XML, label matching, merged cells, option writing, table-row insertion, cell addressing, and fallback placement. The controller streams the result and deletes it after send.

## G. Middleware and Security

- **Session authentication:** `auth` protects dashboard/documents/members; `guest` redirects already authenticated users away from login. `Authenticate` redirects unauthenticated HTML requests to the named login route.
- **Role authorization:** `EnsureAdmin` returns 403 unless the authenticated `User::isAdmin()` is true. It is applied to all member routes.
- **Policies/Gates:** `AuthServiceProvider` registers no application policy mappings or custom gates; current authorization is the `admin` route middleware.
- **Login throttling:** `LoginController` keys cache by a SHA-256 hash of the client IP, so refreshes and separate browser sessions on the same IP share the counter if they use the same cache backend. A successful login clears that IP's lock state. Existing authenticated sessions are not revoked by a lockout.
- **Member state changes:** `status_hapus` and `freeze` are checked during login, while `EnsureAdmin` checks the current `role` on admin-route requests. The application does not explicitly revoke an already-authenticated session when a member is disabled or frozen, and general `auth` middleware does not re-check those flags. This is current behavior and should be considered before changing session policy.
- **Turnstile:** login checks site/secret configuration and validates the submitted token with Cloudflare, including action and hostname checks. Guzzle errors fail closed.
- **CSP:** `AddContentSecurityPolicy` is global. It allows same-origin assets, nonce-authorized scripts/styles, and the Cloudflare Turnstile host; disallows objects; restricts base/form actions and frame ancestors. `CSP_MODE=enforce` is the default; `report-only` emits the report-only header.
- **CSRF and cookies:** Laravel's web middleware encrypts cookies, starts sessions, and checks CSRF tokens for state-changing web requests.
- **API throttling:** the provider configures 60 API requests per minute by authenticated ID or IP.
- **Dependency audit blocker:** `composer audit` on 2026-11-25 reports a critical Laravel TokenGuard advisory (`CVE-2026-114509`). `config/auth.php` configures the `api` guard with `driver => token`, and the scaffold `GET /api/user` route uses `auth:api`. This is a real exposed code path, not merely an unused dependency report. No authentication change was made under the cleanup constraint; security owners must patch to a compatible fixed release or remove/replace the token-guard route before production use, then verify the intended API contract.

The role migration's `down()` drops `mst_anggota.role`; review its impact before rollback on any database with existing role assignments. Do not run production migrations or rollbacks without a backup and deployment review.

## H. Frontend Documentation

### Blade views

- `layouts/app.blade.php` supplies the authenticated shell and includes sidebar, navbar, and shared delete-confirmation modal.
- `Auth/login.blade.php` renders login and the Turnstile script only when configured.
- `dashboard/index.blade.php` renders counts and recent documents.
- `documents/form.blade.php` creates schema-driven tabs, fields, progress, and workflow/save actions. `partials/field.blade.php` and `partials/table-cell.blade.php` render dynamic fields/rows.
- `documents/index.blade.php` is the per-type list; `documents/all.blade.php` is the CR archive; `documents/show.blade.php` is detail and descendant tabs.
- `documents/print.blade.php` uses `partials/print-field.blade.php` to render every configured field into a browser print document.
- `master-anggota` views provide admin list/detail/form and modal UI.

### JavaScript modules

| Module | Behavior |
| --- | --- |
| `cmf-form.js` | Form section tabs/progress, row add/remove, and save/navigation actions. |
| `sidebar-menu.js` | Sidebar state and restoration of unsaved form inputs from browser storage while navigating. |
| `delete-confirm.js` | Replaces native deletion confirmation with the shared dialog. |
| `member-modals.js`, `member-autocomplete.js` | Member edit/add dialogs and member chooser behavior. |
| `auto-filter.js` | Automatically submits search/month filters. |
| `history-back.js` | Uses browser history when available for back links. |
| `theme-switch.js` | Persists light/dark choice in local storage. |
| `login.js` | Lockout countdown and password visibility control. |
| `document-references.js` | Filters deployment/rollback choices according to selected CR. Server validation remains authoritative. |
| `document-detail-tabs.js` | Accessible keyboard and click handling for document detail tabs. |
| `account-menu.js` | Closes the user menu on outside click or Escape. |
| `print.js` | Calls `window.print()` for the print page button. |

### CSS and build

`resources/css/app.css` imports Tailwind layers and the auth, dashboard, CMF, theme override, hotfix, and theme audit styles. These files are all imported, so their presence is not evidence of dead code. `resources/css/print.css` is built separately and loaded by the print view. `webpack.mix.js` retains Laravel Mix; it is not a Vite project.

## I. Database Documentation

### CMF schema

`CreateCmfDocumentTables` creates:

- `document_sequences`: `id`, `document_type` (12 chars), `document_year` (unsigned small integer), `current_number` (unsigned integer, default 0), and timestamps. A unique index covers `(document_type, document_year)`.
- Seven document tables, each with `id`, unique `document_number` (60 chars), nullable/indexed `related_document` (100 chars), required JSON `data`, nullable/indexed unsigned `created_by`, and timestamps.

`AddStatusToCmfDocuments` adds `status` (20 chars, default `complete`) to all seven document tables. There are no database foreign keys between documents or to `mst_anggota`. The code enforces logical relationships through reference services and stores detailed field data in JSON.

`created_by` is populated from the authenticated member key, but it is not declared as a foreign key. A CR reference is represented both by `related_document` and, for child schemas, JSON `data.nomor_rfc`; RB and BARB also store child document numbers in JSON. Indexes exist on document number (unique), `related_document`, `created_by`, and sequence type/year.

### Existing member and scaffold tables

`mst_anggota` is an externally managed table. The role migration adds `role` with default `user` if needed and assigns the configured initial admin NIK. The model and views use `id_anggota`, `nik`, `nama`, `jenis_kelamin`, `email`, `status_hapus`, `freeze`, `password_hash`, and `role`.

The repository also retains Laravel scaffold migrations for `users`, `password_resets`, and `failed_jobs`. Current application authentication uses `mst_anggota`, and no password-reset route/workflow is defined. These migrations are retained and must not be deleted based on superficial usage checks.

### Migration order and data safety

Create the external `mst_anggota` table before running migrations. The role migration returns early if that table is absent, but Laravel still records the migration as run; provisioning the table afterward does not automatically rerun it. Check the migration history and apply a reviewed schema change if that occurs. Migrations are source-controlled history; do not rewrite or remove them for cleanup.

## J. Application Workflows

### Authentication

1. A guest requests `/login`; the controller supplies Turnstile availability and IP lockout time.
2. POST `/login` checks the IP limiter, validates NIK/password fields, verifies Turnstile, finds an active/unfrozen member, and checks its password hash.
3. Successful authentication clears limiter state and regenerates the Laravel session. Failed credential or Turnstile validation counts toward the IP lockout.
4. Logout invalidates session data and rotates the CSRF token.

### Dashboard and documents

The dashboard counts each configured model and merges the newest records into a recent list. Document forms are generated from the field schema. Saving validates known fields, trims unknown keys/columns, optionally resolves employee labels to `_person_refs`, and writes the JSON payload. Draft saves persist a database row and consume its number; navigating away without saving only uses client-side storage and does not allocate one.

### References and document relationships

The workflow order in `config/cmf.php` is CR → CIA → VLD → UAT → DPR → RB → BARB, but users can open forms independently. To complete a non-CR document, they must select a CR. Each CR can be referenced by at most one record of each child type. RB must select a DPR for the same CR; BARB must select an RB for the same CR. Drafts may omit required references. The controller uses database transactions and locks selected rows while validating important selections.

`relatedDocuments()` retrieves descendants by stored CR number. The CR detail view presents only types with existing records as tabs. Deletion safeguards prevent removal of CRs with children and DPR/RB documents still referenced downstream.

### Master Anggota

The module does not insert new people into the HR-owned master. Its add/reactivate flow selects an existing `mst_anggota` row and clears `status_hapus` and `freeze`; edit changes display name, role, and active status; delete sets `status_hapus`.

## K. Cleanup Audit Findings

- No application-owned `dd()`, `dump()`, `var_dump()`, `print_r()`, `phpinfo()`, or debug `console.log()` calls were found in `app`, `resources`, `routes`, `config`, or `database` during the audit.
- All source CSS files are imported by `resources/css/app.css`; all application JS modules are imported by `resources/js/app.js` or the print entry. Laravel framework scaffolding and migrations remain in place.
- No dependency or application code was removed. A trial removal of `vue-template-compiler` showed that the configured Laravel Mix 5 build auto-installs it even without local Vue components, so it was restored and retained as build-tool compatibility support. No transitive packages were removed manually.
- No methods or application files were deleted: route actions, Laravel lifecycle hooks, Blade-loaded assets, migration history, and service methods all have verified or framework-conventional use. The repository has no `tests/` directory or `phpunit.xml`.
- On 2026-11-25, `npm audit` reported 91 findings in the existing dependency tree (5 low, 60 moderate, 26 high, and 0 critical). `composer audit` reported 7 advisories affecting 2 packages (1 critical, 1 high, 2 medium, 3 low) and identified 2 abandoned packages: `fruitcake/laravel-cors` and `swiftmailer/swiftmailer`. The former is directly used by the HTTP kernel; the latter belongs to the legacy mail dependency stack. Neither was removed during cleanup. No broad dependency upgrades were applied because they could change the required Laravel Mix/Tailwind compatibility. Resolve the TokenGuard exposure first and review the remaining dependency findings before production deployment.
