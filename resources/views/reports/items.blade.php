@extends('layouts.app')
@section('title', 'Item Report')
@section('itemReport', 'active')
@section('content')
    @php
        $grand = (float) $totals->total_amount;
        $usingDates = Request::filled('from_date') || Request::filled('to_date');
        $selectedYear = Request::get('year', date('Y'));

        // Column header that toggles sorting, keeping the current filters.
        $sortLink = function ($key, $label, $align = '') use ($sort, $dir) {
            $nextDir = $sort === $key && $dir === 'desc' ? 'asc' : 'desc';
            if ($sort !== $key && $key === 'name') {
                $nextDir = 'asc';
            }
            $url = request()->fullUrlWithQuery(['sort' => $key, 'dir' => $nextDir]);
            $icon = $sort === $key ? ($dir === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort';
            return '<a href="' . e($url) . '" class="pp-sort ' . ($sort === $key ? 'is-active' : '') . '" style="' . $align . '">' .
                e($label) . ' <i class="fas ' . $icon . '"></i></a>';
        };
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ $periodLabel }}</span>
                <h1>Item-wise Report</h1>
                <p>Orders, quantity and amount for each item / particular.</p>
            </div>
            <div class="pp-page-actions">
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
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-2 col-md-4">
                            <div class="mb-3">
                                <label for="from_date">From date</label>
                                <input type="text" name="from_date" id="from_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="From date"
                                    value="{{ Request::get('from_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4">
                            <div class="mb-3">
                                <label for="to_date">To date</label>
                                <input type="text" name="to_date" id="to_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="To date"
                                    value="{{ Request::get('to_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4">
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
                        <div class="col-lg-2 col-md-4">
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
                        <div class="col-lg-4 col-md-8">
                            <div class="mb-3">
                                <label for="keyword">Item</label>
                                <input type="text" name="keyword" id="keyword" class="form-control"
                                    placeholder="Search item name" value="{{ Request::get('keyword') }}">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                    <a href="{{ route('report.items') }}" class="btn btn-default">Reset</a>
                    @if ($usingDates)
                        <small class="text-muted ml-2">Dates are set, so Year is ignored.</small>
                    @endif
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
                    <span class="pp-stat-link">Different items / particulars</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-info">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Orders</span>
                        <span class="pp-stat-icon"><i class="fas fa-receipt"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($totals->orders_count) }}</div>
                    <span class="pp-stat-link">Orders with these items</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-warning">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Total qty</span>
                        <span class="pp-stat-icon"><i class="fas fa-layer-group"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($totals->total_qty) }}</div>
                    <span class="pp-stat-link">All items</span>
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
                        @if ($top)
                            Top: {{ $top->item_name }}
                        @else
                            Before order discounts
                        @endif
                    </span>
                </div>
            </div>
        </div>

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
                            <th class="text-right">Avg rate</th>
                            <th style="min-width:180px">Share</th>
                            <th>{!! $sortLink('last', 'Last ordered') !!}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $r)
                            @php $share = $grand > 0 ? $r->total_amount * 100 / $grand : 0; @endphp
                            <tr>
                                <td class="text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <a href="{{ route('orders.index', ['search' => $r->item_name]) }}"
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
                                <td colspan="8" class="text-center text-muted py-4">No items ordered in this period.</td>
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
                                <th></th>
                                <th>100%</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
@endsection
