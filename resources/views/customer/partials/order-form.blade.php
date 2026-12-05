{{--
    Customer order form, shared by customer/order-create and customer/order-edit.
    Needs: $customer, $account (accountSummary), optional $order + $items (edit).
--}}
@php
    $editing = isset($order) && $order;
    $ordersUrl = route('customer.order', $customer->id);
    $status = old('status', $editing ? $order->status : 'Pending');
    $delivery = old('delivery_at', $editing && $order->delivery_at ? date('Y-m-d', strtotime($order->delivery_at)) : '');
    $balance = (float) $account['balance'];
    $initials = collect(preg_split('/\s+/', trim($customer->name)))->filter()->take(2)
        ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div class="container-fluid">
    <div class="pp-page-head">
        <div>
            <span class="pp-eyebrow">{{ $customer->name }}{{ $customer->company ? ' · ' . $customer->company : '' }}</span>
            <h1>{{ $editing ? 'Edit order ' . $order->order_no : 'New order' }}</h1>
            <p>{{ $editing ? 'Change the items, delivery date or status.' : 'Add the items for this customer\'s order. The total adds up as you type.' }}
            </p>
        </div>
        <div class="pp-page-actions">
            <a href="{{ $ordersUrl }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i> Customer orders
            </a>
            @if ($editing)
                <a href="{{ route('orders.print', $order->id) }}" class="btn btn-default">
                    <i class="fas fa-print mr-1"></i> Print
                </a>
            @endif
        </div>
    </div>

    @include('message')

    <form action="{{ $editing ? route('customer.orders.update', $order->id) : route('customer.orders.store') }}"
        method="post" id="pp-customer-order-form">
        @csrf
        <input type="hidden" name="customer_id" value="{{ $customer->id }}">

        <div class="row">
            <div class="col-lg-8">
                <!-- Order details -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0">Order details</h3>
                    </div>
                    <div class="card-body pb-1">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="order_no">Order no. <span class="text-danger">*</span></label>
                                    @if ($editing)
                                        <input type="text" id="order_no" class="form-control" readonly
                                            value="{{ $order->order_no }}" title="Order no. can't be changed">
                                    @else
                                        <input type="text" name="order_no" id="order_no" autofocus
                                            class="form-control text-to-upper @error('order_no') is-invalid @enderror"
                                            placeholder="e.g. 1024" value="{{ old('order_no') }}">
                                        @error('order_no')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="delivery_at">Delivery date</label>
                                    <input type="text" name="delivery_at" id="delivery_at" autocomplete="off"
                                        class="form-control js-datepicker @error('delivery_at') is-invalid @enderror"
                                        placeholder="Select date" value="{{ $delivery }}">
                                    @error('delivery_at')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                    <div class="pp-quick-dates mt-1">
                                        @foreach ([3 => '+3 days', 7 => '+1 week', 15 => '+15 days'] as $days => $label)
                                            <button type="button" class="btn btn-link btn-sm p-0 mr-2"
                                                data-date="{{ now()->addDays($days)->format('Y-m-d') }}">{{ $label }}</button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="status">Status <span class="text-danger">*</span></label>
                                    <select name="status" id="status"
                                        class="form-control @error('status') is-invalid @enderror">
                                        @foreach (statusList() as $key => $label)
                                            <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>
                                                {{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('status')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Items -->
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            @include('orders.partials.items', ['items' => $editing ? $items : []])
                        </div>
                    </div>
                    <div class="card-footer d-flex align-items-center justify-content-between flex-wrap"
                        style="gap:.5rem">
                        <small class="text-muted">Payments and discounts for this customer are recorded on the
                            customer orders page.</small>
                        <div>
                            <a href="{{ $ordersUrl }}" class="btn btn-default mr-1">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check mr-1"></i> {{ $editing ? 'Update order' : 'Create order' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Customer -->
                <div class="pp-panel pp-panel-auto">
                    <div class="pp-panel-head">
                        <span class="pp-avatar" style="width:44px;height:44px">{{ $initials }}</span>
                        <div>
                            <h3>{{ $customer->name }}</h3>
                            <small>
                                {{ $customer->company ?: 'Customer' }}
                                @if ($customer->phone)
                                    &middot; <a href="tel:{{ $customer->phone }}"
                                        class="text-reset">{{ $customer->phone }}</a>
                                @endif
                            </small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="pp-row"><span>Orders</span><strong>{{ number_format($account['orders_count']) }}</strong>
                        </div>
                        <div class="pp-row"><span>Total orders</span><strong>{{ money($account['orders']) }}</strong>
                        </div>
                        <div class="pp-row"><span>Discount</span><strong>{{ money($account['discount']) }}</strong></div>
                        <div class="pp-row"><span>Received</span><strong>{{ money($account['paid']) }}</strong></div>
                    </div>
                    <div class="pp-panel-foot">
                        <span>{{ $balance < 0 ? 'Advance' : 'Current balance' }}</span>
                        <strong style="color:{{ $balance > 0 ? 'var(--pp-danger)' : 'var(--pp-success)' }}">
                            {{ money(abs($balance)) }}</strong>
                    </div>
                </div>

                @if ($editing)
                    <!-- Order info -->
                    <div class="pp-panel pp-panel-auto">
                        <div class="pp-panel-head">
                            <span class="pp-stat-icon"
                                style="background:var(--pp-info-50);color:var(--pp-info)"><i
                                    class="fas fa-info"></i></span>
                            <div>
                                <h3>Order info</h3>
                                <small>History of this order</small>
                            </div>
                        </div>
                        <div class="pp-panel-body">
                            <div class="pp-row"><span>Created</span>
                                <strong>{{ $order->created_at ? $order->created_at->format('d-m-Y h:i A') : '—' }}</strong>
                            </div>
                            <div class="pp-row"><span>Created by</span>
                                <strong>{{ $order->created_by ? getUserName($order->created_by) : '—' }}</strong></div>
                            @if ($order->updated_by)
                                <div class="pp-row"><span>Last updated</span>
                                    <strong>{{ $order->updated_at ? $order->updated_at->format('d-m-Y h:i A') : '—' }}</strong>
                                </div>
                                <div class="pp-row"><span>Updated by</span>
                                    <strong>{{ getUserName($order->updated_by) }}</strong></div>
                            @endif
                            @if ((float) $order->discount > 0)
                                <div class="pp-row"><span>Order discount</span>
                                    <strong>{{ money($order->discount) }}</strong></div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </form>
</div>

@push('scripts')
    <script>
        $('.pp-quick-dates').on('click', '[data-date]', function() {
            $('#delivery_at').val($(this).data('date')).trigger('change');
        });

        // stop double submits
        $('#pp-customer-order-form').on('submit', function() {
            $(this).find('button[type=submit]').prop('disabled', true)
                .html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving…');
        });
    </script>
@endpush
