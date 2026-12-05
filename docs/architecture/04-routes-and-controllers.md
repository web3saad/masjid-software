# 04 — Routes, Controllers, Services and Jobs

Most screens are **full-page Livewire components**. Actions on a screen (save, approve, archive, transfer, publish…) are Livewire action methods, not separate routes; each action authorizes itself (doc 03 §4). Controllers handle only things Livewire is not suited to: locale switching, file downloads, PDFs and exports.

## 1. Middleware stacks

| Alias | Stack |
|---|---|
| `web` | Session, CSRF, `SetLocale`, security headers |
| `app` | `web` + `auth` + `active` + `password.changed` |
| `jamaat` | `app` + `role:jamaat_admin` |
| `madrasa` | `app` + `role:jamaat_admin\|teacher` (records then scoped by policies) |

Each route also has `can:<permission>`, shown in the **Permission** column.

## 2. Route map

### Guest and common

| Method | URI | Name | Handler | Permission |
|---|---|---|---|---|
| GET/POST | `/login` | `login` | Fortify + `auth.login` view (`throttle:login`) | guest |
| POST | `/logout` | `logout` | Fortify | auth |
| GET/POST | `/forgot-password`, `/reset-password/{token}` | `password.*` | Fortify (only if email is configured) | guest |
| GET/POST | `/two-factor-challenge` | `two-factor.login` | Fortify | guest |
| GET/POST | `/user/confirm-password` | `password.confirm` | Fortify | auth |
| POST | `/locale` | `locale.update` | `LocaleController@update` | any |
| GET | `/` | `home` | `HomeController` → admin to `/jamaat`, teacher to `/madrasa/my` | auth |
| GET | `/profile` | `profile` | LW `Profile\Show` (name, password, language, 2FA, sessions) | auth |
| GET | `/password/change` | `password.change` | LW `Profile\ForcePasswordChange` | auth |
| GET | `/notifications` | `notifications` | LW `Notifications\Index` | auth |
| GET | `/files/{file:ulid}` | `files.show` | `FileController@show` → short-lived signed R2 URL | `FilePolicy` |
| GET | `/files/{file:ulid}/download` | `files.download` | `FileController@download` | `FilePolicy` |
| GET | `/exports/{export:ulid}` | `exports.download` | `ExportDownloadController` (only the user who requested it) | owner |
| GET | `/up` | — | Laravel health check | public |

### Jamaat (`jamaat` stack, prefix `/jamaat`, names `jamaat.*`)

| URI | Name | Livewire component / controller | Permission |
|---|---|---|---|
| `/jamaat` | `dashboard` | `Jamaat\Dashboard` | `jamaat.dashboard` |
| `/households` | `households.index` | `Households\Index` (search, filters, export buttons) | `households.view` |
| `/households/create` · `/households/{household}/edit` | `households.create` · `.edit` | `Households\Form` | `households.manage` |
| `/households/{household}` | `households.show` | `Households\Show` (members, contributions, marriages, welfare, documents) | `households.view` |
| `/residents` | `residents.index` | `Residents\Index` (filters: household, area, gender, age range, status, member) | `residents.view` |
| `/residents/create` · `/residents/{resident}/edit` | `residents.create` · `.edit` | `Residents\Form` (duplicate check, photo) | `residents.manage` |
| `/residents/{resident}` | `residents.show` | `Residents\Show` (profile, history, documents, transfer, status) | `residents.view` |
| `/accounts` | `accounts.dashboard` | `Accounting\Dashboard` (balances by account and fund, charts) | `accounts.view` |
| `/accounts/transactions` | `accounts.transactions.index` | `Accounting\Transactions\Index` | `accounts.view` |
| `/accounts/income/create` | `accounts.income.create` | `Accounting\IncomeForm` | `accounts.record` |
| `/accounts/expenses/create` | `accounts.expenses.create` | `Accounting\ExpenseForm` | `accounts.record` |
| `/accounts/transfers/create` | `accounts.transfers.create` | `Accounting\TransferForm` | `accounts.transfer` |
| `/accounts/transactions/{transaction}` | `accounts.transactions.show` | `Accounting\Transactions\Show` (approve, reject, reverse, attachments) | `accounts.view` |
| `/accounts/approvals` | `accounts.approvals` | `Accounting\ApprovalQueue` | `accounts.approve` |
| `/accounts/transactions/{transaction}/receipt` | `accounts.receipt` | `ReceiptPdfController` (`?locale=`) | `accounts.view` |
| `/accounts/transactions/{transaction}/voucher` | `accounts.voucher` | `VoucherPdfController` | `accounts.view` |
| `/accounts/dues` | `accounts.dues` | `Accounting\Dues\Index` (outstanding, waive) | `accounts.view` |
| `/accounts/setup` | `accounts.setup` | `Accounting\Setup` (tabs: accounts, funds, categories, opening balances) | `accounts.setup` |
| `/accounts/years` | `accounts.years` | `Accounting\FinancialYears` (open/close) | `accounts.close_year` |
| `/marriages` | `marriages.index` | `Marriage\Index` | `marriage.view` |
| `/marriages/create` · `/{marriage}/edit` | `marriages.create` · `.edit` | `Marriage\Form` (stepper: groom, bride, nikah, witnesses, documents) | `marriage.manage` |
| `/marriages/{marriage}` | `marriages.show` | `Marriage\Show` (workflow actions, document verification, timeline) | `marriage.view` |
| `/marriages/{marriage}/pdf/{document}` | `marriages.pdf` | `MarriagePdfController` (`application` \| `record`) | `marriage.view` |
| `/welfare` · `/welfare/create` · `/welfare/{request}` · `/welfare/{request}/edit` | `welfare.*` | `Welfare\Index` · `Form` · `Show` (verify, decide, pay) | `welfare.view` / `.manage` |
| `/births` · `/births/create` · `/births/{birth}` | `births.*` | `Registry\Births\Index` · `Form` · `Show` | `registry.view` / `.manage` |
| `/deaths` · `/deaths/create` · `/deaths/{death}` | `deaths.*` | `Registry\Deaths\Index` · `Form` · `Show` | `registry.view` / `.manage` |
| `/events` · `/events/create` · `/events/{event}/edit` | `events.*` | `Events\Index` (list + calendar) · `Form` | `events.manage` |
| `/announcements` | `announcements.index` | `Announcements\Index` (create/edit in slide-over, history) | `events.manage` |
| `/reports` | `reports` | `Reports\JamaatIndex` (report centre) | `jamaat.reports` |

### Madrasa: admin only (`jamaat` stack, prefix `/madrasa`, names `madrasa.*`)

| URI | Name | Component | Permission |
|---|---|---|---|
| `/madrasa` | `dashboard` | `Madrasa\Dashboard` | `madrasa.dashboard` |
| `/academic-years` | `academic-years` | `Academics\AcademicYears` (create, set current, roll over structure) | `academics.manage` |
| `/classes` | `classes.index` | `Academics\Classes` (classes and divisions for the selected year) | `academics.manage` |
| `/classes/{division}` | `classes.show` | `Academics\DivisionShow` (students, teachers, subjects, strength) | `academics.manage` |
| `/subjects` | `subjects` | `Academics\Subjects` (subjects, class-subject marks) | `academics.manage` |
| `/grade-scales` | `grade-scales` | `Academics\GradeScales` | `academics.manage` |
| `/teachers` · `/teachers/create` · `/teachers/{teacher}` · `/teachers/{teacher}/edit` | `teachers.*` | `Teachers\Index` · `Form` · `Show` (assignments, login, activity) | `teachers.manage` |
| `/students/create` · `/students/{student}/edit` | `students.create` · `.edit` | `Students\Form` (pick an existing resident or add a new person) | `students.manage` |
| `/students/promotions` | `students.promotions` | `Students\PromotionWizard` (year-end bulk promote, retain, graduate) | `students.manage` |
| `/students/id-cards` | `students.id-cards` | `Students\IdCards` (select → queued PDF) | `students.manage` |
| `/examinations/create` · `/examinations/{exam}/edit` | `exams.create` · `.edit` | `Exams\Form` | `exams.manage` |

### Madrasa: shared by admin and teacher (`madrasa` stack, scoped by policies)

| URI | Name | Component / controller | Permission |
|---|---|---|---|
| `/madrasa/my` | `my.dashboard` | `Teaching\Dashboard` (today's classes, attendance status, pending marks) | `madrasa.teach` |
| `/madrasa/my/classes` | `my.classes` | `Teaching\MyClasses` | `madrasa.teach` |
| `/madrasa/students` | `students.index` | `Students\Index` (admin: all; teacher: own divisions) | `students.view` or `madrasa.teach` |
| `/madrasa/students/{student}` | `students.show` | `Students\Show` (full profile for admin; `TeacherStudentView` for teachers) | `StudentPolicy::view` |
| `/madrasa/attendance` | `attendance.index` | `Attendance\Picker` (division, date, session) | `attendance.mark` |
| `/madrasa/attendance/{division}/{date}` | `attendance.sheet` | `Attendance\Sheet` | `attendance.mark` |
| `/madrasa/examinations` | `exams.index` | `Exams\Index` | `exams.manage` or `marks.enter` |
| `/madrasa/examinations/{exam}` | `exams.show` | `Exams\Show` (progress per class/subject, status actions) | `ExaminationPolicy::view` |
| `/madrasa/examinations/{exam}/marks/{division}/{subject}` | `marks.entry` | `Marks\EntryGrid` | `marks.enter` |
| `/madrasa/examinations/{exam}/results/{division}` | `results.division` | `Results\DivisionResults` (mark sheet, ranks, remarks) | `madrasa.reports` |
| `/madrasa/report-cards/{reportCard}` | `report-cards.pdf` | `ReportCardController` (`?locale=en\|kn\|ml`) | `ReportCardPolicy::view` |
| `/madrasa/reports` | `reports` | `Reports\MadrasaIndex` | `madrasa.reports` |

### Reports and exports (generic, any stack)

| URI | Name | Handler |
|---|---|---|
| `/reports/{report}` | `reports.show` | LW `Reports\Viewer`: the report's filters, on-screen preview and paginated table |
| `/reports/{report}/download/{format}` | `reports.download` | `ReportController` (`format` = `pdf` \| `xlsx`, `?locale=`). Small results stream immediately; large ones are queued and a notification links to `/exports/{ulid}` |

Each `{report}` is a class registered in `ReportRegistry`. It declares its permission, filters, query, columns and PDF view, so a new report is one class and no new routes. `throttle:exports` allows 10 per minute per user, and every export is audit-logged.

**Registered reports**
- Jamaat: `households`, `residents`, `daily-financial`, `monthly-financial`, `annual-financial`, `income-statement`, `expense-statement`, `cashbook`, `bank-ledger`, `category-wise`, `fund-wise`, `outstanding-contributions`, `marriage-register`, `welfare`, `birth-register`, `death-register`.
- Madrasa: `student-register`, `class-list`, `attendance-register`, `monthly-attendance`, `student-attendance`, `absentees`, `low-attendance`, `marks-sheet`, `merit-list`, `subject-performance`, `exam-history`.

### Administration (`jamaat` stack, prefix `/admin`, names `admin.*`)

| URI | Name | Component | Permission |
|---|---|---|---|
| `/admin/users` · `/admin/users/create` · `/admin/users/{user}` | `users.*` | `Admin\Users\Index` · `Form` · `Show` (role, permissions, reset password, deactivate, sessions, login history) | `users.manage` |
| `/admin/settings` | `settings` | `Admin\Settings` (tabs: organisation, language, accounting, Madrasa, documents, security) | `settings.manage` |
| `/admin/audit-logs` | `audit-logs` | `Admin\AuditLogs` (filter by user, record, event, date) | `audit.view` |
| `/admin/login-history` | `login-history` | `Admin\LoginHistory` | `audit.view` |

## 3. Controllers

| Controller | Purpose |
|---|---|
| `HomeController` | Redirects to the right dashboard for the role |
| `LocaleController` | Validates the locale (`en\|kn\|ml`), saves it on the user (or session for guests) and redirects back to the same URL |
| `FileController` | Authorizes through `FilePolicy`, then redirects to a 5-minute signed R2 URL (`inline` for preview, `attachment` for download) |
| `ExportDownloadController` | Serves queued exports to the user who requested them |
| `ReportController` | Generic report → PDF or Excel via `ReportRegistry` |
| `ReceiptPdfController`, `VoucherPdfController` | Single-transaction documents |
| `MarriagePdfController` | Printable application and Jamaat marriage record |
| `ReportCardController`, `IdCardController` | Student documents |

## 4. Services (all writes)

| Module | Services |
|---|---|
| Core | `AuditLogger`, `SequenceGenerator`, `FileStorage` (validate, store, image processing, signed URLs), `PdfRenderer`, `Settings`, `PermissionAssignmentService`, `UserAccountService` (create, reset, deactivate) |
| Community | `HouseholdService` (create with head, update, archive, change head), `ResidentService` (register, update, transfer, change status), `DuplicateResidentDetector` |
| Accounting | `TransactionService` (draft, submit, approve/post, reject, reverse, transfer), `LedgerQuery` (balances, running balances), `FundRules`, `ContributionDueService` (generate monthly, allocate payments, waive), `FinancialYearService` (open, close) |
| Marriage | `MarriageApplicationService`, `MarriageWorkflow` (allowed status transitions), `MarriageDocumentService` |
| Welfare | `WelfareService` (verify, decide, pay → `TransactionService`) |
| Registry | `BirthRegistrationService` (creates the child resident and record), `DeathRegistrationService` (record, status change, head re-assignment) |
| Events | `EventService`, `AnnouncementService` |
| Madrasa | `AcademicYearService` (create, set current, roll over divisions and class-subjects), `TeacherService` (create with optional login, assign), `TeacherScope`, `EnrollmentService` (admit, promote, retain, transfer, graduate), `AttendanceService` (save sheet, correct), `ExaminationService` (create, configure, move between statuses), `MarksService` (save draft, validate, submit, unlock), `ResultCalculator` (totals, %, grade, pass/fail, rank), `ResultPublisher` (snapshot, publish, unpublish), `IdCardService`, `ReportCardService` |

Jamaat marriage documents say clearly, in all three languages, that they are community records issued by the Jamaat and **not government marriage registration certificates**. The title reads "Jamaat Marriage Record" (not "Marriage Certificate"), and every page carries a fixed footer to that effect.

## 5. Jobs, notifications, events, scheduled tasks

**Queued jobs** (database queue, one worker; queues `documents` and `default`)
- `GenerateDocumentPdf`: large or batch PDFs. For example, class report cards produce a ZIP and send a notification when ready.
- `GenerateExport`: large Excel or PDF registers.
- `ProcessUploadedImage`: resize, WebP conversion, thumbnail.
- `PurgeDeletedFiles`: removes R2 objects 30 days after soft delete.

**Notifications** (database channel; email only for system alerts)
- Accounting: `TransactionAwaitingApproval`, `TransactionDecided`.
- Marriage and welfare: `MarriageStatusChanged`, `WelfareRequestDecided`.
- Madrasa: `MarksSubmitted` (to admins), `ResultsPublished` (to teachers), `AttendanceNotMarked` (reminder to the teacher, optional).
- `ExportReady`.
- `BackupFailed` (email to admins).

**Domain events → listeners**
- `TransactionPosted` / `TransactionReversed` → update dues allocations, clear dashboard caches, notify.
- `ResidentDeceased` → prompt for a new household head, end any active student enrollment.
- `ResultsPublished` → lock marks, notify.

**Scheduler** (one cron line runs `schedule:run` every minute)

| When | Task |
|---|---|
| 1st of month, 01:00 | Generate `contribution_dues` for households with a monthly contribution |
| Daily 02:00 | `backup:run --only-db` (encrypted, to R2) |
| Daily 03:00 / 03:30 | `backup:clean` / `backup:monitor` (alert if the latest backup is more than 26 h old) |
| Daily 04:00 | Purge deleted files and expired exports (older than 7 days); `model:prune` |
| Madrasa days, 18:00 | Remind teachers whose divisions have no attendance sheet today (optional, a setting) |
