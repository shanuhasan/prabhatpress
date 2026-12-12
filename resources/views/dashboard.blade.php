@extends('layouts.app')

@section('title', 'Dashboard')
@section('dashboard', 'active')
@section('content')

    @php
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $todayNet = $todayReceivedAmount - $todayExpenses;
        $collect = (float) $walkinDue->amount + (float) $customerDue->amount;

        // "vs last month" badge, same look as the item report
        $change = function ($now, $before, $lowerIsBetter = false) {
            if ($before <= 0) {
                return $now > 0 ? '<span class="pp-chg is-new">new</span>' : '';
            }
            $pct = (($now - $before) * 100) / $before;
            if (abs($pct) < 0.5) {
                return '<span class="pp-chg">same</span>';
            }
            $good = $lowerIsBetter ? $pct < 0 : $pct > 0;
            return '<span class="pp-chg ' . ($good ? 'is-up' : 'is-down') . '"><i class="fas fa-arrow-' .
                ($pct > 0 ? 'up' : 'down') . '"></i> ' . number_format(abs($pct), abs($pct) < 10 ? 1 : 0) . '%</span>';
        };

        $weekMax = max(1, collect($week)->max(fn($d) => max($d->in, $d->out)));
        $weekIn = collect($week)->sum('in');
        $weekOut = collect($week)->sum('out');

        $statusTiles = [
            'Pending' => ['pp-tone-danger', 'fa-clock', 'Not started'],
            'Printing' => ['pp-tone-info', 'fa-print', 'In progress'],
            'Completed' => ['pp-tone-warning', 'fa-check-double', 'Ready to deliver'],
            'Delivered' => ['pp-tone-success', 'fa-truck-loading', 'Handed over'],
        ];
    @endphp

    <div class="container-fluid">
        <!-- Page heading -->
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ now()->format('l, d F Y') }}</span>
                <h1>{{ $greeting }}, {{ explode(' ', trim(Auth::user()->name))[0] }}</h1>
                <p>Here's how the press is doing today.</p>
            </div>
            <div class="pp-page-actions">
                <a href="{{ route('expenses.create') }}" class="btn btn-default">
                    <i class="fas fa-receipt mr-1"></i> Expense
                </a>
                <a href="{{ route('sale.create') }}" class="btn btn-default">
                    <i class="fas fa-cash-register mr-1"></i> New Sale
                </a>
                <a href="{{ route('orders.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> New Order
                </a>
            </div>
        </div>

        <!-- Needs attention -->
        <div class="pp-attention mb-3">
            <a href="{{ route('orders.index', ['delivery' => 'overdue']) }}"
                class="pp-attn {{ $overdueCount ? 'is-danger' : 'is-calm' }}">
                <i class="fas fa-exclamation-circle"></i>
                <strong>{{ $overdueCount }}</strong> overdue
            </a>
            <a href="{{ route('orders.index', ['delivery' => 'soon']) }}"
                class="pp-attn {{ $dueTodayCount ? 'is-warning' : 'is-calm' }}">
                <i class="fas fa-calendar-day"></i>
                <strong>{{ $dueTodayCount }}</strong> due today
                @if ($dueTomorrowCount)
                    <span class="pp-attn-sub">+{{ $dueTomorrowCount }} tomorrow</span>
                @endif
            </a>
            <a href="{{ route('orders.index', ['status' => 'Completed']) }}"
                class="pp-attn {{ $readyCount ? 'is-info' : 'is-calm' }}">
                <i class="fas fa-box"></i>
                <strong>{{ $readyCount }}</strong> ready to deliver
            </a>
            <a href="{{ route('orders.index', ['pending-amount' => '2']) }}"
                class="pp-attn {{ $walkinDue->orders ? 'is-danger' : 'is-calm' }}">
                <i class="fas fa-hand-holding-usd"></i>
                <strong>{{ $walkinDue->orders }}</strong> delivered, not paid
            </a>
        </div>

        <!-- Today -->
        <div class="pp-section-title">Today</div>
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="pp-hero">
                    <div>
                        <span class="pp-eyebrow">Net collection</span>
                        <h3>Received minus expenses</h3>
                        <div class="pp-hero-value {{ $todayNet < 0 ? 'is-negative' : '' }}">{{ money($todayNet) }}</div>
                    </div>
                    <div class="pp-hero-meta">
                        <div title="Cash received minus cash expenses today">Cash in hand<strong>{{ money($cashInHand) }}</strong></div>
                        <div>Orders<strong>{{ $todayOrder }}</strong></div>
                        <div>Order value<strong>{{ money($todayOrderAmount) }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-success-50);color:var(--pp-success)"><i
                                class="fas fa-arrow-down"></i></span>
                        <div>
                            <h3>Received today</h3>
                            <small>Cash and online, by account</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="pp-row">
                            <span><i class="pp-dot" style="background:var(--pp-success)"></i> Cash</span>
                            <strong>{{ money($todayCashAmount) }}</strong>
                        </div>
                        @forelse ($todayOnlineAmount as $item)
                            <div class="pp-row">
                                <span><i class="pp-dot" style="background:var(--pp-info)"></i> Online &middot;
                                    {{ getUserName($item->in_account) }}</span>
                                <strong>{{ money($item->amount) }}</strong>
                            </div>
                        @empty
                            <div class="pp-empty">No online payments yet today.</div>
                        @endforelse
                    </div>
                    <div class="pp-panel-foot">
                        <span>Total</span>
                        <strong style="color:var(--pp-success)">{{ money($todayReceivedAmount) }}</strong>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-12">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-danger-50);color:var(--pp-danger)"><i
                                class="fas fa-arrow-up"></i></span>
                        <div>
                            <h3>Expenses today</h3>
                            <small>Cash and online, by account</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="pp-row">
                            <span><i class="pp-dot" style="background:var(--pp-danger)"></i> Cash</span>
                            <strong>{{ money($todayCashExpenses) }}</strong>
                        </div>
                        @forelse ($todayOnlineExpenses as $item)
                            <div class="pp-row">
                                <span><i class="pp-dot" style="background:#d97706"></i> Online &middot;
                                    {{ getUserName($item->from_account) }}</span>
                                <strong>{{ money($item->amount) }}</strong>
                            </div>
                        @empty
                            <div class="pp-empty">No online expenses yet today.</div>
                        @endforelse
                    </div>
                    <div class="pp-panel-foot">
                        <span>Total</span>
                        <strong style="color:var(--pp-danger)">{{ money($todayExpenses) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Work + money -->
        <!-- <div class="row">
            <div class="col-lg-7">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-warning-50);color:var(--pp-warning)"><i
                                class="fas fa-shipping-fast"></i></span>
                        <div>
                            <h3>Deliveries coming up</h3>
                            <small>Pending &amp; printing orders, overdue first, next 2 days</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        @forelse ($dueOrders as $order)
                            @php
                                $due = $order->delivery_at ? \Carbon\Carbon::parse($order->delivery_at)->startOfDay() : null;
                                $days = $due ? today()->diffInDays($due, false) : null;
                                $who = $order->customer ? $order->customer->name : $order->customer_name;
                                $editUrl = $order->customer_id
                                    ? route('customer.orders.edit', ['customerId' => $order->customer_id, 'orderId' => $order->id])
                                    : route('orders.edit', $order->id);
                            @endphp
                            <a href="{{ $editUrl }}" class="pp-row pp-pay-row text-reset">
                                <span>
                                    <strong>#{{ $order->order_no }}</strong> {{ $who ?: '—' }}
                                    <small class="text-muted">{{ Str::limit($order->particular, 40) }} &middot;
                                        {{ $order->status }}</small>
                                </span>
                                @if ($days < 0)
                                    <span class="pp-chg is-down">{{ abs($days) }} {{ Str::plural('day', abs($days)) }} late</span>
                                @elseif ($days === 0)
                                    <span class="pp-chg is-new">today</span>
                                @else
                                    <span class="pp-chg">{{ $days === 1 ? 'tomorrow' : $due->format('d M') }}</span>
                                @endif
                            </a>
                        @empty
                            <div class="pp-empty"><i class="fas fa-check-circle mr-1" style="color:var(--pp-success)"></i>
                                Nothing overdue or due in the next 2 days.</div>
                        @endforelse
                    </div>
                    <div class="pp-panel-foot">
                        <span>{{ $overdueCount }} overdue &middot; {{ $dueTodayCount }} today &middot; {{ $dueTomorrowCount }} tomorrow</span>
                        <a href="{{ route('orders.index', ['sort' => 'delivery']) }}">All by delivery date <i
                                class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-primary-50);color:var(--pp-primary)"><i
                                class="fas fa-balance-scale"></i></span>
                        <div>
                            <h3>Money to collect</h3>
                            <small>Owed to the press, and what we owe</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <a href="{{ route('orders.index', ['pending-amount' => '2']) }}" class="pp-row text-reset">
                            <span><i class="pp-dot" style="background:var(--pp-danger)"></i> Walk-in orders
                                <small class="text-muted">&middot; {{ $walkinDue->orders }} delivered, unpaid</small></span>
                            <strong>{{ money($walkinDue->amount) }}</strong>
                        </a>
                        <a href="{{ route('customer.index', ['balance' => 'due', 'sort' => 'balance', 'dir' => 'desc']) }}"
                            class="pp-row text-reset">
                            <span><i class="pp-dot" style="background:var(--pp-warning)"></i> Customer accounts
                                <small class="text-muted">&middot; {{ $customerDue->customers }}
                                    {{ Str::plural('customer', $customerDue->customers) }}</small></span>
                            <strong>{{ money($customerDue->amount) }}</strong>
                        </a>
                        @foreach ($topDebtors as $c)
                            <a href="{{ route('customer.order', $c->id) }}" class="pp-row text-reset pl-3">
                                <span class="small">{{ $c->name }}@if ($c->company)<span class="text-muted"> &middot; {{ $c->company }}</span>@endif</span>
                                <small class="font-weight-bold">{{ money($c->balance) }}</small>
                            </a>
                        @endforeach
                        <a href="{{ route('supplier.index', ['balance' => 'due', 'sort' => 'balance', 'dir' => 'desc']) }}"
                            class="pp-row text-reset pp-row-split">
                            <span><i class="fas fa-truck mr-1 text-muted"></i> We owe suppliers
                                <small class="text-muted">&middot; {{ $supplierDue->suppliers }} {{ Str::plural('supplier', $supplierDue->suppliers) }}</small></span>
                            <strong class="text-danger">{{ money($supplierDue->amount) }}</strong>
                        </a>
                    </div>
                    <div class="pp-panel-foot">
                        <span>Total to collect</span>
                        <strong style="color:var(--pp-danger)">{{ money($collect) }}</strong>
                    </div>
                </div>

            </div>
        </div> -->

        <!-- Trends -->
        <!-- <div class="pp-section-title mt-2">Trends</div>
        <div class="row">
            <div class="col-lg-7">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-info-50);color:var(--pp-info)"><i
                                class="fas fa-chart-bar"></i></span>
                        <div>
                            <h3>Last 7 days</h3>
                            <small><i class="pp-dot" style="background:var(--pp-success)"></i> received
                                {{ money($weekIn) }} &nbsp; <i class="pp-dot" style="background:var(--pp-danger)"></i>
                                spent {{ money($weekOut) }}</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="pp-bars">
                            @foreach ($week as $d)
                                <a href="{{ route('report.index', ['from_date' => $d->date->toDateString(), 'to_date' => $d->date->toDateString()]) }}"
                                    class="pp-bar-day {{ $d->date->isToday() ? 'is-today' : '' }}"
                                    title="{{ $d->date->format('D d M') }}: received {{ money($d->in) }}, spent {{ money($d->out) }}, {{ $d->orders }} {{ Str::plural('order', $d->orders) }}">
                                    <div class="pp-bar-pair">
                                        <span class="pp-bar is-in" style="height: {{ round($d->in * 100 / $weekMax, 1) }}%"></span>
                                        <span class="pp-bar is-out" style="height: {{ round($d->out * 100 / $weekMax, 1) }}%"></span>
                                    </div>
                                    <small class="pp-bar-value">{{ $d->in ? money($d->in) : '—' }}</small>
                                    <small class="pp-bar-label">{{ $d->date->isToday() ? 'Today' : $d->date->format('D') }}</small>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="pp-panel">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-success-50);color:var(--pp-success)"><i
                                class="fas fa-calendar-alt"></i></span>
                        <div>
                            <h3>{{ $month->label }} so far</h3>
                            <small>Compared with {{ $month->beforeLabel }}</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        @foreach ([['Orders', 'orders', false, false], ['Order value', 'value', true, false], ['Received', 'received', true, false], ['Expenses', 'expenses', true, true]] as [$label, $key, $isMoney, $lowerBetter])
                            <div class="pp-row">
                                <span>{{ $label }}</span>
                                <span class="d-flex align-items-center" style="gap:.5rem">
                                    {!! $change($month->now->$key, $month->before->$key, $lowerBetter) !!}
                                    <strong>{{ $isMoney ? money($month->now->$key) : number_format($month->now->$key) }}</strong>
                                </span>
                            </div>
                        @endforeach
                    </div>
                    <div class="pp-panel-foot">
                        <span>Net (received &minus; expenses)</span>
                        @php $monthNet = $month->now->received - $month->now->expenses; @endphp
                        <strong style="color:{{ $monthNet < 0 ? 'var(--pp-danger)' : 'var(--pp-success)' }}">{{ money($monthNet) }}</strong>
                    </div>
                </div>
            </div>
        </div> -->

        <!-- Orders pipeline -->
        <div class="pp-section-title mt-2">All orders &middot; {{ number_format($totalOrder) }}</div>
        <div class="row">
            @foreach ($statusTiles as $status => [$tone, $icon, $hint])
                <div class="col-lg-3 col-6">
                    <a href="{{ route('orders.index', ['status' => $status]) }}" class="pp-stat {{ $tone }}">
                        <div class="pp-stat-top">
                            <span class="pp-stat-label">{{ $status }}</span>
                            <span class="pp-stat-icon"><i class="fas {{ $icon }}"></i></span>
                        </div>
                        <div class="pp-stat-value">{{ number_format($statusCounts[$status] ?? 0) }}</div>
                        <span class="pp-stat-link">{{ $hint }} <i class="fas fa-arrow-right"></i></span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>

@endsection
