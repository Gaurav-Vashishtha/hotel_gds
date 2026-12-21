<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (AdminAuth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'userid' => 'required|string',
            'password' => 'required|string',
        ]);

        $userId = trim($request->input('userid'));
        $password = trim($request->input('password'));

        // 1. Super Admin login against tbl_administrator
        $superAdmin = DB::table('tbl_administrator')
            ->where('fld_admin_userid', $userId)
            ->where('fld_admin_userpass', $password)
            ->first();

        if ($superAdmin) {
            session([
                'admin_role' => 'super_admin',
                'admin_id' => $superAdmin->fld_id,
                'admin_login_id' => $superAdmin->fld_admin_userid,
                'admin_email' => $superAdmin->fld_email,
                'admin_last_login' => $superAdmin->fld_lastlogin,
                'admin_last_ip' => $superAdmin->fld_ipaddress,
                'admin_current_ip' => $request->ip(),
                'admin_usd_inr' => (float) $superAdmin->fld_inrvalue,
                'admin_hotel_ids' => [],
                'admin_parent_id' => 0,
                'admin_permissions' => [],
            ]);

            DB::table('tbl_administrator')
                ->where('fld_id', $superAdmin->fld_id)
                ->update([
                    'fld_lastlogin' => now()->format('Y-m-d H:i:s'),
                    'fld_ipaddress' => $request->ip(),
                ]);

            return redirect()->route('admin.dashboard');
        }

        // 2. Hotel Admin / Parent Hotel Chain Admin login against tbl_login_detail
        $hotelUser = DB::table('tbl_login_detail')
            ->where('fld_login_id', $userId)
            ->where('fld_password', md5($password))
            ->where('fld_status', '1')
            ->where('fld_login_type', 2)
            ->first();

        if ($hotelUser) {
            $hotelIds = [];
            if ((int) $hotelUser->fld_hotelid > 0) {
                $hotelIds = [(int) $hotelUser->fld_hotelid];
            } elseif ((int) $hotelUser->fld_parent_id > 0) {
                $hotelIds = DB::table('tbl_hotel_info')
                    ->where('fld_parentid', $hotelUser->fld_parent_id)
                    ->pluck('fld_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            $permissions = [];
            foreach (AdminAuth::PERMISSION_MAP as $key => $column) {
                $permissions[$key] = ((string) ($hotelUser->{$column} ?? '0')) === '1';
            }
            $permissions['cms'] = ((string) ($hotelUser->fld_cms ?? '0')) === '1';

            session([
                'admin_role' => 'hotel_admin',
                'admin_id' => $hotelUser->fld_id,
                'admin_login_id' => $hotelUser->fld_login_id,
                'admin_name' => $hotelUser->fld_name ?: $hotelUser->fld_login_id,
                'admin_email' => $hotelUser->fld_email,
                'admin_current_ip' => $request->ip(),
                'admin_hotel_ids' => $hotelIds,
                'admin_parent_id' => (int) $hotelUser->fld_parent_id,
                'admin_permissions' => $permissions,
            ]);

            if (count($hotelIds) === 1 && (int) $hotelUser->fld_parent_id === 0) {
                return redirect()->to(AdminAuth::firstAllowedHotelRoute($hotelIds[0]));
            }

            return redirect()->route('admin.hotels.index');
        }

        return back()
            ->withInput($request->only('userid'))
            ->withErrors(['userid' => 'Invalid admin username or password. Please try again.']);
    }

    public function logout(Request $request)
    {
        $request->session()->forget([
            'admin_role', 'admin_id', 'admin_login_id', 'admin_name', 'admin_email',
            'admin_last_login', 'admin_last_ip', 'admin_current_ip', 'admin_usd_inr',
            'admin_hotel_ids', 'admin_parent_id', 'admin_permissions',
        ]);

        return redirect()->route('admin.login')->with('success', 'You have been logged out.');
    }

    public function dashboard()
    {
        if (AdminAuth::isHotelAdmin()) {
            $hotelIds = AdminAuth::allowedHotelIds() ?: [0];
            $hotels = DB::table('tbl_hotel_info')->whereIn('fld_id', $hotelIds)->orderBy('fld_hotelname')
                ->paginate(10, ['fld_id', 'fld_hotelname', 'fld_address', 'fld_status']);

            $bookingNos = DB::table('tbl_roominfo')->whereIn('fld_hotel_id', $hotelIds)->select('fld_bookingno');
            $canBook = AdminAuth::hasPermission('booking');

            return view('admin.dashboard', [
                'isSuper' => false,
                'hotels' => $hotels,
                'canBook' => $canBook,
                'stats' => [
                    'my_hotels' => count(AdminAuth::allowedHotelIds()),
                    'active_hotels' => DB::table('tbl_hotel_info')->whereIn('fld_id', $hotelIds)->where('fld_status', 1)->count(),
                    'bookings' => DB::table('tbl_booking')->whereIn('fld_bookingno', $bookingNos)->count(),
                    'pending' => DB::table('tbl_booking')->whereIn('fld_bookingno', $bookingNos)->where('fld_status', 0)->count(),
                    'active_deals' => DB::table('tbl_deals')->whereIn('fld_hotelid', $hotelIds)->where('fld_showstatus', '1')->count(),
                    'stop_sell' => DB::table('tbl_stopinventory')->whereIn('fld_hotelid', $hotelIds)->where('fld_enddate', '>=', now()->toDateString())->count(),
                ],
                'recentBookings' => $canBook ? $this->recentBookings($bookingNos) : collect(),
            ]);
        }

        $bookingStats = DB::table('tbl_booking')->selectRaw('fld_status, count(*) c')->groupBy('fld_status')->pluck('c', 'fld_status');
        $stats = [
            'total_hotels' => DB::table('tbl_hotel_info')->count(),
            'active_hotels' => DB::table('tbl_hotel_info')->where('fld_status', 1)->count(),
            'pending_registrations' => DB::table('tbl_hotel_info')->where('byfront', '1')->where('fld_status', 0)->count(),
            'total_bookings' => $bookingStats->sum(),
            'pending_bookings' => (int) ($bookingStats[0] ?? 0),
            'confirmed_bookings' => (int) ($bookingStats[1] ?? 0),
            'cancelled_bookings' => (int) ($bookingStats[2] ?? 0),
            'bookings_30d' => DB::table('tbl_booking')->where('fld_booking_date', '>=', now()->subDays(30)->toDateString())->count(),
            'total_cities' => DB::table('tbl_city')->where('fld_status', 1)->count(),
            'travel_agents' => DB::table('tbl_login_detail')->where('fld_login_type', 3)->count(),
            'active_agents' => DB::table('tbl_login_detail')->where('fld_login_type', 3)->where('fld_status', '1')->count(),
            'hotel_logins' => DB::table('tbl_login_detail')->where('fld_login_type', 2)->count(),
            'active_deals' => DB::table('tbl_deals')->where('fld_showstatus', '1')->count(),
        ];

        $pendingHotels = DB::table('tbl_hotel_info')->where('byfront', '1')->where('fld_status', 0)
            ->orderByDesc('fld_id')->limit(5)->get(['fld_id', 'fld_hotelname', 'fld_add_date']);

        return view('admin.dashboard', [
            'isSuper' => true,
            'stats' => $stats,
            'recentBookings' => $this->recentBookings(null),
            'pendingHotels' => $pendingHotels,
        ]);
    }

    private function recentBookings($bookingNos)
    {
        return DB::table('tbl_booking as b')
            ->leftJoin('fld_booking_contact as bc', fn ($j) => $j->on('bc.fld_bookingid', '=', 'b.fld_id')->on('bc.fld_version', '=', 'b.fld_version'))
            ->when($bookingNos, fn ($q) => $q->whereIn('b.fld_bookingno', $bookingNos))
            ->select('b.fld_id', 'b.fld_bookingno', 'b.fld_status', 'b.fld_booking_date', 'bc.fld_name as guest_name',
                'bc.fld_email as guest_email', 'bc.fld_arrival_date', 'bc.fld_departure_date')
            ->orderByDesc('b.fld_id')->limit(8)->get();
    }

    private function currentAccount(): ?object
    {
        return AdminAuth::isSuperAdmin()
            ? DB::table('tbl_administrator')->where('fld_id', session('admin_id'))->first()
            : DB::table('tbl_login_detail')->where('fld_login_id', session('admin_login_id'))->first();
    }

    public function showChangePassword()
    {
        $account = $this->currentAccount();
        $userid = AdminAuth::isSuperAdmin() ? ($account->fld_admin_userid ?? session('admin_login_id')) : ($account->fld_login_id ?? session('admin_login_id'));
        $email = $account->fld_email ?? '';

        return view('admin.auth.change-password', compact('userid', 'email'));
    }

    public function updateChangePassword(Request $request)
    {
        $account = $this->currentAccount();
        abort_unless($account, 403);
        $isSuper = AdminAuth::isSuperAdmin();

        $data = $request->validate([
            'current_password' => ['required', 'string', function ($attr, $value, $fail) use ($account, $isSuper) {
                $ok = $isSuper ? hash_equals((string) $account->fld_admin_userpass, trim($value))
                    : hash_equals((string) $account->fld_password, md5(trim($value)));
                if (!$ok) {
                    $fail('The current password is incorrect.');
                }
            }],
            'email' => [$isSuper ? 'nullable' : 'required', 'email', 'max:'.($isSuper ? 200 : 350)],
            // tbl_administrator stores the password in a varchar(30); spaces at the ends are trimmed on login.
            'new_password' => ['nullable', 'string', 'min:6', 'max:30', 'confirmed', 'not_regex:/^\s|\s$/'],
        ], [
            'new_password.not_regex' => 'The new password cannot start or end with a space.',
        ]);

        $update = [];
        if ($request->has('email')) {
            $update['fld_email'] = (string) ($data['email'] ?? '');
        }
        if (!empty($data['new_password'])) {
            $update[$isSuper ? 'fld_admin_userpass' : 'fld_password'] = $isSuper ? $data['new_password'] : md5($data['new_password']);
        }
        if (!$update) {
            return back()->with('info', 'Nothing to change.');
        }

        $isSuper
            ? DB::table('tbl_administrator')->where('fld_id', $account->fld_id)->update($update)
            : DB::table('tbl_login_detail')->where('fld_id', $account->fld_id)->update($update);
        if (array_key_exists('fld_email', $update)) {
            session(['admin_email' => $update['fld_email']]);
        }

        return back()->with('success', !empty($data['new_password']) ? 'Password updated.' : 'Account e-mail updated.');
    }
}
