@extends('layouts.app')
@section('title', 'Sales')
@section('sales', 'active')
@section('content')
    @php
        $usingDates = Request::filled('from_date') || Request::filled('to_date');
        $selectedYear = Request::get('year', date('Y'));
        $method = Request::get('method');
        $filtersOn = $method || Request::filled('account') || Request::filled('keyword');
        $total = (float) $summary->total;
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ $periodLabel }}{{ $filtersOn ? ' · filtered' : '' }}</span>
                <h1>Sales</h1>
                <p>Counter sales: money received without an order.</p>
            </div>
            <div class="pp-page-actions">
                <a href="{{ route('orders.index') }}" class="btn btn-default">
                    <i class="fas fa-receipt mr-1"></i> Orders
                </a>
                <a href="{{ route('sale.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> Add Sale
                </a>
            </div>
        </div>

        @include('message')

        <!-- Filters -->
        <div class="card">
            <form action="" method="get">
                <div class="card-body pb-2">
                    <div class="row">
                        <div class="col-xl-3 col-md-6">
                            <div class="mb-3">
                                <label for="keyword">Search</label>
                                <input type="text" name="keyword" id="keyword" class="form-control"
                                    placeholder="What was sold" value="{{ Request::get('keyword') }}">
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
                        <div class="col-xl-2 col-md-4 col-6">
                            <div class="mb-3">
                                <label for="year">Year</label>
                                <select name="year" id="year" class="form-control" {{ $usingDates ? 'disabled' : '' }}>
                                    <option value="all" {{ $selectedYear === 'all' ? 'selected' : '' }}>All time</option>
                                    @foreach (array_reverse(years(), true) as $year)
                                        <option value="{{ $year }}"
                                            {{ (string) $selectedYear === (string) $year ? 'selected' : '' }}>{{ $year }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-8">
                            <div class="mb-3">
                                <label for="method">Payment</label>
                                <select name="method" id="method" class="form-control">
                                    <option value="">Cash &amp; online</option>
                                    @foreach (['Cash', 'Online'] as $m)
                                        <option value="{{ $m }}" {{ $method === $m ? 'selected' : '' }}>{{ $m }} only
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    @if (Request::filled('account'))
                        <input type="hidden" name="account" value="{{ Request::get('account') }}">
                    @endif
                    <div class="d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                        <a href="{{ route('sale.index') }}" class="btn btn-default">Reset</a>
                        <a href="{{ route('sale.index', ['from_date' => today()->toDateString(), 'to_date' => today()->toDateString()]) }}"
                            class="btn btn-link">Today</a>
                        <a href="{{ route('sale.index', ['from_date' => today()->startOfMonth()->toDateString(), 'to_date' => today()->toDateString()]) }}"
                            class="btn btn-link px-0">This month</a>
                        @if ($usingDates)
                            <small class="text-muted ml-2">Dates are set, so Year is ignored.</small>
                        @endif
                        @if (Request::filled('account'))
                            <span class="badge badge-info ml-2 p-2">Account: {{ getUserName(Request::get('account')) }}
                                <a href="{{ request()->fullUrlWithQuery(['account' => null, 'page' => null]) }}"
                                    class="text-white ml-1">&times;</a></span>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="pp-hero">
                    <div>
                        <span class="pp-eyebrow">Total sales</span>
                        <h3>{{ $periodLabel }}</h3>
                        <div class="pp-hero-value">{{ money($total) }}</div>
                    </div>
                    <div class="pp-hero-meta">
                        <div>Sales<strong>{{ number_format($summary->sales_count) }}</strong></div>
                        <div>Average<strong>{{ $summary->sales_count ? money(round($total / $summary->sales_count)) : money(0) }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-success-50);color:var(--pp-success)"><i
                                class="fas fa-wallet"></i></span>
                        <div>
                            <h3>Cash &amp; online</h3>
                            <small>Online split by account &middot; click to filter</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <a href="{{ request()->fullUrlWithQuery(['method' => 'Cash', 'account' => null, 'page' => null]) }}"
                            class="pp-row text-reset">
                            <span><i class="pp-dot" style="background:var(--pp-success)"></i> Cash</span>
                            <strong>{{ money($summary->cash) }}</strong>
                        </a>
                        @forelse ($byAccount as $acc)
                            <a href="{{ request()->fullUrlWithQuery(['method' => 'Online', 'account' => $acc->in_account, 'page' => null]) }}"
                                class="pp-row text-reset">
                                <span><i class="pp-dot" style="background:var(--pp-info)"></i> Online &middot;
                                    {{ getUserName($acc->in_account) }}</span>
                                <strong>{{ money($acc->amount) }}</strong>
                            </a>
                        @empty
                            <div class="pp-empty">No online sales in this period.</div>
                        @endforelse
                    </div>
                    <div class="pp-panel-foot">
                        <span>Online total</span>
                        <strong style="color:var(--pp-info)">{{ money($summary->online) }}</strong>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-12">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-warning-50);color:var(--pp-warning)"><i
                                class="fas fa-trophy"></i></span>
                        <div>
                            <h3>Top sellers</h3>
                            <small>By amount in this period</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        @forelse ($topParticulars as $p)
                            @php $share = $total > 0 ? $p->amount * 100 / $total : 0; @endphp
                            <a href="{{ request()->fullUrlWithQuery(['keyword' => $p->name, 'page' => null]) }}"
                                class="pp-row text-reset d-block">
                                <div class="d-flex justify-content-between">
                                    <span class="text-truncate" style="max-width:65%">{{ $p->name ?: '—' }}
                                        <small class="text-muted">&times;{{ $p->sales }}</small></span>
                                    <strong>{{ money($p->amount) }}</strong>
                                </div>
                                <div class="pp-share mt-1">
                                    <div class="pp-share-bar"><span style="width: {{ round($share, 1) }}%"></span></div>
                                </div>
                            </a>
                        @empty
                            <div class="pp-empty">No sales in this period.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- List -->
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
                <h3 class="card-title mb-0">Sales &middot; {{ $periodLabel }}</h3>
                <div class="btn-group btn-group-sm">
                    @foreach (['' => 'All', 'Cash' => 'Cash', 'Online' => 'Online'] as $key => $label)
                        <a href="{{ request()->fullUrlWithQuery(['method' => $key ?: null, 'account' => null, 'page' => null]) }}"
                            class="btn {{ (string) $method === (string) $key ? 'btn-primary' : 'btn-default' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Date</th>
                            <th>Particular</th>
                            <th class="text-right">Amount</th>
                            <th>Method</th>
                            <th>Account</th>
                            <th>Added by</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sales as $item)
                            <tr>
                                <td class="text-muted">{{ $sales->firstItem() + $loop->index }}</td>
                                <td>
                                    {{ $item->created_at ? $item->created_at->format('d-m-Y') : '—' }}
                                    <div class="small text-muted">
                                        {{ $item->created_at ? $item->created_at->format('h:i A') : '' }}</div>
                                </td>
                                <td class="font-weight-bold" style="white-space:normal">{{ $item->particular ?: '—' }}
                                </td>
                                <td class="text-right font-weight-bold">{{ money($item->amount) }}</td>
                                <td>
                                    <span class="badge {{ $item->payment_method === 'Online' ? 'badge-info' : 'badge-success' }}">
                                        {{ $item->payment_method ?: '—' }}</span>
                                </td>
                                <td>{{ $item->payment_method === 'Online' && $item->in_account ? getUserName($item->in_account) : '—' }}
                                </td>
                                <td class="text-muted">{{ $item->updated_by ? getUserName($item->updated_by) : '—' }}</td>
                                <td class="text-right">
                                    <a href="{{ route('sale.edit', $item->id) }}" class="btn btn-sm btn-default"
                                        title="Edit"><i class="fas fa-pen"></i></a>
                                    <button type="button" class="btn btn-sm btn-default text-danger" title="Delete"
                                        onclick="deleteSale({{ $item->id }})"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    No sales in this period. <a href="{{ route('sale.create') }}">Add a sale</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($sales->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th></th>
                                <th colspan="2">Total &middot; {{ number_format($summary->sales_count) }}
                                    {{ Str::plural('sale', $summary->sales_count) }}</th>
                                <th class="text-right">{{ money($total) }}</th>
                                <th colspan="4"></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if ($sales->hasPages())
                <div class="card-footer clearfix">
                    {{ $sales->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@section('script')
    <script>
        function deleteSale(id) {
            if (!confirm('Are you sure you want to delete this sale?')) return;
            $.ajax({
                url: "{{ route('sale.delete', 'ID') }}".replace('ID', id),
                type: 'delete',
                dataType: 'json',
                success: function(response) {
                    if (response['status']) window.location.reload();
                }
            });
        }
    </script>
@endsection
