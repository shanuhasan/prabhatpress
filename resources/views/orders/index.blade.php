@extends('layouts.app')
@section('title', 'Orders')
@section('orders', 'active')
@section('content')
    @php
        $status = Request::get('status');
        $paymentDue = Request::get('pending-amount') == '2';
        $allCount = $statusCounts->sum();
        $filtersOn = Request::filled('search') || Request::filled('from_date') || Request::filled('to_date') || Request::filled('type') || Request::filled('delivery');
        $tab = fn($params) => request()->fullUrlWithQuery(array_merge(['status' => null, 'pending-amount' => null, 'page' => null], $params));
        $today = today();
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ number_format($summary->orders_count) }}
                    {{ Str::plural('order', $summary->orders_count) }}{{ $filtersOn || $status || $paymentDue ? ' · filtered' : '' }}</span>
                <h1>Orders</h1>
                <p>Every order: walk-in and customer accounts.</p>
            </div>
            <div class="pp-page-actions">
                <a href="{{ route('sale.index') }}" class="btn btn-default">
                    <i class="fas fa-cash-register mr-1"></i> Current Sale
                </a>
                <a href="{{ route('orders.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> New Order
                </a>
            </div>
        </div>

        @include('message')

        <!-- Filters -->
        <div class="card">
            <form action="" method="get">
                @if ($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                @if ($paymentDue)
                    <input type="hidden" name="pending-amount" value="2">
                @endif
                <div class="card-body pb-2">
                    <div class="row">
                        <div class="col-xl-4 col-md-12">
                            <div class="mb-3">
                                <label for="search">Search</label>
                                <input type="text" name="search" id="search" class="form-control"
                                    placeholder="Order no., name, phone, company or item"
                                    value="{{ Request::get('search') }}">
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-3 col-6">
                            <div class="mb-3">
                                <label for="from_date">From date</label>
                                <input type="text" name="from_date" id="from_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="From"
                                    value="{{ Request::get('from_date') }}">
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-3 col-6">
                            <div class="mb-3">
                                <label for="to_date">To date</label>
                                <input type="text" name="to_date" id="to_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="To"
                                    value="{{ Request::get('to_date') }}">
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-3 col-6">
                            <div class="mb-3">
                                <label for="delivery">Delivery</label>
                                <select name="delivery" id="delivery" class="form-control">
                                    @foreach (['' => 'Any', 'overdue' => 'Overdue', 'soon' => 'Due in 2 days', 'none' => 'No delivery date'] as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ (string) Request::get('delivery') === (string) $key ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-3 col-6">
                            <div class="mb-3">
                                <label for="type">Order type</label>
                                <select name="type" id="type" class="form-control">
                                    @foreach (['' => 'All orders', 'walkin' => 'Walk-in', 'customer' => 'Customer account'] as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ (string) Request::get('type') === (string) $key ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                        <a href="{{ route('orders.index') }}" class="btn btn-default">Reset</a>
                        <div class="ml-auto d-flex align-items-center" style="gap:.5rem">
                            <label for="sort" class="mb-0 text-muted small">Sort</label>
                            <select name="sort" id="sort" class="form-control form-control-sm" style="width:auto"
                                onchange="this.form.submit()">
                                @foreach (['latest' => 'Newest first', 'oldest' => 'Oldest first', 'delivery' => 'Delivery date', 'amount' => 'Highest amount'] as $key => $label)
                                    <option value="{{ $key }}" {{ $sort === $key ? 'selected' : '' }}>{{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-primary">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Orders</span>
                        <span class="pp-stat-icon"><i class="fas fa-receipt"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->orders_count) }}</div>
                    <span class="pp-stat-link">{{ $filtersOn || $status || $paymentDue ? 'Matching the filters' : 'All orders' }}</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-info">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Order value</span>
                        <span class="pp-stat-icon"><i class="fas fa-rupee-sign"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($summary->total_amount - $summary->discount) }}</div>
                    <span class="pp-stat-link">After {{ money($summary->discount) }} discount</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-success">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Received</span>
                        <span class="pp-stat-icon"><i class="fas fa-arrow-down"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($summary->paid) }}</div>
                    <span class="pp-stat-link">Advance &amp; payments on walk-in orders</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ $tab(['pending-amount' => '2']) }}" class="pp-stat pp-tone-danger">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Balance due</span>
                        <span class="pp-stat-icon"><i class="fas fa-hand-holding-usd"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($summary->balance_due) }}</div>
                    <span class="pp-stat-link">Walk-in orders &middot; {{ $paymentDueCount }} delivered unpaid <i
                            class="fas fa-arrow-right"></i></span>
                </a>
            </div>
        </div>

        <!-- List -->
        <div class="card">
            <div class="card-header">
                <div class="btn-group btn-group-sm flex-wrap pp-tabs">
                    <a href="{{ $tab([]) }}" class="btn {{ !$status && !$paymentDue ? 'btn-primary' : 'btn-default' }}">All
                        <span class="ml-1 opacity-75">{{ $allCount }}</span></a>
                    @foreach (statusList() as $key => $label)
                        <a href="{{ $tab(['status' => $key]) }}"
                            class="btn {{ $status === $key && !$paymentDue ? 'btn-primary' : 'btn-default' }}">{{ $label }}
                            <span class="ml-1 opacity-75">{{ $statusCounts[$key] ?? 0 }}</span></a>
                    @endforeach
                    <a href="{{ $tab(['pending-amount' => '2']) }}"
                        class="btn {{ $paymentDue ? 'btn-danger' : 'btn-default' }}"
                        title="Delivered but not fully paid"><i class="fas fa-exclamation-circle mr-1"></i>Payment due
                        <span class="ml-1 opacity-75">{{ $paymentDueCount }}</span></a>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Order no.</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th class="text-right">Amount</th>
                            <th class="text-right">Balance</th>
                            <th>Date</th>
                            <th>Delivery</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $isCustomer = !empty($order->customer_id);
                                $editUrl = $isCustomer
                                    ? route('customer.orders.edit', ['customerId' => $order->customer_id, 'orderId' => $order->id])
                                    : route('orders.edit', $order->id);
                                $name = $isCustomer ? optional($order->customer)->name ?? 'NA' : $order->customer_name;
                                $phone = $isCustomer ? optional($order->customer)->phone : $order->phone;
                                $company = $isCustomer ? optional($order->customer)->company : $order->compony;
                                $lines = $order->products->pluck('particular')->filter()->values();
                                if ($lines->isEmpty() && $order->particular) {
                                    $lines = collect([$order->particular]);
                                }
                                $payable = (float) $order->total_amount - (float) $order->discount;
                                $balance = $payable - (float) $order->paid;

                                $deliveryNote = null;
                                if ($order->delivery_at && in_array($order->status, ['Pending', 'Printing'])) {
                                    $d = \Carbon\Carbon::parse($order->delivery_at)->startOfDay();
                                    $diff = $today->diffInDays($d, false);
                                    if ($diff < 0) {
                                        $deliveryNote = ['text-danger', abs($diff) . ' ' . Str::plural('day', abs($diff)) . ' late'];
                                    } elseif ($diff == 0) {
                                        $deliveryNote = ['text-danger', 'Today'];
                                    } elseif ($diff <= 2) {
                                        $deliveryNote = ['text-warning', $diff == 1 ? 'Tomorrow' : 'In 2 days'];
                                    }
                                }
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $orders->firstItem() + $loop->index }}</td>
                                <td>
                                    <a href="{{ $editUrl }}" class="font-weight-bold">{{ $order->order_no }}</a>
                                    @if ($order->order_book_no)
                                        <div class="small text-muted">Book {{ $order->order_book_no }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($isCustomer)
                                        <a href="{{ route('customer.order', $order->customer_id) }}"
                                            class="font-weight-bold text-reset">{{ $name }}</a>
                                        <span class="badge badge-light ml-1" title="Customer account">A/c</span>
                                    @else
                                        <span class="font-weight-bold">{{ $name ?: '—' }}</span>
                                    @endif
                                    @if ($phone || $company)
                                        <div class="small text-muted">
                                            @if ($phone)
                                                <a href="tel:{{ $phone }}" class="text-reset">{{ $phone }}</a>
                                            @endif
                                            {{ $phone && $company ? ' · ' : '' }}{{ $company }}
                                        </div>
                                    @endif
                                </td>
                                <td style="white-space:normal;min-width:160px">
                                    {{ $lines->first() ?: '—' }}
                                    @if ($lines->count() > 1)
                                        <span class="text-muted small text-nowrap" title="{{ $lines->implode(', ') }}">+{{ $lines->count() - 1 }}
                                            more</span>
                                    @endif
                                    <div class="small text-muted">Qty {{ number_format((float) $order->qty) }}</div>
                                </td>
                                <td class="text-right font-weight-bold">
                                    {{ money($order->total_amount) }}
                                    @if ((float) $order->discount > 0)
                                        <div class="small text-muted font-weight-normal">− {{ money($order->discount) }}
                                            disc.</div>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($isCustomer)
                                        <a href="{{ route('customer.order', $order->customer_id) }}" class="small text-muted"
                                            title="Paid through the customer's account">On account</a>
                                    @elseif ($balance > 0)
                                        <span class="font-weight-bold {{ $order->status === 'Delivered' ? 'pp-due' : 'text-danger' }}">
                                            {{ money($balance) }}</span>
                                        @if ((float) $order->paid > 0)
                                            <div class="small text-muted">{{ money($order->paid) }} paid</div>
                                        @endif
                                    @elseif ($balance < 0)
                                        <span class="text-info small font-weight-bold">{{ money(abs($balance)) }} extra</span>
                                    @else
                                        <span class="badge badge-success">Paid</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $order->created_at ? $order->created_at->format('d-m-Y') : '—' }}
                                    <div class="small text-muted">{{ getUserName($order->created_by) }}</div>
                                </td>
                                <td>
                                    @if ($order->delivery_at)
                                        {{ date('d-m-Y', strtotime($order->delivery_at)) }}
                                        @if ($deliveryNote)
                                            <div class="small font-weight-bold {{ $deliveryNote[0] }}">
                                                <i class="fas fa-clock mr-1"></i>{{ $deliveryNote[1] }}</div>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td><span class="badge px-2 py-1"
                                        style="{{ statusColor($order->status) }}">{{ $order->status }}</span></td>
                                <td class="text-right">
                                    <a href="{{ route('orders.print', $order->id) }}" class="btn btn-sm btn-default"
                                        title="Print slip"><i class="fas fa-print"></i></a>
                                    <a href="{{ $editUrl }}" class="btn btn-sm btn-default" title="Edit"><i
                                            class="fas fa-pen"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    @if ($filtersOn || $status || $paymentDue)
                                        No orders match these filters. <a href="{{ route('orders.index') }}">Show all</a>
                                    @else
                                        No orders yet. <a href="{{ route('orders.create') }}">Create the first order</a>.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="card-footer clearfix">
                    {{ $orders->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection
