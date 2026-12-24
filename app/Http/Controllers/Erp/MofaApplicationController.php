<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\ExtensionToken;
use App\Models\MofaApplication;
use App\Services\BarcodeService;
use App\Services\HrMofaApplicationService;
use App\Services\MofaApplicationLookup;
use App\Services\MofaPhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * ERP → "MOFA Application": the embassy-format application printout.
 * Entirely separate from the MOFA Entry tracker (own table, own routes).
 * Tenancy: every query is scoped to the signed-in user's agency_id.
 */
class MofaApplicationController extends Controller
{
    private function agencyId(): int
    {
        return (int) auth()->user()->agency_id;
    }

    private function authorizeApp(MofaApplication $app): void
    {
        abort_unless((int) $app->agency_id === $this->agencyId(), 403);
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $apps = MofaApplication::forAgency($this->agencyId())
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
                $w->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('passport_no', 'like', $like)
                    ->orWhere('application_no', 'like', $like)->orWhere('visa_no', 'like', $like));
            })
            ->when(in_array($status, ['draft', 'ready'], true), fn ($w) => $w->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        $counts = MofaApplication::forAgency($this->agencyId())->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        return view('erp.mofa-applications.index', [
            'apps' => $apps, 'q' => $q, 'status' => $status, 'counts' => $counts,
            'storeUrl' => \App\Support\SiteSettings::url('site_extension_url'),
        ]);
    }

    public function create(Request $request)
    {
        return view('erp.mofa-applications.form', ['app' => new MofaApplication(MofaApplication::DEFAULTS), 'prefill' => $request->only('passport_no')]);
    }

    public function edit(MofaApplication $mofaApplication)
    {
        $this->authorizeApp($mofaApplication);

        return view('erp.mofa-applications.form', ['app' => $mofaApplication, 'prefill' => []]);
    }

    private function rules(): array
    {
        $date = ['nullable', 'date', 'after:1900-01-01', 'before:2200-01-01'];

        return [
            'application_no'   => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-]*$/'],
            'application_date' => $date,
            'saudi_mission'    => 'nullable|string|max:100',
            'visa_type'        => 'nullable|string|max:60',
            'entries'          => 'nullable|string|max:60',
            'sponsor_name'     => 'nullable|string|max:200',
            'arabic_name'      => 'nullable|string|max:200',
            'name'             => 'required|string|max:200',
            'passport_no'      => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
            'passport_type'    => 'nullable|string|max:40',
            'passport_expiry'  => $date,
            'date_of_birth'    => $date,
            'place_of_birth'   => 'nullable|string|max:100',
            'nationality'      => 'nullable|string|max:80',
            'gender'           => ['nullable', Rule::in(['Male', 'Female'])],
            'occupation'       => 'nullable|string|max:150',
            'purpose'          => 'nullable|string|max:60',
            'visa_no'          => 'nullable|string|max:40',
            'visa_date'        => 'nullable|string|max:20',
            'sponsor_id'       => 'nullable|string|max:40',
            'status'           => ['nullable', Rule::in(['draft', 'ready'])],
            'photo_data'       => 'nullable|string|max:9000000',
            'hr_profile_id'    => 'nullable|integer',
            'mofa_entry_id'    => 'nullable|integer',
        ];
    }

    private function save(Request $request, MofaApplication $app, MofaPhotoService $photos)
    {
        $data = $request->validate($this->rules());
        $agencyId = $this->agencyId();

        // Linked records must belong to this agency (never trust the client).
        $hrId = ! empty($data['hr_profile_id'])
            ? \App\Models\HrProfile::forAgency($agencyId)->whereKey($data['hr_profile_id'])->value('id') : null;
        $entryId = ! empty($data['mofa_entry_id'])
            ? \App\Models\MofaEntry::forAgency($agencyId)->whereKey($data['mofa_entry_id'])->value('id') : null;

        $fill = collect($data)->except(['photo_data', 'hr_profile_id', 'mofa_entry_id'])->all();
        $fill['status'] = $data['status'] ?? $app->status ?? 'draft';
        $fill['hr_profile_id'] = $hrId;
        $fill['mofa_entry_id'] = $entryId;
        $fill['agency_id'] = $agencyId;
        $fill['updated_by'] = auth()->id();
        if (! $app->exists) {
            $fill['created_by'] = auth()->id();
            $fill['source'] = 'manual';
        }

        // The photo must be the visa photo, so it only ever comes from Enjaz (through the extension).
        // There is no manual upload; a record saved without it is filled in automatically later.
        $path = $app->photo_path;
        if (! empty($data['photo_data'])) {
            $path = $photos->store($agencyId, $data['photo_data'], $path) ?? $path;
        }
        $fill['photo_path'] = $path;

        $app->fill($fill)->save();

        return $app;
    }

    public function store(Request $request, MofaPhotoService $photos)
    {
        $app = $this->save($request, new MofaApplication(), $photos);

        return redirect()->route('erp.mofa-applications.show', $app)->with('success', 'MOFA Application saved.');
    }

    public function update(Request $request, MofaApplication $mofaApplication, MofaPhotoService $photos)
    {
        $this->authorizeApp($mofaApplication);
        $this->save($request, $mofaApplication, $photos);

        return redirect()->route('erp.mofa-applications.show', $mofaApplication)->with('success', 'MOFA Application updated.');
    }

    public function destroy(MofaApplication $mofaApplication, MofaPhotoService $photos)
    {
        $this->authorizeApp($mofaApplication);
        // Soft delete: the row (and its photo) stay recoverable.
        $mofaApplication->delete();

        return redirect()->route('erp.mofa-applications.index')->with('success', 'MOFA Application deleted.');
    }

    /** "Check" button: pre-fill from HR / MOFA Entry records of this agency. */
    public function check(Request $request, MofaApplicationLookup $lookup): JsonResponse
    {
        $request->validate([
            'passport_no' => 'nullable|string|max:30',
            'visa_no'     => 'nullable|string|max:40',
            'sponsor_id'  => 'nullable|string|max:40',
        ]);
        abort_unless($request->filled('passport_no') || $request->filled('visa_no') || $request->filled('sponsor_id'), 422, 'Enter a passport, visa or sponsor ID.');

        return response()->json($lookup->find($this->agencyId(), $request->input('passport_no'), $request->input('visa_no'), $request->input('sponsor_id')));
    }

    public function photo(MofaApplication $mofaApplication, MofaPhotoService $photos)
    {
        $this->authorizeApp($mofaApplication);
        $bytes = $photos->bytes($mofaApplication->photo_path, $this->agencyId());
        abort_unless($bytes, 404);

        return response($bytes, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=300', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Preview page (browser print) — ?download=1 returns the mPDF file. */
    public function show(Request $request, MofaApplication $mofaApplication, MofaPhotoService $photos, BarcodeService $barcode)
    {
        $this->authorizeApp($mofaApplication);

        // Preview is always allowed; the PDF download needs the Enjaz photo (it must match the visa).
        if (! $mofaApplication->photo_path && $request->boolean('download')) {
            return redirect()->route('erp.mofa-applications.show', $mofaApplication)
                ->withErrors(['photo' => 'The PDF needs the visa photo. It will be fetched automatically when you are logged in to Enjaz.']);
        }

        $data = [
            'app'        => $mofaApplication,
            'photoSrc'   => $photos->dataUri($mofaApplication->photo_path, $this->agencyId()),
            'barcodeSrc' => $barcode->make($mofaApplication->application_no),
            'visaBarcodeSrc' => $barcode->make($mofaApplication->visa_no),
            'logoSrc'    => HrMofaApplicationService::logoSrc(),
        ];

        if ($request->boolean('download')) {
            return app(HrMofaApplicationService::class)->download($data, 'mofa-application-'.($mofaApplication->passport_no ?: $mofaApplication->id));
        }

        return view('prints.mofa-application', $data + [
            '_downloadUrl' => $request->fullUrlWithQuery(['download' => 1]),
            '_backUrl'     => route('erp.mofa-applications.index'),
            '_editUrl'     => route('erp.mofa-applications.edit', $mofaApplication),
            '_photoUrl'    => route('erp.mofa-applications.photo.fetch', $mofaApplication),
        ]);
    }

    /** Photo read from the official visa page. Fill-only: a saved photo or date stays. */
    public function saveFetchedPhoto(Request $request, MofaApplication $mofaApplication, MofaPhotoService $photos)
    {
        abort_unless($mofaApplication->agency_id === $this->agencyId(), 404);
        abort_unless((bool) $request->user()->agency?->activeSubscription?->isActive(), 403, 'Subscription expired.');
        $data = $request->validate(['photo' => 'required|string|max:9000000', 'application_date' => 'nullable|date_format:Y/m/d']);

        if (! $mofaApplication->photo_path) {
            $path = $photos->store($this->agencyId(), $data['photo']);
            abort_unless((bool) $path, 422, 'The photo could not be read.');
            $mofaApplication->photo_path = $path;
        }
        if (! $mofaApplication->application_date && ! empty($data['application_date'])) {
            $mofaApplication->application_date = str_replace('/', '-', $data['application_date']);
        }
        if (filled($mofaApplication->application_no) && filled($mofaApplication->visa_no)) {
            $mofaApplication->status = 'ready';
        }
        $mofaApplication->updated_by = $request->user()->id;
        $mofaApplication->save();

        return response()->json(['ok' => true]);
    }

    /**
     * Live preview of the form (nothing is saved). Renders the same 3-page layout as the PDF so the agent
     * can see exactly what will be printed, including the photo fetched from Enjaz.
     */
    public function preview(Request $request, MofaPhotoService $photos, BarcodeService $barcode)
    {
        $keys = ['application_no', 'application_date', 'saudi_mission', 'visa_type', 'entries', 'sponsor_name', 'arabic_name', 'name',
            'passport_no', 'passport_type', 'passport_expiry', 'date_of_birth', 'place_of_birth', 'nationality', 'gender', 'occupation', 'purpose', 'visa_no', 'visa_date', 'sponsor_id'];
        $in = collect($request->only($keys))->map(fn ($x) => is_string($x) ? mb_substr(trim($x), 0, 300) : null)->all();
        foreach (['application_date', 'passport_expiry', 'date_of_birth'] as $k) {
            if (! empty($in[$k]) && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $in[$k])) {
                $in[$k] = null;
            }
        }
        $app = new MofaApplication(array_filter($in, fn ($x) => $x !== null && $x !== ''));

        $photoSrc = null;
        $raw = (string) $request->input('photo_data');
        if (preg_match('#^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=\s]+$#', $raw) && strlen($raw) < 9000000) {
            $photoSrc = $raw;
        } elseif ($id = (int) $request->input('application_id')) {
            $own = MofaApplication::forAgency($this->agencyId())->whereKey($id)->first();
            $photoSrc = $own ? $photos->dataUri($own->photo_path, $this->agencyId()) : null;
        }

        return view('prints.mofa-application', [
            'app'        => $app,
            'photoSrc'   => $photoSrc,
            'barcodeSrc' => $barcode->make($app->application_no),
            'visaBarcodeSrc' => $barcode->make($app->visa_no),
            'logoSrc'    => HrMofaApplicationService::logoSrc(),
            '_embed'     => true,
        ]);
    }

    /**
     * Builds the extension ZIP on the fly with THIS site's address written into the manifest,
     * so the same download works on any domain. Install: extract → chrome://extensions →
     * Developer mode → Load unpacked.
     */
    public function downloadExtension(Request $request)
    {
        abort_unless(class_exists(\ZipArchive::class), 500, 'ZIP support is not enabled on this server.');
        $dir = base_path('browser-extension');
        abort_unless(is_dir($dir), 404);

        $origin = $request->getSchemeAndHttpHost();
        $tmp = tempnam(sys_get_temp_dir(), 'vdpext');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);

        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
            $body = file_get_contents($file->getPathname());
            if ($rel === 'manifest.json') {
                $body = str_replace('__APP_MATCH__', $origin.'/*', $body);
            }
            // At the root: Windows “Extract All” already makes a folder named after the ZIP.
            $zip->addFromString($rel, $body);
        }
        $zip->close();

        return response()->download($tmp, 'visadeskpro-extension.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }

    /** One-click "Connect extension": issues a token the page hands to the extension. */
    public function issueExtensionToken(Request $request): JsonResponse
    {
        [$token, $plain] = ExtensionToken::issue($request->user());

        return response()->json([
            'token'   => $plain,
            'expires' => $token->expires_at->toIso8601String(),
            'agency'  => $request->user()->agency?->name,
            'base'    => url('/ext-api'),
        ])->header('Cache-Control', 'no-store');
    }

    public function revokeExtensionTokens(Request $request)
    {
        ExtensionToken::where('user_id', $request->user()->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);

        return back()->with('success', 'Browser extension disconnected.');
    }
}
