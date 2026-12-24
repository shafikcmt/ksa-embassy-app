// Small extras for the signed-in pages: a loading bar between pages and counting-up dashboard numbers.
(function () {
    var bar = document.createElement('div'), timer;
    bar.id = 'uiBar';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    function stop() { bar.classList.remove('on'); }
    // Downloads do not leave the page, so the bar always gives up by itself.
    function start() { bar.classList.add('on'); clearTimeout(timer); timer = setTimeout(stop, 6000); }
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || a.target || a.hasAttribute('download')) return;
        if (a.origin !== location.origin || a.getAttribute('href').charAt(0) === '#' || /download|export|csv|pdf|zip/i.test(a.pathname)) return;
        start();
    });
    document.addEventListener('submit', function (e) { if (!e.defaultPrevented && !e.target.target && e.target.method !== 'dialog') start(); });
    window.addEventListener('pageshow', stop);

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('main .text-2xl.font-extrabold, main .text-2xl.font-bold').forEach(function (el) {
        var text = el.textContent.trim();
        if (el.children.length || el.hasAttribute('x-text') || !/^\d{1,6}$/.test(text) || +text < 2) return;
        var end = +text, from = performance.now();
        el.textContent = '0';
        (function step(now) {
            var t = Math.min(1, Math.max(0, now - from) / 600);
            el.textContent = String(Math.round(end * (1 - Math.pow(1 - t, 3))));
            if (t < 1) requestAnimationFrame(step);
        })(from);
        setTimeout(function () { el.textContent = text; }, 800);   // a background tab pauses frames
    });
})();
