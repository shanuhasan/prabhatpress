<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    private const SORTS = [
        'latest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'delivery' => ['delivery_at', 'asc'],
        'amount' => ['total_amount', 'desc'],
    ];

    public function index(Request $request)
    {
        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'latest';

        // counts for the status tabs (search / date / type filters applied, status not)
        $tabBase = $this->filteredOrders($request, false);
        $statusCounts = (clone $tabBase)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $paymentDueCount = (clone $tabBase)->where('status', 'Delivered')->where('is_pending_amount', 2)->count();

        $filtered = $this->filteredOrders($request);

        // summary over every matching order (not just this page)
        $paidSub = OrderItem::selectRaw('COALESCE(SUM(amount), 0)')->whereColumn('order_items.order_id', 'orders.id');
        $summary = DB::query()->fromSub(
            (clone $filtered)->select('orders.id', 'orders.customer_id', 'orders.total_amount', 'orders.discount')
                ->selectSub($paidSub, 'paid'),
            'o'
        )
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(discount), 0) as discount')
            ->selectRaw('COALESCE(SUM(paid), 0) as paid')
            ->selectRaw('COALESCE(SUM(CASE WHEN customer_id IS NULL AND total_amount - COALESCE(discount, 0) - paid > 0
                THEN total_amount - COALESCE(discount, 0) - paid ELSE 0 END), 0) as balance_due')
            ->first();

        [$col, $dir] = self::SORTS[$sort];
        $orders = $filtered
            ->with(['products', 'customer'])
            ->withSum('payments as paid', 'amount')
            ->when($sort === 'delivery', fn($q) => $q->orderByRaw('delivery_at IS NULL'))
            ->orderBy($col, $dir)
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'summary' => $summary,
            'statusCounts' => $statusCounts,
            'paymentDueCount' => $paymentDueCount,
            'sort' => $sort,
        ]);
    }

    /**
     * Orders matching the list filters. Statuses that still need work for
     * the delivery filters: Pending and Printing.
     */
    private function filteredOrders(Request $request, bool $withStatus = true)
    {
        $q = Order::query();

        if ($request->filled('search')) {
            $search = '%' . trim($request->get('search')) . '%';
            $q->where(function ($w) use ($search) {
                $w->where('particular', 'like', $search)
                    ->orWhere('customer_name', 'like', $search)
                    ->orWhere('phone', 'like', $search)
                    ->orWhere('order_no', 'like', $search)
                    ->orWhere('order_book_no', 'like', $search)
                    ->orWhereHas('products', fn($p) => $p->where('particular', 'like', $search))
                    ->orWhereHas('customer', fn($c) => $c->where('name', 'like', $search)
                        ->orWhere('company', 'like', $search)
                        ->orWhere('phone', 'like', $search));
            });
        }

        if ($withStatus) {
            if ($request->filled('status')) {
                $q->where('status', $request->get('status'));
            }
            if ($request->filled('pending-amount')) {
                $q->where('status', 'Delivered')->where('is_pending_amount', $request->get('pending-amount'));
            }
        }

        if ($request->filled('from_date')) {
            $q->whereDate('created_at', '>=', $this->filterDate($request->get('from_date')));
        }
        if ($request->filled('to_date')) {
            $q->whereDate('created_at', '<=', $this->filterDate($request->get('to_date')));
        }

        switch ($request->get('type')) {
            case 'walkin':
                $q->whereNull('customer_id');
                break;
            case 'customer':
                $q->whereNotNull('customer_id');
                break;
        }

        $open = ['Pending', 'Printing'];
        switch ($request->get('delivery')) {
            case 'overdue':
                $q->whereIn('status', $open)->whereDate('delivery_at', '<', today());
                break;
            case 'soon':
                $q->whereIn('status', $open)->whereDate('delivery_at', '>=', today())
                    ->whereDate('delivery_at', '<=', today()->addDays(2));
                break;
            case 'none':
                $q->whereNull('delivery_at');
                break;
        }

        return $q;
    }

    private function filterDate($value): string
    {
        try {
            return \Carbon\Carbon::parse($value)->toDateString();
        } catch (\Throwable $e) {
            return now()->toDateString();
        }
    }

    // public function pending(Request $request)
    // {
    //     $orders = Order::where('status','Pending')->orderBy('id', 'DESC'); 

    //     if(!empty($request->get('keyword')))
    //     {
    //         $orders = $orders->where('particular','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('customer_name','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('phone','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('order_no','like','%'.$request->get('keyword').'%');
    //     }

    //     $orders = $orders->paginate(20);

    //     $data['orders'] = $orders;
    //     return view('orders.pending',$data);
    // }

    // public function complete(Request $request)
    // {
    //     $orders = Order::where('status','Completed')->orderBy('id', 'DESC'); 

    //     if(!empty($request->get('keyword')))
    //     {
    //         $orders = $orders->where('particular','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('customer_name','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('phone','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('order_no','like','%'.$request->get('keyword').'%');
    //     }

    //     $orders = $orders->paginate(20);

    //     $data['orders'] = $orders;
    //     return view('orders.complete',$data);
    // }

    // public function delivered(Request $request)
    // {
    //     $orders = Order::where('status','Delivered')->orderBy('id', 'DESC'); 

    //     if(!empty($request->get('keyword')))
    //     {
    //         $orders = $orders->where('particular','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('customer_name','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('phone','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('order_no','like','%'.$request->get('keyword').'%');
    //     }

    //     $orders = $orders->paginate(20);

    //     $data['orders'] = $orders;
    //     return view('orders.delivered',$data);
    // }

    // public function pendingAmountOrder(Request $request)
    // {
    //     $orders = Order::where('status','Delivered')->where('is_pending_amount','2')->orderBy('id', 'DESC'); 

    //     if(!empty($request->get('keyword')))
    //     {
    //         $orders = $orders->where('particular','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('customer_name','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('phone','like','%'.$request->get('keyword').'%');
    //         $orders = $orders->orWhere('order_no','like','%'.$request->get('keyword').'%');
    //     }

    //     $orders = $orders->paginate(20);

    //     $data['orders'] = $orders;
    //     return view('orders.delivered',$data);
    // }

    public function create()
    {
        return view('orders.create');
    }

    /** Rules shared by create and update. */
    private function orderRules(Request $request, ?Order $order = null): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'status' => 'required|in:' . implode(',', array_keys(statusList())),
            'delivery_at' => 'nullable|date',
            'discount' => 'nullable|numeric|min:0',
            'advance_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:Cash,Online',
            'in_account' => 'nullable|required_if:payment_method,Online|exists:users,id',
        ] + Order::itemRules();
    }

    private function orderMessages(): array
    {
        return Order::itemMessages() + [
            'order_no.required' => 'Enter the order no.',
            'order_no.unique' => 'This order no. is already used.',
            'customer_name.required' => 'Enter the customer name.',
            'delivery_at.date' => 'Enter a valid delivery date.',
            'in_account.required_if' => 'Select the account the online payment came into.',
        ];
    }

    /** Discount can't be more than the order total. */
    private function checkDiscount($validator, Request $request): void
    {
        $validator->after(function ($v) use ($request) {
            $total = collect($request->input('items', []))->sum(fn($r) => (float) ($r['amount'] ?? 0));
            if ((float) $request->discount > $total) {
                $v->errors()->add('discount', 'Discount can\'t be more than the order total (' . money($total) . ').');
            }
        });
    }

    /** Save the advance / new payment posted with the order form. */
    private function savePayment(Order $order, Request $request): void
    {
        if ((float) $request->advance_amount <= 0) {
            return;
        }

        $payment = new OrderItem();
        $payment->order_id = $order->id;
        $payment->amount = (float) $request->advance_amount;
        $payment->payment_method = $request->payment_method;
        if ($request->payment_method == 'Online') {
            $payment->in_account = $request->in_account;
        }
        $payment->updated_by = Auth::user()->id;
        $payment->save();
    }

    public function store(Request $request)
    {
        $request->merge(['items' => Order::cleanItems($request->input('items'))]);

        $validator = Validator::make(
            $request->all(),
            ['order_no' => 'required|unique:orders'] + $this->orderRules($request),
            $this->orderMessages()
        );
        $this->checkDiscount($validator, $request);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $model = new Order();
        $model->order_no = $request->order_no;
        $model->customer_name = $request->customer_name;
        $model->phone = $request->phone;
        $model->address = $request->address;
        $model->fillFromItems($request->items);
        $model->status = $request->status;
        $model->discount = $request->discount;
        $model->delivery_at = $request->delivery_at;
        $model->created_by = Auth::user()->id;
        $model->save();

        $model->syncProducts($request->items);
        $this->savePayment($model, $request);
        $model->refreshPendingFlag();

        if ($request->input('after') === 'print') {
            return redirect()->route('orders.print', $model->id)->with('success', 'Order has been created successfully.');
        }

        return redirect()->route('orders.index')->with('success', 'Order has been created successfully.');
    }

    public function edit($id, Request $request)
    {
        $order = Order::find($id);
        if (empty($order)) {
            return redirect()->route('orders.index')->with('error', 'Order not found.');
        }

        $orderDetail = OrderItem::where('order_id', $order->id)
            ->orderBy('id', 'DESC')
            ->get();

        return view('orders.edit', [
            'order' => $order,
            'orderDetail' => $orderDetail,
            'items' => $order->formItems(),
            'paid' => (float) $orderDetail->sum('amount'),
        ]);
    }

    public function update($id, Request $request)
    {
        $model = Order::find($id);
        if (empty($model)) {
            return redirect()->route('orders.index')->with('error', 'Order not found.');
        }

        $request->merge(['items' => Order::cleanItems($request->input('items'))]);

        $validator = Validator::make($request->all(), $this->orderRules($request, $model), $this->orderMessages());
        $this->checkDiscount($validator, $request);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        $model->customer_name = $request->customer_name;
        $model->phone = $request->phone;
        $model->address = $request->address;
        $model->fillFromItems($request->items);
        $model->discount = $request->discount;
        $model->status = $request->status;
        $model->delivery_at = $request->delivery_at;
        $model->updated_by = Auth::user()->id;
        $model->save();

        $model->syncProducts($request->items);
        $this->savePayment($model, $request);
        $model->refreshPendingFlag();

        return redirect()->route('orders.edit', $id)->with('success', 'Order updated successfully.');
    }

    public function delete($id, Request $request)
    {
        $model = Order::find($id);
        $orderItem = OrderItem::where('order_id', $id)->get();


        if (empty($model)) {
            $request->session()->flash('error', 'Order not found.');
            return response()->json([
                'status' => true,
                'message' => 'Order not found.'
            ]);
        }

        if (!empty($orderItem)) {
            foreach ($orderItem as $item) {
                $detailModel = OrderItem::find($item->id);
                $detailModel->delete();
            }
        }

        $model->products()->delete();
        $model->delete();

        $request->session()->flash('success', 'Order deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Order deleted successfully.'
        ]);
    }

    public function deleteItem($id, Request $request)
    {
        $model = OrderItem::find($id);

        if (empty($model)) {
            $request->session()->flash('error', 'Order Item not found.');
            return response()->json([
                'status' => true,
                'message' => 'Order Item not found.'
            ]);
        }

        $orderId = $model->order_id;
        $model->delete();

        if ($orderId && ($order = Order::find($orderId))) {
            $order->refreshPendingFlag();
        }

        $request->session()->flash('success', 'Payment deleted successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Order Item deleted successfully.'
        ]);
    }

    public function print($id)
    {
        $order = Order::find($id);
        if (empty($order)) {
            return redirect()->route('orders.index');
        }

        $orderDetail = OrderItem::where('order_id', $order->id)->get();

        $advAmt = 0;
        if (!empty($orderDetail)) {
            foreach ($orderDetail as $k => $vl) {
                $advAmt += $vl->amount;
            }
        }

        $data['order'] = $order;
        $data['orderDetail'] = $orderDetail;
        $data['advAmt'] = $advAmt;
        $data['items'] = $order->formItems();

        return view('orders.print', $data);
    }
}
