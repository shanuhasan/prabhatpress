@extends('layouts.app')
@section('title', 'Online Payments')
@section('report', 'active')
@section('content')
    @php
        $usingDates = Request::filled('from_date') || Request::filled('to_date');
        $selectedYear = Request::get('year', date('Y'));
        $periodQuery = Request::only(['from_date', 'to_date', 'year']);
        $source = Request::get('source');
        $historyFiltered = $source || Request::filled('keyword');
        $accountName = $account === null ? null : ($selected->name ?? ($account ? getUserName($account) : 'No account'));
        $net = $totals->in - $totals->out;
        $grandIn = max(1, $accounts->sum('in'));

        $change = function ($current, $before) {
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
            return '<span class="pp-chg ' . ($pct > 0 ? 'is-up' : 'is-down') . '"><i class="fas fa-arrow-' .
                ($pct > 0 ? 'up' : 'down') . '"></i> ' . number_format(abs($pct), abs($pct) < 10 ? 1 : 0) . '%</span>';
        };

        $quick = [
            'Today' => [today(), today()],
            'Yesterday' => [today()->subDay(), today()->subDay()],
            'This month' => [today()->startOfMonth(), today()],
            'Last month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        ];
        $keepAccount = $account !== null ? ['account' => $account] : [];
        $palette = ['var(--pp-primary)', 'var(--pp-info)', 'var(--pp-success)', '#d97706', '#db2777', '#7c3aed'];
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ $periodLabel }}{{ $accountName ? ' · ' . $accountName : '' }}</span>
                <h1>Online Payments</h1>
                <p>Money received into each online account, and online expenses paid from it.</p>
            </div>
            <div class="pp-page-actions no-print">
                <a href="{{ route('report.index', $periodQuery) }}" class="btn btn-default">
                    <i class="fas fa-arrow-left mr-1"></i> Collection Report
                </a>
                <a href="{{ route('report.onlinePayment.export', request()->query()) }}" class="btn btn-default">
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
                        <div class="col-lg-3 col-md-6 col-6">
                            <div class="mb-3">
                                <label for="from_date">From date</label>
                                <input type="text" name="from_date" id="from_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="From date"
                                    value="{{ Request::get('from_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-6">
                            <div class="mb-3">
                                <label for="to_date">To date</label>
                                <input type="text" name="to_date" id="to_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="To date"
                                    value="{{ Request::get('to_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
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
                        <div class="col-lg-3 col-md-6">
                            <div class="mb-3">
                                <label for="account">Account</label>
                                <select name="account" id="account" class="form-control">
                                    <option value="">All accounts</option>
                                    @foreach ($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ $account === $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }}</option>
                                    @endforeach
                                    @if ($account !== null && !$selected)
                                        <option value="{{ $account }}" selected>{{ $accountName }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                        <a href="{{ route('report.onlinePayment') }}" class="btn btn-default">Reset</a>
                        @foreach ($quick as $label => [$qFrom, $qTo])
                            <a href="{{ route('report.onlinePayment', ['from_date' => $qFrom->toDateString(), 'to_date' => $qTo->toDateString()] + $keepAccount) }}"
                                class="btn btn-link px-1">{{ $label }}</a>
                        @endforeach
                        <a href="{{ route('report.onlinePayment', ['year' => date('Y')] + $keepAccount) }}" class="btn btn-link px-1">This year</a>
                        @if ($usingDates)
                            <small class="text-muted ml-2">Dates are set, so Year is ignored.</small>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        @if ($prevLabel)
            <div class="pp-note mb-3">
                <span><i class="fas fa-exchange-alt mr-1"></i> Compared with <strong>{{ $prevLabel }}</strong>: received
                    <strong>{{ money($totals->prev_in) }}</strong> online{{ $accountName ? ' into ' . $accountName : '' }}</span>
            </div>
        @endif

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="pp-hero">
                    <div>
                        <span class="pp-eyebrow">{{ $accountName ?: 'All online accounts' }}</span>
                        <h3>Received online {!! $change($totals->in, $totals->prev_in) !!}</h3>
                        <div class="pp-hero-value">{{ money($totals->in) }}</div>
                    </div>
                    <div class="pp-hero-meta">
                        <div>Payments<strong>{{ number_format($totals->payments) }}</strong></div>
                        <div>Paid out<strong>{{ money($totals->out) }}</strong></div>
                        <div>Net<strong>{{ money($net) }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8 col-md-6">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-info-50);color:var(--pp-info)"><i
                                class="fas fa-university"></i></span>
                        <div>
                            <h3>By account</h3>
                            <small>In = payments received · Out = online expenses paid from the account</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        @forelse ($accounts as $acc)
                            @php
                                $share = $acc->in * 100 / $grandIn;
                                $color = $acc->id ? $palette[$loop->index % count($palette)] : 'var(--pp-muted, #94a3b8)';
                                $isOn = $account === $acc->id;
                            @endphp
                            <a href="{{ $isOn ? request()->fullUrlWithQuery(['account' => null, 'page' => null]) : request()->fullUrlWithQuery(['account' => $acc->id, 'page' => null]) }}"
                                class="pp-row text-reset d-block {{ $account !== null && !$isOn ? 'pp-row-muted' : '' }}"
                                title="{{ $isOn ? 'Show all accounts' : 'Show only ' . $acc->name }}">
                                <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:.25rem 1rem">
                                    <span>
                                        <i class="pp-dot" style="background:{{ $color }}"></i>
                                        <strong>{{ $acc->name }}</strong>
                                        @if ($isOn)
                                            <i class="fas fa-check-circle ml-1" style="color:var(--pp-primary)"></i>
                                        @endif
                                        {!! $change($acc->in, $acc->prev_in) !!}
                                        <div class="small text-muted">
                                            {{ number_format($acc->payments) }} {{ Str::plural('payment', $acc->payments) }}
                                            @if ($acc->last_at)
                                                · last {{ $acc->last_at->format('d M, h:i A') }}
                                            @endif
                                        </div>
                                    </span>
                                    <span class="text-right">
                                        <strong style="color:var(--pp-success)">{{ money($acc->in) }}</strong>
                                        @if ($acc->out > 0)
                                            <div class="small text-danger">− {{ money($acc->out) }} paid out</div>
                                            <div class="small text-muted">Net {{ money($acc->in - $acc->out) }}</div>
                                        @endif
                                    </span>
                                </div>
                                <div class="pp-share mt-1">
                                    <div class="pp-share-bar"><span style="width: {{ round($share, 1) }}%; background: {{ $color }}"></span></div>
                                    <small>{{ number_format($share, 1) }}%</small>
                                </div>
                            </a>
                        @empty
                            <div class="pp-empty">No online money in or out in this period.</div>
                        @endforelse
                    </div>
                    @if ($accounts->contains('id', 0))
                        <div class="pp-panel-foot">
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> "No account" means it was
                                saved as Online without choosing whose account it went to.</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Breakdown -->
        @if ($breakdown->rows->isNotEmpty())
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
                    <h3 class="card-title mb-0">{{ $breakdown->byMonth ? 'Month by month' : 'Day by day' }} &middot;
                        {{ $accountName ?: 'all accounts' }}</h3>
                    <small class="text-muted">Click a {{ $breakdown->byMonth ? 'month' : 'day' }} to open it.</small>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap pp-report-table">
                        <thead>
                            <tr>
                                <th>{{ $breakdown->byMonth ? 'Month' : 'Date' }}</th>
                                <th class="text-right">Received</th>
                                <th class="text-right">Paid out</th>
                                <th class="text-right">Net</th>
                                <th style="min-width:160px" class="no-print"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($breakdown->rows as $r)
                                <tr>
                                    <td>
                                        <a href="{{ route('report.onlinePayment', ['from_date' => $r->from->toDateString(), 'to_date' => $r->to->toDateString()] + $keepAccount) }}"
                                            class="font-weight-bold text-reset">{{ $r->label }}</a>
                                        @if ($r->sub)
                                            <div class="small text-muted">{{ $r->sub }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold" style="color:var(--pp-success)">{{ $r->in ? money($r->in) : '—' }}</td>
                                    <td class="text-right text-danger">{{ $r->out ? money($r->out) : '—' }}</td>
                                    <td class="text-right font-weight-bold {{ $r->in - $r->out < 0 ? 'text-danger' : '' }}">{{ money($r->in - $r->out) }}</td>
                                    <td class="no-print">
                                        <div class="pp-mini-bars">
                                            <span class="is-in" style="width: {{ round($r->in * 100 / $breakdown->max, 1) }}%"></span>
                                            <span class="is-out" style="width: {{ round($r->out * 100 / $breakdown->max, 1) }}%"></span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th class="text-right">{{ money($totals->in) }}</th>
                                <th class="text-right">{{ money($totals->out) }}</th>
                                <th class="text-right {{ $net < 0 ? 'text-danger' : '' }}">{{ money($net) }}</th>
                                <th class="no-print"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif

        <!-- Payments -->
        <div class="card" id="history">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
                <h3 class="card-title mb-0">Online payments
                    <small class="text-muted ml-1">{{ number_format($history->total()) }}
                        {{ Str::plural('payment', $history->total()) }}{{ $historyFiltered ? ' · filtered' : '' }}</small>
                </h3>
                <form action="#history" method="get" class="d-flex flex-wrap align-items-center pp-inline-filters no-print" style="gap:.5rem">
                    @foreach ($periodQuery + $keepAccount as $k => $v)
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
                    <button type="submit" class="btn btn-default"><i class="fas fa-search"></i></button>
                    @if ($historyFiltered)
                        <a href="{{ route('report.onlinePayment', $periodQuery + $keepAccount) }}#history" class="btn btn-link px-1">Clear</a>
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
                            <th class="text-right">Amount</th>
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
                                    @if ($item->in_account)
                                        <a href="{{ request()->fullUrlWithQuery(['account' => $item->in_account, 'page' => null]) }}" class="text-reset">
                                            {{ getUserName($item->in_account) }}</a>
                                    @else
                                        <span class="badge badge-warning">No account</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $item->updated_by ? getUserName($item->updated_by) : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    {{ $historyFiltered ? 'No payments match these filters.' : 'No online payments in this period.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($history->isNotEmpty() && !$historyFiltered && !$history->hasPages())
                        <tfoot>
                            <tr>
                                <th></th>
                                <th colspan="2">Total</th>
                                <th class="text-right">{{ money($totals->in) }}</th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    @endif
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
