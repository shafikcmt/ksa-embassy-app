<?php

namespace App\Services;

use Illuminate\Http\Response;

/** Draws the MofaPrintLayout shapes straight onto PDF pages, each at its measured position. */
class MofaPrintPdf
{
    private const MM = 25.4 / 72;

    public function __construct(private PdfGeneratorService $pdf) {}

    public function render(array $pages): string
    {
        $mpdf = $this->pdf->blank([
            'format' => [MofaPrintLayout::WIDTH * self::MM, MofaPrintLayout::HEIGHT * self::MM],
            'margin_top' => 0, 'margin_bottom' => 0, 'margin_left' => 0, 'margin_right' => 0,
            'default_font' => 'tajawal', 'autoScriptToLang' => false, 'autoLangToFont' => false,
        ]);
        $images = 0;
        $rgb = fn (string $hex) => array_map('hexdec', str_split(ltrim($hex, '#'), 2));

        foreach ($pages as $shapes) {
            $mpdf->AddPage();
            foreach ($shapes as $s) {
                $x = $s['x'] * self::MM;
                $y = $s['y'] * self::MM;

                if ($s['type'] === 'image') {
                    $name = 'mofa'.(++$images);
                    $mpdf->imageVars[$name] = base64_decode(substr($s['src'], strpos($s['src'], ',') + 1));
                    $mpdf->Image('var:'.$name, $x, $y, $s['w'] * self::MM, $s['h'] * self::MM);
                } elseif ($s['type'] === 'box') {
                    $w = $s['w'] * self::MM;
                    $h = $s['h'] * self::MM;
                    if ($s['fill']) {
                        $mpdf->SetFillColor(...$rgb($s['fill']));
                        $mpdf->Rect($x, $y, $w, $h, 'F');
                        continue;
                    }
                    $mpdf->SetDrawColor(...$rgb($s['stroke']));
                    $mpdf->SetLineWidth(0.75 * self::MM);
                    $s['radius'] ? $mpdf->RoundedRect($x, $y, $w, $h, $s['radius'] * self::MM, 'D') : $mpdf->Rect($x, $y, $w, $h, 'D');
                } elseif ($s['text'] !== '') {
                    $mpdf->SetFont($s['font'] === 'sans' ? 'freesans' : 'tajawal', $s['bold'] ? 'B' : '', $s['size']);
                    $mpdf->SetTextColor(...$rgb($s['color']));

                    // Arabic needs shaping and right-to-left order, which only the HTML writer does.
                    if (preg_match('/\p{Arabic}/u', $s['text'])) {
                        $mpdf->WriteFixedPosHTML('<div style="font-family:tajawalarabic;font-size:'.$s['size'].'pt;line-height:1;" dir="rtl" align="left">'.e($s['text']).'</div>',
                            $x, $y - $s['size'] * 0.85 * self::MM, $s['max'] * self::MM, $s['size'] * 1.6 * self::MM, 'auto');
                        continue;
                    }

                    $width = $mpdf->GetStringWidth($s['text']);
                    if ($s['max'] && $width > $s['max'] * self::MM) {       // long value: shrink to the box
                        $mpdf->SetFontSize($s['size'] * $s['max'] * self::MM / $width);
                        $width = $s['max'] * self::MM;
                    }
                    $mpdf->Text($s['anchor'] === 'middle' ? $x - $width / 2 : $x, $y, $s['text']);
                }
            }
        }

        return $mpdf->Output('', 'S');
    }

    public function download(array $pages, string $filename): Response
    {
        return response($this->render($pages), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
        ]);
    }
}
