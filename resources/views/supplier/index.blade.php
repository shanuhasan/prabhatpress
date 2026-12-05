@extends('layouts.app')
@section('title', 'Suppliers')
@section('supplier', 'active')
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
                <span class="pp-eyebrow">{{ number_format($summary->suppliers) }}
                    {{ Str::plural('supplier', $summary->suppliers) }}{{ $filtersOn ? ' · filtered' : '' }}</span>
                <h1>Suppliers</h1>
                <p>Who you buy from, what you've bought and what you still owe.</p>
            </div>
            <div class="pp-page-actions">
                <a href="{{ route('supplier.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> New Supplier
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
                                    @foreach (['' => 'All suppliers', 'due' => 'We owe them', 'clear' => 'Fully paid', 'advance' => 'Paid in advance', 'no_items' => 'Nothing bought yet'] as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ (string) Request::get('balance') === (string) $key ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <div class="mb-3">
                                <label for="activity">Last purchase</label>
                                <select name="activity" id="activity" class="form-control">
                                    @foreach (['' => 'Any time', '30' => 'In the last 30 days', '90' => 'In the last 90 days', '365' => 'In the last year', 'inactive' => 'Nothing in 90+ days'] as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ (string) Request::get('activity') === (string) $key ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Apply</button>
                    <a href="{{ route('supplier.index') }}" class="btn btn-default">Reset</a>
                </div>
            </form>
        </div>

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-primary">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Suppliers</span>
                        <span class="pp-stat-icon"><i class="fas fa-truck"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->suppliers) }}</div>
                    <span class="pp-stat-link">{{ $filtersOn ? 'Matching the filters' : 'Active suppliers' }}</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-info">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Total purchases</span>
                        <span class="pp-stat-icon"><i class="fas fa-boxes"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($summary->total_purchases) }}</div>
                    <span class="pp-stat-link">{{ money($summary->total_paid) }} paid so far</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ request()->fullUrlWithQuery(['balance' => 'due', 'sort' => 'balance', 'dir' => 'desc', 'page' => null]) }}"
                    class="pp-stat pp-tone-warning">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Suppliers to pay</span>
                        <span class="pp-stat-icon"><i class="fas fa-user-clock"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->due_suppliers) }}</div>
                    <span class="pp-stat-link">Show them <i class="fas fa-arrow-right"></i></span>
                </a>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-danger">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">We owe</span>
                        <span class="pp-stat-icon"><i class="fas fa-hand-holding-usd"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($summary->total_due) }}</div>
                    <span class="pp-stat-link">Still to be paid to suppliers</span>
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
                            <th>{!! $sortLink('name', 'Supplier') !!}</th>
                            <th>Phone</th>
                            <th class="text-right">Items</th>
                            <th class="text-right">{!! $sortLink('purchases', 'Purchases') !!}</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">{!! $sortLink('balance', 'We owe') !!}</th>
                            <th>{!! $sortLink('last_purchase', 'Last purchase') !!}</th>
                            <th class="text-right" width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($suppliers as $supplier)
                            @php $balance = (float) $supplier->balance; @endphp
                            <tr>
                                <td class="text-muted">{{ $suppliers->firstItem() + $loop->index }}</td>
                                <td>
                                    <a href="{{ route('supplier.item', $supplier->guid) }}"
                                        class="font-weight-bold text-reset">{{ $supplier->name }}</a>
                                    @if ($supplier->company)
                                        <div class="small text-muted">{{ $supplier->company }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($supplier->phone)
                                        <a href="tel:{{ $supplier->phone }}" class="text-reset">{{ $supplier->phone }}</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format($supplier->items_count) }}</td>
                                <td class="text-right">{{ money($supplier->purchases) }}</td>
                                <td class="text-right text-muted">
                                    {{ money($supplier->paid) }}
                                    @if ((float) $supplier->discount > 0)
                                        <div class="small">+ {{ money($supplier->discount) }} disc.</div>
                                    @endif
                                </td>
                                <td class="text-right font-weight-bold">
                                    @if ($supplier->items_count == 0 && $balance == 0)
                                        <span class="text-muted">—</span>
                                    @elseif ($balance > 0)
                                        <span class="text-danger">{{ money($balance) }}</span>
                                    @elseif ($balance < 0)
                                        <span class="text-info" title="Paid more than the purchases">{{ money(abs($balance)) }}
                                            adv.</span>
                                    @else
                                        <span class="badge badge-success">Paid</span>
                                    @endif
                                </td>
                                <td class="text-muted">
                                    {{ $supplier->last_purchase_at ? \Carbon\Carbon::parse($supplier->last_purchase_at)->format('d-m-Y') : '—' }}
                                    @if ($supplier->last_payment_at)
                                        <div class="small">Paid
                                            {{ \Carbon\Carbon::parse($supplier->last_payment_at)->format('d-m-Y') }}</div>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('supplier.item', $supplier->guid) }}" class="btn btn-sm btn-default"
                                        title="Items & payments"><i class="fas fa-boxes"></i></a>
                                    <a href="{{ route('supplier.edit', $supplier->guid) }}" class="btn btn-sm btn-default"
                                        title="Edit"><i class="fas fa-pen"></i></a>
                                    <button type="button" class="btn btn-sm btn-default text-danger" title="Delete"
                                        onclick="deleteSupplier('{{ $supplier->guid }}')"><i
                                            class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    {{ $filtersOn ? 'No suppliers match these filters.' : 'No suppliers yet.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($suppliers->hasPages())
                <div class="card-footer clearfix">
                    {{ $suppliers->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@section('script')
    <script>
        function deleteSupplier(guid) {
            if (!confirm('Are you sure you want to delete this supplier?')) return;
            $.ajax({
                url: "{{ route('supplier.delete', 'GUID') }}".replace('GUID', guid),
                type: 'delete',
                dataType: 'json',
                success: function(response) {
                    if (response['status']) window.location.reload();
                }
            });
        }
    </script>
@endsection
