<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Concerns\ResolvesReportPeriod;

/**
 * Item-wise report: how many orders, qty and amount per item / particular.
 *
 * Rows linked to the Items master are grouped by the master's current name
 * (so renamed items stay together); old / free-text rows are grouped by
 * their saved text. Amounts are row amounts (before order-level discount).
 */
class ItemReportController extends Controller
{
    use ResolvesReportPeriod;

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
        [$prevFrom, $prevTo] = $this->previousPeriod($from, $to);

        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'amount';
        $dir = $request->get('dir') === 'asc' ? 'asc' : ($sort === 'name' && !$request->filled('dir') ? 'asc' : 'desc');

        $rows = $this->groupedQuery($request, $from, $to)
            ->orderBy(self::SORTS[$sort], $dir)
            ->orderBy('item_name')
            ->get();

        $totals = $this->totals($request, $from, $to);

        // same filters over the previous period of the same length, for the "vs before" column
        $previous = collect();
        $prevTotals = null;
        if ($prevFrom) {
            $previous = $this->groupedQuery($request, $prevFrom, $prevTo)->get()->keyBy('item_name');
            $prevTotals = $this->totals($request, $prevFrom, $prevTo);
        }
        foreach ($rows as $r) {
            $r->prev_amount = $prevFrom ? (float) optional($previous->get($r->item_name))->total_amount : null;
        }

        // an order discount covers the whole order, so it only adds up when every item is shown
        $showDiscount = !$request->filled('keyword') && !$request->filled('source');

        return view('reports.items', [
            'rows' => $rows,
            'totals' => $totals,
            'prevTotals' => $prevTotals,
            'prevLabel' => $prevFrom ? $this->periodLabelFor($prevFrom, $prevTo) : null,
            'droppedItems' => $prevFrom ? $previous->keys()->diff($rows->pluck('item_name'))->count() : 0,
            'discount' => $showDiscount ? $this->orderDiscounts($request, $from, $to) : null,
            'itemsCount' => $rows->count(),
            'typedCount' => $rows->where('linked', 0)->count(),
            'top' => $rows->sortByDesc('total_amount')->first(),
            'notOrdered' => $this->notOrdered($request, $from, $to),
            'orderFilters' => $this->orderFilters($request, $from, $to),
            'periodLabel' => $periodLabel,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    /** Same report as a CSV download (opens in Excel). */
    public function export(Request $request)
    {
        [$from, $to, $periodLabel] = $this->period($request);
        [$prevFrom, $prevTo] = $this->previousPeriod($from, $to);

        $rows = $this->groupedQuery($request, $from, $to)->orderByDesc('total_amount')->get();
        $previous = $prevFrom ? $this->groupedQuery($request, $prevFrom, $prevTo)->get()->keyBy('item_name') : collect();
        $grand = (float) $rows->sum('total_amount');
        $filename = 'item-report-' . str_replace([' ', '–'], ['-', 'to'], strtolower($periodLabel)) . '.csv';
        $prevHeading = $prevFrom ? 'Previous (' . $this->periodLabelFor($prevFrom, $prevTo) . ')' : null;

        return response()->streamDownload(function () use ($rows, $previous, $grand, $periodLabel, $prevHeading) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₹ and Hindi correctly
            fputcsv($out, ['Item-wise report', $periodLabel]);
            $head = ['#', 'Item / Particular', 'In Items list', 'Orders', 'Total Qty', 'Total Amount', 'Avg Rate', 'Share %', 'Last Ordered'];
            if ($prevHeading) {
                array_push($head, $prevHeading, 'Change %');
            }
            fputcsv($out, $head);
            foreach ($rows->values() as $i => $r) {
                $line = [
                    $i + 1,
                    $r->item_name,
                    $r->linked ? 'Yes' : 'No',
                    $r->orders_count,
                    $r->total_qty,
                    round($r->total_amount, 2),
                    $r->total_qty > 0 ? round($r->total_amount / $r->total_qty, 2) : '',
                    $grand > 0 ? round($r->total_amount * 100 / $grand, 2) : 0,
                    Carbon::parse($r->last_ordered)->format('d-m-Y'),
                ];
                if ($prevHeading) {
                    $prev = (float) optional($previous->get($r->item_name))->total_amount;
                    array_push($line, round($prev, 2), $prev > 0 ? round(($r->total_amount - $prev) * 100 / $prev, 1) : 'new');
                }
                fputcsv($out, $line);
            }
            $foot = ['', 'TOTAL', '', '', $rows->sum('total_qty'), round($grand, 2), '', '100', ''];
            if ($prevHeading) {
                array_push($foot, round((float) $previous->sum('total_amount'), 2), '');
            }
            fputcsv($out, $foot);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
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

        if (array_key_exists((string) $request->get('status'), statusList())) {
            $q->where('o.status', $request->get('status'));
        }

        switch ($request->get('type')) {
            case 'walkin':
                $q->whereNull('o.customer_id');
                break;
            case 'customer':
                $q->whereNotNull('o.customer_id');
                break;
        }

        switch ($request->get('source')) {
            case 'list':
                $q->whereNotNull('op.item_id');
                break;
            case 'typed':
                $q->whereNull('op.item_id');
                break;
        }

        if ($request->filled('keyword')) {
            $kw = '%' . trim($request->get('keyword')) . '%';
            $q->where(fn($w) => $w->where('i.name', 'like', $kw)->orWhere('op.particular', 'like', $kw));
        }

        return $q;
    }

    private function totals(Request $request, ?Carbon $from, ?Carbon $to)
    {
        return $this->filtered($request, $from, $to)
            ->selectRaw('COUNT(DISTINCT op.order_id) as orders_count')
            ->selectRaw('COALESCE(SUM(op.qty), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(op.amount), 0) as total_amount')
            ->first();
    }

    /** Order-level discounts on the orders in this report (each order counted once). */
    private function orderDiscounts(Request $request, ?Carbon $from, ?Carbon $to): float
    {
        $orderIds = $this->filtered($request, $from, $to)->select('op.order_id')->distinct();

        return (float) DB::table('orders')->whereIn('id', $orderIds)->sum('discount');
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

    /**
     * Active Items-list items with no order in this period (other filters
     * still apply), with when each was last ordered at all.
     */
    private function notOrdered(Request $request, ?Carbon $from, ?Carbon $to)
    {
        if ($request->get('source') === 'typed' || $request->filled('keyword')) {
            return null;
        }

        $orderedIds = $this->filtered($request, $from, $to)->whereNotNull('op.item_id')->select('op.item_id')->distinct();

        return DB::table('items as i')
            ->whereNull('i.deleted_at')
            ->where('i.status', 1)
            ->whereNotIn('i.id', $orderedIds)
            ->select('i.id', 'i.name', 'i.rate')
            ->selectSub(
                DB::table('order_products as op')->join('orders as o', 'o.id', '=', 'op.order_id')
                    ->whereColumn('op.item_id', 'i.id')->selectRaw('MAX(o.created_at)'),
                'last_ordered'
            )
            ->orderByRaw('last_ordered IS NULL, last_ordered DESC')
            ->orderBy('i.name')
            ->get();
    }

    /** Query string for the orders list that matches this report's period and filters. */
    private function orderFilters(Request $request, ?Carbon $from, ?Carbon $to): array
    {
        return array_filter([
            'from_date' => $from ? $from->toDateString() : null,
            'to_date' => $to ? $to->toDateString() : null,
            'status' => array_key_exists((string) $request->get('status'), statusList()) ? $request->get('status') : null,
            'type' => in_array($request->get('type'), ['walkin', 'customer'], true) ? $request->get('type') : null,
        ]);
    }
}
