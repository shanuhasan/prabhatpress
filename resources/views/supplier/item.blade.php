@extends('layouts.app')
@section('title', 'Supplier Items')
@section('supplier', 'active')
@section('content')
    @php
        $balance = (float) $account['balance'];
        $initials = collect(preg_split('/\s+/', trim($supplier->name)))->filter()->take(2)
            ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        $usingDates = Request::filled('from_date') || Request::filled('to_date');
        $periodText = $usingDates
            ? (Request::get('from_date') ? date('d-m-Y', strtotime(Request::get('from_date'))) : 'start') . ' to ' .
                (Request::get('to_date') ? date('d-m-Y', strtotime(Request::get('to_date'))) : 'today')
            : null;
        $method = old('payment_method', 'cash');
    @endphp

    <div class="container-fluid">
        <!-- Supplier header -->
        <div class="pp-page-head">
            <div class="d-flex align-items-center" style="gap:1rem">
                <span class="pp-avatar" style="width:56px;height:56px;font-size:1.15rem">{{ $initials }}</span>
                <div>
                    <span class="pp-eyebrow">Supplier{{ $periodText ? ' · statement ' . $periodText : '' }}</span>
                    <h1>{{ $supplier->name }}</h1>
                    <p class="mb-0">
                        @if ($supplier->company)
                            <i class="fas fa-building mr-1"></i>{{ $supplier->company }}
                            <span class="mx-2 text-muted">&middot;</span>
                        @endif
                        @if ($supplier->phone)
                            <a href="tel:{{ $supplier->phone }}" class="text-reset"><i
                                    class="fas fa-phone-alt mr-1"></i>{{ $supplier->phone }}</a>
                        @endif
                        @if ($supplier->email)
                            <span class="mx-2 text-muted">&middot;</span><i
                                class="fas fa-envelope mr-1"></i>{{ $supplier->email }}
                        @endif
                        @if ($supplier->address)
                            <span class="mx-2 text-muted">&middot;</span><i
                                class="fas fa-map-marker-alt mr-1"></i>{{ $supplier->address }}
                        @endif
                    </p>
                </div>
            </div>
            <div class="pp-page-actions no-print">
                <a href="{{ route('supplier.index') }}" class="btn btn-default">
                    <i class="fas fa-arrow-left mr-1"></i> Suppliers
                </a>
                <button type="button" class="btn btn-default" onclick="window.print()">
                    <i class="fas fa-print mr-1"></i> Print
                </button>
                <a href="{{ route('supplier.item.export', array_merge(['id' => $supplier->guid], request()->only(['keyword', 'type', 'from_date', 'to_date']))) }}"
                    class="btn btn-default">
                    <i class="fas fa-file-csv mr-1"></i> Export
                </a>
                <a href="{{ route('supplier.item.create', $supplier->guid) }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> Add Item
                </a>
            </div>
        </div>

        @include('message')

        <!-- Account summary (all time) -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-primary">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Total purchases</span>
                        <span class="pp-stat-icon"><i class="fas fa-boxes"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($account['purchases']) }}</div>
                    <span class="pp-stat-link">{{ number_format($account['items_count']) }}
                        {{ Str::plural('item', $account['items_count']) }} bought</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-success">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Paid</span>
                        <span class="pp-stat-icon"><i class="fas fa-arrow-up"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($account['paid']) }}</div>
                    <span class="pp-stat-link">{{ number_format($account['payments_count']) }}
                        {{ Str::plural('payment', $account['payments_count']) }}</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat pp-tone-warning">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Discount</span>
                        <span class="pp-stat-icon"><i class="fas fa-percent"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($account['discount']) }}</div>
                    <span class="pp-stat-link">Given by the supplier</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="pp-stat {{ $balance > 0 ? 'pp-tone-danger' : 'pp-tone-success' }}">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">{{ $balance < 0 ? 'Paid in advance' : 'We owe' }}</span>
                        <span class="pp-stat-icon"><i class="fas fa-hand-holding-usd"></i></span>
                    </div>
                    <div class="pp-stat-value" style="{{ $balance > 0 ? 'color:var(--pp-danger)' : '' }}">
                        {{ money(abs($balance)) }}</div>
                    <span class="pp-stat-link no-print">
                        @if ($balance > 0)
                            <a href="#make-payment" class="text-reset">Make a payment <i
                                    class="fas fa-arrow-down"></i></a>
                        @elseif ($balance < 0)
                            Will be adjusted in the next purchase
                        @else
                            All paid up
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="card">
            <form action="" method="get" class="border-bottom no-print">
                <div class="card-body pb-0">
                    <div class="row">
                        <div class="col-xl-3 col-md-6">
                            <div class="mb-3">
                                <input type="text" name="keyword" class="form-control" placeholder="Search item"
                                    value="{{ Request::get('keyword') }}">
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-6">
                            <div class="mb-3">
                                <select name="type" class="form-control">
                                    <option value="">All types</option>
                                    @foreach (type() as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ (string) Request::get('type') === (string) $key ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4 col-6">
                            <div class="mb-3">
                                <input type="text" name="from_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="From date"
                                    value="{{ Request::get('from_date') }}">
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-4 col-6">
                            <div class="mb-3">
                                <input type="text" name="to_date" autocomplete="off"
                                    class="form-control js-filterdatepicker" placeholder="To date"
                                    value="{{ Request::get('to_date') }}">
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-4">
                            <div class="mb-3 d-flex" style="gap:.5rem">
                                <select name="sort" class="form-control" style="max-width:150px"
                                    onchange="this.form.submit()">
                                    <option value="">Newest first</option>
                                    <option value="oldest" {{ Request::get('sort') === 'oldest' ? 'selected' : '' }}>
                                        Oldest first</option>
                                </select>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                                <a href="{{ route('supplier.item', $supplier->guid) }}" class="btn btn-default">Reset</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <div class="card-header">
                <h3 class="card-title mb-0">Items bought{{ $periodText ? ' · ' . $periodText : '' }}</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Particular</th>
                            <th class="text-right">Pcs / Qty</th>
                            <th>Size</th>
                            <th class="text-right">Sq. ft</th>
                            <th class="text-right">Rate</th>
                            <th class="text-right">Amount</th>
                            <th class="text-right no-print" width="100">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td class="text-muted">{{ $items->firstItem() + $loop->index }}</td>
                                <td>{{ $item->created_at ? $item->created_at->format('d-m-Y') : '—' }}</td>
                                <td>
                                    @if ($item->type)
                                        <span class="badge {{ (string) $item->type === '1' ? 'badge-info' : 'badge-light' }}">{{ type($item->type) }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="font-weight-bold" style="white-space:normal">{{ $item->particular }}</td>
                                <td class="text-right">{{ $item->qty + 0 }}</td>
                                <td>{{ (float) $item->size_1 ? ($item->size_1 + 0) . ' × ' . ($item->size_2 + 0) : '—' }}</td>
                                <td class="text-right">{{ (float) $item->size_3 ? $item->size_3 + 0 : '—' }}</td>
                                <td class="text-right">{{ money($item->rate) }}</td>
                                <td class="text-right font-weight-bold">{{ money($item->amount) }}</td>
                                <td class="text-right no-print">
                                    <a href="{{ route('supplier.item.edit', ['guid' => $supplier->guid, 'itemGuid' => $item->guid]) }}"
                                        class="btn btn-sm btn-default" title="Edit"><i class="fas fa-pen"></i></a>
                                    <button type="button" class="btn btn-sm btn-default text-danger" title="Delete"
                                        onclick="deleteItem('{{ $item->guid }}')"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    @if ($filtersOn)
                                        No items match these filters.
                                    @else
                                        Nothing bought yet. <a href="{{ route('supplier.item.create', $supplier->guid) }}">Add
                                            the first item</a>.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($items->isNotEmpty())
                        <tfoot>
                            <tr>
                                <th></th>
                                <th colspan="3">{{ $filtersOn ? 'Total (filtered)' : 'Total' }} &middot;
                                    {{ number_format($itemTotals->items_count) }}
                                    {{ Str::plural('item', $itemTotals->items_count) }}</th>
                                <th class="text-right">{{ $itemTotals->qty + 0 }}</th>
                                <th colspan="3"></th>
                                <th class="text-right">{{ money($itemTotals->amount) }}</th>
                                <th class="no-print"></th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if ($items->hasPages())
                <div class="card-footer clearfix no-print">
                    {{ $items->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>

        <!-- Payments -->
        <div class="row" id="make-payment">
            <div class="col-lg-5 no-print">
                <form action="{{ route('supplier.item.payment') }}" method="post" id="pp-supplier-pay">
                    @csrf
                    <input type="hidden" value="{{ $supplier->id }}" name="supplier_id">
                    <div class="pp-panel pp-panel-auto">
                        <div class="pp-panel-head">
                            <span class="pp-stat-icon" style="background:var(--pp-danger-50);color:var(--pp-danger)"><i
                                    class="fas fa-rupee-sign"></i></span>
                            <div>
                                <h3>Make a payment</h3>
                                <small>Money paid to this supplier, or a discount they gave</small>
                            </div>
                        </div>
                        <div class="pp-panel-body">
                            <div class="pp-row"><span>Total purchases</span><strong>{{ money($account['purchases']) }}</strong>
                            </div>
                            <div class="pp-row"><span>Paid</span><strong>− {{ money($account['paid']) }}</strong></div>
                            <div class="pp-row"><span>Discount</span><strong>− {{ money($account['discount']) }}</strong>
                            </div>

                            <div class="row mt-3">
                                <div class="col-sm-6">
                                    <div class="mb-3">
                                        <label for="amount">Amount</label>
                                        <input type="number" min="0" step="0.01" name="amount" id="amount"
                                            value="{{ old('amount') }}"
                                            class="form-control @error('amount') is-invalid @enderror"
                                            placeholder="{{ $balance > 0 ? 'e.g. ' . $balance : 'Amount' }}">
                                        @error('amount')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="mb-3">
                                        <label for="discount">Discount</label>
                                        <input type="number" min="0" step="0.01" name="discount" id="discount"
                                            value="{{ old('discount') }}"
                                            class="form-control @error('discount') is-invalid @enderror"
                                            placeholder="0">
                                        @error('discount')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="d-block">Payment method <span class="text-danger">*</span></label>
                                <div class="btn-group btn-group-toggle w-100 pp-method" data-toggle="buttons">
                                    @foreach (['cash' => ['Cash', 'fa-money-bill-wave'], 'online' => ['Online', 'fa-mobile-alt']] as $m => [$label, $icon])
                                        <label class="btn btn-default {{ $method === $m ? 'active' : '' }}">
                                            <input type="radio" name="payment_method" value="{{ $m }}"
                                                autocomplete="off" {{ $method === $m ? 'checked' : '' }}>
                                            <i class="fas {{ $icon }} mr-1"></i> {{ $label }}
                                        </label>
                                    @endforeach
                                </div>
                                @error('payment_method')
                                    <p class="text-danger small mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            @if ($balance > 0)
                                <button type="button" class="btn btn-link btn-sm p-0" id="pay-full"
                                    data-amount="{{ $balance }}">Fill full balance ({{ money($balance) }})</button>
                            @endif
                        </div>
                        <div class="pp-panel-foot">
                            <span>{{ $balance < 0 ? 'Advance' : 'We owe' }}
                                <strong class="ml-1"
                                    style="color:{{ $balance > 0 ? 'var(--pp-danger)' : 'var(--pp-success)' }}">{{ money(abs($balance)) }}</strong></span>
                            <button type="submit" class="btn btn-success"><i class="fas fa-check mr-1"></i> Save
                                payment</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0">Payment history{{ $periodText ? ' · ' . $periodText : '' }}</h3>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover text-nowrap pp-report-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th class="text-right">Paid</th>
                                    <th class="text-right">Discount</th>
                                    <th>Method</th>
                                    <th width="50" class="no-print"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($itemDetails as $item)
                                    @php $m = strtolower((string) $item->payment_method); @endphp
                                    <tr>
                                        <td>{{ $item->created_at ? $item->created_at->format('d-m-Y') : '—' }}</td>
                                        <td class="text-right font-weight-bold">
                                            {{ (float) $item->amount > 0 ? money($item->amount) : '—' }}</td>
                                        <td class="text-right">
                                            {{ (float) $item->discount > 0 ? money($item->discount) : '—' }}</td>
                                        <td>
                                            @if ($m)
                                                <span class="badge {{ $m === 'online' ? 'badge-info' : 'badge-success' }}">{{ ucfirst($m) }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-right no-print">
                                            <button type="button" class="btn btn-sm btn-default text-danger"
                                                title="Delete payment" onclick="deleteItemDetail({{ $item->id }})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No payments
                                            {{ $periodText ? 'in this period' : 'yet' }}.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($itemDetails->isNotEmpty())
                                <tfoot>
                                    <tr>
                                        <th>Total</th>
                                        <th class="text-right">{{ money($itemDetails->sum('amount')) }}</th>
                                        <th class="text-right">{{ money($itemDetails->sum('discount')) }}</th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $('#pp-supplier-pay').on('change', '.pp-method input[type=radio]', function() {
            $(this).closest('.pp-method').find('label').removeClass('active');
            $(this).closest('label').addClass('active');
        });

        $('#pay-full').on('click', function() {
            $('#amount').val($(this).data('amount')).focus();
        });

        @if ($errors->any())
            document.getElementById('make-payment').scrollIntoView();
        @endif

        function reloadAfterDelete(url, message) {
            if (!confirm(message)) return;
            $.ajax({
                url: url,
                type: 'delete',
                dataType: 'json',
                success: function(response) {
                    if (response['status']) window.location.reload();
                }
            });
        }

        function deleteItem(guid) {
            reloadAfterDelete("{{ route('supplier.item.delete', 'GUID') }}".replace('GUID', guid),
                'Are you sure you want to delete this item?');
        }

        function deleteItemDetail(id) {
            reloadAfterDelete("{{ route('supplier.item.detail.delete', 'ID') }}".replace('ID', id),
                'Are you sure you want to delete this payment?');
        }
    </script>
@endsection
