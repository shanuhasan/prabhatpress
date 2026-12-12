@extends('layouts.app')
@section('title', 'Items')
@section('items', 'active')
@section('content')
    @php
        $filtersOn = Request::filled('keyword') || Request::filled('status') || Request::filled('usage');
        $base = $showDeleted ? ['view' => 'deleted'] : [];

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
                <span class="pp-eyebrow">{{ number_format($summary->total) }} {{ Str::plural('item', $summary->total) }}
                    &middot; {{ number_format($summary->active) }} active{{ $filtersOn ? ' · filtered' : '' }}</span>
                <h1>Items / Particulars</h1>
                <p>The list you pick from on orders, with how much each one has sold.</p>
            </div>
            <div class="pp-page-actions">
                <a href="{{ route('report.items') }}" class="btn btn-default">
                    <i class="fas fa-chart-bar mr-1"></i> Item report
                </a>
                <a href="{{ route('items.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> New Item
                </a>
            </div>
        </div>

        @include('message')

        @if ($unlinked > 0 && !$showDeleted)
            <div class="pp-note pp-note-warning mb-3 align-items-center">
                <span>
                    <i class="fas fa-file-import mr-1"></i>
                    <strong>{{ $unlinked }}</strong> {{ Str::plural('name', $unlinked) }} typed on past orders
                    {{ $unlinked == 1 ? "isn't" : "aren't" }} in this list yet. Importing adds them and links those
                    orders. The orders themselves are not changed.
                </span>
                <form action="{{ route('items.import') }}" method="post"
                    onsubmit="return confirm('Add {{ $unlinked }} name(s) from past orders to the Items list?');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-warning">
                        <i class="fas fa-file-import mr-1"></i> Import from old orders
                    </button>
                </form>
            </div>
        @endif

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <a href="{{ route('items.index', ['status' => 1]) }}" class="pp-stat pp-tone-primary">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Active items</span>
                        <span class="pp-stat-icon"><i class="fas fa-tags"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->active) }}</div>
                    <span class="pp-stat-link">Shown when adding orders</span>
                </a>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ route('items.index', ['status' => 0]) }}" class="pp-stat pp-tone-warning">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Inactive</span>
                        <span class="pp-stat-icon"><i class="fas fa-eye-slash"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->inactive) }}</div>
                    <span class="pp-stat-link">Hidden from new orders</span>
                </a>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ route('items.index', ['status' => 1, 'usage' => 'never']) }}" class="pp-stat pp-tone-info">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Never ordered</span>
                        <span class="pp-stat-icon"><i class="fas fa-moon"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->never_used) }}</div>
                    <span class="pp-stat-link">Active, but not on any order</span>
                </a>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ route('items.index', ['status' => 1, 'usage' => 'no_rate']) }}" class="pp-stat pp-tone-danger">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">No default rate</span>
                        <span class="pp-stat-icon"><i class="fas fa-rupee-sign"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->no_rate) }}</div>
                    <span class="pp-stat-link">Amount isn't filled in for these</span>
                </a>
            </div>
        </div>

        <!-- List -->
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:.5rem">
                <div class="btn-group btn-group-sm" role="group" aria-label="Items view">
                    <a href="{{ route('items.index') }}"
                        class="btn {{ $showDeleted ? 'btn-default' : 'btn-primary' }}">Items</a>
                    <a href="{{ route('items.index', ['view' => 'deleted']) }}"
                        class="btn {{ $showDeleted ? 'btn-primary' : 'btn-default' }}">
                        <i class="fas fa-trash-restore mr-1"></i> Deleted ({{ $deletedCount }})
                    </a>
                </div>
                <form action="" method="get" class="d-flex flex-wrap align-items-center pp-inline-filters" style="gap:.5rem">
                    @if ($showDeleted)
                        <input type="hidden" name="view" value="deleted">
                    @endif
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="dir" value="{{ $dir }}">
                    <input type="text" value="{{ Request::get('keyword') }}" name="keyword" class="form-control"
                        style="max-width:220px" placeholder="Search items">
                    @unless ($showDeleted)
                        <select name="status" class="form-control" style="max-width:150px" onchange="this.form.submit()">
                            <option value="">All statuses</option>
                            <option value="1" {{ Request::get('status') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ Request::get('status') === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    @endunless
                    <select name="usage" class="form-control" style="max-width:190px" onchange="this.form.submit()">
                        @foreach (['' => 'Any usage', 'recent' => 'Ordered in last 90 days', 'idle' => 'Not ordered in 90+ days', 'never' => 'Never ordered', 'no_rate' => 'No default rate'] as $key => $label)
                            <option value="{{ $key }}"
                                {{ (string) Request::get('usage') === (string) $key ? 'selected' : '' }}>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-default"><i class="fas fa-search"></i></button>
                    @if ($filtersOn)
                        <a href="{{ route('items.index', $base) }}" class="btn btn-link px-1">Reset</a>
                    @endif
                </form>
            </div>

            {{-- Bulk actions: checkboxes below belong to this form via form="pp-bulk-form" --}}
            <form action="{{ route('items.bulk') }}" method="post" id="pp-bulk-form">
                @csrf
                <input type="hidden" name="action" value="{{ $showDeleted ? 'restore' : 'delete' }}">
            </form>
            <div class="pp-bulk-bar d-none align-items-center px-3 py-2 border-bottom" style="gap:.75rem;background:var(--pp-primary-50, #f1f5ff)">
                <strong><span class="pp-bulk-count">0</span> selected</strong>
                @if ($showDeleted)
                    <button type="button" class="btn btn-sm btn-success pp-bulk-go">
                        <i class="fas fa-undo mr-1"></i> Restore selected
                    </button>
                @else
                    <button type="button" class="btn btn-sm btn-danger pp-bulk-go">
                        <i class="fas fa-trash mr-1"></i> Delete selected
                    </button>
                @endif
                <button type="button" class="btn btn-sm btn-link text-muted pp-bulk-clear">Clear</button>
            </div>

            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="36"><input type="checkbox" class="pp-bulk-all" title="Select all on this page"
                                    {{ $items->isEmpty() ? 'disabled' : '' }}></th>
                            <th width="50">#</th>
                            <th>{!! $sortLink('name', 'Item') !!}</th>
                            <th class="text-right">{!! $sortLink('rate', 'Default rate') !!}</th>
                            <th class="text-right">{!! $sortLink('orders', 'Orders') !!}</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">{!! $sortLink('amount', 'Sold') !!}</th>
                            <th>{!! $sortLink('last', 'Last ordered') !!}</th>
                            <th>{!! $showDeleted ? $sortLink('deleted', 'Deleted') : 'Status' !!}</th>
                            <th class="text-right" width="130">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            @php
                                $avg = $item->total_qty > 0 ? $item->total_amount / $item->total_qty : null;
                                $last = $item->last_ordered ? \Carbon\Carbon::parse($item->last_ordered) : null;
                            @endphp
                            <tr class="{{ !$showDeleted && $item->status != 1 ? 'pp-row-muted' : '' }}">
                                <td><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="pp-bulk-form"
                                        class="pp-bulk-one" data-orders="{{ (int) $item->orders_count }}"></td>
                                <td class="text-muted">{{ $items->firstItem() + $loop->index }}</td>
                                <td>
                                    @if ($item->orders_count)
                                        <a href="{{ route('report.items', ['keyword' => $item->name, 'year' => 'all']) }}"
                                            class="font-weight-bold text-reset" title="See this item in the item report">{{ $item->name }}</a>
                                    @else
                                        <span class="font-weight-bold">{{ $item->name }}</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($item->rate !== null)
                                        {{ money($item->rate) }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($item->orders_count)
                                        <a href="{{ route('orders.index', ['search' => $item->name]) }}"
                                            class="text-reset" title="Open these orders">{{ number_format($item->orders_count) }}</a>
                                    @else
                                        <span class="text-muted">0</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ $item->total_qty ? number_format($item->total_qty) : '—' }}</td>
                                <td class="text-right">
                                    @if ($item->total_amount)
                                        <strong>{{ money($item->total_amount) }}</strong>
                                        @if ($avg !== null)
                                            <div class="small text-muted"
                                                title="Average amount per qty{{ $item->rate !== null ? ' (default rate ' . money($item->rate) . ')' : '' }}">
                                                avg {{ money(round($avg, 2)) }}</div>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted">
                                    @if ($last)
                                        {{ $last->format('d-m-Y') }}
                                        <div class="small">{{ $last->diffForHumans() }}</div>
                                    @else
                                        Never
                                    @endif
                                </td>
                                @if ($showDeleted)
                                    <td>
                                        <span class="badge badge-danger">Deleted</span>
                                        <div class="small text-muted">
                                            {{ $item->deleted_at->format('d-m-Y') }}
                                            @if ($item->deleted_by)
                                                by {{ getUserName($item->deleted_by) }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <form action="{{ route('items.restore', $item->id) }}" method="post" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="fas fa-undo mr-1"></i> Restore
                                            </button>
                                        </form>
                                    </td>
                                @else
                                    <td>
                                        <form action="{{ route('items.toggle', $item->id) }}" method="post" class="d-inline">
                                            @csrf
                                            <button type="submit"
                                                class="pp-switch {{ $item->status == 1 ? 'is-on' : '' }}"
                                                title="{{ $item->status == 1 ? 'Active: click to hide from new orders' : 'Inactive: click to show in new orders' }}">
                                                <span class="pp-switch-knob"></span>
                                                {{ $item->status == 1 ? 'Active' : 'Inactive' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('items.edit', $item->id) }}" class="btn btn-sm btn-default"
                                            title="Edit"><i class="fas fa-pen"></i></a>
                                        <button type="button" class="btn btn-sm btn-default text-danger" title="Delete"
                                            onclick="deleteItem({{ $item->id }}, {{ (int) $item->orders_count }})"><i
                                                class="fas fa-trash"></i></button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    @if ($filtersOn)
                                        No items match these filters.
                                    @elseif ($showDeleted)
                                        No deleted items.
                                    @else
                                        No items yet. <a href="{{ route('items.create') }}">Add the first one</a>.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex flex-wrap align-items-center justify-content-between" style="gap:.5rem">
                <small class="text-muted">{{ number_format($items->total()) }}
                    {{ Str::plural('item', $items->total()) }}{{ $filtersOn ? ' match' : '' }} &middot; sold amounts are
                    across all orders, before order discounts</small>
                @if ($items->hasPages())
                    {{ $items->links('pagination::bootstrap-5') }}
                @endif
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        (function() {
            var restoring = {{ $showDeleted ? 'true' : 'false' }};
            var $all = $('.pp-bulk-all'),
                $bar = $('.pp-bulk-bar');

            function checked() {
                return $('.pp-bulk-one:checked');
            }

            function sync() {
                var n = checked().length,
                    total = $('.pp-bulk-one').length;
                $bar.toggleClass('d-none', n === 0).toggleClass('d-flex', n > 0);
                $bar.find('.pp-bulk-count').text(n);
                $all.prop('checked', n > 0 && n === total).prop('indeterminate', n > 0 && n < total);
                $('.pp-bulk-one').each(function() {
                    $(this).closest('tr').toggleClass('table-active', this.checked);
                });
            }

            $all.on('change', function() {
                $('.pp-bulk-one').prop('checked', this.checked);
                sync();
            });
            $(document).on('change', '.pp-bulk-one', sync);
            $bar.on('click', '.pp-bulk-clear', function() {
                $('.pp-bulk-one').prop('checked', false);
                sync();
            });

            $bar.on('click', '.pp-bulk-go', function() {
                var $c = checked(),
                    n = $c.length;
                if (!n) return;
                var msg;
                if (restoring) {
                    msg = 'Restore ' + n + ' item(s)? They will show in new orders again (if active).';
                } else {
                    var onOrders = $c.filter(function() {
                        return $(this).data('orders') > 0;
                    }).length;
                    msg = 'Delete ' + n + ' item(s)? They will be hidden from the list and from new orders, and can be restored later from Deleted items.' +
                        (onOrders ? '\n\n' + onOrders + ' of them are on past orders; those orders will still show them as saved.' : '');
                }
                if (!confirm(msg)) return;
                $(this).prop('disabled', true);
                $('#pp-bulk-form').trigger('submit');
            });

            sync();
        })();

        function deleteItem(id, orders) {
            var msg = 'Delete this item? It will be hidden from the list and from new orders, and can be restored later from Deleted items.' +
                (orders > 0 ? '\n\nIt is on ' + orders + ' order(s); those orders will still show it as saved.' : '');
            if (!confirm(msg)) return;

            $.ajax({
                url: "{{ route('items.delete', 'ID') }}".replace('ID', id),
                type: 'delete',
                dataType: 'json',
                success: function(response) {
                    // stay on the same filters / page
                    if (response['status']) window.location.reload();
                }
            });
        }
    </script>
@endsection
