// VisaDeskPro Autofill — service worker.
// Holds the connection (token) and does all calls to the VisaDeskPro API.
// It never logs in to Enjaz and never reads anything except the tab the agent is already using.

const VERSION = chrome.runtime.getManifest().version;
const ENJAZ_URLS = ['https://*.mofa.gov.sa/*', 'https://*.enjazit.com.sa/*'];

async function getConn() {
  const { conn } = await chrome.storage.local.get('conn');
  return conn || null;
}

async function api(path, options = {}) {
  const conn = await getConn();
  if (!conn) return { ok: false, message: 'Not connected. Open VisaDeskPro → MOFA Application and press Connect.' };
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
      case 'search': {        // from the VisaDeskPro page → run in the agent's logged-in Enjaz tab
        const tabs = await chrome.tabs.query({ url: ENJAZ_URLS });
        if (!tabs.length) { sendResponse({ ok: false, message: 'Open Enjaz in this browser and log in first.' }); break; }
        const tab = tabs.find(t => t.active) || tabs[0];
        try { sendResponse(await chrome.tabs.sendMessage(tab.id, { type: 'search', params: msg.params })); }
        catch (e) { sendResponse({ ok: false, message: 'Reload the Enjaz tab once, then try again.' }); }
        break;
      }
      default:
        sendResponse({ ok: false });
    }
  })();
  return true;   // async response
});
