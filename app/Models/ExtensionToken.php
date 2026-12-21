<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Per-user token used by the browser extension. Only a SHA-256 hash is stored. */
class ExtensionToken extends Model
{
    protected $fillable = ['agency_id', 'user_id', 'name', 'token_hash', 'last_used_at', 'expires_at', 'revoked_at'];

    protected $casts = ['last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];

    public const TTL_DAYS = 90;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /** @return array{0: self, 1: string} the model and the one-time plain token */
    public static function issue(User $user, string $name = 'Browser extension'): array
    {
        // One active token per user+name: a re-connect replaces the old one.
        static::where('user_id', $user->id)->where('name', $name)->whereNull('revoked_at')->update(['revoked_at' => now()]);

        $plain = 'vdp_'.Str::random(48);
        $token = static::create([
            'agency_id'  => $user->agency_id,
            'user_id'    => $user->id,
            'name'       => $name,
            'token_hash' => self::hash($plain),
            'expires_at' => now()->addDays(self::TTL_DAYS),
        ]);

        return [$token, $plain];
    }

    public static function findValid(string $plain): ?self
    {
        $token = static::where('token_hash', self::hash($plain))->first();
        if (! $token || $token->revoked_at || ($token->expires_at && $token->expires_at->isPast())) {
            return null;
        }

        return $token;
    }
}
