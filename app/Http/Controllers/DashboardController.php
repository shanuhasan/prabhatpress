<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Order;
use App\Models\Expense;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

/**
 * Home page: today's money, the work queue, money to collect / pay,
 * the last 7 days and this month so far against last month.
 */
class DashboardController extends Controller
{
    private const OPEN = ['Pending', 'Printing'];

    public function index()
    {
        $today = today();

        return view('dashboard', array_merge(
            $this->today($today),
            $this->workQueue($today),
            $this->money(),
            [
                'week' => $this->lastSevenDays($today),
                'month' => $this->monthSoFar($today),
                'statusCounts' => Order::select('status', DB::raw('COUNT(*) as c'))->groupBy('status')->pluck('c', 'status'),
                'totalOrder' => Order::count(),
            ]
        ));
    }

    /** Money in and out today, cash / online by account. */
    private function today(Carbon $today): array
    {
        $in = OrderItem::whereDate('created_at', $today);
        $out = Expense::whereDate('created_at', $today);
        $orders = Order::whereDate('created_at', $today);

        $received = (float) (clone $in)->sum('amount');
        $cashIn = (float) (clone $in)->where('payment_method', 'Cash')->sum('amount');
        $expenses = (float) (clone $out)->sum('amount');
        $cashOut = (float) (clone $out)->where('payment_method', 'Cash')->sum('amount');

        return [
            'todayReceivedAmount' => $received,
            'todayCashAmount' => $cashIn,
            'todayOnlineAmount' => (clone $in)->where('payment_method', 'Online')
                ->select('in_account', DB::raw('SUM(amount) as amount'))->groupBy('in_account')->get(),
            'todayExpenses' => $expenses,
            'todayCashExpenses' => $cashOut,
            'todayOnlineExpenses' => (clone $out)->where('payment_method', 'Online')
                ->select('from_account', DB::raw('SUM(amount) as amount'))->groupBy('from_account')->get(),
            'cashInHand' => $cashIn - $cashOut,
            'todayOrder' => (clone $orders)->count(),
            'todayOrderAmount' => (float) (clone $orders)->sum('total_amount') - (float) (clone $orders)->sum('discount'),
        ];
    }

    /** Open orders by delivery date, and finished orders waiting to be delivered. */
    private function workQueue(Carbon $today): array
    {
        $open = fn() => Order::whereIn('status', self::OPEN);

        return [
            'overdueCount' => $open()->whereDate('delivery_at', '<', $today)->count(),
            'dueTodayCount' => $open()->whereDate('delivery_at', $today)->count(),
            'dueTomorrowCount' => $open()->whereDate('delivery_at', $today->copy()->addDay())->count(),
            'readyCount' => Order::where('status', 'Completed')->count(),
            // overdue first, then soonest; orders without a date last
            'dueOrders' => $open()->with('customer')
                ->whereNotNull('delivery_at')
                ->whereDate('delivery_at', '<=', $today->copy()->addDays(2))
                ->orderBy('delivery_at')->orderBy('id')
                ->limit(8)->get(),
        ];
    }

    /** What customers owe us and what we owe suppliers, same maths as their pages. */
    private function money(): array
    {
        // walk-in orders delivered but not fully paid (customer orders are paid on the account)
        $walkin = DB::query()->fromSub(
            Order::whereNull('customer_id')->where('status', 'Delivered')
                ->select('id')
                ->selectRaw('total_amount - COALESCE(discount, 0) as payable')
                ->selectSub(OrderItem::selectRaw('COALESCE(SUM(amount), 0)')->whereColumn('order_items.order_id', 'orders.id'), 'paid'),
            'w'
        )->whereRaw('payable - paid > 0')
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(payable - paid), 0) as amount')->first();

        $customers = DB::query()->fromSub(
            DB::table('customers as c')->where('c.status', 1)
                ->select('c.id', 'c.name', 'c.company')
                ->selectSub(DB::table('orders')->whereColumn('orders.customer_id', 'c.id')
                    ->selectRaw('COALESCE(SUM(total_amount), 0) - COALESCE(SUM(discount), 0)'), 'business')
                ->selectSub(DB::table('order_items')->whereColumn('order_items.customer_id', 'c.id')
                    ->selectRaw('COALESCE(SUM(amount), 0) + COALESCE(SUM(discount), 0)'), 'paid'),
            'cb'
        )->selectRaw('cb.*, business - paid as balance')->whereRaw('business - paid > 0');

        $suppliers = DB::query()->fromSub(
            DB::table('suppliers as s')->where('s.status', 1)
                ->select('s.id')
                ->selectSub(DB::table('supplier_items')->whereColumn('supplier_items.supplier_id', 's.id')
                    ->selectRaw('COALESCE(SUM(amount), 0)'), 'purchases')
                ->selectSub(DB::table('supplier_item_details')->whereColumn('supplier_item_details.supplier_id', 's.id')
                    ->selectRaw('COALESCE(SUM(amount), 0) + COALESCE(SUM(discount), 0)'), 'paid'),
            'sb'
        )->whereRaw('purchases - paid > 0')
            ->selectRaw('COUNT(*) as suppliers, COALESCE(SUM(purchases - paid), 0) as amount')->first();

        return [
            'walkinDue' => $walkin,
            'customerDue' => DB::query()->fromSub($customers, 'd')
                ->selectRaw('COUNT(*) as customers, COALESCE(SUM(balance), 0) as amount')->first(),
            'topDebtors' => (clone $customers)->orderByDesc('balance')->limit(5)->get(),
            'supplierDue' => $suppliers,
        ];
    }

    /** Received and spent per day for the last 7 days (today included). */
    private function lastSevenDays(Carbon $today): array
    {
        $from = $today->copy()->subDays(6)->startOfDay();

        $in = OrderItem::where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, SUM(amount) as amount')->groupBy('d')->pluck('amount', 'd');
        $out = Expense::where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, SUM(amount) as amount')->groupBy('d')->pluck('amount', 'd');
        $orders = Order::where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');

        $days = [];
        for ($d = $from->copy(); $d->lte($today); $d->addDay()) {
            $key = $d->toDateString();
            $days[] = (object) [
                'date' => $d->copy(),
                'in' => (float) ($in[$key] ?? 0),
                'out' => (float) ($out[$key] ?? 0),
                'orders' => (int) ($orders[$key] ?? 0),
            ];
        }

        return $days;
    }

    /** This month so far against the same days of last month. */
    private function monthSoFar(Carbon $today): object
    {
        $now = [$today->copy()->startOfMonth(), $today->copy()->endOfDay()];
        $lastStart = $today->copy()->subMonthNoOverflow()->startOfMonth();
        $lastEnd = $today->copy()->subMonthNoOverflow()->endOfDay()->min($lastStart->copy()->endOfMonth());
        $before = [$lastStart, $lastEnd];

        $sums = function (array $range) {
            $orders = Order::whereBetween('created_at', $range);
            return (object) [
                'orders' => (clone $orders)->count(),
                'value' => (float) (clone $orders)->sum('total_amount') - (float) (clone $orders)->sum('discount'),
                'received' => (float) OrderItem::whereBetween('created_at', $range)->sum('amount'),
                'expenses' => (float) Expense::whereBetween('created_at', $range)->sum('amount'),
            ];
        };

        return (object) [
            'now' => $sums($now),
            'before' => $sums($before),
            'label' => $today->format('M Y'),
            'beforeLabel' => $lastStart->format('j') . '–' . $lastEnd->format('j M'),
        ];
    }
}
