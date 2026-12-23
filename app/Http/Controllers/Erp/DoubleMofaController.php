<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Erp\Concerns\RendersPrintableList;
use App\Models\Agent;
use App\Models\DoubleMofa;
use App\Models\ErpSetting;
use App\Models\PaymentReceipt;
use App\Services\CsvImportService;
use App\Services\ErpPaymentService;
use App\Services\PassportRecordFinder;
use App\Services\PdfGeneratorService;
use App\Support\NumberToWords;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ERP Double MOFA (E2) — passports billed for a repeated MOFA. Money-bearing.
 *
 * billing_amount is SNAPSHOTTED from erp_settings.double_mofa_rate at creation
 * (pre-filled in the form, editable per row) so later rate changes never rewrite
 * historical bills. Status (unpaid/partial/paid) is payment-derived and only
 * ErpPaymentService writes paid_amount + status. All actions are agency-scoped.
 *
 * E7e adds CSV export (staff-visible) + import (admin-only). Import mirrors manual
 * Add EXACTLY: billing_amount comes straight from the CSV column (the rate is only
 * a form pre-fill, which manual Add never reads at store() time, so import does not
 * either); there is NO status column (status is payment-derived and defaults to
 * 'unpaid'); paid_amount is not fillable → defaults 0 and the payment_receipts
 * ledger is never touched. Importable columns are the manual-Add fields only.
 */
class DoubleMofaController extends Controller
{
    use RendersPrintableList;

    private const CSV_HEADERS = [
        'mofa_date', 'full_name', 'passport_no',
        'visa_serial', 'reference', 'billing_amount',
    ];

    private const IMPORT_SESSION_KEY = 'erp_double_mofa_import_path';

    public function index()
    {
        $agencyId = auth()->user()->agency_id;

        $entries = $this->listing($agencyId);

        $totalBilled    = (float) $entries->sum(fn ($e) => (float) $e->billing_amount);
        $totalCollected = (float) $entries->sum(fn ($e) => (float) $e->paid_amount);

        // Reference combo-box suggestions: active Agent names + this agency's own
        // previously-typed references, deduped and sorted. Free text still allowed.
        $referenceOptions = Agent::forAgency($agencyId)->active()->orderBy('name')->pluck('name')
            ->merge(DoubleMofa::forAgency($agencyId)->whereNotNull('reference')->distinct()->pluck('reference'))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('erp.double-mofa.index', [
            'entries'        => $entries,
            'statuses'       => DoubleMofa::STATUSES,
            'defaultRate'    => $this->currentRate($agencyId),
            'totalBilled'    => $totalBilled,
            'totalCollected' => $totalCollected,
            'totalDue'       => $totalBilled - $totalCollected,
            'referenceOptions' => $referenceOptions,
            'agentOptions'     => Agent::referenceOptions($agencyId),
            'agentFilter'      => self::agentFilter(),
        ]);
    }

    /** Print the full module list (E7a) — reuses the EXACT index() query + totals. */
    public function printPdf(PdfGeneratorService $pdf)
    {
        $entries = $this->listing(auth()->user()->agency_id);

        $money = fn ($v) => '৳ ' . number_format((float) $v, 2);
        $billed    = (float) $entries->sum(fn ($e) => (float) $e->billing_amount);
        $collected = (float) $entries->sum(fn ($e) => (float) $e->paid_amount);

        $columns = [
            ['label' => 'Date'], ['label' => 'Name'], ['label' => 'Visa Serial'], ['label' => 'Passport'],
            ['label' => 'Old MOFA #'], ['label' => 'Reference'], ['label' => 'Billed', 'align' => 'right'], ['label' => 'Paid', 'align' => 'right'],
            ['label' => 'Unpaid', 'align' => 'right'], ['label' => 'Status'],
        ];
        $rows = $entries->map(fn (DoubleMofa $e) => [
            $e->mofa_date->format('d M Y'), $e->full_name, $e->visa_serial ?: '—', $e->passport_no,
            $e->old_mofa_number ?: '—', $e->reference ?: '—', $money($e->billing_amount), $money($e->paid_amount), $money($e->unpaid), $e->statusLabel(),
        ])->all();

        $totals = ['Totals', '', '', '', '', '', $money($billed), $money($collected), $money($billed - $collected), ''];

        return $this->respondPrintableList($pdf, [
            'title'    => 'Double MOFA',
            'agency'   => auth()->user()->agency,
            'generated'=> now(),
            'subtitle' => $entries->count() . ' entr' . ($entries->count() === 1 ? 'y' : 'ies')
                          . ' · Billed ' . $money($billed) . ' · Collected ' . $money($collected),
            'columns'  => $columns,
            'rows'     => $rows,
            'totals'   => $totals,
        ], 'double-mofa-' . now()->format('Y-m-d'), 'erp.double-mofa');
    }

    /** Shared listing used by both index() and printPdf() (oldest-first). */
    private function listing(int $agencyId): Collection
    {
        return DoubleMofa::forAgency($agencyId)
            ->with(['createdBy:id,name', 'receipts.receivedBy:id,name'])
            // Agent filter (?agent=): Reference stores the agent's name. Shared by list, totals, print and CSV.
            ->when(self::agentFilter(), fn ($q, $agent) => $q->where('reference', $agent))
            // Month / From / To filter on the entry date, for the same four places.
            ->tap(fn ($q) => \App\Support\EntryDate::apply($q, \App\Support\EntryDate::range()['from'], \App\Support\EntryDate::range()['to'], 'mofa_date'))
            ->orderBy('mofa_date')->orderBy('id')
            ->get();
    }

    private static function agentFilter(): string
    {
        return mb_substr(trim((string) request()->query('agent', '')), 0, 191);
    }

    public function store(Request $request, PassportRecordFinder $finder)
    {
        $data = $this->validated($request);
        $agencyId = auth()->user()->agency_id;

        // Warn-and-confirm when the passport already exists ANYWHERE in the ERP
        // (Medical / MOFA / Double MOFA / Stamping / BMET / Delivery). Never a hard
        // block: "Continue Anyway" re-submits with confirm_duplicate=1. This is the
        // server-side guard; the form's pre-submit AJAX modal is only a convenience.
        if (! $request->boolean('confirm_duplicate')) {
            $matches = $finder->find((int) $agencyId, $data['passport_no']);

            if ($matches) {
                return back()->withInput()->with('passport_matches', $matches);
            }
        }

        // Snapshot: whatever billing_amount is submitted is frozen on the row.
        DoubleMofa::create($data + [
            'agency_id'  => $agencyId,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
            // status defaults to 'unpaid'; paid_amount defaults 0 (not fillable).
        ]);

        // Non-blocking info folded into the existing success flash (no new flash key,
        // no view change). Same forAgency + passport_no predicate as the CSV-import
        // notice; .count() replaces .exists() to tally. Only shown when > 1.
        $count = DoubleMofa::forAgency($agencyId)->where('passport_no', $data['passport_no'])->count();
        $message = 'Double MOFA entry added.'
            . ($count > 1 ? " Note: this passport now has {$count} Double MOFA entries." : '');

        return redirect()->route('erp.double-mofa')->with('success', $message);
    }

    public function update(Request $request, DoubleMofa $doubleMofa, ErpPaymentService $payments)
    {
        $this->authorizeAgency($doubleMofa);

        $data = $this->validated($request);

        // Money-integrity guard: billing can never drop below what is already paid.
        if ((float) $data['billing_amount'] < (float) $doubleMofa->paid_amount) {
            return back()
                ->with('error', 'Billing amount cannot be less than the amount already paid ('.$doubleMofa->paid_amount.').')
                ->withInput();
        }

        $doubleMofa->update($data + ['updated_by' => auth()->id()]);

        // Billing changed → re-derive payment status (unpaid/partial/paid) from
        // the ledger under a lock. paid_amount is untouched (ledger unchanged).
        $payments->recompute($doubleMofa->refresh());

        return redirect()->route('erp.double-mofa')->with('success', 'Double MOFA entry updated.');
    }

    public function destroy(DoubleMofa $doubleMofa)
    {
        $this->authorizeAgency($doubleMofa);

        if ($doubleMofa->receipts()->exists()) {
            return back()->with('error', 'Cannot delete a Double MOFA that has payment records. Reverse the payments first.');
        }

        $doubleMofa->delete();

        return redirect()->route('erp.double-mofa')->with('success', 'Double MOFA entry deleted.');
    }

    public function receivePayment(Request $request, DoubleMofa $doubleMofa, ErpPaymentService $payments)
    {
        $this->authorizeAgency($doubleMofa);
        abort_unless(auth()->user()->isAgencyAdmin() || auth()->user()->can('erp_receive_payment'), 403); // admin OR granted staff

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'note'   => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $payments->receivePayment($doubleMofa, (float) $validated['amount'], $validated['note'] ?? null, auth()->id());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Return to wherever the payment was taken (module page OR Due List),
        // falling back to the Double MOFA page if there is no referer.
        return redirect()->back(fallback: route('erp.double-mofa'))->with('success', 'Payment recorded.');
    }

    public function reverse(Request $request, PaymentReceipt $receipt, ErpPaymentService $payments)
    {
        abort_unless($receipt->agency_id === auth()->user()->agency_id, 403);
        abort_unless($receipt->payable_type === DoubleMofa::class, 404);
        abort_unless(auth()->user()->isAgencyAdmin(), 403); // money-moving action: admin-only

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:255'],
        ]);

        try {
            $payments->reversePayment($receipt, $validated['note'], auth()->id());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('erp.double-mofa')->with('success', 'Payment reversed.');
    }

    /**
     * Credit Voucher (Payment Received) PDF for a single Double MOFA payment
     * receipt. Ownership guards mirror reverse(): same agency, a DoubleMofa
     * receipt, never a reversal. Double MOFA billing maps to the "Mofa Fee"
     * column (and Total Amount); Processing Fee is blank. Opened inline (new tab).
     */
    public function voucher(PaymentReceipt $receipt, PdfGeneratorService $pdf)
    {
        abort_unless($receipt->agency_id === auth()->user()->agency_id, 403);
        abort_unless($receipt->payable_type === DoubleMofa::class, 404);
        abort_if($receipt->isReversal(), 404);

        /** @var DoubleMofa $mofa */
        $mofa   = $receipt->payable()->firstOrFail();
        $agency = auth()->user()->agency;

        // Point-in-time due: billed − signed-sum of receipts up to and including
        // this one (same sign convention as ErpPaymentService: payment +, reversal −).
        $paidUpTo = (float) PaymentReceipt::where('payable_type', $receipt->payable_type)
            ->where('payable_id', $receipt->payable_id)
            ->where('id', '<=', $receipt->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'reversal' THEN -amount ELSE amount END), 0) AS net")
            ->value('net');

        $billed = (float) $mofa->billing_amount;
        $paid   = (float) $receipt->amount;
        $due    = round($billed - $paidUpTo, 2);

        $voucherNo = 'CV-' . $agency->id . '-' . $receipt->id;

        return $pdf->generateFromView('prints.voucher', [
            'agency'        => $agency,
            'voucherNo'     => $voucherNo,
            'date'          => optional($receipt->received_at)->format('d-M-Y'),
            'referenceName' => $mofa->full_name,
            'rows'          => [[
                'sl'        => 1,
                'passenger' => $mofa->full_name,
                'passport'  => $mofa->passport_no,
                'fee_label' => 'Mofa Fee',
                'fee_amount'=> $billed,
                'total'     => $billed,
                'paid'      => $paid,
                'due'       => $due,
                'remarks'   => $receipt->note,
            ]],
            'grandTotals'   => ['fee' => $billed, 'total' => $billed, 'paid' => $paid],
            'amountInWords' => NumberToWords::taka($paid),
        ], 'voucher-' . $voucherNo, true);
    }

    private function validated(Request $request): array
    {
        return $request->validate($this->rules());
    }

    /** Single source of truth for validation — shared by manual Add and CSV import. */
    private function rules(): array
    {
        return [
            'mofa_date'      => ['required', 'date'],
            'full_name'      => ['required', 'string', 'max:255'],
            'passport_no'    => ['required', 'string', 'max:100'],
            'visa_serial'     => ['nullable', 'string', 'max:100'],
            'old_mofa_number' => ['nullable', 'string', 'max:100'],
            'reference'       => ['nullable', 'string', 'max:255'],
            'billing_amount'  => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ];
    }

    /** CSV data export (E7e) — staff-visible; header matches the import template. */
    public function exportCsv(): StreamedResponse
    {
        $entries = $this->listing(auth()->user()->agency_id);

        return response()->streamDownload(function () use ($entries) {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::CSV_HEADERS);
            foreach ($entries as $e) {
                fputcsv($out, [
                    optional($e->mofa_date)->format('Y-m-d'),
                    $e->full_name, $e->passport_no, $e->visa_serial, $e->reference,
                    number_format((float) $e->billing_amount, 2, '.', ''), // plain decimal, no thousands sep
                ]);
            }
            fclose($out);
        }, 'double-mofa-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function importForm()
    {
        abort_unless(auth()->user()->isAgencyAdmin(), 403);

        return view('erp.import.form', $this->importView() + ['result' => null]);
    }

    public function importTemplate(): StreamedResponse
    {
        abort_unless(auth()->user()->isAgencyAdmin(), 403);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::CSV_HEADERS);
            fclose($out);
        }, 'double-mofa-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function importPreview(Request $request, CsvImportService $importer)
    {
        abort_unless(auth()->user()->isAgencyAdmin(), 403);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $path   = $request->file('file')->store('erp-imports');
        $result = $importer->process(Storage::path($path), $this->importConfig(auth()->user()->agency_id));

        if ($result['fileError']) {
            Storage::delete($path);
            return redirect()->route('erp.double-mofa.import.form')->with('error', $result['fileError']);
        }

        $request->session()->put(self::IMPORT_SESSION_KEY, $path);

        return view('erp.import.form', $this->importView() + ['result' => $result]);
    }

    public function import(Request $request, CsvImportService $importer)
    {
        abort_unless(auth()->user()->isAgencyAdmin(), 403);

        $agencyId = auth()->user()->agency_id;
        $path     = $request->session()->get(self::IMPORT_SESSION_KEY);

        if (! $path || ! Storage::exists($path)) {
            return redirect()->route('erp.double-mofa.import.form')
                ->with('error', 'Import session expired — please upload the file again.');
        }

        $result = $importer->process(Storage::path($path), $this->importConfig($agencyId));

        if (! $result['ok']) {
            return view('erp.import.form', $this->importView() + ['result' => $result])
                ->withErrors(['file' => 'Some rows are invalid — nothing was imported. Fix and re-upload.']);
        }

        // Creates the billing row ONLY, exactly like manual Add: billing_amount is
        // taken straight from the row; paid_amount is not fillable → defaults 0;
        // status defaults 'unpaid'. No ErpPaymentService call, so payment_receipts
        // is never written.
        DB::transaction(function () use ($result, $agencyId) {
            foreach ($result['rows'] as $row) {
                // CSV rows often lack the visa no.: fill it from the passport's other ERP / HR records.
                $attrs = app(\App\Services\ErpPassportDataService::class)->fillForModule('double_mofa', $row['attrs'], $agencyId, (string) ($row['attrs']['passport_no'] ?? ''));
                DoubleMofa::create($attrs + [
                    'agency_id'  => $agencyId,
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]);
            }
        });

        $count = $result['total'];
        Storage::delete($path);
        $request->session()->forget(self::IMPORT_SESSION_KEY);

        return redirect()->route('erp.double-mofa')
            ->with('success', "Imported {$count} Double MOFA entr" . ($count === 1 ? 'y' : 'ies') . '.');
    }

    /** Shared-view props for the parameterized import screen. */
    private function importView(): array
    {
        return [
            'title'         => 'Import Double MOFA — CSV',
            'heading'       => 'Import Double MOFA entries from CSV',
            'back'          => 'erp.double-mofa',
            'formRoute'     => 'erp.double-mofa.import.form',
            'templateRoute' => 'erp.double-mofa.import.template',
            'previewRoute'  => 'erp.double-mofa.import.preview',
            'commitRoute'   => 'erp.double-mofa.import',
            'columnsHint'   => 'mofa_date*, full_name*, passport_no*, visa_serial, reference, billing_amount*',
            'legend'        => [
                'billing_amount: a number (0 or more), max 2 decimals, no thousands separators. Set the exact amount per row (the settings rate is only a form default, not applied on import).',
                'Status and paid amount are NOT imported — every row starts Unpaid; collect payments in the module.',
            ],
            'previewCols'   => [
                ['label' => 'Date', 'key' => 'mofa_date'],
                ['label' => 'Name', 'key' => 'full_name'],
                ['label' => 'Passport', 'key' => 'passport_no'],
                ['label' => 'Billing', 'key' => 'billing_amount'],
            ],
        ];
    }

    /** Import config: date → Y-m-d, currency-strip billing_amount, duplicate-passport notice. No status column. */
    private function importConfig(int $agencyId): array
    {
        return [
            'headers' => self::CSV_HEADERS,
            'rules'   => $this->rules(),
            'normalize' => function (array $r) {
                $a = array_map(fn ($v) => trim((string) $v), $r);

                $a['mofa_date'] = CsvImportService::toYmd($a['mofa_date'] ?? '');

                // amount: strip a stray leading currency symbol/spaces; leave the
                // numeric string for the `numeric`/`min:0` rules to judge.
                $a['billing_amount'] = ltrim($a['billing_amount'] ?? '', " ৳\t");

                foreach (['visa_serial', 'reference'] as $f) {
                    if (($a[$f] ?? '') === '') {
                        $a[$f] = null;
                    }
                }

                return $a;
            },
            'notices' => function (array $a) use ($agencyId) {
                $p = $a['passport_no'] ?? '';
                if ($p !== '' && DoubleMofa::forAgency($agencyId)->where('passport_no', $p)->exists()) {
                    return ["Passport {$p} already has a Double MOFA — added as a repeat."];
                }
                return [];
            },
        ];
    }

    private function currentRate(int $agencyId): float
    {
        $settings = ErpSetting::forAgency($agencyId)->first();

        return $settings ? (float) $settings->double_mofa_rate : 3000.0;
    }

    private function authorizeAgency(DoubleMofa $doubleMofa): void
    {
        abort_unless($doubleMofa->agency_id === auth()->user()->agency_id, 403);
    }
}
