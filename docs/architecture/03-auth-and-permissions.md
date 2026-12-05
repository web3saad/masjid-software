# 03 — Authentication, Roles and Permissions

## 1. Model

- **Role** sets the user type. There are exactly two: `jamaat_admin` and `teacher`, and each user has exactly one.
- **Permission** controls individual actions, such as `accounts.approve`. A role is a default bundle of permissions. An admin can also grant extra permissions to an individual user (`user_permissions`), for example letting a head teacher publish results.
- **Scope** limits which records a teacher can act on: only their assigned divisions and subjects. Scope comes from assignment data, not from permissions (§5).
- There is no customer, resident or parent login, no public registration and no public portal. Fortify's registration feature is switched off, so no registration route exists.

## 2. Authentication (Laravel Fortify, our own Blade views)

| Topic | Behaviour |
|---|---|
| Login | Username **or** email, plus password. A custom `authenticateUsing` callback also refuses deactivated users with the same generic error message, so account status is not revealed |
| Rate limiting | 5 attempts per minute per username+IP, and 20 per minute per IP. Lockouts are recorded in `login_history` |
| First login and after a reset | `must_change_password` forces the change-password screen before anything else |
| Password rules | At least 10 characters, letters and numbers, and not equal to the username. Hashed with bcrypt (Laravel default) or argon2id |
| Two-factor (TOTP) | Available to everyone. A setting can make it mandatory for admins (recommended once the system is live) |
| Session | Regenerated on login and invalidated on logout. Idle timeout 120 minutes (setting). Cookies are `Secure`, `HttpOnly`, `SameSite=Lax` |
| Active sessions | Profile shows the user's sessions from `user_sessions`, with "log out other devices". Changing a password ends all other sessions |
| Deactivation | `EnsureUserIsActive` middleware runs on every request, so a deactivated user is logged out on their next click. Their sessions are deleted immediately |
| Password reset | Admin resets a teacher's password: a temporary password is shown **once**, `must_change_password` is set and all their sessions end. Email reset links work only if email (SMTP) is configured. A server-side `php artisan app:reset-password` command is the last resort |
| First admin | `php artisan app:create-admin` (interactive). No default credentials exist anywhere |
| Login history | Every success, failure, lockout, logout and reset goes to `login_history` with IP and user agent |

**User-management guards:** an admin cannot deactivate or demote themselves, and the last active `jamaat_admin` cannot be deactivated or demoted. Every role or permission change is audit-logged with old and new values.

## 3. Permission catalogue

✓ = default for the role · **G** = can be granted to an individual teacher · — = never for that role

| Permission | Allows | Admin | Teacher |
|---|---|:-:|:-:|
| **System** ||||
| `users.manage` | Create users, assign role and permissions, reset passwords, deactivate | ✓ | — |
| `settings.manage` | Organisation, language, accounting, Madrasa and document settings | ✓ | — |
| `audit.view` | Audit log, login history, teacher activity | ✓ | — |
| **Jamaat** (module `jamaat`: never grantable to teachers) ||||
| `jamaat.dashboard` | Jamaat dashboard | ✓ | — |
| `households.view` / `households.manage` / `households.archive` | View / register and edit / archive households | ✓ | — |
| `residents.view` / `residents.manage` | View / register and edit residents | ✓ | — |
| `residents.transfer` / `residents.status` | Move between households / change status | ✓ | — |
| `residents.documents` | Upload, view and delete resident documents | ✓ | — |
| `accounts.view` | Balances, transactions, ledgers | ✓ | — |
| `accounts.record` | Record income and expense drafts, issue receipts | ✓ | — |
| `accounts.approve` | Approve or reject pending transactions (this posts them to the ledger) | ✓ | — |
| `accounts.reverse` | Reverse posted transactions | ✓ | — |
| `accounts.transfer` | Account and fund transfers | ✓ | — |
| `accounts.setup` | Accounts, funds, categories, opening balances | ✓ | — |
| `accounts.close_year` | Close a financial year | ✓ | — |
| `marriage.view` / `marriage.manage` | View / create and edit marriage applications | ✓ | — |
| `marriage.verify` / `marriage.approve` | Verify documents / approve, complete and issue records | ✓ | — |
| `welfare.view` / `welfare.manage` / `welfare.approve` | Welfare requests | ✓ | — |
| `welfare.confidential` | See requests flagged confidential | ✓ | — |
| `registry.view` / `registry.manage` | Birth and death records | ✓ | — |
| `events.manage` | Events and announcements | ✓ | — |
| `jamaat.reports` | Jamaat reports and exports | ✓ | — |
| **Madrasa** (module `madrasa`) ||||
| `madrasa.dashboard` | Madrasa overview for all classes | ✓ | — |
| `madrasa.teach` | Teacher dashboard and "My classes" | — | ✓ |
| `academics.manage` | Academic years, classes, divisions, subjects, grade scales, assignments | ✓ | — |
| `teachers.manage` | Teacher records, assignments, activity | ✓ | — |
| `students.view` | All students, full profile | ✓ | — |
| `students.manage` | Admit, edit, promote, transfer, ID cards, exports | ✓ | — |
| `attendance.mark` | Mark and edit attendance within the edit window (teacher: assigned divisions) | ✓ | ✓ |
| `attendance.correct` | Edit attendance after the window (audited) | ✓ | G |
| `exams.manage` | Create and schedule exams, configure subjects and marks | ✓ | — |
| `marks.enter` | Enter and submit marks (teacher: assigned division × subject) | ✓ | ✓ |
| `marks.unlock` | Reopen submitted marks | ✓ | G |
| `results.publish` | Compute, publish and unpublish results | ✓ | G |
| `results.principal_remarks` | Write principal remarks | ✓ | G |
| `madrasa.reports` | Madrasa reports and report cards (teacher: own divisions) | ✓ | ✓ |

- The admin role is given **every permission explicitly**. There is no `Gate::before` "super user" bypass, so every rule is visible and testable.
- **Module lock:** `PermissionAssignmentService` refuses to give a `teacher` any permission whose `module` is `jamaat` or `system`. Even a database edit would not help, because all `/jamaat/*` and `/admin/*` routes also require the `jamaat_admin` **role** (§4).

## 4. Enforcement layers (every one must pass)

| # | Layer | What it does |
|---|---|---|
| 1 | Route middleware | `auth` → `active` → `password.changed` → role group (`role:jamaat_admin` for `/jamaat` and `/admin`; `role:jamaat_admin\|teacher` for shared Madrasa routes) → `can:<permission>` |
| 2 | Policies | Every Livewire action and controller method calls `$this->authorize()` on the specific record |
| 3 | Query scoping | Teacher lists are built from scopes such as `Student::visibleTo($user)`, so out-of-scope rows are never loaded |
| 4 | Service guards | Services re-check state rules whatever the UI does: no edits to published results, posted transactions or closed years |
| 5 | Livewire hardening | `#[Locked]` on ID properties; each action re-loads and re-authorizes its record; no sensitive data in public properties (they are visible in the browser) |
| 6 | Sensitive-action confirmation | Re-enter password (`password.confirm`, 15-minute window) before: approving or reversing transactions, closing a year, publishing or unpublishing results, changing permissions, resetting passwords, full register exports |
| 7 | Navigation | Built from the same permissions. Hiding menu items is cosmetic only, never the control |
| 8 | Tests | The route sweep and policy tests (doc 01 §7) fail the build if a boundary breaks |

## 5. Teacher scoping

`TeacherScope` resolves a teacher's assignments for the current academic year once per request:

| Resource | A teacher can… |
|---|---|
| Divisions | See divisions where they have a class or subject assignment |
| Students | See students actively enrolled in those divisions |
| Student profile | See **name (both scripts), photo, student code, class/division, roll number, gender, date of birth, guardian name and mobile**, plus attendance and marks in their divisions. **Not** household, family members, address, notes, documents, or any Jamaat data (← to confirm, doc 10) |
| Attendance | Mark and edit for assigned divisions: today or within the edit window (a setting, default same day), never future dates. Later changes need `attendance.correct` |
| Marks | Enter and submit only for (division, subject) pairs in `teacher_subject_assignments`, only while the exam is in `marks_entry` and only before submission or publication |
| Results and report cards | View and print for their divisions once results are computed |
| Other teachers | Nothing beyond names shown on shared screens. No access to other teachers' records, activity or logins |

Teacher student profiles are rendered from a dedicated `TeacherStudentView` data object that contains only the fields above, so a full resident record never reaches a teacher's page.

## 6. Policies

`HouseholdPolicy`, `ResidentPolicy`, `TransactionPolicy`, `FundPolicy`, `FinancialYearPolicy`, `MarriageApplicationPolicy`, `MarriageDocumentPolicy`, `WelfareRequestPolicy`, `BirthRecordPolicy`, `DeathRecordPolicy`, `EventPolicy`, `AnnouncementPolicy`, `AcademicYearPolicy`, `DivisionPolicy`, `SubjectPolicy`, `TeacherPolicy`, `StudentPolicy`, `AttendanceSheetPolicy`, `ExaminationPolicy`, `MarkPolicy`, `ReportCardPolicy`, `UserPolicy`, `FilePolicy`.

`FilePolicy` delegates to the policy of the file's owning record. Anyone who can view a welfare request can view its documents, and nobody else.

**Example rules**
- `TransactionPolicy::approve` — has `accounts.approve`; status is `pending_approval`; approver ≠ creator unless the "allow self-approval" setting is on (← to confirm: depends on how many admins you have); the financial year is open.
- `TransactionPolicy::update` — status is `draft` or `pending_approval` (a **posted** transaction is never editable) and the user created it or has `accounts.approve`.
- `MarkPolicy::enter` — `marks.enter`; exam status is `marks_entry`; marks not yet submitted; and the user is an admin or is assigned to that (division, subject).
- `WelfareRequestPolicy::view` — `welfare.view`, plus `welfare.confidential` if the request is confidential. Every view of a confidential request is written to `audit_logs` (`viewed_confidential`).
