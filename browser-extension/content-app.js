// Runs only on your VisaDeskPro site. Relays window messages <-> the extension.
(function () {
  const origin = window.location.origin;
  const reply = (msg) => window.postMessage(Object.assign({ vdp: 'ext' }, msg), origin);

  async function status() {
    const s = await chrome.runtime.sendMessage({ type: 'status' });
    reply({ type: 'pong', version: s.version, connected: s.connected });
  }

  window.addEventListener('message', async (e) => {
    if (e.source !== window || e.origin !== origin || !e.data || e.data.vdp !== 'page') return;
    const d = e.data;
    try {
      if (d.type === 'ping') status();
      else if (d.type === 'manpower') {
        const r = await chrome.runtime.sendMessage({ type: 'manpower', action: d.action, kind: d.kind, values: d.values, code: d.code });
        reply(Object.assign({ type: 'result', id: d.id }, r));
      } else if (d.type === 'connect') {
        const s = await chrome.runtime.sendMessage({ type: 'connect', token: d.token, base: d.base, agency: d.agency });
        reply({ type: 'connected', version: s.version, connected: s.connected });
      } else if (d.type === 'sync') {
        const r = await chrome.runtime.sendMessage({ type: 'sync' });
        reply({ type: 'result', id: d.id, ok: !!r.ok, photos: r.photos, checked: r.checked, needLogin: !!r.needLogin, message: r.message });
      } else if (d.type === 'fetch') {
        const r = await chrome.runtime.sendMessage({ type: 'search', params: d.params });
        reply({ type: 'result', id: d.id, ok: !!r.ok, fields: r.fields, photo: r.photo, message: r.message });
      }
    } catch (err) {
      if (d.type === 'fetch' || d.type === 'sync' || d.type === 'manpower') reply({ type: 'result', id: d.id, ok: false, message: 'Extension error. Reload this page and try again.' });
    }
  });

  status();   // announce ourselves as soon as we load
})();
