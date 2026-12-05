{{-- Supplier form, shared by supplier/create and supplier/edit. Edit needs $supplier and $account. --}}
@php
    $editing = isset($supplier) && $supplier;
    $val = fn($field) => old($field, $editing ? $supplier->{$field} : '');
@endphp

<div class="container-fluid">
    <div class="pp-page-head">
        <div>
            <span class="pp-eyebrow">{{ $editing ? 'Supplier · added ' . ($supplier->created_at ? $supplier->created_at->format('d M Y') : '') : 'Suppliers' }}</span>
            <h1>{{ $editing ? 'Edit supplier' : 'New supplier' }}</h1>
            <p>{{ $editing ? 'Update the contact details for ' . $supplier->name . '.' : 'Add someone you buy flex, paper or printing work from.' }}</p>
        </div>
        <div class="pp-page-actions">
            @if ($editing)
                <a href="{{ route('supplier.item', $supplier->guid) }}" class="btn btn-default">
                    <i class="fas fa-boxes mr-1"></i> Items &amp; payments
                </a>
            @endif
            <a href="{{ route('supplier.index') }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i> Suppliers
            </a>
        </div>
    </div>

    @include('message')

    <div class="row">
        <div class="col-lg-7">
            <form action="{{ $editing ? route('supplier.update', $supplier->guid) : route('supplier.store') }}"
                method="post" id="pp-supplier-form" novalidate>
                @csrf
                <input type="hidden" name="after" value="" id="pp-after">
                <div class="card">
                    <div class="card-body pb-1">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name">Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" autocomplete="off"
                                        {{ $editing ? '' : 'autofocus' }}
                                        class="form-control @error('name') is-invalid @enderror"
                                        placeholder="Contact person or shop name" value="{{ $val('name') }}">
                                    @error('name')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone">Phone <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i
                                                    class="fas fa-phone"></i></span></div>
                                        <input type="tel" name="phone" id="phone" inputmode="numeric" autocomplete="off"
                                            class="form-control @error('phone') is-invalid @enderror"
                                            placeholder="10-digit mobile number" value="{{ $val('phone') }}">
                                        @error('phone')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="company">Company</label>
                                    <input type="text" name="company" id="company" autocomplete="off"
                                        class="form-control @error('company') is-invalid @enderror"
                                        placeholder="Firm or business name" value="{{ $val('company') }}">
                                    @error('company')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email">Email</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text"><i
                                                    class="fas fa-envelope"></i></span></div>
                                        <input type="email" name="email" id="email" autocomplete="off"
                                            class="form-control @error('email') is-invalid @enderror"
                                            placeholder="Optional" value="{{ $val('email') }}">
                                        @error('email')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="address">Address</label>
                                    <textarea name="address" id="address" rows="3"
                                        class="form-control @error('address') is-invalid @enderror"
                                        placeholder="Shop / office address">{{ $val('address') }}</textarea>
                                    @error('address')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check mr-1"></i> {{ $editing ? 'Update supplier' : 'Save supplier' }}
                        </button>
                        @unless ($editing)
                            <button type="submit" class="btn btn-default" data-after="item">
                                <i class="fas fa-plus mr-1"></i> Save &amp; add first item
                            </button>
                        @endunless
                        <a href="{{ route('supplier.index') }}" class="btn btn-link text-muted ml-auto">Cancel</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            @if ($editing)
                @php $balance = (float) $account['balance']; @endphp
                <div class="pp-panel pp-panel-auto">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-primary-50);color:var(--pp-primary)"><i
                                class="fas fa-file-invoice"></i></span>
                        <div>
                            <h3>Account</h3>
                            <small>{{ $account['items_count'] }} {{ Str::plural('item', $account['items_count']) }}
                                &middot; {{ $account['payments_count'] }}
                                {{ Str::plural('payment', $account['payments_count']) }}</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="pp-row"><span>Total purchases</span><strong>{{ money($account['purchases']) }}</strong></div>
                        <div class="pp-row"><span>Paid</span><strong>&minus; {{ money($account['paid']) }}</strong></div>
                        <div class="pp-row"><span>Discount</span><strong>&minus; {{ money($account['discount']) }}</strong></div>
                    </div>
                    <div class="pp-panel-foot">
                        <span>{{ $balance < 0 ? 'Paid in advance' : 'We owe' }}</span>
                        <strong style="color:{{ $balance > 0 ? 'var(--pp-danger)' : 'var(--pp-success)' }}">
                            {{ $balance == 0 ? 'Fully paid' : money(abs($balance)) }}</strong>
                    </div>
                </div>
                <p class="small text-muted mt-2 px-1">
                    <i class="fas fa-info-circle mr-1"></i> Changing the details here doesn't touch the items or
                    payments. To record a payment, open <a href="{{ route('supplier.item', $supplier->guid) }}#make-payment">Items
                        &amp; payments</a>.
                </p>
            @else
                <div class="pp-panel pp-panel-auto">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-info-50);color:var(--pp-info)"><i
                                class="fas fa-truck"></i></span>
                        <div>
                            <h3>Recently added</h3>
                            <small>Check the supplier isn't already here</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        @forelse ($recentSuppliers as $s)
                            <a href="{{ route('supplier.item', $s->guid) }}" class="pp-row text-reset">
                                <span>
                                    <strong>{{ $s->name }}</strong>
                                    @if ($s->company)
                                        <small class="text-muted">&middot; {{ $s->company }}</small>
                                    @endif
                                </span>
                                <small class="text-muted">{{ $s->phone }}</small>
                            </a>
                        @empty
                            <div class="pp-empty">No suppliers yet. This will be the first.</div>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function() {
            var $form = $('#pp-supplier-form');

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
