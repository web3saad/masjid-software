# 06 — Multilingual Architecture (English · Kannada · Malayalam)

## 1. What gets translated, and how

| Content | Mechanism |
|---|---|
| UI text (navigation, buttons, labels, tables, messages, emails, PDFs) | Laravel translation files in `lang/{en,kn,ml}/*.php`, called with `__('module.key')`. **No literal English in Blade, PHP or JS** |
| Validation messages and field names | `lang/{locale}/validation.php`, including `attributes`, so errors read "ಜನ್ಮ ದಿನಾಂಕ is required", not "date_of_birth is required" |
| Enum labels (statuses, types, methods) | `lang/{locale}/enums.php`; every enum has `label()` → `__("enums.resident_status.{$this->value}")` |
| Lookup data that admins create (areas, funds, categories, classes, subjects, grade labels, organisation name) | JSON columns via `spatie/laravel-translatable`. Forms show three inputs (EN required, KN/ML optional); display falls back to EN |
| People's names | `full_name` (as entered) plus optional `full_name_local` (Kannada or Malayalam script). Documents in kn/ml use the local name when present (← to confirm) |
| Free text (notes, descriptions, event titles) | Stored as typed, in any language; not translated |
| Numbers | Western digits in every locale, with Indian grouping (₹1,00,000.00) |
| Dates | Carbon `translatedFormat()` (Carbon includes kn and ml month and day names); optional Hijri date via PHP `intl` (`islamic-umalqura`) with a ±days adjustment setting for local moon sighting (← to confirm) |

## 2. File organisation and key naming

```
lang/
  en/  common.php  nav.php  auth.php  validation.php  passwords.php  pagination.php  enums.php
       dashboard.php  households.php  residents.php  accounting.php  marriage.php  welfare.php
       registry.php  events.php  madrasa.php  students.php  teachers.php  attendance.php
       exams.php  users.php  settings.php  reports.php  pdf.php
  kn/  (same files, same keys)
  ml/  (same files, same keys)
```

Keys follow `file.section.item`:

```php
// lang/en/residents.php
return [
    'title'   => 'Residents',
    'fields'  => ['full_name' => 'Full name', 'date_of_birth' => 'Date of birth', /* … */],
    'actions' => ['register' => 'Register resident', 'transfer' => 'Transfer to another household'],
    'messages'=> ['registered' => ':name has been registered.', 'duplicate_warning' => 'A similar person already exists.'],
    'filters' => ['age_range' => 'Age range'],
];
```

Plurals use `trans_choice()`. Kannada and Malayalam use the same one/other plural split as English.

## 3. Choosing and remembering the language

1. Every user has `users.locale` (default from settings). The header switcher sends `POST /locale`, which saves the choice and **redirects back to the same URL**, including query string, filters and pagination. Unsaved form input triggers the "unsaved changes" warning first.
2. Guests on the login page have their choice stored in the session, and it is copied to the account at first login.
3. The `SetLocale` middleware sits in the `web` group. Livewire's update requests also pass through `web`, so every Livewire round-trip renders in the right language.
4. `<html lang="kn">` is set from the locale, which also switches the line-height and size rules in doc 05.

## 4. Documents, PDFs and background jobs

- The **document language can differ from the UI language**. An admin using English can download a Malayalam report card. Every PDF and export takes an explicit `locale` (`?locale=ml`, defaulting to the user's locale).
- Queued jobs do not inherit the request's language. Every job that renders text carries a `locale` property and renders inside `Localizable::withLocale($this->locale, …)`. A test asserts this for each job.
- **PDF fonts (mPDF):** `NotoSansKannada`, `NotoSansMalayalam`, `Inter` and `NotoNaskhArabic` (for Bismillah or Arabic headers on certificates) are registered as TTF with `useOTL => 0xFF` (complex-script shaping) and `autoScriptToLang` + `autoLangToFont` enabled, so mixed-script lines pick the right font per glyph run.
- **Rendering spike in Phase 1:** a test PDF with conjunct-heavy Kannada and Malayalam text, chillu letters and the Arabic header, compared against browser rendering and checked by a native reader. If mPDF fails, switch to the Chromium renderer (doc 01 §5).
- **Amount in words** on receipts: English always ("Rupees One Lakh Five Thousand only"). Kannada/Malayalam wording is generated with ICU's spell-out rules only if Phase 3 testing shows they are correct; otherwise receipts print the English words with the figure.
- **Excel exports** write UTF-8 text with translated headers. Excel on Windows displays Kannada and Malayalam with built-in fonts (Nirmala UI), so nothing needs installing.

## 5. Text input, search and storage

- All tables use `utf8mb4`.
- Input is normalised to Unicode **NFC** on save. For Malayalam, old-style chillu sequences (consonant + virama + ZWJ) are mapped to the atomic chillu characters (U+0D7A–U+0D7F). The same name typed on different keyboards then matches in search and duplicate detection (`residents.name_normalized`).
- Searches match both `full_name` and `full_name_local`.

## 6. Translation workflow and quality

1. English is the source. Developers add keys to `lang/en` only.
2. `php artisan lang:check` (custom command, also a test) lists keys that are missing in `kn`/`ml` and fails the build.
3. **Draft translations for kn and ml are prepared by the developer but must be reviewed by a native speaker**, especially religious and legal terms (Nikah, Mahr, Wali, Zakat, Sadaqah, Mahallu, Khazi). Many communities prefer specific spellings for these terms. A review checklist is generated from `lang/en` per phase.
4. Until a key is reviewed, the fallback locale `en` is shown instead of an untranslated key, so nothing ever displays as `residents.fields.x`.

## 7. Fonts on the web

- `Inter`, `Noto Sans Kannada` and `Noto Sans Malayalam` are self-hosted in `public/fonts` (woff2), with no Google Fonts call at runtime (privacy and speed).
- Each `@font-face` uses `unicode-range` (Kannada U+0C80–0CFF, Malayalam U+0D00–0D7F), so a script's font downloads only when that script appears on the page.
- `font-display: swap`, with the regular and semibold weights preloaded for the active locale only.
