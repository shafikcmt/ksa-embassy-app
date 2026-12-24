// VisaDeskPro — the two official visa lookups behind ERP → Manpower (e-visa copy and visa information).
// Acts only when the agent presses "Visa Enjaz" in VisaDeskPro. It fills the agent's own numbers; the
// picture code is always typed by the agent. The result page is highlighted, never otherwise changed.
(function () {
  if (window.top !== window) return;

  // The browser's auto-translate would rewrite the official page before it is printed.
  document.documentElement.setAttribute('translate', 'no');
  document.head.insertAdjacentHTML('beforeend', '<meta name="google" content="notranslate">');

  const visible = (el) => !!(el && el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden');
  const hay = (el) => [el.id, el.name, el.placeholder, el.getAttribute('aria-label'),
    el.labels && el.labels[0] && el.labels[0].textContent,
    el.closest('td') && el.closest('td').previousElementSibling && el.closest('td').previousElementSibling.textContent,
    el.parentElement && el.parentElement.textContent.length < 80 && el.parentElement.textContent]
    .filter(Boolean).join(' ').toLowerCase();
  const textInputs = () => [...document.querySelectorAll('input')].filter((i) => /^(text|tel|number|search|)$/.test(i.getAttribute('type') || '') && visible(i) && !i.readOnly && !i.disabled);
  const byId = (id) => { const el = document.getElementById(id); return visible(el) ? el : null; };
  const captchaInput = () => byId('Captcha') || textInputs().find((i) => /captcha|image code|verification|security code|رمز|الصورة/.test(hay(i))) || null;
  const byWords = (words, skip) => textInputs().find((i) => i !== skip && i !== captchaInput() && words.some((w) => hay(i).includes(w))) || null;

  function setValue(el, v) {
    Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(el, v);
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }
  /** Pick the first option whose whole text is one of these (never a part: "دكا" must not match "داكار"). */
  function choose(id, texts) {
    const lists = id && document.getElementById(id) ? [document.getElementById(id)] : document.querySelectorAll('select');
    for (const s of lists) {
      const o = [...s.options].find((x) => texts.includes(x.text.trim().toLowerCase()));
      if (o) { if (s.value !== o.value) { s.value = o.value; s.dispatchEvent(new Event('change', { bubbles: true })); } return true; }
    }
    return false;
  }

  /**
   * Fill the two number boxes of the lookup form. False when the form is not on the page.
   * The ids are the site's own (checked 2026-12-23), its "SponserID" spelling included: on the e-visa
   * query that box holds the passport number. The labels are the fallback if the ids change.
   */
  function fillForm(kind, v) {
    let a, b;
    // The applicant-data form (/VisaPerson/GetApplicantData): passport, nationality, visa type, embassy.
    if (kind === 'applicant') {
      const passport = byId('PassportNumber') || byWords(['passport', 'جواز']);
      if (!passport) return false;
      choose('Nationality', [String(v.nationality || 'bangladesh').toLowerCase(), 'bangladesh', 'بنجلاديش', 'بنغلاديش', 'بنقلاديش']);
      choose('VisaType', String(v.visa_type || 'work').toLowerCase() === 'work' ? ['work', 'عمل'] : [String(v.visa_type).toLowerCase()]);
      choose('Embassy', [String(v.mission || 'dhaka').toLowerCase(), 'dhaka', 'دكا', 'داكا']);
      setValue(passport, v.passport);
      return true;
    }
    if (kind === 'evisa') {
      choose('SearchingType', ['رقم طلب التأشيرة', 'visa application number']);
      a = byId('ApplicationNumber') || byWords(['application number', 'application no', 'applicationno', 'رقم الطلب']);
      b = byId('SponserID') || byWords(['passport', 'جواز'], a);
    } else {
      choose('Embassy', ['دكا', 'داكا', 'dhaka']);
      a = byId('VisaNumber') || byWords(['visa number', 'visa no', 'visanumber', 'رقم التأشيرة']);
      b = byId('SponserID') || byWords(['sponsor', 'residence', 'id number', 'رقم الهوية', 'رقم الإقامة', 'رقم الاقامة'], a);
    }
    if (!a || !b) return false;
    setValue(a, kind === 'evisa' ? v.application_no : v.visa_no);
    setValue(b, kind === 'evisa' ? v.passport : v.sponsor_id);
    return true;
  }

  function captchaImage() {
    const input = captchaInput();
    if (!input) return null;
    const own = document.getElementById('imgCaptcha');
    const near = own ? [own] : [...document.querySelectorAll('img, canvas')].filter((el) => {
      const r = el.getBoundingClientRect();
      return visible(el) && r.width >= 45 && r.width <= 600 && r.height >= 15 && r.height <= 300 && !/logo|icon/i.test((el.id || '') + (el.src || ''));
    });
    const named = near.find((el) => /captcha|capcha|verification|code/i.test([el.id, el.className, el.getAttribute('src'), el.alt].join(' ')));
    const distance = (el) => { const a = el.getBoundingClientRect(), b = input.getBoundingClientRect(); return Math.hypot(a.left - b.left, a.top - b.top); };
    const img = named || near.sort((x, y) => distance(x) - distance(y))[0];
    if (!img || (img.tagName === 'IMG' && (!img.complete || !img.naturalWidth))) return null;
    try {
      const c = document.createElement('canvas');
      c.width = img.naturalWidth || img.width; c.height = img.naturalHeight || img.height;
      c.getContext('2d').drawImage(img, 0, 0);
      return c.toDataURL('image/png');
    } catch (e) { return null; }
  }

  const pageText = () => (document.body.innerText || '');
  function isResult(kind, v) {
    if (kind === 'applicant') return !!applicant().photo || (!captchaInput() && pageText().includes(v.passport));
    if (kind === 'evisa') return !!document.querySelector('.evisa-content, .evisa-container') || (!captchaInput() && pageText().includes(v.passport));
    return pageText().includes(v.visa_no);   // innerText leaves out what is typed in the boxes, so this is the answer
  }

  // The site's print style removes every background with !important, so the mark must be !important too.
  function paint(el) {
    el.style.setProperty('background-color', '#fff200', 'important');
    el.style.setProperty('-webkit-print-color-adjust', 'exact', 'important');
    el.style.setProperty('print-color-adjust', 'exact', 'important');
  }

  const textNodes = (root) => {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) {
      const n = walker.currentNode, el = n.parentElement;
      if (n.nodeValue.trim() && el && !/^(SCRIPT|STYLE|TEXTAREA|OPTION)$/.test(el.tagName)) nodes.push(n);
    }
    return nodes;
  };
  function mark(n) {
    if (n.parentElement.dataset.vdpMark) return;
    const span = document.createElement('span');
    span.dataset.vdpMark = '1';
    paint(span);
    n.parentElement.insertBefore(span, n); span.appendChild(n);
  }

  // The e-visa card: the values the embassy checks stand on the same line as their English / Arabic label.
  const CARD_LABELS = ['visano', 'رقمالتأشيرة', 'name', 'الاسم', 'passportno', 'رقمالجواز', 'refno', 'رقمالمستند', 'occupation', 'المهنة'];
  // The whole cell's text without spaces or dots: a label may be broken over two lines.
  const label = (n) => n.parentElement.textContent.replace(/[\s.:：]+/g, '').toLowerCase();
  function highlightCard() {
    const nodes = textNodes(document.body);
    const box = (n) => { const r = document.createRange(); r.selectNodeContents(n); return r.getBoundingClientRect(); };
    const labels = nodes.filter((n) => CARD_LABELS.includes(label(n))).map(box).filter((r) => r.height);
    nodes.forEach((n) => {
      if (CARD_LABELS.includes(label(n))) return;
      const r = box(n), y = r.top + r.height / 2;
      if (r.height && labels.some((l) => y >= l.top - 4 && y <= l.bottom + 4)) mark(n);
    });
  }

  function highlight(kind, values, passport) {
    const words = values.filter((w) => w && String(w).length >= 5).map(String);
    // The two machine-readable lines ("<<<") are left as they are.
    textNodes(document.body).filter((n) => !n.nodeValue.includes('<<') && words.some((w) => n.nodeValue.includes(w))).forEach(mark);
    if (kind === 'evisa') highlightCard();
    // Visa information: the passenger's whole line in the list of issued visas.
    else if (passport) [...document.querySelectorAll('tr')].filter((tr) => tr.textContent.includes(passport)).forEach((tr) => textNodes(tr).forEach(mark));
    // The visa information page shows its values inside boxes, not as text.
    document.querySelectorAll('input, textarea').forEach((i) => { if (words.some((w) => i.value.includes(w))) paint(i); });
  }

  // The site forbids splitting rows and images, which pushed everything off an empty first page.
  function allowPageBreaks() {
    const style = document.createElement('style');
    style.textContent = '@media print{*{page-break-before:auto!important;break-before:auto!important;page-break-inside:auto!important;break-inside:auto!important}}';
    document.head.appendChild(style);
  }

  // An issued e-visa states how long it is valid; the application form does not.
  const issued = () => /valid until|صالحة لغاية|صالحه لغاية/i.test(pageText());

  // The result page carries the applicant's photo and the application date: taken for the passenger's record.
  function applicant() {
    const out = {};
    const date = pageText().match(/(?:application date|order date|تاريخ الطلب)\s*:?\s*(\d{4}\/\d{2}\/\d{2})/i);
    if (date) out.application_date = date[1];
    const portraits = [...document.images].filter((i) => visible(i) && i.naturalWidth > 60 && i.naturalHeight / i.naturalWidth >= 1.05 && i.naturalHeight / i.naturalWidth <= 1.7)
      .sort((a, b) => b.naturalWidth * b.naturalHeight - a.naturalWidth * a.naturalHeight);
    for (const img of portraits) {
      try {
        if (!isPhoto(img)) continue;   // the site's big "V" watermark is portrait shaped too
        const c = document.createElement('canvas');
        c.width = img.naturalWidth; c.height = img.naturalHeight;
        const g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(img, 0, 0);
        out.photo = c.toDataURL('image/jpeg', 0.92);
        break;
      } catch (e) { /* a picture from another site cannot be read */ }
    }
    return out;
  }
  /** A photograph is opaque and has many shades; a logo or watermark has a few and see-through parts. */
  function isPhoto(img) {
    const c = document.createElement('canvas'); c.width = 40; c.height = 50;
    const g = c.getContext('2d'); g.drawImage(img, 0, 0, 40, 50);
    const d = g.getImageData(0, 0, 40, 50).data, shades = new Set();
    let solid = 0;
    for (let i = 0; i < d.length; i += 4) if (d[i + 3] > 240) { solid++; shades.add((d[i] >> 4) + ',' + (d[i + 1] >> 4) + ',' + (d[i + 2] >> 4)); }
    return solid > 1800 && shades.size > 30;
  }

  function clickSearch() {
    const input = captchaInput();
    const scope = (input && input.form) || document;
    const buttons = [...scope.querySelectorAll('button, input[type=submit], input[type=button], a.btn')].filter(visible);
    const btn = buttons.find((b) => /search|inquir|query|view|بحث|استعلام|عرض/i.test(b.textContent || b.value || '')) || buttons.find((b) => b.type === 'submit');
    if (!btn) return false;
    setTimeout(() => btn.click(), 50);   // answer first: the click may load a new page
    return true;
  }

  // What the official page itself says about a refused search.
  const siteMessage = () => [...document.querySelectorAll('.alert-danger, #dlgMessageContent p, .validation-summary-errors, .field-validation-error')]
    .filter(visible).map((e) => e.textContent.replace(/\s+/g, ' ').trim()).filter(Boolean).join(' ').slice(0, 200);

  const captchaReply = (message) => { const image = captchaImage(); return image ? { step: 'captcha', image, message } : { step: 'pending' }; };

  chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
    if (!msg || msg.type !== 'mp') return;
    const { cmd, kind, values: v } = msg;
    try {
      if (cmd === 'prepare') {
        // The embassy copy is the English version of the site: switch once, with the site's own link.
        const english = document.getElementById('en-US');
        if (english && !sessionStorage.getItem('vdpEnglish')) {
          sessionStorage.setItem('vdpEnglish', '1');
          setTimeout(() => english.click(), 50);
          sendResponse({ step: 'pending' }); return;
        }
        sendResponse(fillForm(kind, v) ? captchaReply() : { step: 'pending' });
      } else if (cmd === 'submit') {
        const input = fillForm(kind, v) && captchaInput();
        if (!input) { sendResponse({ step: 'error' }); return; }
        const before = captchaImage();
        sessionStorage.setItem('vdpCode', before || '');
        setValue(input, msg.code);
        sendResponse(clickSearch() ? { step: 'submitted' } : { step: 'error' });
      } else if (cmd === 'read') {
        if (document.readyState !== 'complete' || [...document.images].some((i) => !i.complete)) { sendResponse({ step: 'pending' }); return; }
        if (isResult(kind, v)) { sendResponse({ step: 'result', length: pageText().length }); return; }
        const image = captchaImage();
        const said = siteMessage();
        sendResponse(image && image !== sessionStorage.getItem('vdpCode') ? { step: 'captcha', image, message: (said ? 'The official site says: ' + said : 'That code or number was not accepted.') + ' Type the new code.' } : { step: 'pending' });
      } else if (cmd === 'applicant') {
        sendResponse({ step: 'ok', ...applicant() });
      } else if (cmd === 'highlight') {
        document.querySelectorAll('#vdp-btn, #vdp-toast').forEach((e) => e.remove());
        const found = kind === 'evisa' ? applicant() : {};
        highlight(kind, [v.passport, v.visa_no, v.sponsor_id], v.passport);
        allowPageBreaks();
        sendResponse({ step: 'ok', issued: kind !== 'evisa' || issued(), ...found });
      }
    } catch (e) { sendResponse({ step: 'error', message: String(e && e.message || e).slice(0, 160) }); }
  });
})();
