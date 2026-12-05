<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Staff logins. A user is also an "account" that online payments go into
 * (order_items.in_account) or come out of (expenses.from_account).
 * Users are never deleted, only blocked (status 0), so old records keep a name.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $monthStart = now()->startOfMonth();

        $users = $this->withActivity(User::query(), $monthStart)
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $kw = '%' . trim($request->get('keyword')) . '%';
                $q->where(fn($w) => $w->where('users.name', 'like', $kw)
                    ->orWhere('users.email', 'like', $kw)
                    ->orWhere('users.phone', 'like', $kw));
            })
            ->when(in_array((string) $request->get('status'), ['0', '1'], true),
                fn($q) => $q->where('users.status', (int) $request->get('status')))
            ->orderByDesc('users.status')
            ->orderBy('users.name')
            ->paginate(100)
            ->withQueryString();

        $summary = (object) [
            'active' => User::where('status', 1)->count(),
            'blocked' => User::where('status', '<>', 1)->count(),
            'online_in' => (float) DB::table('order_items')->where('payment_method', 'Online')
                ->where('created_at', '>=', $monthStart)->sum('amount'),
            'online_out' => (float) DB::table('expenses')->where('payment_method', 'Online')
                ->where('created_at', '>=', $monthStart)->sum('amount'),
        ];

        return view('user.index', [
            'users' => $users,
            'summary' => $summary,
            'monthLabel' => $monthStart->format('M Y'),
        ]);
    }

    /**
     * This month's activity per user: orders added, online money received
     * into their account and online expenses paid from it.
     */
    private function withActivity($query, Carbon $since)
    {
        $orders = DB::table('orders')->where('created_at', '>=', $since)
            ->groupBy('created_by')->select('created_by as user_id', DB::raw('COUNT(*) as orders_added'));
        $in = DB::table('order_items')->where('payment_method', 'Online')->where('created_at', '>=', $since)
            ->groupBy('in_account')->select('in_account as user_id', DB::raw('SUM(amount) as online_in'));
        $out = DB::table('expenses')->where('payment_method', 'Online')->where('created_at', '>=', $since)
            ->groupBy('from_account')->select('from_account as user_id', DB::raw('SUM(amount) as online_out'));
        $lastOrder = DB::table('orders')->groupBy('created_by')
            ->select('created_by as user_id', DB::raw('MAX(created_at) as last_order_at'));

        return $query
            ->leftJoinSub($orders, 'ord', 'ord.user_id', '=', 'users.id')
            ->leftJoinSub($in, 'oin', 'oin.user_id', '=', 'users.id')
            ->leftJoinSub($out, 'oout', 'oout.user_id', '=', 'users.id')
            ->leftJoinSub($lastOrder, 'lo', 'lo.user_id', '=', 'users.id')
            ->select('users.*', 'ord.orders_added', 'oin.online_in', 'oout.online_out', 'lo.last_order_at');
    }

    public function create()
    {
        return view('user.create');
    }

    public function store(Request $request)
    {
        $validator = $this->validator($request);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput($request->except('password', 'password_confirmation'));
        }

        $model = new User();
        $model->role = 1;
        $this->fill($model, $request);
        $model->save();

        return redirect()->route('user.index')->with('success', "{$model->name} added." .
            ($model->status == 1 ? ' They can log in now.' : ' They are blocked until you activate them.'));
    }

    public function edit($id, Request $request)
    {
        $user = User::find($id);
        if (empty($user)) {
            return redirect()->route('user.index')->with('error', 'User not found.');
        }

        $activity = $this->withActivity(User::whereKey($user->id), now()->startOfMonth())->first();
        $allTime = (object) [
            'orders_added' => DB::table('orders')->where('created_by', $user->id)->count(),
            'online_in' => (float) DB::table('order_items')->where('payment_method', 'Online')->where('in_account', $user->id)->sum('amount'),
            'online_out' => (float) DB::table('expenses')->where('payment_method', 'Online')->where('from_account', $user->id)->sum('amount'),
        ];

        return view('user.edit', [
            'user' => $user,
            'activity' => $activity,
            'allTime' => $allTime,
            'isSelf' => (int) $user->id === (int) $request->user()->id,
        ]);
    }

    public function update($id, Request $request)
    {
        $model = User::find($id);
        if (empty($model)) {
            return redirect()->route('user.index')->with('error', 'User not found.');
        }

        $validator = $this->validator($request, $model);
        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput($request->except('password', 'password_confirmation'));
        }

        // Don't let a user block their own account and lock themselves out.
        if ((int) $model->id === (int) $request->user()->id && (int) $request->status !== 1) {
            return Redirect::back()->withInput($request->except('password', 'password_confirmation'))
                ->with('error', 'You cannot block your own account.');
        }

        $passwordChanged = $request->filled('password');
        $this->fill($model, $request);
        $model->save();

        return redirect()->route('user.index')->with('success', "{$model->name} updated." .
            ($passwordChanged ? ' The new password works from their next login.' : ''));
    }

    /** Block / unblock from the list. */
    public function toggle($id, Request $request)
    {
        $model = User::find($id);
        if (empty($model)) {
            return redirect()->back()->with('error', 'User not found.');
        }
        if ((int) $model->id === (int) $request->user()->id) {
            return redirect()->back()->with('error', 'You cannot block your own account.');
        }

        $model->status = $model->status == 1 ? 0 : 1;
        $model->save();

        return redirect()->back()->with('success', $model->status == 1
            ? "{$model->name} can log in again."
            : "{$model->name} is blocked and can't log in. Their name stays on old records.");
    }

    /** Kept for old links: "deleting" a user only blocks them. */
    public function destroy($id, Request $request)
    {
        $model = User::find($id);
        if (empty($model)) {
            $request->session()->flash('error', 'User not found.');
            return response()->json(['status' => true, 'message' => 'User not found.']);
        }

        if ((int) $model->id === (int) $request->user()->id) {
            $request->session()->flash('error', 'You cannot block your own account.');
            return response()->json(['status' => true, 'message' => 'You cannot block your own account.']);
        }

        $model->status = 0;
        $model->save();

        $request->session()->flash('success', "{$model->name} is blocked.");

        return response()->json(['status' => true, 'message' => 'User blocked.']);
    }

    private function validator(Request $request, ?User $user = null)
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => preg_replace('/[^0-9]/', '', (string) $request->input('phone')),
        ]);

        return Validator::make($request->all(), [
            'name' => 'required|string|min:3|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => 'required|digits_between:10,13',
            'status' => 'required|in:0,1',
            // required for a new user; on edit, blank keeps the current password
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:5', 'confirmed'],
        ], [
            'name.required' => 'Enter the name.',
            'name.min' => 'Name must be at least 3 characters.',
            'email.required' => 'Enter the email. It is used to log in.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'Another user already logs in with this email.',
            'phone.required' => 'Enter the phone number.',
            'phone.digits_between' => 'Enter a valid phone number (10 to 13 digits).',
            'password.required' => 'Set a password for the new user.',
            'password.min' => 'Password must be at least 5 characters.',
            'password.confirmed' => "The two passwords don't match.",
        ]);
    }

    private function fill(User $model, Request $request): void
    {
        $model->name = trim($request->name);
        $model->email = $request->email;
        $model->phone = $request->phone;
        $model->status = (int) $request->status;
        if ($request->filled('password')) {
            $model->password = Hash::make($request->password);
        }
    }
}
