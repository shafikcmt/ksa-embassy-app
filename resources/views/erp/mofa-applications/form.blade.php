@extends('layouts.erp-app')
@section('title', $app->exists ? 'Edit MOFA Application' : 'New MOFA Application')
@section('content')
@include('partials.extension-guide')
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
        ['visa_date', 'Visa Date (Hijri, e.g. 1448/04/17)', 'text'],
    ];
@endphp
<div class="ma">
    <div class="ma-top">
        <div>
            <h1>{{ $app->exists ? 'Edit MOFA Application' : 'New MOFA Application' }}</h1>
            <div class="ma-sub">Enter a Passport, Visa or Sponsor ID and press Check.</div>
        </div>
        <a class="ma-btn" href="{{ route('erp.mofa-applications.index') }}"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    @if($errors->any())<div class="ma-card" style="border-color:#fecaca;background:#fef2f2;color:#991b1b">Please fix the highlighted fields.</div>@endif

    <form method="POST" id="maForm"
          action="{{ $app->exists ? route('erp.mofa-applications.update', $app) : route('erp.mofa-applications.store') }}"
          data-check="{{ route('erp.mofa-applications.check') }}">
        @csrf
        @if($app->exists) @method('PUT') @endif
        <input type="hidden" name="hr_profile_id" id="hr_profile_id" value="{{ old('hr_profile_id', $app->hr_profile_id) }}">
        <input type="hidden" name="mofa_entry_id" id="mofa_entry_id" value="{{ old('mofa_entry_id', $app->mofa_entry_id) }}">
        <input type="hidden" name="photo_data" id="photo_data" value="">
        <input type="hidden" name="application_id" value="{{ $app->id }}">
        
        <div class="ma-card">
            <div class="lookup">
                <div><label class="l" for="lk_passport">Passport No</label><input class="in" id="lk_passport" type="text" value="{{ $v('passport_no') }}" autocomplete="off" placeholder="e.g. A01745822"></div>
                <div><label class="l" for="visa_no">Visa No</label><input class="in" id="visa_no" name="visa_no" type="text" value="{{ $v('visa_no') }}" autocomplete="off"></div>
                <div><label class="l" for="sponsor_id">Sponsor ID</label><input class="in" id="sponsor_id" name="sponsor_id" type="text" value="{{ $v('sponsor_id') }}" autocomplete="off"></div>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <button type="button" class="ma-btn" id="btnFetch">Check</button>
                </div>
            </div>
            <div class="hint" id="lkMsg" role="status">@error('photo_data'){{ $message }}@enderror @error('photo'){{ $message }}@enderror</div>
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
                <button type="submit" class="ma-btn primary">Save</button>
                <button type="button" class="ma-btn" id="btnPreview">Preview</button>
                <a class="ma-btn" href="{{ route('erp.mofa-applications.index') }}">Cancel</a>
            </div>
        </div>
    </form>

    <div class="ma-card" id="pvCard" style="padding:0;overflow:hidden">
        <iframe id="pvFrame" title="Application preview" style="width:100%;border:0;display:block;height:1200px;background:#fff"></iframe>
    </div>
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

    var photoGot = false, fetchBtn = document.getElementById('btnFetch');
        function ids() { return { passport_no: lkPassport.value.trim(), visa_no: document.getElementById('visa_no').value.trim(), sponsor_id: document.getElementById('sponsor_id').value.trim() }; }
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
        fetchBtn.disabled = true; msg.textContent = 'Checking…';
        var notes = [];
        fromRecords().then(function (found) { if (found) notes.push('your records'); }).catch(function () {})
            .then(fromEnjaz)
            .then(function (res) {
                if (res.skipped) { notes.push('(Photo needs Enjaz: install the extension (Help & Tutorials) and log in to Enjaz)'); return; }
                if (!res.ok) { notes.push('(Enjaz: ' + (res.message || 'no data') + ')'); return; }
                applyFields({ fields: res.fields, sources: Object.keys(res.fields || {}).reduce(function (a, k) { a[k] = 'Enjaz'; return a; }, {}) });
                if (res.photo) setPhotoData(res.photo);
                notes.unshift('Enjaz');
            })
            .then(function () {
                msg.textContent = notes.length ? 'Filled from ' + notes.join(' · ') + '.' : 'Nothing found.';
            })
            .finally(function () { fetchBtn.disabled = false; });
    });

    // ── Photo: only ever set by the Enjaz fetch (hidden field; shown inside the preview) ──
    var data = document.getElementById('photo_data');
    @if($app->photo_path) photoGot = true; @endif
    function setPhotoData(dataUrl) { data.value = dataUrl; photoGot = true; refreshPreview(); }

    // ── Live preview: the same 3-page layout as the PDF ──
    var frame = document.getElementById('pvFrame'), pvTimer = null;
    function refreshPreview() {
        clearTimeout(pvTimer);
        pvTimer = setTimeout(function () {
            var fd = new FormData(form); fd.delete('_method');
            fetch('{{ route('erp.mofa-applications.preview') }}', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
                .then(function (r) { return r.ok ? r.text() : ''; })
                .then(function (html) { if (html) frame.srcdoc = html; });
        }, 250);
    }
    frame.addEventListener('load', function () {
        try { var h = frame.contentDocument.documentElement.scrollHeight; if (h > 300) frame.style.height = (h + 4) + 'px'; } catch (e) {}
    });
    form.addEventListener('input', refreshPreview); form.addEventListener('change', refreshPreview);
    document.getElementById('btnPreview').addEventListener('click', refreshPreview);
    refreshPreview();
})();
</script>
@endsection
