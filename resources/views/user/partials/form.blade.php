{{-- User form, shared by user/create and user/edit. Edit needs $user, $activity, $allTime and $isSelf. --}}
@php
    $editing = isset($user) && $user;
    $isSelf = $isSelf ?? false;
    $val = fn($field) => old($field, $editing ? $user->{$field} : '');
    $status = (string) old('status', $editing ? (int) $user->status : 1);
@endphp

<div class="container-fluid">
    <div class="pp-page-head">
        <div>
            <span class="pp-eyebrow">{{ $editing ? 'User · added ' . ($user->created_at ? $user->created_at->format('d M Y') : '') : 'Users' }}</span>
            <h1>{{ $editing ? ($isSelf ? 'Your account' : 'Edit user') : 'New user' }}</h1>
            <p>{{ $editing ? 'Change login details, phone or access for ' . $user->name . '.' : 'Give someone a login. They also become an account that online payments can go into.' }}</p>
        </div>
        <div class="pp-page-actions">
            <a href="{{ route('user.index') }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i> Users
            </a>
        </div>
    </div>

    @include('message')

    <div class="row">
        <div class="col-lg-7">
            <form action="{{ $editing ? route('user.update', $user->id) : route('user.store') }}" method="post"
                id="pp-user-form" novalidate autocomplete="off">
                @csrf
                <div class="card">
                    <div class="card-body pb-1">
                        <h6 class="pp-form-section">Details</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name">Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" {{ $editing ? '' : 'autofocus' }}
                                        class="form-control @error('name') is-invalid @enderror"
                                        placeholder="Full name" value="{{ $val('name') }}">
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
                                        <input type="tel" name="phone" id="phone" inputmode="numeric"
                                            class="form-control @error('phone') is-invalid @enderror"
                                            placeholder="10-digit mobile number" value="{{ $val('phone') }}">
                                        @error('phone')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h6 class="pp-form-section">Login</h6>
                        <div class="mb-3">
                            <label for="email">Email <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><i
                                            class="fas fa-envelope"></i></span></div>
                                <input type="email" name="email" id="email" autocomplete="off"
                                    class="form-control @error('email') is-invalid @enderror"
                                    placeholder="Used to log in" value="{{ $val('email') }}">
                                @error('email')
                                    <p class="invalid-feedback">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password">{{ $editing ? 'New password' : 'Password' }}
                                        @unless ($editing)
                                            <span class="text-danger">*</span>
                                        @endunless
                                    </label>
                                    <div class="input-group">
                                        <input type="password" name="password" id="password" autocomplete="new-password"
                                            class="form-control @error('password') is-invalid @enderror"
                                            placeholder="{{ $editing ? 'Leave blank to keep the current one' : 'At least 5 characters' }}">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-default pp-show-pass" tabindex="-1"
                                                title="Show / hide"><i class="fas fa-eye"></i></button>
                                        </div>
                                        @error('password')
                                            <p class="invalid-feedback">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password_confirmation">Confirm password</label>
                                    <input type="password" name="password_confirmation" id="password_confirmation"
                                        autocomplete="new-password" class="form-control" placeholder="Type it again">
                                    <small class="d-block mt-1" id="pp-pass-hint">&nbsp;</small>
                                </div>
                            </div>
                        </div>

                        <h6 class="pp-form-section">Access</h6>
                        <div class="mb-3">
                            <div class="btn-group btn-group-toggle w-100 pp-method" data-toggle="buttons">
                                @foreach (['1' => ['Can log in', 'fa-user-check'], '0' => ['Blocked', 'fa-user-lock']] as $value => [$label, $icon])
                                    <label class="btn btn-default {{ $status === (string) $value ? 'active' : '' }} {{ $isSelf && (string) $value === '0' ? 'disabled' : '' }}">
                                        <input type="radio" name="status" value="{{ $value }}" autocomplete="off"
                                            {{ $status === (string) $value ? 'checked' : '' }}
                                            {{ $isSelf && (string) $value === '0' ? 'disabled' : '' }}>
                                        <i class="fas {{ $icon }} mr-1"></i> {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            @error('status')
                                <p class="text-danger small mt-1">{{ $message }}</p>
                            @enderror
                            <small class="text-muted d-block mt-1">
                                {{ $isSelf ? "You can't block your own account." : 'Blocked users cannot log in. Their name stays on old orders and payments.' }}
                            </small>
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check mr-1"></i> {{ $editing ? 'Update user' : 'Create user' }}
                        </button>
                        <a href="{{ route('user.index') }}" class="btn btn-link text-muted ml-auto">Cancel</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            @if ($editing)
                <div class="pp-panel pp-panel-auto">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-success-50);color:var(--pp-success)"><i
                                class="fas fa-wallet"></i></span>
                        <div>
                            <h3>Account activity</h3>
                            <small>This month &middot; all time</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="pp-row">
                            <span>Orders added</span>
                            <strong>{{ number_format($activity->orders_added ?? 0) }} <small
                                    class="text-muted font-weight-normal">&middot; {{ number_format($allTime->orders_added) }}</small></strong>
                        </div>
                        <a href="{{ route('report.onlinePayment', ['year' => 'all', 'account' => $user->id]) }}"
                            class="pp-row text-reset">
                            <span>Online received</span>
                            <strong style="color:var(--pp-success)">{{ money($activity->online_in ?? 0) }} <small
                                    class="text-muted font-weight-normal">&middot; {{ money($allTime->online_in) }}</small></strong>
                        </a>
                        <a href="{{ route('expenses.index', ['year' => 'all', 'method' => 'Online', 'account' => $user->id]) }}"
                            class="pp-row text-reset">
                            <span>Online spent</span>
                            <strong class="text-danger">{{ money($activity->online_out ?? 0) }} <small
                                    class="text-muted font-weight-normal">&middot; {{ money($allTime->online_out) }}</small></strong>
                        </a>
                        <div class="pp-row">
                            <span>Last order added</span>
                            <strong>{{ $activity->last_order_at ? \Carbon\Carbon::parse($activity->last_order_at)->format('d-m-Y') : 'Never' }}</strong>
                        </div>
                    </div>
                </div>
            @else
                <div class="pp-panel pp-panel-auto">
                    <div class="pp-panel-head">
                        <span class="pp-stat-icon" style="background:var(--pp-info-50);color:var(--pp-info)"><i
                                class="fas fa-info"></i></span>
                        <div>
                            <h3>Good to know</h3>
                            <small>About new users</small>
                        </div>
                    </div>
                    <div class="pp-panel-body">
                        <div class="pp-row"><span><i class="fas fa-sign-in-alt text-muted mr-2"></i> They log in with the
                                email and password you set here.</span></div>
                        <div class="pp-row"><span><i class="fas fa-mobile-alt text-muted mr-2"></i> They show up as an
                                account when a payment or expense is marked Online.</span></div>
                        <div class="pp-row"><span><i class="fas fa-user-lock text-muted mr-2"></i> Block them any time from the
                                Users list. Nothing they recorded is lost.</span></div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function() {
            var $form = $('#pp-user-form');

            $form.on('change', 'input[name=status]', function() {
                $form.find('.pp-method label').removeClass('active');
                $(this).closest('label').addClass('active');
            });

            $form.on('click', '.pp-show-pass', function() {
                var show = $('#password').attr('type') === 'password';
                $('#password, #password_confirmation').attr('type', show ? 'text' : 'password');
                $(this).find('i').toggleClass('fa-eye fa-eye-slash');
            });

            // tell them straight away if the two passwords differ
            function checkPass() {
                var a = $('#password').val(), b = $('#password_confirmation').val(), $hint = $('#pp-pass-hint');
                if (!a && !b) return $hint.html('&nbsp;');
                if (a.length < 5) return $hint.attr('class', 'd-block mt-1 text-muted').text('At least 5 characters.');
                if (!b) return $hint.attr('class', 'd-block mt-1 text-muted').text('Type it again to confirm.');
                $hint.attr('class', 'd-block mt-1 ' + (a === b ? 'text-success' : 'text-danger'))
                    .text(a === b ? 'Passwords match.' : "Passwords don't match.");
            }
            $('#password, #password_confirmation').on('input', checkPass);

            $form.on('submit', function() {
                $(this).find('button[type=submit]').prop('disabled', true);
            });

            @if ($errors->any())
                $form.find('.is-invalid').first().focus();
            @endif
        })();
    </script>
@endpush
