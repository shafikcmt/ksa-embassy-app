<?php

namespace App\Services;

use App\Models\BmetEntry;
use App\Models\Delivery;
use App\Models\HrProfile;
use App\Models\Medical;
use App\Models\MofaApplication;
use App\Models\MofaEntry;
use App\Models\VisaStamping;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * "Passenger List" board: one row per passport, joined from the records the agency
 * already keeps (HR, Medical, MOFA, Visa Stamping, BMET, Delivery).
 * READ-ONLY. It stores nothing; agency_id is always supplied by the caller.
 */
class PassengerBoardService
{
    /** Days before expiry at which a medical / visa is flagged. */
    public const SOON_DAYS = 30;

    public const FILTERS = [
        'all'              => 'All',
        'problem'          => 'Problem',
        'waiting'          => 'Waiting',
        'ready'            => 'Ready',
        'delivered'        => 'Delivered',
        'mofa_pending'     => 'MOFA pending',
        'medical_due'      => 'Medical update due',
        'medical_expiring' => 'Medical expiring',
        'pcc_pending'      => 'Police clearance pending',
        'unfit'            => 'Unfit',
        'mismatch'         => 'Profession mismatch',
    ];

    /** @return Collection<int, array> newest activity first */
    public function rows(int $agencyId): Collection
    {
        $rows = [];

        // Records are read oldest first, so the newest one of each kind wins.
        $add = function (?string $passport, string $kind, $model, ?string $name, ?string $agent) use (&$rows) {
            $key = mb_strtoupper(trim((string) $passport));
            if ($key === '') {
                return;
            }
            $rows[$key] ??= ['passport' => $key, 'name' => null, 'agent' => null, 'touched' => null];
            $rows[$key][$kind] = $model;
            $rows[$key]['name'] = $rows[$key]['name'] ?: $name;
            $rows[$key]['agent'] = $rows[$key]['agent'] ?: ($agent ?: null);
            if ($model->updated_at && (! $rows[$key]['touched'] || $model->updated_at->gt($rows[$key]['touched']))) {
                $rows[$key]['touched'] = $model->updated_at;
            }
        };

        foreach (HrProfile::forAgency($agencyId)->with(['passport', 'visa', 'clearance', 'agent'])->orderBy('id')->get() as $r) {
            $add($r->passport?->passport_number, 'hr', $r, $r->full_name_en, $r->agent?->name);
        }
        foreach (Medical::forAgency($agencyId)->orderBy('id')->get() as $r) {
            $add($r->passport_no, 'medical', $r, $r->full_name, $r->reference);
        }
        foreach (MofaEntry::forAgency($agencyId)->orderByRaw('mofa_date IS NOT NULL')->orderBy('mofa_date')->orderBy('id')->get() as $r) {
            $add($r->passport_no, 'mofa', $r, $r->full_name, $r->reference_name);
        }
        foreach (MofaApplication::forAgency($agencyId)->orderBy('id')->get() as $r) {
            $add($r->passport_no, 'application', $r, $r->name, null);
        }
        foreach (VisaStamping::forAgency($agencyId)->with('agent')->orderBy('id')->get() as $r) {
            $add($r->passport_no, 'visa', $r, $r->full_name, $r->reference ?: $r->agent?->name);
        }
        foreach (BmetEntry::forAgency($agencyId)->with('agent')->orderBy('id')->get() as $r) {
            $add($r->passport_no, 'bmet', $r, $r->full_name, $r->reference ?: $r->agent?->name);
        }
        foreach (Delivery::forAgency($agencyId)->orderBy('id')->get() as $r) {
            $add($r->passport_no, 'delivery', $r, $r->full_name, $r->reference);
        }

        return collect($rows)->map(fn (array $row) => $this->describe($row))
            ->sortByDesc(fn (array $row) => $row['touched']?->getTimestamp() ?? 0)->values();
    }

    private function describe(array $row): array
    {
        $hr = $row['hr'] ?? null;
        $medical = $row['medical'] ?? null;
        $mofa = $row['mofa'] ?? null;
        $application = $row['application'] ?? null;
        $visa = $row['visa'] ?? null;
        $bmet = $row['bmet'] ?? null;
        $delivery = $row['delivery'] ?? null;

        $medicalDays = $this->daysLeft($medical?->medical_expire_date);
        $mofaDays = $mofa?->left_day;
        $visaDays = $visa?->left_day;
        $mofaNo = $mofa?->mofa_number ?: $application?->application_no ?: $visa?->mofa_number ?: $bmet?->mofa_number ?: $hr?->mofa_new;

        $pccNo = $hr?->clearance?->police_clearance_number;
        $pccExpired = ($this->daysLeft($hr?->clearance?->clearance_expiry_date) ?? 0) < 0;

        $hrJob = trim((string) ($hr?->visa?->profession_en ?: $hr?->occupation));
        $mofaJob = trim((string) $application?->occupation);
        $mismatch = $hrJob !== '' && $mofaJob !== '' && $this->plain($hrJob) !== $this->plain($mofaJob);

        $delivered = $delivery?->status === 'delivered';
        $cleared = $bmet?->effective_status === 'cleared';
        $stamped = $visa && in_array($visa->status, ['stamped', 'completed'], true);

        $unfit = $medical?->medical_status === 'unfit';
        $medicalDue = ! $delivered && ! $cleared && $medical
            && ($medical->medical_status === 'expired' || ($medicalDays !== null && $medicalDays < 0 && ! $unfit));
        $medicalSoon = ! $delivered && ! $cleared && ! $unfit && $medicalDays !== null
            && $medicalDays >= 0 && $medicalDays <= self::SOON_DAYS;

        $problems = [];
        if (! $delivered) {
            if ($unfit) {
                $problems[] = 'Medical unfit';
            }
            if ($medicalDue) {
                $problems[] = 'Medical expired';
            }
            if (! $cleared && ! $stamped && $mofaDays !== null && $mofaDays < 0) {
                $problems[] = 'MOFA expired';
            }
            if (! $cleared && $visa && ($visa->status === 'expired' || ($visaDays !== null && $visaDays < 0))) {
                $problems[] = 'Visa expired';
            }
            if ($visa?->status === 'rejected') {
                $problems[] = 'Visa rejected';
            }
        }

        $stage = $delivered ? 'delivered' : ($problems ? 'problem' : ($cleared ? 'ready' : 'waiting'));

        return $row + [
            'stage'        => $stage,
            'problems'     => $problems,
            'medical_days' => $medicalDays,
            'mofa_days'    => $mofaDays,
            'visa_days'    => $visaDays,
            'mofa_no'      => $mofaNo,
            'pcc_no'       => $pccNo,
            'pcc_expired'  => (bool) $pccNo && $pccExpired,
            'jobs'         => $mismatch ? [$hrJob, $mofaJob] : null,
            'flags'        => array_keys(array_filter([
                $stage             => true,
                'mofa_pending'     => ! $delivered && ! $mofaNo,
                'medical_due'      => $medicalDue,
                'medical_expiring' => $medicalSoon,
                // Police clearance is only recorded on the HR profile.
                'pcc_pending'      => ! $delivered && $hr && (! $pccNo || $pccExpired),
                'unfit'            => $unfit,
                'mismatch'         => $mismatch,
            ])),
        ];
    }

    private function daysLeft($date): ?int
    {
        if (! $date) {
            return null;
        }
        $today = Carbon::createFromFormat('!Y-m-d', Carbon::now(MofaEntry::LEFT_DAY_TIMEZONE)->format('Y-m-d'));

        return (int) $today->diffInDays(Carbon::createFromFormat('!Y-m-d', $date->format('Y-m-d')), false);
    }

    private function plain(string $v): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($v));
    }
}
