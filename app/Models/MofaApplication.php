<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Embassy-format "MOFA Application" printout data. Separate from MofaEntry
 * (the ERP MOFA tracker) — creating or editing one never touches an entry.
 */
class MofaApplication extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'agency_id', 'application_no', 'application_date', 'saudi_mission', 'visa_type', 'entries',
        'sponsor_name', 'arabic_name', 'name', 'passport_no', 'passport_type', 'passport_expiry',
        'date_of_birth', 'place_of_birth', 'nationality', 'gender', 'occupation', 'purpose',
        'visa_no', 'visa_date', 'sponsor_id', 'photo_path', 'source', 'status',
        'hr_profile_id', 'mofa_entry_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'application_date' => 'date',
        'passport_expiry'  => 'date',
        'date_of_birth'    => 'date',
    ];

    public const DEFAULTS = [
        'saudi_mission' => 'Dhaka',
        'visa_type'     => 'Work',
        'entries'       => 'Single - 90 Day',
        'passport_type' => 'Normal',
        'nationality'   => 'Bangladesh',
        'purpose'       => 'WORK',
    ];

    public function scopeForAgency($query, int $agencyId)
    {
        return $query->where('agency_id', $agencyId);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function hrProfile(): BelongsTo
    {
        return $this->belongsTo(HrProfile::class);
    }

    public function mofaEntry(): BelongsTo
    {
        return $this->belongsTo(MofaEntry::class);
    }

    /** Returns a Hijri date as yyyy/mm/dd, or null when the text is not a Hijri date. */
    public static function hijriDate(?string $value): ?string
    {
        $v = trim(strtr((string) $value, array_combine(
            preg_split('//u', '٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('0123456789')
        )));
        if (preg_match('#^(1[34]\d\d)[/\-.](\d{1,2})[/\-.](\d{1,2})$#', $v, $p)) {
            [, $y, $mo, $d] = $p;
        } elseif (preg_match('#^(\d{1,2})[/\-.](\d{1,2})[/\-.](1[34]\d\d)$#', $v, $p)) {
            [, $d, $mo, $y] = $p;
        } else {
            return null;
        }

        return ($mo >= 1 && $mo <= 12 && $d >= 1 && $d <= 30) ? sprintf('%04d/%02d/%02d', $y, $mo, $d) : null;
    }

    public function setPassportNoAttribute($value): void
    {
        $this->attributes['passport_no'] = $value === null ? null : strtoupper(trim((string) $value));
    }

    public function setApplicationNoAttribute($value): void
    {
        $this->attributes['application_no'] = $value === null ? null : strtoupper(trim((string) $value));
    }
}
