# VisaDeskPro — Project History & Handover

Last updated: **2026-12-23** · State described: `master` at **`f483799`**

Purpose: a new session (or a new Claude account) reads this first, then continues without
rebuilding anything that already exists.

**How this was built:** full git history (304 commits) plus the latest turn reports of five
earlier Claude Code cloud sessions. The full chats were *not* read line by line, and work done
locally (VS Code / CLI) is known only through its commits. When this file and the code
disagree, the code wins — then fix this file.

---

## 1. What already exists (do not rebuild)

| Area | Where to look |
|---|---|
| Landing page, SEO, hero slider, sitemap | `resources/views/landing*`, `routes/web.php` |
| Login / register / logout | `routes/auth.php`, `app/Http/Controllers/Auth` |
| Super Admin: agencies, plans, subscriptions, multi-currency billing, website & marketing settings | `routes/super-admin.php`, `app/Http/Controllers/SuperAdmin` |
| Agency: dashboard, settings, staff, license page, agents, subscription | `routes/agency.php`, `app/Http/Controllers/Agency` |
| HR / Candidates: form, list, profile, quick view | `resources/views/agency/hr/`, `HrProfileController` |
| HR prints: application, forwarding letter, agreement, checklist, full file, contract | `resources/views/prints/hr/` |
| Embassy List: create, smart search, reorder, soft delete, print | `EmbassyListController`, `prints/embassy-list.blade.php` |
| Attendance: employees, shifts, holidays, leave, records, reports | `AttendanceController`, `app/Services/Attendance*` |
| Smart Notes | `SmartNoteController` |
| ERP: Medical, MOFA entry, Visa Stamping ("Visa Details"), BMET, Delivery, Double MOFA, **MOFA Application** | `routes/erp.php`, `app/Http/Controllers/Erp` |
| ERP accounts: Invoices, Payment Vouchers, Expenses + expense heads, Agent Khata, Due List, Profit/Loss, Reports, Dashboard | same |
| CSV import/export, list print, month / agent filters, live AJAX filters | ERP controllers, `Erp/Concerns` |
| Passport auto-fill across modules | `ErpPassportDataService`, `PassportRecordFinder`, `HrErpLookupService`, `MofaSyncService` |
| Wafid medical lookup, Enjaz visa paste | `app/Services/ExternalLookup` |
| Browser extension (Enjaz → MOFA Application), v0.2.0 | `browser-extension/`, `routes/extension-api.php` |

Before adding any field, page, route, service or table, search for it
(`routes/`, `app/Models`, `database/migrations`, views). Older names still in code:
`manpower` = BMET, `stamping` / `visa-stamping` = Visa Details.

## 2. Timeline

| Period (2026) | Work |
|---|---|
| May 27 – Jun 30 | Initial SaaS (Phase 1–7), landing page, VisaDeskPro rebrand, cPanel deploy, HR form rebuild, license numbers, BDT pricing |
| Jul – Aug 16 | HR application PDF pages 1–4 and Visa List / Embassy List matched to references; Arabic transliteration |
| Aug 30 – Sep 05 | Attendance, staff, Smart Notes, License; ERP phases E0–E7; new navigation |
| Sep 11 – 27 | ERP print previews, Medical module, Agent Khata, Invoices, Payment Vouchers, GitHub Actions deploy |
| Sep 29 – 30 | ERP entry workflows, shared passport auto-fill, HR ERP lookup, contract page, consistent ERP UI |
| Oct 04 – 15 | MOFA pipeline sync, soft-delete invoices, AJAX filters, expense heads, home page, BMET rework, blank-field auto-fill |
| Oct 21 – 26 | 2-per-A4 voucher/invoice print, month filters, Expense USD, HR auto-lookup, HR/Embassy print fixes |
| Nov 10 – 20 | HR form redesign, DD-MM-YYYY display, profession translation, super-admin settings and billing, logout fix, landing copy |
| Dec 21 | MOFA Application tab, 3-page PDF, browser extension |

Detail for any item: `git log --oneline -- <path>` and `git show <commit>`.

## 3. Decisions the owner already made (do not undo without asking)

- **HR ERP auto-fill:** three boxes on top (Passport No, Visa No / Serial, MOFA No), no
  search/apply buttons, no result list or status text under them. Fill empty fields only,
  never overwrite typed values. A picker appears only when several people match.
- **Sponsor ID** auto-fill from ERP comes only from BMET's ID Number, never from the MOFA ID Number.
- **Passport number is the first field** in every HR / ERP form.
- **HR defaults:** Sex = Male, Marital Status = Married, Religion = Muslim.
- **Profession EN⇄AR:** auto-translate is ON. Saved agency pairs first, then the built-in list;
  an unknown word leaves the other box blank (no phonetic transliteration).
- **Dates** are shown as DD-MM-YYYY without changing stored data. An app-wide flatpickr partial
  broke ERP date fields and was reverted (`0e31d75`) — do not reintroduce it that way.
- **Arabic font on screens:** Sakkal Majalla / Traditional Arabic with Amiri fallback. Print
  templates keep the reference fonts.
- **Prints:** no logos on HR / Embassy prints; Print buttons open the browser print dialog;
  Arabic print pages are marked no-translate (Chrome auto-translate corrupted the Embassy List).
- **MOFA Application:** no manual photo upload (photo comes from Enjaz only); saving without a
  photo is allowed, PDF download/print stays blocked until the photo arrives. The extension
  never logs in and never bypasses OTP or CAPTCHA.
- **UI:** readable type, no tiny text, one standard for form controls.

**Added 2026-12-23 (owner):** new work must never lose or rewrite existing data (additive only).
A full UI redesign with animation (e.g. a flying plane) comes last, after the features; the
medtesthub.com home page may be used as inspiration, not copied.

**Added 2026-12-23 (owner):** keep sign-up open and instant for now so customers come in.
Later: a support-ticket system, then stricter approval. Automatic bKash verification waits for a
merchant account.
- **MOFA Application (2026-12-24):** keep the whole ERP → MOFA Application tab for now, although the
  HR record prints the same form. The owner has NOT confirmed removing it. Plan for later, only when
  the owner says one side is not needed: keep a single Edit (this application's edit) and drop the
  other; ask which button goes before changing it.

## 4. Open items (as of 2026-12-22)

| # | Item | Status |
|---|---|---|
| 1 | Real Enjaz portal selectors (search form, photo) | **Never verified.** Needs a sample Enjaz page (HTML + screenshot, names/numbers blurred) from the owner |
| 2 | Live preview under the MOFA Application form | Not checked in a browser; check after deploy |
| 3 | Extension v0.2.0 | Done 2026-12-31: the ZIP and the steps are in the shared install guide and on `/help` |
| 4 | Extension auto-run | Offered: run only when the Enjaz tab is inactive, or only on button press. No decision recorded |
| 5 | Visa-No lookup can fill another worker's personal data | Happens when Passport is empty and the ERP has one person on that visa. Offered to disable person fields for visa lookups; no decision recorded |
| 6 | `ProfileTest` | 5 failures reported by earlier sessions as pre-existing |
| 7 | Missing modules | Proposal in `docs/MODULE_PLAN.md`; waiting for the owner to choose |
| 8 | ERP auto update through the extension | **Planned, on hold** (owner, 2026-12-31: "keep it in the plan, not now"). Do not start until the owner asks. Plan below |

**Plan: ERP auto update through the extension (on hold)**

- Today: MOFA Entry already copies name, passport and visa no to Stamping / BMET / Delivery (`MofaSyncService`). Issued visa no,
  issue / expiry date and status are typed by hand. The Visa Enjaz fetch only keeps the PDF, photo and application date.
- Step 1, Stamping: the same Visa Enjaz fetch also fills the Stamping row (issued visa no, dates, status Stamped).
- Step 2: an "Update from portal" button that goes through passengers with stamping pending; the agent types each captcha.
- Step 3: MOFA Entry from the Enjaz page, Medical from Wafid, BMET from its own site. None of these pages has been checked yet.
- Delivery is not on any site: a one-click button only.
- Rules: passport must match; fill empty fields only, show a differing value instead of overwriting; status only moves forward;
  mark automatic updates "Auto"; captcha / OTP are never bypassed.
- Needed from the owner first: an issued e-visa PDF, the Enjaz application list after login, and the BMET clearance page (names and
  numbers covered). If the Enjaz list shows the status, many passengers may update without a captcha (not verified).
- Needs a new extension version, so every computer updates it once.

No confirmation is recorded that the post-deploy checks of earlier sessions were done.

## 5. Deployment

- Push to `master` triggers `.github/workflows/` → self-hosted runner `ksa-deploy` →
  `/var/www/ksa-embassy-app/deploy-docker.sh`. **That script and the Docker setup live only on
  the server, not in this repo.** So: pushing `master` = live deploy. Ask the owner first.
- `.cpanel.yml` + `deploy.sh` are the cPanel path. **Danger:** `deploy.sh` runs
  `migrate:fresh` (drops all data) when `storage/app/live-installed.lock` is missing.
- Maintenance page for 502/503 exists (`acfa802`).

## 6. Branches

`master` is the source of truth. These have nothing unmerged: `claude/brave-planck-qfsveh`,
`claude/keen-lamport-8m0p1u`, `claude/modest-gates-99y1ms`, `claude/wonderful-volta-gyjm15`,
`claude/sweet-darwin-qhxpjk`, `erp-modules-update`.
`hr-erp-lookup-wip` (1 commit, `6da6463`) and `ajax-filter-wip` (1 WIP commit) look superseded
by later work on `master` — do not merge them without comparing first.

## 7. Outdated docs in this repo

- `README.md` says DomPDF; the project uses **mPDF** (`composer.json`).
- `README.md` says Feature tests need MySQL because one migration is MySQL-only; `b7d118b`
  later made that migration run on SQLite.

## 8. Moving to another Claude account

Old chats, Claude memory and connectors do not move; this repository is what carries over.

1. Sign in to the new account and connect the GitHub account that can access this repository.
2. Create a cloud environment (re-add any network hosts, variables or setup script you use).
3. Start a session on this repository. `CLAUDE.md` points Claude to this file.

The repository was **public** on 2026-12-22: never commit passwords, API keys, database dumps
or real candidate data.

## 9. Change log (add one entry per work session, newest first)

- 2026-12-31 — Planned only, no code: ERP auto update through the extension. On hold by the owner; plan is under the open items.
- 2026-12-31 — Extension install guide + tutorials (owner). One shared guide (`partials/extension-guide`, steps in
  `partials/extension-steps`, Bangla) replaces the separate pop-ups on Manpower and the MOFA print, and is also on the
  HR list and ERP → MOFA Application (strip only while the extension is missing or old; can be hidden 7 days). It waits
  4 s for the extension before saying "not installed" and needs one version (0.3.5) for all features, so one install per
  browser is enough. Do not add another install pop-up. New `tutorials` table: Super Admin → Tutorials adds video links
  and chooses where they show (`Tutorial::PLACEMENTS`; the extension guide is one of them). Agencies see all of them on
  `/help` (question mark in the top bar, account menu). The 30-day free month is unchanged and covers all of this (tested).
- 2026-12-31 — ERP → Passenger List tabs now show finished steps only (owner): All, Medical / MOFA / Stamping /
  BMET completed, MOFA pending, Delivered. Problem, Ready, Waiting, expiring, unfit, PCC and mismatch tabs removed;
  the Status column still shows Problem / Waiting / Ready per row.
- 2026-12-31 — MOFA Application printout (HR and ERP, screen and PDF): the Sponsor Name label and box stay,
  the value is always blank (owner). The name is still saved and shown in the forms; do not print it again.
- 2026-12-24 — Owner's request: ERP → Delivery lists only `delivered` files (page, totals, print, CSV).
  Pending/ready rows stay in the database; "Add Delivery" with their passport completes that row.
- 2026-12-24 — Delivery: icon-only action buttons (name in tooltip), 15 rows per page (browser-side, so
  search covers all rows), ERP sidebar w-60.
- 2026-12-24 — Delivery table: actions and names on one line; ERP sidebar narrowed (13.5rem) and content
  padding reduced on all ERP pages. Below 1500px the passport shows under the name.
- 2026-12-24 — Register form in two columns so it fits without scrolling at 100% zoom (desktop).
- 2026-12-24 — Login and Register pages animated like the home page (`auth/_motion.blade.php`; off with
  reduced motion). Also fixed the oversized logo and tick icons on their blue panel.
- 2026-12-24 — Payment Vouchers with an Enjaz Dollar (or "…dollar…") head ask for the dollar amount
  (new nullable `payment_vouchers.usd_amount`); paying the voucher copies it to the Expense, so the
  Dollar Purchased card and USD column on ERP → Expenses count it. Older vouchers: agency admin can add
  the amount on the voucher page.
- 2026-12-24 — Extension 0.3.6 auto capture (owner): opening an applicant's page on the official site
  saves photo and details by passport (`/ext-api/mofa-applications/capture`, fill-only, only passports
  already in HR). The HR list now connects the extension. Not yet seen on a real logged-in page.
- 2026-12-24 — MOFA Application preview (HR and ERP) has a "Fetch photo" button. Extension 0.3.5
  searches `visa.mofa.gov.sa/VisaPerson/GetApplicantData` (passport, nationality, visa type, embassy),
  the user types the captcha, photo and application date are saved (fill-only). The first version used
  the e-visa lookup by mistake and always failed. Owner confirmed on 2026-12-24 that the
  photo arrives for a real record.
- 2026-12-24 — Super Admin panel check (owner). Fixed: maintenance switch now closes agency pages (a
  migration resets it to off once, so an old tick cannot lock agencies out); a plan can be switched off;
  "Default plan" is preselected; the pending-payment filter works. Added: agency page shows usage and
  reported payments, agency list filters by plan state, payments have status tabs, menu shows waiting
  payments. All forms moved to `layouts/super-admin-app` (styles in `super-admin/_forms.blade.php`);
  the old `layouts/super-admin` is unused. Still not used anywhere: the "System Name" setting.
- 2026-12-24 — Home page, after the owner compared it with medtesthub.com: a fixed "sky" behind the
  whole page (`landing/_sky.blade.php`: routes, planes, soft lights; replaced the first try of
  flight bands between sections), Important links moved under the hero, a "custom software" section
  (owner's own offer; button opens WhatsApp, else the developer site). No blog, stock photos or
  invented numbers were added.
- 2026-12-24 — Home hero made lighter (owner: too much text, big paired buttons): short lead, one
  pill button, Login stays in the top bar, two fanned sample papers instead of the ERP screenshot.
  Migration updates the saved hero lead / button text only where still the old stock wording.
- 2026-12-24 — Home page document pictures: the old four-document set (the embassy no longer takes
  that format, per the owner) replaced by the current MOFA application, agreement and embassy list,
  rendered from the real PDFs with sample data; stretched images fixed; screen shots retaken.
  A full-width Manpower card was added with an illustration of the visa file (no official marks,
  marked SAMPLE; never put an imitation e-visa on the site). Agreement picture = current `hr.contract`.
- 2026-12-24 — Owner asked for the new-style papers only: home page shows the MOFA application and
  the two visa-file pages (layout previews from the owner's reference with every value painted over
  and marked SAMPLE; never publish an unredacted one). Agreement and embassy-list pictures removed
  from the home page. Picture URLs carry `?v=` so a replaced picture is not served from cache.
- 2026-12-24 — Extension 0.3.4: the Visa Enjaz fetch also saves the applicant's photo and
  application date to the MOFA Application record (fill-only). The owner has no Enjaz account, so
  the logged-in photo sync never ran for them. Arabic name is still not collected.
- 2026-12-24 — First issued-visa file compared with the owner's reference. Extension 0.3.3 switches the
  site to English before searching (the reference was taken that way), prints the visa information at
  full size again, and highlights like the reference: visa no, name, passport, ref no, occupation on
  the card; the passenger's line in the issued list.
- 2026-12-24 — Visa Enjaz file: the server drops pages with no text when joining (the blank first
  sheet). Extension 0.3.2 stops browser auto-translate from rewriting the official page. The e-visa
  card only exists once the visa is issued; before that the lookup returns the application form.
- 2026-12-24 — Menu: Manpower is a top tab (HR or ERP access, no longer in the ERP sidebar),
  Attendance moved into the ERP sidebar (top tab only for staff without ERP), License moved to the
  account menu. Extension download/token/API also open to HR staff. Owner's rule: everyday work must
  stay reachable from the top tabs for people who do not use ERP.
- 2026-12-24 — First real Visa Enjaz file (owner test) had a blank first page, no highlights and
  the visa information split over two pages. Extension 0.3.1: highlights use !important (the site's
  print CSS wipes backgrounds), page-break avoidance is lifted, visa information prints at 70%,
  and the popup warns when the e-visa query returned the application form (visa not issued).
  The two picture codes are the site's own check, one per page; they stay.
- 2026-12-24 — Extension ZIP now has its files at the root: the extra inner folder made Windows
  "Extract All" users pick a folder without `manifest.json` ("Failed to load extension").
- 2026-12-24 — Signed-in UI polish (owner: attractive, friendly, simple animation that never gets
  in the way of office work): one shared layer `public/css/ui.css` + `public/js/ui.js` (partial
  `partials/ui-polish`, `body.ui`) on the agency, ERP and super-admin layouts. Screen only, so
  print formats are untouched; no build step; "reduce motion" respected. Also stops the account
  name being cut off at laptop widths. Put shared look changes here, not per page.
- 2026-12-23 — Manpower "Visa Enjaz" is automated through our own extension (v0.3.0, new
  `debugger` permission): opens the public e-visa query (Application No + Passport) and visa
  information (Visa No + Sponsor ID) pages, the agent types each picture code inside VisaDeskPro,
  Chrome prints both pages to PDF with the numbers highlighted, the server joins them and keeps one
  file per passenger (`storage/app/private/manpower/{agency}/{hr}.pdf`; owner-approved change from
  "files not stored", which still holds for the manual upload fallback). Install/update steps show
  in a popup only when needed. Edit is a small popup (Second/First Party, saved to HR).
  Form filling and the picture code were checked on the real visa.mofa.gov.sa pages (nothing
  submitted); **the result pages, highlighting and printing are only tested on local stand-ins**.
  Field ids are in `browser-extension/content-manpower.js`. Installed extensions do not auto-update. The reference's
  extension works only with their site. ERP "MOFA Application" tab is kept: it is the only place to
  upload a photo by hand, review Enjaz drafts, or make a form for someone not in HR.
- 2026-12-23 — Agency HR "Document Centre" page (`/hr/{hr}/documents`) removed on the owner's
  request (fewest steps: enter, save, print from the list). Old link redirects to the HR list;
  Back on the MOFA print goes to the list; profile and quick view have one Print button (4-page
  file). Do not add a document showcase page again. Super-admin documents page unchanged.
- 2026-12-23 — ERP menu "Manpower PDF" is now "Manpower" (owner: separate tab from BMET Clearance
  for now; maybe merge later after client confirmation). Lists all HR passengers: Visa Enjaz (join
  upload form) and Print = the existing Employment Contract (`hr.contract`, not a second copy).
  Owner asked to move the Contract button from the HR list to here; route unchanged, salary now
  comes from HR when set. The HR embassy "Employment Agreement" (4-page file) is untouched.
  Open: automatic e-visa/Enjaz fetch by extension needs saved pages from the owner.
- 2026-12-24 — ERP list date filters use **each document's own date** again (the client did not want
  the 2026-12-23 entry-date filtering: a month search showed rows of every month). `App\Support\
  DateFilter`: MOFA → `mofa_date`, Medical → `medical_issue_date`, BMET → `completed_date` (EC date),
  Visa Stamping → `issued_date` (was `stamp_date`, which the form no longer asks for), Delivery →
  `delivery_date`, Double MOFA → `mofa_date`. Rows without that date are left out of a filtered list.
  Keep filter bars minimal (no "Date by" input). Money documents unchanged.
  Same day, owner asked: the Visa Stamping "Or a date range" block (date type + From / To) is
  removed; Month is its only date filter.
- 2026-12-23 — MOFA print rebuilt to match the owner's reference exactly: every word, box, rule
  and barcode at measured positions (`MofaPrintText` + `MofaPrintLayout`), drawn as SVG on screen
  and straight onto the PDF (`MofaPrintPdf`). `MofaDeclaration` was folded into `MofaPrintText`.
  Do not re-wrap or restyle it. HR list first document icon now opens page 1 of this form (the
  old embassy application page stays in the 4-page file). The extension's pending list now creates
  drafts (`source=hr`) for HR records without one, so photos/data arrive from Enjaz; a record with
  photo + application no + visa no becomes `ready`. Not yet tested against live Enjaz.
- 2026-12-23 — HR list / documents: violet document icon opens the 3-page MOFA Application of
  that HR record (`HrMofaApplicationService`, same print view as ERP → MOFA Application). The
  4-document file is unchanged. A saved MOFA Application for the passport is used when present
  (it has the Enjaz photo); otherwise HR data, nothing saved. Here print/PDF is allowed without a
  photo (owner request); the ERP module still needs one. Downloads count toward the PDF limit.
  Deployed to `master` on the owner's instruction.
- 2026-12-23 — Home page redesign (owner request: less clutter, feature cards, pictures, desktop
  first). The 4-slide hero and GSAP reveals were replaced by one hero with a flight line, a
  passenger-stage strip, feature cards and document previews. Pictures are screenshots with sample
  data in `public/images/landing/` (retake them when those screens change). Admin "Website &
  Marketing" text and trust numbers still apply; `public/images/hero/` photos are no longer used.
  Register "Find" now says at once when an RL number is already registered.
  Deployed to `master` on the owner's instruction.
- 2026-12-23 — Self-registration: RL number "Find" reads BAIRA's public directory
  (`BairaAgencyLookupService`); the account works at once with a 30-day full "Free Month" plan
  (hidden plan `free-month`). No approval at sign-up (owner decision). Renewal: agency admin sends
  bKash / Nagad / bank TrxID (`/subscription/payments`, table `subscription_payments`), Super
  Admin verifies on Payments, approval adds the period after the current one. Automatic bKash
  verification is wanted later and needs the owner's merchant account; a gateway should call
  `SubscriptionPaymentService::approve()`. Also fixed a redirect loop on `/suspended`.
  Deployed to `master` on the owner's instruction.
- 2026-12-23 — ERP → Manpower PDF (`/erp/visa-merge`): joins an uploaded e-visa PDF and Enjaz visa
  page PDF, highlights passport / visa / sponsor ID / RL, drops blank pages, stores nothing.
  Text boxes are found in the browser (`public/vendor/pdfjs`, 3.11.174, `isEvalSupported:false`).
  Tried with the owner's sample Enjaz page; not with a live e-visa download. Deployed to `master`.
- 2026-12-23 — ERP → Passenger List (`/erp/passengers`): read-only board, one row per passport,
  joined from existing modules (`PassengerBoardService`; no new table). On
  `master` (deployed on the owner's instruction). Statuses: Delivered; Problem (medical
  unfit/expired, MOFA expired before stamping, visa expired/rejected); Ready (BMET cleared);
  otherwise Waiting. "Soon" = 30 days.
- 2026-12-23 — MOFA Application print: visa-number barcode and Hijri `visa_date` in the header
  (new nullable column, migration `2026_12_23_000001`), filled from HR or the extension (v0.2.1).
  Pushed to `master` on the owner's instruction (deploys live). Not tried on the real Enjaz site.
  Same 8 tests fail with and without this change. The owner rejected passport-scan upload auto-fill:
  do not propose it. The "MOFA + PCC" print set is not built (no PCC file is stored yet).
- 2026-12-23 — Module gap analysis, proposal in `docs/MODULE_PLAN.md`. No code changes.
- 2026-12-22 — Handover written: this file and the "Start here" section in `CLAUDE.md`.
