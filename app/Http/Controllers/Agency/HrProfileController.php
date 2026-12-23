<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHrProfileRequest;
use App\Http\Requests\UpdateHrProfileRequest;
use App\Models\Agent;
use App\Models\AuditLog;
use App\Models\HrProfile;
use App\Services\ExternalLookup\EnjazPastedResultParser;
use App\Services\ExternalLookup\WafidMedicalLookupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrProfileController extends Controller
{
    /**
     * Read-only "Find in ERP" lookup for the HR form (passport / visa / MOFA no,
     * AND-combined). Agency-scoped; returns identity fields only.
     */
    public function erpLookup(Request $request, \App\Services\HrErpLookupService $lookup)
    {
        $this->authorize('viewAny', HrProfile::class);
        $agencyId = (int) $request->user()->agency_id;
        abort_if($agencyId <= 0, 403);
        $criteria = $request->validate([
            'passport' => ['nullable', 'string', 'max:100', 'required_without_all:visa,mofa'],
            'visa' => ['nullable', 'string', 'max:100', 'required_without_all:passport,mofa'],
            'mofa' => ['nullable', 'string', 'max:100', 'required_without_all:passport,visa'],
            'exclude' => ['nullable', 'integer'],
        ]);
        $exclude = isset($criteria['exclude']) ? (int) $criteria['exclude'] : null;
        unset($criteria['exclude']);

        return response()->json([
            'candidates' => $lookup->search($agencyId, array_filter($criteria, fn ($v) => $v !== null && $v !== '')),
            // Same visa number → visa/sponsor details from an existing HR record (or ERP sponsor ID).
            'visa' => ! empty($criteria['visa']) ? $lookup->visaDetails($agencyId, $criteria['visa'], $exclude) : [],
        ]);
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', HrProfile::class);

        $agencyId = auth()->user()->agency_id;

        $query = HrProfile::with(['agent', 'passport', 'visa'])
            ->forAgency($agencyId)
            ->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name_en', 'like', "%{$search}%")
                  ->orWhere('full_name_ar', 'like', "%{$search}%")
                  ->orWhere('file_number', 'like', "%{$search}%")
                  ->orWhere('nationality', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  // Also match the identifiers shown in the list columns.
                  ->orWhere('mofa_new', 'like', "%{$search}%")
                  ->orWhere('mofa_old', 'like', "%{$search}%")
                  ->orWhereHas('passport', fn ($p) => $p->where('passport_number', 'like', "%{$search}%"))
                  ->orWhereHas('visa', fn ($v) => $v->where('visa_number', 'like', "%{$search}%")
                      ->orWhere('sponsor_id', 'like', "%{$search}%")
                      ->orWhere('sponsor_name', 'like', "%{$search}%")
                      ->orWhere('sponsor_name_ar', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($agentId = $request->input('agent_id')) {
            $query->where('agent_id', $agentId);
        }

        if ($nationality = $request->input('nationality')) {
            $query->where('nationality', $nationality);
        }

        if ($request->input('filter') === 'passport_expiring') {
            $query->whereHas('passport', fn($q) => $q
                ->whereNotNull('expiry_date')
                ->whereBetween('expiry_date', [now(), now()->addMonths(6)])
            );
        }

        // "Show N entries" selector — whitelisted sizes only.
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }
        $hrProfiles = $query->paginate($perPage)->withQueryString();

        $agents = Agent::forAgency($agencyId)->active()->orderBy('name')->get();

        $nationalities = HrProfile::forAgency($agencyId)
            ->whereNotNull('nationality')->where('nationality', '!=', '')
            ->distinct()->orderBy('nationality')->pluck('nationality');

        $subscription = auth()->user()->agency?->activeSubscription;
        $planLimit    = $subscription?->plan?->max_hr ?? 0;
        $totalHr      = HrProfile::forAgency($agencyId)->count();
        $statusCounts = HrProfile::forAgency($agencyId)
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('agency.hr.index', compact(
            'hrProfiles', 'agents', 'nationalities', 'planLimit', 'totalHr', 'statusCounts', 'perPage'
        ));
    }

    public function create()
    {
        $this->authorize('create', HrProfile::class);
        $this->enforcePlanLimit();

        $agencyId = auth()->user()->agency_id;
        $agents   = Agent::forAgency($agencyId)->active()->orderBy('name')->get();

        return view('agency.hr.create', compact('agents'));
    }

    /**
     * The Passport date fields post as dd-mm-yyyy text (see _form.blade.php).
     * Convert them to Y-m-d before persisting to the real `date` columns.
     * Validation (date_format:d-m-Y) has already run, so values are well-formed.
     * (Visa Date is excluded — it is stored verbatim as a freeform string.)
     */
    private function normalizeDateInputs(Request $request): array
    {
        $out = [];
        foreach (['passport_issue_date', 'passport_expiry_date'] as $field) {
            $value = $request->input($field);
            if ($value) {
                $parsed = \DateTime::createFromFormat('d-m-Y', $value);
                if ($parsed !== false) {
                    $out[$field] = $parsed->format('Y-m-d');
                }
            }
        }
        return $out;
    }

    public function store(StoreHrProfileRequest $request)
    {
        $this->authorize('create', HrProfile::class);
        $this->enforcePlanLimit();

        $request->merge($this->normalizeDateInputs($request));

        $user     = auth()->user();
        $agencyId = $user->agency_id;

        $hrProfile = DB::transaction(function () use ($request, $user, $agencyId) {
            $hrProfile = HrProfile::create([
                'agency_id'            => $agencyId,
                'agent_id'             => $request->agent_id,
                'file_number'          => $request->file_number,
                'full_name_en'         => $request->full_name_en,
                'full_name_ar'         => $request->full_name_ar,
                'father_name'          => $request->father_name,
                'mother_name'          => $request->mother_name,
                'place_of_birth'       => $request->place_of_birth,
                'nationality'          => $request->nationality,
                'previous_nationality' => $request->previous_nationality,
                'mofa_new'             => $request->mofa_new,
                'mofa_old'             => $request->mofa_old,
                'date_of_birth'        => $request->date_of_birth,
                'gender'               => $request->gender,
                'sect'                 => $request->sect,
                'religion'             => $request->religion,
                'marital_status'       => $request->marital_status,
                'occupation'           => $request->occupation,
                'phone'                => $request->phone,
                'home_address'         => $request->home_address,
                'email'                => $request->email,
                'status'               => $request->status,
                'notes'                => $request->notes,
                'created_by'           => $user->id,
                'updated_by'           => $user->id,
            ]);

            $hrProfile->passport()->create([
                'passport_number' => $request->passport_number,
                'passport_type'   => $request->passport_type ?? 'regular',
                'issue_date'      => $request->passport_issue_date,
                'expiry_date'     => $request->passport_expiry_date,
                'validity_years'  => $request->passport_validity_years,
                'issue_place'     => $request->passport_issue_place,
            ]);

            $hrProfile->visa()->create([
                'visa_number'      => $request->visa_number,
                'visa_type'        => $request->visa_type,
                'issue_date'       => $request->visa_issue_date,
                'expiry_date'      => $request->visa_expiry_date,
                'issue_place'      => $request->visa_issue_place,
                'issue_place_ar'   => $request->visa_issue_place_ar,
                'sponsor_name'     => $request->sponsor_name,
                'sponsor_name_ar'  => $request->sponsor_name_ar,
                'sponsor_id'       => $request->sponsor_id,
                'border_number'    => $request->border_number,
                'profession_en'    => $request->profession_en,
                'profession_ar'    => $request->profession_ar,
                'qualification_en' => $request->qualification_en,
                'qualification_ar' => $request->qualification_ar,
                'travel_purpose'   => $request->travel_purpose,
                'musaned_no'       => $request->musaned_no,
                'wakala_no'        => $request->wakala_no,
            ]);

            $hrProfile->clearance()->create([
                'police_clearance_number' => $request->police_clearance_number,
                'pc_qr_code'              => $request->pc_qr_code,
                'license_type'            => $request->license_type,
                'fingerprint'             => $request->fingerprint,
                'clearance_issue_date'    => $request->clearance_issue_date,
                'clearance_expiry_date'   => $request->clearance_expiry_date,
                'clearance_country'       => $request->clearance_country,
                'medical_fit'             => $request->boolean('medical_fit'),
                'medical_date'            => $request->medical_date,
                'medical_center'          => $request->medical_center,
            ]);

            $hrProfile->otherInfo()->create([
                'duration_stay_en'  => $request->duration_stay_en,
                'duration_stay_ar'  => $request->duration_stay_ar,
                'arrival_date'      => $request->arrival_date,
                'arrival_date_ar'   => $request->arrival_date_ar,
                'departure_date'    => $request->departure_date,
                'departure_date_ar' => $request->departure_date_ar,
                'contract_period'     => $request->contract_period,
                'salary'              => $request->salary,
                'work_city'           => $request->work_city,
                'employer_name'       => $request->employer_name,
                'employer_phone'      => $request->employer_phone,
                'remarks'             => $request->remarks,
                'business_address_en' => $request->business_address_en,
                'business_address_ar' => $request->business_address_ar,
                'kingdom_address_en'  => $request->kingdom_address_en,
                'kingdom_address_ar'  => $request->kingdom_address_ar,
            ]);

            return $hrProfile;
        });

        AuditLog::record('create', $hrProfile, [], $hrProfile->toArray());

        return $this->afterSaveRedirect($request, $hrProfile, 'HR profile created successfully.');
    }

    /**
     * After a successful save, go straight back to the HR list. The saved record's
     * id is flashed so the list can offer "Print Page 1" / "Print Full File".
     */
    private function afterSaveRedirect(Request $request, HrProfile $hr, string $message)
    {
        // The list's "Saved" card shows this message (no separate layout flash → no duplicate).
        return redirect()->route('hr.index')->with('saved_message', $message)->with('saved_hr_id', $hr->id);
    }

    /**
     * Employment Contract page: editable header fields (prefilled from the HR
     * record) + a bilingual A4 contract printed from the browser. Read-only —
     * nothing entered on this page is saved.
     */
    public function contract(HrProfile $hr)
    {
        $this->authorize('view', $hr);
        $hr->load(['passport', 'visa', 'otherInfo']);

        $demonyms = [
            'BANGLADESH' => 'BANGLADESHI', 'INDIA' => 'INDIAN', 'PAKISTAN' => 'PAKISTANI',
            'NEPAL' => 'NEPALI', 'SRI LANKA' => 'SRI LANKAN', 'PHILIPPINES' => 'FILIPINO',
            'INDONESIA' => 'INDONESIAN', 'MYANMAR' => 'MYANMAR', 'KENYA' => 'KENYAN',
            'UGANDA' => 'UGANDAN', 'ETHIOPIA' => 'ETHIOPIAN', 'NIGERIA' => 'NIGERIAN',
        ];
        $nationality = strtoupper(trim((string) $hr->nationality));

        return view('agency.hr.contract', [
            'hr'       => $hr,
            'contract' => [
                'passport'     => $hr->passport?->passport_number ?? '',
                'firstParty'   => $hr->visa?->sponsor_name_ar ?: ($hr->visa?->sponsor_name ?? ''),
                'firstPartyEn' => $hr->visa?->sponsor_name ?? '',
                'secondParty'  => mb_strtoupper((string) $hr->full_name_en),
                'nationality'  => $demonyms[$nationality] ?? $nationality,
                'profession'   => $hr->visa?->profession_en ?: ($hr->occupation ?? ''),
                'salary'       => $hr->otherInfo?->salary ? (string) (int) $hr->otherInfo->salary : '1000',
                'years'        => '2',
                'city'         => 'Dhaka',
            ],
        ]);
    }

    public function show(HrProfile $hr)
    {
        $this->authorize('view', $hr);

        $hr->load(['agent', 'passport', 'visa', 'clearance', 'otherInfo', 'createdBy', 'updatedBy',
            // whereHas drops items of soft-deleted lists (their embassyList would load as null)
            'embassyListItems' => fn ($q) => $q->whereHas('embassyList'),
            'embassyListItems.embassyList']);

        return view('agency.hr.show', compact('hr'));
    }

    public function edit(HrProfile $hr)
    {
        $this->authorize('update', $hr);

        $hr->load(['passport', 'visa', 'clearance', 'otherInfo']);

        $agencyId = auth()->user()->agency_id;
        $agents   = Agent::forAgency($agencyId)->active()->orderBy('name')->get();

        return view('agency.hr.edit', compact('hr', 'agents'));
    }

    public function update(UpdateHrProfileRequest $request, HrProfile $hr)
    {
        $this->authorize('update', $hr);

        $request->merge($this->normalizeDateInputs($request));

        $oldValues = $hr->toArray();

        DB::transaction(function () use ($request, $hr) {
            $hr->update([
                'agent_id'             => $request->agent_id,
                'file_number'          => $request->file_number,
                'full_name_en'         => $request->full_name_en,
                'full_name_ar'         => $request->full_name_ar,
                'father_name'          => $request->father_name,
                'mother_name'          => $request->mother_name,
                'place_of_birth'       => $request->place_of_birth,
                'nationality'          => $request->nationality,
                'previous_nationality' => $request->previous_nationality,
                'mofa_new'             => $request->mofa_new,
                'mofa_old'             => $request->mofa_old,
                'date_of_birth'        => $request->date_of_birth,
                'gender'               => $request->gender,
                'sect'                 => $request->sect,
                'religion'             => $request->religion,
                'marital_status'       => $request->marital_status,
                'occupation'           => $request->occupation,
                'phone'                => $request->phone,
                'home_address'         => $request->home_address,
                'email'                => $request->email,
                'status'               => $request->status,
                'notes'                => $request->notes,
                'updated_by'           => auth()->id(),
            ]);

            $hr->passport()->updateOrCreate(
                ['hr_profile_id' => $hr->id],
                [
                    'passport_number' => $request->passport_number,
                    'passport_type'   => $request->passport_type ?? 'regular',
                    'issue_date'      => $request->passport_issue_date,
                    'expiry_date'     => $request->passport_expiry_date,
                    'validity_years'  => $request->passport_validity_years,
                    'issue_place'     => $request->passport_issue_place,
                ]
            );

            $hr->visa()->updateOrCreate(
                ['hr_profile_id' => $hr->id],
                [
                    'visa_number'      => $request->visa_number,
                    'visa_type'        => $request->visa_type,
                    'issue_date'       => $request->visa_issue_date,
                    'expiry_date'      => $request->visa_expiry_date,
                    'issue_place'      => $request->visa_issue_place,
                    'issue_place_ar'   => $request->visa_issue_place_ar,
                    'sponsor_name'     => $request->sponsor_name,
                    'sponsor_name_ar'  => $request->sponsor_name_ar,
                    'sponsor_id'       => $request->sponsor_id,
                    'border_number'    => $request->border_number,
                    'profession_en'    => $request->profession_en,
                    'profession_ar'    => $request->profession_ar,
                    'qualification_en' => $request->qualification_en,
                    'qualification_ar' => $request->qualification_ar,
                    'travel_purpose'   => $request->travel_purpose,
                    'musaned_no'       => $request->musaned_no,
                    'wakala_no'        => $request->wakala_no,
                ]
            );

            $hr->clearance()->updateOrCreate(
                ['hr_profile_id' => $hr->id],
                [
                    'police_clearance_number' => $request->police_clearance_number,
                    'pc_qr_code'              => $request->pc_qr_code,
                    'license_type'            => $request->license_type,
                    'fingerprint'             => $request->fingerprint,
                    'clearance_issue_date'    => $request->clearance_issue_date,
                    'clearance_expiry_date'   => $request->clearance_expiry_date,
                    'clearance_country'       => $request->clearance_country,
                    'medical_fit'             => $request->boolean('medical_fit'),
                    'medical_date'            => $request->medical_date,
                    'medical_center'          => $request->medical_center,
                ]
            );

            $hr->otherInfo()->updateOrCreate(
                ['hr_profile_id' => $hr->id],
                [
                    'duration_stay_en'  => $request->duration_stay_en,
                    'duration_stay_ar'  => $request->duration_stay_ar,
                    'arrival_date'      => $request->arrival_date,
                    'arrival_date_ar'   => $request->arrival_date_ar,
                    'departure_date'    => $request->departure_date,
                    'departure_date_ar' => $request->departure_date_ar,
                    'contract_period'     => $request->contract_period,
                    'salary'              => $request->salary,
                    'work_city'           => $request->work_city,
                    'employer_name'       => $request->employer_name,
                    'employer_phone'      => $request->employer_phone,
                    'remarks'             => $request->remarks,
                    'business_address_en' => $request->business_address_en,
                    'business_address_ar' => $request->business_address_ar,
                    'kingdom_address_en'  => $request->kingdom_address_en,
                    'kingdom_address_ar'  => $request->kingdom_address_ar,
                ]
            );
        });

        AuditLog::record('update', $hr, $oldValues, $hr->fresh()->toArray());

        return $this->afterSaveRedirect($request, $hr, 'HR profile updated successfully.');
    }

    public function destroy(HrProfile $hr)
    {
        $this->authorize('delete', $hr);

        AuditLog::record('delete', $hr, $hr->toArray(), []);

        $hr->delete();

        return redirect()->route('hr.index')
            ->with('success', 'HR profile deleted successfully.');
    }

    public function lookupByPassport(Request $request)
    {
        $request->validate(['passport_no' => 'required|string|max:50']);

        $agencyId = auth()->user()->agency_id;

        $hr = HrProfile::with([
                'agent:id,name',
                'passport:id,hr_profile_id,passport_number',
                'visa:id,hr_profile_id,visa_number,profession_en',
            ])
            ->forAgency($agencyId)
            ->whereHas('passport', fn($q) => $q->where('passport_number', $request->passport_no))
            ->first();

        if (! $hr) {
            return response()->json([
                'found'   => false,
                'message' => 'No candidate found with that passport number in your agency.',
            ]);
        }

        return response()->json([
            'found'        => true,
            'id'           => $hr->id,
            'full_name_en' => $hr->full_name_en,
            'full_name_ar' => $hr->full_name_ar ?? '',
            'nationality'  => $hr->nationality,
            'passport_no'  => $hr->passport?->passport_number ?? '',
            'visa_no'      => $hr->visa?->visa_number ?? '',
            'agent_name'   => $hr->agent?->name ?? '',
            'profession'   => $hr->visa?->profession_en ?? ($hr->occupation ?? ''),
        ]);
    }

    /**
     * Fetch medical fitness status from Wafid for the HR form's medical fields.
     * Auth + agency scope come from the route middleware; this endpoint reads
     * no agency data, it only proxies a lookup, so nothing tenant-sensitive is
     * exposed. Always returns JSON (never throws) so the form degrades cleanly.
     */
    public function lookupMedicalStatus(Request $request, WafidMedicalLookupService $wafid)
    {
        $this->authorize('create', HrProfile::class);

        $data = $request->validate([
            'passport_no' => 'required|string|max:50',
            'nationality' => 'required|string|max:60',
        ]);

        $result = $wafid->lookup($data['passport_no'], $data['nationality']);

        return response()->json($result);
    }

    /**
     * Parse a pasted / uploaded Enjaz "Visa Details" result into form values.
     * Always returns JSON.
     *
     * NOTE: the automated Enjaz business-login path (EnjazVisaLookupService) is
     * intentionally NOT wired in here — visa.mofa.gov.sa disallows automated
     * access (robots.txt) and its login requires an OTP that cannot be scripted.
     * Only the offline paste/upload parser is used.
     */
    public function parseVisaPaste(Request $request, EnjazPastedResultParser $parser)
    {
        $this->authorize('create', HrProfile::class);

        $request->validate([
            'pasted_text' => 'nullable|string|max:50000',
            'file'        => 'nullable|file|mimes:pdf,html,htm,txt|max:5120',
            'visa_number' => 'nullable|string|max:50',
        ]);

        $result = $parser->parse($request->input('pasted_text'), $request->file('file'));

        return response()->json($result);
    }

    private function enforcePlanLimit(): void
    {
        $user         = auth()->user();
        $subscription = $user->agency?->activeSubscription;
        $plan         = $subscription?->plan;

        if (! $plan) {
            abort(403, 'No active subscription.');
        }

        $maxHr = $plan->max_hr;

        if ($maxHr >= 9999) {
            return;
        }

        $currentCount = HrProfile::where('agency_id', $user->agency_id)->count();

        if ($currentCount >= $maxHr) {
            abort(403, "HR profile limit reached ({$maxHr}). Please upgrade your plan.");
        }
    }
}
