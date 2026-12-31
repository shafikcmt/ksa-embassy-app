{{-- The install steps: used by the pop-up guide and the Help page, so there is one text to keep right. --}}
@php $storeUrl = \App\Support\SiteSettings::url('site_extension_url'); @endphp
<div class="xg-steps" lang="bn">
    @foreach(\App\Models\Tutorial::at(\App\Models\Tutorial::EXTENSION) as $video)
        <p style="margin:0 0 12px">@include('partials.video-link', ['text' => 'ভিডিও দেখুন: '.$video->title])</p>
    @endforeach
    @if($storeUrl)
        <p style="margin:0 0 6px"><a class="xg-btn" href="{{ $storeUrl }}" target="_blank" rel="noopener noreferrer">Chrome Web Store থেকে install করুন</a></p>
        <p class="xg-muted">Store থেকে না হলে নিচের নিয়মে করুন:</p>
    @endif
    <div data-xg-new>
        <ol>
            <li><a class="xg-btn" href="{{ route('erp.mofa-applications.extension.download') }}">Extension ডাউনলোড করুন (ZIP)</a></li>
            <li>ডাউনলোড হওয়া ZIP ফাইলে <b>right-click → Extract All</b> করুন। ফোল্ডারটা এমন জায়গায় রাখুন যেখান থেকে মুছে যাবে না (যেমন Documents)।</li>
            <li>নতুন ট্যাব খুলে address bar-এ এই লিংকটা paste করে <b>Enter</b> চাপুন:
                <span class="xg-copy"><code>chrome://extensions</code><button type="button" data-xg-copy="chrome://extensions">Copy</button></span>
                <span class="xg-muted">নিরাপত্তার কারণে Chrome এই লিংকে সরাসরি ক্লিক করতে দেয় না। Microsoft Edge হলে লিখুন <code>edge://extensions</code></span></li>
            <li>পেজের <b>Developer mode</b> চালু করুন (Chrome-এ উপরে ডান পাশে)।</li>
            <li><b>Load unpacked</b> চাপুন, তারপর extract করা <b>visadeskpro-extension</b> ফোল্ডারটা দেখিয়ে দিন (যার ভেতরে <b>manifest.json</b> আছে)।</li>
            <li>VisaDeskPro-র পেজে ফিরে এসে পেজটা <b>reload</b> করুন।</li>
        </ol>
    </div>
    <div data-xg-update hidden>
        <ol>
            <li><a class="xg-btn" href="{{ route('erp.mofa-applications.extension.download') }}">নতুন version ডাউনলোড করুন (ZIP)</a></li>
            <li>ZIP ফাইলে <b>right-click → Extract All</b> করে আগের extension ফোল্ডারের ফাইলগুলো নতুন ফাইল দিয়ে replace করুন।</li>
            <li>address bar-এ paste করুন: <span class="xg-copy"><code>chrome://extensions</code><button type="button" data-xg-copy="chrome://extensions">Copy</button></span></li>
            <li><b>VisaDeskPro Autofill</b>-এর নিচের গোল <b>reload</b> চিহ্নে চাপুন, তারপর এই পেজ reload করুন।</li>
        </ol>
    </div>
    <p class="xg-note">প্রতিটা কম্পিউটারের browser-এ <b>একবার</b> install করলেই হবে। HR, Manpower ও MOFA Application সব জায়গায় ওই একটাই কাজ করবে।</p>
</div>
@once
<style>
    .xg-steps{font-size:14.5px;line-height:1.65}
    .xg-steps ol{margin:0;padding-left:22px;list-style:decimal}
    .xg-steps li{margin-bottom:10px}
    .xg-steps code{background:#f1f5f9;border-radius:5px;padding:2px 7px;font-size:13.5px;color:#0f172a}
    .xg-btn{display:inline-block;border:0;border-radius:9px;background:#1d4ed8;color:#fff!important;padding:8px 16px;font:inherit;font-weight:600;text-decoration:none;cursor:pointer}
    .xg-btn:hover{background:#1e40af}
    .xg-btn.alt{background:#f1f5f9;color:#0f172a!important}
    .xg-copy{display:inline-flex;gap:6px;align-items:center;margin:4px 0}
    .xg-copy button{border:1px solid #cbd5e1;border-radius:7px;background:#fff;color:#0f172a;padding:2px 10px;font:inherit;font-size:13px;cursor:pointer}
    .xg-muted{display:block;color:#64748b;font-size:13px}
    .xg-note{margin:12px 0 0;border-radius:10px;background:#ecfdf5;color:#065f46;padding:9px 13px}
</style>
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-xg-copy]');
    if (!b) return;
    var done = function () { b.textContent = 'Copied ✓'; setTimeout(function () { b.textContent = 'Copy'; }, 1800); };
    var old = function () {      // no clipboard access: select the text so Ctrl+C works
        var r = document.createRange(); r.selectNodeContents(b.previousElementSibling);
        var s = getSelection(); s.removeAllRanges(); s.addRange(r);
        try { if (document.execCommand('copy')) done(); } catch (x) { /* the text stays selected */ }
    };
    if (navigator.clipboard) navigator.clipboard.writeText(b.dataset.xgCopy).then(done, old); else old();
});
</script>
@endonce
