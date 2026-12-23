{{-- Manpower (BMET) employment agreement, English and Arabic. Clause wording is copied from the
     owner's reference screenshot; signature places are left blank for the real signature and seal. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Employment Agreement {{ $passport }}</title>
<style>
    @font-face{font-family:ksaroboto;font-weight:400;src:url('{{ asset('fonts/Roboto-Medium.ttf') }}') format('truetype')}
    @font-face{font-family:ksaroboto;font-weight:700;src:url('{{ asset('fonts/Roboto-Bold.ttf') }}') format('truetype')}
    @font-face{font-family:xbriyaz;src:url('{{ asset('fonts/XBRiyaz.ttf') }}') format('truetype')}
    html,body{margin:0;background:#e9edf3;color:#111;font:10.5pt/1.5 ksaroboto,Arial,sans-serif}
    .toolbar{padding:10px 16px;text-align:right;background:#0f172a}
    .toolbar button{background:#1d4ed8;color:#fff;border:0;border-radius:6px;padding:8px 18px;font:600 13px system-ui,sans-serif;cursor:pointer}
    .sheet{box-sizing:border-box;width:210mm;min-height:296mm;margin:16px auto;padding:16mm 14mm;background:#fff}
    h1{margin:0 0 8mm;text-align:center;font-weight:400;font-size:22pt}
    table{width:100%;border-collapse:collapse}
    td{vertical-align:top;padding:2pt 0}
    .ar{font-family:xbriyaz,'DejaVu Sans',sans-serif;direction:rtl;text-align:right}
    .value{text-align:center;font-weight:700}
    .clauses td{padding:4pt 0}
    .clauses .en{width:58%;padding-right:10pt}
    .sign{margin-top:22mm}
    @media print{@page{size:A4;margin:0}html,body{background:#fff}.toolbar{display:none}.sheet{margin:0}}
</style>
</head>
<body>
<div class="toolbar"><button type="button" onclick="window.print()">Print / Save PDF</button></div>
<div class="sheet">
    <h1>EMPLOYMENT AGREEMENT</h1>
    <table>
        @foreach([
            ['1st Party:', $firstParty, 'الطرف الاول'],
            ['2nd Party:', $secondParty, 'الطرف الثاني'],
            ['Passport No:', $passport, 'جواز سفر'],
            ['Nationality:', $nationality, 'جنسية'],
            ['Profession:', $profession, 'مهنة'],
        ] as [$en, $value, $ar])
        <tr><td style="width:20%">{{ $en }}</td><td class="value">{{ $value }}</td><td class="ar" style="width:20%">{{ $ar }} :</td></tr>
        @endforeach
    </table>

    <table class="clauses" style="margin-top:6mm">
        @foreach([
            ["That the 1st party shall pay to the 2nd party a monthly salary of {$salary} SR. plus overtime accordingly to Saudi Labour Law.",
             "ان الطرف الاول يدفع الطرف الثاني راتب شهري {$salary} ريال سعودي بالاضافة حسب القانون العامل المملكة العربية السعودية."],
            ['That 1st party should provide 2nd parties free medical, free single accommodation and free food facilities during the period of contract in the Kingdom of Saudi Arabia.',
             'يلتزم الطرف الاول الطلب السكن الاطراف الثاني مجانا خلال مدة المملكة العربية .'],
            ['That the 1st party shall provide free transportation from resident to the work site.',
             'يلتزم باطرف الاول النقل للطرف الثاني من السكن محل العمل مجانا.'],
            ['The period of contract is of 2 (two) years.',
             'ان مدة العقد سنتان.'],
            ['That the 1st party shall bear the passage cost from Dhaka to K.S.A and back to Dhaka for joining the service and the return ticket would provide after completion this agreement.',
             'حيث الطرف الاول يدفع نصف قيمة التذكيرة خطوط الجوية للطرف الثاني من داكا الي المملكة المباشرة العمل وتنكيرية العودة الي داكا وبعد انتهاء مدة'],
            ['Daily working hours shall be 8 hours.',
             'ساعات العمل يكون 8 ساعات يوميا.'],
            ['That this agreement shall come in effect from the date of arrival of 2nd party in the Kingdom of Saudi Arabia.',
             'حيث ان هذا العقد يعتبر بعد وصول الطرف الثاني في المملكة العربية السعودية.'],
            ['That this 2nd party should undertake to abide by the instruction and rules enforced in the Kingdom of Saudi Arabia.',
             'حيث ان الطرف الثاني لجميع التعليمات والقرار الساري المفعول في المملكة العربية السعودية.'],
            ['That the any other terms and conditions not mentioned in the demand letter shall be following as per Saudi Labour Laws.',
             'حيث ان اي شرط لم يذكر في ورقة الطلب يعمل حسب القانون العامل المملكة العربية السعودية.'],
        ] as [$en, $ar])
        <tr><td class="en">{{ $loop->iteration }}. {{ $en }}</td><td class="ar">{{ $loop->iteration }}. {{ $ar }}</td></tr>
        @endforeach
    </table>

    <table class="sign"><tr><td>Signature of the first party</td><td style="text-align:right">Signature of the second party</td></tr></table>
</div>
</body>
</html>
