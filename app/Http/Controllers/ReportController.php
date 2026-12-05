<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Concerns\ResolvesReportPeriod;

/**
 * Collection report: money received (order payments) vs expenses, split by
 * cash / online account, for a period (dates, a year, or all time).
 */
class ReportController extends Controller
{
    use ResolvesReportPeriod;

    public function index(Request $request)
    {
        [$from, $to, $periodLabel] = $this->period($request);

        $payments = fn() => OrderItem::query()->when($from, fn($q) => $q->whereBetween('created_at', [$from, $to]));
        $expenses = fn() => Expense::query()->when($from, fn($q) => $q->whereBetween('created_at', [$from, $to]));

        // received
        $totalReceived = (float) $payments()->sum('amount');
        $cashReceived = (float) $payments()->where('payment_method', 'Cash')->sum('amount');
        $onlineReceived = (float) $payments()->where('payment_method', 'Online')->sum('amount');
        $onlineReceivedByAccount = $payments()
            ->select('in_account', DB::raw('SUM(amount) as amount'))
            ->where('payment_method', 'Online')
            ->groupBy('in_account')->get()->toArray();
        $paymentsCount = $payments()->count();

        // expenses
        $totalExpenses = (float) $expenses()->sum('amount');
        $cashExpenses = (float) $expenses()->where('payment_method', 'Cash')->sum('amount');
        $onlineExpenses = (float) $expenses()->where('payment_method', 'Online')->sum('amount');
        $onlineExpensesByAccount = $expenses()
            ->select('from_account', DB::raw('SUM(amount) as amount'))
            ->where('payment_method', 'Online')
            ->groupBy('from_account')->get()->toArray();

        // collection history
        $history = $payments()
            ->when(in_array($request->get('method'), ['Cash', 'Online'], true), fn($q) => $q->where('payment_method', $request->get('method')))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(100)
            ->withQueryString();

        return view('report', [
            'periodLabel' => $periodLabel,
            'totalReceived' => $totalReceived,
            'cashReceived' => $cashReceived,
            'onlineReceived' => $onlineReceived,
            'onlineReceivedByAccount' => $onlineReceivedByAccount,
            'paymentsCount' => $paymentsCount,
            'totalExpenses' => $totalExpenses,
            'cashExpenses' => $cashExpenses,
            'onlineExpenses' => $onlineExpenses,
            'onlineExpensesByAccount' => $onlineExpensesByAccount,
            'history' => $history,
        ]);
    }

    public function onlinePayment(Request $request)
    {
        [$from, $to, $periodLabel] = $this->period($request);

        $online = fn() => OrderItem::query()
            ->where('payment_method', 'Online')
            ->when($from, fn($q) => $q->whereBetween('created_at', [$from, $to]))
            ->when($request->filled('account'), fn($q) => $q->where('in_account', $request->get('account')));

        $byAccount = OrderItem::query()
            ->select('in_account', DB::raw('SUM(amount) as amount'), DB::raw('COUNT(*) as payments'))
            ->where('payment_method', 'Online')
            ->when($from, fn($q) => $q->whereBetween('created_at', [$from, $to]))
            ->groupBy('in_account')->orderByDesc('amount')->get();

        return view('online-payment', [
            'periodLabel' => $periodLabel,
            'onlineAmount' => $online()->orderByDesc('created_at')->orderByDesc('id')->paginate(100)->withQueryString(),
            'totalOnlineAmount' => (float) $online()->sum('amount'),
            'byAccount' => $byAccount,
        ]);
    }
}
