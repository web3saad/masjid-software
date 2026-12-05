# 10 — Open Questions and Missing Requirements

Each item has a **default**. If you don't answer, I build the default and it can be changed later. Items are grouped by the phase that needs them.

## Needed for Phase 1

| # | Question | Why it matters | Default if unanswered |
|---|---|---|---|
| 1 | Local setup: will you install Herd + MySQL + Git and move the project to e.g. `C:\dev\masjid`? | Nothing can be built or tested without PHP, Composer and MySQL. OneDrive syncing causes install failures and uploads secrets | Herd + MySQL 8.4 + Git, project outside OneDrive |
| 2 | Do you approve the design changes listed in the README (DomPDF → mPDF, person register in `residents`, merged receipt/voucher tables, etc.)? | They affect the schema from day one | As proposed |
| 3 | How do teachers log in: username, mobile number or email? | Many teachers have no email | Username chosen by the admin (it can be the mobile number) |
| 4 | Should 2FA be mandatory for admins at launch? | Admins can see all family and financial data | Optional at launch; a setting turns on enforcement |
| 5 | Organisation names (Jamaat and Madrasa) in all three languages, address, logo | Shown on the login page, the header and every document | Placeholders editable in Settings |
| 6 | Who will review the Kannada and Malayalam translations? | I can draft both, but religious and legal terms (Nikah, Mahr, Wali, Zakat, Mahallu, Khazi) need a native reviewer, and communities prefer different spellings | Drafts marked "unreviewed"; review list delivered each phase |

## Needed for Phase 2 (households and residents)

| # | Question | Default |
|---|---|---|
| 7 | Students and teachers who are **not** Jamaat members get a resident record flagged non-member. OK? | Yes |
| 8 | Should names also be stored in Kannada or Malayalam script (`full_name_local`) for documents in those languages? | Optional field, used on kn/ml documents when filled |
| 9 | Address format: house name + house number + area + post office + PIN. Anything else (ward, panchayat)? | As listed |
| 10 | List of areas/localities | Admin enters them in Settings |
| 11 | **Do you have existing registers (Excel or paper) to import?** Roughly how many households? | Build the Excel import (Phase 2b) |
| 12 | Should any government ID be recorded? (Recommendation: do **not** store Aadhaar numbers; keep a scanned document if needed) | Scanned documents only, no ID numbers |
| 13 | What counts as "Pending applications" on the dashboard? | Marriage + welfare applications not yet decided |

## Needed for Phase 3 (accounts and records)

| # | Question | Default |
|---|---|---|
| 14 | **Monthly contributions:** a fixed amount per household? Different rates (e.g. by household type)? From which month? | A per-household amount set on the household; dues generated monthly from go-live |
| 15 | **Approvals:** how many admins will there be? Can an admin approve their own entry? Which transactions need approval (all expenses? above an amount?) | All expenses need approval; self-approval allowed only if there is a single admin (setting) |
| 16 | Financial year April–March? Receipt numbers restart each year? | Yes and yes |
| 17 | Funds you keep today besides General and Zakat (e.g. building fund, Sadaqah, Madrasa fund)? Which expense categories may Zakat pay? | General, Zakat; Zakat may pay only "Community welfare" (editable) |
| 18 | Opening balances: cash and each bank account per fund on the go-live date | Entered by the admin at go-live |
| 19 | Marriage: record Mahr (description/amount), Khazi name, and **NOC letters** for members marrying in another Mahallu? Can you share your current paper forms or register pages? | Mahr and Khazi fields included; NOC letter added if you confirm |
| 20 | Marriage record wording and signatories (President, Secretary, Khazi?) | President + Secretary + Khazi; government-certificate disclaimer always printed |
| 21 | Death records: do you keep a **burial / qabr register** (plot number, burial date)? | Burial date, place and grave reference fields included |
| 22 | Show **Hijri dates** on documents and events? Is a local ±1 day adjustment needed? | Hijri shown on documents, with an adjustment setting |
| 23 | Who may see welfare cases? Are some cases confidential to specific admins? | `welfare.confidential` permission for confidential cases |

## Needed for Phases 4–5 (Madrasa)

| # | Question | Default |
|---|---|---|
| 24 | How many sessions per day (e.g. morning and evening Madrasa)? | One session; the schema supports more |
| 25 | Who marks attendance: the class teacher only, or any teacher assigned to the division? How long can teachers edit it? | Any assigned teacher; editable the same day; later changes by admin |
| 26 | One teacher per subject per division, or can several share a subject? | One |
| 27 | **Pass/fail rule:** must pass every subject, or overall percentage only? Absent in one subject → fail? | Must pass every subject; absent = fail in that subject |
| 28 | **Rank rule:** ties share a rank (1, 2, 2, 4)? Rank failed students too? | 1, 2, 2, 4; only students who passed are ranked |
| 29 | Your grade bands (e.g. A+ ≥ 90 …) | A+ 90, A 80, B+ 70, B 60, C 50, D 40, E below 40 (fail) |
| 30 | Who writes **principal remarks**: an admin, or a teacher acting as principal? | An admin, or any teacher granted `results.principal_remarks` |
| 31 | Which student details may teachers see? (Proposed: name, photo, class, roll no., gender, DOB, guardian name and mobile, plus their attendance and marks) | As proposed; no address, household or documents |
| 32 | Report card and ID card layout: do you have a current sample? | Clean A4 report card and CR80 ID card designs |

## Needed for Phases 6–7 (go-live)

| # | Question | Default |
|---|---|---|
| 33 | Domain name, and is DNS (or can it be) on Cloudflare? | Cloudflare DNS + R2 on the same account |
| 34 | Email provider for password links and backup alerts (e.g. Brevo, Amazon SES, Zoho)? | Any SMTP; without one, password resets are admin-only |
| 35 | Notifications to guardians (SMS/WhatsApp) for absences or results? Not in the brief; it has running costs | Out of scope (in-app only) |
| 36 | Is 24-hour maximum data loss acceptable if the whole server is lost? | Yes; hourly binlog upload can be added |
| 37 | Data-protection notice and consent for residents and guardians (India DPDP Act) | Recommend the committee takes local advice; the system supports it |
