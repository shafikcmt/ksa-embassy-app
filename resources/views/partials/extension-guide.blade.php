{{--
    The one place that knows whether the browser extension is on this computer. HR, Manpower and
    MOFA pages all ask it, so an extension installed once is recognised everywhere.
      VDPExtension.ready()      -> Promise<bool>  installed and new enough (waits for a slow start)
      VDPExtension.open(html)   -> the install / update guide (optional extra html under it)
    Pass ['banner' => false] to leave out the "not installed" strip.
--}}
@once
@include('partials.video-player')
<style>
    #xgDlg{width:min(600px,calc(100vw - 32px));max-height:calc(100vh - 32px);border:0;border-radius:16px;padding:0;margin:auto;color:#0f172a;background:#fff;box-shadow:0 24px 60px rgba(15,23,42,.3);font-family:'Plus Jakarta Sans','Hind Siliguri',system-ui,sans-serif}
    #xgDlg::backdrop{background:rgba(15,23,42,.55)}
    #xgDlg .xg-h{position:sticky;top:0;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 20px;border-bottom:1px solid #e2e8f0;background:#fff}
    #xgDlg .xg-h h2{margin:0;font-size:17px;font-weight:700}
    #xgDlg .xg-h button{border:0;background:none;color:#64748b;font-size:26px;line-height:1;cursor:pointer;padding:4px 8px}
    #xgDlg .xg-b{padding:18px 20px}
    #xgDlg .xg-f{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
    .xg-bar{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin-bottom:14px;border:1px solid #fde68a;border-radius:12px;background:#fffbeb;color:#78350f;padding:10px 14px;font-size:14px;line-height:1.5}
    .xg-bar[hidden]{display:none}
    .xg-bar span{flex:1 1 260px}
    .xg-bar .xg-x{border:0;background:none;color:#92400e;font-size:20px;line-height:1;cursor:pointer;padding:4px 6px}
    @media print{.xg-bar{display:none!important}}
</style>
@if($banner ?? true)
<div class="xg-bar" id="xgBar" lang="bn" hidden>
    <span><b id="xgBarTitle"></b> ছবি আর Visa Enjaz ফাইল নিজে থেকে আনতে এটা লাগে।</span>
    <button type="button" class="xg-btn" data-xg-open>কীভাবে করবেন দেখুন</button>
    <button type="button" class="xg-x" data-xg-hide aria-label="Hide for 7 days" title="Hide for 7 days">×</button>
</div>
@endif
<dialog id="xgDlg" aria-labelledby="xgTitle">
    <div class="xg-h"><h2 id="xgTitle">VisaDeskPro extension install</h2><button type="button" data-xg-close aria-label="Close">×</button></div>
    <div class="xg-b">
        @include('partials.extension-steps')
        <div id="xgExtra"></div>
        <div class="xg-f"><button type="button" class="xg-btn alt" data-xg-close>পরে করব</button><button type="button" class="xg-btn" data-xg-reload>করেছি, পেজ reload করুন</button></div>
    </div>
</dialog>
<script>
(function () {
    var NEEDED = '0.3.5';          // the oldest version every feature works with
    var HIDE = 'vdp_ext_hide', dlg = document.getElementById('xgDlg'), bar = document.getElementById('xgBar');
    var version = null, waiting = [];

    function fresh() { return !!version && version.localeCompare(NEEDED, undefined, { numeric: true }) >= 0; }
    function ping() { window.postMessage({ vdp: 'page', type: 'ping' }, location.origin); }
    window.addEventListener('message', function (e) {
        if (e.source !== window || !e.data || e.data.vdp !== 'ext' || (e.data.type !== 'pong' && e.data.type !== 'connected')) return;
        version = e.data.version || version || '0';
        waiting.splice(0).forEach(function (f) { f(); });
        if (bar && fresh()) bar.hidden = true;
    });
    // The extension may still be waking up: only silence for four seconds means "not installed".
    function ready() {
        if (version) return Promise.resolve(fresh());
        return new Promise(function (resolve) {
            var t = setInterval(ping, 400);
            var end = function () { clearInterval(t); clearTimeout(stop); resolve(fresh()); };
            var stop = setTimeout(end, 4000);
            waiting.push(end); ping();
        });
    }
    function open(extra) {
        dlg.querySelector('[data-xg-new]').hidden = !!version;
        dlg.querySelector('[data-xg-update]').hidden = !version;
        document.getElementById('xgTitle').textContent = version ? 'VisaDeskPro extension update করুন' : 'VisaDeskPro extension install করুন';
        document.getElementById('xgExtra').innerHTML = typeof extra === 'string' ? extra : '';
        if (!dlg.open) dlg.showModal();
    }
    function hidden() { try { return +localStorage.getItem(HIDE) > Date.now(); } catch (e) { return false; } }

    document.addEventListener('click', function (e) {
        var t = e.target.closest && e.target.closest('[data-xg-open],[data-xg-close],[data-xg-reload],[data-xg-hide]');
        if (!t) return;
        if (t.hasAttribute('data-xg-open')) open();
        else if (t.hasAttribute('data-xg-close')) dlg.close();
        else if (t.hasAttribute('data-xg-reload')) location.reload();
        else { bar.hidden = true; try { localStorage.setItem(HIDE, Date.now() + 7 * 864e5); } catch (x) { /* private mode */ } }
    });

    window.VDPExtension = { ready: ready, open: open };
    // Phones cannot run it, so they are not told to install it.
    if (bar && !hidden() && !/Android|iPhone|iPad|Mobile/i.test(navigator.userAgent)) {
        ready().then(function (ok) {
            if (ok) return;
            document.getElementById('xgBarTitle').textContent = version ? 'VisaDeskPro extension পুরোনো, update করুন।' : 'এই browser-এ VisaDeskPro extension নেই।';
            bar.hidden = false;
        });
    }
})();
</script>
@endonce
