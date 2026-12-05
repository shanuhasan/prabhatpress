@extends('layouts.app')
@section('title', 'Item Report')
@section('itemReport', 'active')
@section('content')
    @php
        $grand = (float) $totals->total_amount;
        $usingDates = Request::filled('from_date') || Request::filled('to_date');
        $selectedYear = Request::get('year', date('Y'));
        $filtersOn = Request::filled('status') || Request::filled('type') || Request::filled('source') || Request::filled('keyword');
        $prevGrand = $prevTotals ? (float) $prevTotals->total_amount : null;

        // Column header that toggles sorting, keeping the current filters.
        $sortLink = function ($key, $label) use ($sort, $dir) {
            $nextDir = $sort === $key && $dir === 'desc' ? 'asc' : 'desc';
            if ($sort !== $key && $key === 'name') {
                $nextDir = 'asc';
            }
            $url = request()->fullUrlWithQuery(['sort' => $key, 'dir' => $nextDir]);
            $icon = $sort === $key ? ($dir === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort';
            return '<a href="' . e($url) . '" class="pp-sort ' . ($sort === $key ? 'is-active' : '') . '">' .
                e($label) . ' <i class="fas ' . $icon . '"></i></a>';
        };

        // "vs before" as a small coloured badge
        $change = function ($now, $before) {
            $now = (float) $now;
            if ($before === null) {
                return '';
            }
            if ($before <= 0) {
                return $now > 0 ? '<span class="pp-chg is-new">new</span>' : '<span class="text-muted">—</span>';
            }
            $pct = (($now - $before) * 100) / $before;
            if (abs($pct) < 0.5) {
                return '<span class="pp-chg">same</span>';
            }
            return '<span class="pp-chg ' . ($pct > 0 ? 'is-up' : 'is-down') . '"><i class="fas fa-arrow-' .
                ($pct > 0 ? 'up' : 'down') . '"></i> ' . number_format(abs($pct), abs($pct) < 10 ? 1 : 0) . '%</span>';
        };

        $quick = [
            'Today' => [today(), today()],
            'This month' => [today()->startOfMonth(), today()],
            'Last month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        ];
        $notOrderedShown = 12;
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ $periodLabel }}{{ $filtersOn ? ' · filtered' : '' }}</span>
                <h1>Item-wise Report</h1>
                <p>Orders, quantity and amount for each item / particular.</p>
            </div>
            <div class="pp-page-actions no-print">
                <a href="{{ route('report.items.export', request()->query()) }}" class="btn btn-default">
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
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="dir" value="{{ $dir }}">
                <div class="card-body pb-2">
                    <div class="row">
                        <div class="col-xl-2 col-md-4 col-6">
                            <div class="mb-3">
                                <label for="from_date">From date</label>
                                <input type="text" name="from_date" id="from_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="From"
                                    value="{{ Request::get('from_date') }}">
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4 col-6">
                            <div class="mb-3">
                                <label for="to_date">To date</label>
                                <input type="text" name="to_date" id="to_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="To"
                                    value="{{ Request::get('to_date') }}">
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4">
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
                        <div class="col-xl-6 col-md-12">
                            <div class="mb-3">
                                <label for="keyword">Item</label>
                                <input type="text" name="keyword" id="keyword" class="form-control"
                                    placeholder="Search item name" value="{{ Request::get('keyword') }}">
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4">
                            <div class="mb-3">
                                <label for="status">Order status</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="">All statuses</option>
                                    @foreach (statusList() as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ Request::get('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4">
                            <div class="mb-3">
                                <label for="type">Orders</label>
                                <select name="type" id="type" class="form-control">
                                    @foreach (['' => 'All orders', 'walkin' => 'Walk-in only', 'customer' => 'Customer accounts only'] as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ (string) Request::get('type') === (string) $key ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4">
                            <div class="mb-3">
                                <label for="source">Items</label>
                                <select name="source" id="source" class="form-control">
                                    @foreach (['' => 'All items', 'list' => 'From the Items list', 'typed' => 'Typed by hand'] as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ (string) Request::get('source') === (string) $key ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                        <a href="{{ route('report.items') }}" class="btn btn-default">Reset</a>
                        @foreach ($quick as $label => [$qFrom, $qTo])
                            <a href="{{ request()->fullUrlWithQuery(['from_date' => $qFrom->toDateString(), 'to_date' => $qTo->toDateString(), 'year' => null]) }}"
                                class="btn btn-link px-1">{{ $label }}</a>
                        @endforeach
                        <a href="{{ request()->fullUrlWithQuery(['from_date' => null, 'to_date' => null, 'year' => date('Y')]) }}"
                            class="btn btn-link px-1">This year</a>
                        @if ($usingDates)
                            <small class="text-muted ml-2">Dates are set, so Year is ignored.</small>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-primary">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Items ordered</span>
                        <span class="pp-stat-icon"><i class="fas fa-tags"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($itemsCount) }}</div>
                    <span class="pp-stat-link">
                        @if ($typedCount)
                            <a href="{{ request()->fullUrlWithQuery(['source' => 'typed']) }}" class="text-reset">
                                {{ $typedCount }} typed by hand <i class="fas fa-arrow-right"></i></a>
                        @else
                            Different items / particulars
                        @endif
                    </span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-info">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Orders</span>
                        <span class="pp-stat-icon"><i class="fas fa-receipt"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($totals->orders_count) }}</div>
                    <span class="pp-stat-link">
                        @if ($prevTotals)
                            {!! $change($totals->orders_count, (float) $prevTotals->orders_count) !!}
                            vs {{ number_format($prevTotals->orders_count) }} before
                        @else
                            Orders with these items
                        @endif
                    </span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-warning">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Total qty</span>
                        <span class="pp-stat-icon"><i class="fas fa-layer-group"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($totals->total_qty) }}</div>
                    <span class="pp-stat-link">
                        @if ($prevTotals)
                            {!! $change($totals->total_qty, (float) $prevTotals->total_qty) !!}
                            vs {{ number_format($prevTotals->total_qty) }} before
                        @else
                            All items
                        @endif
                    </span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-success">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Total amount</span>
                        <span class="pp-stat-icon"><i class="fas fa-rupee-sign"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($grand) }}</div>
                    <span class="pp-stat-link">
                        @if ($prevTotals)
                            {!! $change($grand, $prevGrand) !!} vs {{ money($prevGrand) }} before
                        @elseif ($top)
                            Top: {{ $top->item_name }}
                        @else
                            Before order discounts
                        @endif
                    </span>
                </div>
            </div>
        </div>

        @if ($prevLabel || ($discount !== null && $discount > 0))
            <div class="pp-note mb-3">
                @if ($prevLabel)
                    <span><i class="fas fa-exchange-alt mr-1"></i> Compared with <strong>{{ $prevLabel }}</strong>
                        @if ($droppedItems)
                            &middot; {{ $droppedItems }} {{ Str::plural('item', $droppedItems) }} ordered then but not now
                        @endif
                    </span>
                @endif
                @if ($discount !== null && $discount > 0)
                    <span><i class="fas fa-percent mr-1"></i> Order discounts {{ money($discount) }} &middot; net
                        <strong>{{ money($grand - $discount) }}</strong></span>
                @endif
            </div>
        @endif

        <!-- Table -->
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
                <h3 class="card-title mb-0">Items &middot; {{ $periodLabel }}</h3>
                <small class="text-muted">Amounts are item amounts before order-level discount. Click an item to see its
                    orders.</small>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>{!! $sortLink('name', 'Item / Particular') !!}</th>
                            <th class="text-right">{!! $sortLink('orders', 'Orders') !!}</th>
                            <th class="text-right">{!! $sortLink('qty', 'Total qty') !!}</th>
                            <th class="text-right">{!! $sortLink('amount', 'Total amount') !!}</th>
                            @if ($prevLabel)
                                <th class="text-right" title="Amount compared with {{ $prevLabel }}">vs before</th>
                            @endif
                            <th class="text-right">Avg rate</th>
                            <th style="min-width:170px">Share</th>
                            <th>{!! $sortLink('last', 'Last ordered') !!}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $r)
                            @php $share = $grand > 0 ? ($r->total_amount * 100) / $grand : 0; @endphp
                            <tr>
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <a href="{{ route('orders.index', ['search' => $r->item_name] + $orderFilters) }}"
                                        class="font-weight-bold text-reset">{{ $r->item_name }}</a>
                                    @if (!$r->linked)
                                        <span class="pp-opt-tag pp-opt-old ml-1"
                                            title="Old / typed text, not in the Items list">not in list</span>
                                    @elseif ($r->item_deleted)
                                        <span class="badge badge-danger ml-1">deleted</span>
                                    @elseif ((int) $r->item_status === 0)
                                        <span class="badge badge-warning ml-1">inactive</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format($r->orders_count) }}</td>
                                <td class="text-right">{{ number_format($r->total_qty) }}</td>
                                <td class="text-right font-weight-bold">{{ money($r->total_amount) }}</td>
                                @if ($prevLabel)
                                    <td class="text-right"
                                        title="{{ $prevLabel }}: {{ money($r->prev_amount) }}">{!! $change($r->total_amount, $r->prev_amount) !!}</td>
                                @endif
                                <td class="text-right text-muted">
                                    {{ $r->total_qty > 0 ? money(round($r->total_amount / $r->total_qty, 2)) : '—' }}
                                </td>
                                <td>
                                    <div class="pp-share">
                                        <div class="pp-share-bar"><span style="width: {{ round($share, 1) }}%"></span>
                                        </div>
                                        <small>{{ number_format($share, 1) }}%</small>
                                    </div>
                                </td>
                                <td class="text-muted">{{ \Carbon\Carbon::parse($r->last_ordered)->format('d-m-Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $prevLabel ? 9 : 8 }}" class="text-center text-muted py-4">
                                    {{ $filtersOn ? 'No items match these filters in this period.' : 'No items ordered in this period.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($rows->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th></th>
                                <th>Total</th>
                                <th class="text-right">{{ number_format($totals->orders_count) }}</th>
                                <th class="text-right">{{ number_format($totals->total_qty) }}</th>
                                <th class="text-right">{{ money($grand) }}</th>
                                @if ($prevLabel)
                                    <th class="text-right">{!! $change($grand, $prevGrand) !!}</th>
                                @endif
                                <th></th>
                                <th>100%</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        @if ($notOrdered !== null && $notOrdered->isNotEmpty())
            <!-- Items list entries with no orders in the period -->
            <div class="pp-panel pp-panel-auto mb-4">
                <div class="pp-panel-head">
                    <span class="pp-stat-icon" style="background:var(--pp-warning-50);color:var(--pp-warning)"><i
                            class="fas fa-moon"></i></span>
                    <div>
                        <h3>Not ordered in this period</h3>
                        <small>{{ $notOrdered->count() }} active {{ Str::plural('item', $notOrdered->count()) }} from the
                            Items list had no orders &middot; {{ $periodLabel }}</small>
                    </div>
                </div>
                <div class="pp-panel-body">
                    <div class="row">
                        @foreach ($notOrdered->take($notOrderedShown) as $n)
                            <div class="col-md-6 col-xl-4">
                                <div class="pp-row">
                                    <span><strong>{{ $n->name }}</strong>
                                        @if ($n->rate)
                                            <small class="text-muted">&middot; {{ money($n->rate) }}</small>
                                        @endif
                                    </span>
                                    <small class="text-muted">{{ $n->last_ordered ? 'last ' . \Carbon\Carbon::parse($n->last_ordered)->format('d-m-Y') : 'never ordered' }}</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @if ($notOrdered->count() > $notOrderedShown)
                    <div class="pp-panel-foot">
                        <span>And {{ $notOrdered->count() - $notOrderedShown }} more</span>
                        <a href="{{ route('items.index') }}" class="no-print">Open the Items list <i
                                class="fas fa-arrow-right"></i></a>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
