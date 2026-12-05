# 05 — UI Design System and Blade Components

The goal is a calm, dense, ERP-grade admin tool that people use every day: an emerald and off-white base, gold used sparingly, real tables, small headings and no decoration.

## 1. Design tokens (Tailwind 4 `@theme` in `resources/css/app.css`)

| Token | Value | Use |
|---|---|---|
| `brand-950` | `#032B21` | Sidebar active background |
| `brand-900` | `#053D2E` | Sidebar background |
| `brand-700` | `#0E5E47` | **Primary**: buttons, links, focus fills |
| `brand-600` | `#137556` | Primary hover |
| `brand-100` | `#DCEFE6` | Selected chips, positive badge background |
| `brand-50` | `#EEF7F2` | Selected table row, subtle fills |
| `gold-500` | `#B8954A` | **Accent**: active nav indicator, focus ring, key figures |
| `gold-600` | `#9C7A2E` | Gold text on light backgrounds (AA contrast) |
| `gold-100` | `#F4ECD8` | Pending badge background, highlights |
| `canvas` | `#F5F4EF` | App background (light neutral) |
| `surface` | `#FFFFFF` | Cards, tables, forms |
| `surface-warm` | `#FBF9F4` | Warm off-white panels, table headers, sidebar text |
| `ink` | `#1E2326` | Body text (charcoal) |
| `ink-muted` | `#5B6368` | Secondary text, labels |
| `line` | `#E3E1DA` | Borders, dividers |
| `danger` | `#B42318` on `#FDECEA` | Errors, rejected, absent |
| `warning` | `#B4690E` on `#FCF3E3` | Pending, late, documents required |
| `info` | `#2C5282` on `#EAF1FB` | Neutral information, leave |

Only these colours exist. Status colours appear only inside badges and alerts. There are no gradients and no shadows heavier than `0 1px 2px rgb(0 0 0 / .05)`. Radius is 8px for cards and 6px for inputs and buttons.

**Typography**

| Element | Size and weight |
|---|---|
| Base (tables, forms) | 14px / 20px |
| Page title | 20px semibold. No oversized headings anywhere |
| Section title | 15px semibold |
| Stat value | 24px semibold, tabular numbers |
| Money and numbers | `font-variant-numeric: tabular-nums`, right-aligned in tables |
| Kannada / Malayalam UI | +1px font size and line-height 1.7, because these glyphs stack taller (applied via `html[lang=kn]`, `html[lang=ml]`) |

The font stack is `Inter, "Noto Sans Kannada", "Noto Sans Malayalam", system-ui, sans-serif`. Fonts are self-hosted as woff2 with `unicode-range`, so a Kannada font downloads only when Kannada text is on the page (doc 06).

## 2. Layout

```
┌──────────────┬───────────────────────────────────────────────────────────┐
│  ◆ Masjid    │  Residents › Ahmed K.        [⌘K Search]  EN ▾  🔔  (AK)▾ │
│              ├───────────────────────────────────────────────────────────┤
│  JAMAAT      │  Page title                         [Secondary] [Primary] │
│  ▸ Dashboard │  ┌─ filter bar: search · chips · date range · export ─┐   │
│  ▸ Households│  │                                                     │   │
│  ▸ Residents │  │  table / form / dashboard grid                      │   │
│  ▸ Accounts  │  │                                                     │   │
│  …           │  └─────────────────────────────────────────────────────┘   │
│  MADRASA     │  pagination · "Showing 1–25 of 412"                       │
│  ▸ Dashboard │                                                           │
│  …           │                                                           │
│  ADMIN       │                                                           │
│  ▸ Users     │                                                           │
│  ▸ Settings  │                                                           │
└──────────────┴───────────────────────────────────────────────────────────┘
```

| Breakpoint | Sidebar | Content |
|---|---|---|
| ≥ 1280px | 256px fixed; collapses to a 72px icon rail (remembered per browser) | Max width 1440px, 24px gutters |
| 768–1279px | Icon rail; expands as an overlay | 24px gutters |
| < 768px | Hidden; top bar with menu button opens an off-canvas drawer | 16px gutters, no horizontal page scroll; key lists switch to stacked cards; wide reports scroll inside their own container |

- **Sidebar** is deep emerald with off-white text. Group labels **JAMAAT**, **MADRASA** and **ADMINISTRATION** are small gold caps. The active item has a 3px gold left bar and a `brand-950` background.
- Items come from `NavigationRegistry`, and each item names the permission its route needs. A teacher therefore sees only: My Dashboard, My Classes, Students, Attendance, Examinations, Results, Reports.
- **Header** shows breadcrumbs, a global search (Ctrl/⌘K, permission-aware: households, residents and students for admins; own students for teachers), the language switcher (`English · ಕನ್ನಡ · മലയാളം`), notifications and the user menu.

## 3. Blade component library

Anonymous components live in `resources/views/components`. Each component takes translated strings from the caller and contains no English of its own.

| Group | Components |
|---|---|
| Layout | `layouts.app`, `layouts.guest`, `layouts.print` (A4, no navigation), `layouts.pdf` (mPDF-safe CSS) |
| Navigation | `nav.sidebar`, `nav.group`, `nav.item`, `nav.mobile-drawer`, `nav.breadcrumbs`, `nav.language-switcher`, `nav.user-menu`, `nav.notifications-bell` |
| Page | `ui.page-header` (title, subtitle, actions), `ui.section`, `ui.card`, `ui.tabs`, `ui.description-list` (label/value pairs for profiles) |
| Data | `ui.table`, `ui.th` (sortable), `ui.td`, `ui.table-actions` (row menu), `ui.pagination`, `ui.filter-bar`, `ui.filter-chip`, `ui.empty-state`, `ui.skeleton-rows`, `ui.badge` (status → colour map), `ui.money`, `ui.date` (Gregorian, optional Hijri), `ui.avatar` (photo or initials) |
| Forms | `form.field` (label, hint, error), `form.input`, `form.select`, `form.searchable-select` (resident/household picker), `form.textarea`, `form.checkbox`, `form.radio-group`, `form.date`, `form.money`, `form.file-upload` (drag and drop, progress, type and size hints), `form.photo-upload` (preview, crop to square), `form.error-summary` |
| Feedback | `ui.button` (primary, secondary, ghost, danger; loading state), `ui.modal`, `ui.slide-over`, `ui.confirm` (typed confirmation for archive, reverse, publish), `ui.alert`, `ui.toast-stack` |
| Dashboard | `ui.stat` (label, value, delta, link), `chart.line`, `chart.bar`, `chart.donut` (one Alpine + Chart.js wrapper; colours from tokens), `ui.activity-feed` |
| Domain | `attendance.status-toggle` (P / A / L / Lt), `marks.cell`, `accounting.balance-strip` (balance per fund), `workflow.timeline` (from `approval_records`), `documents.list` (preview and verify) |

**Shared Livewire base:** `DataTable` provides search with a 400ms debounce, sorting, filters and pagination (25 per page), and keeps them in the URL query string so links and the browser back button work. Lists extend it instead of re-implementing those features.

## 4. Key screens

| Screen | Notes |
|---|---|
| Login | Centred card on `canvas`, organisation name and logo, language switcher at the top. No "register" link |
| Jamaat dashboard | Row of 6 stat tiles (households, residents, male/female, new registrations, pending applications, pending approvals); balance strip by fund; monthly income vs expense chart (12 months) with a yearly toggle; recent transactions; recent registrations; upcoming events; quick actions (Record income, Register resident, New marriage application). Date filter for the whole page. All figures are live queries, cached 5 minutes and cleared when a transaction posts |
| Household profile | Header card (code, head, address, mobile, status); tabs for Members, Contributions & dues, Marriages, Welfare, Documents, Activity |
| Resident profile | Photo, key facts, family links, history timeline, documents, linked student or teacher record |
| Accounts | Balance by account × fund matrix; transaction list with status badges; income/expense forms in a single column (category → fund preselected → amount → method → payer picker → attachment); approval queue |
| Marriage | Five-step form (Groom, Bride, Nikah details, Witnesses, Documents); detail page with workflow actions, document verification and a timeline |
| Teacher dashboard | "Today": my divisions with attendance status (marked / not marked) and a one-tap "Take attendance"; pending marks entry with % complete; announcements |
| **Attendance sheet** | Mobile-first: student rows with large P/A/L/Lt toggles, "Mark all present" and then tap the exceptions; sticky bottom bar with counts and Save; warns before leaving with unsaved changes |
| **Marks entry** | Spreadsheet-style grid; Enter and arrow keys move between cells; a cell turns red the moment a value exceeds the maximum or is negative; drafts autosave on blur; "Submit" locks the section for the teacher; totals and grade shown per row |
| Results | Class mark sheet with ranks; remarks edited inline; Publish (password confirmation and typed confirmation); per-student report-card buttons in EN / ಕನ್ನಡ / മലയാളം |
| Settings | Tabs: organisation (names in 3 languages, logo, address), language defaults, accounting (FY start, self-approval, receipt prefix), Madrasa (edit window, sessions per day, pass rule), documents (letterhead, signatures), security (2FA for admins, session timeout) |

## 5. States and feedback

- **Loading:** skeleton rows on first load; `wire:loading` spinners on buttons; inputs disabled during submit to prevent double posts; dashboard widgets load lazily (`#[Lazy]`).
- **Empty:** an icon, one sentence and the primary action (for example "No households yet — Register household").
- **Errors:** inline field messages plus a summary at the top of long forms; toasts for action failures; translated 403, 404, 419 (session expired) and 500 pages with a way back.
- **Confirmation:** a modal for every destructive or important action. Archive, reverse, publish and close-year actions also ask the user to type the record code.
- **Success:** a toast plus an updated record in place, with no full reload.

## 6. Accessibility and print

- WCAG AA contrast for all text and token pairs; visible 2px gold focus ring; every input has a label; `aria-live` toasts; the full app works with the keyboard, including the marks grid.
- Print stylesheet: hides navigation, uses A4 margins, and repeats table headers across pages. Registers and receipts print directly from the browser as well as via PDF.
