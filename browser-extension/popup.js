chrome.runtime.sendMessage({ type: 'status' }, (s) => {
  const el = document.getElementById('s'), d = document.getElementById('d');
  if (s && s.connected) { el.className = 's on'; el.textContent = 'Connected' + (s.agency ? ' — ' + s.agency : ''); d.style.display = ''; }
  else { el.className = 's off'; el.textContent = 'Not connected — open MOFA Application in VisaDeskPro and press Connect.'; }
  d.onclick = () => chrome.runtime.sendMessage({ type: 'disconnect' }, () => window.close());
});
chrome.storage.local.get('lastSync', ({ lastSync }) => {
  const el = document.getElementById('ls'); if (!el || !lastSync) return;
  el.textContent = 'Last auto-fill: ' + new Date(lastSync.at).toLocaleTimeString() + ' — checked ' + lastSync.checked + ', photos ' + lastSync.photos + (lastSync.stop ? ' (' + lastSync.stop + ')' : '');
});
