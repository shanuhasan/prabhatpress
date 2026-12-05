@extends('layouts.app')
@section('title', 'Users')
@section('users', 'active')
@section('content')
    @php
        $filtersOn = Request::filled('keyword') || Request::filled('status');
        $me = auth()->id();
        $monthQuery = ['from_date' => now()->startOfMonth()->toDateString(), 'to_date' => today()->toDateString()];
    @endphp

    <div class="container-fluid">
        <div class="pp-page-head">
            <div>
                <span class="pp-eyebrow">{{ $summary->active }} active
                    {{ Str::plural('user', $summary->active) }}{{ $filtersOn ? ' · filtered' : '' }}</span>
                <h1>Users</h1>
                <p>Who can log in, and the online money going into and out of each account.</p>
            </div>
            <div class="pp-page-actions">
                <a href="{{ route('user.create') }}" class="btn btn-primary">
                    <i class="fas fa-user-plus mr-1"></i> New User
                </a>
            </div>
        </div>

        @include('message')

        <!-- Summary -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <a href="{{ route('user.index', ['status' => 1]) }}" class="pp-stat pp-tone-primary">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Active</span>
                        <span class="pp-stat-icon"><i class="fas fa-user-check"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->active) }}</div>
                    <span class="pp-stat-link">Can log in</span>
                </a>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ route('user.index', ['status' => 0]) }}" class="pp-stat pp-tone-warning">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Blocked</span>
                        <span class="pp-stat-icon"><i class="fas fa-user-lock"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ number_format($summary->blocked) }}</div>
                    <span class="pp-stat-link">Can't log in</span>
                </a>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ route('report.onlinePayment', $monthQuery) }}" class="pp-stat pp-tone-success">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Online received</span>
                        <span class="pp-stat-icon"><i class="fas fa-arrow-down"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($summary->online_in) }}</div>
                    <span class="pp-stat-link">{{ $monthLabel }}, all accounts <i class="fas fa-arrow-right"></i></span>
                </a>
            </div>
            <div class="col-lg-3 col-6">
                <a href="{{ route('expenses.index', $monthQuery + ['method' => 'Online']) }}" class="pp-stat pp-tone-danger">
                    <div class="pp-stat-top">
                        <span class="pp-stat-label">Online spent</span>
                        <span class="pp-stat-icon"><i class="fas fa-arrow-up"></i></span>
                    </div>
                    <div class="pp-stat-value">{{ money($summary->online_out) }}</div>
                    <span class="pp-stat-link">{{ $monthLabel }} expenses <i class="fas fa-arrow-right"></i></span>
                </a>
            </div>
        </div>

        <!-- List -->
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:.5rem">
                <h3 class="card-title mb-0">All users <small class="text-muted ml-1">activity is for {{ $monthLabel }}</small></h3>
                <form action="" method="get" class="d-flex flex-wrap align-items-center pp-inline-filters" style="gap:.5rem">
                    <input type="text" value="{{ Request::get('keyword') }}" name="keyword" class="form-control"
                        placeholder="Name, email or phone">
                    <select name="status" class="form-control" onchange="this.form.submit()">
                        <option value="">Active &amp; blocked</option>
                        <option value="1" {{ Request::get('status') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ Request::get('status') === '0' ? 'selected' : '' }}>Blocked</option>
                    </select>
                    <button type="submit" class="btn btn-default"><i class="fas fa-search"></i></button>
                    @if ($filtersOn)
                        <a href="{{ route('user.index') }}" class="btn btn-link px-1">Reset</a>
                    @endif
                </form>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap pp-report-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Phone</th>
                            <th class="text-right">Orders added</th>
                            <th class="text-right">Online received</th>
                            <th class="text-right">Online spent</th>
                            <th>Last order added</th>
                            <th>Access</th>
                            <th class="text-right" width="70">Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            @php
                                $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
                                    ->map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                                $isMe = (int) $user->id === (int) $me;
                            @endphp
                            <tr class="{{ $user->status != 1 ? 'pp-row-muted' : '' }}">
                                <td>
                                    <div class="d-flex align-items-center" style="gap:.65rem">
                                        <span class="pp-avatar" style="width:36px;height:36px;font-size:.8rem">{{ $initials ?: '?' }}</span>
                                        <div>
                                            <span class="font-weight-bold">{{ $user->name }}</span>
                                            @if ($isMe)
                                                <span class="badge badge-info ml-1">You</span>
                                            @endif
                                            <div class="small text-muted">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($user->phone)
                                        <a href="tel:{{ $user->phone }}" class="text-reset">{{ $user->phone }}</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($user->orders_added)
                                        {{ number_format($user->orders_added) }}
                                    @else
                                        <span class="text-muted">0</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ((float) $user->online_in > 0)
                                        <a href="{{ route('report.onlinePayment', $monthQuery + ['account' => $user->id]) }}"
                                            class="font-weight-bold" style="color:var(--pp-success)"
                                            title="Online payments into this account">{{ money($user->online_in) }}</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ((float) $user->online_out > 0)
                                        <a href="{{ route('expenses.index', $monthQuery + ['method' => 'Online', 'account' => $user->id]) }}"
                                            class="text-danger" title="Online expenses from this account">{{ money($user->online_out) }}</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted">
                                    @if ($user->last_order_at)
                                        {{ \Carbon\Carbon::parse($user->last_order_at)->format('d-m-Y') }}
                                        <div class="small">{{ \Carbon\Carbon::parse($user->last_order_at)->diffForHumans() }}</div>
                                    @else
                                        Never
                                    @endif
                                </td>
                                <td>
                                    @if ($isMe)
                                        <span class="pp-switch is-on" style="cursor:default" title="You can't block yourself">
                                            <span class="pp-switch-knob"></span> Active
                                        </span>
                                    @else
                                        <form action="{{ route('user.toggle', $user->id) }}" method="post" class="d-inline pp-user-toggle"
                                            data-block="{{ $user->status == 1 ? $user->name : '' }}">
                                            @csrf
                                            <button type="submit" class="pp-switch {{ $user->status == 1 ? 'is-on' : '' }}"
                                                title="{{ $user->status == 1 ? 'Can log in: click to block' : 'Blocked: click to allow login' }}">
                                                <span class="pp-switch-knob"></span>
                                                {{ $user->status == 1 ? 'Active' : 'Blocked' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('user.edit', $user->id) }}" class="btn btn-sm btn-default"
                                        title="Edit"><i class="fas fa-pen"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    {{ $filtersOn ? 'No users match these filters.' : 'No users yet.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex flex-wrap align-items-center justify-content-between" style="gap:.5rem">
                <small class="text-muted">Blocked users keep their name on old orders and payments. Users are never
                    deleted.</small>
                @if ($users->hasPages())
                    {{ $users->links('pagination::bootstrap-5') }}
                @endif
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $('.pp-user-toggle').on('submit', function() {
            var name = $(this).data('block');
            return !name || confirm('Block ' + name + '? They will not be able to log in.');
        });
    </script>
@endsection
