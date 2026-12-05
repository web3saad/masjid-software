# 09 — Development Roadmap

Each phase ends with a working, tested increment and a short report: **what is implemented and tested, what is not, and known issues**. Nothing is called complete until it runs against the real database and its tests pass.

## Before Phase 1 (your machine)

| Need | Recommendation |
|---|---|
| PHP 8.4, Composer, Node (build only) | **Laravel Herd for Windows** (free); it installs all three |
| MySQL 8 | MySQL 8.4 Community Server installer (Herd's free tier has no MySQL) |
| Git | Git for Windows; a private GitHub repository |
| Project location | **Move the project out of OneDrive** (for example `C:\dev\masjid`). OneDrive syncing `vendor/` and `node_modules/` (tens of thousands of files) causes file locks during installs and would upload `.env` secrets to the cloud |
| Alternative | WSL2 + Ubuntu 24.04 is closest to production, if you are comfortable with Linux |

## Phase 1 — Foundation

**Deliverables**
- Laravel 13 project with Livewire 4, Tailwind 4/Vite, Pest, Fortify, spatie permission (tables renamed), spatie translatable, Lucide icons.
- Migration groups 1–3 (doc 02 §6).
- Login by username or email; logout; forced password change; optional 2FA; rate limits; login history; active-user check; `app:create-admin`.
- Roles and permission seeder; route-group middleware; `NavigationRegistry`.
- **User management:** create teacher or admin accounts, assign permissions, reset password, deactivate, view sessions and login history.
- **Multilingual base:** `SetLocale`, header switcher, `lang/en` plus draft `kn`/`ml` for every Phase 1 key, `lang:check`, self-hosted fonts.
- **App shell:** sidebar (Jamaat / Madrasa / Admin groups), header, mobile drawer, login page, error pages.
- **Core components:** button, inputs, table, filter bar, modal, confirm, toast, badge, empty state, skeleton.
- **Core services:** audit trait, settings, sequences, file storage (local disk now; R2 config ready).
- Jamaat and teacher dashboard pages wired to their routes, with honest empty states and no invented numbers.
- **PDF spike:** a Kannada, Malayalam and Arabic test document rendered with mPDF and reviewed.

**Done when**
- An admin logs in, creates a teacher, and the teacher logs in and sees only Madrasa navigation.
- The teacher gets 403 on every `/jamaat/*` and `/admin/*` URL (route-sweep test).
- Switching language keeps the current page and works on every screen.
- The PDF spike verdict is recorded.
- All tests pass.

## Phase 2 — Jamaat core

- Areas; households (register, edit, archive, profile, search by code, head, mobile, address and area; Excel/PDF export).
- Residents: register with duplicate detection; photo; documents; filters (household, age, gender, locality, status, member); transfer with history; status changes; export.
- Cloudflare R2 connected (private bucket, signed URLs, image processing).
- Jamaat dashboard: live household and resident statistics. Finance tiles arrive in Phase 3.
- **Recommended 2b — data import:** Excel import of existing household and resident registers, with a validation preview, a dry-run and a per-row error report. Most Jamaats start from paper or Excel, and re-typing hundreds of families is where projects stall (← to confirm).

## Phase 3 — Accounting and Jamaat records

- Financial years, funds, accounts, categories, opening balances.
- Income with receipts, expenses with vouchers and approval, transfers, reversals, attachments, approval queue.
- Contribution dues and outstanding contributions.
- Ledgers, cashbook, bank ledger; dashboard finance tiles and charts.
- Marriage documentation: full workflow, parties, witnesses, document verification, printable application, Jamaat marriage record, register.
- Welfare: requests, verification, decision, payments posted through accounting, confidentiality.
- Birth and death records (with resident linkage); events and announcements.

## Phase 4 — Madrasa structure

- Madrasa dashboard; academic years (including roll-over); classes and divisions; subjects and class-subject marks; grade scales.
- Teachers: record linked to a resident, login creation, class and subject assignments, activity view.
- Students: admit an existing resident or a new person; profile (full for admin, limited for teacher); documents; filters; promotion wizard; transfers; ID cards; export.

## Phase 5 — Attendance and examinations

- Teacher dashboard; mobile-first attendance sheet; edit window and corrections with audit; attendance reports (daily, monthly, student-wise, absentees, low attendance).
- Examinations (types, classes, subjects, dates, marks config, status flow); marks-entry grid with drafts, submit and unlock; result calculation (totals, %, grade, pass/fail, rank); publication lock; report cards in EN/KN/ML; mark sheets, merit lists, subject performance, exam history.

## Phase 6 — Documents, exports, notifications, analytics, settings

- Every report in the registry available as PDF and Excel in all three languages; queued exports with download notifications.
- In-app notifications; email alerts for system events.
- Dashboard analytics (yearly trends, fund movement, attendance trends, result distributions).
- Settings screens completed (organisation, letterhead, signatures, accounting rules, Madrasa rules, security).

## Phase 7 — Hardening and go-live

- Security testing per doc 07 §4; fixes.
- **Performance testing** with realistic volume (1,000 households, 5,000 residents, 5 years of transactions and attendance). Target: p95 page time under 300 ms, and no N+1 queries (strict mode plus query-count assertions on key pages).
- VPS build per doc 08, deploy pipeline, backups, restore drill, monitoring.
- Handover: admin guide and teacher quick guide (in the three languages, after native review), operations runbook.

## Package fallbacks

| Package | If it is not ready for Laravel 13 at install time |
|---|---|
| `maatwebsite/excel` | `spatie/simple-excel` (OpenSpout) for exports |
| `mallardduck/blade-lucide-icons` | Lucide SVGs copied into a small `<x-icon>` component |
| `spatie/laravel-translatable` | A small custom JSON cast (about 40 lines) |
| `mpdf/mpdf` (if the spike fails) | Headless Chromium renderer (doc 01 §5) |
