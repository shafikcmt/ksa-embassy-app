<?php

namespace App\Services\ExternalLookup;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Reads one agency from BAIRA's public member directory by RL number.
 * Best effort: returns null when the site is unreachable or has no such RL.
 */
class BairaAgencyLookupService
{
    private const URL = 'https://www.baira.org.bd/dir/agency-information/';

    /** @return ?array{agency_name:string,name:string,phone:string,address:string,email:string} */
    public function find(string $rl): ?array
    {
        $key = 'baira-rl-'.$rl;
        if ($hit = Cache::get($key)) {
            return $hit;
        }

        try {
            $response = Http::timeout(8)->get(self::URL.$rl);
        } catch (\Throwable $e) {
            return null;
        }
        $found = $response->successful() ? $this->parse($response->body(), $rl) : null;
        if ($found) {
            Cache::put($key, $found, now()->addDay());
        }

        return $found;
    }

    public function parse(string $html, string $rl): ?array
    {
        $fields = [];
        preg_match_all('#<tr\b.*?</tr>#si', $html, $rows);
        foreach ($rows[0] as $row) {
            preg_match_all('#<t[dh]\b[^>]*>(.*?)</t[dh]>#si', $row, $cells);
            $parts = array_values(array_filter(array_map(
                fn ($c) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($c), ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
                $cells[1]
            ), 'strlen'));
            if (count($parts) >= 3 && $parts[1] === ':') {
                $fields[$parts[0]] ??= $parts[2];
            }
        }

        // The page must be about the RL that was asked for.
        if (empty($fields['Name of Agency']) || ltrim((string) ($fields['Recruiting Licence No.'] ?? ''), '0') !== ltrim($rl, '0')) {
            return null;
        }
        $address = $fields['Address'] ?? '';
        $city = $fields['City'] ?? '';

        return [
            'agency_name' => $fields['Name of Agency'],
            'name'        => $fields['Contact Person'] ?? '',
            'phone'       => $fields['Mobile'] ?? ($fields['Telephone No.'] ?? ''),
            'address'     => $city !== '' && stripos($address, $city) === false ? trim($address.', '.$city, ', ') : $address,
            'email'       => filter_var($fields['Email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '',
        ];
    }
}
