<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Admin\ListQuery;
use App\Support\Admin\TableSchema;
use App\Support\AdminAuth;
use App\Support\LegacyHelper;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Extranet logins (tbl_login_detail type 2: one hotel or a whole parent chain)
 * and travel-agent accounts (type 3 + tbl_agent_details, linked by e-mail = login id).
 */
class LoginAccountController extends Controller
{
    public const PERMISSION_LABELS = [
        'home' => 'Home page', 'taxes' => 'Taxes', 'canc_policy' => 'Cancellation policy',
        'child_policy' => 'Child policy', 'about' => 'About hotel', 'amenities' => 'Amenities',
        'rooms' => 'Rooms', 'deals' => 'Deals', 'tariffs' => 'Tariffs', 'restaurant' => 'Restaurants',
        'promo_price' => 'Promotional price', 'promo_inv' => 'Promotional inventory', 'banquets' => 'Banquets',
        'attractions' => 'Attractions', 'photos' => 'Photo gallery', 'inventory' => 'Inventory / stop selling',
        'booking' => 'Bookings',
    ];

    private const HOTEL_SORT = [
        'id' => 'l.fld_id', 'login' => 'l.fld_login_id', 'email' => 'l.fld_email',
        'hotel' => 'h.fld_hotelname', 'parent' => 'p.fld_name', 'status' => 'l.fld_status',
    ];

    private const AGENT_SORT = [
        'id' => 'l.fld_id', 'company' => 'd.fld_compname', 'name' => 'd.fld_name',
        'email' => 'l.fld_login_id', 'city' => 'ci.fld_city', 'bookings' => 'bookings', 'status' => 'l.fld_status',
    ];

    /** Bank-account columns per account number (1..3) of tbl_agent_details. */
    public const BANK_FIELDS = [
        'bankaccountname' => 'Account name', 'bankaccountno' => 'Account number', 'bankname' => 'Bank name',
        'branchname' => 'Branch', 'branchaddress' => 'Branch address', 'micr' => 'MICR', 'rtgs' => 'RTGS / IFSC',
        'rounting' => 'Routing no.', 'swift' => 'SWIFT', 'bsb' => 'BSB', 'iban' => 'IBAN', 'paymentcurr' => 'Payment currency',
    ];

    // =====================================================================
    // HOTEL & PARENT-CHAIN LOGINS
    // =====================================================================

    public function hotelLogins(Request $request)
    {
        $this->authorizeHotelLogins();
        $query = $this->hotelLoginQuery()
            ->select('l.fld_id', 'l.fld_name', 'l.fld_email', 'l.fld_login_id', 'l.fld_hotelid', 'l.fld_parent_id',
                'l.fld_status', 'l.fld_mobile', 'l.fld_cms', 'h.fld_hotelname', 'p.fld_name as parent_name',
                ...array_map(fn ($c) => 'l.'.$c, array_values(AdminAuth::PERMISSION_MAP)));

        ListQuery::search($query, $request->input('q'), ['l.fld_id', 'l.fld_login_id', 'l.fld_email', 'l.fld_name', 'h.fld_hotelname', 'p.fld_name']);
        if (in_array($request->input('status'), ['0', '1'], true)) {
            $query->where('l.fld_status', $request->input('status'));
        }
        if ($request->input('scope') === 'hotel') {
            $query->where('l.fld_hotelid', '>', 0);
        } elseif ($request->input('scope') === 'group') {
            $query->where(fn ($q) => $q->whereNull('l.fld_hotelid')->orWhere('l.fld_hotelid', 0));
        }
        if ($request->filled('parent') && ctype_digit((string) $request->input('parent'))) {
            $pid = (int) $request->input('parent');
            $query->where(fn ($q) => $q->where('l.fld_parent_id', $pid)->orWhere('h.fld_parentid', $pid));
        }
        if ($request->filled('hotelid') && ctype_digit((string) $request->input('hotelid'))) {
            $query->where('l.fld_hotelid', (int) $request->input('hotelid'));
        }

        [$sort, $dir] = ListQuery::sort($query, $request, self::HOTEL_SORT, 'id');

        if (ListQuery::wantsExport($request)) {
            return ListQuery::exportCsv($query, [
                'ID' => 'fld_id', 'Login ID' => 'fld_login_id', 'Name' => 'fld_name', 'Email' => 'fld_email', 'Mobile' => 'fld_mobile',
                'Scope' => fn ($r) => (int) $r->fld_hotelid > 0 ? 'Hotel' : 'Group',
                'Hotel' => fn ($r) => (int) $r->fld_hotelid > 0 ? ($r->fld_hotelname ?: '#'.$r->fld_hotelid) : '',
                'Parent chain' => fn ($r) => $r->parent_name ?: '',
                'Permissions' => fn ($r) => implode(', ', array_keys(array_filter($this->permissionsOf($r)))),
                'Status' => fn ($r) => $r->fld_status === '1' ? 'Active' : 'Inactive',
            ], 'hotel-logins');
        }

        $logins = ListQuery::paginate($query, $request);
        $parents = $this->parentOptions();
        $ownLoginId = (string) session('admin_login_id');

        return view('admin.logins.hotels', compact('logins', 'parents', 'sort', 'dir', 'ownLoginId'));
    }

    public function createHotelLogin()
    {
        $this->authorizeHotelLogins();

        return view('admin.logins.hotel-form', $this->hotelFormData(null));
    }

    public function storeHotelLogin(Request $request)
    {
        $this->authorizeHotelLogins();
        $data = $this->validateHotelLogin($request, null);

        $row = [
            'fld_name' => $data['name'] ?: $data['login_id'],
            'fld_email' => $data['email'],
            'fld_login_id' => $data['login_id'],
            'fld_password' => md5($data['password']),
            'fld_hotelid' => $data['scope'] === 'hotel' ? (int) $data['hotel_id'] : 0,
            'fld_parent_id' => $data['scope'] === 'group' ? (int) $data['parent_id'] : 0,
            'fld_login_type' => 2,
            'fld_status' => $request->boolean('status') ? '1' : '0',
            'fld_cms' => $request->boolean('cms') && AdminAuth::hasPermission('cms') ? '1' : '0',
            'fld_mobile' => (string) ($data['mobile'] ?? ''),
        ];
        $granted = $this->grantablePermissions();
        foreach (AdminAuth::PERMISSION_MAP as $key => $col) {
            $row[$col] = in_array($key, $data['perms'] ?? [], true) && in_array($key, $granted, true) ? '1' : '0';
        }

        $id = DB::table('tbl_login_detail')->insertGetId(TableSchema::fillRequired('tbl_login_detail', $row));

        return redirect()->route('admin.hotel-logins.index')->with('success', "Login “{$data['login_id']}” created (#{$id}).");
    }

    public function editHotelLogin(int $id)
    {
        $this->authorizeHotelLogins();

        return view('admin.logins.hotel-form', $this->hotelFormData($this->findHotelLogin($id)));
    }

    public function updateHotelLogin(Request $request, int $id)
    {
        $this->authorizeHotelLogins();
        $login = $this->findHotelLogin($id);
        $isOwn = $this->isOwnLogin($login);
        $data = $this->validateHotelLogin($request, $login);

        $row = [
            'fld_name' => $data['name'] ?: $data['login_id'],
            'fld_email' => $data['email'],
            'fld_login_id' => $data['login_id'],
            'fld_mobile' => (string) ($data['mobile'] ?? ''),
        ];
        if (!empty($data['password'])) {
            $row['fld_password'] = md5($data['password']);
        }
        // You cannot change scope, status or permissions of the account you are signed in with.
        if (!$isOwn) {
            $row['fld_hotelid'] = $data['scope'] === 'hotel' ? (int) $data['hotel_id'] : 0;
            $row['fld_parent_id'] = $data['scope'] === 'group' ? (int) $data['parent_id'] : 0;
            $row['fld_status'] = $request->boolean('status') ? '1' : '0';
            if (AdminAuth::hasPermission('cms')) {
                $row['fld_cms'] = $request->boolean('cms') ? '1' : '0';
            }
            // Only the permissions the editor holds can be switched; the others keep their value.
            foreach ($this->grantablePermissions() as $key) {
                $row[AdminAuth::PERMISSION_MAP[$key]] = in_array($key, $data['perms'] ?? [], true) ? '1' : '0';
            }
        }

        DB::table('tbl_login_detail')->where('fld_id', $id)->update($row);
        if ($isOwn && $row['fld_login_id'] !== $login->fld_login_id) {
            session(['admin_login_id' => $row['fld_login_id']]);
        }

        return redirect()->route('admin.hotel-logins.index')->with('success', "Login “{$data['login_id']}” updated.");
    }

    public function toggleHotelLogin(int $id)
    {
        $this->authorizeHotelLogins();
        $login = $this->findHotelLogin($id);
        if ($this->isOwnLogin($login)) {
            return back()->with('error', 'You cannot deactivate the account you are signed in with.');
        }
        $new = $login->fld_status === '1' ? '0' : '1';
        DB::table('tbl_login_detail')->where('fld_id', $id)->update(['fld_status' => $new]);

        return back()->with('success', "Login “{$login->fld_login_id}” ".($new === '1' ? 'activated.' : 'deactivated.'));
    }

    public function bulkHotelLogins(Request $request)
    {
        $this->authorizeHotelLogins();
        $v = Validator::make($request->all(), [
            'action' => ['required', Rule::in(['activate', 'deactivate'])],
            'ids' => 'required|array|min:1', 'ids.*' => 'integer',
        ], ['ids.required' => 'Select at least one login.']);
        if ($v->fails()) {
            return back()->with('error', $v->errors()->first());
        }

        $ids = $this->hotelLoginQuery()->whereIn('l.fld_id', $request->input('ids'))
            ->where('l.fld_login_id', '!=', (string) session('admin_login_id'))->pluck('l.fld_id');
        $n = DB::table('tbl_login_detail')->whereIn('fld_id', $ids)
            ->update(['fld_status' => $request->input('action') === 'activate' ? '1' : '0']);

        return back()->with('success', "{$ids->count()} login(s) {$request->input('action')}d".($n < $ids->count() ? ' ('.($ids->count() - $n).' already were)' : '').'.');
    }

    public function deleteHotelLogin(int $id)
    {
        $this->authorizeHotelLogins();
        $login = $this->findHotelLogin($id);
        if ($this->isOwnLogin($login)) {
            return back()->with('error', 'You cannot delete the account you are signed in with.');
        }
        DB::table('tbl_login_detail')->where('fld_id', $id)->where('fld_login_type', 2)->delete();

        return redirect()->route('admin.hotel-logins.index')->with('success', "Login “{$login->fld_login_id}” deleted.");
    }

    private function authorizeHotelLogins(): void
    {
        abort_unless(AdminAuth::isSuperAdmin() || AdminAuth::isParentHotelLogin(), 403, 'Only super admins and parent-chain logins can manage hotel logins.');
    }

    /** Type-2 logins visible to the current admin. */
    private function hotelLoginQuery(): Builder
    {
        $query = DB::table('tbl_login_detail as l')
            ->leftJoin('tbl_hotel_info as h', 'l.fld_hotelid', '=', 'h.fld_id')
            ->leftJoin('tbl_parenthotel as p', 'l.fld_parent_id', '=', 'p.fld_id')
            ->where('l.fld_login_type', 2);

        if (!AdminAuth::isSuperAdmin()) {
            $parentId = (int) session('admin_parent_id');
            $hotelIds = AdminAuth::allowedHotelIds() ?: [0];
            $query->where(fn ($q) => $q->where('l.fld_parent_id', $parentId)->orWhereIn('l.fld_hotelid', $hotelIds));
        }

        return $query;
    }

    private function findHotelLogin(int $id): object
    {
        $login = $this->hotelLoginQuery()->where('l.fld_id', $id)
            ->select('l.*', 'h.fld_hotelname', 'p.fld_name as parent_name')->first();
        abort_unless($login, 404);

        return $login;
    }

    private function isOwnLogin(object $login): bool
    {
        return AdminAuth::isHotelAdmin() && strcasecmp($login->fld_login_id, (string) session('admin_login_id')) === 0;
    }

    /** @return string[] permission keys the current admin may hand out */
    private function grantablePermissions(): array
    {
        return array_values(array_filter(array_keys(AdminAuth::PERMISSION_MAP), fn ($k) => AdminAuth::hasPermission($k)));
    }

    /** @return array<string,bool> */
    public function permissionsOf(object $login): array
    {
        $out = [];
        foreach (AdminAuth::PERMISSION_MAP as $key => $col) {
            $out[$key] = isset($login->{$col}) && (string) $login->{$col} === '1';
        }

        return $out;
    }

    /** @return array<int,string> */
    private function parentOptions(): array
    {
        $query = DB::table('tbl_parenthotel')->orderBy('fld_name');
        if (!AdminAuth::isSuperAdmin()) {
            $query->where('fld_id', (int) session('admin_parent_id'));
        }

        return $query->get(['fld_id', 'fld_name', 'fld_status'])
            ->mapWithKeys(fn ($p) => [$p->fld_id => $p->fld_name.((string) $p->fld_status === '1' ? '' : ' (inactive)')])->all();
    }

    private function hotelFormData(?object $login): array
    {
        $ownHotels = null; // null → super admin uses the hotel search box
        if (!AdminAuth::isSuperAdmin()) {
            $ownHotels = DB::table('tbl_hotel_info')->whereIn('fld_id', AdminAuth::allowedHotelIds() ?: [0])
                ->orderBy('fld_hotelname')->pluck('fld_hotelname', 'fld_id')->all();
        }

        return [
            'login' => $login,
            'parents' => $this->parentOptions(),
            'ownHotels' => $ownHotels,
            'grantable' => $this->grantablePermissions(),
            'current' => $login ? $this->permissionsOf($login) : array_fill_keys(array_keys(AdminAuth::PERMISSION_MAP), true),
            'isOwn' => $login ? $this->isOwnLogin($login) : false,
        ];
    }

    private function validateHotelLogin(Request $request, ?object $login): array
    {
        $isOwn = $login && $this->isOwnLogin($login);
        $request->merge([
            'login_id' => trim((string) $request->input('login_id')),
            'email' => trim((string) $request->input('email')),
            'name' => trim((string) $request->input('name')),
        ]);

        $rules = [
            'name' => 'nullable|string|max:255',
            'email' => 'required|email|max:350',
            'mobile' => 'nullable|string|max:20|regex:/^[0-9+\-\s()]*$/',
            'login_id' => ['required', 'string', 'min:3', 'max:200', 'regex:/^\S+$/',
                function ($attr, $value, $fail) use ($login) {
                    $q = DB::table('tbl_login_detail')->where('fld_login_id', $value);
                    if ($login) {
                        $q->where('fld_id', '!=', $login->fld_id);
                    }
                    if ($q->exists()) {
                        $fail('This login ID is already taken.');
                    }
                }],
            'password' => [$login ? 'nullable' : 'required', 'string', 'min:6', 'max:30', 'confirmed'],
            'perms' => 'nullable|array',
            'perms.*' => [Rule::in(array_keys(AdminAuth::PERMISSION_MAP))],
        ];
        if (!$isOwn) {
            $rules['scope'] = ['required', Rule::in(['hotel', 'group'])];
            $rules['hotel_id'] = ['required_if:scope,hotel', 'nullable', 'integer',
                function ($attr, $value, $fail) use ($request) {
                    if ($request->input('scope') !== 'hotel' || !$value) {
                        return;
                    }
                    if (!DB::table('tbl_hotel_info')->where('fld_id', (int) $value)->exists()) {
                        $fail('The selected hotel does not exist.');
                    } elseif (!AdminAuth::canAccessHotel((int) $value)) {
                        $fail('You can only create logins for hotels in your chain.');
                    }
                }];
            $rules['parent_id'] = ['required_if:scope,group', 'nullable', 'integer',
                function ($attr, $value, $fail) use ($request) {
                    if ($request->input('scope') === 'group' && $value && !array_key_exists((int) $value, $this->parentOptions())) {
                        $fail('Choose a valid parent chain.');
                    }
                }];
        }

        $v = Validator::make($request->all(), $rules, [
            'login_id.regex' => 'The login ID cannot contain spaces.',
            'hotel_id.required_if' => 'Choose the hotel this login manages.',
            'parent_id.required_if' => 'Choose the parent chain this login manages.',
            'mobile.regex' => 'The mobile number may only contain digits, spaces and + - ( ).',
        ], ['login_id' => 'login ID', 'hotel_id' => 'hotel', 'parent_id' => 'parent chain']);

        $data = $v->validate();
        if ($isOwn) {
            $data['scope'] = (int) $login->fld_hotelid > 0 ? 'hotel' : 'group';
        }

        return $data;
    }

    // =====================================================================
    // TRAVEL AGENTS
    // =====================================================================

    private function agentQuery(): Builder
    {
        return DB::table('tbl_login_detail as l')
            ->leftJoin('tbl_agent_details as d', 'd.fld_email', '=', 'l.fld_login_id')
            ->leftJoin('tbl_city as ci', 'ci.fld_id', '=', 'd.fld_city')
            ->leftJoin('tbl_state as s', 's.fld_id', '=', 'd.fld_state')
            ->leftJoin('tbl_country as co', 'co.fld_id', '=', 'd.fld_country')
            ->where('l.fld_login_type', 3);
    }

    public function agentLogins(Request $request)
    {
        $query = $this->agentQuery()->select(
            'l.fld_id', 'l.fld_login_id', 'l.fld_status', 'd.fld_id as detail_id', 'd.fld_compname', 'd.fld_name as agent_name',
            'd.fld_lname', 'd.fld_mobile as agent_mobile', 'd.fld_tele', 'ci.fld_city as city_name', 's.fld_state_name', 'co.fld_country_name',
            DB::raw('(select count(*) from tbl_booking b where b.fld_agentid = l.fld_id) as bookings'));

        ListQuery::search($query, $request->input('q'), ['l.fld_id', 'l.fld_login_id', 'd.fld_compname', 'd.fld_name', 'd.fld_lname', 'd.fld_mobile', 'ci.fld_city']);
        if (in_array($request->input('status'), ['0', '1'], true)) {
            $query->where('l.fld_status', $request->input('status'));
        }
        if ($request->filled('country') && ctype_digit((string) $request->input('country'))) {
            $query->where('d.fld_country', $request->input('country'));
        }
        if ($request->input('profile') === 'missing') {
            $query->whereNull('d.fld_id');
        }

        [$sort, $dir] = ListQuery::sort($query, $request, self::AGENT_SORT, 'id');

        if (ListQuery::wantsExport($request)) {
            return ListQuery::exportCsv($query, [
                'ID' => 'fld_id', 'Company' => 'fld_compname',
                'Name' => fn ($r) => trim($r->agent_name.' '.$r->fld_lname), 'Email / login' => 'fld_login_id',
                'Mobile' => 'agent_mobile', 'Phone' => 'fld_tele', 'City' => 'city_name', 'State' => 'fld_state_name',
                'Country' => 'fld_country_name', 'Bookings' => 'bookings',
                'Status' => fn ($r) => $r->fld_status === '1' ? 'Active' : 'Inactive',
            ], 'travel-agents');
        }

        $agents = ListQuery::paginate($query, $request);
        $countries = DB::table('tbl_country')->whereIn('fld_id', DB::table('tbl_agent_details')->select('fld_country'))
            ->orderBy('fld_country_name')->pluck('fld_country_name', 'fld_id')->all();

        return view('admin.logins.agents', compact('agents', 'countries', 'sort', 'dir'));
    }

    public function showAgentLogin(int $id)
    {
        $agent = $this->findAgent($id);
        $bookings = DB::table('tbl_booking as b')
            ->leftJoin('fld_booking_contact as bc', fn ($j) => $j->on('bc.fld_bookingid', '=', 'b.fld_id')->on('bc.fld_version', '=', 'b.fld_version'))
            ->where('b.fld_agentid', $id)->orderByDesc('b.fld_id')->limit(10)
            ->get(['b.fld_id', 'b.fld_bookingno', 'b.fld_booking_date', 'b.fld_status', 'bc.fld_name as guest_name']);
        $bookingCount = DB::table('tbl_booking')->where('fld_agentid', $id)->count();

        return view('admin.logins.agent-show', compact('agent', 'bookings', 'bookingCount'));
    }

    public function createAgentLogin()
    {
        return view('admin.logins.agent-form', $this->agentFormData(null));
    }

    public function storeAgentLogin(Request $request)
    {
        $data = $this->validateAgent($request, null);
        $photo = LegacyHelper::uploadImage($request, 'photo', 'uploads/agent_photo');
        $logo = LegacyHelper::uploadImage($request, 'logo', 'uploads/agent_logo');

        $id = DB::transaction(function () use ($data, $request, $photo, $logo) {
            $detail = $this->agentDetailRow($data) + ['fld_email' => $data['email'], 'fld_photo' => $photo ?? '', 'fld_logo' => $logo ?? ''];
            DB::table('tbl_agent_details')->insert(TableSchema::fillRequired('tbl_agent_details', $detail));

            return DB::table('tbl_login_detail')->insertGetId(TableSchema::fillRequired('tbl_login_detail', [
                'fld_name' => trim($data['name'].' '.($data['lname'] ?? '')),
                'fld_email' => $data['email'],
                'fld_login_id' => $data['email'],
                'fld_password' => md5($data['password']),
                'fld_login_type' => 3,
                'fld_hotelid' => 0,
                'fld_parent_id' => 0,
                'fld_status' => $request->boolean('status') ? '1' : '0',
                'fld_mobile' => mb_substr((string) $data['mobile'], 0, 20),
                'fld_address' => (string) ($data['address'] ?? ''),
            ] + array_fill_keys(array_merge(['fld_cms'], array_values(AdminAuth::PERMISSION_MAP)), '0')));
        });

        return redirect()->route('admin.agent-logins.show', $id)->with('success', 'Travel agent created.');
    }

    public function editAgentLogin(int $id)
    {
        return view('admin.logins.agent-form', $this->agentFormData($this->findAgent($id)));
    }

    public function updateAgentLogin(Request $request, int $id)
    {
        $agent = $this->findAgent($id);
        $data = $this->validateAgent($request, $agent);

        $detail = $this->agentDetailRow($data) + ['fld_email' => $data['email']];
        if ($p = LegacyHelper::uploadImage($request, 'photo', 'uploads/agent_photo')) {
            $detail['fld_photo'] = $p;
        } elseif ($request->boolean('remove_photo')) {
            $detail['fld_photo'] = '';
        }
        if ($l = LegacyHelper::uploadImage($request, 'logo', 'uploads/agent_logo')) {
            $detail['fld_logo'] = $l;
        } elseif ($request->boolean('remove_logo')) {
            $detail['fld_logo'] = '';
        }

        DB::transaction(function () use ($agent, $data, $detail, $request, $id) {
            if ($agent->detail_id) {
                DB::table('tbl_agent_details')->where('fld_id', $agent->detail_id)->update($detail);
            } else {
                DB::table('tbl_agent_details')->insert(TableSchema::fillRequired('tbl_agent_details', $detail));
            }
            $login = [
                'fld_name' => trim($data['name'].' '.($data['lname'] ?? '')),
                'fld_email' => $data['email'],
                'fld_login_id' => $data['email'],
                'fld_status' => $request->boolean('status') ? '1' : '0',
                'fld_mobile' => mb_substr((string) $data['mobile'], 0, 20),
            ];
            if (array_key_exists('address', $data)) {
                $login['fld_address'] = (string) $data['address'];
            }
            if (!empty($data['password'])) {
                $login['fld_password'] = md5($data['password']);
            }
            DB::table('tbl_login_detail')->where('fld_id', $id)->update($login);
        });

        return redirect()->route('admin.agent-logins.show', $id)->with('success', 'Travel agent updated.');
    }

    public function toggleAgentLogin(int $id)
    {
        $agent = $this->findAgent($id);
        $new = $agent->fld_status === '1' ? '0' : '1';
        DB::table('tbl_login_detail')->where('fld_id', $id)->update(['fld_status' => $new]);

        return back()->with('success', 'Agent '.($new === '1' ? 'activated.' : 'deactivated.'));
    }

    public function bulkAgentLogins(Request $request)
    {
        $v = Validator::make($request->all(), [
            'action' => ['required', Rule::in(['activate', 'deactivate'])],
            'ids' => 'required|array|min:1', 'ids.*' => 'integer',
        ], ['ids.required' => 'Select at least one agent.']);
        if ($v->fails()) {
            return back()->with('error', $v->errors()->first());
        }
        $n = DB::table('tbl_login_detail')->where('fld_login_type', 3)->whereIn('fld_id', $request->input('ids'))
            ->update(['fld_status' => $request->input('action') === 'activate' ? '1' : '0']);

        return back()->with('success', "{$n} agent(s) {$request->input('action')}d.");
    }

    public function deleteAgentLogin(int $id)
    {
        $agent = $this->findAgent($id);
        $bookings = DB::table('tbl_booking')->where('fld_agentid', $id)->count();
        if ($bookings > 0) {
            return back()->with('error', "This agent has {$bookings} booking(s) and cannot be deleted. Deactivate the account instead.");
        }

        DB::transaction(function () use ($agent, $id) {
            DB::table('tbl_agent_details')->where('fld_email', $agent->fld_login_id)->delete();
            DB::table('tbl_login_detail')->where('fld_id', $id)->where('fld_login_type', 3)->delete();
        });

        return redirect()->route('admin.agent-logins.index')->with('success', 'Travel agent “'.$agent->fld_login_id.'” deleted.');
    }

    private function findAgent(int $id): object
    {
        $agent = $this->agentQuery()->where('l.fld_id', $id)
            ->select('d.*', 'l.fld_id', 'l.fld_login_id', 'l.fld_status', 'd.fld_id as detail_id',
                'ci.fld_city as city_name', 's.fld_state_name', 'co.fld_country_name')->first();
        abort_unless($agent, 404);

        return $agent;
    }

    private function agentFormData(?object $agent): array
    {
        $countryId = (int) old('country', $agent->fld_country ?? 0);
        $stateId = (int) old('state', $agent->fld_state ?? 0);
        $cityId = (int) old('city', $agent->fld_city ?? 0);
        // stored values stay selectable even when the master row is missing
        $withCurrent = function (array $list, int $cur) {
            if ($cur && !isset($list[$cur])) {
                $list[$cur] = '#'.$cur.' (missing from master list)';
            }

            return $list;
        };
        $countries = $withCurrent(DB::table('tbl_country')->orderBy('fld_country_name')->pluck('fld_country_name', 'fld_id')->all(), $countryId);
        $states = $withCurrent($countryId ? $this->geoList('states', $countryId) : [], $stateId);
        $cities = $withCurrent($stateId ? $this->geoList('cities', $stateId) : [], $cityId);

        return compact('agent', 'countries', 'states', 'cities');
    }

    /** @return array<int,string> */
    private function geoList(string $type, int $parentId): array
    {
        return $type === 'states'
            ? DB::table('tbl_state')->where('fld_country_id', $parentId)->orderBy('fld_state_name')->pluck('fld_state_name', 'fld_id')->all()
            : DB::table('tbl_city')->where('fld_state_id', $parentId)->orderBy('fld_city')->pluck('fld_city', 'fld_id')->all();
    }

    /** JSON options for the dependent country → state → city selects. */
    public function geoOptions(string $type, int $parentId)
    {
        abort_unless(in_array($type, ['states', 'cities'], true), 404);

        return response()->json(collect($this->geoList($type, $parentId))->map(fn ($l, $id) => ['id' => $id, 'label' => $l])->values());
    }

    private function validateAgent(Request $request, ?object $agent): array
    {
        $request->merge(['email' => trim((string) $request->input('email'))]);
        $bank = [];
        foreach (range(1, 3) as $n) {
            foreach (array_keys(self::BANK_FIELDS) as $f) {
                $bank["bank.$n.$f"] = 'nullable|string|max:'.($f === 'branchaddress' ? 255 : 100);
            }
        }

        return Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'lname' => 'nullable|string|max:100',
            'compname' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:100', function ($attr, $value, $fail) use ($agent) {
                $taken = DB::table('tbl_login_detail')->where('fld_login_id', $value)
                    ->when($agent, fn ($q) => $q->where('fld_id', '!=', $agent->fld_id))->exists()
                    || DB::table('tbl_agent_details')->where('fld_email', $value)
                        ->when($agent?->detail_id, fn ($q) => $q->where('fld_id', '!=', $agent->detail_id))->exists();
                if ($taken) {
                    $fail('An account with this e-mail already exists.');
                }
            }],
            'password' => [$agent ? 'nullable' : 'required', 'string', 'min:6', 'max:30', 'confirmed'],
            'altemail' => 'nullable|email|max:100',
            'address' => 'required|string|max:255',
            'country' => 'required|integer',
            'state' => 'required|integer',
            'city' => 'required|integer',
            'zipcode' => 'nullable|string|max:20',
            'tele' => 'nullable|string|max:50',
            'fax' => 'nullable|string|max:50',
            'mobile' => 'required|string|max:20|regex:/^[0-9+\-\s()]+$/',
            'altmobile' => 'nullable|string|max:20|regex:/^[0-9+\-\s()]*$/',
            'pan' => 'nullable|string|max:100',
            'paypal' => 'nullable|string|max:100',
            'skype' => 'nullable|string|max:100',
            'message' => 'nullable|string|max:5000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ] + $bank, [
            'mobile.regex' => 'The mobile number may only contain digits, spaces and + - ( ).',
            'altmobile.regex' => 'The alternate mobile may only contain digits, spaces and + - ( ).',
        ], ['compname' => 'company name', 'lname' => 'last name', 'altemail' => 'alternate e-mail', 'altmobile' => 'alternate mobile', 'tele' => 'telephone'])
            ->validate();
    }

    /**
     * Maps validated input to tbl_agent_details columns. Optional fields that were not
     * posted at all are left out, so a partial update never blanks stored values.
     */
    private function agentDetailRow(array $d): array
    {
        $map = [
            'name' => 'fld_name', 'lname' => 'fld_lname', 'compname' => 'fld_compname', 'altemail' => 'fld_altemail',
            'address' => 'fld_address', 'city' => 'fld_city', 'state' => 'fld_state', 'country' => 'fld_country',
            'zipcode' => 'fld_zipcode', 'tele' => 'fld_tele', 'fax' => 'fld_fax', 'mobile' => 'fld_mobile',
            'altmobile' => 'fld_altmobile', 'pan' => 'fld_pan', 'paypal' => 'fld_paypal', 'skype' => 'fld_skype',
            'message' => 'fld_message',
        ];
        $row = [];
        foreach ($map as $key => $col) {
            if (array_key_exists($key, $d)) {
                $row[$col] = (string) ($d[$key] ?? '');
            }
        }
        foreach (range(1, 3) as $n) {
            foreach (array_keys(self::BANK_FIELDS) as $f) {
                if (isset($d['bank'][$n]) && array_key_exists($f, $d['bank'][$n])) {
                    $row["fld_{$f}{$n}"] = (string) ($d['bank'][$n][$f] ?? '');
                }
            }
        }

        return $row;
    }
}
