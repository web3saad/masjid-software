# 01 — System Architecture

## 1. Technology stack

| Layer | Choice | Notes |
|---|---|---|
| Language | PHP 8.4 (8.3 minimum) | Laravel 13 requires PHP ≥ 8.3. PHP 8.4's `BcMath\Number` is used for money arithmetic |
| Framework | Laravel 13.x | Released March 2026; security fixes until Q1 2028 |
| UI | Blade + Livewire 4 + Alpine.js (bundled with Livewire) | Complex pages use class-based Livewire components because they are easier to test and to authorize |
| CSS | Tailwind CSS 4, built with Vite | Design tokens live in `@theme` (see doc 05) |
| Icons | Lucide via `mallardduck/blade-lucide-icons` | Inline SVG rendered on the server, so icons need no JavaScript |
| Charts | Chart.js, bundled by Vite | Wrapped in a single Alpine component |
| Authentication | Laravel Fortify (headless) | Login, password reset, 2FA and password confirmation. The registration feature is **switched off** |
| Roles/permissions | `spatie/laravel-permission` | Table names are configured to match the brief (doc 03) |
| Translatable data | `spatie/laravel-translatable` | JSON `name` columns on categories, subjects, classes, funds and areas |
| PDF | `mpdf/mpdf`, used through our own `PdfRenderer` interface | DomPDF cannot shape Kannada or Malayalam (§5) |
| Excel | `maatwebsite/excel` | Large registers are exported on the queue |
| Images | `intervention/image` v3 (GD) | Uploads are resized and converted to WebP; EXIF and GPS data are stripped |
| File storage | Cloudflare R2 through Laravel's `s3` driver (`league/flysystem-aws-s3-v3`) | Private bucket. A local private disk is used in development |
| Backups | `spatie/laravel-backup` | Encrypted database dumps go to a separate R2 bucket |
| Database | MySQL 8.4 LTS (MariaDB 10.11+ also works) | `utf8mb4` |
| Cache / queue / sessions | Laravel `database` driver | Redis is unnecessary at this scale; switching later is a config change only |
| Tests | Pest | Feature tests cover every permission boundary |

**Node.js** only compiles Tailwind and JavaScript (Vite), on a developer machine or in CI. It never runs on the server and is not part of the backend.

Each package's Laravel 13 compatibility is checked at install time. If a package is not compatible, it is replaced with the fallback listed in [09-roadmap.md](09-roadmap.md).

## 2. What is deliberately not used

- **No repository layer.** Eloquent is already the data-access layer, and a generic `Repository` adds code without making anything safer. Writes go through **Services** and complex reads go through **Query classes** (§4).
- **No modules package** (such as `nwidart/laravel-modules`). Each module is a normal folder under `app/Modules` with its own service provider. That gives the same separation with standard autoloading and one dependency fewer.
- **Not used:** Redis, Horizon, Octane, websockets, a SPA framework, Docker in production, or a starter-kit UI kit. A small custom Blade component library (doc 05) is lighter, easier to theme, and avoids the generic look.

## 3. Folder structure

```
masjid/
├── app/
│   ├── Core/                         Shared kernel used by every module
│   │   ├── Audit/                    Auditable trait, AuditLogger, AuditLog model
│   │   ├── Auth/                     Fortify actions, login-history listener, auth middleware
│   │   ├── Files/                    File model, FileStorage service, FileController, FilePolicy
│   │   ├── Pdf/                      PdfRenderer contract, MpdfRenderer (ChromiumRenderer fallback)
│   │   ├── Reports/                  Report registry + generic report/export controller
│   │   ├── Settings/                 Cached settings service + model
│   │   ├── Sequences/                Gap-free number generator (HH-00001, RCP/2026-27/00001…)
│   │   ├── Navigation/               Permission-aware sidebar registry
│   │   ├── Support/                  Money, HijriDate, text normalisation, enum contract
│   │   └── Livewire/                 Base table component (search, sort, filter, paginate), toasts
│   ├── Models/User.php               Left in Laravel's default location
│   ├── Modules/
│   │   ├── Community/                Areas, Households, Residents (shared by Jamaat and Madrasa)
│   │   ├── Accounting/
│   │   ├── Marriage/
│   │   ├── Welfare/
│   │   ├── Registry/                 Birth and death records
│   │   ├── Events/                   Events and announcements
│   │   ├── Madrasa/
│   │   │   ├── Academics/            Academic years, classes, divisions, subjects, grade scales
│   │   │   ├── Students/             Students, enrollments, promotion, ID cards
│   │   │   ├── Teachers/             Teachers, assignments, TeacherScope
│   │   │   ├── Attendance/
│   │   │   └── Examinations/         Exams, marks, results, report cards
│   │   └── Admin/                    User management, settings screens, audit-log viewer
│   └── Providers/
├── lang/{en,kn,ml}/                  Translations (Laravel 9+ location, replacing resources/lang)
├── resources/
│   ├── css/app.css                   Tailwind, design tokens, @font-face
│   ├── js/app.js                     Alpine plugins, Chart.js wrapper
│   ├── fonts/                        Inter, Noto Sans Kannada, Noto Sans Malayalam (woff2 for web, ttf for PDF)
│   └── views/
│       ├── layouts/                  app, guest, print, pdf
│       ├── components/               ui/*, form/*, nav/*, chart/*
│       ├── auth/  jamaat/  madrasa/  admin/
│       └── pdf/                      Receipts, vouchers, certificates, report cards, registers
├── database/{migrations,seeders,factories}
├── routes/web.php                    Small; each module registers its own routes file
├── tests/{Feature,Unit}
└── docs/architecture/
```

Every module has the same internal layout:

```
app/Modules/Accounting/
├── AccountingServiceProvider.php   Registers routes, policies, Livewire components, listeners, nav items
├── routes.php
├── Enums/                          TransactionType, TransactionStatus, PaymentMethod …
├── Models/
├── Livewire/                       Full-page and nested components
│   └── Forms/                      Livewire Form objects (validation rules live here)
├── Http/Controllers/               Non-Livewire endpoints: PDFs, downloads
├── Http/Requests/                  Form Requests for those controllers
├── Services/                       All writes, each wrapped in a DB transaction
├── Queries/                        Read models for reports and dashboards
├── Policies/
├── Reports/                        Report definitions (filters, query, columns, PDF view)
├── Jobs/  Notifications/  Events/  Listeners/
```

Views stay under `resources/views/{module}` so that designers and Tailwind's source scanner can find all of them in one place.

## 4. Layers and request flow

| Layer | Responsibility | Must not |
|---|---|---|
| **Livewire component / controller** | Takes input, calls `$this->authorize()`, validates with a Form object or Form Request, calls **one** service method, then returns a view, redirect or toast | Contain business rules or multi-step writes |
| **Service** | Owns the business rules. Wraps writes in `DB::transaction()`, takes row locks where needed, writes audit entries and dispatches domain events. It **re-checks invariants** even when the caller already validated them | Know about HTTP or Livewire |
| **Query class** | Complex reads (e.g. a cashbook with running balance, a class merit list) returning paginated results or DTOs | Write data |
| **Model** | Relationships, casts, scopes, small accessors | Call services or send notifications |
| **Policy** | Decides who may do what to which record, including teacher scoping | Be bypassed: every Livewire action calls it |
| **Event → Listener** | Side effects such as notifications, cache invalidation and generated documents | Change financial or academic state |

**Validation note.** Laravel Form Requests do not run on Livewire actions. Livewire screens therefore use **Livewire Form objects**, which carry the same `rules()` and translated messages. Form Requests are used for controller endpoints (exports, downloads, PDFs).

**Example: approving an expense**

```
[Approve] click
 → Livewire TransactionShow::approve()
 → authorize('approve', $txn)        policy: has accounts.approve, status is pending_approval,
                                     approver ≠ creator unless self-approval is enabled in settings
 → password recently confirmed?      (sensitive action, see doc 07)
 → TransactionService::approve($txn, $user)
     DB::transaction:
       lock financial_accounts row (FOR UPDATE)  ← serialises postings per account
       re-read the transaction, re-check its status
       check fund rules (Zakat/restricted) and that the balance stays ≥ 0
       take the next voucher number from number_sequences (FOR UPDATE)
       insert ledger_entries, set status = posted
       insert approval_record + audit_log
 → event TransactionPosted → listeners: notify creator, clear dashboard cache
 → toast "Expense approved" (translated)
```

## 5. PDF engine decision (Kannada and Malayalam)

- **DomPDF is ruled out.** It has no complex-script shaping, so Kannada and Malayalam conjuncts and vowel signs come out broken.
- **mPDF is the primary engine.** It is pure PHP and supports OpenType layout (`useOTL`) for Indic scripts, Kannada and Malayalam included, when used with the Noto fonts.
- **Risk:** mPDF's shaping is less complete than a browser's; for example, mark positioning depends on the font. **Phase 1 includes a rendering spike:** a test PDF with hard Kannada and Malayalam words, checked by a native reader, plus the Arabic Bismillah header.
- **Fallback:** headless Chromium `--print-to-pdf`. It gives browser-quality shaping and full CSS, needs only one system binary and no Node, and is selected in config because all code calls the `PdfRenderer` interface.
- PDF templates are Blade views in `resources/views/pdf` that use the same translation keys. The locale is passed explicitly to each render (doc 06).

## 6. Conventions

- **Codes** (HH-00001, RES-000001, STU-00001, RCP/2026-27/00001) are generated by `SequenceGenerator` inside the same DB transaction that creates the record, so numbering is gap-free and race-free.
- **Money** is stored as `DECIMAL(14,2)` and calculated with bcmath. Floats are never used. Amounts display in Indian grouping (₹1,00,000.00).
- **Time:** the app timezone is `Asia/Kolkata`; India has no daylight saving, so dates such as attendance and transaction dates are stored as local dates. The display format is a setting, defaulting to `dd-mm-yyyy`.
- **Enums** are PHP backed string enums stored as `VARCHAR`. Each has a `label()` that reads `lang/*/enums.php`.
- **Who created or changed what:** a `TracksUsers` trait fills `created_by`/`updated_by`, and an `Auditable` trait writes old and new values to `audit_logs`. Audited models are never mass-updated through the query builder, because that would skip model events. Bulk changes go through services that write audit entries explicitly.
- **Strict mode in development:** `Model::shouldBeStrict()` catches N+1 queries, mass-assignment mistakes and misspelled attributes.
- **Never hard-delete history.** Financial, marriage, birth/death and academic records change status (archived, reversed, deceased…) instead of being deleted. See doc 02 for the delete rules of each table.

## 7. Testing strategy

| Test | Purpose |
|---|---|
| **Route sweep** | Walks every registered route: a guest is redirected to login, a teacher gets 403 on every `/jamaat/*` and `/admin/*` route |
| Policy tests | Teachers cannot see or change students, attendance or marks outside their assignments |
| Accounting invariants | A posted transaction cannot be edited; a reversal nets to zero; Zakat cannot pay unlisted categories; no account/fund balance goes negative; voucher numbers have no gaps |
| Result calculation | Totals, percentage rounding, grade-band edges, pass/fail rule, tied ranks |
| Translation completeness | Every key in `lang/en` exists in `lang/kn` and `lang/ml` |
| Livewire components | Each action method validates **and** authorizes, including calls crafted outside the UI |
