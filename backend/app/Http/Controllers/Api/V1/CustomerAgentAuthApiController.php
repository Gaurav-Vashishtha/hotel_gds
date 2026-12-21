<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerAgentAuthApiController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        $email = trim($request->input('email'));
        $password = trim($request->input('password'));

        $user = DB::table('tbl_login_detail')
            ->where(fn ($q) => $q->where('fld_email', $email)->orWhere('fld_login_id', $email))
            ->where('fld_password', md5($password))
            ->where('fld_status', '1')
            ->whereIn('fld_login_type', [1, 3])
            ->first();

        if (!$user) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        $agentProfile = ((int)$user->fld_login_type === 3)
            ? DB::table('tbl_agent_details')->where('fld_email', $user->fld_login_id)->first()
            : null;

        return response()->json([
            'user' => [
                'id' => $user->fld_id,
                'name' => $user->fld_name,
                'email' => $user->fld_email,
                'login_id' => $user->fld_login_id,
                'login_type' => (int) $user->fld_login_type,
                'role' => ((int)$user->fld_login_type === 3) ? 'travel_agent' : 'customer',
            ],
            'agent_profile' => $agentProfile,
        ]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:350',
            'password' => 'required|string|min:4',
            'type' => 'nullable|in:customer,agent',
        ]);

        $email = trim($request->input('email'));
        if (DB::table('tbl_login_detail')->where('fld_login_id', $email)->orWhere('fld_email', $email)->exists()) {
            return response()->json(['message' => 'Email is already registered.'], 422);
        }

        $isAgent = $request->input('type') === 'agent';

        if ($isAgent) {
            DB::table('tbl_agent_details')->insert([
                'fld_name' => trim($request->input('name')),
                'fld_lname' => (string) $request->input('lname', ''),
                'fld_email' => $email,
                'fld_compname' => (string) $request->input('compname', $request->input('name')),
                'fld_address' => (string) $request->input('address', ''),
                'fld_city' => (string) $request->input('city', ''),
                'fld_state' => (string) $request->input('state', ''),
                'fld_country' => (string) $request->input('country', ''),
                'fld_zipcode' => (string) $request->input('zipcode', ''),
                'fld_tele' => (string) $request->input('phone', ''),
                'fld_fax' => '',
                'fld_mobile' => (string) $request->input('mobile', ''),
                'fld_message' => (string) $request->input('message', ''),
            ]);
        } else {
            DB::table('tbl_registration')->insert([
                'fld_name' => trim($request->input('name')),
                'fld_email' => $email,
                'fld_password' => md5($request->input('password')),
                'fld_address' => (string) $request->input('address', ''),
                'fld_city' => (int) $request->input('city', 0),
                'fld_state' => (int) $request->input('state', 0),
                'fld_country' => (int) $request->input('country', 1),
                'fld_zip' => (string) $request->input('zipcode', ''),
                'fld_telephone_o' => '',
                'fld_telephone_h' => '',
                'fld_mobile' => (string) $request->input('mobile', ''),
            ]);
        }

        $loginId = DB::table('tbl_login_detail')->insertGetId([
            'fld_name' => trim($request->input('name')),
            'fld_email' => $email,
            'fld_login_id' => $email,
            'fld_password' => md5($request->input('password')),
            'fld_login_type' => $isAgent ? 3 : 1,
            'fld_hotelid' => 0,
            'fld_parent_id' => 0,
            'fld_status' => '1',
            'fld_cms' => '0', 'fld_home' => '0', 'fld_taxs' => '0', 'fld_canc_policy' => '0',
            'fld_child_policy' => '0', 'fld_about_us' => '0', 'fld_amenity' => '0', 'fld_rooms' => '0',
            'fld_deals' => '0', 'fld_tariffs' => '0', 'fld_resturant' => '0', 'fld_promotional_price' => '0',
            'fld_promotional_inventory' => '0', 'fld_banqutes' => '0', 'fld_attraction' => '0', 'fld_photo_gallery' => '0',
            'fld_inventory' => '0', 'fld_booking' => '0',
            'fld_address' => (string) $request->input('address', ''),
            'fld_city' => 0, 'fld_state' => 0, 'fld_country' => 0,
            'fld_zip' => '', 'fld_telephone_o' => '', 'fld_telephone_h' => '',
            'fld_mobile' => (string) $request->input('mobile', ''),
        ]);

        return response()->json([
            'message' => $isAgent ? 'Travel Agent registered.' : 'Customer registered.',
            'user' => [
                'id' => $loginId,
                'name' => trim($request->input('name')),
                'email' => $email,
                'login_type' => $isAgent ? 3 : 1,
                'role' => $isAgent ? 'travel_agent' : 'customer',
            ],
        ], 201);
    }

    public function agentDashboard(Request $request)
    {
        $email = trim((string) $request->input('email', ''));
        $agentLogin = DB::table('tbl_login_detail')->where('fld_login_id', $email)->where('fld_login_type', 3)->first();
        if (!$agentLogin) {
            return response()->json(['message' => 'Agent not found.'], 404);
        }

        $profile = DB::table('tbl_agent_details')->where('fld_email', $email)->first();
        $bookings = DB::table('tbl_booking as b')
            ->leftJoin('fld_booking_contact as bc', function ($join) {
                $join->on('bc.fld_bookingid', '=', 'b.fld_id')->on('bc.fld_version', '=', 'b.fld_version');
            })
            ->where('b.fld_agentid', $agentLogin->fld_id)
            ->select('b.*', 'bc.fld_name as guest_name', 'bc.fld_arrival_date', 'bc.fld_departure_date', 'bc.fld_bookingamount')
            ->orderByDesc('b.fld_id')
            ->limit(50)
            ->get();

        return response()->json([
            'profile' => $profile,
            'bookings' => $bookings,
        ]);
    }

    public function updateAgentProfile(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        DB::table('tbl_agent_details')
            ->where('fld_email', $request->input('email'))
            ->update([
                'fld_name' => (string) $request->input('fld_name', ''),
                'fld_lname' => (string) $request->input('fld_lname', ''),
                'fld_compname' => (string) $request->input('fld_compname', ''),
                'fld_address' => (string) $request->input('fld_address', ''),
                'fld_mobile' => (string) $request->input('fld_mobile', ''),
                'fld_tele' => (string) $request->input('fld_tele', ''),
                'fld_pan' => (string) $request->input('fld_pan', ''),
                'fld_bankaccountname1' => (string) $request->input('fld_bankaccountname1', ''),
                'fld_bankaccountno1' => (string) $request->input('fld_bankaccountno1', ''),
                'fld_bankname1' => (string) $request->input('fld_bankname1', ''),
                'fld_branchname1' => (string) $request->input('fld_branchname1', ''),
                'fld_rtgs1' => (string) $request->input('fld_rtgs1', ''),
            ]);
        return response()->json(['message' => 'Profile updated.']);
    }
}
