@extends('layouts.erp-app')
@section('title', $app->exists ? 'Edit MOFA Application' : 'New MOFA Application')
@section('content')
@include('erp.mofa-applications._styles')
@php
    $v = fn ($k, $d = '') => old($k, $app->{$k} ?? ($prefill[$k] ?? $d));
    $d = fn ($k) => old($k, $app->{$k} ? $app->{$k}->format('Y-m-d') : '');
    $fields = [
        // key, label, type, span, list
        ['application_no', 'Application Number', 'text'],
        ['application_date', 'Application Date', 'date'],
        ['status', 'Status', 'status'],
        ['saudi_mission', 'Saudi Mission in', 'text'],
        ['visa_type', 'Visa Type', 'text'],
        ['entries', 'Number of Entries', 'text'],
        ['sponsor_name', 'Sponsor Name', 'text'],
        ['arabic_name', 'Arabic Name', 'text', 'rtl'],
        ['name', 'Name *', 'text'],
        ['passport_no', 'Passport Number *', 'text'],
        ['passport_type', 'Passport Type', 'text'],
        ['passport_expiry', 'Date of Expiry', 'date'],
        ['date_of_birth', 'Date of Birth', 'date'],
        ['place_of_birth', 'Place of Birth', 'text'],
        ['nationality', 'Current Nationality', 'text'],
        ['gender', 'Gender', 'gender'],
        ['occupation', 'Occupation', 'text'],
        ['purpose', 'Purpose', 'text'],
    ];
@endphp
<div class="ma">
    <div class="ma-top">
        <div>
            <h1>{{ $app->exists ? 'Edit MOFA Application' : 'New MOFA Application' }}</h1>
            <div class="ma-sub">Type a passport / visa / sponsor ID and press <b>Check</b> to pre-fill from your records. Every field stays editable.</div>
        </div>
        <a class="ma-btn" href="{{ route('erp.mofa-applications.index') }}"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    @if($errors->any())<div class="ma-card" style="border-color:#fecaca;background:#fef2f2;color:#991b1b">Please fix the highlighted fields.</div>@endif

    <form method="POST" enctype="multipart/form-data" id="maForm"
          action="{{ $app->exists ? route('erp.mofa-applications.update', $app) : route('erp.mofa-applications.store') }}"
          data-check="{{ route('erp.mofa-applications.check') }}">
        @csrf
        @if($app->exists) @method('PUT') @endif
        <input type="hidden" name="hr_profile_id" id="hr_profile_id" value="{{ old('hr_profile_id', $app->hr_profile_id) }}">
        <input type="hidden" name="mofa_entry_id" id="mofa_entry_id" value="{{ old('mofa_entry_id', $app->mofa_entry_id) }}">
        <input type="hidden" name="photo_data" id="photo_data" value="">
        <input type="hidden" name="remove_photo" id="remove_photo" value="0">

        <div class="ma-card">
            <div class="lookup">
                <div><label class="l" for="lk_passport">Passport No</label><input class="in" id="lk_passport" type="text" value="{{ $v('passport_no') }}" autocomplete="off" placeholder="e.g. A01745822"></div>
                <div><label class="l" for="visa_no">Visa No</label><input class="in" id="visa_no" name="visa_no" type="text" value="{{ $v('visa_no') }}" autocomplete="off"></div>
                <div><label class="l" for="sponsor_id">Sponsor ID</label><input class="in" id="sponsor_id" name="sponsor_id" type="text" value="{{ $v('sponsor_id') }}" autocomplete="off"></div>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <button type="button" class="ma-btn primary" id="btnFetch"><i class="bi bi-cloud-download"></i> Fetch details &amp; photo</button>
                </div>
            </div>
            <div class="hint" id="lkMsg" role="status">Enter any one of Passport / Visa / Sponsor ID and press Fetch. Details and the photo are filled automatically — review, edit if needed, then Save.</div>
            <div id="fetchSummary" class="hint" style="display:none;margin-top:8px"></div>
        </div>

        <div class="ma-card">
            <div class="photo">
                <div>
                    <div class="photo-box" id="photoBox" style="cursor:default">
                        @if($app->photo_path)<img id="photoImg" src="{{ route('erp.mofa-applications.photo', $app) }}" alt="Photo">@else<span id="photoEmpty">Photo comes<br>automatically</span>@endif
                    </div>
                    <input type="file" name="photo" id="photoFile" accept="image/jpeg,image/png,image/webp" style="display:none">
                    @error('photo')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div style="flex:1;min-width:220px">
                    <strong>Candidate photo</strong>
                    <div class="hint" id="photoHint">The photo is fetched automatically from Enjaz together with the details (needs the VisaDeskPro extension). It is cropped to 4:5 automatically.</div>
                    <div class="hint" style="margin-top:8px">Photo did not come? <a href="#" id="photoPick">Add it manually</a> <span id="photoClearWrap" style="display:none">· <a href="#" id="photoClear" style="color:#b91c1c">Remove</a></span></div>
                </div>
            </div>
        </div>

        <div class="ma-card">
            <div class="ma-grid">
                @foreach($fields as $f)
                    @php [$key, $label, $type] = $f; $span = in_array($key, ['arabic_name', 'name']) ? 'span3' : ''; @endphp
                    <div class="{{ $span }}">
                        <label class="l" for="f_{{ $key }}">{{ $label }}<span class="src" data-src="{{ $key }}"></span></label>
                        @if($type === 'status')
                            <select class="in" id="f_{{ $key }}" name="status">
                                @foreach(['draft' => 'Draft', 'ready' => 'Ready'] as $sv => $sl)<option value="{{ $sv }}" @selected($v('status', 'draft') === $sv)>{{ $sl }}</option>@endforeach
                            </select>
                        @elseif($type === 'gender')
                            <select class="in" id="f_{{ $key }}" name="gender">
                                <option value="">—</option>
                                @foreach(['Male', 'Female'] as $g)<option value="{{ $g }}" @selected($v('gender') === $g)>{{ $g }}</option>@endforeach
                            </select>
                        @elseif($type === 'date')
                            <input class="in" id="f_{{ $key }}" type="date" name="{{ $key }}" value="{{ $d($key) }}">
                        @else
                            <input class="in" id="f_{{ $key }}" type="text" name="{{ $key }}" value="{{ $v($key) }}" @if(($f[3] ?? '') === 'rtl') dir="rtl" style="font-size:16px" @endif @if($key === 'passport_no') autocomplete="off" @endif>
                        @endif
                        @error($key)<div class="err">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </div>
            <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">
                <button type="submit" class="ma-btn primary"><i class="bi bi-check2"></i> Save</button>
                <a class="ma-btn" href="{{ route('erp.mofa-applications.index') }}">Cancel</a>
            </div>
        </div>
    </form>
</div>
@include('erp.mofa-applications._bridge')
<script>
(function () {
    var form = document.getElementById('maForm'), msg = document.getElementById('lkMsg');
    var lkPassport = document.getElementById('lk_passport'), fPassport = document.getElementById('f_passport_no');
    var autoKeys = {};   // fields filled by lookup: may be overwritten by the next lookup

    // Keep the lookup passport box and the form's Passport Number in step.
    lkPassport.addEventListener('input', function () { fPassport.value = lkPassport.value.toUpperCase(); });
    fPassport.addEventListener('input', function () { lkPassport.value = fPassport.value; });

    function setField(key, value, source) {
        var el = document.getElementById('f_' + key) || document.getElementById(key);
        if (!el || value === undefined || value === null || value === '') return;
        // Never overwrite something the user typed themselves.
        if (el.value && !autoKeys[key]) return;
        el.value = value; el.classList.add('auto'); autoKeys[key] = true;
        var tag = form.querySelector('[data-src="' + key + '"]'); if (tag && source) tag.textContent = '· ' + source;
        el.addEventListener('input', function once() { el.classList.remove('auto'); delete autoKeys[key]; if (tag) tag.textContent = ''; el.removeEventListener('input', once); });
    }
    function applyFields(res) {
        Object.keys(res.fields || {}).forEach(function (k) { setField(k, res.fields[k], (res.sources || {})[k]); });
        if (res.hr_profile_id) document.getElementById('hr_profile_id').value = res.hr_profile_id;
        if (res.mofa_entry_id) document.getElementById('mofa_entry_id').value = res.mofa_entry_id;
    }

    var photoGot = false, fetchBtn = document.getElementById('btnFetch'), summary = document.getElementById('fetchSummary');
    var shown = ['name','arabic_name','passport_no','passport_expiry','date_of_birth','place_of_birth','nationality','gender','occupation','visa_no','sponsor_id','sponsor_name'];
    function ids() { return { passport_no: lkPassport.value.trim(), visa_no: document.getElementById('visa_no').value.trim(), sponsor_id: document.getElementById('sponsor_id').value.trim() }; }
    function showSummary(photo) {
        var ok = [], miss = [];
        shown.forEach(function (k) { var el = document.getElementById('f_' + k) || document.getElementById(k); if (!el) return; var lbl = (form.querySelector('label[for="' + el.id + '"]') || {}).childNodes; var name = lbl && lbl[0] ? lbl[0].textContent.trim() : k; (el.value ? ok : miss).push(name); });
        summary.style.display = '';
        summary.innerHTML = '<span style="color:#15803d">✔ Fetched: ' + ok.join(', ') + '</span>' + (miss.length ? '<br><span style="color:#b45309">✖ Missing (please fill): ' + miss.join(', ') + '</span>' : '') + '<br>' + (photo ? '<span style="color:#15803d">✔ Photo fetched</span>' : '<span style="color:#b45309">✖ Photo not found — add it manually below</span>');
    }
    function fromRecords() {
        var q = new URLSearchParams(ids());
        return fetch(form.dataset.check + '?' + q, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (res) { applyFields(res); return res.found; });
    }
    function fromEnjaz() {
        if (!(window.VDP && window.VDP.state.connected)) return Promise.resolve({ skipped: true });
        return window.VDP.fetchFromEnjaz(ids());
    }
    fetchBtn.addEventListener('click', function () {
        var p = ids();
        if (!p.passport_no && !p.visa_no && !p.sponsor_id) { msg.textContent = 'Enter a passport, visa or sponsor ID first.'; return; }
        fetchBtn.disabled = true; msg.textContent = 'Fetching… (your records, then Enjaz)'; summary.style.display = 'none';
        var notes = [];
        fromRecords().then(function (found) { if (found) notes.push('your records'); }).catch(function () {})
            .then(fromEnjaz)
            .then(function (res) {
                if (res.skipped) { notes.push('(Enjaz skipped: extension not connected — see the list page)'); return; }
                if (!res.ok) { notes.push('(Enjaz: ' + (res.message || 'no data') + ')'); return; }
                applyFields({ fields: res.fields, sources: Object.keys(res.fields || {}).reduce(function (a, k) { a[k] = 'Enjaz'; return a; }, {}) });
                if (res.photo) setPhotoData(res.photo);
                notes.unshift('Enjaz');
            })
            .then(function () {
                msg.textContent = notes.length ? 'Done — ' + notes.join(' · ') + '. Review below, edit if needed, then Save.' : 'Nothing found.';
                showSummary(photoGot);
            })
            .finally(function () { fetchBtn.disabled = false; });
    });

    // ── Photo: automatic; manual add is only a fallback ─────────────────────
    var box = document.getElementById('photoBox'), file = document.getElementById('photoFile'), data = document.getElementById('photo_data'), clearWrap = document.getElementById('photoClearWrap');
    if (document.getElementById('photoImg')) { photoGot = true; clearWrap.style.display = ''; }
    function showPreview(src) { box.innerHTML = '<img id="photoImg" alt="Photo" src="' + src + '">'; document.getElementById('remove_photo').value = '0'; photoGot = true; clearWrap.style.display = ''; }
    function setPhotoData(dataUrl) { data.value = dataUrl; file.value = ''; showPreview(dataUrl); }
    function takeFile(f) {
        if (!f || !/^image\/(jpeg|png|webp)$/.test(f.type)) { msg.textContent = 'Please choose a JPG, PNG or WEBP image.'; return; }
        var dt = new DataTransfer(); dt.items.add(f); file.files = dt.files; data.value = '';
        var r = new FileReader(); r.onload = function () { showPreview(r.result); }; r.readAsDataURL(f);
    }
    document.getElementById('photoPick').addEventListener('click', function (e) { e.preventDefault(); file.click(); });
    file.addEventListener('change', function () { takeFile(file.files[0]); });
    document.getElementById('photoClear').addEventListener('click', function (e) {
        e.preventDefault(); file.value = ''; data.value = ''; photoGot = false; clearWrap.style.display = 'none';
        document.getElementById('remove_photo').value = '1';
        box.innerHTML = '<span id="photoEmpty">Photo comes<br>automatically</span>';
    });
})();
</script>
@endsection
