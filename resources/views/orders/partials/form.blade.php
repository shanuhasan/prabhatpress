{{--
    Walk-in order form, shared by orders/create and orders/edit.
    Edit needs: $order, $items, $paid, $orderDetail (payments).
--}}
@php
    $editing = isset($order) && $order;
    $val = fn($field, $default = '') => old($field, $editing ? $order->{$field} ?? $default : $default);
    $status = $val('status', 'Pending');
    $delivery = old('delivery_at', $editing && $order->delivery_at ? date('Y-m-d', strtotime($order->delivery_at)) : '');
    $discount = old('discount', $editing && (float) $order->discount > 0 ? rtrim(rtrim(number_format((float) $order->discount, 2, '.', ''), '0'), '.') : '');
    $method = old('payment_method', 'Cash');
    $paid = (float) ($paid ?? 0);
    $payable = $editing ? (float) $order->total_amount - (float) $order->discount : 0;
    $orderBalance = $payable - $paid;
@endphp

<div class="container-fluid">
    <div class="pp-page-head">
        <div>
            <span class="pp-eyebrow">{{ $editing ? 'Order · ' . ($order->created_at ? $order->created_at->format('d M Y') : '') : 'Walk-in order' }}</span>
            <h1>{{ $editing ? 'Edit order ' . $order->order_no : 'New order' }}</h1>
            <p>{{ $editing ? 'Change the order, or take a payment against it.' : 'Customer, items and any advance taken. The total adds up as you type.' }}
            </p>
        </div>
        <div class="pp-page-actions">
            <a href="{{ route('orders.index') }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i> Orders
            </a>
            @if ($editing)
                <a href="{{ route('orders.print', $order->id) }}" class="btn btn-default">
                    <i class="fas fa-print mr-1"></i> Print
                </a>
                <a href="{{ route('orders.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> New order
                </a>
            @endif
        </div>
    </div>

    @include('message')

    <form action="{{ $editing ? route('orders.update', $order->id) : route('orders.store') }}" method="post"
        id="pp-order-form">
        @csrf
        <input type="hidden" name="after" value="" id="pp-after">

        <div class="row">
            <div class="col-lg-8">
                <!-- Customer -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0"><i class="fas fa-user mr-2 text-muted"></i>Customer</h3>
                    </div>
                    <div class="card-body pb-1">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="customer_name">Name <span class="text-danger">*</span></label>
                                    <input type="text" name="customer_name" id="customer_name"
                                        {{ $editing ? '' : 'autofocus' }}
                                        class="form-control text-to-upper @error('customer_name') is-invalid @enderror"
                                        placeholder="Customer name" value="{{ $val('customer_name') }}">
                                    @error('customer_name')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone">Phone</label>
                                    <input type="text" name="phone" id="phone" inputmode="numeric"
                                        class="form-control only-number @error('phone') is-invalid @enderror"
                                        placeholder="Mobile number" value="{{ $val('phone') }}">
                                    @error('phone')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <!-- <div class="col-md-12">
                                <div class="mb-3">
                                    <label for="address">Address</label>
                                    <textarea name="address" id="address" rows="2" class="form-control text-to-upper"
                                        placeholder="Address (optional)">{{ $val('address') }}</textarea>
                                </div>
                            </div> -->
                        </div>
                    </div>
                </div>

                <!-- Order details -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0"><i class="fas fa-clipboard-list mr-2 text-muted"></i>Order details
                        </h3>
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
                                        <input type="text" name="order_no" id="order_no"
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
                            @include('orders.partials.items', ['items' => $editing ? $items : [], 'paid' => $paid])
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Payment -->
                <div class="pp-panel pp-panel-auto">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-success-50);color:var(--pp-success)"><i
                                class="fas fa-rupee-sign"></i></span>
                        <div>
                            <h3>{{ $editing ? 'Discount & payment' : 'Discount & advance' }}</h3>
                            <small>{{ $editing ? 'Leave amount empty if nothing was received now' : 'Leave advance empty if nothing was paid' }}</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="mb-3">
                            <label for="discount">Discount</label>
                            <input type="number" min="0" step="0.01" name="discount" id="discount"
                                class="form-control discount @error('discount') is-invalid @enderror"
                                placeholder="0" value="{{ $discount }}">
                            @error('discount')
                                <p class="invalid-feedback">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="advance_amount">{{ $editing ? 'Payment received now' : 'Advance' }}</label>
                            <input type="number" min="0" step="0.01" name="advance_amount" id="advance_amount"
                                class="form-control advance_amount @error('advance_amount') is-invalid @enderror"
                                placeholder="0" value="{{ old('advance_amount') }}">
                            @error('advance_amount')
                                <p class="invalid-feedback">{{ $message }}</p>
                            @enderror
                            @if ($editing && $orderBalance > 0)
                                <button type="button" class="btn btn-link btn-sm p-0 mt-1" id="pp-pay-full">Fill
                                    full balance</button>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="d-block">Payment method <span class="text-danger">*</span></label>
                            <div class="btn-group btn-group-toggle w-100 pp-method" data-toggle="buttons">
                                @foreach (['Cash' => 'fa-money-bill-wave', 'Online' => 'fa-mobile-alt'] as $m => $icon)
                                    <label class="btn btn-default {{ $method === $m ? 'active' : '' }}">
                                        <input type="radio" name="payment_method" value="{{ $m }}"
                                            autocomplete="off" {{ $method === $m ? 'checked' : '' }}>
                                        <i class="fas {{ $icon }} mr-1"></i> {{ $m }}
                                    </label>
                                @endforeach
                            </div>
                            @error('payment_method')
                                <p class="text-danger small mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-1 inAccount">
                            <label for="in_account">Account <span class="text-danger">*</span></label>
                            <select name="in_account" id="in_account"
                                class="form-control @error('in_account') is-invalid @enderror">
                                @foreach (getUsers() as $user)
                                    <option value="{{ $user->id }}"
                                        {{ (string) old('in_account') === (string) $user->id ? 'selected' : '' }}>
                                        {{ $user->name }}</option>
                                @endforeach
                            </select>
                            @error('in_account')
                                <p class="invalid-feedback">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="pp-panel-foot d-block">
                        @if ($editing)
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-check mr-1"></i> Update order
                            </button>
                        @else
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-check mr-1"></i> Create order
                            </button>
                            <button type="submit" class="btn btn-default btn-block" data-after="print">
                                <i class="fas fa-print mr-1"></i> Create &amp; print slip
                            </button>
                        @endif
                        <a href="{{ route('orders.index') }}" class="btn btn-link btn-block text-muted">Cancel</a>
                    </div>
                </div>

                @if ($editing)
                    <!-- Payments -->
                    <div class="pp-panel pp-panel-auto">
                        <div class="pp-panel-head">
                            <span class="pp-stat-icon" style="background:var(--pp-info-50);color:var(--pp-info)"><i
                                    class="fas fa-history"></i></span>
                            <div>
                                <h3>Payments received</h3>
                                <small>{{ $orderDetail->count() }} {{ Str::plural('payment', $orderDetail->count()) }}
                                    for this order</small>
                            </div>
                        </div>
                        <div class="pp-panel-body">
                            @forelse ($orderDetail as $item)
                                <div class="pp-row pp-pay-row">
                                    <span>
                                        <span class="pp-pay-when"><i class="pp-dot"
                                                style="background:{{ $item->payment_method === 'Online' ? 'var(--pp-info)' : 'var(--pp-success)' }}"></i>
                                            {{ $item->created_at ? $item->created_at->format('d-m-Y') : '—' }}</span>
                                        <small>{{ $item->payment_method }}{{ $item->in_account ? ' · ' . getUserName($item->in_account) : '' }}
                                            &middot; by {{ getUserName($item->updated_by) }}</small>
                                    </span>
                                    <span class="d-flex align-items-center" style="gap:.5rem">
                                        <strong>{{ money($item->amount) }}</strong>
                                        <button type="button" class="btn btn-sm btn-default text-danger"
                                            title="Delete payment" onclick="deleteOrderItem({{ $item->id }})">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </span>
                                </div>
                            @empty
                                <div class="pp-empty">No payment received yet.</div>
                            @endforelse
                            <div class="pp-row"><span>Order total</span><strong>{{ money($order->total_amount) }}</strong>
                            </div>
                            @if ((float) $order->discount > 0)
                                <div class="pp-row"><span>Discount</span><strong>− {{ money($order->discount) }}</strong>
                                </div>
                            @endif
                            <div class="pp-row"><span>Received</span><strong>− {{ money($paid) }}</strong></div>
                        </div>
                        <div class="pp-panel-foot">
                            <span>{{ $orderBalance < 0 ? 'Paid extra' : 'Balance' }}</span>
                            <strong
                                style="color:{{ $orderBalance > 0 ? 'var(--pp-danger)' : 'var(--pp-success)' }}">{{ money(abs($orderBalance)) }}</strong>
                        </div>
                    </div>

                    <div class="pp-panel pp-panel-auto">
                        <div class="pp-panel-body">
                            <div class="pp-row"><span>Created by</span>
                                <strong>{{ $order->created_by ? getUserName($order->created_by) : '—' }}</strong></div>
                            @if ($order->updated_by)
                                <div class="pp-row"><span>Last updated</span>
                                    <strong>{{ getUserName($order->updated_by) }} ·
                                        {{ $order->updated_at ? $order->updated_at->format('d-m-Y') : '' }}</strong></div>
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
        (function() {
            var $form = $('#pp-order-form');

            function syncMethod() {
                var online = $form.find('input[name=payment_method]:checked').val() === 'Online';
                $form.find('.inAccount').toggle(online);
            }
            $form.on('change', 'input[name=payment_method]', function() {
                $form.find('.pp-method label').removeClass('active');
                $(this).closest('label').addClass('active');
                syncMethod();
            });
            syncMethod();

            $('.pp-quick-dates').on('click', '[data-date]', function() {
                $('#delivery_at').val($(this).data('date')).trigger('change');
            });

            $('#pp-pay-full').on('click', function() {
                var text = $('.pp-sum-payable').text() || '';
                var payable = parseFloat(text.replace(/[^0-9.\-]/g, '')) || 0;
                var due = Math.max(0, Math.round((payable - {{ $paid }}) * 100) / 100);
                $('#advance_amount').val(due).trigger('input').focus();
            });

            // which button was pressed (Create vs Create & print)
            $form.on('click', 'button[type=submit]', function() {
                $('#pp-after').val($(this).data('after') || '');
            });

            // stop double submits
            $form.on('submit', function() {
                $(this).find('button[type=submit]').prop('disabled', true);
            });

            @if ($errors->any())
                var $err = $form.find('.is-invalid, .pp-qi-note, .alert-danger').first();
                if ($err.length) $('html, body').animate({ scrollTop: $err.offset().top - 120 }, 200);
            @endif
        })();

        function deleteOrderItem(id) {
            if (!confirm('Are you sure you want to delete this payment?')) return;
            $.ajax({
                url: "{{ route('orders.item.delete', 'ID') }}".replace('ID', id),
                type: 'delete',
                dataType: 'json',
                success: function(response) {
                    if (response['status']) window.location.reload();
                }
            });
        }
    </script>
@endpush
