<?php

namespace Tests\Feature;

use App\Services\VisaMergeService;
use Mpdf\Mpdf;
use Tests\TestCase;

class VisaMergeTest extends TestCase
{
    private function sample(int $pages): string
    {
        $pdf = new Mpdf(['tempDir' => storage_path('app/mpdf-tmp')]);
        foreach (range(1, $pages) as $n) {
            $pdf->AddPage();
            $pdf->WriteHTML('<p>Sample page '.$n.'</p>');
        }
        $path = tempnam(sys_get_temp_dir(), 'vm').'.pdf';
        file_put_contents($path, $pdf->Output('', 'S'));

        return $path;
    }

    public function test_files_are_joined_and_blank_pages_left_out(): void
    {
        $bytes = app(VisaMergeService::class)->merge(
            [$this->sample(1), $this->sample(3)],
            [['file' => 1, 'page' => 1, 'x' => 0.1, 'y' => 0.1, 'w' => 0.2, 'h' => 0.02]],
            [['file' => 1, 'page' => 3]],
        );
        $out = tempnam(sys_get_temp_dir(), 'vm').'.pdf';
        file_put_contents($out, $bytes);

        $this->assertSame(3, (new Mpdf(['tempDir' => storage_path('app/mpdf-tmp')]))->setSourceFile($out));
    }
}
