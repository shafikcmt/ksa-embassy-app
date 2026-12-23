<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MofaApplication;
use App\Services\HrMofaApplicationService;
use App\Services\MofaPhotoService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints for the VisaDeskPro browser extension (bearer-token auth, JSON).
 * Everything is scoped to the token owner's agency.
 */
class ExtensionController extends Controller
{
    public function ping(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['ok' => true, 'agency' => $user->agency?->name, 'user' => $user->name]);
    }

    /** Create (or update) a draft MOFA Application from data the agent captured on Enjaz. */
    public function importApplication(Request $request, MofaPhotoService $photos): JsonResponse
    {
        $user = $request->user();

        // Same rule as the web "add" routes: writing needs an active subscription.
        $sub = $user->agency?->activeSubscription;
        if (! $sub || ! $sub->isActive()) {
            return response()->json(['ok' => false, 'message' => 'Subscription expired.'], 403);
        }

        $data = $request->validate([
            'application_no'   => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-]*$/'],
            'application_date' => 'nullable|string|max:30',
            'saudi_mission'    => 'nullable|string|max:100',
            'visa_type'        => 'nullable|string|max:60',
            'entries'          => 'nullable|string|max:60',
            'sponsor_name'     => 'nullable|string|max:200',
            'arabic_name'      => 'nullable|string|max:200',
            'name'             => 'nullable|string|max:200',
            'passport_no'      => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
            'passport_type'    => 'nullable|string|max:40',
            'passport_expiry'  => 'nullable|string|max:30',
            'date_of_birth'    => 'nullable|string|max:30',
            'place_of_birth'   => 'nullable|string|max:100',
            'nationality'      => 'nullable|string|max:80',
            'gender'           => 'nullable|string|max:20',
            'occupation'       => 'nullable|string|max:150',
            'purpose'          => 'nullable|string|max:60',
            'visa_no'          => 'nullable|string|max:40',
            'visa_date'        => 'nullable|string|max:20',
            'sponsor_id'       => 'nullable|string|max:40',
            'photo'            => 'nullable|string|max:9000000',
        ]);

        $agencyId = (int) $user->agency_id;
        $passport = strtoupper(trim($data['passport_no']));

        // Re-sending the same passport updates the existing DRAFT instead of piling up duplicates.
        $app = MofaApplication::forAgency($agencyId)->where('passport_no', $passport)->where('status', 'draft')->latest('id')->first()
            ?? new MofaApplication();

        $fill = [];
        foreach (['application_no', 'saudi_mission', 'visa_type', 'entries', 'sponsor_name', 'arabic_name', 'name', 'passport_type',
            'place_of_birth', 'nationality', 'occupation', 'purpose', 'visa_no', 'visa_date', 'sponsor_id'] as $k) {
            if (isset($data[$k]) && trim($data[$k]) !== '') {
                $fill[$k] = trim($data[$k]);
            }
        }
        // Keep only a real Hijri date, in one format.
        unset($fill['visa_date']);
        if ($hijri = MofaApplication::hijriDate($data['visa_date'] ?? null)) {
            $fill['visa_date'] = $hijri;
        }
        if (! empty($data['gender'])) {
            $g = ucfirst(strtolower(trim($data['gender'])));
            if (in_array($g, ['Male', 'Female'], true)) {
                $fill['gender'] = $g;
            }
        }
        foreach (['application_date', 'passport_expiry', 'date_of_birth'] as $k) {
            if ($date = $this->parseDate($data[$k] ?? null)) {
                $fill[$k] = $date;
            }
        }

        if (! $app->exists) {
            $fill += MofaApplication::DEFAULTS;
            $fill['created_by'] = $user->id;
            $fill['status'] = 'draft';
        }
        $fill['agency_id'] = $agencyId;
        $fill['passport_no'] = $passport;
        $fill['source'] = 'extension';
        $fill['updated_by'] = $user->id;
        if (empty($fill['name']) && ! $app->name) {
            $fill['name'] = $passport;           // never leave the required name blank
        }

        if (! empty($data['photo'])) {
            $path = $photos->store($agencyId, $data['photo'], $app->photo_path);
            if ($path) {
                $fill['photo_path'] = $path;
            }
        }

        $app->fill($fill)->save();

        return response()->json([
            'ok'      => true,
            'id'      => $app->id,
            'created' => $app->wasRecentlyCreated,
            'url'     => route('erp.mofa-applications.edit', $app),
        ]);
    }

    /** Saved applications that still miss their Enjaz photo (the extension fills them in when logged in). */
    public function pending(Request $request, HrMofaApplicationService $hrMofa): JsonResponse
    {
        $user = $request->user();
        if ($user->agency?->activeSubscription?->isActive()) {
            $hrMofa->createMissingDrafts((int) $user->agency_id, $user->id);
        }

        $rows = MofaApplication::forAgency((int) $request->user()->agency_id)
            ->whereNull('photo_path')
            ->where(function ($q) {
                $q->whereNotNull('passport_no')->orWhereNotNull('visa_no')->orWhereNotNull('sponsor_id');
            })
            ->orderByDesc('id')->limit(30)
            ->get(['id', 'passport_no', 'visa_no', 'sponsor_id']);

        return response()->json(['ok' => true, 'items' => $rows]);
    }

    /**
     * Fill-only update of a saved application: copies Enjaz data into EMPTY fields and sets the photo
     * if there is none. Never overwrites anything the agent typed or saved.
     */
    public function fillApplication(Request $request, int $id, MofaPhotoService $photos): JsonResponse
    {
        $user = $request->user();
        $sub = $user->agency?->activeSubscription;
        if (! $sub || ! $sub->isActive()) {
            return response()->json(['ok' => false, 'message' => 'Subscription expired.'], 403);
        }
        $app = MofaApplication::forAgency((int) $user->agency_id)->whereKey($id)->firstOrFail();

        $data = $request->validate([
            'fields'  => 'nullable|array',
            'fields.*' => 'nullable|string|max:300',
            'photo'   => 'nullable|string|max:9000000',
        ]);
        $in = $data['fields'] ?? [];

        $fill = [];
        foreach (['application_no', 'sponsor_name', 'arabic_name', 'name', 'passport_type', 'place_of_birth', 'nationality',
            'occupation', 'visa_no', 'visa_date', 'sponsor_id'] as $k) {
            if (isset($in[$k]) && trim($in[$k]) !== '' && ! filled($app->{$k})) {
                $fill[$k] = trim($in[$k]);
            }
        }
        unset($fill['visa_date']);
        if (! filled($app->visa_date) && ($hijri = MofaApplication::hijriDate($in['visa_date'] ?? null))) {
            $fill['visa_date'] = $hijri;
        }
        if (! filled($app->gender) && in_array($g = ucfirst(strtolower(trim($in['gender'] ?? ''))), ['Male', 'Female'], true)) {
            $fill['gender'] = $g;
        }
        foreach (['application_date', 'passport_expiry', 'date_of_birth'] as $k) {
            if (! $app->{$k} && ($date = $this->parseDate($in[$k] ?? null))) {
                $fill[$k] = $date;
            }
        }
        $gotPhoto = false;
        if (! $app->photo_path && ! empty($data['photo'])) {
            if ($path = $photos->store((int) $user->agency_id, $data['photo'], null)) {
                $fill['photo_path'] = $path;
                $gotPhoto = true;
            }
        }
        if ($fill) {
            $fill['updated_by'] = $user->id;
            $app->fill($fill);
            // Photo and the Enjaz numbers are all there: nothing left to wait for.
            if ($app->photo_path && filled($app->application_no) && filled($app->visa_no)) {
                $app->status = 'ready';
            }
            $app->save();
        }

        return response()->json(['ok' => true, 'photo' => $gotPhoto, 'filled' => count($fill)]);
    }

    /** Accepts yyyy-mm-dd, yyyy/mm/dd and dd/mm/yyyy, dd-mm-yyyy (day first, as on the portal). */
    private function parseDate(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        foreach (['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat('!'.$fmt, $value);
            } catch (\Throwable $e) {
                continue;     // not this format
            }
            if ($dt && $dt->format($fmt) === $value && $dt->year >= 1900 && $dt->year < 2200) {
                return $dt->format('Y-m-d');
            }
        }

        return null;
    }
}
