<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Expense;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Concerns\ResolvesReportPeriod;

/**
 * Collection report: money received vs expenses for a period (dates, a year
 * or all time), split by cash / online account and by where the money came
 * from, with a day-by-day (or month-by-month) breakdown.
 *
 * Received = every order_items row: walk-in order payments (order_id),
 * customer account payments (customer_id) and counter sales (type = SALE).
 */
class ReportController extends Controller
{
    use ResolvesReportPeriod;

    private const SOURCES = ['orders' => 'Walk-in orders', 'accounts' => 'Customer accounts', 'sales' => 'Counter sales'];

    public function index(Request $request)
    {
        [$from, $to, $periodLabel] = $this->period($request);
        [$prevFrom, $prevTo] = $this->previousPeriod($from, $to);

        $now = $this->totals($from, $to);
        $prev = $prevFrom ? $this->totals($prevFrom, $prevTo) : null;

        return view('report', [
            'periodLabel' => $periodLabel,
            'now' => $now,
            'prev' => $prev,
            'prevLabel' => $prevFrom ? $this->periodLabelFor($prevFrom, $prevTo) : null,
            'receivedByAccount' => $this->payments($from, $to)->where('payment_method', 'Online')
                ->select('in_account', DB::raw('SUM(amount) as amount'))->groupBy('in_account')->orderByDesc('amount')->get(),
            'expensesByAccount' => $this->expenses($from, $to)->where('payment_method', 'Online')
                ->select('from_account', DB::raw('SUM(amount) as amount'))->groupBy('from_account')->orderByDesc('amount')->get(),
            'expensesByType' => $this->expenses($from, $to)
                ->select(DB::raw("COALESCE(NULLIF(type, ''), '" . Expense::EXPENSE . "') as type_name"), DB::raw('SUM(amount) as amount'))
                ->groupBy('type_name')->orderByDesc('amount')->get(),
            'breakdown' => $this->breakdown($from, $to),
            'history' => $this->history($request, $from, $to)->paginate(50)->withQueryString(),
            'sources' => self::SOURCES,
        ]);
    }

    /** The report as a CSV: summary, breakdown, then every payment (history filters apply). */
    public function export(Request $request)
    {
        [$from, $to, $periodLabel] = $this->period($request);
        $now = $this->totals($from, $to);
        $breakdown = $this->breakdown($from, $to);
        $rows = $this->history($request, $from, $to)->get();
        $filename = 'collection-report-' . str_replace([' ', '–'], ['-', 'to'], strtolower($periodLabel)) . '.csv';

        return response()->streamDownload(function () use ($now, $breakdown, $rows, $periodLabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₹ and Hindi correctly
            fputcsv($out, ['Collection report', $periodLabel]);
            fputcsv($out, []);
            fputcsv($out, ['', 'Cash', 'Online', 'Total']);
            fputcsv($out, ['Received', $now->cash_in, $now->online_in, $now->received]);
            fputcsv($out, ['Expenses', $now->cash_out, $now->online_out, $now->expenses]);
            fputcsv($out, ['Net', $now->cash_in - $now->cash_out, $now->online_in - $now->online_out, $now->received - $now->expenses]);
            fputcsv($out, []);
            fputcsv($out, ['Received from', 'Walk-in orders', $now->from_orders, 'Customer accounts', $now->from_accounts, 'Counter sales', $now->from_sales]);
            fputcsv($out, []);
            fputcsv($out, [$breakdown->byMonth ? 'Month' : 'Date', 'Received cash', 'Received online', 'Received', 'Expenses', 'Net']);
            foreach ($breakdown->rows as $r) {
                fputcsv($out, [$r->label, $r->cash_in, $r->online_in, $r->in, $r->out, $r->in - $r->out]);
            }
            fputcsv($out, []);
            fputcsv($out, ['#', 'Date', 'Time', 'From', 'Name / particular', 'Method', 'Account', 'Amount', 'Discount', 'Received by']);
            foreach ($rows->values() as $i => $p) {
                fputcsv($out, [
                    $i + 1,
                    Carbon::parse($p->created_at)->format('d-m-Y'),
                    Carbon::parse($p->created_at)->format('h:i A'),
                    self::SOURCES[$p->source] ?? '',
                    $p->display_name,
                    $p->payment_method,
                    $p->payment_method === 'Online' && $p->in_account ? getUserName($p->in_account) : '',
                    (float) $p->amount,
                    (float) $p->discount,
                    $p->updated_by ? getUserName($p->updated_by) : '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Online payments: money in and out of each online account for the
     * period, compared with the period before, a day-by-day breakdown and
     * every online payment (filter by account, source, keyword).
     */
    public function onlinePayment(Request $request)
    {
        [$from, $to, $periodLabel] = $this->period($request);
        [$prevFrom, $prevTo] = $this->previousPeriod($from, $to);
        $account = $this->accountFilter($request);

        $accounts = $this->onlineAccounts($from, $to);
        if ($prevFrom) {
            $before = $this->onlineAccounts($prevFrom, $prevTo)->keyBy('id');
            foreach ($accounts as $a) {
                $a->prev_in = (float) optional($before->get($a->id))->in;
            }
        }

        // breakdown limited to online money of the chosen account
        $scope = fn($column) => fn($q) => $q->where('payment_method', 'Online')
            ->when($account !== null, fn($w) => $account ? $w->where($column, $account) : $w->whereNull($column));

        $selected = $account !== null ? $accounts->firstWhere('id', $account) : null;
        $prevIn = $prevFrom ? ($account !== null ? (float) optional($selected)->prev_in : (float) $accounts->sum('prev_in')) : null;

        return view('online-payment', [
            'periodLabel' => $periodLabel,
            'prevLabel' => $prevFrom ? $this->periodLabelFor($prevFrom, $prevTo) : null,
            'accounts' => $accounts,
            'account' => $account,
            'selected' => $selected,
            'totals' => (object) [
                'in' => $account !== null ? (float) optional($selected)->in : (float) $accounts->sum('in'),
                'out' => $account !== null ? (float) optional($selected)->out : (float) $accounts->sum('out'),
                'payments' => $account !== null ? (int) optional($selected)->payments : (int) $accounts->sum('payments'),
                'prev_in' => $prevIn,
            ],
            'breakdown' => $this->breakdown($from, $to, $scope('in_account'), $scope('from_account')),
            'history' => $this->onlineHistory($request, $from, $to, $account)->paginate(50)->withQueryString(),
            'sources' => self::SOURCES,
        ]);
    }

    /** Online payments as a CSV (same filters as the page). */
    public function onlinePaymentExport(Request $request)
    {
        [$from, $to, $periodLabel] = $this->period($request);
        $account = $this->accountFilter($request);
        $rows = $this->onlineHistory($request, $from, $to, $account)->get();
        $accounts = $this->onlineAccounts($from, $to);
        $filename = 'online-payments-' . str_replace([' ', '–'], ['-', 'to'], strtolower($periodLabel)) . '.csv';
        $accountName = $account === null ? 'All accounts' : ($account ? getUserName($account) : 'No account');

        return response()->streamDownload(function () use ($rows, $accounts, $periodLabel, $accountName) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₹ and Hindi correctly
            fputcsv($out, ['Online payments', $periodLabel, $accountName]);
            fputcsv($out, []);
            fputcsv($out, ['Account', 'Payments', 'Received', 'Online expenses', 'Net']);
            foreach ($accounts as $a) {
                fputcsv($out, [$a->name, $a->payments, $a->in, $a->out, $a->in - $a->out]);
            }
            fputcsv($out, []);
            fputcsv($out, ['#', 'Date', 'Time', 'From', 'Name / particular', 'Order no', 'Account', 'Amount', 'Discount', 'Received by']);
            foreach ($rows->values() as $i => $p) {
                fputcsv($out, [
                    $i + 1,
                    Carbon::parse($p->created_at)->format('d-m-Y'),
                    Carbon::parse($p->created_at)->format('h:i A'),
                    self::SOURCES[$p->source] ?? '',
                    $p->display_name,
                    $p->order_no,
                    $p->in_account ? getUserName($p->in_account) : 'No account',
                    (float) $p->amount,
                    (float) $p->discount,
                    $p->updated_by ? getUserName($p->updated_by) : '',
                ]);
            }
            fputcsv($out, ['', '', '', '', '', '', 'TOTAL', (float) $rows->sum('amount'), (float) $rows->sum('discount'), '']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** null = all accounts, 0 = payments saved without an account, else a user id. */
    private function accountFilter(Request $request): ?int
    {
        return $request->filled('account') && is_numeric($request->get('account')) ? (int) $request->get('account') : null;
    }

    private function onlineHistory(Request $request, ?Carbon $from, ?Carbon $to, ?int $account)
    {
        return $this->history($request, $from, $to, 'Online')
            ->when($account !== null, fn($q) => $account
                ? $q->where('order_items.in_account', $account)
                : $q->whereNull('order_items.in_account'));
    }

    /**
     * Each online account with money received into it and online expenses
     * paid from it over the range. id 0 = saved without an account.
     */
    private function onlineAccounts(?Carbon $from, ?Carbon $to)
    {
        $in = $this->payments($from, $to)->where('payment_method', 'Online')
            ->selectRaw('COALESCE(in_account, 0) as acc, SUM(amount) as amount, COUNT(*) as payments, MAX(created_at) as last_at')
            ->groupBy('acc')->toBase()->get()->keyBy('acc');
        $out = $this->expenses($from, $to)->where('payment_method', 'Online')
            ->selectRaw('COALESCE(from_account, 0) as acc, SUM(amount) as amount, COUNT(*) as expenses')
            ->groupBy('acc')->toBase()->get()->keyBy('acc');

        return $in->keys()->merge($out->keys())->unique()->map(function ($id) use ($in, $out) {
            $i = $in->get($id);
            $o = $out->get($id);
            return (object) [
                'id' => (int) $id,
                'name' => $id ? (getUserName($id) ?: 'User #' . $id) : 'No account',
                'in' => (float) optional($i)->amount,
                'payments' => (int) optional($i)->payments,
                'last_at' => $i && $i->last_at ? Carbon::parse($i->last_at) : null,
                'out' => (float) optional($o)->amount,
                'expenses' => (int) optional($o)->expenses,
                'prev_in' => null,
            ];
        })->sortByDesc('in')->values();
    }

    private function payments(?Carbon $from, ?Carbon $to)
    {
        return OrderItem::query()->when($from, fn($q) => $q->whereBetween('order_items.created_at', [$from, $to]));
    }

    private function expenses(?Carbon $from, ?Carbon $to)
    {
        return Expense::query()->when($from, fn($q) => $q->whereBetween('created_at', [$from, $to]));
    }

    /** One query each for money in and out over the range. */
    private function totals(?Carbon $from, ?Carbon $to): object
    {
        $sale = (int) OrderItem::SALE;

        $in = $this->payments($from, $to)
            ->selectRaw('COUNT(*) as payments')
            ->selectRaw('COALESCE(SUM(amount), 0) as received')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN amount ELSE 0 END), 0) as cash_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Online' THEN amount ELSE 0 END), 0) as online_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = {$sale} THEN amount ELSE 0 END), 0) as from_sales")
            ->selectRaw("COALESCE(SUM(CASE WHEN (type IS NULL OR type <> {$sale}) AND customer_id IS NOT NULL THEN amount ELSE 0 END), 0) as from_accounts")
            ->selectRaw("COALESCE(SUM(CASE WHEN (type IS NULL OR type <> {$sale}) AND customer_id IS NULL THEN amount ELSE 0 END), 0) as from_orders")
            ->selectRaw('COALESCE(SUM(discount), 0) as discounts')
            ->first();

        $out = $this->expenses($from, $to)
            ->selectRaw('COUNT(*) as expenses_count')
            ->selectRaw('COALESCE(SUM(amount), 0) as expenses')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN amount ELSE 0 END), 0) as cash_out")
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Online' THEN amount ELSE 0 END), 0) as online_out")
            ->first();

        return (object) array_map('floatval', $in->getAttributes() + $out->getAttributes());
    }

    /**
     * Per day for ranges up to 62 days, otherwise per month. Days with no
     * money in or out are left out.
     */
    private function breakdown(?Carbon $from, ?Carbon $to, ?callable $inScope = null, ?callable $outScope = null): object
    {
        $byMonth = !$from || $from->diffInDays($to) > 62;
        $fmt = $byMonth ? '%Y-%m' : '%Y-%m-%d';

        $in = $this->payments($from, $to)->when($inScope, $inScope)
            ->selectRaw("DATE_FORMAT(created_at, '{$fmt}') as k")
            ->selectRaw("SUM(CASE WHEN payment_method = 'Cash' THEN amount ELSE 0 END) as cash_in")
            ->selectRaw("SUM(CASE WHEN payment_method = 'Online' THEN amount ELSE 0 END) as online_in")
            ->selectRaw('SUM(amount) as total')
            ->groupBy('k')->get()->keyBy('k');
        $out = $this->expenses($from, $to)->when($outScope, $outScope)
            ->selectRaw("DATE_FORMAT(created_at, '{$fmt}') as k, SUM(amount) as total")
            ->groupBy('k')->pluck('total', 'k');

        $keys = $in->keys()->merge($out->keys())->unique()->sortDesc()->values();
        $rows = $keys->map(function ($k) use ($in, $out, $byMonth) {
            $date = $byMonth ? Carbon::createFromFormat('Y-m-d', $k . '-01') : Carbon::parse($k);
            return (object) [
                'key' => $k,
                'label' => $byMonth ? $date->format('M Y') : $date->format('d-m-Y'),
                'sub' => $byMonth ? null : $date->format('l'),
                'from' => $byMonth ? $date->copy()->startOfMonth() : $date,
                'to' => $byMonth ? $date->copy()->endOfMonth() : $date,
                'cash_in' => (float) optional($in->get($k))->cash_in,
                'online_in' => (float) optional($in->get($k))->online_in,
                'in' => (float) optional($in->get($k))->total,
                'out' => (float) ($out[$k] ?? 0),
            ];
        });

        return (object) [
            'byMonth' => $byMonth,
            'rows' => $rows,
            'max' => max(1, $rows->max(fn($r) => max($r->in, $r->out)) ?? 1),
        ];
    }

    /**
     * Payments in the range with a display name worked out in SQL (customer,
     * walk-in order's customer, or the sale's particular), so the table needs
     * no extra lookups per row.
     */
    private function history(Request $request, ?Carbon $from, ?Carbon $to, ?string $method = null)
    {
        $method = $method ?: (in_array($request->get('method'), ['Cash', 'Online'], true) ? $request->get('method') : null);
        $sale = (int) OrderItem::SALE;
        $source = "CASE WHEN order_items.type = {$sale} THEN 'sales' WHEN order_items.customer_id IS NOT NULL THEN 'accounts' ELSE 'orders' END";
        $name = "COALESCE(CASE WHEN order_items.customer_id IS NOT NULL THEN CONCAT(c.name, IF(COALESCE(c.company, '') <> '', CONCAT(' (', c.company, ')'), '')) END, o.customer_name, order_items.particular)";

        return $this->payments($from, $to)
            ->leftJoin('customers as c', 'c.id', '=', 'order_items.customer_id')
            ->leftJoin('orders as o', 'o.id', '=', 'order_items.order_id')
            ->select('order_items.*', 'o.order_no', 'o.customer_id as order_customer_id')
            ->selectRaw("{$source} as source")
            ->selectRaw("{$name} as display_name")
            ->when($method, fn($q) => $q->where('order_items.payment_method', $method))
            ->when(array_key_exists((string) $request->get('source'), self::SOURCES),
                fn($q) => $q->whereRaw("{$source} = ?", [$request->get('source')]))
            ->when($request->filled('keyword'), function ($q) use ($request, $name) {
                $kw = '%' . trim($request->get('keyword')) . '%';
                $q->where(fn($w) => $w->whereRaw("{$name} LIKE ?", [$kw])->orWhere('o.order_no', 'like', $kw));
            })
            ->orderByDesc('order_items.created_at')->orderByDesc('order_items.id');
    }
}
