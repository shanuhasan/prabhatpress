@extends('layouts.app')

@section('title', 'Report')
@section('report', 'active')
@section('content')
    @php
        $net = $totalReceived - $totalExpenses;
        $cashNet = $cashReceived - $cashExpenses;
        $onlineNet = $onlineReceived - $onlineExpenses;
        $usingDates = Request::filled('from_date') || Request::filled('to_date');
        $selectedYear = Request::get('year', date('Y'));
        $periodQuery = Request::only(['from_date', 'to_date', 'year']);
        $method = Request::get('method');
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ $periodLabel }}</span>
                <h1>Collection Report</h1>
                <p>Money received against expenses, split by cash and online account.</p>
            </div>
            <div class="pp-page-actions no-print">
                <a href="{{ route('report.items', $periodQuery) }}" class="btn btn-default">
                    <i class="fas fa-chart-bar mr-1"></i> Item Report
                </a>
                <button type="button" class="btn btn-default" onclick="window.print()">
                    <i class="fas fa-print mr-1"></i> Print
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="card no-print">
            <form action="" method="get">
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-3 col-md-4">
                            <div class="mb-3">
                                <label for="from_date">From date</label>
                                <input type="text" name="from_date" id="from_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="From date"
                                    value="{{ Request::get('from_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-4">
                            <div class="mb-3">
                                <label for="to_date">To date</label>
                                <input type="text" name="to_date" id="to_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="To date"
                                    value="{{ Request::get('to_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-4">
                            <div class="mb-3">
                                <label for="year">Year</label>
                                <select name="year" id="year" class="form-control" {{ $usingDates ? 'disabled' : '' }}
                                    title="{{ $usingDates ? 'Clear the dates to filter by year' : '' }}">
                                    <option value="all" {{ $selectedYear === 'all' ? 'selected' : '' }}>All time</option>
                                    @foreach (array_reverse(years(), true) as $year)
                                        <option value="{{ $year }}"
                                            {{ (string) $selectedYear === (string) $year ? 'selected' : '' }}>{{ $year }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                    <a href="{{ route('report.index') }}" class="btn btn-default">Reset</a>
                    @if ($usingDates)
                        <small class="text-muted ml-2">Dates are set, so Year is ignored. A single date shows that one
                            day.</small>
                    @endif
                </div>
            </form>
        </div>

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="pp-hero">
                    <div>
                        <span class="pp-eyebrow">Net collection</span>
                        <h3>Received minus expenses</h3>
                        <div class="pp-hero-value {{ $net < 0 ? 'is-negative' : '' }}">{{ money($net) }}</div>
                    </div>
                    <div class="pp-hero-meta">
                        <div>Cash in hand<strong>{{ money($cashNet) }}</strong></div>
                        <div>Online net<strong>{{ money($onlineNet) }}</strong></div>
                        <div>Payments<strong>{{ number_format($paymentsCount) }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-success-50);color:var(--pp-success)"><i
                                class="fas fa-arrow-down"></i></span>
                        <div>
                            <h3>Total received</h3>
                            <small>Cash and online, by account</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="pp-row">
                            <span><i class="pp-dot" style="background:var(--pp-success)"></i> Cash</span>
                            <strong>{{ money($cashReceived) }}</strong>
                        </div>
                        @forelse ($onlineReceivedByAccount as $item)
                            <div class="pp-row">
                                <span><i class="pp-dot" style="background:var(--pp-info)"></i> Online &middot;
                                    {{ getUserName($item['in_account']) ?: 'No account' }}</span>
                                <strong>{{ money($item['amount']) }}</strong>
                            </div>
                        @empty
                            <div class="pp-empty">No online payments in this period.</div>
                        @endforelse
                    </div>
                    <div class="pp-panel-foot">
                        <span>Total</span>
                        <strong style="color:var(--pp-success)">{{ money($totalReceived) }}</strong>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-12">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-danger-50);color:var(--pp-danger)"><i
                                class="fas fa-arrow-up"></i></span>
                        <div>
                            <h3>Total expenses</h3>
                            <small>Cash and online, by account</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="pp-row">
                            <span><i class="pp-dot" style="background:var(--pp-danger)"></i> Cash</span>
                            <strong>{{ money($cashExpenses) }}</strong>
                        </div>
                        @forelse ($onlineExpensesByAccount as $item)
                            <div class="pp-row">
                                <span><i class="pp-dot" style="background:#d97706"></i> Online &middot;
                                    {{ getUserName($item['from_account']) ?: 'No account' }}</span>
                                <strong>{{ money($item['amount']) }}</strong>
                            </div>
                        @empty
                            <div class="pp-empty">No online expenses in this period.</div>
                        @endforelse
                    </div>
                    <div class="pp-panel-foot">
                        <span>Total</span>
                        <strong style="color:var(--pp-danger)">{{ money($totalExpenses) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-success">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Cash collection</span>
                        <span class="pp-stat-icon"><i class="fas fa-money-bill-wave"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($cashNet) }}</div>
                    <span class="pp-stat-link">Cash received − cash expenses</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ route('report.onlinePayment', $periodQuery) }}" class="pp-stat pp-tone-info">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Online received</span>
                        <span class="pp-stat-icon"><i class="fas fa-mobile-alt"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($onlineReceived) }}</div>
                    <span class="pp-stat-link">View online payments <i class="fas fa-arrow-right"></i></span>
                </a>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-warning">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Online net</span>
                        <span class="pp-stat-icon"><i class="fas fa-exchange-alt"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($onlineNet) }}</div>
                    <span class="pp-stat-link">Online received − online expenses</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ route('expenses.index') }}" class="pp-stat pp-tone-danger">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Online expenses</span>
                        <span class="pp-stat-icon"><i class="fas fa-wallet"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($onlineExpenses) }}</div>
                    <span class="pp-stat-link">View expenses <i class="fas fa-arrow-right"></i></span>
                </a>
            </div>
        </div>

        <!-- Collection history -->
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
                <h3 class="card-title mb-0">Collection history &middot; {{ $periodLabel }}</h3>
                <div class="btn-group btn-group-sm no-print">
                    @foreach (['' => 'All', 'Cash' => 'Cash', 'Online' => 'Online'] as $key => $label)
                        <a href="{{ request()->fullUrlWithQuery(['method' => $key ?: null, 'page' => null]) }}"
                            class="btn {{ (string) $method === (string) $key ? 'btn-primary' : 'btn-default' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Name</th>
                            <th>Date</th>
                            <th class="text-right">Received</th>
                            <th>Method</th>
                            <th>Account</th>
                            <th>Received by</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $item)
                            @php
                                if (!empty($item->customer_id)) {
                                    $company = trim((string) getCustomerCompany($item->customer_id));
                                    $name = getCustomerName($item->customer_id) . ($company !== '' ? ' (' . $company . ')' : '');
                                } elseif (!empty($item->order_id)) {
                                    $name = getCustomerNameFromOrder($item->order_id);
                                } else {
                                    $name = $item->particular;
                                }
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $history->firstItem() + $loop->index }}</td>
                                <td class="font-weight-bold">{{ $name ?: '—' }}</td>
                                <td>{{ $item->created_at ? $item->created_at->format('d-m-Y') : '—' }}</td>
                                <td class="text-right font-weight-bold">{{ money($item->amount) }}</td>
                                <td>
                                    <span class="badge {{ $item->payment_method === 'Online' ? 'badge-info' : 'badge-success' }}">
                                        {{ $item->payment_method ?: '—' }}</span>
                                </td>
                                <td>{{ $item->in_account ? getUserName($item->in_account) : '—' }}</td>
                                <td class="text-muted">{{ getUserName($item->updated_by) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No payments received in this period.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($history->hasPages())
                <div class="card-footer clearfix no-print">
                    {{ $history->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection
