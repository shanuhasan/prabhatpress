{{--
    Order line items: Particular / Qty / Amount with "Add row" and a live total.

    @include('orders.partials.items', [
        'items' => [...],   // rows to show: [['particular'=>..,'qty'=>..,'amount'=>..], ...]
        'paid'  => 0,       // optional: amount already received (edit page), used for Balance
    ])

    Particular is a searchable dropdown of the Items master (active items).
    - Picking an item with a default rate fills Amount = rate x qty.
    - A value that isn't in the master (old orders, or typed by hand) is kept
      and saved exactly as it is.

    Posts items[n][particular|qty|amount] and total_amount (sum of rows).
    If the form also has inputs with class .discount / .advance_amount,
    the summary shows Payable and Balance too.
--}}
@php
    $rows = old('items', $items ?? []);
    if (empty($rows)) {
        $rows = [['particular' => '', 'qty' => '', 'amount' => '']];
    }
    $paid = (float) ($paid ?? 0);
    $fmt = fn($v) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');

    $masterItems = \App\Models\Item::forDropdown();
    $masterNames = $masterItems->mapWithKeys(fn($m) => [\App\Models\Item::normalizeName($m->name) => true]);
@endphp

{{-- Dropdown options: every active master item --}}
@php
    $renderOptions = function ($selected = null) use ($masterItems) {
        $html = '<option value=""></option>';
        $selectedKey = \App\Models\Item::normalizeName($selected);
        foreach ($masterItems as $m) {
            $isSel = $selected !== null && $selected !== '' && \App\Models\Item::normalizeName($m->name) === $selectedKey;
            $html .= '<option value="' . e($m->name) . '" data-master="1"' . ($m->rate !== null ? ' data-rate="' . e($m->rate) . '"' : '') .
                ($isSel ? ' selected' : '') . '>' . e($m->name) . '</option>';
        }
        return $html;
    };
@endphp

<div class="col-md-12">
    <div class="pp-items mb-3" data-paid="{{ $paid }}">
        <div class="pp-items-head">
            <label class="mb-0">Items*</label>
            <span class="pp-items-hint">
                Pick from <a href="{{ route('items.index') }}" target="_blank">Items list</a> or type a new
                name. Total amount is the sum of all rows.
            </span>
        </div>

        @error('items')
            <div class="alert alert-danger py-2 mb-2">{{ $message }}</div>
        @enderror

        <div class="table-responsive">
            <table class="table pp-items-table mb-0">
                <thead>
                    <tr>
                        <th style="width:48px">#</th>
                        <th>Particular</th>
                        <th style="width:140px">Qty</th>
                        <th style="width:180px">Amount (₹)</th>
                        <th style="width:56px"></th>
                    </tr>
                </thead>
                <tbody class="pp-items-body">
                    @foreach (array_values($rows) as $i => $row)
                        @php
                            $current = trim((string) ($row['particular'] ?? ''));
                            $inMaster = $current !== '' && isset($masterNames[\App\Models\Item::normalizeName($current)]);
                        @endphp
                        <tr class="pp-item-row">
                            <td class="pp-item-no align-middle">{{ $i + 1 }}</td>
                            <td>
                                <select name="items[{{ $i }}][particular]" data-field="particular"
                                    class="form-control pp-item-particular @error('items.' . $i . '.particular') is-invalid @enderror">
                                    {!! $renderOptions($inMaster ? $current : null) !!}
                                    @if ($current !== '' && !$inMaster)
                                        {{-- Old / free-text value: shown and saved exactly as it is --}}
                                        <option value="{{ $current }}" data-legacy="1" selected>{{ $current }}</option>
                                    @endif
                                </select>
                                @error('items.' . $i . '.particular')
                                    <p class="invalid-feedback d-block mb-0">{{ $message }}</p>
                                @enderror
                            </td>
                            <td>
                                <input type="number" min="0" step="1" name="items[{{ $i }}][qty]" data-field="qty"
                                    value="{{ $row['qty'] ?? '' }}" placeholder="Qty"
                                    class="form-control pp-item-qty @error('items.' . $i . '.qty') is-invalid @enderror">
                                @error('items.' . $i . '.qty')
                                    <p class="invalid-feedback d-block mb-0">{{ $message }}</p>
                                @enderror
                            </td>
                            <td>
                                <input type="number" min="0" step="0.01" name="items[{{ $i }}][amount]"
                                    data-field="amount" value="{{ $fmt($row['amount'] ?? '') }}" placeholder="0"
                                    class="form-control pp-item-amount @error('items.' . $i . '.amount') is-invalid @enderror">
                                @error('items.' . $i . '.amount')
                                    <p class="invalid-feedback d-block mb-0">{{ $message }}</p>
                                @enderror
                            </td>
                            <td class="text-right align-middle">
                                <button type="button" class="btn btn-sm btn-light pp-item-remove" title="Remove row"
                                    aria-label="Remove row"><i class="fas fa-trash-alt"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pp-items-foot">
            <div class="d-flex flex-wrap" style="gap:.5rem">
                <button type="button" class="btn btn-default pp-item-add">
                    <i class="fas fa-plus mr-1"></i> Add row
                </button>
                <button type="button" class="btn btn-default pp-item-quick" title="Add a new item to the Items list">
                    <i class="fas fa-tag mr-1"></i> New item
                </button>
            </div>

            <div class="pp-items-summary">
                <div><span>Total qty</span><strong class="pp-sum-qty">0</strong></div>
                <div class="pp-sum-main"><span>Total amount</span><strong class="pp-sum-total">₹0</strong></div>
                <div class="pp-sum-discount-row d-none"><span>Payable after discount</span><strong
                        class="pp-sum-payable">₹0</strong></div>
                <div class="pp-sum-balance-row d-none"><span>Balance</span><strong class="pp-sum-balance">₹0</strong>
                </div>
            </div>
        </div>

        {{-- Submitted total (the server recalculates it from the rows anyway) --}}
        <input type="hidden" name="total_amount" class="pp-total-input" value="">
    </div>
</div>

{{-- Quick create item. No name="" attributes: moved to <body> by JS so it never submits with the order. --}}
<div class="modal fade" id="pp-quick-item" tabindex="-1" role="dialog" aria-labelledby="pp-quick-item-title"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius:var(--pp-radius);border:0;box-shadow:var(--pp-shadow-lg)">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="pp-quick-item-title">New item</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Adds it to the Items list and puts it in the order row.</p>
                <div class="mb-3">
                    <label for="pp-qi-name">Item / Particular name*</label>
                    <input type="text" id="pp-qi-name" class="form-control" maxlength="255"
                        placeholder="e.g. VISITING CARD" autocomplete="off">
                    <p class="invalid-feedback pp-qi-error" data-for="name"></p>
                </div>
                <div class="mb-1">
                    <label for="pp-qi-rate">Default rate (₹ per qty)</label>
                    <input type="number" id="pp-qi-rate" class="form-control" min="0" step="0.01"
                        placeholder="Optional">
                    <p class="invalid-feedback pp-qi-error" data-for="rate"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary pp-qi-save">
                    <span class="pp-qi-save-label">Save item</span>
                </button>
            </div>
        </div>
    </div>
</div>

<template id="pp-item-template">
    <tr class="pp-item-row">
        <td class="pp-item-no align-middle"></td>
        <td>
            <select data-field="particular" class="form-control pp-item-particular">
                {!! $renderOptions() !!}
            </select>
        </td>
        <td><input type="number" min="0" step="1" data-field="qty" placeholder="Qty"
                class="form-control pp-item-qty"></td>
        <td><input type="number" min="0" step="0.01" data-field="amount" placeholder="0"
                class="form-control pp-item-amount"></td>
        <td class="text-right align-middle">
            <button type="button" class="btn btn-sm btn-light pp-item-remove" title="Remove row"
                aria-label="Remove row"><i class="fas fa-trash-alt"></i></button>
        </td>
    </tr>
</template>

@once
    @push('scripts')
        <script>
            (function($) {
                var $box = $('.pp-items');
                if (!$box.length) return;

                var $form = $box.closest('form');
                var $body = $box.find('.pp-items-body');
                var paid = parseFloat($box.data('paid')) || 0;

                function num(v) {
                    var n = parseFloat(v);
                    return isNaN(n) ? 0 : n;
                }

                function rupee(n) {
                    var neg = n < 0;
                    n = Math.abs(Math.round(n * 100) / 100);
                    var s = n.toLocaleString('en-IN', {
                        minimumFractionDigits: n % 1 ? 2 : 0,
                        maximumFractionDigits: 2
                    });
                    return (neg ? '-₹' : '₹') + s;
                }

                function escapeHtml(s) {
                    return $('<div>').text(s).html();
                }

                // Searchable item dropdown. tags:true keeps old / typed values as they are.
                function initSelect($select) {
                    $select.select2({
                        tags: true,
                        width: '100%',
                        placeholder: 'Select or type item',
                        allowClear: false,
                        createTag: function(params) {
                            var term = $.trim(params.term).replace(/\s+/g, ' ').toUpperCase();
                            if (term === '') return null;
                            // Typed text is exactly an existing item: no "new" entry, the item itself is picked.
                            var exists = $select.find('option').filter(function() {
                                return $.trim(this.text).replace(/\s+/g, ' ').toUpperCase() === term;
                            }).length;
                            if (exists) return null;
                            return {
                                id: term,
                                text: term,
                                newTag: true
                            };
                        },
                        // Matching items come first (so Enter picks a match); "new" goes last,
                        // and is the only choice when nothing matches.
                        insertTag: function(data, tag) {
                            data.push(tag);
                        },
                        templateResult: function(data) {
                            if (!data.id) return data.text;
                            var $opt = $(data.element);
                            var rate = $opt.data('rate');
                            var html = '<span>' + escapeHtml(data.text) + '</span>';
                            if (data.newTag) {
                                html += ' <span class="pp-opt-tag pp-opt-new">new</span>';
                            } else if ($opt.data('legacy')) {
                                html += ' <span class="pp-opt-tag pp-opt-old">not in list</span>';
                            } else if (rate !== undefined && rate !== '') {
                                html += ' <span class="pp-opt-rate">' + rupee(num(rate)) + '</span>';
                            }
                            return $('<span class="pp-opt">' + html + '</span>');
                        }
                    });
                }

                // Fill Amount from the item's default rate, unless the user typed their own amount.
                function applyRate($row) {
                    var $opt = $row.find('.pp-item-particular option:selected');
                    var rate = $opt.data('rate');
                    var $amount = $row.find('.pp-item-amount');
                    if (rate === undefined || rate === '') return;
                    var userTyped = $amount.val() !== '' && !$amount.data('auto');
                    if (userTyped) return;
                    var qty = num($row.find('.pp-item-qty').val()) || 1;
                    $amount.val(Math.round(num(rate) * qty * 100) / 100).data('auto', true);
                }

                // Keep names sequential (items[0], items[1], ...) and row numbers in sync.
                function reindex() {
                    $body.find('.pp-item-row').each(function(i) {
                        $(this).find('.pp-item-no').text(i + 1);
                        $(this).find('input[data-field], select[data-field]').each(function() {
                            $(this).attr('name', 'items[' + i + '][' + $(this).data('field') + ']');
                        });
                    });
                    var single = $body.find('.pp-item-row').length === 1;
                    $body.find('.pp-item-remove').prop('disabled', single);
                }

                function recalc() {
                    var total = 0,
                        qty = 0;
                    $body.find('.pp-item-row').each(function() {
                        total += num($(this).find('.pp-item-amount').val());
                        qty += num($(this).find('.pp-item-qty').val());
                    });
                    total = Math.round(total * 100) / 100;

                    $box.find('.pp-sum-total').text(rupee(total));
                    $box.find('.pp-sum-qty').text(qty);
                    $box.find('.pp-total-input').val(total);

                    var $discount = $form.find('.discount');
                    var $advance = $form.find('.advance_amount');
                    var discount = num($discount.val());
                    var payable = total - discount;

                    $box.find('.pp-sum-discount-row').toggleClass('d-none', !$discount.length);
                    $box.find('.pp-sum-payable').text(rupee(payable));

                    var showBalance = $advance.length || paid > 0;
                    var balance = payable - paid - num($advance.val());
                    $box.find('.pp-sum-balance-row').toggleClass('d-none', !showBalance);
                    $box.find('.pp-sum-balance').text(rupee(balance))
                        .toggleClass('text-danger', balance > 0).toggleClass('text-success', balance <= 0);
                }

                $box.on('click', '.pp-item-add', function() {
                    var $row = $($('#pp-item-template').html());
                    $body.append($row);
                    initSelect($row.find('.pp-item-particular'));
                    reindex();
                    recalc();
                    $row.find('.pp-item-particular').select2('open');
                });

                $box.on('click', '.pp-item-remove', function() {
                    if ($body.find('.pp-item-row').length <= 1) return;
                    $(this).closest('.pp-item-row').remove();
                    reindex();
                    recalc();
                });

                // Picking an item: fill amount from its rate, then jump to Qty.
                $box.on('select2:select', '.pp-item-particular', function() {
                    var $row = $(this).closest('.pp-item-row');
                    applyRate($row);
                    recalc();
                    setTimeout(function() {
                        $row.find('.pp-item-qty').trigger('focus');
                    }, 0);
                });

                // Changing qty re-applies the rate (only if the amount came from the rate).
                $box.on('input', '.pp-item-qty', function() {
                    var $row = $(this).closest('.pp-item-row');
                    if ($row.find('.pp-item-amount').data('auto')) applyRate($row);
                    recalc();
                });

                // Typing an amount yourself turns auto-fill off for that row.
                $box.on('input', '.pp-item-amount', function() {
                    $(this).data('auto', false);
                    recalc();
                });

                // Enter in an Amount field moves on (adds a row at the end) instead of submitting.
                $box.on('keydown', '.pp-item-amount', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        var $row = $(this).closest('.pp-item-row');
                        if ($row.is(':last-child')) {
                            $box.find('.pp-item-add').trigger('click');
                        } else {
                            $row.next().find('.pp-item-particular').select2('open');
                        }
                    }
                });

                // ---------- Particular: open on focus, type to search ----------
                // Tabbing into Particular opens the dropdown so you can type straight away.
                // Mouse clicks are left to select2 (it opens on click itself), and the focus
                // select2 puts back on the box right after it closes is ignored.
                var mouseDown = false;
                $box.on('mousedown', '.select2-selection', function() {
                    mouseDown = true;
                    setTimeout(function() { mouseDown = false; }, 300);
                });
                $box.on('select2:closing', '.pp-item-particular', function() {
                    var $sel = $(this).data('justClosed', true);
                    setTimeout(function() { $sel.data('justClosed', false); }, 300);
                });
                $box.on('focus', '.pp-item-row .select2-selection--single', function() {
                    if (mouseDown) return;
                    var $sel = $(this).closest('td').find('select.pp-item-particular');
                    if ($sel.data('justClosed') || $sel.prop('disabled')) return;
                    if (!$sel.data('select2') || $sel.data('select2').isOpen()) return;
                    $sel.select2('open');
                });

                // jQuery 3.6 + Select2 4.0.13 bug: the search box isn't focused on open,
                // so typed keys went nowhere. Focus it ourselves.
                function searchField() {
                    return document.querySelector('.select2-container--open .select2-search__field');
                }
                $box.on('select2:open', '.pp-item-particular', function() {
                    setTimeout(function() {
                        var f = searchField();
                        if (f) f.focus();
                    }, 0);
                });

                // A letter/number pressed on the Particular box (open or closed) goes into the search.
                $box.on('keydown', '.pp-item-row .select2-selection--single', function(e) {
                    if (e.ctrlKey || e.altKey || e.metaKey || e.key.length !== 1 || e.key === ' ') return;
                    var $sel = $(this).closest('td').find('select.pp-item-particular');
                    if (!$sel.data('select2')) return;
                    e.preventDefault();
                    if (!$sel.data('select2').isOpen()) $sel.select2('open');
                    var f = searchField();
                    if (!f) return;
                    f.focus();
                    f.value += e.key;
                    $(f).trigger('input');
                });

                $form.on('input change', '.discount, .advance_amount', recalc);

                // ---------- Quick create item ----------
                var $modal = $('#pp-quick-item').appendTo('body'); // keep it out of the order <form>
                var $qiName = $modal.find('#pp-qi-name');
                var $qiRate = $modal.find('#pp-qi-rate');
                var $qiSave = $modal.find('.pp-qi-save');
                var $activeRow = $();

                // Remember which row the user was working in.
                $box.on('focusin click select2:open', '.pp-item-row', function() {
                    $activeRow = $(this);
                });

                function rowValueIsMaster($row) {
                    return !!$row.find('.pp-item-particular option:selected').data('master');
                }

                function qiErrors(errors) {
                    $modal.find('.form-control').removeClass('is-invalid');
                    $modal.find('.pp-qi-error').text('');
                    $.each(errors || {}, function(field, msgs) {
                        $modal.find('#pp-qi-' + field).addClass('is-invalid');
                        $modal.find('.pp-qi-error[data-for="' + field + '"]').text(msgs[0]);
                    });
                }

                $box.on('click', '.pp-item-quick', function() {
                    // Prefill with a name typed in the active row that isn't in the list yet.
                    var $row = $activeRow.length ? $activeRow : $body.find('.pp-item-row').last();
                    var typed = $row.find('.pp-item-particular').val();
                    $qiName.val(typed && !rowValueIsMaster($row) ? typed : '');
                    $qiRate.val('');
                    qiErrors(null);
                    $modal.modal('show');
                });

                $modal.on('shown.bs.modal', function() {
                    $qiName.trigger('focus');
                });
                $qiName.on('input', function() {
                    var pos = this.selectionStart;
                    this.value = this.value.toUpperCase();
                    this.setSelectionRange(pos, pos);
                });
                $modal.on('keydown', 'input', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        $qiSave.trigger('click');
                    }
                });

                // Add the new item to every row's dropdown (and the new-row template), sorted by name.
                function addOptionEverywhere(item) {
                    var tpl = document.getElementById('pp-item-template');
                    var $selects = $body.find('.pp-item-particular').add($(tpl.content).find('.pp-item-particular'));
                    $selects.each(function() {
                        var $sel = $(this);
                        var exists = $sel.find('option[data-master]').filter(function() {
                            return this.value === item.name;
                        }).length;
                        if (exists) {
                            $sel.find('option[data-master]').filter(function() {
                                return this.value === item.name;
                            }).attr('data-rate', item.rate === null ? null : item.rate).removeData('rate');
                            return;
                        }
                        var $opt = $('<option>', {
                            value: item.name,
                            text: item.name,
                            'data-master': 1
                        });
                        if (item.rate !== null) $opt.attr('data-rate', item.rate);
                        var $after = $sel.find('option[data-master]').filter(function() {
                            return this.value.localeCompare(item.name) > 0;
                        }).first();
                        $after.length ? $opt.insertBefore($after) : $sel.append($opt);
                    });
                }

                function pickInRow($row, item) {
                    var $sel = $row.find('.pp-item-particular');
                    // Drop the typed / not-in-list option with the same name, then select the master one.
                    $sel.find('option:not([data-master])').filter(function() {
                        return this.value.toUpperCase() === item.name.toUpperCase();
                    }).remove();
                    $sel.val(item.name).trigger('change');
                    applyRate($row);
                    recalc();
                }

                $qiSave.on('click', function() {
                    var name = $.trim($qiName.val());
                    if (!name) {
                        qiErrors({
                            name: ['Item name is required.']
                        });
                        return;
                    }
                    $qiSave.prop('disabled', true).find('.pp-qi-save-label').text('Saving…');

                    $.ajax({
                        url: "{{ route('items.quickStore') }}",
                        type: 'post',
                        dataType: 'json',
                        data: {
                            name: name,
                            rate: $qiRate.val()
                        },
                        success: function(res) {
                            addOptionEverywhere(res.item);

                            // Put it in the active row if that row is empty or has a typed name;
                            // otherwise use an empty last row, or add a new row.
                            var $row = $activeRow.length && $.contains(document, $activeRow[0]) ? $activeRow : $();
                            if (!$row.length || ($row.find('.pp-item-particular').val() && rowValueIsMaster($row))) {
                                var $last = $body.find('.pp-item-row').last();
                                if (!$last.find('.pp-item-particular').val()) {
                                    $row = $last;
                                } else {
                                    $box.find('.pp-item-add').trigger('click');
                                    $row = $body.find('.pp-item-row').last();
                                    $row.find('.pp-item-particular').select2('close');
                                }
                            }
                            pickInRow($row, res.item);
                            $modal.modal('hide');
                            setTimeout(function() {
                                $row.find('.pp-item-qty').trigger('focus');
                            }, 300);

                            var $note = $box.find('.pp-qi-note');
                            if (!$note.length) $note = $('<div class="pp-qi-note"></div>').insertAfter($box.find('.pp-items-head'));
                            $note.text(res.message + ' (' + res.item.name + ')').stop(true).show().delay(3500).fadeOut();
                        },
                        error: function(xhr) {
                            var errors = xhr.responseJSON && xhr.responseJSON.errors;
                            qiErrors(errors || {
                                name: ['Could not save the item. Please try again.']
                            });
                        },
                        complete: function() {
                            $qiSave.prop('disabled', false).find('.pp-qi-save-label').text('Save item');
                        }
                    });
                });

                $body.find('.pp-item-particular').each(function() {
                    initSelect($(this));
                });
                reindex();
                recalc();
            })(jQuery);
        </script>
    @endpush
@endonce
