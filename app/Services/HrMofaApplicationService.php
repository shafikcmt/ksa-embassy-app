<?php

namespace App\Services;

use App\Models\HrProfile;
use App\Models\MofaApplication;
use Illuminate\Http\Response;

/**
 * Print data for the MOFA Application of one HR record. A saved ERP MOFA Application
 * for the same passport is used as it is (it holds the Enjaz photo); otherwise the
 * page is filled from the HR record without saving anything.
 */
class HrMofaApplicationService
{
    public function __construct(
        private MofaApplicationLookup $lookup,
        private MofaPhotoService $photos,
        private BarcodeService $barcode,
        private MofaPrintLayout $layout,
        private MofaPrintPdf $pdf,
    ) {}

    public function printData(HrProfile $hr): array
    {
        $agencyId = (int) $hr->agency_id;
        $hr->loadMissing(['passport', 'visa']);
        $passport = trim((string) $hr->passport?->passport_number);

        $app = MofaApplication::forAgency($agencyId)
            ->when($passport !== '', fn ($q) => $q->where('passport_no', $passport), fn ($q) => $q->where('hr_profile_id', $hr->id))
            ->latest('id')->first();
        $fields = $this->lookup->find($agencyId, $passport, known: $hr)['fields'];

        if (! $app) {
            $app = new MofaApplication(array_merge(MofaApplication::DEFAULTS, $fields));
        } else {
            // HR is the master of an automatic draft; anything a person saved is only topped up.
            foreach ($fields as $key => $value) {
                if ($app->source === 'hr' || ! filled($app->{$key})) {
                    $app->{$key} = $value;      // for this printout only, not saved
                }
            }
        }

        return [
            'app'            => $app,
            'photoSrc'       => $this->photos->dataUri($app->photo_path, $agencyId),
            'barcodeSrc'     => $this->barcode->make($app->application_no),
            'visaBarcodeSrc' => $this->barcode->make($app->visa_no),
            'logoSrc'        => self::logoSrc(),
        ];
    }

    /**
     * Drafts for HR records that have a passport but no MOFA Application yet, so the browser
     * extension has something to fill from Enjaz. A deleted application is not brought back.
     */
    public function createMissingDrafts(int $agencyId, ?int $userId, int $limit = 20): int
    {
        $taken = MofaApplication::withTrashed()->where('agency_id', $agencyId)->pluck('passport_no')
            ->map(fn ($p) => strtoupper(trim((string) $p)))->flip();

        $made = 0;
        foreach (HrProfile::forAgency($agencyId)->with(['passport', 'visa'])->whereHas('passport')->latest('id')->lazy(100) as $hr) {
            $passport = strtoupper(trim((string) $hr->passport->passport_number));
            if ($passport === '' || isset($taken[$passport])) {
                continue;
            }
            $fields = $this->lookup->find($agencyId, $passport, known: $hr)['fields'];
            MofaApplication::create(array_merge(MofaApplication::DEFAULTS, $fields, [
                'agency_id' => $agencyId, 'hr_profile_id' => $hr->id, 'passport_no' => $passport,
                'name' => $fields['name'] ?? $passport, 'source' => 'hr', 'status' => 'draft',
                'created_by' => $userId, 'updated_by' => $userId,
            ]));
            $taken[$passport] = true;
            if (++$made >= $limit) {
                break;
            }
        }

        return $made;
    }

    /**
     * Saves the photo and application date found on the official visa pages. Fill-only: a photo or
     * date already on the application stays. A deleted application is not brought back.
     */
    public function completeFromVisaPages(HrProfile $hr, ?string $photo, ?string $date, ?int $userId): void
    {
        $agencyId = (int) $hr->agency_id;
        $hr->loadMissing(['passport', 'visa']);
        $passport = strtoupper(trim((string) $hr->passport?->passport_number));
        if ($passport === '' || (! $photo && ! $date)) {
            return;
        }

        $app = $this->applicationForPassport($agencyId, $passport, $userId);
        if (! $app) {
            return;
        }

        if ($date && ! $app->application_date) {
            $app->application_date = str_replace('/', '-', $date);
        }
        if ($photo && ! $app->photo_path && ($path = $this->photos->store($agencyId, $photo))) {
            $app->photo_path = $path;
        }
        if ($app->photo_path && filled($app->application_no) && filled($app->visa_no)) {
            $app->status = 'ready';
        }
        $app->updated_by = $userId;
        $app->save();
    }

    /**
     * The agency's application for a passport. When there is none, one is prepared from the HR record
     * (not saved yet). Null for an unknown passport, or when the application was deleted.
     */
    public function applicationForPassport(int $agencyId, string $passport, ?int $userId): ?MofaApplication
    {
        $app = MofaApplication::forAgency($agencyId)->where('passport_no', $passport)->latest('id')->first();
        if ($app || MofaApplication::onlyTrashed()->where('agency_id', $agencyId)->where('passport_no', $passport)->exists()) {
            return $app;
        }
        $hr = HrProfile::forAgency($agencyId)->with(['passport', 'visa'])
            ->whereHas('passport', fn ($q) => $q->where('passport_number', $passport))->latest('id')->first();
        if (! $hr) {
            return null;
        }
        $fields = $this->lookup->find($agencyId, $passport, known: $hr)['fields'];

        return new MofaApplication(array_merge(MofaApplication::DEFAULTS, $fields, [
            'agency_id' => $agencyId, 'hr_profile_id' => $hr->id, 'passport_no' => $passport,
            'name' => $fields['name'] ?? $passport, 'source' => 'hr', 'status' => 'draft', 'created_by' => $userId,
        ]));
    }

    /** The PDF of $data (from printData() or the ERP module); $page limits it to one page. */
    public function download(array $data, string $filename, ?int $page = null): Response
    {
        $pages = $this->layout->pages($data['app'], $data['photoSrc'], $data['logoSrc'], ! empty($data['visaBarcodeSrc']));

        return $this->pdf->download($page ? array_intersect_key($pages, [$page => true]) : $pages, $filename);
    }

    public static function logoSrc(): ?string
    {
        $file = public_path('images/mofa/mofa-logo.png');

        return is_file($file) ? 'data:image/png;base64,'.base64_encode(file_get_contents($file)) : null;
    }
}
