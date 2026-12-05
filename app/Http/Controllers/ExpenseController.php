<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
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
        [$prevFrom, $prevTo] = $this->previousPeriod($from, $to);
        $type = $request->get('type');

        // type is applied separately so the "by type" panel can show every type for the same filters
        $filtered = fn($f, $t) => $this->baseQuery($request, $f, $t)->when($type, fn($q) => $this->whereType($q, $type));

        $summary = $this->summary($filtered($from, $to));
        $prevSummary = $prevFrom ? $this->summary($filtered($prevFrom, $prevTo)) : null;

        $byAccount = $filtered($from, $to)
            ->where('payment_method', 'Online')
            ->selectRaw('COALESCE(from_account, 0) as acc, SUM(amount) as amount, COUNT(*) as expenses')
            ->groupBy('acc')->orderByDesc('amount')->toBase()->get();

        $byType = $this->byType($this->baseQuery($request, $from, $to));
        $prevByType = $prevFrom ? $this->byType($this->baseQuery($request, $prevFrom, $prevTo))->pluck('amount', 'type_name') : collect();
        foreach ($byType as $t) {
            $t->prev_amount = $prevFrom ? (float) ($prevByType[$t->type_name] ?? 0) : null;
        }

        // the same thing spent on again and again (e.g. TEA, PETROL), biggest first
        $topParticulars = $filtered($from, $to)
            ->whereNotNull('particular')->where('particular', '<>', '')
            ->selectRaw('UPPER(TRIM(particular)) as name, COUNT(*) as times, SUM(amount) as amount, MAX(created_at) as last_at')
            ->groupBy('name')->orderByDesc('amount')->limit(8)->toBase()->get();

        $expenses = $filtered($from, $to)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        // full-day totals for the days on this page (a day can run across pages)
        $days = $expenses->getCollection()->map(fn($e) => optional($e->created_at)->toDateString())->filter()->unique()->values();
        $dayTotals = $days->isEmpty() ? collect() : $filtered($from, $to)
            ->whereIn(DB::raw('DATE(created_at)'), $days->all())
            ->selectRaw('DATE(created_at) as d, SUM(amount) as amount, COUNT(*) as expenses')
            ->groupBy('d')->toBase()->get()->keyBy('d');

        return view('expenses.index', [
            'expenses' => $expenses,
            'summary' => $summary,
            'prevSummary' => $prevSummary,
            'prevLabel' => $prevFrom ? $this->periodLabelFor($prevFrom, $prevTo) : null,
            'byAccount' => $byAccount,
            'byType' => $byType,
            'typeTotal' => (float) $byType->sum('amount'),
            'topParticulars' => $topParticulars,
            'dayTotals' => $dayTotals,
            'periodLabel' => $periodLabel,
        ]);
    }

    /** The list as a CSV, with the same filters. */
    public function export(Request $request)
    {
        if ($request->filled('date') && !$request->filled('from_date') && !$request->filled('to_date')) {
            $request->merge(['from_date' => $request->get('date'), 'to_date' => $request->get('date')]);
        }
        [$from, $to, $periodLabel] = $this->period($request);
        $type = $request->get('type');
        $rows = $this->baseQuery($request, $from, $to)->when($type, fn($q) => $this->whereType($q, $type))
            ->orderByDesc('created_at')->orderByDesc('id')->get();
        $filename = 'expenses-' . str_replace([' ', '–'], ['-', 'to'], strtolower($periodLabel)) . '.csv';

        return response()->streamDownload(function () use ($rows, $periodLabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₹ and Hindi correctly
            fputcsv($out, ['Expenses', $periodLabel]);
            fputcsv($out, ['#', 'Date', 'Time', 'Particular', 'Type', 'Method', 'Account', 'Amount', 'Added by']);
            foreach ($rows->values() as $i => $e) {
                fputcsv($out, [
                    $i + 1,
                    optional($e->created_at)->format('d-m-Y'),
                    optional($e->created_at)->format('h:i A'),
                    $e->particular,
                    $e->type ?: Expense::EXPENSE,
                    $e->payment_method,
                    $e->payment_method === 'Online' ? ($e->from_account ? getUserName($e->from_account) : 'No account') : '',
                    (float) $e->amount,
                    $e->created_by ? getUserName($e->created_by) : '',
                ]);
            }
            fputcsv($out, ['', '', '', 'TOTAL', '', '', '', (float) $rows->sum('amount'), '']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Period + search + cash/online + account. account=0 means online with no account chosen. */
    private function baseQuery(Request $request, $from, $to)
    {
        $account = $request->filled('account') && is_numeric($request->get('account')) ? (int) $request->get('account') : null;

        return Expense::query()
            ->when($from, fn($q) => $q->whereBetween('created_at', [$from, $to]))
            ->when(in_array($request->get('method'), ['Cash', 'Online'], true), fn($q) => $q->where('payment_method', $request->get('method')))
            ->when($account !== null, fn($q) => $q->where('payment_method', 'Online')
                ->when($account, fn($w) => $w->where('from_account', $account), fn($w) => $w->whereNull('from_account')))
            ->when($request->filled('keyword'), fn($q) => $q->where('particular', 'like', '%' . trim($request->get('keyword')) . '%'));
    }

    private function summary($query)
    {
        return $query
            ->selectRaw('COUNT(*) as expenses_count')
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN amount ELSE 0 END), 0) as cash")
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_method = 'Online' THEN amount ELSE 0 END), 0) as online")
            ->selectRaw('COALESCE(MAX(amount), 0) as biggest')
            ->toBase()->first();
    }

    private function byType($query)
    {
        return $query
            ->select(DB::raw("COALESCE(NULLIF(type, ''), '" . Expense::EXPENSE . "') as type_name"), DB::raw('COUNT(*) as expenses'), DB::raw('SUM(amount) as amount'))
            ->groupBy('type_name')->orderByDesc('amount')->toBase()->get();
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
                ->with('success', 'Expense of ' . money($model->amount) . ' (' . $model->particular . ') added'
                    . ($model->created_at->isToday() ? '' : ' for ' . $model->created_at->format('d M')) . '. Add the next one.')
                ->withInput($request->only('payment_method', 'from_account', 'type', 'date'));
        }

        return redirect()->route('expenses.index')->with('success', 'Expense added successfully.');
    }

    public function edit($id)
    {
        $expense = Expense::find($id);
        if (empty($expense)) {
            return redirect()->route('expenses.index')->with('error', 'Expense not found.');
        }

        return view('expenses.edit', ['expense' => $expense] + $this->formData($expense));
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

        // back to the list for that expense's day, so the change is visible
        $d = $model->created_at->toDateString();

        return redirect()->route('expenses.index', ['from_date' => $d, 'to_date' => $d])
            ->with('success', 'Expense updated: ' . $model->particular . ' · ' . money($model->amount) . '.');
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
            'date' => 'nullable|date_format:Y-m-d|before_or_equal:today|after:2000-01-01',
        ], [
            'date.before_or_equal' => 'The date cannot be in the future.',
            'date.date_format' => 'Pick a valid date.',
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

        // the date can be changed (e.g. entering yesterday's expense); the time of day is kept
        $date = $request->filled('date') ? Carbon::createFromFormat('Y-m-d', $request->date) : null;
        if ($date) {
            $time = $model->created_at ?: now();
            if (!$model->created_at || !$model->created_at->isSameDay($date)) {
                $model->created_at = $date->setTimeFrom($time);
            }
        }
    }

    /**
     * Side panel and helpers for the form: expenses on that day (today when
     * adding), common particulars with how they were last entered.
     */
    private function formData(?Expense $expense = null): array
    {
        $day = $expense && $expense->created_at ? $expense->created_at->copy() : today();
        $onDay = fn() => Expense::whereDate('created_at', $day->toDateString());

        // most-used particulars, each with its latest entry (for one-tap repeat and the "last time" hint)
        // (latest by date, not id: entries can be backdated)
        $common = Expense::whereNotNull('particular')->where('particular', '<>', '')
            ->selectRaw('UPPER(TRIM(particular)) as name, COUNT(*) as times, MAX(created_at) as last_at')
            ->groupBy('name')->orderByDesc('times')->orderByDesc('last_at')->limit(40)->toBase()->get();
        $latest = $common->isEmpty() ? collect() : Expense::query()
            ->joinSub(DB::query()->fromSub(Expense::query()->toBase(), 'x')
                ->selectRaw('UPPER(TRIM(particular)) as name, MAX(created_at) as last_at')
                ->whereIn(DB::raw('UPPER(TRIM(particular))'), $common->pluck('name')->all())
                ->groupBy('name'), 'l', fn($j) => $j->on(DB::raw('UPPER(TRIM(expenses.particular))'), '=', 'l.name')
                ->on('expenses.created_at', '=', 'l.last_at'))
            ->orderByDesc('expenses.id')
            ->get(['expenses.*', 'l.name as group_name'])
            ->unique('group_name')->keyBy('group_name');
        $lastUsed = $common->mapWithKeys(function ($c) use ($latest) {
            $e = $latest->get($c->name);
            return [$c->name => [
                'times' => (int) $c->times,
                'amount' => $e ? (float) $e->amount : null,
                'type' => $e ? ($e->type ?: Expense::EXPENSE) : Expense::EXPENSE,
                'method' => $e->payment_method ?? 'Cash',
                'account' => $e->from_account ?? null,
                'date' => $e && $e->created_at ? $e->created_at->format('d M Y') : null,
            ]];
        });

        return [
            'day' => $day,
            'dayTotal' => (float) $onDay()->sum('amount'),
            'dayCount' => $onDay()->count(),
            'dayCash' => (float) $onDay()->where('payment_method', 'Cash')->sum('amount'),
            'dayOnline' => (float) $onDay()->where('payment_method', 'Online')->sum('amount'),
            'dayExpenses' => $onDay()->orderByDesc('created_at')->orderByDesc('id')->limit(10)->get(),
            'suggestions' => $common->pluck('name'),
            'quickPicks' => $common->filter(fn($c) => $c->times > 1)->take(8)->pluck('name'),
            'lastUsed' => $lastUsed,
            // today's entries, so the form can warn before saving the same thing twice
            'todayEntries' => Expense::whereDate('created_at', today())
                ->when($expense, fn($q) => $q->where('id', '<>', $expense->id))
                ->get(['particular', 'amount'])
                ->map(fn($e) => mb_strtoupper(trim((string) $e->particular)) . '|' . (float) $e->amount)->values(),
        ];
    }
}
