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
