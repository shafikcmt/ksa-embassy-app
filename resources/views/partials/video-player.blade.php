{{-- Links with data-video play in this window; without JavaScript (or for other sites) they open in a new tab. --}}
@once
<style>
    #vpDlg{width:min(900px,calc(100vw - 32px));border:0;border-radius:14px;padding:0;margin:auto;background:#0f172a;color:#fff;overflow:hidden}
    #vpDlg::backdrop{background:rgba(15,23,42,.7)}
    #vpDlg .vp-h{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 16px;font:600 15px/1.4 inherit}
    #vpDlg .vp-h button{border:0;background:none;color:#fff;font-size:26px;line-height:1;cursor:pointer;padding:4px 8px}
    #vpDlg iframe{display:block;width:100%;aspect-ratio:16/9;border:0;background:#000}
    .vp-link{display:inline-flex;align-items:center;gap:7px;border:1px solid #fecaca;border-radius:999px;background:#fff;padding:5px 13px;color:#b91c1c;font-size:13.5px;font-weight:600;line-height:1.5;text-decoration:none}
    .vp-link:hover{background:#fef2f2}
    @media print{.vp-link,.vp-row{display:none!important}}
</style>
<dialog id="vpDlg" aria-labelledby="vpTitle">
    <div class="vp-h"><span id="vpTitle"></span><button type="button" aria-label="Close video">×</button></div>
    <iframe title="Tutorial video" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
</dialog>
<script>
(function () {
    var d = document.getElementById('vpDlg'), f = d.querySelector('iframe');
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[data-video]');
        if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        document.getElementById('vpTitle').textContent = a.dataset.title || '';
        f.src = a.dataset.video + '?autoplay=1&rel=0';
        d.showModal();
    });
    d.querySelector('button').onclick = function () { d.close(); };
    d.addEventListener('close', function () { f.removeAttribute('src'); });
})();
</script>
@endonce
