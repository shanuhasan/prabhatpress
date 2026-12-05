{{-- Expense form, shared by expenses/create and expenses/edit. Edit needs $expense. --}}
@php
    $editing = isset($expense) && $expense;
    $users = getUsers();
    $method = old('payment_method', $editing ? $expense->payment_method ?: 'Cash' : 'Cash');
    // default online account: whoever is logged in (if active), else the first account
    $defaultAccount = collect($users)->contains('id', Auth::id()) ? Auth::id() : optional(collect($users)->first())->id;
    $account = old('from_account', $editing ? ($expense->from_account ?: $defaultAccount) : $defaultAccount);
    $amount = old('amount', $editing ? rtrim(rtrim(number_format((float) $expense->amount, 2, '.', ''), '0'), '.') : '');
    $type = old('type', $editing ? $expense->type ?: \App\Models\Expense::EXPENSE : \App\Models\Expense::EXPENSE);
    $date = old('date', $editing && $expense->created_at ? $expense->created_at->toDateString() : today()->toDateString());
    $todayStr = today()->toDateString();
    $yesterdayStr = today()->subDay()->toDateString();
    $dayLabel = $day->isToday() ? 'Today' : ($day->isYesterday() ? 'Yesterday' : $day->format('d M Y'));
    $dayQuery = ['from_date' => $day->toDateString(), 'to_date' => $day->toDateString()];
    $accountMissing = $editing && $expense->payment_method === 'Online' && !$expense->from_account;
@endphp

<div class="container-fluid">
    <div class="pp-page-head">
        <div>
            <span class="pp-eyebrow">{{ $editing ? 'Expense · added ' . ($expense->created_at ? $expense->created_at->format('d M Y, h:i A') : '') . ($expense->created_by ? ' · by ' . getUserName($expense->created_by) : '') : now()->format('l, d M Y') }}</span>
            <h1>{{ $editing ? 'Edit expense' : 'Add expense' }}</h1>
            <p>{{ $editing ? 'Fix the details of this expense.' : 'Record money spent from the shop, home or personal accounts.' }}</p>
        </div>
        <div class="pp-page-actions">
            <a href="{{ route('expenses.index', $editing ? $dayQuery : []) }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i> Expenses
            </a>
            @if ($editing)
                <button type="button" class="btn btn-default text-danger" id="pp-delete-expense">
                    <i class="fas fa-trash mr-1"></i> Delete
                </button>
            @endif
        </div>
    </div>

    @include('message')

    @if ($accountMissing && !$errors->any())
        <div class="pp-note pp-note-warning mb-3">
            <span><i class="fas fa-exclamation-triangle mr-1"></i> This online expense was saved without an account.
                Pick the account it was paid from and update.</span>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-7">
            <form action="{{ $editing ? route('expenses.update', $expense->id) : route('expenses.store') }}" method="post"
                id="pp-expense-form" novalidate>
                @csrf
                <input type="hidden" name="after" value="" id="pp-after">
                <div class="card">
                    <div class="card-body pb-1">
                        @if (!$editing && $quickPicks->isNotEmpty())
                            <div class="mb-3">
                                <label class="d-block small text-muted mb-1">Quick add · fills in how it was entered last time</label>
                                <div class="d-flex flex-wrap" style="gap:.4rem">
                                    @foreach ($quickPicks as $name)
                                        <button type="button" class="btn btn-sm btn-default pp-quick" data-name="{{ $name }}">
                                            {{ $name }}
                                            @if (!empty($lastUsed[$name]['amount']))
                                                <small class="text-muted ml-1">{{ money($lastUsed[$name]['amount']) }}</small>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="particular">Spent on <span class="text-danger">*</span></label>
                            <input type="text" name="particular" id="particular" list="pp-expense-suggestions"
                                autocomplete="off" maxlength="255" {{ $editing ? '' : 'autofocus' }}
                                class="form-control text-to-upper @error('particular') is-invalid @enderror"
                                placeholder="e.g. PAPER, INK, ELECTRICITY BILL" value="{{ old('particular', $editing ? $expense->particular : '') }}">
                            <datalist id="pp-expense-suggestions">
                                @foreach ($suggestions as $s)
                                    <option value="{{ $s }}"></option>
                                @endforeach
                            </datalist>
                            @error('particular')
                                <p class="invalid-feedback">{{ $message }}</p>
                            @enderror
                            <div class="small text-muted mt-1" id="pp-last-hint" style="display:none"></div>
                        </div>

                        <div class="mb-3">
                            <label class="d-block">Type <span class="text-danger">*</span></label>
                            <div class="btn-group btn-group-toggle flex-wrap pp-method pp-type" data-toggle="buttons">
                                @foreach (\App\Models\Expense::getExpenseList() as $key => $label)
                                    <label class="btn btn-default {{ $type === $key ? 'active' : '' }}">
                                        <input type="radio" name="type" value="{{ $key }}" autocomplete="off"
                                            {{ $type === $key ? 'checked' : '' }}> {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            @error('type')
                                <p class="text-danger small mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-7">
                                <div class="mb-3">
                                    <label for="amount">Amount <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend"><span class="input-group-text">₹</span></div>
                                        <input type="number" min="0" step="0.01" name="amount" id="amount" inputmode="decimal"
                                            class="form-control form-control-lg @error('amount') is-invalid @enderror"
                                            placeholder="0" value="{{ $amount }}">
                                        @error('amount')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="small text-muted mt-1" id="pp-amount-words"></div>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="mb-3">
                                    <label for="date">Date</label>
                                    <input type="date" name="date" id="date" max="{{ $todayStr }}"
                                        class="form-control form-control-lg @error('date') is-invalid @enderror"
                                        value="{{ $date }}">
                                    @error('date')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                    <div class="small mt-1">
                                        <a href="#" class="pp-set-date" data-date="{{ $todayStr }}">Today</a> ·
                                        <a href="#" class="pp-set-date" data-date="{{ $yesterdayStr }}">Yesterday</a>
                                        <span class="text-warning ml-1" id="pp-date-note" style="display:none"></span>
                                    </div>
                                </div>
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
                                    <label for="from_account">Paid from account <span class="text-danger">*</span></label>
                                    <select name="from_account" id="from_account"
                                        class="form-control @error('from_account') is-invalid @enderror {{ $accountMissing ? 'is-invalid' : '' }}">
                                        @if ($accountMissing)
                                            <option value="">Select account</option>
                                        @endif
                                        @foreach ($users as $user)
                                            <option value="{{ $user->id }}"
                                                {{ !$accountMissing && (string) $account === (string) $user->id ? 'selected' : '' }}>
                                                {{ $user->name }}</option>
                                        @endforeach
                                        @if ($editing && $expense->from_account && !collect($users)->contains('id', $expense->from_account))
                                            <option value="{{ $expense->from_account }}" selected>
                                                {{ getUserName($expense->from_account) }} (blocked)</option>
                                        @endif
                                    </select>
                                    @error('from_account')
                                        <p class="invalid-feedback">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="pp-note pp-note-warning mb-3" id="pp-dup-warning" style="display:none">
                            <span><i class="fas fa-clone mr-1"></i> <span id="pp-dup-text"></span></span>
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check mr-1"></i> {{ $editing ? 'Update expense' : 'Save expense' }}
                        </button>
                        @unless ($editing)
                            <button type="submit" class="btn btn-default" data-after="another">
                                <i class="fas fa-plus mr-1"></i> Save &amp; add another
                            </button>
                        @endunless
                        <a href="{{ route('expenses.index', $editing ? $dayQuery : []) }}" class="btn btn-link text-muted ml-auto">Cancel</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="pp-panel pp-panel-auto">
                <div class="pp-panel-head">
                    <span class="pp-stat-icon" style="background:var(--pp-danger-50);color:var(--pp-danger)"><i
                            class="fas fa-wallet"></i></span>
                    <div>
                        <h3>{{ $dayLabel }}{{ $day->isToday() || $day->isYesterday() ? "'s" : '' }} expenses</h3>
                        <small>{{ $dayCount }} {{ Str::plural('expense', $dayCount) }} &middot; cash
                            {{ money($dayCash) }} &middot; online {{ money($dayOnline) }}</small>
                    </div>
                </div>
                <div class="pp-panel-body">
                    @forelse ($dayExpenses as $r)
                        @php $isThis = $editing && $r->id === $expense->id; @endphp
                        <a href="{{ route('expenses.edit', $r->id) }}" class="pp-row text-reset {{ $isThis ? 'font-weight-bold' : '' }}"
                            title="{{ $isThis ? 'This expense' : 'Edit' }}">
                            <span>
                                <i class="pp-dot"
                                    style="background:{{ $r->payment_method === 'Online' ? '#d97706' : 'var(--pp-danger)' }}"></i>
                                {{ $r->particular ?: '—' }}
                                @if ($isThis)
                                    <span class="badge badge-light">this one</span>
                                @endif
                                <small class="text-muted">{{ $r->created_at ? $r->created_at->format('h:i A') : '' }}
                                    · {{ $r->payment_method }}{{ $r->payment_method === 'Online' && $r->from_account ? ' · ' . getUserName($r->from_account) : '' }}</small>
                            </span>
                            <strong>{{ money($r->amount) }}</strong>
                        </a>
                    @empty
                        <div class="pp-empty">No expenses yet {{ $day->isToday() ? 'today' : 'on this day' }}.</div>
                    @endforelse
                    @if ($dayCount > $dayExpenses->count())
                        <a href="{{ route('expenses.index', $dayQuery) }}" class="d-block small mt-2">See all {{ $dayCount }} &rarr;</a>
                    @endif
                </div>
                <div class="pp-panel-foot">
                    <span>Total {{ strtolower($dayLabel) === 'today' || strtolower($dayLabel) === 'yesterday' ? strtolower($dayLabel) : 'that day' }}</span>
                    <strong style="color:var(--pp-danger)">{{ money($dayTotal) }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function() {
            var $form = $('#pp-expense-form');
            var lastUsed = @json($lastUsed);
            var todayEntries = @json($todayEntries);
            var today = @json($todayStr);
            var accounts = @json(collect($users)->pluck('name', 'id'));

            function money(n) {
                n = Number(n) || 0;
                return '₹' + n.toLocaleString('en-IN', { maximumFractionDigits: 2 });
            }

            function setRadio(name, value) {
                var $input = $form.find('input[name="' + name + '"][value="' + value + '"]');
                if (!$input.length) return;
                $input.prop('checked', true).closest('.pp-method').find('label').removeClass('active');
                $input.closest('label').addClass('active');
            }

            function syncMethod() {
                $form.find('.inAccount').toggle($form.find('input[name=payment_method]:checked').val() === 'Online');
            }

            function name() {
                return ($('#particular').val() || '').trim().toUpperCase();
            }

            // "Last time: ₹200 · Cash · Expense on 03 Dec" with a one-click "use"
            function showHint() {
                if (@json($editing)) return;
                var info = lastUsed[name()];
                var $hint = $('#pp-last-hint');
                if (!info || info.amount === null) {
                    $hint.hide();
                    return;
                }
                var how = info.method + (info.method === 'Online' && info.account && accounts[info.account] ? ' (' + accounts[info.account] + ')' : '');
                $hint.html('<i class="fas fa-history mr-1"></i> Last time: <strong>' + money(info.amount) + '</strong> · ' + how +
                    ' · ' + info.type + ' · ' + info.date + ' <span class="text-muted">(' + info.times + '×)</span>' +
                    ' <a href="#" id="pp-use-last" class="ml-1">Use these</a>').show();
            }

            function useLast(fillAmount) {
                var info = lastUsed[name()];
                if (!info) return;
                if (fillAmount && info.amount !== null) $('#amount').val(info.amount);
                setRadio('type', info.type);
                setRadio('payment_method', info.method);
                if (info.account && accounts[info.account]) $('#from_account').val(info.account);
                syncMethod();
                checkDuplicate();
                showWords();
            }

            function checkDuplicate() {
                var key = name() + '|' + Number($('#amount').val() || 0);
                var dup = $('#date').val() === today && name() && Number($('#amount').val()) > 0 && todayEntries.indexOf(key) !== -1;
                $('#pp-dup-text').text('An expense "' + name() + '" of ' + money($('#amount').val()) +
                    ' is already saved today. Save again only if it really happened twice.');
                $('#pp-dup-warning').toggle(!!dup);
            }

            function showWords() {
                var v = Number($('#amount').val());
                $('#pp-amount-words').text(v >= 1000 ? money(v) : '');
            }

            function showDateNote() {
                var v = $('#date').val();
                var note = '';
                if (v && v > today) note = 'Date is in the future';
                else if (v && v !== today) note = 'Will be saved for ' + new Date(v + 'T00:00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                $('#pp-date-note').text(note).toggle(!!note);
                checkDuplicate();
            }

            $form.on('change', '.pp-method input[type=radio]', function() {
                $(this).closest('.pp-method').find('label').removeClass('active');
                $(this).closest('label').addClass('active');
                syncMethod();
            });
            $('#particular').on('input change', function() {
                showHint();
                checkDuplicate();
            });
            $('#amount').on('input', function() {
                checkDuplicate();
                showWords();
            });
            $('#date').on('change input', showDateNote);
            $form.on('click', '.pp-set-date', function(e) {
                e.preventDefault();
                $('#date').val($(this).data('date'));
                showDateNote();
            });
            $form.on('click', '#pp-use-last', function(e) {
                e.preventDefault();
                useLast(true);
                $('#amount').focus().select();
            });
            $form.on('click', '.pp-quick', function() {
                $('#particular').val($(this).data('name'));
                useLast(true);
                showHint();
                $('#amount').focus().select();
            });

            syncMethod();
            showHint();
            showWords();
            showDateNote();

            $form.on('click', 'button[type=submit]', function() {
                $('#pp-after').val($(this).data('after') || '');
            });
            $form.on('submit', function() {
                $(this).find('button[type=submit]').prop('disabled', true);
            });

            @if ($editing)
                $('#pp-delete-expense').on('click', function() {
                    var btn = $(this);
                    if (!confirm(@json('Delete this expense?' . "\n\n" . $expense->particular . ' — ' . money($expense->amount)) + '\n\nThis cannot be undone.')) return;
                    btn.prop('disabled', true);
                    $.ajax({
                        url: @json(route('expenses.delete', $expense->id)),
                        type: 'delete',
                        dataType: 'json',
                        success: function() {
                            window.location = @json(route('expenses.index', $dayQuery));
                        },
                        error: function() {
                            btn.prop('disabled', false);
                            alert('Could not delete. Please refresh the page and try again.');
                        }
                    });
                });
            @endif

            @if ($errors->any())
                $form.find('.is-invalid').first().focus();
            @endif
        })();
    </script>
@endpush
