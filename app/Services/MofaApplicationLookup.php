<?php

namespace App\Services;

use App\Models\HrProfile;
use App\Models\MofaApplication;
use App\Models\MofaEntry;
use App\Models\Passport;
use App\Models\Visa;

/**
 * "Check" button of the MOFA Application form: pre-fills identity fields from
 * records this agency already holds (HR profile → passport/visa, ERP MOFA entry).
 * READ-ONLY. agency_id is always supplied by the caller from the signed-in user.
 */
class MofaApplicationLookup
{
    /**
     * @return array{found:bool, fields:array<string,string>, sources:array<string,string>, hr_profile_id:?int, mofa_entry_id:?int}
     */
    public function find(int $agencyId, ?string $passportNo, ?string $visaNo = null, ?string $sponsorId = null, ?HrProfile $known = null): array
    {
        $passportNo = $this->norm($passportNo);
        $visaNo     = $this->norm($visaNo);
        $sponsorId  = $this->norm($sponsorId);

        $hr    = $known ?? $this->findHr($agencyId, $passportNo, $visaNo, $sponsorId);
        $entry = $this->findEntry($agencyId, $passportNo ?: $this->norm($hr?->passport?->passport_number), $visaNo);

        $fields  = [];
        $sources = [];
        $put = function (string $key, $value, string $source) use (&$fields, &$sources) {
            $value = is_object($value) && method_exists($value, 'format') ? $value->format('Y-m-d') : trim((string) $value);
            if ($value !== '' && ! isset($fields[$key])) {
                $fields[$key]  = $value;
                $sources[$key] = $source;
            }
        };

        if ($hr) {
            $passport = $hr->passport;
            $visa     = $hr->visa;
            $put('name', $hr->full_name_en, 'HR Profile');
            $put('arabic_name', $hr->full_name_ar, 'HR Profile');
            $put('date_of_birth', $hr->date_of_birth, 'HR Profile');
            $put('place_of_birth', $hr->place_of_birth, 'HR Profile');
            // The MOFA form names the country, HR stores "Bangladeshi".
            $put('nationality', strcasecmp(trim((string) $hr->nationality), 'Bangladeshi') === 0 ? 'Bangladesh' : $hr->nationality, 'HR Profile');
            $put('gender', $hr->gender ? ucfirst((string) $hr->gender) : '', 'HR Profile');
            $put('passport_no', $passport?->passport_number, 'HR Profile');
            // HR stores regular/diplomatic/service; the MOFA form says "Normal" for an ordinary passport.
            $put('passport_type', $passport?->passport_type ? (['regular' => 'Normal'][$passport->passport_type] ?? ucfirst((string) $passport->passport_type)) : '', 'HR Profile');
            $put('passport_expiry', $passport?->expiry_date, 'HR Profile');
            $put('occupation', $visa?->profession_en ?: $hr->occupation, 'HR Profile');
            $put('sponsor_name', $visa?->sponsor_name, 'HR Profile');
            $put('sponsor_id', $visa?->sponsor_id, 'HR Profile');
            $put('visa_no', $visa?->visa_number, 'HR Profile');
            $put('visa_date', MofaApplication::hijriDate($visa?->issue_date), 'HR Profile');
            $put('application_no', $hr->mofa_new, 'HR Profile');
        }

        if ($entry) {
            $put('name', $entry->full_name, 'MOFA Entry');
            $put('date_of_birth', $entry->date_of_birth, 'MOFA Entry');
            $put('passport_no', $entry->passport_no, 'MOFA Entry');
            $put('passport_expiry', $entry->expiry_date, 'MOFA Entry');
            $put('visa_no', $entry->visa_serial, 'MOFA Entry');
            $put('application_no', $entry->mofa_number, 'MOFA Entry');
        }

        return [
            'found'         => $fields !== [],
            'fields'        => $fields,
            'sources'       => $sources,
            'hr_profile_id' => $hr?->id,
            'mofa_entry_id' => $entry?->id,
        ];
    }

    private function findHr(int $agencyId, string $passportNo, string $visaNo, string $sponsorId): ?HrProfile
    {
        $q = HrProfile::query()->forAgency($agencyId)->with(['passport', 'visa']);

        if ($passportNo !== '') {
            $id = Passport::whereRaw('UPPER(TRIM(passport_number)) = ?', [$passportNo])
                ->whereHas('hrProfile', fn ($h) => $h->where('agency_id', $agencyId))->value('hr_profile_id');
        } elseif ($visaNo !== '') {
            $id = Visa::whereRaw('UPPER(TRIM(visa_number)) = ?', [$visaNo])
                ->whereHas('hrProfile', fn ($h) => $h->where('agency_id', $agencyId))->value('hr_profile_id');
        } elseif ($sponsorId !== '') {
            $id = Visa::whereRaw('UPPER(TRIM(sponsor_id)) = ?', [$sponsorId])
                ->whereHas('hrProfile', fn ($h) => $h->where('agency_id', $agencyId))->value('hr_profile_id');
        } else {
            return null;
        }

        return $id ? $q->find($id) : null;
    }

    private function findEntry(int $agencyId, string $passportNo, string $visaNo): ?MofaEntry
    {
        $q = MofaEntry::query()->forAgency($agencyId)->latestMofa();

        if ($passportNo !== '') {
            return $q->whereRaw('UPPER(TRIM(passport_no)) = ?', [$passportNo])->first();
        }
        if ($visaNo !== '') {
            return $q->whereRaw('UPPER(TRIM(visa_serial)) = ?', [$visaNo])->first();
        }

        return null;
    }

    private function norm(?string $v): string
    {
        return mb_strtoupper(trim((string) $v));
    }
}
