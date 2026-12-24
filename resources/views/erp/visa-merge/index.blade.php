@extends('layouts.agency-app')
@section('title', 'Visa Enjaz file')
@section('content')
@include('erp.mofa-applications._styles')
<div class="ma" style="max-width:760px">
    <div class="ma-top">
        <div>
            <h1>Visa Enjaz file</h1>
            <div class="ma-sub">Joins the e-visa and the Enjaz visa page, and highlights this passenger's numbers. The files are not saved.</div>
        </div>
    </div>

    @if($errors->any())<div class="ma-card" style="border-color:#fecaca;background:#fef2f2;color:#991b1b">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('erp.visa-merge.store') }}" enctype="multipart/form-data" id="vmForm">
        @csrf
        <input type="hidden" name="marks"><input type="hidden" name="skip"><input type="hidden" name="name">
        <div class="ma-card">
            <div class="ma-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
                <div><label class="l" for="evisa">1. E-Visa PDF</label><input class="in" id="evisa" name="evisa" type="file" accept="application/pdf" required></div>
                <div><label class="l" for="enjaz">2. Enjaz visa page PDF</label><input class="in" id="enjaz" name="enjaz" type="file" accept="application/pdf" required></div>
            </div>
        </div>
        <div class="ma-card">
            <div class="ma-sub" style="margin:0 0 10px">Highlight (leave empty to skip)</div>
            <div class="ma-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
                <div><label class="l" for="t_passport">Passport No</label><input class="in term" id="t_passport" type="text" value="{{ $values['passport'] }}"></div>
                <div><label class="l" for="t_visa">Visa No</label><input class="in term" id="t_visa" type="text" value="{{ $values['visa_no'] }}"></div>
                <div><label class="l" for="t_sponsor">Sponsor ID</label><input class="in term" id="t_sponsor" type="text" value="{{ $values['sponsor_id'] }}"></div>
                <div><label class="l" for="t_rl">RL No</label><input class="in term" id="t_rl" type="text" value="{{ $values['rl_no'] }}"></div>
            </div>
        </div>
        <button type="submit" class="ma-btn primary">Make PDF</button>
        <div class="hint" id="vmMsg" role="status"></div>
    </form>
</div>
<script src="{{ asset('vendor/pdfjs/pdf.min.js') }}"></script>
<script>
(function () {
    var form = document.getElementById('vmForm'), msg = document.getElementById('vmMsg');
    if (!window.pdfjsLib) return;   // without the library the files are still joined, just not highlighted
    pdfjsLib.GlobalWorkerOptions.workerSrc = @json(asset('vendor/pdfjs/pdf.worker.min.js'));
    var clean = function (s) { return String(s).replace(/\s+/g, '').toUpperCase(); };

    async function isBlank(page) {
        var vp = page.getViewport({ scale: 0.25 }), c = document.createElement('canvas');
        c.width = vp.width; c.height = vp.height;
        var ctx = c.getContext('2d');
        await page.render({ canvasContext: ctx, viewport: vp, intent: 'print' }).promise;
        var d = ctx.getImageData(0, 0, c.width, c.height).data;
        for (var i = 0; i < d.length; i += 4) if (d[i + 3] > 0 && (d[i] < 245 || d[i + 1] < 245 || d[i + 2] < 245)) return false;
        return true;
    }

    async function scan(file, index, terms, marks, skip, found) {
        var doc = await pdfjsLib.getDocument({ data: await file.arrayBuffer(), isEvalSupported: false }).promise;
        for (var n = 1; n <= doc.numPages; n++) {
            var page = await doc.getPage(n), vp = page.getViewport({ scale: 1 });
            var text = await page.getTextContent();
            if (!text.items.length && await isBlank(page)) { skip.push({ file: index, page: n }); continue; }
            text.items.forEach(function (it) {
                var s = clean(it.str);
                terms.forEach(function (t) {
                    if (s.indexOf(t) === -1) return;
                    var m = pdfjsLib.Util.transform(vp.transform, it.transform), h = Math.hypot(m[2], m[3]);
                    marks.push({ file: index, page: n, x: (m[4] - 2) / vp.width, y: (m[5] - h) / vp.height, w: (it.width + 4) / vp.width, h: (h * 1.3) / vp.height });
                    found[t] = true;
                });
            });
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var terms = [...form.querySelectorAll('.term')].map(function (i) { return clean(i.value); }).filter(function (t) { return t.length >= 4; });
        var marks = [], skip = [], found = {};
        msg.textContent = 'Reading the files…';
        scan(form.evisa.files[0], 0, terms, marks, skip, found)
            .then(function () { return scan(form.enjaz.files[0], 1, terms, marks, skip, found); })
            .then(function () {
                var missing = terms.filter(function (t) { return !found[t]; });
                msg.textContent = missing.length ? 'PDF downloaded. Not found, so not highlighted: ' + missing.join(', ') : 'PDF downloaded.';
            })
            .catch(function () { marks = []; skip = []; msg.textContent = 'PDF downloaded without highlighting.'; })
            .then(function () {
                form.marks.value = JSON.stringify(marks); form.skip.value = JSON.stringify(skip);
                form.elements['name'].value = clean(document.getElementById('t_passport').value).replace(/[^A-Z0-9]/g, '');
                form.submit();
            });
    });
})();
</script>
@endsection
