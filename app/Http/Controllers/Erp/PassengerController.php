<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Services\PassengerBoardService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** ERP → "Passenger List": read-only status board. Scoped to the signed-in agency. */
class PassengerController extends Controller
{
    private const PER_PAGE = 50;

    public function index(Request $request, PassengerBoardService $board)
    {
        $filter = (string) $request->query('filter', 'all');
        $filter = isset(PassengerBoardService::FILTERS[$filter]) ? $filter : 'all';
        $q = trim((string) $request->query('q', ''));
        $agent = trim((string) $request->query('agent', ''));
        $print = $request->boolean('print');

        $rows = $board->rows((int) auth()->user()->agency_id);
        $agents = $rows->pluck('agent')->filter()->unique()->sort()->values();

        if ($agent !== '') {
            $rows = $rows->where('agent', $agent);
        }
        if ($q !== '') {
            $needle = mb_strtolower($q);
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r['name'].' '.$r['passport'].' '.$r['mofa_no']), $needle));
        }

        // Chip counts follow the search and agent filters.
        $counts = collect(PassengerBoardService::FILTERS)
            ->map(fn ($label, $key) => $key === 'all' ? $rows->count() : $rows->filter(fn ($r) => in_array($key, $r['flags'], true))->count());

        if ($filter !== 'all') {
            $rows = $rows->filter(fn ($r) => in_array($filter, $r['flags'], true));
        }
        $rows = $rows->values();

        $page = $print ? 1 : LengthAwarePaginator::resolveCurrentPage();
        $perPage = $print ? max(1, $rows->count()) : self::PER_PAGE;
        $passengers = new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query()]);

        return view('erp.passengers.index', compact('passengers', 'counts', 'filter', 'q', 'agent', 'agents', 'print') + [
            'filters' => PassengerBoardService::FILTERS,
        ]);
    }
}
