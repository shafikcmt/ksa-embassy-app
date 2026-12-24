// Runs on the Enjaz / MOFA visa portal INSIDE the agent's own, already logged-in browser.
// It only reads the page the agent has open and only when the agent presses the button
// (or asks VisaDeskPro to look up a number). It never logs in, never touches CAPTCHA/OTP.
(function () {
  if (window.top !== window) return;

  // ── Label dictionary (English + Arabic). First match wins; matching is on the whole label. ──
  const LABELS = {
    application_no:   ['application number', 'application no', 'application no.', 'رقم الطلب'],
    application_date: ['application date', 'تاريخ الطلب'],
    saudi_mission:    ['saudi mission in', 'saudi mission', 'البعثة'],
    visa_type:        ['visa type', 'نوع التأشيرة'],
    entries:          ['number of entries', 'عدد مرات الدخول'],
    sponsor_name:     ['sponsor name', 'اسم الكفيل'],
    arabic_name:      ['arabic name', 'الاسم بالعربي', 'الاسم بالعربية'],
    name:             ['name', 'full name', 'applicant name', 'الاسم'],
    passport_no:      ['passport number', 'passport no', 'passport no.', 'رقم الجواز'],
    passport_type:    ['passport type', 'نوع الجواز'],
    passport_expiry:  ['date of expiry', 'passport expiry', 'expiry date', 'تاريخ الانتهاء'],
    date_of_birth:    ['date of birth', 'birth date', 'تاريخ الميلاد'],
    place_of_birth:   ['place of birth', 'مكان الميلاد'],
    nationality:      ['current nationality', 'nationality', 'الجنسية'],
    gender:           ['gender', 'sex', 'الجنس'],
    occupation:       ['occupation', 'profession', 'المهنة'],
    purpose:          ['purpose', 'purpose of visit', 'الغرض'],
    visa_no:          ['visa number', 'visa no', 'visa no.', 'رقم التأشيرة'],
    visa_date:        ['visa date', 'تاريخ التأشيرة'],
    sponsor_id:       ['sponsor id', 'sponsor number', 'sponsor no', 'رقم الكفيل'],
  };
  const norm = (s) => String(s || '').replace(/[\u200e\u200f]/g, '').replace(/\s+/g, ' ').replace(/[:：*]+\s*$/, '').trim().toLowerCase();
  const KEY_BY_LABEL = {};
  Object.keys(LABELS).forEach((k) => LABELS[k].forEach((l) => { KEY_BY_LABEL[norm(l)] = k; }));

  const visible = (el) => !!(el && (el.offsetWidth || el.offsetHeight || el.getClientRects().length));
  const valueOf = (el) => {
    if (!el) return '';
    if (el.matches && el.matches('input, textarea, select')) {
      if (el.tagName === 'SELECT') return (el.selectedOptions[0] || {}).text || el.value || '';
      return el.value || '';
    }
    const inner = el.querySelector && el.querySelector('input, textarea, select');
    if (inner) return valueOf(inner);
    return (el.textContent || '').replace(/\s+/g, ' ').trim();
  };

  // ── Read label → value pairs from whatever structure the page uses ──
  function readFields() {
    const out = {};
    const put = (key, val) => { val = String(val || '').replace(/\s+/g, ' ').trim(); if (key && val && !(key in out)) out[key] = val; };

    // 1) <label for=…> / label followed by its input
    document.querySelectorAll('label').forEach((lb) => {
      const key = KEY_BY_LABEL[norm(lb.textContent)]; if (!key) return;
      let target = lb.htmlFor ? document.getElementById(lb.htmlFor) : null;
      if (!target) target = lb.nextElementSibling || (lb.parentElement && lb.parentElement.querySelector('input, textarea, select'));
      put(key, valueOf(target));
    });

    // 2) table rows: <th>/<td> label cell followed by a value cell (also two-column grids)
    document.querySelectorAll('tr').forEach((tr) => {
      const cells = [...tr.children];
      for (let i = 0; i < cells.length - 1; i++) {
        const key = KEY_BY_LABEL[norm(cells[i].textContent)];
        if (key) put(key, valueOf(cells[i + 1]));
      }
    });

    // 3) definition lists
    document.querySelectorAll('dt').forEach((dt) => { const key = KEY_BY_LABEL[norm(dt.textContent)]; if (key) put(key, valueOf(dt.nextElementSibling)); });

    // 4) generic: a short element whose own text is a known label → the next sibling element holds the value
    const all = document.body.querySelectorAll('span, div, p, b, strong, td, th, label');
    for (const el of all) {
      if (el.children.length > 1 || el.textContent.length > 40) continue;
      const key = KEY_BY_LABEL[norm(el.textContent)]; if (!key || key in out) continue;
      const nxt = el.nextElementSibling; if (nxt) put(key, valueOf(nxt));
    }

    // 5) "Application Number:" header block — value is the line right after the label
    if (!out.application_no) {
      const m = (document.body.innerText || '').match(/Application\s+Number\s*:?\s*\n?\s*([A-Z]\d{6,12})/i);
      if (m) out.application_no = m[1].toUpperCase();
    }
    if (!out.application_date) {
      const m = (document.body.innerText || '').match(/Application\s+Date\s*:?\s*\n?\s*(\d{4}[\/\-]\d{2}[\/\-]\d{2})/i);
      if (m) out.application_date = m[1];
    }
    // "Visa Date: 1448/04/17" is printed as one line under the visa barcode
    if (!out.visa_date) {
      const m = (document.body.innerText || '').match(/Visa\s+Date\s*:?\s*\n?\s*(1[34]\d\d[\/\-]\d{1,2}[\/\-]\d{1,2})/i);
      if (m) out.visa_date = m[1];
    }
    return out;
  }

  // ── Candidate photo: the largest portrait-shaped image on the page (not the logo / barcode) ──
  async function readPhoto() {
    const imgs = [...document.images].filter((i) => visible(i) && i.naturalWidth > 60 && i.naturalHeight > 60);
    const portrait = imgs.filter((i) => { const r = i.naturalHeight / i.naturalWidth; return r >= 1.05 && r <= 1.7; });
    portrait.sort((a, b) => b.naturalWidth * b.naturalHeight - a.naturalWidth * a.naturalHeight);
    const img = portrait.find(isPhoto); if (!img) return null;
    try {
      if (img.src.startsWith('data:')) return img.src;
      const res = await fetch(img.src, { credentials: 'include' });
      if (!res.ok) throw new Error();
      const blob = await res.blob();
      if (!/^image\//.test(blob.type) || blob.size > 6 * 1024 * 1024) return null;
      return await new Promise((ok, no) => { const r = new FileReader(); r.onload = () => ok(r.result); r.onerror = no; r.readAsDataURL(blob); });
    } catch (e) {
      try {   // fall back to drawing the already-loaded image
        const c = document.createElement('canvas'); c.width = img.naturalWidth; c.height = img.naturalHeight;
        c.getContext('2d').drawImage(img, 0, 0); return c.toDataURL('image/jpeg', 0.92);
      } catch (e2) { return null; }
    }
  }

  /** A photograph is opaque and has many shades; a logo or watermark has a few and see-through parts. */
  function isPhoto(img) {
    try {
      const c = document.createElement('canvas'); c.width = 40; c.height = 50;
      const g = c.getContext('2d'); g.drawImage(img, 0, 0, 40, 50);
      const d = g.getImageData(0, 0, 40, 50).data, shades = new Set();
      let solid = 0;
      for (let i = 0; i < d.length; i += 4) if (d[i + 3] > 240) { solid++; shades.add((d[i] >> 4) + ',' + (d[i + 1] >> 4) + ',' + (d[i + 2] >> 4)); }
      return solid > 1800 && shades.size > 30;
    } catch (e) { return true; }   // a picture from another site cannot be inspected; it is fetched below
  }

  async function capture() {
    const fields = readFields();
    if (!fields.passport_no && !fields.name) return { ok: false, message: 'No visa/application details found on this page.' };
    return { ok: true, fields, photo: await readPhoto() };
  }

  // ── Floating "Send to VisaDeskPro" button (agent clicks it; nothing is sent automatically) ──
  function toast(text, ok, href) {
    let t = document.getElementById('vdp-toast');
    if (!t) { t = document.createElement('div'); t.id = 'vdp-toast'; document.body.appendChild(t); }
    t.style.cssText = 'position:fixed;right:18px;bottom:78px;z-index:2147483647;max-width:320px;padding:12px 14px;border-radius:10px;font:600 13px/1.4 system-ui,sans-serif;color:#fff;box-shadow:0 8px 24px rgba(0,0,0,.3);background:' + (ok ? '#047857' : '#b91c1c');
    t.textContent = text;
    if (href) { const a = document.createElement('a'); a.href = href; a.target = '_blank'; a.textContent = ' Open draft'; a.style.cssText = 'color:#fff;text-decoration:underline;margin-left:6px'; t.appendChild(a); }
    clearTimeout(t._h); t._h = setTimeout(() => t.remove(), 9000);
  }

  function mount() {
    if (document.getElementById('vdp-btn')) return;
    const b = document.createElement('button');
    b.id = 'vdp-btn'; b.type = 'button'; b.textContent = 'Send to VisaDeskPro';
    b.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:2147483647;padding:12px 18px;border:0;border-radius:999px;background:#1d4ed8;color:#fff;font:700 14px system-ui,sans-serif;cursor:pointer;box-shadow:0 8px 24px rgba(0,0,0,.3)';
    b.addEventListener('click', async () => {
      b.disabled = true; b.textContent = 'Reading page…';
      try {
        const cap = await capture();
        if (!cap.ok) { toast(cap.message, false); return; }
        const payload = Object.assign({}, cap.fields, cap.photo ? { photo: cap.photo } : {});
        const res = await chrome.runtime.sendMessage({ type: 'import', payload });
        if (res && res.ok) toast((res.created ? 'Draft created' : 'Draft updated') + ' for ' + (cap.fields.name || cap.fields.passport_no) + '.', true, res.url);
        else toast((res && res.message) || 'Could not send to VisaDeskPro.', false);
      } catch (e) { toast('Extension error. Reload the page and try again.', false); }
      finally { b.disabled = false; b.textContent = 'Send to VisaDeskPro'; }
    });
    document.body.appendChild(b);
  }
  if (document.body) mount(); else document.addEventListener('DOMContentLoaded', mount);

  // ── Level 2: VisaDeskPro asks this tab to search a number and read the result ──
  // EXPERIMENTAL: needs the real Enjaz search form to tune. Runs one search per request, in the
  // agent's own session, only when the agent pressed "Fetch from Enjaz" in VisaDeskPro.
  const SEARCH_LABELS = {
    passport_no: ['passport number', 'passport no', 'رقم الجواز'],
    visa_no:     ['visa number', 'visa no', 'رقم التأشيرة'],
    sponsor_id:  ['sponsor id', 'sponsor number', 'رقم الكفيل'],
  };
  function findInputFor(labels) {
    for (const lb of document.querySelectorAll('label, span, div, th, td')) {
      if (lb.children.length > 1 || lb.textContent.length > 40) continue;
      if (!labels.includes(norm(lb.textContent))) continue;
      const input = (lb.htmlFor && document.getElementById(lb.htmlFor)) || (lb.nextElementSibling && (lb.nextElementSibling.matches('input') ? lb.nextElementSibling : lb.nextElementSibling.querySelector('input')));
      if (input && visible(input) && !input.readOnly) return input;
    }
    return null;
  }
  const setValue = (input, v) => {
    const setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set;
    setter.call(input, v); input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true }));
  };
  const waitFor = (fn, ms) => new Promise((resolve) => { const t0 = Date.now(); (function tick() { const r = fn(); if (r) return resolve(r); if (Date.now() - t0 > ms) return resolve(null); setTimeout(tick, 400); })(); });

  async function search(params) {
    if (document.querySelector('iframe[src*="captcha" i], .g-recaptcha, [class*="captcha" i]')) {
      return { ok: false, message: 'Enjaz is asking for a CAPTCHA. Solve it in the Enjaz tab, then press Fetch again.' };
    }
    let used = 0;
    for (const key of Object.keys(SEARCH_LABELS)) {
      if (!params[key]) continue;
      const input = findInputFor(SEARCH_LABELS[key]);
      if (input) { setValue(input, params[key]); used++; }
    }
    if (!used) return { ok: false, message: 'Open the Enjaz visa / application search page first, then press Fetch again.' };
    const btn = [...document.querySelectorAll('button, input[type=submit], a.btn')].find((b) => /search|find|submit|inquiry|بحث|استعلام/i.test(b.textContent || b.value || ''));
    const before = document.body.innerText.length;
    if (btn) btn.click(); else return { ok: false, message: 'Filled the number — press Enjaz’s Search button, then use “Send to VisaDeskPro”.' };
    const done = await waitFor(() => (Object.keys(readFields()).length >= 4 && document.body.innerText.length !== before) ? true : null, 25000);
    if (!done) return { ok: false, message: 'No result appeared yet. If Enjaz shows a CAPTCHA, solve it, then press “Send to VisaDeskPro”.' };
    return capture();
  }

  // ── Auto capture: an applicant's page the agent opens is saved without pressing anything ──
  // Only the passport's own HR record is updated, and only what is still empty there.
  let sent = '', busy = false;
  async function autoCapture() {
    if (busy) return;
    const fields = readFields();
    const passport = String(fields.passport_no || '').replace(/\s+/g, '').toUpperCase();
    if (!/^[A-Z0-9]{6,15}$/.test(passport)) return;
    busy = true;
    try {
      const photo = await readPhoto();
      // A search form also has a passport box: ask for a photo, or a whole result (number and name).
      if (!photo && !(fields.application_no && fields.name)) return;
      const key = [passport, fields.application_no || '', photo ? photo.length : 0].join('|');
      if (key === sent) return;
      sent = key;
      const res = await chrome.runtime.sendMessage({ type: 'capture', payload: { fields: Object.assign({}, fields, { passport_no: passport }), photo } });
      if (!res || !res.ok) toast('VisaDeskPro: ' + ((res && res.message) || 'not saved.'), false);
      else if (!res.matched) toast('VisaDeskPro: ' + res.message, false);
      else if (res.filled) toast('VisaDeskPro: saved ' + (res.photo ? 'the photo and details' : 'details') + ' for ' + res.name + '.', true);
    } catch (e) { /* the extension was reloaded: the next page load works again */ }
    finally { busy = false; }
  }
  // Pages that fill in after loading are looked at again.
  [1500, 4000, 9000].forEach((ms) => setTimeout(autoCapture, ms));

  // Tell the extension an Enjaz page is open (it may then fill saved applications that miss their photo).
  try { chrome.runtime.sendMessage({ type: 'enjaz-ready' }); } catch (e) { /* extension reloaded */ }

  chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
    if (msg && msg.type === 'search') { search(msg.params || {}).then(sendResponse).catch(() => sendResponse({ ok: false, message: 'Could not read this page.' })); return true; }
  });
})();
