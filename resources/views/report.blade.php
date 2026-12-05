@extends('layouts.app')

@section('title', 'Report')
@section('report', 'active')
@section('content')
    @php
        $net = $now->received - $now->expenses;
        $cashNet = $now->cash_in - $now->cash_out;
        $onlineNet = $now->online_in - $now->online_out;
        $usingDates = Request::filled('from_date') || Request::filled('to_date');
        $selectedYear = Request::get('year', date('Y'));
        $periodQuery = Request::only(['from_date', 'to_date', 'year']);
        $method = Request::get('method');
        $source = Request::get('source');
        $historyFiltered = $method || $source || Request::filled('keyword');

        // change vs the previous period, as a coloured badge
        $change = function ($current, $before, $lowerIsBetter = false) {
            if ($before === null) {
                return '';
            }
            if ($before <= 0) {
                return $current > 0 ? '<span class="pp-chg is-new">new</span>' : '';
            }
            $pct = (($current - $before) * 100) / $before;
            if (abs($pct) < 0.5) {
                return '<span class="pp-chg">same</span>';
            }
            $good = $lowerIsBetter ? $pct < 0 : $pct > 0;
            return '<span class="pp-chg ' . ($good ? 'is-up' : 'is-down') . '"><i class="fas fa-arrow-' .
                ($pct > 0 ? 'up' : 'down') . '"></i> ' . number_format(abs($pct), abs($pct) < 10 ? 1 : 0) . '%</span>';
        };

        $quick = [
            'Today' => [today(), today()],
            'Yesterday' => [today()->subDay(), today()->subDay()],
            'This month' => [today()->startOfMonth(), today()],
            'Last month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        ];

        $sourceTotal = max(1, $now->received);
        $sourceRows = [
            'orders' => [$now->from_orders, 'var(--pp-primary)', 'fa-receipt'],
            'accounts' => [$now->from_accounts, 'var(--pp-warning)', 'fa-user-tie'],
            'sales' => [$now->from_sales, 'var(--pp-success)', 'fa-cash-register'],
        ];
        $typeTotal = max(1, $now->expenses);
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
                <a href="{{ route('report.export', request()->query()) }}" class="btn btn-default">
                    <i class="fas fa-file-csv mr-1"></i> Download CSV
                </a>
                <button type="button" class="btn btn-default" onclick="window.print()">
                    <i class="fas fa-print mr-1"></i> Print
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="card no-print">
            <form action="" method="get">
                <div class="card-body pb-2">
                    <div class="row">
                        <div class="col-lg-3 col-md-4 col-6">
                            <div class="mb-3">
                                <label for="from_date">From date</label>
                                <input type="text" name="from_date" id="from_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="From date"
                                    value="{{ Request::get('from_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-4 col-6">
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
                    <div class="d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                        <a href="{{ route('report.index') }}" class="btn btn-default">Reset</a>
                        @foreach ($quick as $label => [$qFrom, $qTo])
                            <a href="{{ route('report.index', ['from_date' => $qFrom->toDateString(), 'to_date' => $qTo->toDateString()]) }}"
                                class="btn btn-link px-1">{{ $label }}</a>
                        @endforeach
                        <a href="{{ route('report.index', ['year' => date('Y')]) }}" class="btn btn-link px-1">This year</a>
                        @if ($usingDates)
                            <small class="text-muted ml-2">Dates are set, so Year is ignored. A single date shows that
                                one day.</small>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        @if ($prevLabel)
            <div class="pp-note mb-3">
                <span><i class="fas fa-exchange-alt mr-1"></i> Compared with <strong>{{ $prevLabel }}</strong>:
                    received {{ money($prev->received) }}, expenses {{ money($prev->expenses) }}, net
                    {{ money($prev->received - $prev->expenses) }}</span>
            </div>
        @endif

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
                        <div>Payments<strong>{{ number_format($now->payments) }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-success-50);color:var(--pp-success)"><i
                                class="fas fa-arrow-down"></i></span>
                        <div>
                            <h3>Total received {!! $change($now->received, $prev->received ?? null) !!}</h3>
                            <small>Cash and online, by account</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <a href="{{ request()->fullUrlWithQuery(['method' => 'Cash', 'source' => null, 'page' => null]) }}#history"
                            class="pp-row text-reset">
                            <span><i class="pp-dot" style="background:var(--pp-success)"></i> Cash</span>
                            <strong>{{ money($now->cash_in) }}</strong>
                        </a>
                        @forelse ($receivedByAccount as $item)
                            <a href="{{ route('report.onlinePayment', $periodQuery + ['account' => $item->in_account ?: 0]) }}"
                                class="pp-row text-reset">
                                <span><i class="pp-dot" style="background:var(--pp-info)"></i> Online &middot;
                                    {{ $item->in_account ? getUserName($item->in_account) : 'No account' }}</span>
                                <strong>{{ money($item->amount) }}</strong>
                            </a>
                        @empty
                            <div class="pp-empty">No online payments in this period.</div>
                        @endforelse
                    </div>
                    <div class="pp-panel-foot">
                        <span>Total</span>
                        <strong style="color:var(--pp-success)">{{ money($now->received) }}</strong>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-12">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-danger-50);color:var(--pp-danger)"><i
                                class="fas fa-arrow-up"></i></span>
                        <div>
                            <h3>Total expenses {!! $change($now->expenses, $prev->expenses ?? null, true) !!}</h3>
                            <small>Cash and online, by account</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <a href="{{ route('expenses.index', $periodQuery + ['method' => 'Cash']) }}" class="pp-row text-reset">
                            <span><i class="pp-dot" style="background:var(--pp-danger)"></i> Cash</span>
                            <strong>{{ money($now->cash_out) }}</strong>
                        </a>
                        @forelse ($expensesByAccount as $item)
                            <a href="{{ route('expenses.index', $periodQuery + ['method' => 'Online', 'account' => $item->from_account]) }}"
                                class="pp-row text-reset">
                                <span><i class="pp-dot" style="background:#d97706"></i> Online &middot;
                                    {{ $item->from_account ? getUserName($item->from_account) : 'No account' }}</span>
                                <strong>{{ money($item->amount) }}</strong>
                            </a>
                        @empty
                            <div class="pp-empty">No online expenses in this period.</div>
                        @endforelse
                    </div>
                    <div class="pp-panel-foot">
                        <span>Total</span>
                        <strong style="color:var(--pp-danger)">{{ money($now->expenses) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Where money came from / went -->
        <div class="row">
            <div class="col-lg-6">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-primary-50);color:var(--pp-primary)"><i
                                class="fas fa-stream"></i></span>
                        <div>
                            <h3>Where the money came from</h3>
                            <small>Click to see those payments</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        @foreach ($sourceRows as $key => [$amount, $color, $icon])
                            @php $share = $amount * 100 / $sourceTotal; @endphp
                            <a href="{{ request()->fullUrlWithQuery(['source' => $key, 'method' => null, 'page' => null]) }}#history"
                                class="pp-row text-reset d-block">
                                <div class="d-flex justify-content-between">
                                    <span><i class="fas {{ $icon }} mr-1" style="color:{{ $color }}"></i> {{ $sources[$key] }}</span>
                                    <strong>{{ money($amount) }}</strong>
                                </div>
                                <div class="pp-share mt-1">
                                    <div class="pp-share-bar"><span style="width: {{ round($share, 1) }}%; background: {{ $color }}"></span></div>
                                    <small>{{ number_format($share, 1) }}%</small>
                                </div>
                            </a>
                        @endforeach
                        @if ($now->discounts > 0)
                            <div class="small text-muted mt-2"><i class="fas fa-percent mr-1"></i> Discounts given on
                                customer payments: {{ money($now->discounts) }} (not counted as received)</div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-danger-50);color:var(--pp-danger)"><i
                                class="fas fa-tags"></i></span>
                        <div>
                            <h3>Where the money went</h3>
                            <small>Expenses by type</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        @forelse ($expensesByType as $t)
                            @php $share = $t->amount * 100 / $typeTotal; @endphp
                            <a href="{{ route('expenses.index', $periodQuery + ['type' => $t->type_name]) }}" class="pp-row text-reset d-block">
                                <div class="d-flex justify-content-between">
                                    <span>{{ $t->type_name }}</span>
                                    <strong>{{ money($t->amount) }}</strong>
                                </div>
                                <div class="pp-share mt-1">
                                    <div class="pp-share-bar"><span style="width: {{ round($share, 1) }}%; background: var(--pp-danger)"></span></div>
                                    <small>{{ number_format($share, 1) }}%</small>
                                </div>
                            </a>
                        @empty
                            <div class="pp-empty">No expenses in this period.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Breakdown -->
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
                <h3 class="card-title mb-0">{{ $breakdown->byMonth ? 'Month by month' : 'Day by day' }} &middot;
                    {{ $periodLabel }}</h3>
                <small class="text-muted">{{ $breakdown->byMonth ? 'Click a month to open it day by day.' : 'Click a day to open just that day.' }}
                    Days with nothing in or out are left out.</small>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th>{{ $breakdown->byMonth ? 'Month' : 'Date' }}</th>
                            <th class="text-right">Cash in</th>
                            <th class="text-right">Online in</th>
                            <th class="text-right">Received</th>
                            <th class="text-right">Expenses</th>
                            <th class="text-right">Net</th>
                            <th style="min-width:160px" class="no-print"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($breakdown->rows as $r)
                            @php $rowNet = $r->in - $r->out; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('report.index', ['from_date' => $r->from->toDateString(), 'to_date' => $r->to->toDateString()]) }}"
                                        class="font-weight-bold text-reset">{{ $r->label }}</a>
                                    @if ($r->sub)
                                        <div class="small text-muted">{{ $r->sub }}</div>
                                    @endif
                                </td>
                                <td class="text-right">{{ $r->cash_in ? money($r->cash_in) : '—' }}</td>
                                <td class="text-right">{{ $r->online_in ? money($r->online_in) : '—' }}</td>
                                <td class="text-right font-weight-bold" style="color:var(--pp-success)">{{ money($r->in) }}</td>
                                <td class="text-right text-danger">{{ $r->out ? money($r->out) : '—' }}</td>
                                <td class="text-right font-weight-bold {{ $rowNet < 0 ? 'text-danger' : '' }}">{{ money($rowNet) }}</td>
                                <td class="no-print">
                                    <div class="pp-mini-bars" title="Received {{ money($r->in) }} · Expenses {{ money($r->out) }}">
                                        <span class="is-in" style="width: {{ round($r->in * 100 / $breakdown->max, 1) }}%"></span>
                                        <span class="is-out" style="width: {{ round($r->out * 100 / $breakdown->max, 1) }}%"></span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Nothing received or spent in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($breakdown->rows->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th class="text-right">{{ money($now->cash_in) }}</th>
                                <th class="text-right">{{ money($now->online_in) }}</th>
                                <th class="text-right">{{ money($now->received) }}</th>
                                <th class="text-right">{{ money($now->expenses) }}</th>
                                <th class="text-right {{ $net < 0 ? 'text-danger' : '' }}">{{ money($net) }}</th>
                                <th class="no-print"></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- Collection history -->
        <div class="card" id="history">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
                <h3 class="card-title mb-0">Collection history &middot; {{ $periodLabel }}
                    <small class="text-muted ml-1">{{ number_format($history->total()) }}
                        {{ Str::plural('payment', $history->total()) }}{{ $historyFiltered ? ' · filtered' : '' }}</small>
                </h3>
                <form action="#history" method="get" class="d-flex flex-wrap align-items-center pp-inline-filters no-print" style="gap:.5rem">
                    @foreach ($periodQuery as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <input type="text" name="keyword" value="{{ Request::get('keyword') }}" class="form-control"
                        placeholder="Name or order no.">
                    <select name="source" class="form-control" onchange="this.form.submit()">
                        <option value="">From anywhere</option>
                        @foreach ($sources as $key => $label)
                            <option value="{{ $key }}" {{ $source === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="method" class="form-control" onchange="this.form.submit()">
                        <option value="">Cash &amp; online</option>
                        @foreach (['Cash', 'Online'] as $m)
                            <option value="{{ $m }}" {{ $method === $m ? 'selected' : '' }}>{{ $m }} only</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-default"><i class="fas fa-search"></i></button>
                    @if ($historyFiltered)
                        <a href="{{ route('report.index', $periodQuery) }}#history" class="btn btn-link px-1">Clear</a>
                    @endif
                </form>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Date</th>
                            <th>From</th>
                            <th class="text-right">Received</th>
                            <th>Method</th>
                            <th>Account</th>
                            <th>Received by</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $item)
                            @php
                                if ($item->source === 'accounts') {
                                    $link = route('customer.order', $item->customer_id);
                                } elseif ($item->source === 'orders' && $item->order_id) {
                                    $link = $item->order_customer_id
                                        ? route('customer.orders.edit', ['customerId' => $item->order_customer_id, 'orderId' => $item->order_id])
                                        : route('orders.edit', $item->order_id);
                                } elseif ($item->source === 'sales') {
                                    $link = route('sale.edit', $item->id);
                                } else {
                                    $link = null;
                                }
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $history->firstItem() + $loop->index }}</td>
                                <td>
                                    {{ $item->created_at ? $item->created_at->format('d-m-Y') : '—' }}
                                    <div class="small text-muted">{{ $item->created_at ? $item->created_at->format('h:i A') : '' }}</div>
                                </td>
                                <td style="white-space:normal">
                                    @if ($link)
                                        <a href="{{ $link }}" class="font-weight-bold text-reset">{{ $item->display_name ?: '—' }}</a>
                                    @else
                                        <span class="font-weight-bold">{{ $item->display_name ?: '—' }}</span>
                                    @endif
                                    <div class="small text-muted">
                                        {{ $sources[$item->source] ?? '' }}{{ $item->order_no ? ' · #' . $item->order_no : '' }}
                                    </div>
                                </td>
                                <td class="text-right font-weight-bold">
                                    {{ money($item->amount) }}
                                    @if ((float) $item->discount > 0)
                                        <div class="small text-muted font-weight-normal">+ {{ money($item->discount) }} disc.</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $item->payment_method === 'Online' ? 'badge-info' : 'badge-success' }}">
                                        {{ $item->payment_method ?: '—' }}</span>
                                </td>
                                <td>{{ $item->payment_method === 'Online' && $item->in_account ? getUserName($item->in_account) : '—' }}</td>
                                <td class="text-muted">{{ $item->updated_by ? getUserName($item->updated_by) : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    {{ $historyFiltered ? 'No payments match these filters.' : 'No payments received in this period.' }}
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
