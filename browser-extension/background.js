// VisaDeskPro Autofill — service worker.
// Holds the connection (token) and does all calls to the VisaDeskPro API.
// It never logs in to Enjaz and never reads anything except the tab the agent is already using.

importScripts('background-manpower.js');

const VERSION = chrome.runtime.getManifest().version;
const ENJAZ_URLS = ['https://*.mofa.gov.sa/*', 'https://*.enjazit.com.sa/*'];

async function getConn() {
  const { conn } = await chrome.storage.local.get('conn');
  return conn || null;
}

async function api(path, options = {}) {
  const conn = await getConn();
  if (!conn) return { ok: false, message: 'Not connected. Open the HR list in VisaDeskPro once.' };
  try {
    const res = await fetch(conn.base + path, {
      ...options,
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + conn.token, ...(options.headers || {}) },
    });
    const body = await res.json().catch(() => ({}));
    if (res.status === 401) await chrome.storage.local.remove('conn');   // token revoked/expired → disconnect cleanly
    return res.ok ? body : { ok: false, message: body.message || ('Server error ' + res.status) };
  } catch (e) {
    return { ok: false, message: 'Could not reach VisaDeskPro.' };
  }
}

// ── Automatic photo/data fill for applications saved earlier ───────────────────
// While the agent is logged in to Enjaz in this browser, saved applications that still miss their
// photo are looked up (one at a time, in the agent's own Enjaz tab) and filled. Fill-only: nothing
// the agent typed or saved is ever overwritten. Stops at the first CAPTCHA / logged-out page.
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let syncing = false, lastAuto = 0;

async function enjazTabs() {
  const job = await mpJob();
  return (await chrome.tabs.query({ url: ENJAZ_URLS })).filter((t) => !job || t.id !== job.tabId);
}

async function sync() {
  if (syncing) return { ok: false, message: 'A sync is already running.' };
  if (!(await getConn())) return { ok: false, message: 'Not connected.' };
  const tabs = await enjazTabs();
  if (!tabs.length) return { ok: false, needLogin: true, message: 'Log in to Enjaz in this browser, then try again.' };
  syncing = true;
  try {
    const pending = await api('/mofa-applications/pending');
    if (!pending.ok) return pending;
    const { tried = {} } = await chrome.storage.local.get('tried');
    const now = Date.now();
    let checked = 0, photos = 0, stop = null;
    for (const it of pending.items || []) {
      if (checked >= 8) break;
      if (tried[it.id] && now - tried[it.id] < 30 * 60 * 1000) continue;   // do not hammer ones Enjaz could not find
      const tab = (await enjazTabs())[0];
      if (!tab) { stop = 'Enjaz tab was closed.'; break; }
      checked++; tried[it.id] = Date.now();
      let r;
      try { r = await chrome.tabs.sendMessage(tab.id, { type: 'search', params: { passport_no: it.passport_no || '', visa_no: it.visa_no || '', sponsor_id: it.sponsor_id || '' } }); }
      catch (e) { stop = 'Reload the Enjaz tab once, then try again.'; delete tried[it.id]; break; }
      if (!r || !r.ok) {
        if (r && /captcha|open the enjaz|log in|press enjaz/i.test(r.message || '')) { stop = r.message; delete tried[it.id]; break; }
        continue;
      }
      const f = await api('/mofa-applications/' + it.id + '/fill', { method: 'POST', body: JSON.stringify({ fields: r.fields, photo: r.photo }) });
      if (f.ok && f.photo) { photos++; delete tried[it.id]; }
      await sleep(4000);
    }
    await chrome.storage.local.set({ tried, lastSync: { at: Date.now(), checked, photos, stop } });
    return { ok: true, checked, photos, message: stop };
  } finally { syncing = false; }
}

chrome.runtime.onInstalled.addListener(() => chrome.alarms.create('vdp-sync', { periodInMinutes: 3 }));
chrome.runtime.onStartup.addListener(() => chrome.alarms.create('vdp-sync', { periodInMinutes: 3 }));
chrome.alarms.onAlarm.addListener((a) => { if (a.name === 'vdp-sync') sync(); });

chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
  (async () => {
    switch (msg && msg.type) {
      case 'status': {
        const conn = await getConn();
        sendResponse({ version: VERSION, connected: !!conn, agency: conn && conn.agency });
        break;
      }
      case 'connect': {
        // Only accept a connection that comes from this extension's own VisaDeskPro tab.
        const conn = await chrome.storage.local.get('conn');
        if (typeof msg.token === 'string' && /^vdp_[A-Za-z0-9]{20,80}$/.test(msg.token) && typeof msg.base === 'string' && sender.tab && sender.url && msg.base.startsWith(new URL(sender.url).origin + '/')) {
          await chrome.storage.local.set({ conn: { token: msg.token, base: msg.base, agency: String(msg.agency || '') } });
          sendResponse({ version: VERSION, connected: true });
        } else {
          sendResponse({ version: VERSION, connected: !!conn.conn });
        }
        break;
      }
      case 'disconnect':
        await chrome.storage.local.remove('conn');
        sendResponse({ connected: false });
        break;
      case 'import':          // from the Enjaz content script
        sendResponse(await api('/mofa-applications', { method: 'POST', body: JSON.stringify(msg.payload || {}) }));
        break;
      case 'capture':         // an applicant's page was opened on the official site
        sendResponse(await api('/mofa-applications/capture', { method: 'POST', body: JSON.stringify(msg.payload || {}) }));
        break;
      case 'sync':
        sendResponse(await sync());
        break;
      case 'enjaz-ready':     // an Enjaz page finished loading → try soon (at most once a minute)
        if (sender.tab && sender.tab.id === ((await mpJob()) || {}).tabId) { sendResponse({ ok: true }); break; }
        if (Date.now() - lastAuto > 60000) { lastAuto = Date.now(); sync(); }
        sendResponse({ ok: true });
        break;
      case 'search': {        // from the VisaDeskPro page → run in the agent's logged-in Enjaz tab
        const tabs = await enjazTabs();
        if (!tabs.length) { sendResponse({ ok: false, message: 'Open Enjaz in this browser and log in first.' }); break; }
        const tab = tabs.find(t => t.active) || tabs[0];
        try { sendResponse(await chrome.tabs.sendMessage(tab.id, { type: 'search', params: msg.params })); }
        catch (e) { sendResponse({ ok: false, message: 'Reload the Enjaz tab once, then try again.' }); }
        break;
      }
      case 'manpower':        // ERP → Manpower, from the VisaDeskPro page
        try { sendResponse(await mpRun(msg)); }
        catch (e) { await mpClose(); sendResponse({ step: 'error', message: String((e && e.message) || e).slice(0, 160) }); }
        break;
      default:
        sendResponse({ ok: false });
    }
  })();
  return true;   // async response
});
