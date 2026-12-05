# Mosque & Madrasa Management System — Architecture

**Status:** proposed, awaiting approval (16 November 2026). No application code has been written yet.

| # | Document | Settles |
|---|---|---|
| 01 | [System architecture](01-system-architecture.md) | Stack, packages, folder layout, layers, PDF engine, conventions, testing |
| 02 | [Database schema](02-database-schema.md) | Every table, ER diagrams, Eloquent relationships, migration plan, seeders, indexes |
| 03 | [Authentication & permissions](03-auth-and-permissions.md) | Two roles, permission catalogue, teacher scoping, eight enforcement layers |
| 04 | [Routes & controllers](04-routes-and-controllers.md) | Full route map, Livewire screens, controllers, services, jobs, scheduler |
| 05 | [UI & components](05-ui-and-components.md) | Design tokens, layout, component library, key screens, states |
| 06 | [Multilingual](06-multilingual.md) | en/kn/ml for UI, data, PDFs, fonts, input normalisation |
| 07 | [Security](07-security.md) | Threats and controls, audit, personal data |
| 08 | [Deployment](08-deployment-hostinger.md) | Hostinger KVM 2 build, tuning, deploy, backups, monitoring |
| 09 | [Roadmap](09-roadmap.md) | Phases 1–7 with deliverables and done-criteria |
| 10 | [Open questions](10-open-questions.md) | 37 missing requirements, each with a default |

ER diagrams are written in Mermaid. They render on GitHub, and in VS Code with the *Markdown Preview Mermaid Support* extension.

## Where this design differs from the brief

| Brief | Proposed | Reason |
|---|---|---|
| Laravel DomPDF | **mPDF** behind a `PdfRenderer` interface; headless Chromium as fallback | DomPDF cannot shape Kannada or Malayalam. A Phase 1 spike verifies mPDF |
| Students and teachers carry their own personal fields | Personal details are stored once in `residents`; students and teachers link by `resident_id`. Non-members get a resident row with `is_member = false` | Meets "no duplicate personal information" without "if linked, else" logic everywhere |
| `app/Repositories` | Services for writes, Query classes for complex reads | Eloquent is already the data layer; repositories would add code, not safety |
| Form Requests for validation | Livewire Form objects on Livewire screens; Form Requests on controller endpoints | Form Requests don't run on Livewire actions |
| `resources/lang` | `lang/` | Laravel's location since version 9 |
| Top-level `Modules/` | `app/Modules/*`, each with its own service provider, no modules package | Same separation, one dependency fewer |
| `fund_categories` | `funds` | They are the funds themselves (General, Zakat, Building…) |
| `payment_receipts`, `expense_vouchers` | Receipt/voucher number on `transactions`, PDF stored in `files` | Both are one-to-one with a transaction |
| `resident_documents`, `transaction_attachments` | One polymorphic `files` table (`marriage_documents` kept for its verification workflow) | One storage path, one access check, one download route |
| `transactions` only | `transactions` plus `ledger_entries` (signed amounts per account and fund) | Balances, cashbook, bank ledger and fund separation all come from one source of truth; reversals are exact |
| `attendance` only | `attendance_sheets` plus `attendance` | Shows which classes have or haven't taken attendance today; one sheet per class per day |
| Class on the student record | `student_enrollments`, one row per student per academic year | Keeps class history; promotion is a new row |
| Redis | Database driver for cache, queue and sessions | Unnecessary for about 25 users; switching later is config-only |
| No Node.js | Node only to build CSS/JS on a dev machine or CI | Tailwind needs a build step; nothing Node-based runs on the server |
| — | Added: `areas`, `resident_history`, `financial_years`, `fund_expense_categories`, `contribution_dues`, `contribution_allocations`, `marriage_parties`, `class_subjects`, `grade_scale_bands`, `login_history`, `number_sequences` | Each fills a gap explained in doc 02 |

## Approving

Reply with:
1. **Approve**, or a list of changes.
2. Answers to any of the [open questions](10-open-questions.md). Questions 1–6 matter for Phase 1; the rest can wait until their phase. Unanswered items use the listed default.
Phase 1 starts after approval.


