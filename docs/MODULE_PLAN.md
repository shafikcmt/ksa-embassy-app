# Module gap plan (vs. a comparable product, reviewed 2026-12-23)

Status: **proposal only — nothing approved or built.**

Basis: the product's public pages, style sheet and public browser-extension comments. No login,
so logged-in screens are inferred and must be confirmed with screenshots before building.
Build our own code and design; do not copy theirs.

| # | Module | What we have now | Needed first |
|---|---|---|---|
| 1 | Passenger List board (status per passenger, progress) | Dashboard passenger search; data spread across ERP modules | — |
| 2 | Super Admin notice publishing | `Notice` model and agency display; no admin screen | — |
| 3 | Professions EN/AR + Takamul-needed page | Profession dictionary inside the HR form; no Takamul | Takamul profession list |
| 4 | New Passenger File in 3 steps (Passport, Visa, Agent) | HR form with ERP auto-fill | Owner approval (changes a recorded layout decision) |
| 5 | Manpower documents: Agreement, Agency Undertaking, Put Up List, Demand Letter per visa, signature, attested upload | BMET entries; HR employment contract | Sample PDF of each document |
| 6 | PCC (police clearance) and Apostille check | PCC data fields only | Sample links / IDs |
| 7 | Wafid slip + medical status PDF | Server-side medical lookup on HR form (best effort) | Sample result pages |
| 8 | Enjaz visa search (Visa No + Sponsor ID), visa copy save | Paste parser; extension for MOFA Application | Enjaz sample page (already open item) |
| 9 | RAIMS (OEP) form filling | Nothing | RAIMS account and page samples |
| 10 | Register by RL number, password reset by RL number | Standard register / reset | Source of RL → agency data |
| 11 | Payment page (plans, QR), company-to-admin messages | License page, subscriptions | Payment details |

6–9 belong in the existing `browser-extension/` (no second extension). The person types any
CAPTCHA; nothing is submitted or saved on government sites automatically.

Design (later, separate task): login/landing animations, welcome screen, search shimmer, dark mode.

## Revision 2026-12-23 (screenshots, sample PDFs, second product) — proposal, not approved

Unconfirmed: an admin notice on the first product (dated 2026-12-22) says the embassy now accepts
only the original passport, the MOFA copy with the visa barcode, and police clearance (plus the
driving licence for drivers). The owner must confirm this from an official source.

Proposed order:
1. (header done on branch 2026-12-23) MOFA copy print: add visa-number barcode and Visa Date (Hijri) to the header
   (`prints/mofa-application.blade.php`; `visa_date` is not stored yet). Embassy print set =
   MOFA copy + PCC (+ licence). Keep the existing letters.
2. Passenger List board: status filters, days left on medical/slip, profession match.
3. Existing extension: capture the Enjaz visa page, merge it with the officially downloaded e-visa,
   highlight the passenger's rows ("Manpower PDF"); fetch the official Wafid PDF; PCC check.
   Needs saved HTML of the real Enjaz pages.
4. Takamul profession list.
5. Admin notices; bKash TrxID submit with admin approval.
6. Manpower documents and RAIMS filling.

Rule: government-issued documents (e-visa, medical report, PCC, visa copy) are only stored and
merged as downloaded from the official site. Never draw or generate them from typed data.

## Requested 2026-12-23

- **Registration by RL number (feasible, not built).** The public BAIRA page
  `https://www.baira.org.bd/dir/agency-information/{RL}` gives agency name, contact person, address,
  mobile and e-mail. RL numbers are public, so a new account should wait for super-admin approval.
  Today `RegisteredUserController` creates a user with no agency. Needs owner decisions: approval,
  trial plan.
- **UI redesign, last step:** modern screens with animation (flying / circling plane).
- Owner mentioned "mobile application" style forms; meaning to be confirmed.
