@extends('layouts.app')
@section('title', 'Expenses')
@section('expenses', 'active')
@section('content')
    @php
        $usingDates = Request::filled('from_date') || Request::filled('to_date');
        $selectedYear = Request::get('year', date('Y'));
        $method = Request::get('method');
        $filtersOn = $method || Request::filled('account') || Request::filled('keyword') || Request::filled('type');
        $type = Request::get('type');
        $total = (float) $summary->total;
        $periodQuery = Request::only(['from_date', 'to_date', 'year']);
        $accountParam = Request::get('account');
        $accountLabel = $accountParam === null || $accountParam === '' ? null : ((int) $accountParam ? getUserName($accountParam) : 'No account');

        // for expenses, going down is the good direction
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
            return '<span class="pp-chg ' . ($pct < 0 ? 'is-up' : 'is-down') . '" title="vs before"><i class="fas fa-arrow-' .
                ($pct > 0 ? 'up' : 'down') . '"></i> ' . number_format(abs($pct), abs($pct) < 10 ? 1 : 0) . '%</span>';
        };

        $quick = [
            'Today' => [today(), today()],
            'Yesterday' => [today()->subDay(), today()->subDay()],
            'This month' => [today()->startOfMonth(), today()],
            'Last month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        ];
        $prevTotal = $prevSummary ? (float) $prevSummary->total : null;
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ $periodLabel }}{{ $filtersOn ? ' · filtered' : '' }}</span>
                <h1>Expenses</h1>
                <p>Money spent: shop, home and personal expenses.</p>
            </div>
            <div class="pp-page-actions">
                <a href="{{ route('report.index', $periodQuery) }}" class="btn btn-default">
                    <i class="fas fa-chart-pie mr-1"></i> Report
                </a>
                <a href="{{ route('expenses.export', request()->query()) }}" class="btn btn-default">
                    <i class="fas fa-file-csv mr-1"></i> CSV
                </a>
                <a href="{{ route('expenses.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> Add Expense
                </a>
            </div>
        </div>

        @include('message')

        <!-- Filters -->
        <div class="card">
            <form action="" method="get">
                <div class="card-body pb-2">
                    <div class="row">
                        <div class="col-xl-3 col-md-12">
                            <div class="mb-3">
                                <label for="keyword">Search</label>
                                <input type="text" name="keyword" id="keyword" class="form-control"
                                    placeholder="What was it spent on" value="{{ Request::get('keyword') }}">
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
                        <div class="col-xl-2 col-md-4 col-6">
                            <div class="mb-3">
                                <label for="type">Type</label>
                                <select name="type" id="type" class="form-control">
                                    <option value="">All types</option>
                                    @foreach (\App\Models\Expense::getExpenseList() as $key => $label)
                                        <option value="{{ $key }}" {{ $type === $key ? 'selected' : '' }}>{{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-xl-1 col-md-4 col-6">
                            <div class="mb-3">
                                <label for="method">Payment</label>
                                <select name="method" id="method" class="form-control">
                                    <option value="">All</option>
                                    @foreach (['Cash', 'Online'] as $m)
                                        <option value="{{ $m }}" {{ $method === $m ? 'selected' : '' }}>{{ $m }}</option>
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
                        <a href="{{ route('expenses.index') }}" class="btn btn-default">Reset</a>
                        @foreach ($quick as $label => [$qFrom, $qTo])
                            <a href="{{ route('expenses.index', ['from_date' => $qFrom->toDateString(), 'to_date' => $qTo->toDateString()]) }}"
                                class="btn btn-link px-1">{{ $label }}</a>
                        @endforeach
                        <a href="{{ route('expenses.index', ['year' => date('Y')]) }}" class="btn btn-link px-1">This year</a>
                        @if ($usingDates)
                            <small class="text-muted ml-2">Dates are set, so Year is ignored.</small>
                        @endif
                        @if ($accountLabel)
                            <span class="badge badge-info ml-2 p-2">Account: {{ $accountLabel }}
                                <a href="{{ request()->fullUrlWithQuery(['account' => null, 'page' => null]) }}"
                                    class="text-white ml-1">&times;</a></span>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        @if ($prevLabel)
            <div class="pp-note mb-3">
                <span><i class="fas fa-exchange-alt mr-1"></i> Compared with <strong>{{ $prevLabel }}</strong>: spent
                    <strong>{{ money($prevTotal) }}</strong>{{ $filtersOn ? ' (same filters)' : '' }}
                    @if ($prevTotal !== null && abs($total - $prevTotal) >= 1)
                        · {{ money(abs($total - $prevTotal)) }} {{ $total > $prevTotal ? 'more' : 'less' }} now
                    @endif
                </span>
            </div>
        @endif

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="pp-hero">
                    <div>
                        <span class="pp-eyebrow">Total expenses</span>
                        <h3>{{ $periodLabel }} {!! $change($total, $prevTotal) !!}</h3>
                        <div class="pp-hero-value is-negative">{{ money($total) }}</div>
                    </div>
                    <div class="pp-hero-meta">
                        <div>Expenses<strong>{{ number_format($summary->expenses_count) }}</strong></div>
                        <div>Average<strong>{{ $summary->expenses_count ? money(round($total / $summary->expenses_count)) : money(0) }}</strong>
                        </div>
                        <div>Biggest<strong>{{ money($summary->biggest) }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-danger-50);color:var(--pp-danger)"><i
                                class="fas fa-wallet"></i></span>
                        <div>
                            <h3>Cash &amp; online</h3>
                            <small>Online split by account &middot; click to filter</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <a href="{{ request()->fullUrlWithQuery(['method' => 'Cash', 'account' => null, 'page' => null]) }}"
                            class="pp-row text-reset">
                            <span><i class="pp-dot" style="background:var(--pp-danger)"></i> Cash</span>
                            <strong>{{ money($summary->cash) }}</strong>
                        </a>
                        @forelse ($byAccount as $acc)
                            <a href="{{ request()->fullUrlWithQuery(['method' => 'Online', 'account' => $acc->acc, 'page' => null]) }}"
                                class="pp-row text-reset">
                                <span><i class="pp-dot" style="background:{{ $acc->acc ? 'var(--pp-info)' : '#d97706' }}"></i> Online &middot;
                                    {{ $acc->acc ? getUserName($acc->acc) : 'No account' }}
                                    <small class="text-muted">&times;{{ $acc->expenses }}</small></span>
                                <strong>{{ money($acc->amount) }}</strong>
                            </a>
                        @empty
                            <div class="pp-empty">No online expenses in this period.</div>
                        @endforelse
                    </div>
                    <div class="pp-panel-foot">
                        <span>Online total</span>
                        <strong style="color:#d97706">{{ money($summary->online) }}</strong>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-12">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-warning-50);color:var(--pp-warning)"><i
                                class="fas fa-layer-group"></i></span>
                        <div>
                            <h3>By type</h3>
                            <small>Where the money went &middot; click to filter</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        @forelse ($byType as $t)
                            @php $share = $typeTotal > 0 ? $t->amount * 100 / $typeTotal : 0; @endphp
                            <a href="{{ request()->fullUrlWithQuery(['type' => $type === $t->type_name ? null : $t->type_name, 'page' => null]) }}"
                                class="pp-row text-reset d-block {{ $type === $t->type_name ? 'font-weight-bold' : '' }}">
                                <div class="d-flex justify-content-between">
                                    <span>{{ $t->type_name }} <small class="text-muted">&times;{{ $t->expenses }}</small>
                                        @if ($type === $t->type_name)
                                            <i class="fas fa-check-circle text-primary"></i>
                                        @endif
                                        {!! $change((float) $t->amount, $t->prev_amount) !!}
                                    </span>
                                    <strong>{{ money($t->amount) }}</strong>
                                </div>
                                <div class="pp-share mt-1">
                                    <div class="pp-share-bar"><span style="width: {{ round($share, 1) }}%"></span></div>
                                    <small>{{ number_format($share, 0) }}%</small>
                                </div>
                            </a>
                        @empty
                            <div class="pp-empty">No expenses in this period.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        @if ($topParticulars->count() > 1)
            <!-- Spent most on -->
            <div class="pp-panel">
                <div class="pp-panel-head">
                    <span class="pp-stat-icon" style="background:var(--pp-primary-50);color:var(--pp-primary)"><i
                            class="fas fa-receipt"></i></span>
                    <div>
                        <h3>Spent most on</h3>
                        <small>Same particular added together &middot; click to see those entries</small>
                    </div>
                </div>
                <div class="pp-panel-body">
                    <div class="row">
                        @foreach ($topParticulars as $p)
                            @php $share = $total > 0 ? $p->amount * 100 / $total : 0; @endphp
                            <div class="col-lg-6">
                                <a href="{{ request()->fullUrlWithQuery(['keyword' => $p->name, 'page' => null]) }}"
                                    class="pp-row text-reset d-block">
                                    <div class="d-flex justify-content-between" style="gap:1rem">
                                        <span class="text-truncate"><strong>{{ $p->name }}</strong>
                                            <small class="text-muted">&times;{{ $p->times }} · last
                                                {{ \Carbon\Carbon::parse($p->last_at)->format('d M') }}</small></span>
                                        <strong>{{ money($p->amount) }}</strong>
                                    </div>
                                    <div class="pp-share mt-1">
                                        <div class="pp-share-bar"><span style="width: {{ round($share, 1) }}%; background: var(--pp-danger)"></span></div>
                                        <small>{{ number_format($share, 1) }}%</small>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- List -->
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
                <h3 class="card-title mb-0">Expenses &middot; {{ $periodLabel }}{{ $type ? ' · ' . $type : '' }}</h3>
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
                            <th>Type</th>
                            <th>Added by</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $lastDay = null; @endphp
                        @forelse ($expenses as $item)
                            @php $day = optional($item->created_at)->toDateString(); @endphp
                            @if ($day && $day !== $lastDay)
                                @php
                                    $lastDay = $day;
                                    $dt = $dayTotals->get($day);
                                @endphp
                                <tr class="pp-day-row">
                                    <td colspan="3">
                                        <i class="far fa-calendar mr-1"></i>
                                        <strong>{{ $item->created_at->format('d M Y') }}</strong>
                                        <span class="text-muted">· {{ $item->created_at->isToday() ? 'Today' : ($item->created_at->isYesterday() ? 'Yesterday' : $item->created_at->format('l')) }}
                                            · {{ $dt->expenses ?? 0 }} {{ Str::plural('expense', $dt->expenses ?? 0) }}</span>
                                    </td>
                                    <td class="text-right"><strong>{{ money($dt->amount ?? 0) }}</strong></td>
                                    <td colspan="5"></td>
                                </tr>
                            @endif
                            <tr>
                                <td class="text-muted">{{ $expenses->firstItem() + $loop->index }}</td>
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
                                <td>
                                    @if ($item->payment_method !== 'Online')
                                        —
                                    @elseif ($item->from_account)
                                        {{ getUserName($item->from_account) }}
                                    @else
                                        <span class="badge badge-warning">No account</span>
                                    @endif
                                </td>
                                <td><span class="badge badge-light">{{ $item->type ?: 'Expense' }}</span></td>
                                <td class="text-muted">{{ $item->created_by ? getUserName($item->created_by) : '—' }}</td>
                                <td class="text-right">
                                    <a href="{{ route('expenses.edit', $item->id) }}" class="btn btn-sm btn-default"
                                        title="Edit"><i class="fas fa-pen"></i></a>
                                    <button type="button" class="btn btn-sm btn-default text-danger" title="Delete"
                                        data-delete="{{ $item->id }}"
                                        data-label="{{ $item->particular }} — {{ money($item->amount) }} on {{ optional($item->created_at)->format('d-m-Y') }}"><i
                                            class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    No expenses in this period. <a href="{{ route('expenses.create') }}">Add an expense</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($expenses->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th></th>
                                <th colspan="2">Total &middot; {{ number_format($summary->expenses_count) }}
                                    {{ Str::plural('expense', $summary->expenses_count) }}</th>
                                <th class="text-right">{{ money($total) }}</th>
                                <th colspan="5"></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if ($expenses->hasPages())
                <div class="card-footer clearfix">
                    {{ $expenses->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(document).on('click', '[data-delete]', function() {
            var btn = $(this);
            if (btn.prop('disabled')) return;
            if (!confirm('Delete this expense?\n\n' + btn.data('label') + '\n\nThis cannot be undone.')) return;
            btn.prop('disabled', true);
            $.ajax({
                url: "{{ route('expenses.delete', 'ID') }}".replace('ID', btn.data('delete')),
                type: 'delete',
                dataType: 'json',
                success: function(response) {
                    if (response['status']) window.location.reload();
                },
                error: function() {
                    btn.prop('disabled', false);
                    alert('Could not delete. Please refresh the page and try again.');
                }
            });
        });
    </script>
@endsection
