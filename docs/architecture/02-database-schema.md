# 02 — Database Schema

## 1. Conventions

- MySQL 8.0.16+ (8.4 LTS recommended) or MariaDB 10.11+, InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`. This collation works on both engines and is needed for Kannada and Malayalam text.
- Primary keys are `id BIGINT UNSIGNED AUTO_INCREMENT`. Human-facing codes are separate unique columns.
- Money uses `DECIMAL(14,2)`; marks and percentages use `DECIMAL(5,2)`/`(7,2)`. `FLOAT` is never used.
- Status and type columns are `VARCHAR` backed by PHP enums. MySQL `ENUM` is avoided because adding a value would need an `ALTER`.
- Lookup names that need translation (areas, funds, categories, classes, subjects, grade labels) are `JSON` like `{"en":"…","kn":"…","ml":"…"}`. Free text that users type (notes, descriptions, event titles) is stored exactly as entered, in whatever language.
- **⊕** below means `created_by`, `updated_by` (FK `users`) plus `created_at`, `updated_at`.
- **FK delete rule:** `RESTRICT` unless stated otherwise. `CASCADE` is used only for pure child rows of parents that are themselves never hard-deleted.
- **Never hard-deleted:** transactions, ledger entries, marriage, welfare, birth/death records, attendance, marks, report cards, users, audit logs. They change status instead.
- **Soft deletes** (`deleted_at`) apply only to master data where removing a record entered by mistake is legitimate: areas, residents, events, announcements, classes, subjects, teachers, students, files.
- `CHECK` constraints are added with raw statements in migrations, because Laravel's schema builder has no fluent `check()`.
- `IX` = index, `UQ` = unique.

## 2. How the brief's table list maps to this design

| Brief | This design |
|---|---|
| users, roles, permissions, role_permissions, user_sessions | Same names. Also `user_roles` and `user_permissions` (spatie's pivots, renamed) and `login_history` |
| households, residents | Same names, plus `areas` (locality lookup) and `resident_history` (transfers and status changes) |
| resident_documents, transaction_attachments | A single polymorphic **`files`** table with `collection` and `document_type` columns |
| marriage_applications, marriage_witnesses, marriage_documents | Same names, plus **`marriage_parties`** (groom and bride details as they were at application time) |
| welfare_requests, welfare_payments | Same names; each payment links to an accounting transaction |
| birth_records, death_records, events, announcements | Same names |
| financial_accounts, income_categories, expense_categories | Same names |
| fund_categories | **`funds`** |
| transactions | `transactions` (the header) plus **`ledger_entries`** (the money movements) |
| payment_receipts, expense_vouchers | The receipt or voucher number is stored on `transactions`, and the generated PDF is kept in `files` |
| approval_records, audit_logs | Same names, both polymorphic |
| Added for accounting | `financial_years`, `fund_expense_categories`, `contribution_dues`, `contribution_allocations` |
| academic_years, classes, divisions, subjects, teachers, student_enrollments, examinations, examination_subjects, marks, grade_scales, report_cards | Same names |
| teacher_class_assignments, teacher_subject_assignments | Same names |
| attendance | `attendance_sheets` (one per division, date and session) plus `attendance` (one row per student) |
| Added for Madrasa | `class_subjects` (subject marks configuration per class), `grade_scale_bands` |
| application_settings, notifications, files | Same names, plus `number_sequences` |
| Laravel framework | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` |

**Shared person register.** `residents` holds every person the system knows about. Students and teachers link to it with `resident_id` and do **not** repeat name, date of birth, parents, photo or contact details. Someone who is not a Jamaat member (for example, a student from a neighbouring area) gets a resident row with `is_member = false` and no household. Jamaat statistics and registers count members only.

---

## 3. Tables

### A. Identity, access and system

```
users                                   never deleted — deactivated instead
  id
  name                 varchar(120)
  username             varchar(60)  UQ          login ID (teachers may have no email)
  email                varchar(190) UQ null
  password             varchar(255)             bcrypt/argon2id hash
  locale               varchar(5)   'en'        en | kn | ml
  is_active            bool true    IX
  must_change_password bool false               set on creation and on admin reset
  password_changed_at  timestamp null
  last_login_at        timestamp null
  last_login_ip        varchar(45) null
  two_factor_secret / two_factor_recovery_codes   text null, encrypted (Fortify)
  two_factor_confirmed_at                         timestamp null
  remember_token
  deactivated_at       timestamp null
  deactivated_by       FK users null
  created_at, updated_at

roles                  id, name, guard_name, timestamps          UQ(name, guard_name)
                       rows: jamaat_admin, teacher
permissions            id, name ('accounts.approve'), guard_name,
                       module varchar(20) ('system'|'jamaat'|'madrasa'), timestamps
role_permissions       permission_id FK CASCADE, role_id FK CASCADE         PK(both)
user_roles             role_id FK CASCADE, model_type, model_id              PK(all three)
user_permissions       permission_id FK CASCADE, model_type, model_id        per-user extra grants

user_sessions          Laravel's database session table (SESSION_TABLE=user_sessions)
  id varchar PK, user_id null IX, ip_address, user_agent, payload, last_activity IX

login_history
  id, user_id FK null, username_attempted varchar(190),
  event varchar(30)    login_success|login_failed|lockout|logout|password_reset|2fa_failed
  ip_address, user_agent varchar(255), created_at
  IX(user_id, created_at), IX(ip_address, created_at)

audit_logs                              append-only
  id, user_id FK null, event varchar(40) (created|updated|deleted|restored|approved|
      reversed|published|exported|viewed_confidential|permissions_changed…)
  auditable_type, auditable_id, old_values json null, new_values json null,
  reason varchar(500) null, ip_address, user_agent, url varchar(500), created_at
  IX(auditable_type, auditable_id), IX(user_id, created_at), IX(event, created_at)

approval_records                        workflow trail for any approvable record
  id, approvable_type, approvable_id,
  action varchar(30)   submitted|verified|approved|rejected|returned|published|unpublished|reversed|closed
  from_status, to_status, comment text null, acted_by FK users, acted_at
  IX(approvable_type, approvable_id)

application_settings
  id, key varchar(100) UQ ('org.name', 'accounts.fy_start_month', …), value json, ⊕
  Cached indefinitely; the cache is cleared on save.

notifications          Laravel database notifications (uuid, type, notifiable morph, data, read_at)

files                                   every uploaded or generated file
  id
  ulid                 char(26) UQ              used in URLs instead of id
  fileable_type/_id    morph, null, IX
  collection           varchar(30)              photo|document|attachment|generated
  document_type        varchar(40) null         id_proof|birth_certificate|bill|noc|…
  disk                 varchar(20)              r2 | local
  path                 varchar(500) UQ          random name, never the original filename
  original_name        varchar(255)
  mime_type            varchar(100)
  size_bytes           int unsigned
  checksum_sha256      char(64)
  width, height        smallint null
  uploaded_by          FK users
  created_at, updated_at, deleted_at            object purged from R2 30 days after soft delete

number_sequences
  id, key varchar(60) UQ ('household', 'receipt:2026-27'), prefix varchar(20),
  next_value int unsigned, padding tinyint, updated_at
  Read with SELECT … FOR UPDATE inside the business transaction.
```

### B. Community register (shared)

```
areas                  id, name json, code varchar(20) UQ null, sort_order, is_active, ⊕, deleted_at

households
  id
  code                 varchar(20) UQ           HH-00001
  house_name           varchar(150) null        common in Kerala/Karnataka addresses
  house_number         varchar(30) null
  address_line         varchar(255)
  area_id              FK areas IX
  post_office          varchar(100) null
  pin_code             varchar(10) null
  head_resident_id     FK residents null        SET NULL; added in a later migration (circular FK)
  mobile               varchar(15) null IX
  registration_date    date
  status               varchar(20) IX           active|inactive|archived
  monthly_contribution decimal(12,2) null       expected monthly amount → dues (see C)
  archived_at          timestamp null
  notes                text null
  ⊕

residents                               the person register
  id
  code                 varchar(20) UQ           RES-000001
  household_id         FK households null IX    required when is_member = 1
  relation_to_head     varchar(20) null         head|spouse|son|daughter|father|mother|sibling|grandchild|in_law|other
  is_member            bool true IX             0 = registered for Madrasa/other purposes only
  full_name            varchar(150) IX
  full_name_local      varchar(150) null        name in Kannada/Malayalam script (optional)
  name_normalized      varchar(150) IX          lower-case, NFC, chillu-normalised; used for duplicate checks
  gender               varchar(10) IX           male|female
  date_of_birth        date null IX
  dob_is_approximate   bool false
  father_name, mother_name, spouse_name   varchar(150) null
  father_id, mother_id, spouse_id         FK residents null, SET NULL   optional links
  marital_status       varchar(20) null         single|married|divorced|widowed
  mobile               varchar(15) null IX
  alt_mobile           varchar(15) null
  email                varchar(190) null
  address              varchar(255) null        only if different from household address
  occupation           varchar(120) null
  education            varchar(120) null
  residence            varchar(10) IX           india|nri (default india)
  registration_date    date
  status               varchar(20) IX           active|inactive|relocated|deceased
  status_changed_on    date null
  photo_file_id        FK files null SET NULL
  notes                text null
  ⊕, deleted_at
  UQ(household_id, name_normalized, date_of_birth)     blocks exact re-entry within a household
  CHECK (is_member = 0 OR household_id IS NOT NULL)

resident_history                        user-facing timeline (the audit log keeps raw field changes)
  id, resident_id FK IX,
  event varchar(30)    registered|transferred|status_changed|linked_as_student|linked_as_teacher
  from_household_id FK null, to_household_id FK null,
  from_status, to_status, effective_date, reason text null, created_by, created_at
  IX(resident_id, effective_date)
```

Duplicate prevention works in two layers. The unique key above stops exact re-entry. On save, `DuplicateResidentDetector` also searches by normalised name with the same date of birth, by the same mobile number with a similar name, and by the same father's name with a similar name. Any match shows a warning, and the admin must confirm "this is a different person". That confirmation is written to the audit log.

### C. Accounting

```
financial_years
  id, label varchar(9) UQ ('2026-27'), starts_on, ends_on,
  status varchar(10) (open|closed), closed_by FK null, closed_at null, ⊕
  Posting into a closed year is refused.

funds                                   the brief's fund_categories
  id, code varchar(30) UQ (GENERAL, ZAKAT, BUILDING…), name json,
  type varchar(20) (general|zakat|restricted), description text null, is_active, ⊕

financial_accounts                      where money physically is
  id, name varchar(100), type (cash|bank), bank_name null, account_number_last4 char(4) null,
  ifsc varchar(11) null, is_active, notes, ⊕
  Balances are never stored; they are computed from ledger_entries.
  Opening balances are posted as opening_balance transactions, one per fund.

income_categories
  id, code UQ, name json, default_fund_id FK funds,
  is_contribution bool  (monthly contribution → allocated against dues),
  is_system bool, is_active, sort_order, ⊕

expense_categories
  id, code UQ, name json, requires_approval bool true, is_system bool, is_active, sort_order, ⊕

fund_expense_categories                 which categories a Zakat/restricted fund may pay
  fund_id FK CASCADE, expense_category_id FK CASCADE     PK(both)
  Not consulted for 'general' funds.

transactions                            header; immutable once posted
  id
  voucher_no           varchar(30) UQ null      assigned when posted: RCP/2026-27/00001 (income),
                                                VCH/… (expense), TRF/… (transfer), REV/… (reversal)
  financial_year_id    FK IX
  type                 varchar(20) IX           income|expense|account_transfer|fund_transfer|
                                                opening_balance|reversal
  status               varchar(20) IX           draft|pending_approval|posted|rejected|reversed
  transaction_date     date IX
  amount               decimal(14,2)            CHECK (amount > 0)
  financial_account_id FK IX                    account money enters or leaves
  to_account_id        FK null                  account_transfer only
  fund_id              FK IX
  to_fund_id           FK null                  fund_transfer only
  income_category_id   FK null IX
  expense_category_id  FK null IX
  payment_method       varchar(20)              cash|upi|bank_transfer|cheque|card|other
  reference_no         varchar(60) null         UPI ref, cheque no., bank ref
  household_id         FK null IX               payer or beneficiary
  resident_id          FK null
  party_name           varchar(150) null        outside donor or vendor
  description          varchar(500)
  reverses_id          FK transactions null UQ  set on a reversal → the original
  reversal_reason      varchar(500) null
  submitted_at, posted_at          timestamp null
  approved_by, rejected_by         FK users null
  approved_at, rejected_at         timestamp null
  rejection_reason     varchar(500) null
  ⊕                                             no deleted_at; drafts may be discarded (audited)

ledger_entries                          insert-only; written only when a transaction posts
  id, transaction_id FK IX, financial_account_id FK, fund_id FK,
  entry_date date, amount decimal(14,2) signed (+ in / − out), created_at
  IX(financial_account_id, fund_id, entry_date), IX(fund_id, entry_date)

contribution_dues                       what each household owes per month
  id, household_id FK, period date (1st of month), amount_due decimal(12,2),
  amount_paid decimal(12,2) (kept in sync by allocations), status (due|partial|paid|waived),
  waived_by FK null, waived_reason null, ⊕
  UQ(household_id, period)

contribution_allocations                which payment settled which month
  id, contribution_due_id FK, transaction_id FK, amount decimal(12,2), created_at
  UQ(contribution_due_id, transaction_id)
```

**Posting rules** (A = amount):

| Transaction type | Ledger entries |
|---|---|
| income | +A on (account, fund) |
| expense | −A on (account, fund) |
| account_transfer | −A on (from account, fund), +A on (to account, fund) |
| fund_transfer | −A on (account, from fund), +A on (account, to fund). Needs approval. Transfers **out of Zakat are blocked**, and transfers out of restricted funds need `accounts.approve` and a reason |
| opening_balance | +A on (account, fund) |
| reversal | The exact negation of every entry of the original; the original becomes `reversed` |

**Invariants enforced in `TransactionService`:**
- Transfer entries sum to zero.
- An outflow cannot take an (account, fund) balance below zero.
- Zakat and restricted funds may only pay categories listed in `fund_expense_categories`.
- Posted rows are never updated.
- Corrections are made as a reversal followed by a new transaction.

Balances use `SUM(amount)` over indexed ledger rows. At this data volume, a few thousand rows a year, this stays fast without a stored balance.

### D. Jamaat records

```
marriage_applications                   never deleted — archived
  id
  application_no       varchar(20) UQ           MRG/2026/0001
  status               varchar(30) IX           draft|submitted|under_verification|documents_required|
                                                approved|completed|rejected|archived
  nikah_date           date null IX
  nikah_time           time null
  venue                varchar(255) null
  venue_mahallu        varchar(150) null        when held under another Jamaat
  mahr_description     varchar(255) null        ← to confirm (doc 10)
  mahr_amount          decimal(14,2) null
  officiant_name       varchar(150) null        Khazi / Qazi
  internal_notes       text null                never printed
  record_no            varchar(20) UQ null      issued on completion (Jamaat record, not a govt. certificate)
  submitted_at, approved_at, completed_at   timestamp null
  approved_by FK null, rejection_reason null
  ⊕

marriage_parties                        groom and bride as they were at application time
  id, marriage_application_id FK, side varchar(10) (groom|bride)     UQ(application, side)
  resident_id FK null, household_id FK null       links when the party is registered here
  full_name, full_name_local, date_of_birth, father_name, mother_name, address, mobile,
  occupation, education, mahallu_name (home Jamaat if from outside),
  previous_marital_status (never_married|divorced|widowed),
  guardian_name, guardian_relation, guardian_mobile, guardian_resident_id FK null   (wali)
  ⊕
  This is a deliberate snapshot. A marriage record must keep the details as they were when
  it was made, even if a resident's profile changes later.

marriage_witnesses
  id, marriage_application_id FK, side (groom|bride|general), full_name, father_name,
  address, mobile, resident_id FK null, sort_order, ⊕

marriage_documents
  id, marriage_application_id FK, side null, document_type varchar(40), file_id FK files UQ,
  verification_status (pending|verified|rejected), verified_by FK null, verified_at null,
  remarks null, ⊕

welfare_requests
  id, request_no UQ (WLF/2026/0001), applicant_resident_id FK, household_id FK IX,
  category varchar(20) IX (medical|financial|education|emergency|other),
  requested_amount decimal(14,2), approved_amount decimal(14,2) null,
  description text, verification_notes text null,
  status varchar(20) IX (submitted|under_verification|approved|partially_paid|paid|rejected|closed),
  is_confidential bool  (visible only with welfare.confidential),
  verified_by/at, decided_by/at, rejection_reason, ⊕

welfare_payments
  id, welfare_request_id FK, transaction_id FK UQ (the expense transaction), amount, paid_on, ⊕
  Created by WelfareService, which creates and posts the expense through TransactionService.
  The fund is chosen at payment time, for example Zakat.

birth_records
  id, registration_no UQ, child_resident_id FK UQ, household_id FK,
  father_id FK residents null, mother_id FK residents null,
  place_of_birth varchar(150), time_of_birth time null, informant_name, registered_on date,
  notes, ⊕
  The child's name, date of birth and gender live on the resident record created by the same form.

death_records
  id, registration_no UQ, resident_id FK UQ, date_of_death date IX, time_of_death null,
  place_of_death, cause_of_death null (optional, sensitive), burial_date null,
  burial_place null, grave_reference null (← to confirm), informant_name, informant_relation,
  registered_on, notes, ⊕
  Registering a death sets the resident to deceased and writes resident_history. If the
  resident was the household head, the admin is prompted to choose a new head.

events
  id, title varchar(200), description text null,
  category (religious|community|madrasa|meeting|other), starts_at datetime IX, ends_at null,
  is_all_day bool, venue varchar(200) null, status (scheduled|completed|cancelled), ⊕, deleted_at

announcements
  id, title, body text, audience (all|admins|teachers), is_pinned bool,
  published_at IX, expires_at null, ⊕, deleted_at
```

### E. Madrasa

```
academic_years
  id, name varchar(20) UQ ('2026-2027'), starts_on, ends_on,
  is_current tinyint null UQ   (1 or NULL; MySQL allows many NULLs, so only one row can be current)
  status (planning|active|closed), ⊕

classes                                 permanent levels; Eloquent model MadrasaClass ('Class' is reserved in PHP)
  id, name json, level smallint UQ (sort order; promotion goes to the next level), is_active, ⊕, deleted_at

divisions                               per academic year
  id, academic_year_id FK, class_id FK, name varchar(10) ('A'), capacity smallint null, ⊕
  UQ(academic_year_id, class_id, name)

subjects
  id, code varchar(20) UQ, name json, is_default bool, is_active, sort_order, ⊕, deleted_at

class_subjects                          which subjects a class studies that year, with default marks
  id, academic_year_id FK, class_id FK, subject_id FK,
  max_marks decimal(5,2), pass_marks decimal(5,2), sort_order, ⊕
  UQ(academic_year_id, class_id, subject_id)
  CHECK (pass_marks >= 0 AND pass_marks <= max_marks)

teachers
  id, code UQ (TCH-001), resident_id FK UQ (personal details), user_id FK users UQ null (login),
  qualification varchar(150) null, joining_date, leaving_date null,
  status (active|inactive) IX, notes, ⊕, deleted_at

teacher_class_assignments
  id, teacher_id FK, division_id FK, is_class_teacher bool, ⊕
  UQ(teacher_id, division_id)
  class_teacher_division_id  STORED GENERATED = IF(is_class_teacher, division_id, NULL)  UQ
     → at most one class teacher per division, enforced by the database

teacher_subject_assignments
  id, teacher_id FK IX, division_id FK, subject_id FK, ⊕
  UQ(division_id, subject_id)          one responsible teacher per subject per division (← to confirm)

students
  id, code UQ (STU-00001), admission_no varchar(30) UQ, resident_id FK UQ,
  admission_date, guardian_name, guardian_relation, guardian_mobile,
  guardian_resident_id FK null, previous_institution null,
  status (active|graduated|transferred|inactive) IX, left_on null, leaving_reason null,
  notes, ⊕, deleted_at
  The photo, date of birth, gender, parents and household come from the linked resident.

student_enrollments                     one row per student per academic year
  id, student_id FK, academic_year_id FK, division_id FK IX, roll_number smallint null,
  status (active|promoted|retained|transferred_out|graduated|withdrawn),
  enrolled_on date, ended_on date null, ⊕
  UQ(student_id, academic_year_id), UQ(division_id, roll_number)

attendance_sheets                       one per division, date and session
  id, division_id FK, attendance_date date, session tinyint default 1,
  marked_by FK users, submitted_at timestamp null, ⊕
  UQ(division_id, attendance_date, session), IX(attendance_date)

attendance
  id, attendance_sheet_id FK, student_enrollment_id FK,
  attendance_date date (copied from sheet), session tinyint,
  status varchar(10) (present|absent|leave|late), remarks varchar(255) null, ⊕
  UQ(attendance_sheet_id, student_enrollment_id)
  UQ(student_enrollment_id, attendance_date, session)     no double-marking, even across divisions
  IX(attendance_date, status)

grade_scales
  id, name varchar(60), is_default bool, is_locked bool (true once a published exam uses it), ⊕
grade_scale_bands
  id, grade_scale_id FK CASCADE, grade varchar(5), min_percentage decimal(5,2),
  max_percentage decimal(5,2), label json, is_passing bool, sort_order

examinations
  id, academic_year_id FK, name varchar(150),
  type (monthly_test|quarterly|half_yearly|annual|special), grade_scale_id FK,
  starts_on, ends_on, status (draft|scheduled|marks_entry|review|published|archived) IX,
  published_by FK null, published_at null, ⊕

examination_subjects                    which classes sit which subjects; the exam's classes come from here
  id, examination_id FK, class_id FK, subject_id FK, exam_date date null,
  max_marks decimal(5,2), pass_marks decimal(5,2) (copied from class_subjects, editable before marks entry), ⊕
  UQ(examination_id, class_id, subject_id)

marks
  id, examination_subject_id FK, student_enrollment_id FK,
  marks_obtained decimal(5,2) null, is_absent bool false, grade varchar(5) null,
  remarks varchar(255) null, status (draft|submitted), entered_by FK users, ⊕
  UQ(examination_subject_id, student_enrollment_id)
  CHECK (marks_obtained IS NULL OR marks_obtained >= 0)
  marks_obtained ≤ max_marks is checked in MarksService (it needs a join) and in the form.

report_cards                            result snapshot; frozen at publication
  id, examination_id FK, student_enrollment_id FK,
  total_max decimal(7,2), total_obtained decimal(7,2), percentage decimal(5,2),
  grade varchar(5), rank smallint null, result (pass|fail|absent|withheld),
  teacher_remarks varchar(500) null, principal_remarks varchar(500) null,
  computed_at, published_at null, ⊕
  UQ(examination_id, student_enrollment_id), IX(examination_id, rank)
```

---

## 4. ER diagrams

These diagrams use Mermaid. They render on GitHub and in VS Code with the *Markdown Preview Mermaid Support* extension. `files`, `audit_logs` and `approval_records` are polymorphic: they attach to many tables through `*_type`/`*_id`, so they are not drawn on every diagram.

### 4.1 Access and system

```mermaid
erDiagram
    users ||--o{ user_roles : has
    roles ||--o{ user_roles : "assigned via"
    roles ||--o{ role_permissions : includes
    permissions ||--o{ role_permissions : "part of"
    users ||--o{ user_permissions : "extra grants"
    permissions ||--o{ user_permissions : "granted via"
    users ||--o{ user_sessions : "active sessions"
    users ||--o{ login_history : logs
    users ||--o{ audit_logs : performs
    users ||--o{ approval_records : acts
    users ||--o{ files : uploads
    users |o--o| teachers : "login of"
```

### 4.2 Community register (shared by Jamaat and Madrasa)

```mermaid
erDiagram
    areas ||--o{ households : contains
    households ||--o{ residents : "family members"
    households |o--o| residents : "headed by"
    residents ||--o{ resident_history : timeline
    residents |o--o{ residents : "father / mother / spouse"
    residents ||--o| students : "enrolled as"
    residents ||--o| teachers : "employed as"
    residents ||--o| birth_records : "born as child"
    residents ||--o| death_records : "death of"
    residents ||--o{ welfare_requests : applies
    households ||--o{ welfare_requests : "on behalf of"
    households ||--o{ transactions : "pays / receives"
    households ||--o{ contribution_dues : owes
    residents |o--o{ marriage_parties : "groom or bride"
```

### 4.3 Accounting

```mermaid
erDiagram
    financial_years ||--o{ transactions : contains
    financial_accounts ||--o{ transactions : "money in or out"
    funds ||--o{ transactions : "belongs to"
    income_categories |o--o{ transactions : classifies
    expense_categories |o--o{ transactions : classifies
    funds ||--o{ income_categories : "default fund"
    funds ||--o{ fund_expense_categories : "may pay"
    expense_categories ||--o{ fund_expense_categories : "payable from"
    transactions ||--o{ ledger_entries : posts
    financial_accounts ||--o{ ledger_entries : "balance of"
    funds ||--o{ ledger_entries : "balance of"
    transactions |o--o| transactions : "reversed by"
    contribution_dues ||--o{ contribution_allocations : "settled by"
    transactions ||--o{ contribution_allocations : settles
    welfare_payments }o--|| transactions : "paid via"
```

### 4.4 Jamaat records

```mermaid
erDiagram
    marriage_applications ||--|{ marriage_parties : "groom and bride"
    marriage_applications ||--o{ marriage_witnesses : has
    marriage_applications ||--o{ marriage_documents : has
    marriage_documents ||--|| files : stores
    marriage_parties }o--o| households : "links to"
    welfare_requests ||--o{ welfare_payments : "paid through"
    birth_records }o--|| households : "registered in"
    birth_records }o--o| residents : "father / mother"
    death_records }o--|| residents : records
    events ||--o{ files : attachments
```

### 4.5 Madrasa

```mermaid
erDiagram
    academic_years ||--o{ divisions : has
    classes ||--o{ divisions : "split into"
    academic_years ||--o{ class_subjects : defines
    classes ||--o{ class_subjects : studies
    subjects ||--o{ class_subjects : "taught in"
    teachers ||--o{ teacher_class_assignments : has
    divisions ||--o{ teacher_class_assignments : "staffed by"
    teachers ||--o{ teacher_subject_assignments : teaches
    divisions ||--o{ teacher_subject_assignments : has
    subjects ||--o{ teacher_subject_assignments : for
    students ||--o{ student_enrollments : "one per year"
    academic_years ||--o{ student_enrollments : in
    divisions ||--o{ student_enrollments : contains
    divisions ||--o{ attendance_sheets : "daily sheet"
    attendance_sheets ||--o{ attendance : rows
    student_enrollments ||--o{ attendance : has
    academic_years ||--o{ examinations : holds
    grade_scales ||--|{ grade_scale_bands : bands
    grade_scales ||--o{ examinations : grades
    examinations ||--|{ examination_subjects : "class x subject"
    examination_subjects ||--o{ marks : records
    student_enrollments ||--o{ marks : earns
    examinations ||--o{ report_cards : produces
    student_enrollments ||--o{ report_cards : receives
```

---

## 5. Eloquent relationships

| Model | Relationships |
|---|---|
| User | `HasRoles` (spatie); hasOne Teacher; hasMany LoginHistory, AuditLog |
| Area | hasMany Household |
| Household | belongsTo Area; belongsTo `head` (Resident); hasMany `members` (Resident), Transaction, ContributionDue, WelfareRequest, BirthRecord; morphMany File |
| Resident | belongsTo Household; belongsTo `father`/`mother`/`spouse` (Resident); hasMany `childrenAsFather`/`childrenAsMother`; hasOne Student, Teacher, DeathRecord, `birthRecord`; hasMany ResidentHistory; belongsTo `photo` (File); morphMany `documents` (File) |
| Fund | hasMany Transaction, LedgerEntry, IncomeCategory; belongsToMany `payableCategories` (ExpenseCategory via fund_expense_categories) |
| FinancialAccount | hasMany Transaction, LedgerEntry |
| Transaction | belongsTo FinancialYear, `account`, `toAccount`, Fund, `toFund`, IncomeCategory, ExpenseCategory, Household, Resident, `creator`, `approver`; hasMany LedgerEntry, ContributionAllocation; belongsTo `reverses` (Transaction); hasOne `reversal` (Transaction); hasOne WelfarePayment; morphMany `attachments` (File), ApprovalRecord |
| LedgerEntry | belongsTo Transaction, FinancialAccount, Fund |
| ContributionDue | belongsTo Household; hasMany ContributionAllocation |
| MarriageApplication | hasMany MarriageParty, MarriageWitness, MarriageDocument; hasOne `groom`, `bride` (MarriageParty scoped by side); morphMany ApprovalRecord |
| MarriageParty | belongsTo MarriageApplication, Resident, Household, `guardian` (Resident) |
| MarriageDocument | belongsTo MarriageApplication, File, `verifier` (User) |
| WelfareRequest | belongsTo `applicant` (Resident), Household; hasMany WelfarePayment; morphMany File, ApprovalRecord |
| WelfarePayment | belongsTo WelfareRequest, Transaction |
| BirthRecord | belongsTo `child`, `father`, `mother` (Resident), Household |
| DeathRecord | belongsTo Resident |
| Event / Announcement | belongsTo `creator`; morphMany File |
| AcademicYear | hasMany Division, ClassSubject, StudentEnrollment, Examination |
| MadrasaClass | hasMany Division, ClassSubject |
| Division | belongsTo AcademicYear, MadrasaClass; hasMany StudentEnrollment, AttendanceSheet, TeacherClassAssignment, TeacherSubjectAssignment; belongsToMany Teacher (via teacher_class_assignments) |
| Subject | hasMany ClassSubject, TeacherSubjectAssignment |
| Teacher | belongsTo Resident, User; hasMany TeacherClassAssignment, TeacherSubjectAssignment; belongsToMany Division |
| Student | belongsTo Resident, `guardian` (Resident); hasMany StudentEnrollment; hasOne `currentEnrollment` (current academic year) |
| StudentEnrollment | belongsTo Student, AcademicYear, Division; hasMany Attendance, Mark, ReportCard |
| AttendanceSheet | belongsTo Division, `marker` (User); hasMany Attendance |
| Attendance | belongsTo AttendanceSheet, StudentEnrollment |
| Examination | belongsTo AcademicYear, GradeScale; hasMany ExaminationSubject, ReportCard |
| ExaminationSubject | belongsTo Examination, MadrasaClass, Subject; hasMany Mark |
| Mark | belongsTo ExaminationSubject, StudentEnrollment |
| ReportCard | belongsTo Examination, StudentEnrollment |
| GradeScale | hasMany GradeScaleBand |
| File / AuditLog / ApprovalRecord | morphTo (`fileable` / `auditable` / `approvable`); belongsTo User |

## 6. Migration plan

Migrations run in dependency order, one group per phase. A migration that has run in production is never edited; every change is a new migration.

| Phase | Order | Migrations |
|---|---|---|
| 1 | 1 | Laravel defaults: users (extended), password_reset_tokens, user_sessions, cache, cache_locks, jobs, job_batches, failed_jobs |
| 1 | 2 | Permission tables (roles, permissions, role_permissions, user_roles, user_permissions) + `permissions.module` column |
| 1 | 3 | login_history, audit_logs, approval_records, application_settings, notifications, files, number_sequences |
| 2 | 4 | areas → households (without head FK) → residents → add `households.head_resident_id` FK → resident_history |
| 3 | 5 | financial_years → funds → financial_accounts → income_categories, expense_categories, fund_expense_categories → transactions → ledger_entries → contribution_dues → contribution_allocations |
| 3 | 6 | marriage_applications → marriage_parties, marriage_witnesses, marriage_documents |
| 3 | 7 | welfare_requests → welfare_payments; birth_records, death_records; events, announcements |
| 4 | 8 | academic_years → classes → divisions → subjects → class_subjects → teachers → teacher_class_assignments, teacher_subject_assignments → students → student_enrollments |
| 5 | 9 | attendance_sheets → attendance; grade_scales → grade_scale_bands → examinations → examination_subjects → marks → report_cards |

**Seeders**

| Seeder | Runs in production? | Contents |
|---|---|---|
| `RolesAndPermissionsSeeder` | Yes, idempotent; re-run after adding permissions | Both roles and the full permission catalogue (doc 03) |
| `ReferenceDataSeeder` | Yes, idempotent | General and Zakat funds; income and expense categories from the brief; default subjects (Quran, Hifz, Arabic, Islamic Studies, Fiqh, Hadith, Akhlaq) in en/kn/ml; a default grade scale; default settings |
| `php artisan app:create-admin` | Yes (a command, not a seeder) | Creates the first admin by asking for a password. **No default credentials are ever seeded** |
| `DevelopmentSeeder` | **Refuses to run in production** | Factory data: households, residents, students, transactions, attendance, marks |

## 7. Volumes and indexes

Expected scale, to be confirmed in doc 10: about 500 households, 3,000 residents, 400 students, 25 users, a few thousand transactions a year, about 100,000 attendance rows a year. That is under 1 GB of database for many years.

| Query pattern | Supporting index |
|---|---|
| Resident list filtered by status, gender or household | `residents(status)`, `(gender)`, `(household_id)`; area filter goes through `households(area_id)` |
| Resident search by name or mobile | `residents(full_name)`, `(mobile)`, `(name_normalized)`. Prefix `LIKE` uses the index; a FULLTEXT index can be added later if needed |
| Balance per account and fund, cashbook, bank ledger | `ledger_entries(financial_account_id, fund_id, entry_date)` |
| Monthly income/expense charts | `transactions(transaction_date)`, `(type, status)` |
| Today's attendance for a division | `attendance_sheets(division_id, attendance_date, session)` unique |
| Student attendance history | `attendance(student_enrollment_id, attendance_date, session)` unique |
| Marks grid for an exam subject | `marks(examination_subject_id, student_enrollment_id)` unique |
| Merit list | `report_cards(examination_id, rank)` |
| A record's audit trail | `audit_logs(auditable_type, auditable_id)` |
