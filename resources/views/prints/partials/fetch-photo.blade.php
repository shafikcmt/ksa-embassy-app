{{-- One click: the extension opens the official visa lookup, the agent types its picture code,
     and the applicant's photo is saved to this application. The extension must be installed. --}}
@php
    $lookup = ['passport' => (string) $app->passport_no, 'nationality' => (string) $app->nationality,
        'visa_type' => (string) $app->visa_type, 'mission' => (string) $app->saudi_mission];
@endphp
<dialog id="phDlg" style="border:0;border-radius:14px;padding:20px;width:min(400px,calc(100vw - 32px));font:500 14px/1.5 system-ui,sans-serif;box-shadow:0 24px 60px rgba(15,23,42,.3)">
    <div id="phBody" aria-live="polite"></div>
    <form method="dialog" style="text-align:right;margin-top:12px"><button style="border:0;background:none;color:#64748b;cursor:pointer">Close</button></form>
</dialog>
<script>
(function () {
    var values = @json($lookup);
    var saveUrl = @json($_photoUrl), csrf = @json(csrf_token());
    var download = @json(route('erp.mofa-applications.extension.download'));
    var dlg = document.getElementById('phDlg'), body = document.getElementById('phBody');
    var version = null, waiting = {}, run = 0;

    function post(msg) { msg.vdp = 'page'; window.postMessage(msg, location.origin); }
    window.addEventListener('message', function (e) {
        if (e.source !== window || !e.data || e.data.vdp !== 'ext') return;
        if (e.data.type === 'pong') version = e.data.version || '0';
        if (e.data.type === 'result' && waiting[e.data.id]) { waiting[e.data.id](e.data); delete waiting[e.data.id]; }
    });
    post({ type: 'ping' }); setTimeout(function () { if (!version) post({ type: 'ping' }); }, 700);

    function ask(msg) {
        return new Promise(function (resolve) {
            msg.type = 'manpower'; msg.id = 'p' + Date.now() + Math.random().toString(36).slice(2, 7);
            waiting[msg.id] = resolve; post(msg);
        });
    }
    function say(text, color) {
        var p = document.createElement('p'); p.textContent = text; if (color) p.style.color = color;
        body.replaceChildren(p); if (!dlg.open) dlg.showModal();
    }
    function code(r) {
        return new Promise(function (resolve) {
            say(r.message || 'Type the code in the picture.', r.message ? '#b91c1c' : null);
            body.insertAdjacentHTML('beforeend', '<p style="color:#64748b;margin:0">Passport <b></b></p>');
            body.lastElementChild.querySelector('b').textContent = values.passport;
            body.insertAdjacentHTML('beforeend', '<form><img alt="Picture code" style="display:block;margin:8px auto;max-width:100%;min-width:180px"><input name="code" autocomplete="off" required style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px"><button style="margin-top:10px;width:100%;padding:10px;border:0;border-radius:8px;background:#1d4ed8;color:#fff;font-weight:600;cursor:pointer">Continue</button></form>');
            var f = body.querySelector('form'); f.querySelector('img').src = r.image; f.code.focus();
            f.onsubmit = function (e) { e.preventDefault(); resolve(f.code.value); };
        });
    }

    async function start() {
        var mine = ++run;
        if (!version || version.localeCompare('0.3.5', undefined, { numeric: true }) < 0) {
            say(version ? 'Update the VisaDeskPro extension, then reload this page.' : 'Add the VisaDeskPro extension on this computer, then reload this page.');
            body.insertAdjacentHTML('beforeend', '<p><a href="' + download + '">Download extension</a></p>' + (version ? '<ol><li>Extract the ZIP and replace the files in your old extension folder.</li><li>Open <b>chrome://extensions</b> and press the reload arrow on “VisaDeskPro Autofill”.</li></ol>' : ''));
            return;
        }
        if (!values.passport) return say('Add the Passport No to this record first.', '#b91c1c');
        say('Opening the official page…');
        var r = await ask({ action: 'start', kind: 'applicant', values: values });
        while (mine === run) {
            if (r.step === 'captcha') {
                var typed = await code(r); if (mine !== run) return;
                say('Searching…'); r = await ask({ action: 'code', code: typed });
            } else if (r.step === 'manual') {
                say(r.message); r = await ask({ action: 'wait' });
            } else break;
        }
        if (mine !== run) return;
        if (r.step !== 'done') return say(r.message || 'The extension could not finish this search.', '#b91c1c');
        if (!r.photo) return say('The official page did not give a photo for this application.', '#b91c1c');
        say('Saving the photo…');
        var res = await fetch(saveUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ photo: r.photo, application_date: r.application_date || null }) });
        if (!res.ok) return say('The photo could not be saved.', '#b91c1c');
        location.reload();
    }

    document.getElementById('phBtn').addEventListener('click', function () {
        start().catch(function () { say('Something went wrong. Try again.', '#b91c1c'); });
    });
    dlg.addEventListener('close', function () { run++; waiting = {}; post({ type: 'manpower', action: 'cancel', id: 'c' }); });
})();
</script>
