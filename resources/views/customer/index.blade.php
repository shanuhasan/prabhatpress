@extends('layouts.app')
@section('title', 'Customers')
@section('customers', 'active')
@section('content')
    @php
        $filtersOn = Request::filled('keyword') || Request::filled('balance') || Request::filled('activity');

        // Column header that toggles sorting, keeping the current filters.
        $sortLink = function ($key, $label) use ($sort, $dir) {
            $nextDir = $sort === $key ? ($dir === 'asc' ? 'desc' : 'asc') : ($key === 'name' ? 'asc' : 'desc');
            $url = request()->fullUrlWithQuery(['sort' => $key, 'dir' => $nextDir, 'page' => null]);
            $icon = $sort === $key ? ($dir === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort';
            return '<a href="' . e($url) . '" class="pp-sort ' . ($sort === $key ? 'is-active' : '') . '">' .
                e($label) . ' <i class="fas ' . $icon . '"></i></a>';
        };
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ number_format($summary->customers) }}
                    {{ Str::plural('customer', $summary->customers) }}{{ $filtersOn ? ' · filtered' : '' }}</span>
                <h1>Customers</h1>
                <p>Regular customers, their orders and what they still owe.</p>
            </div>
            <div class="pp-page-actions">
                <a href="{{ route('customer.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> New Customer
                </a>
            </div>
        </div>

        @include('message')

        <!-- Filters -->
        <div class="card">
            <form action="" method="get">
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="dir" value="{{ $dir }}">
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-5 col-md-12">
                            <div class="mb-3">
                                <label for="keyword">Search</label>
                                <input type="text" name="keyword" id="keyword" class="form-control"
                                    placeholder="Name, company, phone, email or address"
                                    value="{{ Request::get('keyword') }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <div class="mb-3">
                                <label for="balance">Balance</label>
                                <select name="balance" id="balance" class="form-control">
                                    @foreach (['' => 'All customers', 'due' => 'Has balance due', 'clear' => 'Fully paid', 'advance' => 'Paid extra (advance)', 'no_orders' => 'No orders yet'] as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ (string) Request::get('balance') === (string) $key ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <div class="mb-3">
                                <label for="activity">Last order</label>
                                <select name="activity" id="activity" class="form-control">
                                    @foreach (['' => 'Any time', '30' => 'In the last 30 days', '90' => 'In the last 90 days', '365' => 'In the last year', 'inactive' => 'No order in 90+ days'] as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ (string) Request::get('activity') === (string) $key ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                    <a href="{{ route('customer.index') }}" class="btn btn-default">Reset</a>
                </div>
            </form>
        </div>

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-primary">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Customers</span>
                        <span class="pp-stat-icon"><i class="fas fa-address-book"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->customers) }}</div>
                    <span class="pp-stat-link">{{ $filtersOn ? 'Matching the filters' : 'Active customers' }}</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-info">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Total business</span>
                        <span class="pp-stat-icon"><i class="fas fa-receipt"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($summary->total_business) }}</div>
                    <span class="pp-stat-link">Order totals after discount</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ request()->fullUrlWithQuery(['balance' => 'due', 'sort' => 'balance', 'dir' => 'desc', 'page' => null]) }}"
                    class="pp-stat pp-tone-warning">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Customers with dues</span>
                        <span class="pp-stat-icon"><i class="fas fa-user-clock"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->due_customers) }}</div>
                    <span class="pp-stat-link">Show them <i class="fas fa-arrow-right"></i></span>
                </a>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-danger">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Total due</span>
                        <span class="pp-stat-icon"><i class="fas fa-hand-holding-usd"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($summary->total_due) }}</div>
                    <span class="pp-stat-link">Still to be collected</span>
                </div>
            </div>
        </div>

        <!-- List -->
        <div class="card">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>{!! $sortLink('name', 'Customer') !!}</th>
                            <th>Phone</th>
                            <th class="text-right">{!! $sortLink('orders', 'Orders') !!}</th>
                            <th class="text-right">{!! $sortLink('business', 'Business') !!}</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">{!! $sortLink('balance', 'Balance') !!}</th>
                            <th>{!! $sortLink('last_order', 'Last order') !!}</th>
                            <th class="text-right" width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $customer)
                            @php $balance = (float) $customer->balance; @endphp
                            <tr>
                                <td class="text-muted">{{ $customers->firstItem() + $loop->index }}</td>
                                <td>
                                    <a href="{{ route('customer.order', $customer->id) }}"
                                        class="font-weight-bold text-reset">{{ $customer->name }}</a>
                                    @if ($customer->company)
                                        <div class="small text-muted">{{ $customer->company }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($customer->phone)
                                        <a href="tel:{{ $customer->phone }}" class="text-reset">{{ $customer->phone }}</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    {{ number_format($customer->orders_count) }}
                                    @if ($customer->open_orders > 0)
                                        <span class="badge badge-warning ml-1"
                                            title="Orders not delivered yet">{{ $customer->open_orders }} open</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ money($customer->business) }}</td>
                                <td class="text-right text-muted">{{ money($customer->paid) }}</td>
                                <td class="text-right font-weight-bold">
                                    @if ($customer->orders_count == 0 && $balance == 0)
                                        <span class="text-muted">—</span>
                                    @elseif ($balance > 0)
                                        <span class="text-danger">{{ money($balance) }}</span>
                                    @elseif ($balance < 0)
                                        <span class="text-info" title="Paid more than the order total">{{ money(abs($balance)) }}
                                            adv.</span>
                                    @else
                                        <span class="badge badge-success">Paid</span>
                                    @endif
                                </td>
                                <td class="text-muted">
                                    {{ $customer->last_order_at ? \Carbon\Carbon::parse($customer->last_order_at)->format('d-m-Y') : '—' }}
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('customer.order', $customer->id) }}" class="btn btn-sm btn-default"
                                        title="Orders">
                                        <i class="fas fa-receipt"></i>
                                    </a>
                                    <a href="{{ route('customer.edit', $customer->id) }}" class="btn btn-sm btn-default"
                                        title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-default text-danger" title="Delete"
                                        onclick="deleteCustomer({{ $customer->id }})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    {{ $filtersOn ? 'No customers match these filters.' : 'No customers yet.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($customers->hasPages())
                <div class="card-footer clearfix">
                    {{ $customers->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@section('script')
    <script>
        function deleteCustomer(id) {
            var url = "{{ route('customer.delete', 'ID') }}".replace('ID', id);

            if (confirm('Are you sure you want to delete this customer?')) {
                $.ajax({
                    url: url,
                    type: 'delete',
                    data: {},
                    dataType: 'json',
                    success: function(response) {
                        if (response['status']) {
                            window.location.reload();
                        }
                    }
                });
            }
        }
    </script>
@endsection
