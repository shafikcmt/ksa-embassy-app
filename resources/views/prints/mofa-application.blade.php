{{-- MOFA Application on screen: the same shapes, at the same positions, as the PDF (MofaPrintLayout). --}}
@php
    $embed = ! empty($_embed);
    $pages = app(\App\Services\MofaPrintLayout::class)->pages($app, $photoSrc, $logoSrc, ! empty($visaBarcodeSrc));
    if (! empty($_page)) { $pages = array_intersect_key($pages, [$_page => true]); }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MOFA Application {{ $app->passport_no ?: $app->id }}</title>
<style>
    @font-face{font-family:'Tajawal';font-weight:500;src:url('{{ asset('fonts/Tajawal-Medium.ttf') }}') format('truetype');}
    @font-face{font-family:'Tajawal';font-weight:700;src:url('{{ asset('fonts/Tajawal-Bold.ttf') }}') format('truetype');}
    html,body{margin:0;background:{{ $embed ? '#fff' : '#e9edf3' }}}
    .toolbar{position:sticky;top:0;z-index:5;display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:10px 16px;background:#0f172a;color:#fff;font:600 14px system-ui,sans-serif}
    .toolbar a,.toolbar button{background:#1e40af;color:#fff;border:0;border-radius:6px;padding:8px 14px;text-decoration:none;font:600 13px system-ui,sans-serif;cursor:pointer}
    .toolbar a.ghost{background:#334155}
    .sheet{display:block;width:594.96pt;max-width:100%;height:auto;margin:{{ $embed ? '0 auto' : '16px auto' }};background:#fff;box-shadow:{{ $embed ? 'none' : '0 8px 30px rgba(0,0,0,.18)' }}}
    text{font-family:'Tajawal',sans-serif;white-space:pre}
    text.sans{font-family:Helvetica,Arial,sans-serif}
    @media print{
        @page{size:A4;margin:0}
        html,body{background:#fff}.toolbar{display:none}
        .sheet{margin:0;box-shadow:none;width:594.96pt;max-width:none;height:841.5pt;break-after:page}
        .sheet:last-of-type{break-after:auto}
    }
</style>
</head>
<body>
@unless($embed)
<div class="toolbar">
    <span>MOFA Application — {{ $app->name }}</span>
    <span style="flex:1"></span>
    <a class="ghost" href="{{ $_backUrl }}">Back</a>
    <a class="ghost" href="{{ $_editUrl }}">Edit</a>
    @if(! $photoSrc && ! empty($_photoUrl))
        <button type="button" id="phBtn" style="background:#047857">ছবি আনুন · Fetch photo</button>
    @endif
    @if($photoSrc || ! empty($_allowNoPhoto))
        <a href="{{ $_downloadUrl }}">Download PDF</a>
        <button type="button" onclick="window.print()">Print</button>
        @unless($photoSrc)<span style="background:#b45309;border-radius:6px;padding:7px 12px">No photo yet</span>@endunless
    @else
        <span style="background:#b45309;border-radius:6px;padding:7px 12px;font:600 13px system-ui,sans-serif">Photo pending — PDF/Print unlock after the photo arrives</span>
    @endif
</div>
@if(! $photoSrc && ! empty($_photoUrl))
    @include('prints.partials.fetch-photo')
@endif
@endunless
@foreach($pages as $shapes)
<svg class="sheet" viewBox="0 0 594.96 841.92" xmlns="http://www.w3.org/2000/svg">
@foreach($shapes as $s)
@if($s['type'] === 'image')
    <image x="{{ $s['x'] }}" y="{{ $s['y'] }}" width="{{ $s['w'] }}" height="{{ $s['h'] }}" preserveAspectRatio="none" href="{{ $s['src'] }}"/>
@elseif($s['type'] === 'box')
    <rect x="{{ round($s['x'], 3) }}" y="{{ $s['y'] }}" width="{{ round($s['w'], 3) }}" height="{{ $s['h'] }}" rx="{{ $s['radius'] }}" fill="{{ $s['fill'] ?: 'none' }}" @if($s['stroke']) stroke="{{ $s['stroke'] }}" stroke-width="0.75" @else shape-rendering="crispEdges" @endif/>
@elseif($s['text'] !== '')
    <text x="{{ $s['x'] }}" y="{{ $s['y'] }}" font-size="{{ $s['size'] }}" font-weight="{{ $s['bold'] ? 700 : 500 }}" fill="{{ $s['color'] }}" text-anchor="{{ $s['anchor'] }}" @if($s['font'] === 'sans') class="sans" @endif @if($s['max'] && mb_strlen($s['text']) * $s['size'] * 0.55 > $s['max']) textLength="{{ $s['max'] }}" lengthAdjust="spacingAndGlyphs" @endif>{{ $s['text'] }}</text>
@endif
@endforeach
</svg>
@endforeach
</body>
</html>
