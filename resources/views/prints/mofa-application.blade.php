@php
    use App\Support\MofaDeclaration;
    $isPdf = ! empty($_pdf);
    $embed = ! empty($_embed);
    $fmt = fn ($d, $f) => $d ? $d->format($f) : "\u{00A0}";
    $v = fn ($x) => ($x === null || trim((string) $x) === '') ? "\u{00A0}" : $x;
    $items = MofaDeclaration::ITEMS;
    $first = array_shift($items);
    $title = 'MOFA Application '.($app->passport_no ?: $app->id);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
@unless($isPdf)
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    @font-face{font-family:'Tajawal';font-weight:500;src:url('{{ asset('fonts/Tajawal-Medium.ttf') }}') format('truetype');}
    @font-face{font-family:'Tajawal';font-weight:700;src:url('{{ asset('fonts/Tajawal-Bold.ttf') }}') format('truetype');}
    html,body{margin:0;background:#e9edf3}
    .toolbar{position:sticky;top:0;z-index:5;display:flex;gap:8px;align-items:center;padding:10px 16px;background:#0f172a;color:#fff;font:600 14px system-ui,sans-serif}
    .toolbar a,.toolbar button{background:#1e40af;color:#fff;border:0;border-radius:6px;padding:8px 14px;text-decoration:none;font:600 13px system-ui,sans-serif;cursor:pointer}
    .toolbar a.ghost{background:#334155}
    .sheet{width:210mm;min-height:297mm;margin:16px auto;background:#fff;padding:12mm 14mm;box-sizing:border-box;box-shadow:0 8px 30px rgba(0,0,0,.18)}
    @if(! empty($_embed)) html,body{background:#fff}.sheet{margin:0 auto;box-shadow:none} @endif
    @media print{html,body{background:#fff}.toolbar{display:none}.sheet{margin:0;box-shadow:none;width:auto;min-height:0;padding:0}@page{size:A4;margin:12mm 14mm}}
</style>
@endunless
<style>
    body, .doc { font-family: 'Tajawal', tajawal, sans-serif; color:#1d1d1f; }
    .doc { font-size: 12.7pt; }
    table { border-collapse: collapse; }
    .hdr { width:100%; }
    .hdr td { vertical-align: top; }
    .visano { font-size: 8.4pt; line-height: 1.15; text-align:center; font-family: Arial, Helvetica, sans-serif; }
    .appno { font-size: 11pt; line-height: 1.22; text-align:center; }
    .meta { width:100%; border-collapse: separate; border-spacing: 0 3.6pt; margin-top: 3pt; }
    .meta td { padding: 0; vertical-align: middle; }
    .meta td.lbl { text-align:right; font-weight:bold; font-size:7pt; color:#454577; padding:0 5pt 0 0; }
    .meta td.val { border:0.7pt solid #e3e3e3; padding: 3.2pt 5pt 3.2pt 5pt; font-size:9.4pt; line-height:11.5pt; }
    .dots { border-top:0.8pt dotted #b9b9b9; height:0; margin: 0; font-size:1pt; line-height:1pt; }
    .intro { font-size: 10.4pt; line-height: 14.4pt; margin: 3pt 0 11pt 0; }
    .box { border:0.7pt solid #f6ecd3; border-radius:4pt; padding: 9pt 11pt 7pt 11pt; margin: 0 0 14pt 30pt; font-weight:bold; font-size:12.7pt; line-height:19pt; }
    .item { margin-bottom:0.5pt; font-size:12.7pt; line-height:19pt; }
    .item .n { float:left; width:25pt; text-align:right; }
    .item .t { margin-left:29pt; }
    .sign { margin: 10pt 0 0 11pt; border-collapse: separate; border-spacing: 0 3.6pt; }
    .sign td.lbl { width: 70pt; text-align:right; font-weight:bold; font-size:7pt; color:#454577; padding-right:5pt; }
    .sign td.val { width: 166pt; height: 19pt; line-height:11.5pt; padding:3.2pt 5pt; border:0.7pt solid #e3e3e3; }
</style>
</head>
<body>
@unless($isPdf)
@unless($embed)
<div class="toolbar">
    <span>MOFA Application — {{ $v($app->name) }}</span>
    <span style="flex:1"></span>
    <a class="ghost" href="{{ $_backUrl }}">Back</a>
    <a class="ghost" href="{{ $_editUrl }}">Edit</a>
    @if($photoSrc || ! empty($_allowNoPhoto))
        <a href="{{ $_downloadUrl }}">Download PDF</a>
        <button type="button" onclick="window.print()">Print</button>
        @unless($photoSrc)<span style="background:#b45309;border-radius:6px;padding:7px 12px">No photo yet. Save this passport in ERP → MOFA Application to add it from Enjaz.</span>@endunless
    @else
        <span style="background:#b45309;border-radius:6px;padding:7px 12px;font:600 13px system-ui,sans-serif">Photo pending — fills automatically when you are logged in to Enjaz (PDF/Print unlock after that)</span>
    @endif
</div>
@endunless
<div class="sheet">
@endunless
<div class="doc">

<table class="hdr">
    <tr>
        @if(! empty($visaBarcodeSrc))
        <td style="width:44%;padding:15pt 0 0 9pt;">
            <table><tr>
                <td style="width:114pt;vertical-align:top;">@if($logoSrc)<img src="{{ $logoSrc }}" style="width:112pt;height:43pt;">@endif</td>
                <td style="width:100pt;vertical-align:top;text-align:center;padding-top:7pt;">
                    <div style="line-height:0;"><img src="{{ $visaBarcodeSrc }}" style="width:98pt;height:28pt;"></div>
                    <div class="visano" style="padding-top:2.5pt;">{{ $app->visa_no }}</div>
                    @if($app->visa_date)<div class="visano">Visa Date: {{ $app->visa_date }}</div>@endif
                </td>
            </tr></table>
        </td>
        @else
        <td style="width:33%;padding:15pt 0 0 9pt;">@if($logoSrc)<img src="{{ $logoSrc }}" style="width:112pt;height:43pt;">@endif</td>
        @endif
        <td style="width:{{ empty($visaBarcodeSrc) ? '34%' : '12%' }};text-align:center;padding-top:10pt;">@if($photoSrc)<img src="{{ $photoSrc }}" style="width:50pt;height:60pt;">@endif</td>
        <td style="width:{{ empty($visaBarcodeSrc) ? '33%' : '44%' }};text-align:center;padding-top:10pt;{{ empty($visaBarcodeSrc) ? '' : 'padding-left:56pt;' }}">
            <div class="appno">Application Number:<br>{{ $app->application_no }}</div>
            @if($barcodeSrc)<div style="padding-top:8pt;line-height:0;"><img src="{{ $barcodeSrc }}" style="width:112pt;height:22pt;"></div>@endif
            <div class="appno" style="padding-top:6pt;">Application Date:<br>{{ $fmt($app->application_date, 'Y/m/d') }}</div>
        </td>
    </tr>
</table>

<div class="dots" style="margin-top:8pt;">&nbsp;</div>

<table class="meta">
    <tr>
        <td class="lbl" style="width:85pt;">Saudi Mission in</td><td class="val" style="width:171pt;">{{ $v($app->saudi_mission) }}</td><td style="width:4pt;"></td>
        <td class="lbl" style="width:81pt;">Visa Type</td><td class="val">{{ $v($app->visa_type) }}</td>
    </tr>
    <tr>
        <td class="lbl">Number of Entries</td><td class="val">{{ $v($app->entries) }}</td><td></td>
        <td class="lbl">Sponsor Name</td><td class="val">{{ $app->sponsor_name ?: '.' }}</td>
    </tr>
    <tr>
        <td class="lbl">Arabic Name</td><td class="val" colspan="4" dir="ltr">{{ $v($app->arabic_name) }}</td>
    </tr>
    <tr>
        <td class="lbl">Name</td><td class="val" colspan="4">{{ $v($app->name) }}</td>
    </tr>
    <tr>
        <td class="lbl">Passport Number</td><td class="val">{{ $v($app->passport_no) }}</td><td></td>
        <td class="lbl">Passport Type</td><td class="val">{{ $v($app->passport_type) }}</td>
    </tr>
    <tr>
        <td class="lbl">Date of Expiry</td><td class="val">{{ $fmt($app->passport_expiry, 'd/m/Y') }}</td><td></td>
        <td class="lbl">Date of Birth</td><td class="val">{{ $fmt($app->date_of_birth, 'd/m/Y') }}</td>
    </tr>
    <tr>
        <td class="lbl">Place of Birth</td><td class="val">{{ $v($app->place_of_birth) }}</td><td></td>
        <td class="lbl">Current Nationality</td><td class="val">{{ $v($app->nationality) }}</td>
    </tr>
    <tr>
        <td class="lbl">Gender</td><td class="val">{{ $v($app->gender) }}</td><td></td>
        <td class="lbl">Occupation</td><td class="val">{{ $v($app->occupation) }}</td>
    </tr>
    <tr>
        <td class="lbl">Purpose</td><td class="val">{{ $v($app->purpose) }}</td><td></td><td></td><td></td>
    </tr>
</table>

<div class="dots">&nbsp;</div>

<div class="intro">{{ MofaDeclaration::INTRO }}</div>

<div class="box">{{ $first }}</div>

@foreach($items as $text)
    @php
        $num = preg_match('/^(\d+)\.\s+(.*)$/s', $text, $m) ? $m[1] : (string) ($loop->iteration + 1);
        $body = $m[2] ?? $text;
    @endphp
    <div class="item"><div class="n">{{ $num }}.</div><div class="t">{{ $body }}</div></div>
@endforeach

<table class="sign">
    <tr><td class="lbl">Full Name:</td><td class="val">&nbsp;</td></tr>
    <tr><td class="lbl">Signature:</td><td class="val">&nbsp;</td></tr>
    <tr><td class="lbl">Date:</td><td class="val">&nbsp;</td></tr>
</table>

</div>
@unless($isPdf)
</div>
@endunless
</body>
</html>
