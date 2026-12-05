<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Customer;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class CustomerController extends Controller
{
    private const SORTS = [
        'latest' => ['id', 'desc'],
        'name' => ['name', 'asc'],
        'orders' => ['orders_count', 'desc'],
        'business' => ['business', 'desc'],
        'balance' => ['balance', 'desc'],
        'last_order' => ['last_order_at', 'desc'],
    ];

    public function index(Request $request)
    {
        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'latest';
        $dir = in_array($request->get('dir'), ['asc', 'desc'], true) ? $request->get('dir') : self::SORTS[$sort][1];

        $filtered = $this->customerQuery($request);

        $summary = DB::query()->fromSub($this->customerQuery($request), 's')
            ->selectRaw('COUNT(*) as customers')
            ->selectRaw('SUM(balance > 0) as due_customers')
            ->selectRaw('COALESCE(SUM(CASE WHEN balance > 0 THEN balance ELSE 0 END), 0) as total_due')
            ->selectRaw('COALESCE(SUM(business), 0) as total_business')
            ->first();

        $customers = $filtered
            ->orderBy(self::SORTS[$sort][0], $dir)
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('customer.index', [
            'customers' => $customers,
            'summary' => $summary,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    /**
     * Active customers with their order totals and balance, plus the list
     * filters. Balance uses the same formula as the customer orders page:
     * order totals - order discounts - payments - payment discounts.
     */
    private function customerQuery(Request $request)
    {
        $orders = fn($expr) => Order::selectRaw($expr)->whereColumn('orders.customer_id', 'customers.id');
        $payments = fn($expr) => OrderItem::selectRaw($expr)->whereColumn('order_items.customer_id', 'customers.id');

        $base = Customer::query()
            ->where('customers.status', 1)
            ->select('customers.*')
            ->selectSub($orders('COUNT(*)'), 'orders_count')
            ->selectSub($orders('COALESCE(SUM(total_amount), 0) - COALESCE(SUM(discount), 0)'), 'business')
            ->selectSub($payments('COALESCE(SUM(amount), 0) + COALESCE(SUM(discount), 0)'), 'paid')
            ->selectSub($orders('MAX(created_at)'), 'last_order_at')
            ->selectSub(
                $orders("SUM(status <> 'Delivered')"),
                'open_orders'
            );

        $query = Customer::query()
            ->fromSub($base, 'customers')
            ->select('customers.*')
            ->selectRaw('(business - paid) as balance');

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
                $query->whereRaw('business - paid > 0');
                break;
            case 'advance':
                $query->whereRaw('business - paid < 0');
                break;
            case 'clear':
                $query->where('orders_count', '>', 0)->whereRaw('business - paid = 0');
                break;
            case 'no_orders':
                $query->where('orders_count', 0);
                break;
        }

        switch ($request->get('activity')) {
            case '30':
            case '90':
            case '365':
                $query->where('last_order_at', '>=', now()->subDays((int) $request->get('activity')));
                break;
            case 'inactive':
                $query->where(fn($q) => $q->whereNull('last_order_at')->orWhere('last_order_at', '<', now()->subDays(90)));
                break;
        }

        return $query;
    }

    public function create()
    {

        return view('customer.create');
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|min:3',
            'phone' => 'required|numeric|min:10|unique:customers',
        ]);

        if ($validator->passes()) {
            $model = new Customer();
            $model->name = $request->name;
            $model->email = $request->email;
            $model->phone = $request->phone;
            $model->company = $request->company;
            $model->address = $request->address;
            $model->status = 1;
            $model->save();

            return redirect()->route('customer.index')->with('success', 'Customer added successfully.');
        } else {
            return Redirect::back()->withErrors($validator);
        }
    }

    public function edit($id, Request $request)
    {

        $customer = Customer::find($id);
        if (empty($customer)) {
            return redirect()->route('customer.index');
        }

        return view('customer.edit', compact('customer'));
    }

    public function update($id, Request $request)
    {

        $model = Customer::find($id);
        if (empty($model)) {
            return redirect()->back()->with('error', 'Customer not found.');
        }

        $validator = Validator::make($request->all(), [
            // 'email'=>'required|email|unique:users,email,'.$id.',id',
            'name' => 'required|min:3',
            'phone' => 'required|numeric|min:10|unique:customers,phone,' . $id . ',id',
        ]);

        if ($validator->passes()) {

            $model->name = $request->name;
            $model->phone = $request->phone;
            $model->email = $request->email;
            $model->company = $request->company;
            $model->address = $request->address;

            $model->save();

            return redirect()->route('customer.index')->with('success', 'Customer updated successfully.');
        } else {
            return Redirect::back()->withErrors($validator);
        }
    }

    public function destroy($id, Request $request)
    {
        $model = Customer::find($id);

        if (empty($model)) {
            $request->session()->flash('error', 'Customer not found.');
            return response()->json([
                'status' => true,
                'message' => 'Customer not found.'
            ]);
        }

        $model->status = 0;
        $model->save();
        // $model->delete();

        $request->session()->flash('success', 'Customer deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Customer deleted successfully.'
        ]);
    }

    public function orders($id, Request $request)
    {
        $customer = Customer::findOrFail($id);

        // account summary: always over all of this customer's orders
        $totalAmount = (float) Order::where('customer_id', $id)->sum('total_amount');
        $totalDiscount = (float) Order::where('customer_id', $id)->sum('discount');
        $customerTotalPayment = (float) OrderItem::where('customer_id', $id)->sum('amount');
        $customerTotalDiscount = (float) OrderItem::where('customer_id', $id)->sum('discount');

        // orders list with filters
        $filtered = fn() => Order::where('customer_id', $id)
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $kw = '%' . trim($request->get('keyword')) . '%';
                $q->where(fn($w) => $w->where('order_no', 'like', $kw)
                    ->orWhere('particular', 'like', $kw)
                    ->orWhere('order_book_no', 'like', $kw)
                    ->orWhereHas('products', fn($p) => $p->where('particular', 'like', $kw)));
            })
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->get('status')))
            ->when($request->filled('from_date'), fn($q) => $q->whereDate('created_at', '>=', $this->filterDate($request->get('from_date'))))
            ->when($request->filled('to_date'), fn($q) => $q->whereDate('created_at', '<=', $this->filterDate($request->get('to_date'))));

        $orders = $filtered()->with('products')
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(50)->withQueryString();

        $filteredTotals = $filtered()
            ->selectRaw('COUNT(*) as orders_count, COALESCE(SUM(qty), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total_amount')
            ->first();

        $statusCounts = Order::where('customer_id', $id)
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('customer.orders', [
            'customer' => $customer,
            'customerId' => $customer->id,
            'orders' => $orders,
            'filteredTotals' => $filteredTotals,
            'statusCounts' => $statusCounts,
            'totalAmount' => $totalAmount,
            'totalDiscount' => $totalDiscount,
            'customerTotalPayment' => $customerTotalPayment,
            'customerTotalDiscount' => $customerTotalDiscount,
            'customerPayment' => OrderItem::where('customer_id', $id)->orderByDesc('created_at')->orderByDesc('id')->get(),
        ]);
    }

    private function filterDate($value): string
    {
        try {
            return \Carbon\Carbon::parse($value)->toDateString();
        } catch (\Throwable $e) {
            return now()->toDateString();
        }
    }

    public function orderCreate($id)
    {
        $customer = Customer::findOrFail($id);

        return view('customer.order-create', [
            'customer' => $customer,
            'customerId' => $customer->id,
            'account' => $this->accountSummary($customer->id),
        ]);
    }

    /** Customer account totals (same formula as the customer orders page). */
    private function accountSummary($customerId): array
    {
        $orders = (float) Order::where('customer_id', $customerId)->sum('total_amount');
        $orderDiscount = (float) Order::where('customer_id', $customerId)->sum('discount');
        $paid = (float) OrderItem::where('customer_id', $customerId)->sum('amount');
        $payDiscount = (float) OrderItem::where('customer_id', $customerId)->sum('discount');

        return [
            'orders_count' => Order::where('customer_id', $customerId)->count(),
            'orders' => $orders,
            'discount' => $orderDiscount + $payDiscount,
            'paid' => $paid,
            'balance' => $orders - $orderDiscount - $paid - $payDiscount,
        ];
    }

    public function orderStore(Request $request)
    {
        $request->merge(['items' => Order::cleanItems($request->input('items'))]);

        $validator = Validator::make($request->all(), [
            'order_no' => 'required|unique:orders',
            'customer_id' => 'required|exists:customers,id',
            'status' => 'required|in:' . implode(',', array_keys(statusList())),
            'delivery_at' => 'nullable|date',
        ] + Order::itemRules(), Order::itemMessages() + ['order_no.unique' => 'This order no. is already used.', 'delivery_at.date' => 'Enter a valid delivery date.']);

        if ($validator->passes()) {
            $model = new Order();
            $model->order_no = $request->order_no;
            $model->customer_id = $request->customer_id;
            $model->fillFromItems($request->items);
            // $model->discount = $request->discount;
            $model->status = $request->status;
            $model->delivery_at = $request->delivery_at;
            $model->created_by = Auth::user()->id;
            $model->save();
            $model->syncProducts($request->items);

            return redirect()->route('customer.order', $request->customer_id)->with('success', 'Order has been created successfully.');
        } else {
            return Redirect::back()->withErrors($validator)->withInput();
        }
    }

    public function orderEdit($customerId, $orderId)
    {
        $customer = Customer::findOrFail($customerId);
        $order = Order::where('id', $orderId)->where('customer_id', $customer->id)->first();

        if (empty($order)) {
            return redirect()->route('customer.order', $customer->id)->with('error', 'Order not found.');
        }

        return view('customer.order-edit', [
            'customer' => $customer,
            'customerId' => $customer->id,
            'order' => $order,
            'items' => $order->formItems(),
            'account' => $this->accountSummary($customer->id),
        ]);
    }

    public function orderUpdate($id, Request $request)
    {

        $model = Order::find($id);
        if (empty($model)) {
            return redirect()->route('orders.index')->with('error', 'Order not found.');
        }

        $request->merge(['items' => Order::cleanItems($request->input('items'))]);

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:' . implode(',', array_keys(statusList())),
            'delivery_at' => 'nullable|date',
        ] + Order::itemRules(), Order::itemMessages() + ['delivery_at.date' => 'Enter a valid delivery date.']);

        if ($validator->passes()) {

            $model->fillFromItems($request->items);
            // $model->discount = $request->discount;
            $model->status = $request->status;
            $model->delivery_at = $request->delivery_at;
            $model->updated_by = Auth::user()->id;
            $model->save();
            $model->syncProducts($request->items);

            return redirect()->route('customer.order', $model->customer_id)->with('success', 'Order updated successfully.');
        } else {
            return Redirect::back()->withErrors($validator)->withInput();
        }
    }

    public function orderPayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'amount' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:Cash,Online',
            'in_account' => 'required_if:payment_method,Online|nullable|exists:users,id',
        ], [
            'in_account.required_if' => 'Select the account the online payment came into.',
        ]);

        $validator->after(function ($v) use ($request) {
            if ((float) $request->amount <= 0 && (float) $request->discount <= 0) {
                $v->errors()->add('amount', 'Enter an amount or a discount.');
            }
        });

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $model = new OrderItem();
        $model->customer_id = $request->customer_id;
        $model->amount = (float) $request->amount;
        $model->payment_method = $request->payment_method;
        $model->discount = (float) $request->discount;
        if ($request->payment_method == 'Online') {
            $model->in_account = $request->in_account;
        }
        $model->updated_by = Auth::user()->id;
        $model->save();

        return redirect()->back()->with('success', 'Payment saved successfully.');
    }

    public function orderDelete($id, Request $request)
    {
        $model = Order::find($id);

        if (empty($model)) {
            $request->session()->flash('error', 'Order not found.');
            return response()->json([
                'status' => true,
                'message' => 'Order not found.'
            ]);
        }

        $model->products()->delete();
        $model->delete();

        $request->session()->flash('success', 'Order deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Order deleted successfully.'
        ]);
    }

    public function orderItemDelete($id, Request $request)
    {
        $model = OrderItem::find($id);

        if (empty($model)) {
            $request->session()->flash('error', 'Order Payment not found.');
            return response()->json([
                'status' => true,
                'message' => 'Order Payment not found.'
            ]);
        }

        $model->delete();

        $request->session()->flash('success', 'Order Payment deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Order Payment deleted successfully.'
        ]);
    }
}
