<?php

use App\Http\Controllers\Api\ErpAutoFillController;
use App\Http\Controllers\Erp\AgentKhataController;
use App\Http\Controllers\Erp\DashboardController;
use App\Http\Controllers\Erp\DeliveryController;
use App\Http\Controllers\Erp\DoubleMofaController;
use App\Http\Controllers\Erp\DueListController;
use App\Http\Controllers\Erp\ExpenseController;
use App\Http\Controllers\Erp\ExpenseHeadController;
use App\Http\Controllers\Erp\InvoiceController;
use App\Http\Controllers\Erp\ManpowerController;
use App\Http\Controllers\Erp\BmetController;
use App\Http\Controllers\Erp\MedicalController;
use App\Http\Controllers\Erp\MofaEntryController;
use App\Http\Controllers\Erp\MofaApplicationController;
use App\Http\Controllers\Erp\MofaController;
use App\Http\Controllers\Erp\PassengerController;
use App\Http\Controllers\Erp\PassportLookupController;
use App\Http\Controllers\Erp\PaymentVoucherController;
use App\Http\Controllers\Erp\ProfitLossController;
use App\Http\Controllers\Erp\ReportController;
use App\Http\Controllers\Erp\SettingsController;
use App\Http\Controllers\Erp\StampingController;
use App\Http\Controllers\Erp\VisaStampingController;
use App\Http\Controllers\Erp\VisaMergeController;
use Illuminate\Support\Facades\Route;

/*
 * Manpower and the extension connection are everyday HR work, so staff need either HR or ERP
 * access — not ERP. URLs and names stay under erp.* (the extension and saved links use them).
 */
Route::middleware(['auth', 'agency-access', 'page-access:hr,erp'])
    ->prefix('erp')
    ->name('erp.')
    ->group(function () {
        Route::get('/visa-merge', [VisaMergeController::class, 'index'])->name('visa-merge');
        Route::post('/visa-merge', [VisaMergeController::class, 'store'])->name('visa-merge.store'); // stores nothing
        Route::get('/visa-merge/{hr}/file', [VisaMergeController::class, 'file'])->whereNumber('hr')->name('visa-merge.file');
        Route::post('/visa-merge/{hr}/file', [VisaMergeController::class, 'saveFile'])->whereNumber('hr')->name('visa-merge.file.save');
        Route::post('/visa-merge/{hr}/parties', [VisaMergeController::class, 'parties'])->whereNumber('hr')->name('visa-merge.parties');
        Route::get('/mofa-application/extension/download', [MofaApplicationController::class, 'downloadExtension'])->name('mofa-applications.extension.download');
        Route::post('/mofa-application/extension/token', [MofaApplicationController::class, 'issueExtensionToken'])->name('mofa-applications.extension.token');
        Route::delete('/mofa-application/extension/token', [MofaApplicationController::class, 'revokeExtensionTokens'])->name('mofa-applications.extension.revoke');
    });

/*
 * ERP Suite routes — E0 (shell + settings).
 *
 * Prefixed /erp, named erp.*, and gated behind the same stack every agency
 * module uses: auth + agency-access (tenancy) + page-access:erp (per-staff
 * module gating). Later ERP phases (MOFA, Stamping, Delivery, ledgers, …) add
 * their routes inside this same group.
 */
Route::middleware(['auth', 'agency-access', 'page-access:erp'])
    ->prefix('erp')
    ->name('erp.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/passengers', [PassengerController::class, 'index'])->name('passengers'); // read-only status board

        // ── E6b: Dashboard summary exports ────────────────────────────────────
        // Daily Summary PDF carries NO profit → admin-only (money-action
        // invariant) but not pl-gated. Monthly Summary PDF + Backup CSV carry the
        // owner-only profit + Starting/Ending balance, so they are admin-only AND
        // sit behind `pl-unlocked` — the SAME gate the P/L screen uses (reused,
        // not modified). Admin checks are also enforced in the controller.
        Route::get('/summary/daily/pdf', [DashboardController::class, 'dailySummaryPdf'])->name('summary.daily.pdf');
        Route::middleware('pl-unlocked')->group(function () {
            Route::get('/summary/monthly/pdf', [DashboardController::class, 'monthlySummaryPdf'])->name('summary.monthly.pdf');
            Route::get('/backup/csv', [DashboardController::class, 'backupCsv'])->name('backup.csv');
        });

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::patch('/settings/expense-heads/reorder', [ExpenseHeadController::class, 'reorder'])->name('expense-heads.reorder');
        Route::resource('/settings/expense-heads', ExpenseHeadController::class)->only(['index', 'store', 'update', 'destroy']);

        // ── Cross-module passport auto-fill (read-only AJAX) ──────────────────
        // The Add forms hit this on passport blur to pre-fill known identity
        // fields from any of the 6 ERP modules for this agency. Read-only, so no
        // active-subscription gate; tenancy comes from the group middleware +
        // agency_id scoping in the controller.
        Route::get('/passport-lookup', [PassportLookupController::class, 'lookup'])->name('passport-lookup');
        // Same read-only endpoint family: returns ALL matches across the 6 modules
        // (used by Double MOFA's "passport already exists" confirm modal).
        Route::get('/passport-records', [PassportLookupController::class, 'records'])->name('passport-records');

        // Cross-module ERP auto-fill (Medical → MOFA → Stamping → BMET, HR fallback)
        // used by the module modals. Read-only; tenancy from the group middleware.
        Route::get('/autofill/{passport}', [ErpAutoFillController::class, 'getErpDataByPassport'])
            ->where('passport', '[A-Za-z0-9]{1,30}')->name('autofill');

        // ── E1 operational trackers (non-money logs) ──────────────────────────
        // Reads are open within the module; adding entries (store) requires an
        // active subscription, matching the HR/Embassy/Agents modules.
        Route::get('/mofa', [MofaController::class, 'index'])->name('mofa');
        // The old Stamping list now lives at Visa Stamping (same `stampings` data).
        // GET-only on purpose: Route::redirect() registers ANY verb, which — once
        // routes are cached — shadows POST /stamping (erp.stamping.store).
        Route::get('/stamping', \Illuminate\Routing\RedirectController::class)
            ->defaults('destination', '/erp/visa-stamping')->defaults('status', 302)
            ->name('stamping');
        Route::get('/manpower', [BmetController::class, 'index'])->name('manpower');
        Route::get('/medical', [MedicalController::class, 'index'])->name('medical');

        // ── E7a: per-module Print (full list PDF, read-only, staff-visible) ───
        // No admin guard and no active-subscription: printing shows only what the
        // staff member already sees on the module screen. Reuses PdfGeneratorService.
        Route::get('/mofa/print', [MofaController::class, 'printPdf'])->name('mofa.print');

        // ── E7b: MOFA CSV export (staff-visible) + import (admin-only) ─────────
        // Export is read-only (matches Print). Import is admin-only (enforced in
        // the controller); the commit additionally requires an active subscription
        // (it creates records, like store). Preview is a dry run that writes nothing.
        Route::get('/mofa/export', [MofaController::class, 'exportCsv'])->name('mofa.export');
        Route::get('/mofa/import', [MofaEntryController::class, 'importForm'])->name('mofa.import.form');
        Route::get('/mofa/import/template', [MofaEntryController::class, 'importTemplate'])->name('mofa.import.template');
        Route::post('/mofa/import/preview', [MofaEntryController::class, 'importPreview'])->name('mofa.import.preview');

        // ── E7c: Stamping + Manpower CSV export (staff) + import (admin) ──────
        Route::get('/stamping/export', [StampingController::class, 'exportCsv'])->name('stamping.export');
        Route::get('/stamping/import', [StampingController::class, 'importForm'])->name('stamping.import.form');
        Route::get('/stamping/import/template', [StampingController::class, 'importTemplate'])->name('stamping.import.template');
        Route::post('/stamping/import/preview', [StampingController::class, 'importPreview'])->name('stamping.import.preview');

        Route::get('/manpower/export', [BmetController::class, 'exportCsv'])->name('manpower.export');
        Route::get('/manpower/import', [ManpowerController::class, 'importForm'])->name('manpower.import.form');
        Route::get('/manpower/import/template', [ManpowerController::class, 'importTemplate'])->name('manpower.import.template');
        Route::post('/manpower/import/preview', [ManpowerController::class, 'importPreview'])->name('manpower.import.preview');

        // ── Medical CSV export (staff) + import (admin) ───────────────────────
        Route::get('/medical/export', [MedicalController::class, 'exportCsv'])->name('medical.export');
        Route::get('/medical/import', [MedicalController::class, 'importForm'])->name('medical.import.form');
        Route::get('/medical/import/template', [MedicalController::class, 'importTemplate'])->name('medical.import.template');
        Route::post('/medical/import/preview', [MedicalController::class, 'importPreview'])->name('medical.import.preview');

        // ── E7d: Expenses CSV export (staff) + import (admin) ─────────────────
        Route::get('/expenses/export', [ExpenseController::class, 'exportCsv'])->name('expenses.export');
        Route::get('/expenses/import', [ExpenseController::class, 'importForm'])->name('expenses.import.form');
        Route::get('/expenses/import/template', [ExpenseController::class, 'importTemplate'])->name('expenses.import.template');
        Route::post('/expenses/import/preview', [ExpenseController::class, 'importPreview'])->name('expenses.import.preview');
        // ── E7e: Delivery + Double MOFA CSV export (staff) + import (admin) ───
        Route::get('/delivery/export', [DeliveryController::class, 'exportCsv'])->name('delivery.export');
        Route::get('/delivery/import', [DeliveryController::class, 'importForm'])->name('delivery.import.form');
        Route::get('/delivery/import/template', [DeliveryController::class, 'importTemplate'])->name('delivery.import.template');
        Route::post('/delivery/import/preview', [DeliveryController::class, 'importPreview'])->name('delivery.import.preview');

        Route::get('/double-mofa/export', [DoubleMofaController::class, 'exportCsv'])->name('double-mofa.export');
        Route::get('/double-mofa/import', [DoubleMofaController::class, 'importForm'])->name('double-mofa.import.form');
        Route::get('/double-mofa/import/template', [DoubleMofaController::class, 'importTemplate'])->name('double-mofa.import.template');
        Route::post('/double-mofa/import/preview', [DoubleMofaController::class, 'importPreview'])->name('double-mofa.import.preview');

        Route::get('/stamping/print', [StampingController::class, 'printPdf'])->name('stamping.print');
        Route::get('/manpower/print', [BmetController::class, 'printPdf'])->name('manpower.print');
        Route::get('/medical/print', [MedicalController::class, 'printPdf'])->name('medical.print');
        Route::get('/delivery/print', [DeliveryController::class, 'printPdf'])->name('delivery.print');
        Route::get('/double-mofa/print', [DoubleMofaController::class, 'printPdf'])->name('double-mofa.print');
        Route::get('/expenses/print', [ExpenseController::class, 'printPdf'])->name('expenses.print');
        Route::get('/agent-khata/print', [AgentKhataController::class, 'printPdf'])->name('agent-khata.print');

        Route::middleware(['active-subscription'])->group(function () {
            Route::post('/mofa', [MofaController::class, 'store'])->name('mofa.store');
            Route::post('/mofa/import', [MofaEntryController::class, 'import'])->name('mofa.import'); // E7b commit
            Route::post('/stamping', [StampingController::class, 'store'])->name('stamping.store');
            Route::post('/stamping/import', [StampingController::class, 'import'])->name('stamping.import'); // E7c commit
            Route::post('/manpower', [BmetController::class, 'store'])->name('manpower.store');
            Route::post('/manpower/import', [ManpowerController::class, 'import'])->name('manpower.import'); // E7c commit
            Route::get('/medical/add', [MedicalController::class, 'create'])->name('medical.create');
            Route::post('/medical', [MedicalController::class, 'store'])->name('medical.store');
            Route::post('/medical/import', [MedicalController::class, 'import'])->name('medical.import'); // Medical commit
        });

        // BMET is the expanded manpower register. Static endpoints precede model binding.
        Route::get('/bmet', [BmetController::class, 'index'])->name('bmet.index');
        Route::get('/bmet/add', [BmetController::class, 'create'])->name('bmet.create');
        Route::get('/bmet/hr-search', [BmetController::class, 'hrSearch'])->name('bmet.hr-search');
        Route::get('/bmet/export', [BmetController::class, 'exportCsv'])->name('bmet.export');
        Route::get('/bmet/print', [BmetController::class, 'printPdf'])->name('bmet.print');
        Route::post('/bmet', [BmetController::class, 'store'])->middleware('active-subscription')->name('bmet.store');
        Route::get('/bmet/{bmetEntry}/edit', [BmetController::class, 'edit'])->whereNumber('bmetEntry')->name('bmet.edit');
        Route::get('/bmet/{bmetEntry}/print-pdf', [BmetController::class, 'printPdf'])->whereNumber('bmetEntry')->name('bmet.print-pdf');
        Route::get('/bmet/{bmetEntry}', [BmetController::class, 'show'])->whereNumber('bmetEntry')->name('bmet.show');
        Route::put('/bmet/{bmetEntry}', [BmetController::class, 'update'])->whereNumber('bmetEntry')->name('bmet.update');
        Route::delete('/bmet/{bmetEntry}', [BmetController::class, 'destroy'])->whereNumber('bmetEntry')->name('bmet.destroy');

        // ── Visa Stamping (modal UI over the `stampings` log) ─────────────────
        // Static endpoints precede model binding; {visaStamping} is numeric-only.
        // Creating requires an active subscription (like every ERP "store").
        Route::prefix('visa-stamping')->name('visa-stamping.')->group(function () {
            Route::get('/', [VisaStampingController::class, 'index'])->name('index');
            Route::middleware('active-subscription')->group(function () {
                Route::get('/add', [VisaStampingController::class, 'create'])->name('create');
                Route::post('/', [VisaStampingController::class, 'store'])->name('store');
            });
            Route::get('/hr-search', [VisaStampingController::class, 'hrSearch'])->name('hr-search');
            Route::get('/mofa-lookup', [VisaStampingController::class, 'mofaLookup'])->name('mofa-lookup');
            Route::get('/export', [VisaStampingController::class, 'exportCsv'])->name('export');
            Route::get('/print', [VisaStampingController::class, 'printPdf'])->name('print');
            Route::get('/{visaStamping}', [VisaStampingController::class, 'show'])->whereNumber('visaStamping')->name('show');
            Route::get('/{visaStamping}/edit', [VisaStampingController::class, 'edit'])->whereNumber('visaStamping')->name('edit');
            Route::get('/{visaStamping}/print-pdf', [VisaStampingController::class, 'printPdf'])->whereNumber('visaStamping')->name('print-pdf');
            Route::put('/{visaStamping}', [VisaStampingController::class, 'update'])->whereNumber('visaStamping')->name('update');
            Route::delete('/{visaStamping}', [VisaStampingController::class, 'destroy'])->whereNumber('visaStamping')->name('destroy');
            Route::patch('/{id}/restore', [VisaStampingController::class, 'restore'])->whereNumber('id')->name('restore');
        });

        // ── MOFA Application (embassy-format printout; separate from MOFA Entry) ──
        Route::prefix('mofa-application')->name('mofa-applications.')->group(function () {
            Route::get('/', [MofaApplicationController::class, 'index'])->name('index');
            Route::get('/check', [MofaApplicationController::class, 'check'])->name('check');
            Route::post('/preview', [MofaApplicationController::class, 'preview'])->name('preview');
            Route::get('/{mofaApplication}/photo', [MofaApplicationController::class, 'photo'])->whereNumber('mofaApplication')->name('photo');
            Route::post('/{mofaApplication}/photo', [MofaApplicationController::class, 'saveFetchedPhoto'])->whereNumber('mofaApplication')->name('photo.fetch');
            Route::get('/{mofaApplication}', [MofaApplicationController::class, 'show'])->whereNumber('mofaApplication')->name('show');
            Route::middleware(['active-subscription'])->group(function () {
                Route::get('/add', [MofaApplicationController::class, 'create'])->name('create');
                Route::post('/', [MofaApplicationController::class, 'store'])->name('store');
                Route::get('/{mofaApplication}/edit', [MofaApplicationController::class, 'edit'])->whereNumber('mofaApplication')->name('edit');
                Route::put('/{mofaApplication}', [MofaApplicationController::class, 'update'])->whereNumber('mofaApplication')->name('update');
                Route::delete('/{mofaApplication}', [MofaApplicationController::class, 'destroy'])->whereNumber('mofaApplication')->name('destroy');
            });
        });

        Route::get('/mofa/add', [MofaController::class, 'create'])->name('mofa.create');
        Route::get('/mofa/hr-search', [MofaController::class, 'hrSearch'])->name('mofa.hr-search');
        // Static path: must stay above /mofa/{mofa} so "passport-count" is not bound as an id.
        Route::get('/mofa/passport-count', [MofaController::class, 'passportCount'])->name('mofa.passport-count');
        Route::get('/mofa/{mofa}/edit', [MofaController::class, 'edit'])->name('mofa.edit');
        Route::get('/mofa/{mofa}/print-pdf', [MofaController::class, 'printPdf'])->name('mofa.print-pdf');
        Route::get('/mofa/{mofa}', [MofaController::class, 'show'])->name('mofa.show');
        Route::put('/mofa/{mofa}', [MofaController::class, 'update'])->name('mofa.update');
        Route::delete('/mofa/{mofa}', [MofaController::class, 'destroy'])->name('mofa.destroy');

        Route::put('/stamping/{stamping}', [StampingController::class, 'update'])->name('stamping.update');
        Route::delete('/stamping/{stamping}', [StampingController::class, 'destroy'])->name('stamping.destroy');

        Route::put('/manpower/{bmetEntry}', [BmetController::class, 'update'])->name('manpower.update');
        Route::delete('/manpower/{bmetEntry}', [BmetController::class, 'destroy'])->name('manpower.destroy');

        // ── Medical Entry: passport lookup, detail/edit pages, per-entry print,
        // restore (admin, enforced in controller). {medical} is numeric-only so it
        // never swallows the static /medical/* paths above.
        Route::get('/medical/lookup', [MedicalController::class, 'lookup'])->name('medical.lookup');
        Route::get('/medical/hr-search', [MedicalController::class, 'hrSearch'])->name('medical.hr-search');
        Route::get('/medical/{medical}', [MedicalController::class, 'show'])->whereNumber('medical')->name('medical.show');
        Route::get('/medical/{medical}/edit', [MedicalController::class, 'edit'])->whereNumber('medical')->name('medical.edit');
        Route::get('/medical/{medical}/print-pdf', [MedicalController::class, 'printEntry'])->whereNumber('medical')->name('medical.print-pdf');
        Route::patch('/medical/{id}/restore', [MedicalController::class, 'restore'])->whereNumber('id')->name('medical.restore');
        Route::put('/medical/{medical}', [MedicalController::class, 'update'])->name('medical.update');
        Route::delete('/medical/{medical}', [MedicalController::class, 'destroy'])->name('medical.destroy');

        // ── E2 money modules: Delivery + Double MOFA ──────────────────────────
        // Reads are open within the module. Adding rows and taking money in
        // (store + payment) requires an active subscription, matching E1.
        // Reversals/edits/deletes are corrections and stay available regardless,
        // so an agency whose plan lapsed can still fix its own money records.
        Route::get('/delivery', [DeliveryController::class, 'index'])->name('delivery');
        Route::get('/double-mofa', [DoubleMofaController::class, 'index'])->name('double-mofa');

        Route::middleware(['active-subscription'])->group(function () {
            Route::post('/delivery', [DeliveryController::class, 'store'])->name('delivery.store');
            Route::post('/delivery/import', [DeliveryController::class, 'import'])->name('delivery.import'); // E7e commit
            Route::post('/delivery/{delivery}/payment', [DeliveryController::class, 'receivePayment'])->name('delivery.payment');
            Route::post('/double-mofa', [DoubleMofaController::class, 'store'])->name('double-mofa.store');
            Route::post('/double-mofa/import', [DoubleMofaController::class, 'import'])->name('double-mofa.import'); // E7e commit
            Route::post('/double-mofa/{doubleMofa}/payment', [DoubleMofaController::class, 'receivePayment'])->name('double-mofa.payment');
        });

        Route::put('/delivery/{delivery}', [DeliveryController::class, 'update'])->name('delivery.update');
        Route::delete('/delivery/{delivery}', [DeliveryController::class, 'destroy'])->name('delivery.destroy');
        Route::post('/delivery/receipt/{receipt}/reverse', [DeliveryController::class, 'reverse'])->name('delivery.reverse');
        // Credit Voucher (Payment Received) — read-only PDF for one receipt (staff-visible, opens inline).
        Route::get('/delivery/voucher/{receipt}', [DeliveryController::class, 'voucher'])->name('delivery.voucher');

        Route::put('/double-mofa/{doubleMofa}', [DoubleMofaController::class, 'update'])->name('double-mofa.update');
        Route::delete('/double-mofa/{doubleMofa}', [DoubleMofaController::class, 'destroy'])->name('double-mofa.destroy');
        Route::post('/double-mofa/receipt/{receipt}/reverse', [DoubleMofaController::class, 'reverse'])->name('double-mofa.reverse');
        // Credit Voucher (Payment Received) — read-only PDF for one receipt (staff-visible, opens inline).
        Route::get('/double-mofa/voucher/{receipt}', [DoubleMofaController::class, 'voucher'])->name('double-mofa.voucher');

        // ── E3 sub-phase 1: Expenses (money-out log; no ledger) ───────────────
        // Reads open within the module; adding an expense requires an active
        // subscription, matching every other "store" in the suite.
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses');
        Route::middleware(['active-subscription'])->group(function () {
            Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::post('/expenses/import', [ExpenseController::class, 'import'])->name('expenses.import'); // E7d commit
        });
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

        // ── E3 sub-phase 2: Due List (read-only cross-module report) ──────────
        // No money routes of its own — inline "Receive Payment" posts to the
        // existing erp.delivery.payment / erp.double-mofa.payment endpoints.
        Route::get('/due-list', [DueListController::class, 'index'])->name('due-list');

        // ── E3 sub-phase 3: Agent Khata (per-agent ledger) ────────────────────
        // Viewing (index/show) is open to any access_erp staff. Money-moving
        // actions (store a debit/credit, reverse one) are admin-only, enforced
        // in the controller (abort_unless isAgencyAdmin) — same invariant as the
        // Delivery/DoubleMofa payment actions and Expenses.
        Route::get('/agent-khata', [AgentKhataController::class, 'index'])->name('agent-khata');
        Route::get('/agent-khata/{agent}', [AgentKhataController::class, 'show'])->name('agent-khata.show');
        Route::middleware(['active-subscription'])->group(function () {
            Route::post('/agent-khata/{agent}/transactions', [AgentKhataController::class, 'store'])->name('agent-khata.store');
        });
        Route::post('/agent-khata/transactions/{transaction}/reverse', [AgentKhataController::class, 'reverse'])->name('agent-khata.reverse');
        // Credit Voucher (Payment Received) — read-only PDF for one credit txn (admin-only in controller, opens inline).
        Route::get('/agent-khata/voucher/{transaction}', [AgentKhataController::class, 'voucher'])->name('agent-khata.voucher');

        // ── Invoices (multi-line, replaces the Credit Voucher prints) ─────────
        // Tenancy + per-action permissions are enforced in InvoiceController;
        // money/numbering writes only via InvoiceService. Creating needs an
        // active subscription (same as every other ERP "store"); edits, payment,
        // cancel and prints stay available so a lapsed agency can settle bills.
        Route::middleware(['active-subscription'])->group(function () {
            Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
            Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        });
        // JSON lookup for the payment-voucher form's "Link invoice" auto-fill.
        // Must precede the resource so "search" isn't bound as {invoice}.
        Route::get('/invoices/search', [InvoiceController::class, 'search'])->name('invoices.search');
        // Static path: must stay above the invoices resource so "print-selected" is not bound as an id.
        Route::get('/invoices/print-selected', [InvoiceController::class, 'printSelected'])->name('invoices.print-selected');
        Route::resource('invoices', InvoiceController::class)->except(['create', 'store']);
        Route::patch('/invoices/{invoice}/mark-paid', [InvoiceController::class, 'markAsPaid'])->name('invoices.mark-paid');
        Route::patch('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
        Route::get('/invoices/{invoice}/download-pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.download-pdf');
        Route::get('/invoices/{invoice}/preview-pdf', [InvoiceController::class, 'previewPdf'])->name('invoices.preview-pdf');

        // ── Payment Vouchers (money OUT: parties, manpower providers, vendors) ─
        // Tenancy + roles via PaymentVoucherPolicy; money/numbering/lifecycle via
        // PaymentVoucherService. Creating needs an active subscription (same as
        // every ERP "store"); approve/pay/cancel/prints stay available so a
        // lapsed agency can still settle what it already raised.
        Route::prefix('payment-vouchers')->name('payment-vouchers.')->group(function () {
            Route::middleware(['active-subscription'])->group(function () {
                Route::get('/create', [PaymentVoucherController::class, 'create'])->name('create');
                Route::post('/', [PaymentVoucherController::class, 'store'])->name('store');
            });
            Route::get('/', [PaymentVoucherController::class, 'index'])->name('index');
            // Static path: must stay above /{paymentVoucher} so "print-selected" is not bound as an id.
            Route::get('/print-selected', [PaymentVoucherController::class, 'printSelected'])->name('print-selected');
            Route::get('/{paymentVoucher}', [PaymentVoucherController::class, 'show'])->name('show');
            Route::get('/{paymentVoucher}/edit', [PaymentVoucherController::class, 'edit'])->name('edit');
            Route::put('/{paymentVoucher}', [PaymentVoucherController::class, 'update'])->name('update');
            Route::delete('/{paymentVoucher}', [PaymentVoucherController::class, 'destroy'])->name('destroy');

            Route::patch('/{paymentVoucher}/approve', [PaymentVoucherController::class, 'approve'])->name('approve');
            Route::patch('/{paymentVoucher}/dollar', [PaymentVoucherController::class, 'dollar'])->middleware('active-subscription')->name('dollar');
            Route::patch('/{paymentVoucher}/mark-paid', [PaymentVoucherController::class, 'markPaid'])->name('mark-paid');
            Route::patch('/{paymentVoucher}/cancel', [PaymentVoucherController::class, 'cancel'])->name('cancel');

            Route::get('/{paymentVoucher}/preview-pdf', [PaymentVoucherController::class, 'previewPdf'])->name('preview-pdf');
            Route::get('/{paymentVoucher}/download-pdf', [PaymentVoucherController::class, 'downloadPdf'])->name('download-pdf');
        });

        // ── E4: Dashboard + Reports (read-only aggregation) ───────────────────
        // Viewing the report is open to any access_erp staff (same visibility as
        // Due List / Agent Khata index). Exports return a bulk financial file, so
        // they are admin-only — enforced in the controller (abort_unless
        // isAgencyAdmin), matching every money-moving action in the suite.
        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');

        // ── E5: Profit / Loss (owner-only, security-code gated) ───────────────
        // Every action is admin-only (enforced in the controller). The unlock
        // SCREEN + verify/lock actions stay reachable while locked; the DATA view
        // and both exports sit behind `pl-unlocked` (session unlock, 15-min
        // absolute TTL) so P/L numbers can never render — or export — without a
        // live unlock. Unlock attempts are throttled to resist brute force.
        Route::get('/profit-loss/unlock', [ProfitLossController::class, 'unlockForm'])->name('profit-loss.unlock');
        Route::post('/profit-loss/unlock', [ProfitLossController::class, 'unlock'])->middleware('throttle:5,1')->name('profit-loss.unlock.submit');
        Route::post('/profit-loss/lock', [ProfitLossController::class, 'lock'])->name('profit-loss.lock');

        Route::middleware('pl-unlocked')->group(function () {
            Route::get('/profit-loss', [ProfitLossController::class, 'index'])->name('profit-loss');
            Route::get('/profit-loss/export/pdf', [ProfitLossController::class, 'exportPdf'])->name('profit-loss.export.pdf');
            Route::get('/profit-loss/export/csv', [ProfitLossController::class, 'exportCsv'])->name('profit-loss.export.csv');
        });
    });
