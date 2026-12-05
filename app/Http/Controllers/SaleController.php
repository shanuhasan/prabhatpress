<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Concerns\ResolvesReportPeriod;

/**
 * Counter sales: money received without an order. Stored in order_items
 * with type = OrderItem::SALE.
 */
class SaleController extends Controller
{
    use ResolvesReportPeriod;

    public function index(Request $request)
    {
        // old links used ?date=… for a single day
        if ($request->filled('date') && !$request->filled('from_date') && !$request->filled('to_date')) {
            $request->merge(['from_date' => $request->get('date'), 'to_date' => $request->get('date')]);
        }

        [$from, $to, $periodLabel] = $this->period($request);

        $filtered = fn() => OrderItem::where('type', OrderItem::SALE)
            ->when($from, fn($q) => $q->whereBetween('created_at', [$from, $to]))
            ->when(in_array($request->get('method'), ['Cash', 'Online'], true), fn($q) => $q->where('payment_method', $request->get('method')))
            ->when($request->filled('account'), fn($q) => $q->where('payment_method', 'Online')->where('in_account', $request->get('account')))
            ->when($request->filled('keyword'), fn($q) => $q->where('particular', 'like', '%' . trim($request->get('keyword')) . '%'));

        $summary = $filtered()
            ->selectRaw('COUNT(*) as sales_count')
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN amount ELSE 0 END), 0) as cash")
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Online' THEN amount ELSE 0 END), 0) as online")
            ->first();

        $byAccount = $filtered()
            ->where('payment_method', 'Online')
            ->select('in_account', DB::raw('SUM(amount) as amount'), DB::raw('COUNT(*) as sales'))
            ->groupBy('in_account')->orderByDesc('amount')->get();

        $topParticulars = $filtered()
            ->select(DB::raw('UPPER(TRIM(particular)) as name'), DB::raw('COUNT(*) as sales'), DB::raw('SUM(amount) as amount'))
            ->groupBy('name')->orderByDesc('amount')->limit(5)->get();

        $sales = $filtered()
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'summary' => $summary,
            'byAccount' => $byAccount,
            'topParticulars' => $topParticulars,
            'periodLabel' => $periodLabel,
        ]);
    }

    public function create()
    {
        return view('sales.create', $this->formData());
    }

    public function store(Request $request)
    {
        $validator = $this->validator($request);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $model = new OrderItem();
        $model->type = OrderItem::SALE;
        $this->fill($model, $request);
        $model->save();

        if ($request->input('after') === 'another') {
            return redirect()->route('sale.create')
                ->with('success', 'Sale of ' . money($model->amount) . ' added. Add the next one.')
                ->withInput($request->only('payment_method', 'in_account'));
        }

        return redirect()->route('sale.index')->with('success', 'Sale added successfully.');
    }

    public function edit($id, Request $request)
    {
        $sale = $this->findSale($id);
        if (!$sale) {
            return redirect()->route('sale.index')->with('error', 'Sale not found.');
        }

        return view('sales.edit', ['sale' => $sale] + $this->formData());
    }

    public function update($id, Request $request)
    {
        $model = $this->findSale($id);
        if (!$model) {
            return redirect()->route('sale.index')->with('error', 'Sale not found.');
        }

        $validator = $this->validator($request);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $this->fill($model, $request);
        $model->save();

        return redirect()->route('sale.index')->with('success', 'Sale updated successfully.');
    }

    public function delete($id, Request $request)
    {
        $model = $this->findSale($id);

        if (!$model) {
            $request->session()->flash('error', 'Sale not found.');
            return response()->json([
                'status' => true,
                'message' => 'Sale not found.'
            ]);
        }
        $model->delete();

        $request->session()->flash('success', 'Sale deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Sale deleted successfully.'
        ]);
    }

    /** Only counter sales — never an order payment. */
    private function findSale($id): ?OrderItem
    {
        return OrderItem::where('type', OrderItem::SALE)->find($id);
    }

    private function validator(Request $request)
    {
        return Validator::make($request->all(), [
            'particular' => 'required|string|max:255',
            'amount' => 'required|numeric|gt:0',
            'payment_method' => 'required|in:Cash,Online',
            'in_account' => 'nullable|required_if:payment_method,Online|exists:users,id',
        ], [
            'particular.required' => 'Enter what was sold.',
            'amount.required' => 'Enter the amount.',
            'amount.gt' => 'Amount must be more than 0.',
            'in_account.required_if' => 'Select the account the online payment came into.',
        ]);
    }

    private function fill(OrderItem $model, Request $request): void
    {
        $model->particular = mb_strtoupper(trim($request->particular));
        $model->amount = $request->amount;
        $model->payment_method = $request->payment_method;
        $model->in_account = $request->payment_method == 'Online' ? $request->in_account : null;
        $model->updated_by = Auth::user()->id;
    }

    /** Today's sales and common particulars for the side panel / suggestions. */
    private function formData(): array
    {
        $today = OrderItem::where('type', OrderItem::SALE)->whereDate('created_at', today());

        return [
            'todayTotal' => (float) (clone $today)->sum('amount'),
            'todayCount' => (clone $today)->count(),
            'todayCash' => (float) (clone $today)->where('payment_method', 'Cash')->sum('amount'),
            'todayOnline' => (float) (clone $today)->where('payment_method', 'Online')->sum('amount'),
            'recentSales' => (clone $today)->orderByDesc('id')->limit(6)->get(),
            'suggestions' => OrderItem::where('type', OrderItem::SALE)
                ->whereNotNull('particular')->where('particular', '<>', '')
                ->select(DB::raw('UPPER(TRIM(particular)) as name'), DB::raw('COUNT(*) as c'))
                ->groupBy('name')->orderByDesc('c')->limit(30)->pluck('name'),
        ];
    }
}
