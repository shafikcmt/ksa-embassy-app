<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\HrProfile;
use App\Models\MofaApplication;
use App\Services\PassengerBoardService;
use App\Services\HrMofaApplicationService;
use App\Services\VisaMergeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * ERP → "Manpower": passenger list (contract print) and the e-visa + Enjaz file. The extension's fetched
 * pages are joined and kept per passenger on the private disk; the manual upload form stores nothing.
 */
class VisaMergeController extends Controller
{
    public function index(Request $request, PassengerBoardService $board)
    {
        // The list; a passport (or ?upload=1) opens the file joining form.
        if (! $request->filled('passport') && ! $request->boolean('upload')) {
            return $this->list($request);
        }
        $agency = auth()->user()->agency;
        $passport = mb_strtoupper(trim((string) $request->query('passport', '')));
        $row = $passport !== '' ? $board->rows((int) $agency->id)->firstWhere('passport', $passport) : null;
        $visa = $row['hr']->visa ?? null;

        return view('erp.visa-merge.index', [
            'values' => [
                'passport'   => $passport,
                'visa_no'    => $visa?->visa_number ?: (($row['application'] ?? null)?->visa_no ?? ''),
                'sponsor_id' => $visa?->sponsor_id ?: (($row['application'] ?? null)?->sponsor_id ?? ''),
                'rl_no'      => preg_replace('/\D/', '', (string) $agency->rl_number),
            ],
        ]);
    }

    private function list(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';

        $rows = HrProfile::forAgency((int) $request->user()->agency_id)
            ->with(['passport', 'visa'])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('full_name_en', 'like', $like)
                ->orWhereHas('passport', fn ($p) => $p->where('passport_number', 'like', $like))
                ->orWhereHas('visa', fn ($v) => $v->where('sponsor_name', 'like', $like))))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        $agencyId = (int) $request->user()->agency_id;
        $passports = $rows->getCollection()->map(fn ($hr) => $hr->passport?->passport_number)->filter()->all();
        $applications = MofaApplication::where('agency_id', $agencyId)->whereIn('passport_no', $passports)
            ->whereNotNull('application_no')->orderBy('id')->pluck('application_no', 'passport_no');

        $lookups = $rows->getCollection()->mapWithKeys(fn ($hr) => [$hr->id => [
            'passport'       => (string) $hr->passport?->passport_number,
            'application_no' => (string) ($applications[$hr->passport?->passport_number] ?? ($hr->mofa_new ?: $hr->mofa_old)),
            'visa_no'        => (string) $hr->visa?->visa_number,
            'sponsor_id'     => (string) $hr->visa?->sponsor_id,
            'name'           => (string) $hr->full_name_en,
        ]]);
        $saved = $rows->getCollection()->filter(fn ($hr) => Storage::disk('local')->exists($this->path($hr)))->pluck('id')->all();

        return view('erp.visa-merge.list', compact('rows', 'q', 'lookups', 'saved'));
    }

    /** The saved e-visa + Enjaz file of one passenger. */
    public function file(HrProfile $hr)
    {
        $this->authorize('view', $hr);
        abort_unless(Storage::disk('local')->exists($this->path($hr)), 404);

        return response(Storage::disk('local')->get($this->path($hr)), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="visa-enjaz-'.$hr->id.'.pdf"',
            'Cache-Control'       => 'no-store',
        ]);
    }

    /** The two pages the extension fetched: join them and keep the file. */
    public function saveFile(Request $request, HrProfile $hr, VisaMergeService $merger, HrMofaApplicationService $mofa)
    {
        $this->authorize('view', $hr);
        $data = $request->validate(['evisa' => 'required|file|mimes:pdf|max:10240', 'enjaz' => 'required|file|mimes:pdf|max:10240',
            'photo' => 'nullable|string|max:9000000', 'application_date' => 'nullable|date_format:Y/m/d']);

        try {
            $paths = [$request->file('evisa')->getRealPath(), $request->file('enjaz')->getRealPath()];
            $bytes = $merger->merge($paths, [], $merger->textlessPages($paths));
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'The fetched pages could not be joined.'], 422);
        }
        Storage::disk('local')->put($this->path($hr), $bytes);

        // The photo and date on the fetched pages complete this passenger's MOFA Application.
        if ($request->user()->agency?->activeSubscription?->isActive()) {
            $mofa->completeFromVisaPages($hr, $data['photo'] ?? null, $data['application_date'] ?? null, $request->user()->id);
        }

        return response()->json(['url' => route('erp.visa-merge.file', $hr)]);
    }

    /** The small "Edit" popup: the two parties of the Manpower papers, saved on the HR record. */
    public function parties(Request $request, HrProfile $hr)
    {
        $this->authorize('update', $hr);
        $data = $request->validate(['second_party' => 'required|string|max:255', 'first_party' => 'nullable|string|max:255']);

        $hr->update(['full_name_en' => trim($data['second_party'])]);
        if (filled($data['first_party'] ?? null)) {   // an empty box never wipes a saved company name
            $hr->visa()->updateOrCreate([], ['sponsor_name' => trim($data['first_party'])]);
        }

        return back()->with('status', 'Saved.');
    }

    private function path(HrProfile $hr): string
    {
        return 'manpower/'.(int) $hr->agency_id.'/'.$hr->id.'.pdf';
    }

    public function store(Request $request, VisaMergeService $merger)
    {
        $data = $request->validate([
            'evisa' => 'required|file|mimes:pdf|max:10240',
            'enjaz' => 'required|file|mimes:pdf|max:10240',
            'marks' => 'nullable|string|max:20000',
            'skip'  => 'nullable|string|max:2000',
            'name'  => 'nullable|string|max:30|regex:/^[A-Za-z0-9]*$/',
        ]);

        $box = fn ($v) => max(0, min(1, (float) $v));
        $marks = collect(json_decode($data['marks'] ?? '[]', true) ?: [])->take(200)
            ->filter(fn ($m) => is_array($m) && isset($m['file'], $m['page'], $m['x'], $m['y'], $m['w'], $m['h']))
            ->map(fn ($m) => ['file' => (int) $m['file'], 'page' => (int) $m['page'],
                'x' => $box($m['x']), 'y' => $box($m['y']), 'w' => $box($m['w']), 'h' => $box($m['h'])])
            ->values()->all();
        $skip = collect(json_decode($data['skip'] ?? '[]', true) ?: [])->take(50)
            ->filter(fn ($s) => is_array($s) && isset($s['file'], $s['page']))
            ->map(fn ($s) => ['file' => (int) $s['file'], 'page' => (int) $s['page']])->values()->all();

        try {
            $bytes = $merger->merge([$request->file('evisa')->getRealPath(), $request->file('enjaz')->getRealPath()], $marks, $skip);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['evisa' => 'One of these PDFs could not be read. Open it, choose Print → Save as PDF, and upload the new file.']);
        }

        return response($bytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="manpower-'.($data['name'] ?: 'visa').'.pdf"',
            'Cache-Control'       => 'no-store',
        ]);
    }
}
