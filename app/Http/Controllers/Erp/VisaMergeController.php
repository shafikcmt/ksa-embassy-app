<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\HrProfile;
use App\Support\PrintDataMapper;
use App\Services\PassengerBoardService;
use App\Services\VisaMergeService;
use Illuminate\Http\Request;

/** ERP → "Manpower": passenger list, agreement print and the e-visa + Enjaz join (files not stored). */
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
            ->whereHas('passport', fn ($w) => $w->whereNotNull('passport_number'))
            ->whereHas('visa', fn ($w) => $w->whereNotNull('sponsor_name')->orWhereNotNull('visa_number'))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('full_name_en', 'like', $like)
                ->orWhereHas('passport', fn ($p) => $p->where('passport_number', 'like', $like))
                ->orWhereHas('visa', fn ($v) => $v->where('sponsor_name', 'like', $like))))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('erp.visa-merge.list', ['rows' => $rows, 'q' => $q]);
    }

    /** Printable employment agreement, filled from the HR record. */
    public function agreement(HrProfile $hr)
    {
        abort_unless((int) $hr->agency_id === (int) auth()->user()->agency_id, 403);
        $hr->load(['agent', 'passport', 'visa', 'clearance', 'otherInfo', 'agency']);
        $data = PrintDataMapper::forHr($hr);

        return view('prints.manpower-agreement', [
            'firstParty'  => $data['sponsor_name'],
            'secondParty' => $data['full_name_en_upper'],
            'passport'    => $data['passport_no'],
            'nationality' => $data['nationality'] === 'Bangladeshi' ? 'Bangladesh' : $data['nationality'],
            'profession'  => mb_strtoupper((string) ($data['profession_en'] ?: $data['occupation'])),
            'salary'      => $hr->otherInfo?->salary ? (string) (int) $hr->otherInfo->salary : '1000',
        ]);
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
