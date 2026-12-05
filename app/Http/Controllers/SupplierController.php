<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierItem;
use App\Models\SupplierItemDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    private const SORTS = [
        'latest' => ['id', 'desc'],
        'name' => ['name', 'asc'],
        'purchases' => ['purchases', 'desc'],
        'balance' => ['balance', 'desc'],
        'last_purchase' => ['last_purchase_at', 'desc'],
    ];

    public function index(Request $request)
    {
        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'latest';
        $dir = in_array($request->get('dir'), ['asc', 'desc'], true) ? $request->get('dir') : self::SORTS[$sort][1];

        $summary = DB::query()->fromSub($this->supplierQuery($request), 's')
            ->selectRaw('COUNT(*) as suppliers')
            ->selectRaw('SUM(balance > 0) as due_suppliers')
            ->selectRaw('COALESCE(SUM(CASE WHEN balance > 0 THEN balance ELSE 0 END), 0) as total_due')
            ->selectRaw('COALESCE(SUM(purchases), 0) as total_purchases')
            ->selectRaw('COALESCE(SUM(paid), 0) as total_paid')
            ->first();

        $suppliers = $this->supplierQuery($request)
            ->orderBy(self::SORTS[$sort][0], $dir)
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('supplier.index', [
            'suppliers' => $suppliers,
            'summary' => $summary,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    /**
     * Active suppliers with purchase totals and what we still owe them:
     * balance = purchases - payments - payment discounts.
     */
    private function supplierQuery(Request $request)
    {
        $items = fn($expr) => SupplierItem::selectRaw($expr)->whereColumn('supplier_items.supplier_id', 'suppliers.id');
        $payments = fn($expr) => SupplierItemDetail::selectRaw($expr)->whereColumn('supplier_item_details.supplier_id', 'suppliers.id');

        $base = Supplier::query()
            ->where('suppliers.status', 1)
            ->select('suppliers.*')
            ->selectSub($items('COUNT(*)'), 'items_count')
            ->selectSub($items('COALESCE(SUM(amount), 0)'), 'purchases')
            ->selectSub($items('MAX(created_at)'), 'last_purchase_at')
            ->selectSub($payments('COALESCE(SUM(amount), 0)'), 'paid')
            ->selectSub($payments('COALESCE(SUM(discount), 0)'), 'discount')
            ->selectSub($payments('MAX(created_at)'), 'last_payment_at');

        $query = Supplier::query()
            ->fromSub($base, 'suppliers')
            ->select('suppliers.*')
            ->selectRaw('(purchases - paid - discount) as balance');

        if ($request->filled('keyword')) {
            $kw = '%' . trim($request->get('keyword')) . '%';
            $query->where(fn($q) => $q->where('name', 'like', $kw)
                ->orWhere('company', 'like', $kw)
                ->orWhere('phone', 'like', $kw)
                ->orWhere('email', 'like', $kw)
                ->orWhere('address', 'like', $kw));
        }

        switch ($request->get('balance')) {
            case 'due':
                $query->whereRaw('purchases - paid - discount > 0');
                break;
            case 'clear':
                $query->where('items_count', '>', 0)->whereRaw('purchases - paid - discount = 0');
                break;
            case 'advance':
                $query->whereRaw('purchases - paid - discount < 0');
                break;
            case 'no_items':
                $query->where('items_count', 0);
                break;
        }

        switch ($request->get('activity')) {
            case '30':
            case '90':
            case '365':
                $query->where('last_purchase_at', '>=', now()->subDays((int) $request->get('activity')));
                break;
            case 'inactive':
                $query->where(fn($q) => $q->whereNull('last_purchase_at')->orWhere('last_purchase_at', '<', now()->subDays(90)));
                break;
        }

        return $query;
    }

    public function create()
    {
        return view('supplier.create', [
            'recentSuppliers' => Supplier::where('status', 1)->orderByDesc('id')->limit(6)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validator = $this->supplierValidator($request);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $model = new Supplier();
        $model->guid = GUIDv4();
        $model->status = 1;
        $this->fillSupplier($model, $request);
        $model->save();

        if ($request->input('after') === 'item') {
            return redirect()->route('supplier.item.create', $model->guid)
                ->with('success', 'Supplier ' . $model->name . ' added. Now add the first item.');
        }

        return redirect()->route('supplier.item', $model->guid)->with('success', 'Supplier added successfully.');
    }

    public function edit($guid, Request $request)
    {
        $supplier = Supplier::findByGuid($guid);
        if (empty($supplier)) {
            return redirect()->route('supplier.index')->with('error', 'Supplier not found.');
        }

        return view('supplier.edit', [
            'supplier' => $supplier,
            'account' => $this->supplierAccount($supplier->id),
        ]);
    }

    public function update($guid, Request $request)
    {
        $model = Supplier::findByGuid($guid);
        if (empty($model)) {
            return redirect()->route('supplier.index')->with('error', 'Supplier not found.');
        }

        $validator = $this->supplierValidator($request, $model);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $this->fillSupplier($model, $request);
        $model->save();

        return redirect()->route('supplier.index')->with('success', 'Supplier updated successfully.');
    }

    /** Phone is stored as digits only, so "98765 43210" and "9876543210" are the same supplier. */
    private function cleanPhone($phone): string
    {
        return preg_replace('/[^0-9]/', '', (string) $phone);
    }

    private function supplierValidator(Request $request, ?Supplier $supplier = null)
    {
        $request->merge(['phone' => $this->cleanPhone($request->input('phone'))]);

        // deleted suppliers are only deactivated, so their phone can be reused
        $unique = Rule::unique('suppliers', 'phone')->where('status', 1);
        if ($supplier) {
            $unique->ignore($supplier->id);
        }

        return Validator::make($request->all(), [
            'name' => 'required|string|min:3|max:255',
            'phone' => ['required', 'digits_between:10,13', $unique],
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Enter the supplier name.',
            'name.min' => 'Name must be at least 3 characters.',
            'phone.required' => 'Enter the phone number.',
            'phone.digits_between' => 'Enter a valid phone number (10 to 13 digits).',
            'phone.unique' => 'Another supplier already has this phone number.',
            'email.email' => 'Enter a valid email address.',
        ]);
    }

    private function fillSupplier(Supplier $model, Request $request): void
    {
        $model->name = trim($request->name);
        $model->phone = $request->phone;
        $model->email = $request->filled('email') ? trim($request->email) : null;
        $model->company = $request->filled('company') ? trim($request->company) : null;
        $model->address = $request->filled('address') ? trim($request->address) : null;
    }

    public function destroy($guid, Request $request)
    {
        $model = Supplier::findByGuid($guid);

        if (empty($model)) {
            $request->session()->flash('error', 'Supplier not found.');
            return response()->json([
                'status' => true,
                'message' => 'Supplier not found.'
            ]);
        }

        $model->status = 0;
        $model->save();
        // $model->delete();

        $request->session()->flash('success', 'Supplier deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Supplier deleted successfully.'
        ]);
    }

    public function items($guid, Request $request)
    {
        $supplier = Supplier::findByGuid($guid);
        if (empty($supplier)) {
            return redirect()->route('supplier.index')->with('error', 'Supplier not found.');
        }

        $oldestFirst = $request->get('sort') === 'oldest';

        $items = $this->filteredItems($supplier, $request)
            ->orderBy('created_at', $oldestFirst ? 'asc' : 'desc')
            ->orderBy('id', $oldestFirst ? 'asc' : 'desc')
            ->paginate(50)
            ->withQueryString();

        $itemTotals = $this->filteredItems($supplier, $request)
            ->selectRaw('COUNT(*) as items_count, COALESCE(SUM(qty), 0) as qty, COALESCE(SUM(amount), 0) as amount')
            ->first();

        $payments = $this->filteredPayments($supplier, $request)
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        // whole account, regardless of filters
        $account = $this->supplierAccount($supplier->id);

        return view('supplier.item', [
            'supplier' => $supplier,
            'supplierId' => $supplier->id,
            'items' => $items,
            'itemTotals' => $itemTotals,
            'itemDetails' => $payments,
            'account' => $account,
            'filtersOn' => $request->hasAny(['keyword', 'type', 'from_date', 'to_date']) && collect($request->only(['keyword', 'type', 'from_date', 'to_date']))->filter()->isNotEmpty(),
            // kept for older code paths
            'totalAmount' => $account['purchases'],
            'totalPayment' => $account['paid'],
            'totalDiscount' => $account['discount'],
        ]);
    }

    /** Purchases / payments / discount / balance for one supplier. */
    private function supplierAccount($supplierId): array
    {
        $purchases = (float) SupplierItem::where('supplier_id', $supplierId)->sum('amount');
        $paid = (float) SupplierItemDetail::where('supplier_id', $supplierId)->sum('amount');
        $discount = (float) SupplierItemDetail::where('supplier_id', $supplierId)->sum('discount');

        return [
            'items_count' => SupplierItem::where('supplier_id', $supplierId)->count(),
            'payments_count' => SupplierItemDetail::where('supplier_id', $supplierId)->count(),
            'purchases' => $purchases,
            'paid' => $paid,
            'discount' => $discount,
            'balance' => $purchases - $paid - $discount,
        ];
    }

    private function filteredItems(Supplier $supplier, Request $request)
    {
        return SupplierItem::where('supplier_id', $supplier->id)
            ->when($request->filled('keyword'), fn($q) => $q->where('particular', 'like', '%' . trim($request->get('keyword')) . '%'))
            ->when($request->filled('type'), fn($q) => $q->where('type', $request->get('type')))
            ->when($request->filled('from_date'), fn($q) => $q->whereDate('created_at', '>=', $this->filterDate($request->get('from_date'))))
            ->when($request->filled('to_date'), fn($q) => $q->whereDate('created_at', '<=', $this->filterDate($request->get('to_date'))));
    }

    private function filteredPayments(Supplier $supplier, Request $request)
    {
        return SupplierItemDetail::where('supplier_id', $supplier->id)
            ->when($request->filled('from_date'), fn($q) => $q->whereDate('created_at', '>=', $this->filterDate($request->get('from_date'))))
            ->when($request->filled('to_date'), fn($q) => $q->whereDate('created_at', '<=', $this->filterDate($request->get('to_date'))));
    }

    private function filterDate($value): string
    {
        try {
            return \Carbon\Carbon::parse($value)->toDateString();
        } catch (\Throwable $e) {
            return now()->toDateString();
        }
    }

    /** Statement as CSV (same filters as the page). */
    public function itemsExport($guid, Request $request)
    {
        $supplier = Supplier::findByGuid($guid);
        if (empty($supplier)) {
            return redirect()->route('supplier.index')->with('error', 'Supplier not found.');
        }

        $items = $this->filteredItems($supplier, $request)->orderBy('created_at')->orderBy('id')->get();
        $payments = $this->filteredPayments($supplier, $request)->orderBy('created_at')->orderBy('id')->get();
        $account = $this->supplierAccount($supplier->id);
        $filename = 'supplier-' . \Illuminate\Support\Str::slug($supplier->name ?: 'statement') . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($supplier, $items, $payments, $account, $request) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, ['Supplier statement', $supplier->name, $supplier->company, $supplier->phone]);
            if ($request->filled('from_date') || $request->filled('to_date')) {
                fputcsv($out, ['Period', $request->get('from_date') ?: 'start', $request->get('to_date') ?: 'today']);
            }
            fputcsv($out, []);
            fputcsv($out, ['#', 'Type', 'Date', 'Particular', 'Pcs/Qty', 'Size', 'Sq. Ft', 'Rate', 'Amount']);
            foreach ($items->values() as $i => $item) {
                fputcsv($out, [
                    $i + 1,
                    $item->type ? type($item->type) : '',
                    $item->created_at ? $item->created_at->format('d-m-Y') : '',
                    $item->particular,
                    $item->qty,
                    (float) $item->size_1 ? ($item->size_1 + 0) . 'x' . ($item->size_2 + 0) : '',
                    (float) $item->size_3 ? $item->size_3 + 0 : '',
                    $item->rate + 0,
                    $item->amount + 0,
                ]);
            }
            fputcsv($out, ['', '', '', 'Items total', $items->sum('qty'), '', '', '', $items->sum('amount')]);
            fputcsv($out, []);
            fputcsv($out, ['Payments']);
            fputcsv($out, ['#', 'Date', 'Method', 'Amount', 'Discount']);
            foreach ($payments->values() as $i => $p) {
                fputcsv($out, [$i + 1, $p->created_at ? $p->created_at->format('d-m-Y') : '', ucfirst((string) $p->payment_method), $p->amount, $p->discount]);
            }
            fputcsv($out, ['', '', 'Payments total', $payments->sum('amount'), $payments->sum('discount')]);
            fputcsv($out, []);
            fputcsv($out, ['Account (all time)']);
            fputcsv($out, ['Total purchases', $account['purchases']]);
            fputcsv($out, ['Paid', $account['paid']]);
            fputcsv($out, ['Discount', $account['discount']]);
            fputcsv($out, ['Balance (we owe)', $account['balance']]);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function itemCreate($guid)
    {
        $supplier = Supplier::findByGuid($guid);
        if (empty($supplier)) {
            return redirect()->route('supplier.index')->with('error', 'Supplier not found.');
        }

        return view('supplier.item-create', $this->itemFormData($supplier));
    }

    public function itemStore(Request $request)
    {
        // the supplier comes from its guid; the posted supplier_id is not trusted
        $supplier = Supplier::findByGuid($request->input('guid'));
        if (empty($supplier)) {
            return redirect()->route('supplier.index')->with('error', 'Supplier not found.');
        }

        $validator = $this->itemValidator($request);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $model = new SupplierItem();
        $model->guid = GUIDv4();
        $model->supplier_id = $supplier->id;
        $this->fillItem($model, $request);
        $model->save();

        if ($request->input('after') === 'another') {
            return redirect()->route('supplier.item.create', $supplier->guid)
                ->with('success', $model->particular . ' (' . money($model->amount) . ') added. Add the next item.')
                ->withInput($request->only('type'));
        }

        return redirect()->route('supplier.item', $supplier->guid)->with('success', 'Item added successfully.');
    }

    public function itemEdit($guid, $itemGuid)
    {
        $supplier = Supplier::findByGuid($guid);
        $item = $supplier ? SupplierItem::where('guid', $itemGuid)->where('supplier_id', $supplier->id)->first() : null;

        if (empty($item)) {
            return $supplier
                ? redirect()->route('supplier.item', $supplier->guid)->with('error', 'Item not found.')
                : redirect()->route('supplier.index')->with('error', 'Supplier not found.');
        }

        return view('supplier.item-edit', ['item' => $item] + $this->itemFormData($supplier, $item));
    }

    public function itemUpdate($guid, Request $request)
    {
        $model = SupplierItem::findByGuid($guid);
        $supplier = $model ? Supplier::find($model->supplier_id) : null;

        if (empty($model) || empty($supplier)) {
            return redirect()->route('supplier.index')->with('error', 'Item not found.');
        }

        $validator = $this->itemValidator($request);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $this->fillItem($model, $request);
        $model->save();

        return redirect()->route('supplier.item', $supplier->guid)->with('success', 'Item updated successfully.');
    }

    /**
     * Flex is billed per square foot (width × height × pcs × rate), everything
     * else per piece (pcs × rate). Sizes and rate allow up to 2 decimals; pieces are whole.
     */
    private function itemValidator(Request $request)
    {
        return Validator::make($request->all(), [
            'type' => 'required|in:' . implode(',', array_keys(type())),
            'particular' => 'required|string|max:255',
            'qty' => 'required|integer|min:1',
            'size_1' => 'nullable|required_if:type,1|numeric|gt:0|max:9999|decimal:0,2',
            'size_2' => 'nullable|required_if:type,1|numeric|gt:0|max:9999|decimal:0,2',
            'rate' => 'required|numeric|min:0|max:9999999|decimal:0,2',
        ], [
            'type.required' => 'Choose Flex or Other.',
            'particular.required' => 'Enter what was bought.',
            'qty.required' => 'Enter the number of pieces.',
            'qty.integer' => 'Pieces must be a whole number.',
            'qty.min' => 'Pieces must be at least 1.',
            'size_1.required_if' => 'Enter the width in feet.',
            'size_2.required_if' => 'Enter the height in feet.',
            'size_1.gt' => 'Width must be more than 0.',
            'size_2.gt' => 'Height must be more than 0.',
            'size_1.decimal' => 'Width can have at most 2 decimals (e.g. 2.5).',
            'size_2.decimal' => 'Height can have at most 2 decimals (e.g. 2.5).',
            'rate.required' => 'Enter the rate.',
            'rate.numeric' => 'Enter the rate as a number.',
            'rate.decimal' => 'Rate can have at most 2 decimals (e.g. 7.50).',
        ]);
    }

    private function fillItem(SupplierItem $model, Request $request): void
    {
        $isFlex = (string) $request->type === '1';
        $qty = (int) $request->qty;
        $rate = round((float) $request->rate, 2);

        $model->type = (int) $request->type;
        $model->particular = mb_strtoupper(trim($request->particular));
        $model->qty = $qty;
        $model->size_1 = $isFlex ? round((float) $request->size_1, 2) : null;
        $model->size_2 = $isFlex ? round((float) $request->size_2, 2) : null;
        // sq. ft is rounded to 2 decimals first, so the amount matches what the form shows
        $model->size_3 = $isFlex ? round($model->size_1 * $model->size_2 * $qty, 2) : null;
        $model->rate = $rate;
        // worked out here, not taken from the form
        $model->amount = round(($isFlex ? $model->size_3 : $qty) * $rate, 2);
    }

    /** Supplier account, recent items and common particulars for the item form. */
    private function itemFormData(Supplier $supplier, ?SupplierItem $item = null): array
    {
        return [
            'supplier' => $supplier,
            'account' => $this->supplierAccount($supplier->id),
            'recentItems' => SupplierItem::where('supplier_id', $supplier->id)
                ->when($item, fn($q) => $q->where('id', '<>', $item->id))
                ->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get(),
            // this supplier's items first, then everything else bought
            'suggestions' => SupplierItem::whereNotNull('particular')->where('particular', '<>', '')
                ->select(DB::raw('UPPER(TRIM(particular)) as name'), DB::raw('COUNT(*) as c'),
                    DB::raw('MAX(supplier_id = ' . (int) $supplier->id . ') as mine'))
                ->groupBy('name')->orderByDesc('mine')->orderByDesc('c')->limit(40)->pluck('name'),
        ];
    }

    public function itemDelete($guid, Request $request)
    {
        $model = SupplierItem::findByGuid($guid);

        if (empty($model)) {
            $request->session()->flash('error', 'Item not found.');
            return response()->json([
                'status' => true,
                'message' => 'Item not found.'
            ]);
        }

        $model->delete();

        $request->session()->flash('success', 'Item deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Item deleted successfully.'
        ]);
    }

    public function itemDetailDelete($id, Request $request)
    {
        $model = SupplierItemDetail::find($id);

        if (empty($model)) {
            $request->session()->flash('error', 'Item Detail not found.');
            return response()->json([
                'status' => true,
                'message' => 'Item Detail not found.'
            ]);
        }

        $model->delete();

        $request->session()->flash('success', 'Item Detail deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Item Detail deleted successfully.'
        ]);
    }

    public function itemPayment(Request $request)
    {
        $request->merge(['payment_method' => strtolower((string) $request->payment_method)]);

        $validator = Validator::make($request->all(), [
            'supplier_id' => 'required|exists:suppliers,id',
            'amount' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,online',
        ]);

        $validator->after(function ($v) use ($request) {
            if ((float) $request->amount <= 0 && (float) $request->discount <= 0) {
                $v->errors()->add('amount', 'Enter an amount or a discount.');
            }
        });

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $model = new SupplierItemDetail();
        $model->supplier_id = $request->supplier_id;
        $model->amount = (float) $request->amount;
        $model->payment_method = $request->payment_method;
        $model->discount = (float) $request->discount;
        $model->save();

        return redirect()->back()->with('success', 'Payment saved successfully.');
    }
}
