<?php

namespace App\Services;

use Mpdf\Mpdf;
use Smalot\PdfParser\Parser;

/**
 * "Manpower PDF": the officially downloaded e-visa + the saved Enjaz visa page as one file,
 * with the passenger's numbers highlighted. Pages are imported as they are; nothing is stored.
 */
class VisaMergeService
{
    /**
     * @param  array<int,string>  $paths  PDF files, in output order
     * @param  array<int,array{file:int,page:int,x:float,y:float,w:float,h:float}>  $marks  boxes as fractions of the page
     * @param  array<int,array{file:int,page:int}>  $skip  blank pages to leave out
     */
    /**
     * Pages with no text at all (the official site can print an empty sheet carrying only its
     * watermark), as $skip entries for merge(). A file with no text on any page (a scan) is kept whole.
     *
     * @param  array<int,string>  $paths
     * @return array<int,array{file:int,page:int}>
     */
    public function textlessPages(array $paths): array
    {
        $skip = [];
        foreach (array_values($paths) as $file => $path) {
            try {
                $pages = (new Parser())->parseFile($path)->getPages();
                $empty = [];
                foreach (array_values($pages) as $i => $page) {
                    if (trim($page->getText()) === '') {
                        $empty[] = ['file' => $file, 'page' => $i + 1];
                    }
                }
                if (count($empty) < count($pages)) {
                    array_push($skip, ...$empty);
                }
            } catch (\Throwable $e) {
                report($e);   // unreadable here: keep every page, merge() decides
            }
        }

        return $skip;
    }

    public function merge(array $paths, array $marks = [], array $skip = []): string
    {
        $temp = storage_path('app/mpdf-tmp');
        if (! is_dir($temp)) {
            mkdir($temp, 0755, true);
        }
        $pdf = new Mpdf(['mode' => 'utf-8', 'tempDir' => $temp]);
        $skipped = array_map(fn ($s) => $s['file'].':'.$s['page'], $skip);

        foreach (array_values($paths) as $file => $path) {
            $count = $pdf->setSourceFile($path);
            for ($page = 1; $page <= $count; $page++) {
                if (in_array($file.':'.$page, $skipped, true)) {
                    continue;
                }
                $template = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($template);
                $pdf->AddPageByArray([
                    'orientation' => $size['width'] > $size['height'] ? 'L' : 'P',
                    'sheet-size'  => [$size['width'], $size['height']],
                ]);
                $pdf->useTemplate($template);

                $pdf->SetAlpha(0.35);
                $pdf->SetFillColor(255, 230, 0);
                foreach ($marks as $m) {
                    if ($m['file'] === $file && $m['page'] === $page) {
                        $pdf->Rect($m['x'] * $size['width'], $m['y'] * $size['height'], $m['w'] * $size['width'], $m['h'] * $size['height'], 'F');
                    }
                }
                $pdf->SetAlpha(1);
            }
        }

        return $pdf->Output('', 'S');
    }
}
