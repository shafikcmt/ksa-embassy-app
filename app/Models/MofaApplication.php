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
        'visa_no', 'sponsor_id', 'photo_path', 'source', 'status',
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

    public function setPassportNoAttribute($value): void
    {
        $this->attributes['passport_no'] = $value === null ? null : strtoupper(trim((string) $value));
    }

    public function setApplicationNoAttribute($value): void
    {
        $this->attributes['application_no'] = $value === null ? null : strtoupper(trim((string) $value));
    }
}
