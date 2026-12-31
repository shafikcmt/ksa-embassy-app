<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * A video tutorial managed by the Super Admin. Every active one is listed on the agency
 * "Help & Tutorials" page; `placements` adds it to other pages as well.
 */
class Tutorial extends Model
{
    /** Shown inside the "install the extension" guide. */
    public const EXTENSION = 'extension';

    /** key => [label, route patterns]. The first match wins, so narrow patterns come first. */
    public const PLACEMENTS = [
        self::EXTENSION => ['Extension install guide', []],
        'dashboard'     => ['Dashboard', ['dashboard']],
        'hr'            => ['HR / Candidates', ['hr.*']],
        'embassy'       => ['Embassy Lists', ['embassy-lists.*']],
        'manpower'      => ['Manpower', ['erp.visa-merge*']],
        'mofa'          => ['MOFA Application', ['erp.mofa-applications.*']],
        'erp'           => ['Other ERP pages', ['erp.*']],
        'agents'        => ['Agents', ['agents.*']],
        'attendance'    => ['Attendance', ['attendance.*']],
    ];

    protected $fillable = ['title', 'description', 'video_url', 'placements', 'sort_order', 'is_active'];

    protected $casts = ['placements' => 'array', 'is_active' => 'boolean', 'sort_order' => 'integer'];

    public function scopeShown(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** @return Collection<int, self> */
    public static function at(string $placement): Collection
    {
        return static::shown()->whereJsonContains('placements', $placement)->get();
    }

    /** Placement key of the page being opened, or null when videos cannot be placed on it. */
    public static function currentPlacement(): ?string
    {
        foreach (self::PLACEMENTS as $key => [, $routes]) {
            if ($routes && request()->routeIs(...$routes)) {
                return $key;
            }
        }

        return null;
    }

    /** @return string[] */
    public function placementLabels(): array
    {
        return array_values(array_map(fn ($p) => $p[0], array_intersect_key(self::PLACEMENTS, array_flip($this->placements ?? []))));
    }

    /** Player address for a YouTube link; null for other sites, which open in a new tab. */
    public function embedUrl(): ?string
    {
        $ok = preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~i', (string) $this->video_url, $m);

        return $ok ? 'https://www.youtube-nocookie.com/embed/'.$m[1] : null;
    }
}
