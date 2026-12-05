{{-- Supplier item form, shared by supplier/item-create and supplier/item-edit. Edit needs $item. --}}
@php
    $editing = isset($item) && $item;
    $type = (string) old('type', $editing ? $item->type : '1');
    $val = fn($field, $default = '') => old($field, $editing ? $item->{$field} : $default);
    // decimal columns come back as "12.50" / "10.00"; show 12.5 / 10
    $num = fn($field) => is_numeric($v = $val($field)) ? $v + 0 : $v;
    // the balance already includes this item when editing
    $baseBalance = (float) $account['balance'] - ($editing ? (float) $item->amount : 0);
    $back = route('supplier.item', $supplier->guid);
@endphp

<div class="container-fluid">
    <div class="pp-page-head">
        <div>
            <span class="pp-eyebrow">{{ $supplier->name }}{{ $supplier->company ? ' · ' . $supplier->company : '' }}</span>
            <h1>{{ $editing ? 'Edit item' : 'Add item' }}</h1>
            <p>{{ $editing ? 'Fix the details of this purchase.' . ($item->created_at ? ' Bought on ' . $item->created_at->format('d M Y') . '.' : '') : 'Record something bought from this supplier.' }}</p>
        </div>
        <div class="pp-page-actions">
            <a href="{{ $back }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i> Items &amp; payments
            </a>
        </div>
    </div>

    @include('message')

    <div class="row">
        <div class="col-lg-7">
            <form action="{{ $editing ? route('supplier.item.update', $item->guid) : route('supplier.item.store') }}"
                method="post" id="pp-item-form" novalidate>
                @csrf
                <input type="hidden" name="guid" value="{{ $supplier->guid }}">
                <input type="hidden" name="after" value="" id="pp-after">
                <div class="card">
                    <div class="card-body pb-1">
                        <div class="mb-3">
                            <label class="d-block">Type <span class="text-danger">*</span></label>
                            <div class="btn-group btn-group-toggle w-100 pp-method" data-toggle="buttons">
                                @foreach (type() as $key => $label)
                                    <label class="btn btn-default {{ $type === (string) $key ? 'active' : '' }}">
                                        <input type="radio" name="type" value="{{ $key }}" autocomplete="off"
                                            {{ $type === (string) $key ? 'checked' : '' }}>
                                        <i class="fas {{ $key == 1 ? 'fa-ruler-combined' : 'fa-box' }} mr-1"></i>
                                        {{ $label }}
                                        <small class="d-none d-sm-inline text-muted ml-1">{{ $key == 1 ? '(per sq. ft)' : '(per piece)' }}</small>
                                    </label>
                                @endforeach
                            </div>
                            @error('type')
                                <p class="text-danger small mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="particular">What was bought <span class="text-danger">*</span></label>
                            <input type="text" name="particular" id="particular" list="pp-item-suggestions"
                                autocomplete="off" {{ $editing ? '' : 'autofocus' }}
                                class="form-control text-to-upper @error('particular') is-invalid @enderror"
                                placeholder="e.g. STAR FLEX, VINYL, VISITING CARDS" value="{{ $val('particular') }}">
                            <datalist id="pp-item-suggestions">
                                @foreach ($suggestions as $s)
                                    <option value="{{ $s }}"></option>
                                @endforeach
                            </datalist>
                            @error('particular')
                                <p class="invalid-feedback">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-4 col-6">
                                <div class="mb-3">
                                    <label for="qty">Pieces <span class="text-danger">*</span></label>
                                    <input type="number" min="1" step="1" name="qty" id="qty" inputmode="numeric"
                                        class="form-control @error('qty') is-invalid @enderror" placeholder="1"
                                        value="{{ $val('qty', 1) }}">
                                    @error('qty')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-8 pp-flex-only">
                                <div class="mb-3">
                                    <label for="size_1">Size in feet (width &times; height) <span
                                            class="text-danger">*</span></label>
                                    <div class="d-flex align-items-start" style="gap:.5rem">
                                        <div class="flex-fill">
                                            <input type="number" min="0" step="0.01" name="size_1" id="size_1"
                                                inputmode="decimal" placeholder="Width"
                                                class="form-control @error('size_1') is-invalid @enderror"
                                                value="{{ $num('size_1') }}">
                                            @error('size_1')
                                                <p class="invalid-feedback">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <span class="pt-2 text-muted font-weight-bold">&times;</span>
                                        <div class="flex-fill">
                                            <input type="number" min="0" step="0.01" name="size_2" id="size_2"
                                                inputmode="decimal" placeholder="Height"
                                                class="form-control @error('size_2') is-invalid @enderror"
                                                value="{{ $num('size_2') }}">
                                            @error('size_2')
                                                <p class="invalid-feedback">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-6">
                                <div class="mb-3">
                                    <label for="rate"><span id="pp-rate-label">Rate</span> <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">₹</span></div>
                                        <input type="number" min="0" step="0.01" name="rate" id="rate" inputmode="decimal"
                                            class="form-control @error('rate') is-invalid @enderror" placeholder="0"
                                            value="{{ $num('rate') }}">
                                        @error('rate')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pp-calc mb-3">
                            <div>
                                <span class="pp-eyebrow mb-1 d-block">Amount</span>
                                <small class="text-muted" id="pp-calc-detail">&nbsp;</small>
                            </div>
                            <strong id="pp-calc-amount">₹0</strong>
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check mr-1"></i> {{ $editing ? 'Update item' : 'Save item' }}
                        </button>
                        @unless ($editing)
                            <button type="submit" class="btn btn-default" data-after="another">
                                <i class="fas fa-plus mr-1"></i> Save &amp; add another
                            </button>
                        @endunless
                        <a href="{{ $back }}" class="btn btn-link text-muted ml-auto">Cancel</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="pp-panel pp-panel-auto">
                <div class="pp-panel-head">
                    <span class="pp-stat-icon" style="background:var(--pp-primary-50);color:var(--pp-primary)"><i
                            class="fas fa-file-invoice"></i></span>
                    <div>
                        <h3>{{ $supplier->name }}</h3>
                        <small>{{ $supplier->phone }} &middot; {{ $account['items_count'] }}
                            {{ Str::plural('item', $account['items_count']) }} bought</small>
                    </div>
                </div>
                <div class="pp-panel-body">
                    <div class="pp-row">
                        <span>{{ $editing ? 'We owe, without this item' : 'We owe now' }}</span>
                        <strong>{{ money($baseBalance) }}</strong>
                    </div>
                    <div class="pp-row">
                        <span>{{ $editing ? 'This item' : 'Plus this item' }}</span>
                        <strong id="pp-side-amount">+ ₹0</strong>
                    </div>
                </div>
                <div class="pp-panel-foot">
                    <span>We'll owe</span>
                    <strong style="color:var(--pp-danger)" id="pp-side-total">{{ money($baseBalance) }}</strong>
                </div>
            </div>

            <div class="pp-panel pp-panel-auto mt-3">
                <div class="pp-panel-head">
                    <span class="pp-stat-icon" style="background:var(--pp-info-50);color:var(--pp-info)"><i
                            class="fas fa-history"></i></span>
                    <div>
                        <h3>{{ $editing ? 'Other recent items' : 'Recent items' }}</h3>
                        <small>From this supplier</small>
                    </div>
                </div>
                <div class="pp-panel-body">
                    @forelse ($recentItems as $r)
                        <div class="pp-row pp-pay-row">
                            <span>
                                <strong>{{ $r->particular }}</strong>
                                <small class="text-muted">
                                    {{ $r->created_at ? $r->created_at->format('d-m-Y') : '' }} &middot;
                                    @if ($r->type == 1 && $r->size_1)
                                        {{ $r->size_1 + 0 }} &times; {{ $r->size_2 + 0 }} ft &middot;
                                    @endif
                                    {{ $r->qty }} pcs &middot; ₹{{ $r->rate + 0 }}{{ $r->type == 1 ? '/sq. ft' : '' }}
                                </small>
                            </span>
                            <strong>{{ money($r->amount) }}</strong>
                        </div>
                    @empty
                        <div class="pp-empty">Nothing bought from this supplier yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function() {
            var $form = $('#pp-item-form');
            var base = {{ json_encode($baseBalance) }};

            function rupees(n) {
                // like money(): whole rupees without decimals, otherwise always 2 (₹7.50)
                var d = Math.round(n * 100) % 100 ? 2 : 0;
                return '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: d, maximumFractionDigits: d });
            }

            function num(sel) {
                return parseFloat($form.find(sel).val()) || 0;
            }

            // same rounding as the server: 2 decimals
            function r2(n) {
                return Math.round((n + Number.EPSILON) * 100) / 100;
            }

            function recalc() {
                var flex = $form.find('input[name=type]:checked').val() === '1';
                var qty = Math.floor(num('#qty')), w = num('#size_1'), h = num('#size_2'), rate = num('#rate');
                var amount, detail;

                $form.find('.pp-flex-only').toggle(flex);
                $('#pp-rate-label').text(flex ? 'Rate per sq. ft' : 'Rate per piece');

                if (flex) {
                    var sqft = r2(w * h * qty);
                    amount = r2(sqft * rate);
                    detail = (w || '?') + ' × ' + (h || '?') + ' ft × ' + qty + ' pcs = ' + sqft.toLocaleString('en-IN', { maximumFractionDigits: 2 }) + ' sq. ft × ' + rupees(rate);
                } else {
                    amount = r2(qty * rate);
                    detail = qty + ' pcs × ' + rupees(rate);
                }

                $('#pp-calc-amount').text(rupees(amount));
                $('#pp-calc-detail').text(detail);
                $('#pp-side-amount').text('+ ' + rupees(amount));
                $('#pp-side-total').text(rupees(r2(base + amount)));
            }

            $form.on('change', 'input[name=type]', function() {
                $form.find('.pp-method label').removeClass('active');
                $(this).closest('label').addClass('active');
                recalc();
            });
            $form.on('input change', '#qty, #size_1, #size_2, #rate', recalc);
            recalc();

            $form.on('click', 'button[type=submit]', function() {
                $('#pp-after').val($(this).data('after') || '');
            });
            $form.on('submit', function() {
                $(this).find('button[type=submit]').prop('disabled', true);
            });

            @if ($errors->any())
                $form.find('.is-invalid').first().focus();
            @endif
        })();
    </script>
@endpush
