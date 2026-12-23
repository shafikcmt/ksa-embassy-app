<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Agency extends Model
{
    protected static function booted(): void
    {
        static::created(fn (Agency $agency) => ExpenseHead::createDefaults($agency->id));
    }

    public function expenseHeads(): HasMany
    {
        return $this->hasMany(ExpenseHead::class);
    }

    protected $fillable = [
        'name', 'owner_name', 'company_type', 'referral_code', 'slug', 'license_number', 'rl_number',
        'address', 'phone', 'email', 'logo', 'print_logo',
        'license_expiry_date', 'license_renewed_at', 'status', 'notes',
    ];

    protected $casts = [
        'license_expiry_date' => 'date',
        'license_renewed_at'  => 'date',
        'approved_at' => 'datetime',
        'print_logo' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Agency $agency) {
            if (empty($agency->slug)) {
                $agency->slug = Str::slug($agency->name) . '-' . Str::random(5);
            }
        });

        // System license number is auto-generated from the new record's id
        // (LIC-AGY-0001, ...) so Super Admin never types it manually and it
        // is guaranteed unique. Only generated when not already set.
        static::created(function (Agency $agency) {
            if (empty($agency->license_number)) {
                $agency->license_number = 'LIC-AGY-' . str_pad((string) $agency->id, 4, '0', STR_PAD_LEFT);
                $agency->saveQuietly();
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The agency's primary admin user (login account). Falls back to the first
     * user if no agency_admin role is assigned. Used by the Super Admin agency
     * profile screens to view/edit the agency's login email & password.
     */
    public function adminUser(): ?User
    {
        return $this->users()->whereHas('roles', fn ($q) => $q->where('name', 'agency_admin'))->first()
            ?? $this->users()->first();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->whereIn('status', ['active', 'trial'])
            ->latest();
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class);
    }

    public function hrProfiles(): HasMany
    {
        return $this->hasMany(HrProfile::class);
    }

    public function embassyLists(): HasMany
    {
        return $this->hasMany(EmbassyList::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasActiveSubscription(): bool
    {
        return $this->activeSubscription()->exists();
    }

    public function isLicenseExpiringSoon(int $days = 30): bool
    {
        return $this->license_expiry_date
            && $this->license_expiry_date->diffInDays(now()) <= $days
            && $this->license_expiry_date->isFuture();
    }
}
