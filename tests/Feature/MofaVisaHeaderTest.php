<?php

namespace Tests\Feature;

use App\Models\MofaApplication;
use Tests\TestCase;

class MofaVisaHeaderTest extends TestCase
{
    public function test_hijri_date_is_normalised_and_gregorian_is_rejected(): void
    {
        $this->assertSame('1448/04/17', MofaApplication::hijriDate('1448-4-17'));
        $this->assertSame('1448/04/17', MofaApplication::hijriDate('17/04/1448'));
        $this->assertSame('1448/04/17', MofaApplication::hijriDate('١٤٤٨/٠٤/١٧'));
        $this->assertNull(MofaApplication::hijriDate('2026-11-01'));
        $this->assertNull(MofaApplication::hijriDate('1448/13/01'));
        $this->assertNull(MofaApplication::hijriDate(null));
    }

    public function test_header_shows_visa_barcode_and_date_only_when_there_is_a_visa_number(): void
    {
        $render = fn (array $attrs, ?string $barcode) => view('prints.mofa-application', [
            'app' => new MofaApplication($attrs), 'photoSrc' => null, 'barcodeSrc' => null,
            'visaBarcodeSrc' => $barcode, 'logoSrc' => null, '_embed' => true,
        ])->render();

        $with = $render(['visa_no' => '1300000001', 'visa_date' => '1448/04/17'], 'data:image/png;base64,AAAA');
        $this->assertStringContainsString('1300000001', $with);
        $this->assertStringContainsString('Visa Date: 1448/04/17', $with);

        $this->assertStringNotContainsString('Visa Date:', $render(['visa_date' => '1448/04/17'], null));
    }
}
