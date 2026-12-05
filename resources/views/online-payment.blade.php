@extends('layouts.app')
@section('title', 'Online Payments')
@section('report', 'active')
@section('content')
    @php
        $usingDates = Request::filled('from_date') || Request::filled('to_date');
        $selectedYear = Request::get('year', date('Y'));
        $account = Request::get('account');
        $periodQuery = Request::only(['from_date', 'to_date', 'year']);
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ $periodLabel }}</span>
                <h1>Online Payments</h1>
                <p>Every online payment received, by account.</p>
            </div>
            <div class="pp-page-actions no-print">
                <a href="{{ route('report.index', $periodQuery) }}" class="btn btn-default">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Report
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
                        <div class="col-lg-3 col-md-6">
                            <div class="mb-3">
                                <label for="from_date">From date</label>
                                <input type="text" name="from_date" id="from_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="From date"
                                    value="{{ Request::get('from_date') }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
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
                        <div class="col-lg-3 col-md-6">
                            <div class="mb-3">
                                <label for="account">Account</label>
                                <select name="account" id="account" class="form-control">
                                    <option value="">All accounts</option>
                                    @foreach ($byAccount as $acc)
                                        <option value="{{ $acc->in_account }}"
                                            {{ (string) $account === (string) $acc->in_account ? 'selected' : '' }}>
                                            {{ getUserName($acc->in_account) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                    <a href="{{ route('report.onlinePayment') }}" class="btn btn-default">Reset</a>
                    @if ($usingDates)
                        <small class="text-muted ml-2">Dates are set, so Year is ignored.</small>
                    @endif
                </div>
            </form>
        </div>

        <!-- By account -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-info">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">{{ $account ? getUserName($account) : 'Total online' }}</span>
                        <span class="pp-stat-icon"><i class="fas fa-mobile-alt"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($totalOnlineAmount) }}</div>
                    <span class="pp-stat-link">{{ number_format($onlineAmount->total()) }} {{ Str::plural('payment', $onlineAmount->total()) }}</span>
                </div>
            </div>
            @foreach ($byAccount as $acc)
                @continue($account)
                <div class="col-lg-3 col-6">
                    <a href="{{ request()->fullUrlWithQuery(['account' => $acc->in_account, 'page' => null]) }}"
                        class="pp-stat pp-tone-primary">
                        <div class="pp-stat-top">
                            <span class="pp-stat-label">{{ getUserName($acc->in_account) }}</span>
                            <span class="pp-stat-icon"><i class="fas fa-university"></i></span>
                        </div>
                        <div class="pp-stat-value">{{ money($acc->amount) }}</div>
                        <span class="pp-stat-link">{{ number_format($acc->payments) }} {{ Str::plural('payment', $acc->payments) }}</span>
                    </a>
                </div>
            @endforeach
        </div>

        <!-- Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">Online payments &middot; {{ $periodLabel }}</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Name</th>
                            <th>Date</th>
                            <th class="text-right">Amount</th>
                            <th>Account</th>
                            <th>Received by</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($onlineAmount as $item)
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
                                <td class="text-muted">{{ $onlineAmount->firstItem() + $loop->index }}</td>
                                <td class="font-weight-bold">{{ $name ?: '—' }}</td>
                                <td>{{ $item->created_at ? $item->created_at->format('d-m-Y') : '—' }}</td>
                                <td class="text-right font-weight-bold">{{ money($item->amount) }}</td>
                                <td>{{ getUserName($item->in_account) }}</td>
                                <td class="text-muted">{{ getUserName($item->updated_by) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No online payments in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($onlineAmount->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th></th>
                                <th colspan="2">Total</th>
                                <th class="text-right">{{ money($totalOnlineAmount) }}</th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if ($onlineAmount->hasPages())
                <div class="card-footer clearfix no-print">
                    {{ $onlineAmount->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection
