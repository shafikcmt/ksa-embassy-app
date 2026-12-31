<?php

namespace App\Services;

use App\Models\MofaApplication;
use App\Support\MofaPrintText;
use Picqer\Barcode\Types\TypeCode128;
use Picqer\Barcode\Types\TypeCode128B;

/**
 * The 3-page MOFA Application as a list of shapes at exact positions (PDF points, y = baseline
 * for text), measured from the reference printout. The screen (SVG) and the PDF both draw this
 * list, so they cannot differ.
 */
class MofaPrintLayout
{
    public const WIDTH = 594.96;
    public const HEIGHT = 841.92;

    private const BLACK = '#000000';
    private const LABEL = '#403f68';
    private const BORDER = '#eeeeee';

    /** @return array<int, list<array<string,mixed>>> page number => shapes */
    public function pages(MofaApplication $app, ?string $photoSrc, ?string $logoSrc, bool $visaHeader): array
    {
        $pages = [];
        foreach (MofaPrintText::PAGES as $n => $rows) {
            $pages[$n] = [];
            foreach ($rows as [$x, $y, $size, $bold, $style, $text]) {
                $pages[$n][] = $this->text($x, $y, $size, $text, $bold, $style === 'label' ? self::LABEL : self::BLACK);
            }
        }

        $p = &$pages[1];
        if ($logoSrc) {
            $p[] = $this->image(51, 45, 116.25, 45, $logoSrc);
        }
        if ($photoSrc) {
            $p[] = $this->image(273, 45, 50.25, 60, $photoSrc);
        }
        if ($visaHeader && filled($app->visa_no)) {
            array_push($p, ...$this->barcode((string) $app->visa_no, new TypeCode128(), 170.15, 62.45, 97.2, 28.8));
            $p[] = $this->text(218.75, 100.83, 9.6, (string) $app->visa_no, anchor: 'middle', font: 'sans');
            if ($app->visa_date) {
                $p[] = $this->text(218.75, 112.83, 9.6, 'Visa Date: '.$app->visa_date, anchor: 'middle', font: 'sans');
            }
        }

        // Right-hand block, centred on the same axis as in the reference.
        $p[] = $this->text(470.35, 55.5, 12.75, 'Application Number:', anchor: 'middle');
        $p[] = $this->text(470.35, 68.25, 12.75, (string) $app->application_no, anchor: 'middle');
        if (filled($app->application_no)) {
            array_push($p, ...$this->barcode((string) $app->application_no, new TypeCode128B(), 414, 74.25, 112.5, 22.5));
        }
        $p[] = $this->text(470.35, 111, 12.75, 'Application Date:', anchor: 'middle');
        $p[] = $this->text(470.35, 123.75, 12.75, (string) $app->application_date?->format('Y/m/d'), anchor: 'middle');

        // The two dotted rules.
        foreach ([131.25, 345] as $y) {
            for ($x = 39.75; $x <= 555.75; $x += 1.5) {
                $p[] = $this->box($x, $y, 0.75, 0.75, fill: '#cccccc');
            }
        }

        // Value boxes: rows 23.25pt apart; [left value, right value] or one full-width value.
        $date = fn ($d) => (string) $d?->format('d/m/Y');
        $grid = [
            [$app->saudi_mission, $app->visa_type],
            [$app->entries, ''],     // Sponsor Name stays blank on the printout (owner, 2026-12-31)
            [$app->arabic_name],
            [$app->name],
            [$app->passport_no, $app->passport_type],
            [$date($app->passport_expiry), $date($app->date_of_birth)],
            [$app->place_of_birth, $app->nationality],
            [$app->gender, $app->occupation],
            [$app->purpose, false],
        ];
        foreach ($grid as $i => $row) {
            $top = 136.12 + $i * 23.25;
            $base = 147.75 + $i * 23.25;
            $full = count($row) === 1;
            foreach ($row as $col => $value) {
                if ($value === false) {
                    continue;
                }
                $x = $col ? 384.37 : 126.37;
                $w = $full ? 429.75 : ($col ? 171.75 : 171);
                $p[] = $this->box($x, $top, $w, 18, stroke: self::BORDER);
                $p[] = $this->text($col ? 388.73 : 130.37, $base, 10.5, trim((string) $value), max: $w - 8);
            }
        }

        // The highlighted declaration box.
        $p[] = $this->box(70.12, 383.62, 486, 278.25, stroke: '#faebcc', radius: 3);
        unset($p);

        // Signature boxes on the last page.
        foreach ([198.37, 220.87, 243.37] as $top) {
            $pages[3][] = $this->box(121.12, $top, 176.25, 18, stroke: self::BORDER);
        }

        return $pages;
    }

    private function text(float $x, float $y, float $size, string $text, bool $bold = false, string $color = self::BLACK,
        string $anchor = 'start', string $font = 'tajawal', ?float $max = null): array
    {
        return ['type' => 'text'] + compact('x', 'y', 'size', 'text', 'bold', 'color', 'anchor', 'font', 'max');
    }

    private function box(float $x, float $y, float $w, float $h, ?string $fill = null, ?string $stroke = null, float $radius = 0): array
    {
        return ['type' => 'box'] + compact('x', 'y', 'w', 'h', 'fill', 'stroke', 'radius');
    }

    private function image(float $x, float $y, float $w, float $h, string $src): array
    {
        return ['type' => 'image'] + compact('x', 'y', 'w', 'h', 'src');
    }

    /** Barcode as filled bars stretched to exactly $w x $h. */
    private function barcode(string $code, TypeCode128 $type, float $x, float $y, float $w, float $h): array
    {
        try {
            $data = $type->getBarcode($code);
        } catch (\Throwable) {      // a character Code 128 cannot carry
            return [];
        }
        $unit = $w / $data->getWidth();
        $at = 0;
        $bars = [];
        foreach ($data->getBars() as $bar) {
            if ($bar->isBar()) {
                $bars[] = $this->box($x + $at * $unit, $y, $bar->getWidth() * $unit, $h, fill: self::BLACK);
            }
            $at += $bar->getWidth();
        }

        return $bars;
    }
}
