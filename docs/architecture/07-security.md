# 07 — Security

The system holds family details, children's records, welfare cases and money. The design assumes a stolen password, a curious insider, a malicious upload and a lost server, and limits the damage of each.

## 1. Threats and controls

| Threat | Controls |
|---|---|
| **Password guessing / credential stuffing** | Login rate limits (doc 03); generic error messages; lockout logged; optional (recommended mandatory) TOTP 2FA for admins; Cloudflare in front of the origin |
| **Stolen session** | HTTPS only; `Secure` + `HttpOnly` + `SameSite=Lax` cookies; session regenerated at login; idle timeout; "log out other devices"; all sessions end on password change, reset or deactivation |
| **Teacher reaching Jamaat data** | Role-locked route groups; permission middleware; policies; teacher permission module lock; scoped queries; route-sweep tests (doc 03 §4) |
| **IDOR (changing an ID in the URL or a Livewire payload)** | Route-model binding plus a policy on every record; `#[Locked]` Livewire IDs; actions re-load and re-authorize; files addressed by ULID **and** authorized |
| **CSRF** | Laravel CSRF on every POST, including Livewire requests |
| **XSS** | Blade `{{ }}` escaping everywhere; `{!! !!}` banned (a lint/grep check runs in tests); user text is never put into JS without `@js()`; Content-Security-Policy header (`default-src 'self'`; scripts from self only; checked against Livewire 4's CSP-safe mode during Phase 1) |
| **SQL injection** | Eloquent and query-builder bindings only; raw SQL only with bindings; sort and filter columns checked against an allow-list |
| **Mass assignment** | Explicit `$fillable` on every model, never `$guarded = []`; strict models in development |
| **Malicious uploads** | Extension **and** content-sniffed MIME allow-list (JPG, PNG, WebP, PDF); size limits (photos 5 MB, documents 10 MB); images re-encoded (this also strips EXIF/GPS); random storage names; files go to private R2, never to the web root, so nothing uploaded can ever execute |
| **Exposed documents** | R2 bucket is private; access only via `FileController` → policy → 5-minute signed URL; `Content-Disposition` set; no public URLs anywhere |
| **Tampering with money** | Posted transactions immutable (service guard + policy); corrections only by reversal; maker-checker approvals; closed years locked; every change audit-logged with before and after values; gap-free voucher numbers make deleted entries detectable |
| **Tampering with results** | Marks lock on submit and publish; unlock needs `marks.unlock` and a reason; published report cards are snapshots; publish and unpublish require password confirmation and are audited |
| **Insider misuse** | Least-privilege permissions; confidential welfare cases behind `welfare.confidential` with views logged; export actions logged; audit log is append-only and visible to admins |
| **Sensitive data in logs or errors** | `APP_DEBUG=false` in production; translated error pages; passwords and 2FA secrets never logged or audited (masked); `.env` never committed |
| **Secrets** | `.env` outside git, mode 640, owned by the deploy user; separate R2 keys for app files (read/write one bucket) and backups (write to the backup bucket only); MySQL app user has no `GRANT` or `FILE` privileges |
| **Server compromise** | SSH keys only (password and root login disabled); UFW allows 22/80/443 only; fail2ban; unattended security upgrades; MySQL listens on localhost only; PHP `expose_php=Off`; Nginx denies dotfiles and any PHP other than `index.php` |
| **Data loss** | Encrypted daily off-site backups plus binlogs plus VPS snapshots; monthly restore test (doc 08) |
| **Clickjacking / sniffing** | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (camera only where photo capture is used), HSTS |

## 2. Audit logging (what is recorded)

- **Every create, update, delete or restore** of business records, with old and new values (sensitive fields masked).
- **Workflow actions:** submit, verify, approve, reject, reverse, publish, unpublish, close year.
- **Security events:** logins, failures, lockouts, password resets, permission and role changes, deactivations (login history and audit log).
- **Data access:** viewing confidential welfare cases, downloading documents, every export.
- The audit log has no edit or delete code paths. Optional hardening: the MySQL app user gets `INSERT, SELECT` only on `audit_logs` and `ledger_entries`.

## 3. Personal-data handling

- **Data minimisation:** collect only what a feature needs. The brief does not ask for Aadhaar numbers, and the design **does not store them**. If an ID document is needed, it is kept as a scanned file in private storage, not as a searchable number. India's Aadhaar regulations restrict storing Aadhaar numbers.
- **Children's data:** students are minors. Teacher access is limited to the fields in doc 03 §5, and student photos are never exposed outside authenticated, authorized views.
- **India's DPDP Act, 2023** applies to digital personal data, with stricter rules for children's data. The design supports its principles (purpose limitation, access control, audit, deletion on request where the law allows). The committee should get local advice on notices and consent for residents and guardians. This is listed in doc 10.
- **Retention:** financial and registry records are kept permanently. Login history is pruned after 2 years and exports after 7 days. Deleted files are purged after 30 days.

## 4. Security testing (Phase 7)

- Automated: route sweep, policy tests, Livewire action tests with forged parameters, upload tests with disguised files (PHP inside `.jpg`, SVG with script), CSRF and header assertions.
- `composer audit` and `npm audit` in CI; dependency updates monthly.
- Manual: walkthrough of the OWASP ASVS Level 1 checklist; test login as a teacher and try every Jamaat URL; try to download another user's export; confirm R2 objects are not publicly reachable.
- Server: SSL Labs check (A or A+), securityheaders.com check, `nmap` of the VPS showing only 22, 80 and 443.
