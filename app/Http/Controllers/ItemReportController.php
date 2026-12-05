<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Item-wise report: how many orders, qty and amount per item / particular.
 *
 * Rows linked to the Items master are grouped by the master's current name
 * (so renamed items stay together); old / free-text rows are grouped by
 * their saved text. Amounts are row amounts (before order-level discount).
 */
class ItemReportController extends Controller
{
    private const SORTS = [
        'amount' => 'total_amount',
        'qty' => 'total_qty',
        'orders' => 'orders_count',
        'name' => 'item_name',
        'last' => 'last_ordered',
    ];

    public function index(Request $request)
    {
        [$from, $to, $periodLabel] = $this->period($request);

        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'amount';
        $dir = $request->get('dir') === 'asc' ? 'asc' : ($sort === 'name' && !$request->filled('dir') ? 'asc' : 'desc');

        $rows = $this->groupedQuery($request, $from, $to)
            ->orderBy(self::SORTS[$sort], $dir)
            ->orderBy('item_name')
            ->get();

        $totals = $this->filtered($request, $from, $to)
            ->selectRaw('COUNT(DISTINCT op.order_id) as orders_count')
            ->selectRaw('COALESCE(SUM(op.qty), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(op.amount), 0) as total_amount')
            ->first();

        return view('reports.items', [
            'rows' => $rows,
            'totals' => $totals,
            'itemsCount' => $rows->count(),
            'top' => $rows->sortByDesc('total_amount')->first(),
            'periodLabel' => $periodLabel,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    /** Same report as a CSV download (opens in Excel). */
    public function export(Request $request)
    {
        [$from, $to, $periodLabel] = $this->period($request);

        $rows = $this->groupedQuery($request, $from, $to)->orderByDesc('total_amount')->get();
        $grand = (float) $rows->sum('total_amount');
        $filename = 'item-report-' . str_replace([' ', '–'], ['-', 'to'], strtolower($periodLabel)) . '.csv';

        return response()->streamDownload(function () use ($rows, $grand, $periodLabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₹ and Hindi correctly
            fputcsv($out, ['Item-wise report', $periodLabel]);
            fputcsv($out, ['#', 'Item / Particular', 'In Items list', 'Orders', 'Total Qty', 'Total Amount', 'Avg Rate', 'Share %', 'Last Ordered']);
            foreach ($rows->values() as $i => $r) {
                fputcsv($out, [
                    $i + 1,
                    $r->item_name,
                    $r->linked ? 'Yes' : 'No',
                    $r->orders_count,
                    $r->total_qty,
                    round($r->total_amount, 2),
                    $r->total_qty > 0 ? round($r->total_amount / $r->total_qty, 2) : '',
                    $grand > 0 ? round($r->total_amount * 100 / $grand, 2) : 0,
                    Carbon::parse($r->last_ordered)->format('d-m-Y'),
                ]);
            }
            fputcsv($out, ['', 'TOTAL', '', '', $rows->sum('total_qty'), round($grand, 2), '', '100', '']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Period from the filters: from/to dates win; otherwise a year
     * (current year by default); year=all means everything.
     */
    private function period(Request $request): array
    {
        $from = $this->date($request->get('from_date'));
        $to = $this->date($request->get('to_date'));

        if ($from || $to) {
            $from = $from ?: $to->copy();
            $to = $to ?: $from->copy();
            if ($from->gt($to)) {
                [$from, $to] = [$to, $from];
            }
            $label = $from->isSameDay($to)
                ? $from->format('d M Y')
                : $from->format('d M Y') . ' – ' . $to->format('d M Y');

            return [$from->startOfDay(), $to->endOfDay(), $label];
        }

        $year = $request->get('year', date('Y'));
        if ($year === 'all') {
            return [null, null, 'All time'];
        }

        $year = (int) $year ?: (int) date('Y');

        return [Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear(), 'Year ' . $year];
    }

    private function date($value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** order rows joined to their order, with the page filters applied. */
    private function filtered(Request $request, ?Carbon $from, ?Carbon $to)
    {
        $q = DB::table('order_products as op')
            ->join('orders as o', 'o.id', '=', 'op.order_id')
            ->leftJoin('items as i', 'i.id', '=', 'op.item_id');

        if ($from && $to) {
            $q->whereBetween('o.created_at', [$from, $to]);
        }

        if ($request->filled('status')) {
            $q->where('o.status', $request->get('status'));
        }

        if ($request->filled('keyword')) {
            $kw = '%' . $request->get('keyword') . '%';
            $q->where(fn($w) => $w->where('i.name', 'like', $kw)->orWhere('op.particular', 'like', $kw));
        }

        return $q;
    }

    private function groupedQuery(Request $request, ?Carbon $from, ?Carbon $to)
    {
        return $this->filtered($request, $from, $to)
            ->selectRaw('COALESCE(i.name, UPPER(TRIM(op.particular))) as item_name')
            ->selectRaw('MAX(op.item_id IS NOT NULL) as linked')
            ->selectRaw('MAX(i.deleted_at IS NOT NULL) as item_deleted')
            ->selectRaw('MIN(i.status) as item_status')
            ->selectRaw('COUNT(DISTINCT op.order_id) as orders_count')
            ->selectRaw('COUNT(*) as lines_count')
            ->selectRaw('COALESCE(SUM(op.qty), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(op.amount), 0) as total_amount')
            ->selectRaw('MAX(o.created_at) as last_ordered')
            ->groupBy('item_name');
    }
}
