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
                    <button type="button" class="ma-btn primary" id="btnCheck"><i class="bi bi-search"></i> Check</button>
                    <button type="button" class="ma-btn blue" id="btnEnjaz" style="display:none" title="Uses the extension and your own logged-in Enjaz tab"><i class="bi bi-cloud-download"></i> Fetch from Enjaz</button>
                </div>
            </div>
            <div class="hint" id="lkMsg" role="status"></div>
        </div>

        <div class="ma-card">
            <div class="photo">
                <div>
                    <div class="photo-box" id="photoBox" tabindex="0" title="Click, drop an image, or press Ctrl+V to paste">
                        @if($app->photo_path)<img id="photoImg" src="{{ route('erp.mofa-applications.photo', $app) }}" alt="Photo">@else<span id="photoEmpty">Click, drop<br>or paste photo</span>@endif
                    </div>
                    <input type="file" name="photo" id="photoFile" accept="image/jpeg,image/png,image/webp" capture="user" style="display:none">
                    @error('photo')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div style="flex:1;min-width:220px">
                    <strong>Candidate photo</strong>
                    <div class="hint">Passport-style photo. It is cropped to 4:5 and resized automatically. JPG / PNG / WEBP, up to 6 MB.</div>
                    <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap">
                        <button type="button" class="ma-btn" id="photoPick"><i class="bi bi-upload"></i> Upload / camera</button>
                        <button type="button" class="ma-btn danger" id="photoClear"><i class="bi bi-x-lg"></i> Remove</button>
                    </div>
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

    document.getElementById('btnCheck').addEventListener('click', function () {
        var btn = this, q = new URLSearchParams({ passport_no: lkPassport.value, visa_no: document.getElementById('visa_no').value, sponsor_id: document.getElementById('sponsor_id').value });
        if (!lkPassport.value && !document.getElementById('visa_no').value && !document.getElementById('sponsor_id').value) { msg.textContent = 'Enter a passport, visa or sponsor ID first.'; return; }
        btn.disabled = true; msg.textContent = 'Checking your records…';
        fetch(form.dataset.check + '?' + q, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (res) {
                applyFields(res);
                msg.textContent = res.found ? 'Filled from: ' + Object.values(res.sources).filter(function (x, i, a) { return a.indexOf(x) === i; }).join(' + ') + '. Please review.' : 'Nothing found in your records — fill the fields manually or use “Fetch from Enjaz”.';
            })
            .catch(function () { msg.textContent = 'Lookup failed. Please try again.'; })
            .finally(function () { btn.disabled = false; });
    });

    // Fetch from Enjaz via the extension (only when installed + connected)
    var enjazBtn = document.getElementById('btnEnjaz');
    function syncEnjaz() { enjazBtn.style.display = (window.VDP && window.VDP.state.connected) ? '' : 'none'; }
    window.addEventListener('vdp-state', syncEnjaz); syncEnjaz();
    enjazBtn.addEventListener('click', function () {
        var params = { passport_no: lkPassport.value.trim(), visa_no: document.getElementById('visa_no').value.trim(), sponsor_id: document.getElementById('sponsor_id').value.trim() };
        if (!params.passport_no && !params.visa_no && !params.sponsor_id) { msg.textContent = 'Enter a passport, visa or sponsor ID first.'; return; }
        enjazBtn.disabled = true; msg.textContent = 'Asking your logged-in Enjaz tab…';
        window.VDP.fetchFromEnjaz(params).then(function (res) {
            if (!res.ok) { msg.textContent = res.message || 'Could not read the result from Enjaz.'; return; }
            applyFields({ fields: res.fields, sources: Object.keys(res.fields || {}).reduce(function (a, k) { a[k] = 'Enjaz'; return a; }, {}) });
            if (res.photo) setPhotoData(res.photo);
            msg.textContent = 'Filled from Enjaz. Please review before saving.';
        }).finally(function () { enjazBtn.disabled = false; });
    });

    // ── Photo: click / drop / paste / camera ───────────────────────────────
    var box = document.getElementById('photoBox'), file = document.getElementById('photoFile'), data = document.getElementById('photo_data');
    function showPreview(src) { box.innerHTML = '<img id="photoImg" alt="Photo" src="' + src + '">'; document.getElementById('remove_photo').value = '0'; }
    function setPhotoData(dataUrl) { data.value = dataUrl; file.value = ''; showPreview(dataUrl); }
    function takeFile(f) {
        if (!f || !/^image\/(jpeg|png|webp)$/.test(f.type)) { msg.textContent = 'Please choose a JPG, PNG or WEBP image.'; return; }
        var dt = new DataTransfer(); dt.items.add(f); file.files = dt.files; data.value = '';
        var r = new FileReader(); r.onload = function () { showPreview(r.result); }; r.readAsDataURL(f);
    }
    box.addEventListener('click', function () { file.click(); });
    document.getElementById('photoPick').addEventListener('click', function () { file.click(); });
    file.addEventListener('change', function () { takeFile(file.files[0]); });
    ['dragenter', 'dragover'].forEach(function (ev) { box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.remove('drag'); }); });
    box.addEventListener('drop', function (e) { takeFile(e.dataTransfer.files[0]); });
    document.addEventListener('paste', function (e) {
        var items = (e.clipboardData || {}).items || [];
        for (var i = 0; i < items.length; i++) if (items[i].type.indexOf('image/') === 0) { takeFile(items[i].getAsFile()); e.preventDefault(); return; }
    });
    document.getElementById('photoClear').addEventListener('click', function () {
        file.value = ''; data.value = ''; document.getElementById('remove_photo').value = '1';
        box.innerHTML = '<span id="photoEmpty">Click, drop<br>or paste photo</span>';
    });
})();
</script>
@endsection
