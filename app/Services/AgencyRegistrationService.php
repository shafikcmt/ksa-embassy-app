<?php

namespace App\Services;

use App\Models\Agency;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Public sign-up: the account works at once, with every feature free for 30 days. */
class AgencyRegistrationService
{
    public const FREE_PLAN_SLUG = 'free-month';

    public const FREE_DAYS = 30;

    /** Creates the agency and its owner with the free month already running. */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $agency = Agency::create([
                'name'       => $data['agency_name'],
                'owner_name' => $data['name'],
                'rl_number'  => $data['rl_number'],
                'phone'      => $data['phone'],
                'address'    => $data['address'],
                'email'      => $data['email'],
                'status'     => 'active',
                'notes'      => 'Self-registered.',
            ]);

            $user = User::create([
                'name'      => $data['name'],
                'email'     => $data['email'],
                'password'  => Hash::make($data['password']),
                'agency_id' => $agency->id,
                'is_active' => true,
            ]);
            $user->assignRole('agency_admin');

            Subscription::create([
                'agency_id'      => $agency->id,
                'plan_id'        => $this->freePlan()->id,
                'start_date'     => today(),
                'end_date'       => today()->addDays(self::FREE_DAYS),
                'status'         => 'trial',
                'payment_status' => 'waived',
                'amount'         => 0,
                'notes'          => 'Free month on registration.',
            ]);

            return $user;
        });
    }

    /** True when an agency already uses this RL number. */
    public function rlTaken(string $rl): bool
    {
        return Agency::whereNotNull('rl_number')->pluck('rl_number')
            ->contains(fn ($v) => ltrim(preg_replace('/\D/', '', (string) $v), '0') === ltrim($rl, '0'));
    }

    /** Everything open, no limits to hit. Not listed for purchase (is_active = false). */
    private function freePlan(): Plan
    {
        return Plan::firstOrCreate(['slug' => self::FREE_PLAN_SLUG], [
            'name' => 'Free Month', 'price' => 0, 'currency' => 'BDT', 'max_hr' => 9999, 'max_users' => 25,
            'max_agents' => 999, 'max_embassy_lists_monthly' => 999, 'max_pdf_monthly' => 9999,
            'storage_limit_mb' => 2048, 'duration_days' => self::FREE_DAYS, 'is_active' => false,
            'description' => 'Full access for 30 days after registration',
        ]);
    }
}
