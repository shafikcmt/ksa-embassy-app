<style>
    .mp-ic{background:none;border:0;padding:2px 4px;cursor:pointer}
    .mp-dlg{width:min(460px,calc(100vw - 32px));border:0;border-radius:16px;padding:0;box-shadow:0 24px 60px rgba(15,23,42,.28);color:#0f172a}
    .mp-dlg::backdrop{background:rgba(15,23,42,.55)}
    .mp-head{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid #e2e8f0}
    .mp-head h2{font-size:16px;font-weight:700;margin:0}
    .mp-x{background:none;border:0;font-size:22px;line-height:1;color:#64748b;cursor:pointer}
    .mp-body{padding:20px;font-size:14px;line-height:1.55}
    .mp-body ol{margin:12px 0;padding-left:20px;list-style:decimal}
    .mp-body li{margin-bottom:6px}
    .mp-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:10px;padding:10px 18px;background:#1d4ed8;color:#fff;font-weight:600;cursor:pointer;text-decoration:none}
    .mp-btn.alt{background:#f1f5f9;color:#0f172a}
    .mp-in{width:100%;border:1px solid #cbd5e1;border-radius:10px;padding:10px 12px;margin:4px 0 14px}
    .mp-in[readonly]{background:#f1f5f9;color:#64748b}
    .mp-code{display:block;margin:12px auto;max-width:100%;min-width:180px;border:1px solid #e2e8f0;border-radius:8px}
    .mp-muted{color:#64748b;font-size:13px}
    .mp-row{display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end;margin-top:14px}
</style>

<dialog class="mp-dlg" id="mpDlg" aria-labelledby="mpTitle">
    <div class="mp-head"><h2 id="mpTitle">Visa Enjaz file</h2><button type="button" class="mp-x" data-close aria-label="Close">×</button></div>
    <div class="mp-body" id="mpBody" aria-live="polite"></div>
</dialog>

<dialog class="mp-dlg" id="mpEdit" aria-labelledby="mpEditTitle">
    <div class="mp-head"><h2 id="mpEditTitle">Edit Manpower</h2><button type="button" class="mp-x" data-close aria-label="Close">×</button></div>
    <form class="mp-body" method="POST">
        @csrf
        <label>Passport No.<input class="mp-in" name="passport" readonly></label>
        <label>Second Party (passenger)<input class="mp-in" name="second_party" required></label>
        <label>First Party (company)<input class="mp-in" name="first_party" dir="auto"></label>
        <div class="mp-row"><button type="submit" class="mp-btn">Save</button></div>
    </form>
</dialog>

<script>
(function () {
    var lookups = @json($lookups);
    var csrf = @json(csrf_token());
    var download = @json(route('erp.mofa-applications.extension.download'));
    var upload = @json(route('erp.visa-merge', ['upload' => 1]));
    var saveUrl = @json(url('erp/visa-merge'));
    var dlg = document.getElementById('mpDlg'), body = document.getElementById('mpBody'), edit = document.getElementById('mpEdit');
    var version = null, waiting = {}, run = 0, notIssued = false, applicant = {};

    function post(msg) { msg.vdp = 'page'; window.postMessage(msg, location.origin); }
    window.addEventListener('message', function (e) {
        if (e.source !== window || !e.data || e.data.vdp !== 'ext') return;
        if (e.data.type === 'pong') version = e.data.version || '0';
        if (e.data.type === 'result' && waiting[e.data.id]) { waiting[e.data.id](e.data); delete waiting[e.data.id]; }
    });
    post({ type: 'ping' }); setTimeout(function () { if (!version) post({ type: 'ping' }); }, 700);

    function ask(msg) {
        return new Promise(function (resolve) {
            msg.type = 'manpower'; msg.id = 'm' + Date.now() + Math.random().toString(36).slice(2, 7);
            waiting[msg.id] = resolve; post(msg);
        });
    }
    var ready = function () { return version && version.localeCompare('0.3.4', undefined, { numeric: true }) >= 0; };
    var fallback = '<p class="mp-muted" style="margin-top:14px">Have the two PDFs already? <a href="' + upload + '">Upload them instead</a>.</p>';

    function show(html) { body.innerHTML = html; if (!dlg.open) dlg.showModal(); }

    function install() {
        show('<p><strong>' + (version ? 'Update the VisaDeskPro extension' : 'Add the VisaDeskPro extension') + '</strong><br>One time on this computer. After that the file is made from this list.</p>'
            + '<p><a class="mp-btn" href="' + download + '"><i class="bi bi-download"></i> Download extension</a></p>'
            + '<ol>' + (version
                ? '<li>Right-click the downloaded ZIP, choose <b>Extract All</b>, and replace the files in your old extension folder.</li><li>Type <b>chrome://extensions</b> in the address bar and press Enter.</li><li>Press the round <b>reload</b> arrow on “VisaDeskPro Autofill”.</li>'
                : '<li>Right-click the downloaded ZIP and choose <b>Extract All</b>. Keep that folder; do not delete it.</li><li>Type <b>chrome://extensions</b> in the address bar and press Enter.</li><li>Turn on <b>Developer mode</b> (top right).</li><li>Press <b>Load unpacked</b> and choose the <b>visadeskpro-extension</b> folder (the one with <b>manifest.json</b> inside).</li>')
            + '</ol><div class="mp-row"><button type="button" class="mp-btn alt" data-reload>I have done it</button></div>' + fallback);
    }

    function busy(step, text) {
        show('<p><strong>Step ' + step + ' of 2 — ' + (step === 1 ? 'e-visa' : 'visa information') + '</strong></p><p>' + text + '</p>');
    }

    function codeForm(step, r) {
        return new Promise(function (resolve) {
            show('<p><strong>Step ' + step + ' of 2 — ' + (step === 1 ? 'e-visa' : 'visa information') + '</strong></p>'
                + (r.message ? '<p style="color:#b91c1c">' + String(r.message).replace(/</g, '&lt;') + '</p>' : '')
                + '<form id="mpCode"><img class="mp-code" alt="Picture code"><label>Type the code in the picture<input class="mp-in" name="code" autocomplete="off" required></label>'
                + '<div class="mp-row"><button type="submit" class="mp-btn">Continue</button></div></form>');
            body.querySelector('img').src = r.image;
            var f = document.getElementById('mpCode'); f.code.focus();
            f.onsubmit = function (e) { e.preventDefault(); resolve(f.code.value); };
        });
    }

    function toFile(b64) {
        var bin = atob(b64), bytes = new Uint8Array(bin.length);
        for (var i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
        return new Blob([bytes], { type: 'application/pdf' });
    }

    async function lookup(step, kind, values, mine) {
        busy(step, 'Opening the official page…');
        var r = await ask({ action: 'start', kind: kind, values: values });
        while (mine === run) {
            if (r.step === 'done') { if (kind === 'evisa') { notIssued = r.issued === false; applicant = { photo: r.photo, application_date: r.application_date }; } return toFile(r.pdf); }
            if (r.step === 'captcha') {
                var code = await codeForm(step, r);
                if (mine !== run) break;
                busy(step, 'Searching…');
                r = await ask({ action: 'code', code: code });
            } else if (r.step === 'manual') {
                busy(step, r.message);
                r = await ask({ action: 'wait' });
            } else {
                throw new Error(r.message || 'The extension could not finish this search.');
            }
        }
        return null;
    }

    async function start(id) {
        var v = lookups[id], mine = ++run;
        if (!ready()) return install();
        var missing = Object.entries({ passport: 'Passport No', application_no: 'Application (MOFA) No', visa_no: 'Visa No', sponsor_id: 'Sponsor ID' })
            .filter(function (p) { return !v[p[0]]; }).map(function (p) { return p[1]; });
        if (missing.length) return show('<p>Add <b>' + missing.join(', ') + '</b> to this passenger’s HR record first.</p><div class="mp-row"><a class="mp-btn" href="' + @json(url('hr')) + '/' + id + '/edit">Open HR record</a></div>' + fallback);
        try {
            var evisa = await lookup(1, 'evisa', v, mine); if (!evisa) return;
            var enjaz = await lookup(2, 'enjaz', v, mine); if (!enjaz) return;
            busy(2, 'Making the file…');
            var form = new FormData(); form.append('evisa', evisa, 'evisa.pdf'); form.append('enjaz', enjaz, 'enjaz.pdf');
            if (applicant.photo) form.append('photo', applicant.photo);
            if (applicant.application_date) form.append('application_date', applicant.application_date);
            var res = await fetch(saveUrl + '/' + id + '/file', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: form });
            var json = await res.json();
            if (!res.ok) throw new Error(json.message || 'The file could not be saved.');
            show('<p><strong>The file is ready.</strong> Check it once before you submit it.</p>'
                + (notIssued ? '<p style="color:#b45309">The first part looks like the visa <b>application</b>, not an issued e-visa. If the visa is not issued yet, fetch again after it is.</p>' : '') + '<div class="mp-row"><button type="button" class="mp-btn alt" data-reload>Back to list</button><a class="mp-btn" target="_blank" href="' + json.url + '">Open file</a></div>');
        } catch (e) {
            if (mine !== run) return;
            show('<p style="color:#b91c1c">' + String(e.message).replace(/</g, '&lt;') + '</p><div class="mp-row"><button type="button" class="mp-btn" data-retry="' + id + '">Try again</button></div>' + fallback);
        }
    }

    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-mp],[data-retry],[data-edit],[data-close],[data-reload]');
        if (!t) return;
        if (t.dataset.mp || t.dataset.retry) start(t.dataset.mp || t.dataset.retry);
        else if (t.hasAttribute('data-reload')) location.reload();
        else if (t.hasAttribute('data-close')) t.closest('dialog').close();
        else {
            var f = edit.querySelector('form');
            f.action = t.dataset.url; f.passport.value = t.dataset.passport; f.second_party.value = t.dataset.second; f.first_party.value = t.dataset.first;
            edit.showModal();
        }
    });
    dlg.addEventListener('close', function () { run++; waiting = {}; post({ type: 'manpower', action: 'cancel', id: 'c' }); });
})();
</script>
