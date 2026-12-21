{{-- Page <-> browser-extension bridge. The extension's content script (injected on this site only)
     answers these window messages. Nothing here talks to Enjaz; the extension does, inside the
     agent's own logged-in browser. --}}
<div id="extBox" hidden data-token-url="{{ route('erp.mofa-applications.extension.token') }}" data-csrf="{{ csrf_token() }}"></div>
<script>
(function () {
    var box = document.getElementById('extBox');            // hidden: no UI; used only for the silent auto-connect
    var state = { installed: false, connected: false, version: null };
    var pending = {};

    function post(msg) { msg.vdp = 'page'; window.postMessage(msg, window.location.origin); }

    function render() {
        return;   // no visible extension UI any more
        if (!box) return;
        var title = document.getElementById('extTitle'), help = document.getElementById('extHelp'),
            install = document.getElementById('extInstall'), connect = document.getElementById('extConnect'),
            revoke = document.getElementById('extRevoke');
        box.classList.toggle('on', state.connected);
        box.classList.toggle('off', !state.connected);
        install.style.display = state.installed ? 'none' : '';
        connect.style.display = state.installed && !state.connected ? '' : 'none';
        revoke.style.display = state.connected ? '' : 'none';
        if (state.connected) {
            title.innerHTML = '<i class="bi bi-check-circle-fill"></i> Extension connected' + (state.version ? ' (v' + state.version + ')' : '');
            help.textContent = 'Log in to Enjaz in this browser, open a visa/application result and press “Send to VisaDeskPro”. Drafts appear in this list.';
        } else if (state.installed) {
            title.innerHTML = '<i class="bi bi-plug-fill"></i> Extension installed — press Connect';
            help.textContent = 'One click links the extension to your account. You can disconnect any time.';
        }
    }

    window.addEventListener('message', function (e) {
        if (e.source !== window || !e.data || e.data.vdp !== 'ext') return;
        var d = e.data;
        if (d.type === 'pong' || d.type === 'connected') {
            state.installed = true; state.connected = !!d.connected; state.version = d.version || state.version;
            render();
            window.dispatchEvent(new CustomEvent('vdp-state', { detail: state }));
            if (state.installed && !state.connected) autoConnect();
        }
        if (d.type === 'result' && pending[d.id]) { pending[d.id](d); delete pending[d.id]; }
    });

    // Ping now and a few times (the content script may load a moment after the page).
    var tries = 0, t = setInterval(function () { post({ type: 'ping' }); if (state.installed || ++tries > 8) clearInterval(t); }, 500);
    post({ type: 'ping' });

    var connecting = false;
    function autoConnect() {
        if (connecting) return; connecting = true;
        fetch(box.dataset.tokenUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': box.dataset.csrf, 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (j) { post({ type: 'connect', token: j.token, base: j.base, agency: j.agency }); })
            .catch(function () { connecting = false; });
    }

    // Used by the form: ask the extension to search Enjaz (in the agent's own logged-in tab).
    window.VDP = {
        state: state,
        // Fill saved applications that still miss their Enjaz photo (extension looks them up in the logged-in Enjaz tab).
        sync: function () {
            return new Promise(function (resolve) {
                var id = 's' + Date.now() + Math.random().toString(36).slice(2, 6);
                pending[id] = resolve;
                post({ type: 'sync', id: id });
                setTimeout(function () { if (pending[id]) { delete pending[id]; resolve({ ok: false, message: 'The extension did not answer.' }); } }, 120000);
            });
        },
        fetchFromEnjaz: function (params) {
            return new Promise(function (resolve) {
                var id = 'r' + Date.now() + Math.random().toString(36).slice(2, 6);
                pending[id] = resolve;
                post({ type: 'fetch', id: id, params: params });
                setTimeout(function () { if (pending[id]) { delete pending[id]; resolve({ ok: false, message: 'The extension did not answer. Is an Enjaz tab open and logged in?' }); } }, 45000);
            });
        }
    };
})();
</script>
