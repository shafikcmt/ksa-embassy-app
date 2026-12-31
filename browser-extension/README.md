# VisaDeskPro Autofill (browser extension)

Sends the visa / application details you are looking at on **your own, already logged-in** Enjaz tab
to VisaDeskPro → ERP → **MOFA Application**, including the candidate photo.

* It never logs in to Enjaz and never touches OTP or CAPTCHA — you do that yourself.
* It only reads a page when you press **Send to VisaDeskPro** (or **Fetch from Enjaz** in the app).
* It talks only to your VisaDeskPro site (token issued by the **Connect** button) and the Enjaz tab.

## Install (no Chrome Web Store needed)
1. In VisaDeskPro open **Help & Tutorials → Browser extension install**, download the ZIP and extract it.
2. Chrome/Edge: `chrome://extensions` → turn on **Developer mode** → **Load unpacked** → pick the extracted folder.
3. Back in VisaDeskPro reload the page; it connects by itself.

> Always use the ZIP from the app: it writes your site's address into `manifest.json`
> (`__APP_MATCH__`). Loading this raw folder will not work.

## Notes
* Enjaz page selectors are label-based (English + Arabic) in `content-enjaz.js` → `LABELS`.
  If Enjaz changes a label, add it there.
* "Fetch from Enjaz" (search from the app) is experimental until tuned on the real search page.

## ERP → Manpower ("Visa Enjaz")
Opens the official e-visa query and visa-information pages in a background tab, shows the picture code
inside VisaDeskPro for the agent to type, prints each result to PDF (`debugger` permission) with the
numbers highlighted, and hands both to VisaDeskPro. Page labels are in `content-manpower.js`.
If a page cannot be filled, it is brought to the front for the agent to finish.
