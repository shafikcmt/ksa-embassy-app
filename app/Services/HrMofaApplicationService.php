<?php

namespace App\Services;

use App\Models\HrProfile;
use App\Models\MofaApplication;

/**
 * Print data for the MOFA Application of one HR record. A saved ERP MOFA Application
 * for the same passport is used as it is (it holds the Enjaz photo); otherwise the
 * page is filled from the HR record without saving anything.
 */
class HrMofaApplicationService
{
    public const PDF_OPTIONS = [
        'margin_top' => 10, 'margin_bottom' => 10.5, 'margin_left' => 14, 'margin_right' => 14, 'default_font' => 'tajawal',
    ];

    public function __construct(
        private MofaApplicationLookup $lookup,
        private MofaPhotoService $photos,
        private BarcodeService $barcode,
    ) {}

    public function printData(HrProfile $hr): array
    {
        $agencyId = (int) $hr->agency_id;
        $hr->loadMissing(['passport', 'visa']);
        $passport = trim((string) $hr->passport?->passport_number);

        $app = MofaApplication::forAgency($agencyId)
            ->when($passport !== '', fn ($q) => $q->where('passport_no', $passport), fn ($q) => $q->where('hr_profile_id', $hr->id))
            ->latest('id')->first()
            ?? new MofaApplication(array_merge(
                MofaApplication::DEFAULTS,
                $this->lookup->find($agencyId, $passport, known: $hr)['fields'],
            ));

        return [
            'app'            => $app,
            'photoSrc'       => $this->photos->dataUri($app->photo_path, $agencyId),
            'barcodeSrc'     => $this->barcode->make($app->application_no),
            'visaBarcodeSrc' => $this->barcode->make($app->visa_no),
            'logoSrc'        => self::logoSrc(),
        ];
    }

    public static function logoSrc(): ?string
    {
        $file = public_path('images/mofa/mofa-logo.png');

        return is_file($file) ? 'data:image/png;base64,'.base64_encode(file_get_contents($file)) : null;
    }
}
