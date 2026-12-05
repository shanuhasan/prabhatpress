{{-- Sale form, shared by sales/create and sales/edit. Edit needs $sale. --}}
@php
    $editing = isset($sale) && $sale;
    $method = old('payment_method', $editing ? $sale->payment_method ?: 'Cash' : 'Cash');
    $account = old('in_account', $editing ? $sale->in_account : null);
    $amount = old('amount', $editing ? rtrim(rtrim(number_format((float) $sale->amount, 2, '.', ''), '0'), '.') : '');
@endphp

<div class="container-fluid">
    <div class="pp-page-head">
        <div>
            <span class="pp-eyebrow">{{ $editing ? 'Sale · ' . ($sale->created_at ? $sale->created_at->format('d M Y, h:i A') : '') : now()->format('l, d M Y') }}</span>
            <h1>{{ $editing ? 'Edit sale' : 'Add sale' }}</h1>
            <p>{{ $editing ? 'Fix the details of this sale.' : 'Record money received at the counter without an order.' }}</p>
        </div>
        <div class="pp-page-actions">
            <a href="{{ route('sale.index') }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i> Sales
            </a>
        </div>
    </div>

    @include('message')

    <div class="row">
        <div class="col-lg-7">
            <form action="{{ $editing ? route('sale.update', $sale->id) : route('sale.store') }}" method="post"
                id="pp-sale-form">
                @csrf
                <input type="hidden" name="after" value="" id="pp-after">
                <div class="card">
                    <div class="card-body pb-1">
                        <div class="mb-3">
                            <label for="particular">What was sold <span class="text-danger">*</span></label>
                            <input type="text" name="particular" id="particular" list="pp-sale-suggestions"
                                autocomplete="off" {{ $editing ? '' : 'autofocus' }}
                                class="form-control text-to-upper @error('particular') is-invalid @enderror"
                                placeholder="e.g. PHOTOCOPY, LAMINATION" value="{{ old('particular', $editing ? $sale->particular : '') }}">
                            <datalist id="pp-sale-suggestions">
                                @foreach ($suggestions as $s)
                                    <option value="{{ $s }}"></option>
                                @endforeach
                            </datalist>
                            @error('particular')
                                <p class="invalid-feedback">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="amount">Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">₹</span></div>
                                <input type="number" min="0" step="0.01" name="amount" id="amount"
                                    class="form-control form-control-lg @error('amount') is-invalid @enderror"
                                    placeholder="0" value="{{ $amount }}">
                                @error('amount')
                                    <p class="invalid-feedback">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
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
                            </div>
                            <div class="col-md-6 inAccount">
                                <div class="mb-3">
                                    <label for="in_account">Account <span class="text-danger">*</span></label>
                                    <select name="in_account" id="in_account"
                                        class="form-control @error('in_account') is-invalid @enderror">
                                        @foreach (getUsers() as $user)
                                            <option value="{{ $user->id }}"
                                                {{ (string) $account === (string) $user->id ? 'selected' : '' }}>
                                                {{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('in_account')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check mr-1"></i> {{ $editing ? 'Update sale' : 'Save sale' }}
                        </button>
                        @unless ($editing)
                            <button type="submit" class="btn btn-default" data-after="another">
                                <i class="fas fa-plus mr-1"></i> Save &amp; add another
                            </button>
                        @endunless
                        <a href="{{ route('sale.index') }}" class="btn btn-link text-muted ml-auto">Cancel</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="pp-panel pp-panel-auto">
                <div class="pp-panel-head">
                    <span class="pp-stat-icon" style="background:var(--pp-success-50);color:var(--pp-success)"><i
                            class="fas fa-cash-register"></i></span>
                    <div>
                        <h3>Today's sales</h3>
                        <small>{{ $todayCount }} {{ Str::plural('sale', $todayCount) }} &middot; cash
                            {{ money($todayCash) }} &middot; online {{ money($todayOnline) }}</small>
                    </div>
                </div>
                <div class="pp-panel-body">
                    @forelse ($recentSales as $r)
                        <div class="pp-row">
                            <span>
                                <i class="pp-dot"
                                    style="background:{{ $r->payment_method === 'Online' ? 'var(--pp-info)' : 'var(--pp-success)' }}"></i>
                                {{ $r->particular ?: '—' }}
                                <small class="text-muted">{{ $r->created_at ? $r->created_at->format('h:i A') : '' }}</small>
                            </span>
                            <strong>{{ money($r->amount) }}</strong>
                        </div>
                    @empty
                        <div class="pp-empty">No sales yet today.</div>
                    @endforelse
                </div>
                <div class="pp-panel-foot">
                    <span>Total today</span>
                    <strong style="color:var(--pp-success)">{{ money($todayTotal) }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function() {
            var $form = $('#pp-sale-form');

            function syncMethod() {
                $form.find('.inAccount').toggle($form.find('input[name=payment_method]:checked').val() === 'Online');
            }
            $form.on('change', 'input[name=payment_method]', function() {
                $form.find('.pp-method label').removeClass('active');
                $(this).closest('label').addClass('active');
                syncMethod();
            });
            syncMethod();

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
