<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    public const METHODS = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank'];

    protected $fillable = ['agency_id', 'plan_id', 'amount', 'method', 'sender_number', 'trx_id', 'submitted_by'];

    protected $casts = ['amount' => 'decimal:2', 'reviewed_at' => 'datetime'];

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
