# VisaDeskPro Autofill (browser extension)

Sends the visa / application details you are looking at on **your own, already logged-in** Enjaz tab
to VisaDeskPro → ERP → **MOFA Application**, including the candidate photo.

* It never logs in to Enjaz and never touches OTP or CAPTCHA — you do that yourself.
* It only reads a page when you press **Send to VisaDeskPro** (or **Fetch from Enjaz** in the app).
* It talks only to your VisaDeskPro site (token issued by the **Connect** button) and the Enjaz tab.

## Install (no Chrome Web Store needed)
1. In VisaDeskPro open **ERP → MOFA Application → Download extension (ZIP)** and extract it.
2. Chrome/Edge: `chrome://extensions` → turn on **Developer mode** → **Load unpacked** → pick the extracted folder.
3. Back in VisaDeskPro press **Connect** once.

> Always use the ZIP from the app: it writes your site's address into `manifest.json`
> (`__APP_MATCH__`). Loading this raw folder will not work.

## Notes
* Enjaz page selectors are label-based (English + Arabic) in `content-enjaz.js` → `LABELS`.
  If Enjaz changes a label, add it there.
* "Fetch from Enjaz" (search from the app) is experimental until tuned on the real search page.
