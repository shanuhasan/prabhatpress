<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Concerns\ResolvesReportPeriod;

class ExpenseController extends Controller
{
    use ResolvesReportPeriod;

    public function index(Request $request)
    {
        // old links used ?date=… for a single day
        if ($request->filled('date') && !$request->filled('from_date') && !$request->filled('to_date')) {
            $request->merge(['from_date' => $request->get('date'), 'to_date' => $request->get('date')]);
        }

        [$from, $to, $periodLabel] = $this->period($request);

        // period + search + method/account; type is applied separately so the
        // "by type" panel can show every type for the same period
        $base = fn() => Expense::query()
            ->when($from, fn($q) => $q->whereBetween('created_at', [$from, $to]))
            ->when(in_array($request->get('method'), ['Cash', 'Online'], true), fn($q) => $q->where('payment_method', $request->get('method')))
            ->when($request->filled('account'), fn($q) => $q->where('payment_method', 'Online')->where('from_account', $request->get('account')))
            ->when($request->filled('keyword'), fn($q) => $q->where('particular', 'like', '%' . trim($request->get('keyword')) . '%'));

        $type = $request->get('type');
        $filtered = fn() => $base()->when($type, fn($q) => $this->whereType($q, $type));

        $summary = $filtered()
            ->selectRaw('COUNT(*) as expenses_count')
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN amount ELSE 0 END), 0) as cash")
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Online' THEN amount ELSE 0 END), 0) as online")
            ->first();

        $byAccount = $filtered()
            ->where('payment_method', 'Online')
            ->select('from_account', DB::raw('SUM(amount) as amount'))
            ->groupBy('from_account')->orderByDesc('amount')->get();

        $byType = $base()
            ->select(DB::raw("COALESCE(NULLIF(type, ''), '" . Expense::EXPENSE . "') as type_name"), DB::raw('COUNT(*) as expenses'), DB::raw('SUM(amount) as amount'))
            ->groupBy('type_name')->orderByDesc('amount')->get();

        $expenses = $filtered()
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('expenses.index', [
            'expenses' => $expenses,
            'summary' => $summary,
            'byAccount' => $byAccount,
            'byType' => $byType,
            'typeTotal' => (float) $byType->sum('amount'),
            'periodLabel' => $periodLabel,
        ]);
    }

    /** Old rows have no type; they count as the default "Expense". */
    private function whereType($query, string $type)
    {
        if ($type === Expense::EXPENSE) {
            return $query->where(fn($q) => $q->where('type', $type)->orWhereNull('type')->orWhere('type', ''));
        }

        return $query->where('type', $type);
    }

    public function create()
    {
        return view('expenses.create', $this->formData());
    }

    public function store(Request $request)
    {
        $validator = $this->validator($request);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $model = new Expense();
        $this->fill($model, $request);
        $model->created_by = Auth::user()->id;
        $model->save();

        if ($request->input('after') === 'another') {
            return redirect()->route('expenses.create')
                ->with('success', 'Expense of ' . money($model->amount) . ' added. Add the next one.')
                ->withInput($request->only('payment_method', 'from_account', 'type'));
        }

        return redirect()->route('expenses.index')->with('success', 'Expense added successfully.');
    }

    public function edit($id)
    {
        $expense = Expense::find($id);
        if (empty($expense)) {
            return redirect()->route('expenses.index')->with('error', 'Expense not found.');
        }

        return view('expenses.edit', ['expense' => $expense] + $this->formData());
    }

    public function update($id, Request $request)
    {
        $model = Expense::find($id);
        if (empty($model)) {
            return redirect()->route('expenses.index')->with('error', 'Expense not found.');
        }

        $validator = $this->validator($request);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        // created_by stays as whoever added the expense
        $this->fill($model, $request);
        $model->save();

        return redirect()->route('expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function delete($id, Request $request)
    {
        $model = Expense::find($id);

        if (empty($model)) {
            $request->session()->flash('error', 'Expense not found.');
            return response()->json([
                'status' => true,
                'message' => 'Expense not found.'
            ]);
        }
        $model->delete();

        $request->session()->flash('success', 'Expense deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Expense deleted successfully.'
        ]);
    }

    private function validator(Request $request)
    {
        return Validator::make($request->all(), [
            'particular' => 'required|string|max:255',
            'amount' => 'required|numeric|gt:0',
            'type' => 'required|in:' . implode(',', array_keys(Expense::getExpenseList())),
            'payment_method' => 'required|in:Cash,Online',
            'from_account' => 'nullable|required_if:payment_method,Online|exists:users,id',
        ], [
            'particular.required' => 'Enter what the money was spent on.',
            'amount.required' => 'Enter the amount.',
            'amount.gt' => 'Amount must be more than 0.',
            'from_account.required_if' => 'Select the account the online payment was made from.',
        ]);
    }

    private function fill(Expense $model, Request $request): void
    {
        $model->particular = mb_strtoupper(trim($request->particular));
        $model->amount = $request->amount;
        $model->type = $request->type;
        $model->payment_method = $request->payment_method;
        $model->from_account = $request->payment_method == 'Online' ? $request->from_account : null;
    }

    /** Today's expenses and common particulars for the form page. */
    private function formData(): array
    {
        $today = Expense::whereDate('created_at', today());

        return [
            'todayTotal' => (float) (clone $today)->sum('amount'),
            'todayCount' => (clone $today)->count(),
            'todayCash' => (float) (clone $today)->where('payment_method', 'Cash')->sum('amount'),
            'todayOnline' => (float) (clone $today)->where('payment_method', 'Online')->sum('amount'),
            'recentExpenses' => (clone $today)->orderByDesc('id')->limit(6)->get(),
            'suggestions' => Expense::whereNotNull('particular')->where('particular', '<>', '')
                ->select(DB::raw('UPPER(TRIM(particular)) as name'), DB::raw('COUNT(*) as c'))
                ->groupBy('name')->orderByDesc('c')->limit(30)->pluck('name'),
        ];
    }
}
