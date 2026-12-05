@extends('layouts.app')
@section('title', 'Customer Orders')
@section('customers', 'active')
@section('content')
    @php
        $allDiscount = $totalDiscount + $customerTotalDiscount;
        $balance = $totalAmount - $totalDiscount - $customerTotalPayment - $customerTotalDiscount;
        $ordersCount = $statusCounts->sum();
        $openCount = $ordersCount - ($statusCounts['Delivered'] ?? 0);
        $filtersOn = Request::filled('keyword') || Request::filled('status') || Request::filled('from_date') || Request::filled('to_date');
        $initials = collect(preg_split('/\s+/', trim($customer->name)))->filter()->take(2)
            ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    @endphp

    <div class="container-fluid">
        <!-- Customer header -->
        <div class="pp-page-head">
            <div class="d-flex align-items-center" style="gap:1rem">
                <span class="pp-avatar" style="width:56px;height:56px;font-size:1.15rem">{{ $initials }}</span>
                <div>
                    <span class="pp-eyebrow">Customer{{ $customer->status ? '' : ' · deleted' }}</span>
                    <h1>{{ $customer->name }}</h1>
                    <p class="mb-0">
                        @if ($customer->company)
                            <i class="fas fa-building mr-1"></i>{{ $customer->company }}
                            <span class="mx-2 text-muted">&middot;</span>
                        @endif
                        @if ($customer->phone)
                            <a href="tel:{{ $customer->phone }}" class="text-reset"><i
                                    class="fas fa-phone-alt mr-1"></i>{{ $customer->phone }}</a>
                        @endif
                        @if ($customer->email)
                            <span class="mx-2 text-muted">&middot;</span><i
                                class="fas fa-envelope mr-1"></i>{{ $customer->email }}
                        @endif
                        @if ($customer->address)
                            <span class="mx-2 text-muted">&middot;</span><i
                                class="fas fa-map-marker-alt mr-1"></i>{{ $customer->address }}
                        @endif
                    </p>
                </div>
            </div>
            <div class="pp-page-actions">
                <a href="{{ route('customer.index') }}" class="btn btn-default">
                    <i class="fas fa-arrow-left mr-1"></i> Customers
                </a>
                <a href="{{ route('customer.edit', $customer->id) }}" class="btn btn-default">
                    <i class="fas fa-pen mr-1"></i> Edit
                </a>
                <a href="{{ route('customer.orders.create', $customer->id) }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> New Order
                </a>
            </div>
        </div>

        @include('message')

        <!-- Account summary -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-primary">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Total orders</span>
                        <span class="pp-stat-icon"><i class="fas fa-receipt"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($totalAmount) }}</div>
                    <span class="pp-stat-link">{{ number_format($ordersCount) }}
                        {{ Str::plural('order', $ordersCount) }}{{ $openCount > 0 ? ' · ' . $openCount . ' not delivered' : '' }}</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-warning">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Discount</span>
                        <span class="pp-stat-icon"><i class="fas fa-percent"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($allDiscount) }}</div>
                    <span class="pp-stat-link">On orders and payments</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-success">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Received</span>
                        <span class="pp-stat-icon"><i class="fas fa-arrow-down"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($customerTotalPayment) }}</div>
                    <span class="pp-stat-link">{{ $customerPayment->count() }}
                        {{ Str::plural('payment', $customerPayment->count()) }}</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat {{ $balance > 0 ? 'pp-tone-danger' : 'pp-tone-success' }}">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">{{ $balance < 0 ? 'Advance (paid extra)' : 'Remaining balance' }}</span>
                        <span class="pp-stat-icon"><i class="fas fa-hand-holding-usd"></i></span>
                    </div>
                    <div class="pp-stat-value" style="{{ $balance > 0 ? 'color:var(--pp-danger)' : '' }}">
                        {{ money(abs($balance)) }}</div>
                    <span class="pp-stat-link">
                        @if ($balance > 0)
                            <a href="#receive-payment" class="text-reset">Receive payment <i
                                    class="fas fa-arrow-down"></i></a>
                        @elseif ($balance < 0)
                            Will be adjusted in the next order
                        @else
                            All paid up
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <!-- Orders -->
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
                <h3 class="card-title mb-0">Orders</h3>
                <div class="btn-group btn-group-sm flex-wrap">
                    <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}"
                        class="btn {{ Request::filled('status') ? 'btn-default' : 'btn-primary' }}">All
                        <span class="ml-1 opacity-75">{{ $ordersCount }}</span></a>
                    @foreach (statusList() as $key => $label)
                        <a href="{{ request()->fullUrlWithQuery(['status' => $key, 'page' => null]) }}"
                            class="btn {{ Request::get('status') === $key ? 'btn-primary' : 'btn-default' }}">{{ $label }}
                            <span class="ml-1 opacity-75">{{ $statusCounts[$key] ?? 0 }}</span></a>
                    @endforeach
                </div>
            </div>
            <form action="" method="get" class="border-bottom">
                @if (Request::filled('status'))
                    <input type="hidden" name="status" value="{{ Request::get('status') }}">
                @endif
                <div class="card-body pb-0">
                    <div class="row">
                        <div class="col-lg-5 col-md-12">
                            <div class="mb-3">
                                <input type="text" name="keyword" class="form-control"
                                    placeholder="Search order no., book no. or item"
                                    value="{{ Request::get('keyword') }}">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-6">
                            <div class="mb-3">
                                <input type="text" name="from_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="From date"
                                    value="{{ Request::get('from_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-6">
                            <div class="mb-3">
                                <input type="text" name="to_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="To date"
                                    value="{{ Request::get('to_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-4">
                            <div class="mb-3 d-flex" style="gap:.5rem">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-search mr-1"></i>
                                    Search</button>
                                <a href="{{ route('customer.order', $customer->id) }}" class="btn btn-default">Reset</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Order no.</th>
                            <th>Date</th>
                            <th>Delivery</th>
                            <th>Items</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Amount</th>
                            <th>Status</th>
                            <th>Order by</th>
                            <th class="text-right" width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $editUrl = route('customer.orders.edit', ['customerId' => $customer->id, 'orderId' => $order->id]);
                                $lines = $order->products->pluck('particular')->filter()->values();
                                if ($lines->isEmpty() && $order->particular) {
                                    $lines = collect([$order->particular]);
                                }
                                $dueSoon = false;
                                if ($order->delivery_at && $order->status === 'Pending') {
                                    $dueSoon = (int) numberOfDays(date('Y-m-d'), date('Y-m-d', strtotime($order->delivery_at))) <= 2;
                                }
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $orders->firstItem() + $loop->index }}</td>
                                <td><a href="{{ $editUrl }}" class="font-weight-bold">{{ $order->order_no }}</a></td>
                                <td>{{ $order->created_at ? $order->created_at->format('d-m-Y') : '—' }}</td>
                                <td class="{{ $dueSoon ? 'blink-text' : '' }}">
                                    {{ $order->delivery_at ? date('d-m-Y', strtotime($order->delivery_at)) : '—' }}
                                </td>
                                <td style="white-space:normal;min-width:200px">
                                    {{ $lines->first() ?: '—' }}
                                    @if ($lines->count() > 1)
                                        <span class="text-muted small" title="{{ $lines->implode(', ') }}">+{{ $lines->count() - 1 }}
                                            more</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format((float) $order->qty) }}</td>
                                <td class="text-right font-weight-bold">
                                    {{ money($order->total_amount) }}
                                    @if ((float) $order->discount > 0)
                                        <div class="small text-muted">− {{ money($order->discount) }} disc.</div>
                                    @endif
                                </td>
                                <td><span class="badge px-2 py-1"
                                        style="{{ statusColor($order->status) }}">{{ $order->status }}</span></td>
                                <td class="text-muted">{{ getUserName($order->created_by) }}</td>
                                <td class="text-right">
                                    <a href="{{ route('orders.print', $order->id) }}" class="btn btn-sm btn-default"
                                        title="Print">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <a href="{{ $editUrl }}" class="btn btn-sm btn-default" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-default text-danger" title="Delete"
                                        onclick="deleteOrder({{ $order->id }})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    @if ($filtersOn)
                                        No orders match these filters.
                                    @else
                                        No orders yet. <a href="{{ route('customer.orders.create', $customer->id) }}">Create
                                            the first order</a>.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($orders->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th></th>
                                <th colspan="4">
                                    {{ $filtersOn ? 'Total (filtered)' : 'Total' }} &middot;
                                    {{ number_format($filteredTotals->orders_count) }}
                                    {{ Str::plural('order', $filteredTotals->orders_count) }}
                                </th>
                                <th class="text-right">{{ number_format((float) $filteredTotals->total_qty) }}</th>
                                <th class="text-right">{{ money($filteredTotals->total_amount) }}</th>
                                <th colspan="3"></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="card-footer clearfix">
                    {{ $orders->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>

        <!-- Payments -->
        <div class="row" id="receive-payment">
            <div class="col-lg-5">
                <form action="{{ route('customer.orders.payment') }}" method="post">
                    @csrf
                    <input type="hidden" value="{{ $customer->id }}" name="customer_id" id="customer_id">
                    <div class="pp-panel">
                        <div class="pp-panel-head">
                            <span class="pp-stat-icon"
                                style="background:var(--pp-success-50);color:var(--pp-success)"><i
                                    class="fas fa-rupee-sign"></i></span>
                            <div>
                                <h3>Receive payment</h3>
                                <small>Payment or discount against this customer's account</small>
                            </div>
                        </div>
                        <div class="pp-panel-body">
                            <div class="pp-row">
                                <span>Total orders</span><strong>{{ money($totalAmount) }}</strong>
                            </div>
                            <div class="pp-row">
                                <span>Discount</span><strong>− {{ money($allDiscount) }}</strong>
                            </div>
                            <div class="pp-row">
                                <span>Received</span><strong>− {{ money($customerTotalPayment) }}</strong>
                            </div>

                            <div class="row mt-3">
                                <div class="col-sm-6">
                                    <div class="mb-3">
                                        <label for="amount">Amount</label>
                                        <input type="text" name="amount" id="amount" value="{{ old('amount') }}"
                                            class="form-control only-number @error('amount') is-invalid @enderror"
                                            placeholder="{{ $balance > 0 ? 'e.g. ' . $balance : 'Amount' }}">
                                        @error('amount')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="mb-3">
                                        <label for="discount">Discount</label>
                                        <input type="text" name="discount" id="discount" value="{{ old('discount') }}"
                                            class="form-control only-number @error('discount') is-invalid @enderror"
                                            placeholder="Discount">
                                        @error('discount')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="mb-3">
                                        <label for="payment_method">Payment method <span
                                                class="text-danger">*</span></label>
                                        <select name="payment_method" id="payment_method"
                                            class="form-control @error('payment_method') is-invalid @enderror">
                                            @foreach (['Cash', 'Online'] as $m)
                                                <option value="{{ $m }}"
                                                    {{ old('payment_method') === $m ? 'selected' : '' }}>{{ $m }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('payment_method')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-sm-6 inAccount">
                                    <div class="mb-3">
                                        <label for="in_account">Account <span class="text-danger">*</span></label>
                                        <select name="in_account" id="in_account"
                                            class="form-control @error('in_account') is-invalid @enderror">
                                            @foreach (getUsers() as $user)
                                                <option value="{{ $user->id }}"
                                                    {{ (string) old('in_account') === (string) $user->id ? 'selected' : '' }}>
                                                    {{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('in_account')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            @if ($balance > 0)
                                <button type="button" class="btn btn-sm btn-default mb-2" id="pay-full"
                                    data-amount="{{ $balance }}">Fill full balance ({{ money($balance) }})</button>
                            @endif
                        </div>
                        <div class="pp-panel-foot">
                            <span>{{ $balance < 0 ? 'Advance' : 'Balance' }}
                                <strong style="color:{{ $balance > 0 ? 'var(--pp-danger)' : 'var(--pp-success)' }}"
                                    class="ml-1">{{ money(abs($balance)) }}</strong></span>
                            <button type="submit" class="btn btn-success"><i class="fas fa-check mr-1"></i> Save
                                payment</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0">Payment history</h3>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover text-nowrap pp-report-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th class="text-right">Received</th>
                                    <th class="text-right">Discount</th>
                                    <th>Method</th>
                                    <th>Account</th>
                                    <th>Received by</th>
                                    <th width="50"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($customerPayment as $item)
                                    <tr>
                                        <td>{{ $item->created_at ? $item->created_at->format('d-m-Y') : '—' }}</td>
                                        <td class="text-right font-weight-bold">
                                            {{ (float) $item->amount > 0 ? money($item->amount) : '—' }}</td>
                                        <td class="text-right">
                                            {{ (float) $item->discount > 0 ? money($item->discount) : '—' }}</td>
                                        <td>
                                            <span class="badge {{ $item->payment_method === 'Online' ? 'badge-info' : 'badge-success' }}">
                                                {{ $item->payment_method ?: '—' }}</span>
                                        </td>
                                        <td>{{ $item->in_account ? getUserName($item->in_account) : '—' }}</td>
                                        <td class="text-muted">{{ getUserName($item->updated_by) }}</td>
                                        <td class="text-right">
                                            <button type="button" class="btn btn-sm btn-default text-danger"
                                                title="Delete payment" onclick="deleteOrderItem({{ $item->id }})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">No payments yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($customerPayment->isNotEmpty())
                                <tfoot>
                                    <tr>
                                        <th>Total</th>
                                        <th class="text-right">{{ money($customerTotalPayment) }}</th>
                                        <th class="text-right">{{ money($customerTotalDiscount) }}</th>
                                        <th colspan="4"></th>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $('#payment_method').on('change', function() {
            $('.inAccount').toggle($(this).val() === 'Online');
        }).trigger('change');

        $('#pay-full').on('click', function() {
            $('#amount').val($(this).data('amount')).focus();
        });

        @if ($errors->any())
            document.getElementById('receive-payment').scrollIntoView();
        @endif

        function reloadAfter(url, message) {
            if (!confirm(message)) return;
            $.ajax({
                url: url,
                type: 'delete',
                dataType: 'json',
                success: function(response) {
                    if (response['status']) {
                        window.location.reload();
                    }
                }
            });
        }

        function deleteOrder(id) {
            reloadAfter("{{ route('customer.orders.delete', 'ID') }}".replace('ID', id),
                'Are you sure you want to delete this order?');
        }

        function deleteOrderItem(id) {
            reloadAfter("{{ route('customer.orders.item.delete', 'ID') }}".replace('ID', id),
                'Are you sure you want to delete this payment?');
        }
    </script>
@endsection
