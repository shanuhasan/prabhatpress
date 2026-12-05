{{-- Item page, shared by items/create and items/edit. Edit has $item->exists, $usage and $otherTexts. --}}
@php
    $editing = $item->exists;
    $status = (string) old('status', $item->status ?? 1);
    $rateValue = old('rate', $item->rate !== null ? rtrim(rtrim(number_format($item->rate, 2, '.', ''), '0'), '.') : '');
    $avgRate = $editing && $usage->total_qty > 0 ? round($usage->total_amount / $usage->total_qty, 2) : null;
@endphp

<div class="container-fluid">
    <div class="pp-page-head">
        <div>
            <span class="pp-eyebrow">{{ $editing ? 'Item · added ' . ($item->created_at ? $item->created_at->format('d M Y') : '') : 'Items / Particulars' }}</span>
            <h1>{{ $editing ? 'Edit item' : 'New item' }}</h1>
            <p>{{ $editing ? 'Change the name, default rate or whether it shows on new orders.' : 'Add something you sell, so it can be picked on orders.' }}</p>
        </div>
        <div class="pp-page-actions">
            @if ($editing && $usage->orders_count)
                <a href="{{ route('report.items', ['keyword' => $item->name, 'year' => 'all']) }}" class="btn btn-default">
                    <i class="fas fa-chart-bar mr-1"></i> In item report
                </a>
            @endif
            <a href="{{ route('items.index') }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i> Items
            </a>
        </div>
    </div>

    @include('message')

    <div class="row">
        <div class="col-lg-7">
            <form action="{{ $editing ? route('items.update', $item->id) : route('items.store') }}" method="post"
                id="pp-item-form" novalidate>
                @csrf
                <input type="hidden" name="after" value="" id="pp-after">
                <div class="card">
                    <div class="card-body pb-1">
                        <div class="mb-3">
                            <label for="name">Item / particular name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" maxlength="255" autocomplete="off"
                                {{ $editing ? '' : 'autofocus' }} value="{{ old('name', $item->name) }}"
                                placeholder="e.g. VISITING CARD, SHADI CARD, FLEX"
                                class="form-control form-control-lg text-to-upper @error('name') is-invalid @enderror">
                            @error('name')
                                <p class="invalid-feedback">{{ $message }}</p>
                            @enderror
                            <p class="small mt-1 mb-0" id="pp-name-hint" style="display:none"></p>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="rate">Default rate <small class="text-muted">(per qty)</small></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">₹</span></div>
                                        <input type="number" name="rate" id="rate" min="0" step="0.01"
                                            inputmode="decimal" value="{{ $rateValue }}" placeholder="Optional"
                                            class="form-control @error('rate') is-invalid @enderror">
                                        @error('rate')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <small class="text-muted d-block mt-1">
                                        If set, picking this item on an order fills Amount = rate &times; qty.
                                        @if ($avgRate !== null && (float) $avgRate !== (float) $item->rate)
                                            <br>Charged on average: <strong>{{ money($avgRate) }}</strong>
                                            <a href="#" class="ml-1" id="pp-use-avg"
                                                data-rate="{{ $avgRate }}">use this</a>
                                        @endif
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="d-block">Status <span class="text-danger">*</span></label>
                                    <div class="btn-group btn-group-toggle w-100 pp-method" data-toggle="buttons">
                                        @foreach (['1' => ['Active', 'fa-check-circle'], '0' => ['Inactive', 'fa-eye-slash']] as $value => [$label, $icon])
                                            <label class="btn btn-default {{ $status === (string) $value ? 'active' : '' }}">
                                                <input type="radio" name="status" value="{{ $value }}"
                                                    autocomplete="off" {{ $status === (string) $value ? 'checked' : '' }}>
                                                <i class="fas {{ $icon }} mr-1"></i> {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('status')
                                        <p class="text-danger small mt-1">{{ $message }}</p>
                                    @enderror
                                    <small class="text-muted d-block mt-1" id="pp-status-hint"></small>
                                </div>
                            </div>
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
                        <a href="{{ route('items.index') }}" class="btn btn-link text-muted ml-auto">Cancel</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            @if ($editing)
                <div class="pp-panel pp-panel-auto">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-primary-50);color:var(--pp-primary)"><i
                                class="fas fa-chart-line"></i></span>
                        <div>
                            <h3>Sales so far</h3>
                            <small>
                                @if ($usage->orders_count)
                                    Since {{ \Carbon\Carbon::parse($usage->first_ordered)->format('d M Y') }}, all orders
                                @else
                                    Not on any order yet
                                @endif
                            </small>
                        </div>
                    </div>
                    @if ($usage->orders_count)
                        <div class="pp-panel-body">
                            <a href="{{ route('orders.index', ['search' => $item->name]) }}" class="pp-row text-reset">
                                <span>Orders</span><strong>{{ number_format($usage->orders_count) }} <i
                                        class="fas fa-arrow-right small text-muted"></i></strong>
                            </a>
                            <div class="pp-row"><span>Qty</span><strong>{{ number_format($usage->total_qty) }}</strong></div>
                            <div class="pp-row"><span>Average per qty</span><strong>{{ $avgRate !== null ? money($avgRate) : '—' }}</strong></div>
                            <div class="pp-row"><span>Last ordered</span>
                                <strong>{{ \Carbon\Carbon::parse($usage->last_ordered)->format('d-m-Y') }}
                                    <small class="text-muted font-weight-normal">({{ \Carbon\Carbon::parse($usage->last_ordered)->diffForHumans() }})</small></strong>
                            </div>
                        </div>
                        <div class="pp-panel-foot">
                            <span>Sold</span>
                            <strong style="color:var(--pp-success)">{{ money($usage->total_amount) }}</strong>
                        </div>
                    @else
                        <div class="pp-panel-body">
                            <div class="pp-empty">Once this item is picked on an order, its sales show here.</div>
                        </div>
                    @endif
                </div>

                <div class="pp-note mt-3 d-block">
                    <i class="fas fa-info-circle mr-1"></i>
                    <strong>Renaming</strong> changes the name in this list, on new orders and in the item report.
                    Orders already saved keep the text they were saved with.
                    @if ($otherTexts->isNotEmpty())
                        <div class="small text-muted mt-1">Saved on old orders as:
                            {{ $otherTexts->implode(', ') }}</div>
                    @endif
                </div>
            @else
                <div class="pp-panel pp-panel-auto">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-info-50);color:var(--pp-info)"><i
                                class="fas fa-history"></i></span>
                        <div>
                            <h3>Recently added</h3>
                            <small>{{ count($existingNames) }} {{ Str::plural('item', count($existingNames)) }} in the list</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        @forelse ($recentItems as $r)
                            <a href="{{ route('items.edit', $r->id) }}" class="pp-row text-reset">
                                <span><strong>{{ $r->name }}</strong>
                                    @if ($r->status != 1)
                                        <small class="text-muted">&middot; inactive</small>
                                    @endif
                                </span>
                                <small class="text-muted">{{ $r->rate !== null ? money($r->rate) : 'no rate' }}</small>
                            </a>
                        @empty
                            <div class="pp-empty">No items yet. This will be the first.</div>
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
            var $form = $('#pp-item-form');
            var existing = @json($existingNames);
            var editing = {{ $editing ? 'true' : 'false' }};

            // same clean-up the server does: trim, single spaces, upper case
            function norm(s) {
                return (s || '').replace(/\s+/g, ' ').trim().toUpperCase();
            }

            // warn while typing if the name is already in the list
            function checkName() {
                var name = norm($('#name').val()), $hint = $('#pp-name-hint');
                if (!name) return $hint.hide();

                var exact = existing.filter(function(i) { return i.name === name; })[0];
                if (exact) {
                    var text = {
                        active: 'This item is already in the list.',
                        inactive: 'This item is already in the list but is Inactive. Turn it on from the Items page instead.',
                        deleted: editing ? 'A deleted item has this name. Restore that one from Deleted items instead.' :
                            'A deleted item has this name. Saving will restore it with these details.'
                    }[exact.state];
                    return $hint.attr('class', 'small mt-1 mb-0 ' + (exact.state === 'deleted' && !editing ? 'text-info' : 'text-danger'))
                        .text(text).show();
                }

                var similar = existing.filter(function(i) {
                    return i.state !== 'deleted' && name.length >= 3 && i.name.indexOf(name) !== -1;
                }).slice(0, 4).map(function(i) { return i.name; });
                if (similar.length) {
                    return $hint.attr('class', 'small mt-1 mb-0 text-muted').text('Similar: ' + similar.join(', ')).show();
                }
                $hint.hide();
            }

            function syncStatus() {
                var on = $form.find('input[name=status]:checked').val() === '1';
                $('#pp-status-hint').text(on ? 'Shows in the item list on new orders.' :
                    'Hidden from new orders. Old orders are not changed.');
            }

            $('#name').on('input', checkName);
            $form.on('change', 'input[name=status]', function() {
                $form.find('.pp-method label').removeClass('active');
                $(this).closest('label').addClass('active');
                syncStatus();
            });
            $('#pp-use-avg').on('click', function(e) {
                e.preventDefault();
                $('#rate').val($(this).data('rate')).focus();
            });
            checkName();
            syncStatus();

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
