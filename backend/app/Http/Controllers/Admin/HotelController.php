<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Crud\Definitions\Defs;
use App\Http\Controllers\Controller;
use App\Support\Admin\ListQuery;
use App\Support\Admin\TableSchema;
use App\Support\AdminAuth;
use App\Support\LegacyHelper;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Hotel master records (tbl_hotel_info) - listing, overview, add/edit, approval, login authorisation and delete.
 * Mirrors siteadmin admin_hotel_info / admin_addnewhotels / admin_edit_hotels / admin_changeshoteltatus.
 */
class HotelController extends Controller
{
    public const RATE_TYPES = ['0' => 'None', '1' => 'Exclusive rates', '2' => 'Last-minute rates', '3' => 'Both'];

    /** tbl_hotel_contents page ids the legacy add-hotel script seeds (home, about, attractions, ...). */
    private const CONTENT_PAGES = [1, 2, 3, 4, 5, 6, 7, 10, 11, 12, 20, 21];

    private const SORTABLE = [
        'id' => 'h.fld_id', 'name' => 'h.fld_hotelname', 'star' => 'h.fld_starrating', 'status' => 'h.fld_status',
        'added' => 'h.fld_add_date', 'ranking' => 'h.fld_ranking', 'state' => 's.fld_state_name',
    ];

    // ------------------------------------------------------------------ listing

    public function index(Request $request)
    {
        $query = $this->listQuery($request)->where(function (Builder $q) {
            $q->where('h.byfront', '!=', '1')->orWhere('h.fld_status', 1)->orWhereNull('h.byfront');
        });
        [$sort, $dir] = ListQuery::sort($query, $request, self::SORTABLE, 'id', 'desc');

        if (ListQuery::wantsExport($request)) {
            return ListQuery::exportCsv($query, [
                'ID' => 'fld_id', 'Hotel' => 'fld_hotelname', 'Code' => 'fld_hotel_number',
                'Star rating' => fn ($r) => LegacyHelper::starLabel($r->fld_starrating),
                'Address' => 'fld_address', 'City' => fn ($r) => $this->cityLabel($r->fld_city),
                'State' => 'state_name', 'Country' => 'country_name', 'Parent group' => 'parent_name',
                'Phone' => 'fld_phone', 'Email' => 'fld_email', 'SEO URL' => 'fld_seourl',
                'Status' => fn ($r) => (int) $r->fld_status === 1 ? 'Active' : 'Inactive', 'Added' => 'fld_add_date',
            ], 'hotels');
        }

        $hotels = ListQuery::paginate($query, $request);
        [$cityNames, $locationNames] = $this->namesFor($hotels);

        return view('admin.hotels.index', [
            'hotels' => $hotels, 'cityNames' => $cityNames, 'locationNames' => $locationNames,
            'sort' => $sort, 'dir' => $dir, 'filterOptions' => $this->filterOptions(),
        ]);
    }

    /** Hotels registered from the website (byfront = 1) awaiting approval. */
    public function pending(Request $request)
    {
        $query = $this->listQuery($request)->where('h.byfront', '1')->where('h.fld_status', 0);
        [$sort, $dir] = ListQuery::sort($query, $request, self::SORTABLE, 'id', 'desc');
        $hotels = ListQuery::paginate($query, $request);
        [$cityNames] = $this->namesFor($hotels);

        return view('admin.hotels.pending', [
            'hotels' => $hotels, 'cityNames' => $cityNames, 'sort' => $sort, 'dir' => $dir, 'filterOptions' => $this->filterOptions(),
        ]);
    }

    /** Super admins can activate / deactivate many hotels at once. */
    public function bulk(Request $request)
    {
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'action' => 'required|in:activate,deactivate',
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Select at least one hotel.', 'action.*' => 'Choose a valid bulk action.']);
        if ($v->fails()) {
            return back()->with('error', $v->errors()->first());
        }
        $data = $v->validated();

        $n = DB::table('tbl_hotel_info')->whereIn('fld_id', $data['ids'])
            ->update(['fld_status' => $data['action'] === 'activate' ? 1 : 0]);

        return back()->with('success', $n.' hotel(s) marked '.($data['action'] === 'activate' ? 'active' : 'inactive').'.');
    }

    private function listQuery(Request $request): Builder
    {
        $query = DB::table('tbl_hotel_info as h')
            ->leftJoin('tbl_state as s', 'h.fld_state', '=', 's.fld_id')
            ->leftJoin('tbl_country as co', 'h.fld_country', '=', 'co.fld_id')
            ->leftJoin('tbl_parenthotel as p', 'h.fld_parentid', '=', 'p.fld_id')
            ->select('h.fld_id', 'h.fld_hotelname', 'h.fld_hotel_number', 'h.fld_address', 'h.fld_city', 'h.fld_location',
                'h.fld_starrating', 'h.fld_status', 'h.fld_add_date', 'h.fld_seourl', 'h.fld_phone', 'h.fld_email',
                'h.fld_ranking', 'h.fld_parentid', 'h.byfront', 'h.fld_logo',
                's.fld_state_name as state_name', 'co.fld_country_name as country_name', 'p.fld_name as parent_name');

        if (AdminAuth::isHotelAdmin()) {
            $query->whereIn('h.fld_id', AdminAuth::allowedHotelIds() ?: [0]);
        }

        ListQuery::search($query, $request->input('q'), ['h.fld_id', 'h.fld_hotelname', 'h.fld_hotel_number', 'h.fld_seourl', 'h.fld_address', 'h.fld_email']);

        if ($request->filled('hotel_type')) {
            $query->whereRaw('FIND_IN_SET(?, h.fld_hoteltype)', [(int) $request->input('hotel_type')]);
        }
        if ($request->filled('star') && ctype_digit((string) $request->input('star'))) {
            $query->where('h.fld_starrating', (int) $request->input('star'));
        }
        if ($request->filled('state')) {
            $query->where('h.fld_state', (int) $request->input('state'));
        }
        if ($request->filled('parent')) {
            $query->where('h.fld_parentid', (int) $request->input('parent'));
        }
        if ($request->filled('city')) {
            $term = trim((string) $request->input('city'));
            $cityIds = ctype_digit($term) ? [(int) $term]
                : DB::table('tbl_city')->where('fld_city', 'like', '%'.addcslashes($term, '%_\\').'%')->limit(200)->pluck('fld_id')->all();
            $query->where(function (Builder $q) use ($cityIds) {
                $q->whereRaw('1 = 0');
                foreach ($cityIds as $cid) {
                    $q->orWhereRaw('FIND_IN_SET(?, h.fld_city)', [(int) $cid]);
                }
            });
        }
        if (in_array((string) $request->input('status'), ['0', '1'], true)) {
            $query->where('h.fld_status', (int) $request->input('status'));
        }
        ListQuery::dateRange($query, $request, 'h.fld_add_date', 'added_from', 'added_to');

        return $query;
    }

    private function filterOptions(): array
    {
        return [
            'types' => DB::table('tbl_hoteltype')->orderBy('fld_name')->pluck('fld_name', 'fld_id')->all(),
            'stars' => LegacyHelper::starOptions(),
            'states' => DB::table('tbl_state')->orderBy('fld_state_name')->pluck('fld_state_name', 'fld_id')->all(),
            'parents' => AdminAuth::isSuperAdmin() ? DB::table('tbl_parenthotel')->orderBy('fld_name')->pluck('fld_name', 'fld_id')->all() : [],
        ];
    }

    /** City and location names for the rows on the current page only. */
    private function namesFor($hotels): array
    {
        $cityIds = $locIds = [];
        foreach ($hotels as $h) {
            $cityIds = array_merge($cityIds, LegacyHelper::parseCommaIds($h->fld_city));
            $locIds = array_merge($locIds, LegacyHelper::parseCommaIds($h->fld_location ?? ''));
        }

        return [
            $cityIds ? DB::table('tbl_city')->whereIn('fld_id', array_unique($cityIds))->pluck('fld_city', 'fld_id')->all() : [],
            $locIds ? DB::table('tbl_location')->whereIn('fld_id', array_unique($locIds))->pluck('fld_name', 'fld_id')->all() : [],
        ];
    }

    private function cityLabel(?string $csv): string
    {
        $ids = LegacyHelper::parseCommaIds((string) $csv);

        return $ids ? DB::table('tbl_city')->whereIn('fld_id', $ids)->pluck('fld_city')->implode(', ') : '';
    }

    // ------------------------------------------------------------------ overview

    public function show(int $hotelId)
    {
        $hotel = DB::table('tbl_hotel_info as h')
            ->leftJoin('tbl_state as s', 'h.fld_state', '=', 's.fld_id')
            ->leftJoin('tbl_country as co', 'h.fld_country', '=', 'co.fld_id')
            ->leftJoin('tbl_parenthotel as p', 'h.fld_parentid', '=', 'p.fld_id')
            ->where('h.fld_id', $hotelId)
            ->select('h.*', 's.fld_state_name as state_name', 'co.fld_country_name as country_name', 'p.fld_name as parent_name')
            ->first();
        abort_unless($hotel, 404);

        $count = fn (string $table, string $col = 'fld_hotelid') => DB::table($table)->where($col, $hotelId)->count();
        $stats = [
            'rooms' => $count('tbl_mghotel_roomstype'),
            'deals' => $count('tbl_deals'),
            'photos' => $count('tbl_photogallery'),
            'amenities' => $count('tbl_hotel_amenities'),
            'faqs' => \Illuminate\Support\Facades\Schema::hasTable('tbl_hotel_faq') ? $count('tbl_hotel_faq', 'fld_hotel_id') : 0,
            'bookings' => DB::table('tbl_roominfo')->where('fld_hotel_id', $hotelId)->distinct()->count('fld_bookingno'),
            'logins' => DB::table('tbl_login_detail')->where('fld_login_type', 2)
                ->where(fn ($q) => $q->where('fld_hotelid', $hotelId)->orWhere(fn ($q) => $q->where('fld_parent_id', '>', 0)->where('fld_parent_id', $hotel->fld_parentid)))
                ->count(),
        ];
        [$cityNames, $locationNames] = $this->namesFor([$hotel]);
        $types = DB::table('tbl_hoteltype')->whereIn('fld_id', LegacyHelper::parseCommaIds((string) $hotel->fld_hoteltype))->pluck('fld_name')->all();
        $contacts = DB::table('tbl_hotel_mgmt_info as m')->leftJoin('tbl_mgmt_desig as d', 'd.fld_id', '=', 'm.fld_design_id')
            ->where('m.fld_hotel_id', $hotelId)->orderBy('m.fld_design_id')->get(['m.*', 'd.fld_name as designation']);

        return view('admin.hotels.show', compact('hotel', 'stats', 'cityNames', 'locationNames', 'types', 'contacts'));
    }

    // ------------------------------------------------------------------ create / edit

    public function create()
    {
        return view('admin.hotels.form', $this->formData(null));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $logo = LegacyHelper::uploadImage($request, 'image_upload', 'uploads/hotel_logo');
        $slider = LegacyHelper::uploadImage($request, 'slider_img', 'uploads/hotel_sliders');

        $hotelId = DB::transaction(function () use ($request, $data, $logo, $slider) {
            $row = $this->columns($request, $data, null) + [
                'fld_categoryid' => 0,
                'fld_status' => 1,
                'fld_add_date' => now()->format('Y-m-d'),
                'fld_logo' => $logo ?? '',
                'slider_image' => $slider ?? '',
                'fld_image_main' => '',
                'byfront' => '0',
            ];
            $row['fld_seourl'] = ($row['fld_seourl'] ?? '') !== '' ? $row['fld_seourl'] : $this->uniqueSlug($row['fld_hotelname']);
            $row['fld_isparent'] = ((int) ($row['fld_parentid'] ?? 0)) > 0 ? '1' : '0';
            $hotelId = DB::table('tbl_hotel_info')->insertGetId(TableSchema::fillRequired('tbl_hotel_info', $row));

            $this->saveContacts($request, $hotelId);
            $this->seedDefaults($hotelId, $row);

            return $hotelId;
        });

        AdminAuth::refreshHotelAdminHotels();

        return redirect()->route('admin.hotels.show', $hotelId)->with('success', 'Hotel “'.$data['hotelname'].'” created. Continue with rooms, photos and content below.');
    }

    public function edit(int $hotelId)
    {
        $hotel = DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->first();
        abort_unless($hotel, 404);

        return view('admin.hotels.form', $this->formData($hotel));
    }

    public function update(Request $request, int $hotelId)
    {
        $hotel = DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->first();
        abort_unless($hotel, 404);

        $data = $this->validated($request, $hotel);
        $row = $this->columns($request, $data, $hotel);

        if ($logo = LegacyHelper::uploadImage($request, 'image_upload', 'uploads/hotel_logo')) {
            $row['fld_logo'] = $logo;
        } elseif ($request->boolean('remove_logo')) {
            $row['fld_logo'] = '';
        }
        if ($slider = LegacyHelper::uploadImage($request, 'slider_img', 'uploads/hotel_sliders')) {
            $row['slider_image'] = $slider;
        } elseif ($request->boolean('remove_slider')) {
            $row['slider_image'] = '';
        }
        if (array_key_exists('fld_parentid', $row)) {
            $row['fld_isparent'] = ((int) $row['fld_parentid']) > 0 ? '1' : '0';
        }

        DB::transaction(function () use ($hotelId, $row, $request) {
            DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->update($row);
            if ($request->has('mgmt')) {
                $this->saveContacts($request, $hotelId);
            }
        });

        $back = $request->input('_back');

        return redirect()->to($this->safeBack($back) ?? route('admin.hotels.show', $hotelId))
            ->with('success', 'Hotel “'.($row['fld_hotelname'] ?? $hotel->fld_hotelname).'” updated.');
    }

    private function validated(Request $request, ?object $hotel): array
    {
        $isSuper = AdminAuth::isSuperAdmin();
        $cityIds = $hotel ? LegacyHelper::parseCommaIds((string) $hotel->fld_city) : [];
        // Legacy rows can hold duplicate names or ids of deleted masters: keep accepting a hotel's own stored
        // value and only enforce uniqueness / existence when the value is changed.
        $unchanged = fn ($value, $current) => $hotel !== null && strcasecmp(trim((string) $value), trim((string) $current)) === 0;
        $existsOrCurrent = fn (string $table, $current) => function ($attr, $value, $fail) use ($table, $current, $unchanged) {
            $currentList = is_array($current) ? $current : [$current];
            foreach ($currentList as $c) {
                if ($unchanged($value, $c)) {
                    return;
                }
            }
            if (!DB::table($table)->where('fld_id', (int) $value)->exists()) {
                $fail('The selected :attribute is invalid.');
            }
        };
        $uniqueUnlessCurrent = fn (string $col, $current, string $message) => function ($attr, $value, $fail) use ($col, $current, $unchanged, $hotel, $message) {
            if (trim((string) $value) === '' || $unchanged($value, $current)) {
                return;
            }
            if (DB::table('tbl_hotel_info')->whereRaw("LOWER(TRIM($col)) = ?", [mb_strtolower(trim((string) $value))])->where('fld_id', '!=', $hotel->fld_id ?? 0)->exists()) {
                $fail($message);
            }
        };
        $rules = [
            'hotelname' => ['required', 'string', 'max:250', $uniqueUnlessCurrent('fld_hotelname', $hotel->fld_hotelname ?? null, 'A hotel with this name already exists.')],
            'hotelno' => 'nullable|string|max:250',
            'address' => 'required|string|max:250',
            'city' => ['required', 'integer', $existsOrCurrent('tbl_city', $cityIds[0] ?? null)],
            'othcity' => 'nullable|array',
            'othcity.*' => ['nullable', 'integer', $existsOrCurrent('tbl_city', array_slice($cityIds, 1))],
            'ar_location' => 'nullable|array',
            'ar_location.*' => 'nullable|integer',
            'state' => ['required', 'integer', $existsOrCurrent('tbl_state', $hotel->fld_state ?? null)],
            'country' => ['required', 'integer', $existsOrCurrent('tbl_country', $hotel->fld_country ?? null)],
            'zipcode' => 'nullable|string|max:20',
            'phone' => 'required|string|max:200',
            'mobile' => 'nullable|string|max:200',
            'fax' => 'nullable|string|max:200',
            'email' => ['required', 'string', 'max:200', function ($attr, $value, $fail) {
                foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $e) {
                    if (!filter_var($e, FILTER_VALIDATE_EMAIL)) {
                        $fail('“'.$e.'” is not a valid email address (separate several with commas).');
                    }
                }
            }],
            'website' => 'nullable|string|max:200',
            'hotel_type' => 'nullable|array',
            'hotel_type.*' => 'nullable|integer|exists:tbl_hoteltype,fld_id',
            'star_rating' => ['nullable', Rule::in(array_merge(['0'], array_keys(LegacyHelper::starOptions())))],
            'rate_type' => ['nullable', Rule::in(array_keys(self::RATE_TYPES))],
            'seo_url' => ['nullable', 'string', 'max:250', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-_.]*$/',
                $uniqueUnlessCurrent('fld_seourl', $hotel->fld_seourl ?? null, 'This SEO URL is already used by another hotel.')],
            'txt_latitude' => 'nullable|numeric|between:-90,90',
            'txt_logitude' => 'nullable|numeric|between:-180,180',
            'txt_service' => 'nullable|numeric|min:0|max:100',
            'port_comm' => 'nullable|integer|min:0|max:100',
            'txt_b2b' => 'nullable|integer|min:0|max:100',
            'advdays' => 'nullable|integer|min:0|max:3650',
            'ranking' => 'nullable|integer|min:0',
            'orderno' => 'nullable|integer|min:0',
            'canc_policy' => 'nullable|string|max:65000',
            'image_upload' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'slider_img' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:4096',
            'mgmt' => 'nullable|array',
            'mgmt.*.design_id' => 'nullable|integer|exists:tbl_mgmt_desig,fld_id',
            'mgmt.*.name' => 'nullable|string|max:250',
            'mgmt.*.phone' => 'nullable|string|max:10',
            'mgmt.*.mobile' => 'nullable|string|max:10',
            'mgmt.*.fax' => 'nullable|string|max:250',
            'mgmt.*.email' => 'nullable|email|max:350',
        ];
        if ($isSuper) {
            $rules['parent_hotel_type'] = 'nullable|integer|min:0';
        }

        return $request->validate($rules, [
            'seo_url.regex' => 'The SEO URL may contain only letters, numbers, dashes, dots and underscores.',
            'mgmt.*.phone.max' => 'Contact phone numbers can be at most 10 characters.',
            'mgmt.*.mobile.max' => 'Contact mobile numbers can be at most 10 characters.',
            'mgmt.*.email.email' => 'Enter a valid contact email address.',
        ], [
            'hotelname' => 'hotel name', 'txt_latitude' => 'latitude', 'txt_logitude' => 'longitude',
            'txt_service' => 'service charge', 'port_comm' => 'portal commission', 'txt_b2b' => 'B2B commission',
        ]);
    }

    /**
     * Map the posted form onto tbl_hotel_info columns. On edit only fields that were actually posted are written,
     * so a partial form (or a field a hotel login cannot see) never wipes stored values.
     */
    private function columns(Request $request, array $data, ?object $hotel): array
    {
        $isCreate = $hotel === null;
        $has = fn (string $key) => $isCreate || $request->exists($key);
        $str = fn (string $key) => trim((string) $request->input($key, ''));
        $int = fn (string $key) => (int) ($request->input($key) ?: 0);
        $row = [];

        $map = [
            'hotelno' => ['fld_hotel_number', $str], 'hotelname' => ['fld_hotelname', $str], 'address' => ['fld_address', $str],
            'zipcode' => ['fld_zipcode', $str], 'country' => ['fld_country', $str], 'phone' => ['fld_phone', $str],
            'mobile' => ['fld_mobile', $str], 'fax' => ['fld_fax', $str], 'email' => ['fld_email', $str],
            'website' => ['fld_website', $str], 'state' => ['fld_state', $int], 'canc_policy' => ['fld_policy', fn ($k) => (string) $request->input($k, '')],
            'star_rating' => ['fld_starrating', $int], 'rate_type' => ['fld_rate_type', $int],
            'port_comm' => ['fld_port_comm', $int], 'txt_b2b' => ['fld_b2b', $int], 'advdays' => ['fld_advdays', $int],
            'ranking' => ['fld_ranking', $int], 'orderno' => ['fld_order', $int],
            'txt_latitude' => ['fld_latidute', fn ($k) => (float) ($request->input($k) ?: 0)],
            'txt_logitude' => ['fld_longitude', fn ($k) => (float) ($request->input($k) ?: 0)],
            'txt_service' => ['fld_service', fn ($k) => (float) ($request->input($k) ?: 0)],
            'homepage_yes' => ['fld_homepage', $int], 'recommended_yes' => ['fld_recomended', $int],
        ];
        foreach ($map as $key => [$col, $cast]) {
            if ($has($key)) {
                $row[$col] = $cast($key);
            }
        }

        if ($has('city')) {
            // When "other cities" is not part of the post, keep the ones already stored.
            $others = $has('othcity') ? (array) $request->input('othcity', []) : array_slice(LegacyHelper::parseCommaIds((string) $hotel->fld_city), 1);
            $cities = array_values(array_unique(array_filter(array_map('intval', array_merge([$request->input('city')], $others)))));
            $row['fld_city'] = implode(',', $cities).',';
        }
        if ($has('hotel_type')) {
            $row['fld_hoteltype'] = implode(',', array_filter(array_map('intval', (array) $request->input('hotel_type', []))));
        }
        if ($has('ar_location')) {
            // Only keep locations that belong to the hotel's cities.
            $cityIds = LegacyHelper::parseCommaIds($row['fld_city'] ?? (string) ($hotel->fld_city ?? ''));
            $locs = array_filter(array_map('intval', (array) $request->input('ar_location', [])));
            $locs = $locs ? DB::table('tbl_location')->whereIn('fld_id', $locs)->whereIn('fld_cityid', $cityIds ?: [0])->pluck('fld_id')->all() : [];
            $row['fld_location'] = implode(',', $locs);
        }

        // SEO URL: a blank value keeps the stored slug; hotel logins cannot change it.
        if (AdminAuth::isSuperAdmin() || $isCreate) {
            $slug = $str('seo_url');
            if ($slug !== '') {
                $row['fld_seourl'] = $slug;
            } elseif ($isCreate) {
                $row['fld_seourl'] = '';
            }
        }

        // Parent group: only super admins choose it; a parent-hotel login adds hotels to its own group.
        if (AdminAuth::isSuperAdmin()) {
            if ($has('parent_hotel_type')) {
                $row['fld_parentid'] = $int('parent_hotel_type');
            }
        } elseif ($isCreate) {
            $row['fld_parentid'] = (int) session('admin_parent_id', 0);
        }

        if (!AdminAuth::isSuperAdmin()) {
            // Commercial terms are set by the portal, not by the hotel.
            unset($row['fld_port_comm'], $row['fld_b2b'], $row['fld_ranking'], $row['fld_order'], $row['fld_homepage'], $row['fld_recomended'], $row['fld_rate_type']);
        }

        return $row;
    }

    /** Replace management contacts (one row per designation that has any detail filled in). */
    private function saveContacts(Request $request, int $hotelId): void
    {
        DB::table('tbl_hotel_mgmt_info')->where('fld_hotel_id', $hotelId)->delete();
        foreach ((array) $request->input('mgmt', []) as $c) {
            $values = array_map(fn ($k) => trim((string) ($c[$k] ?? '')), ['name' => 'name', 'phone' => 'phone', 'mobile' => 'mobile', 'fax' => 'fax', 'email' => 'email']);
            if (!(int) ($c['design_id'] ?? 0) || implode('', $values) === '') {
                continue;
            }
            DB::table('tbl_hotel_mgmt_info')->insert([
                'fld_hotel_id' => $hotelId,
                'fld_design_id' => (int) $c['design_id'],
                'fld_name' => $values['name'],
                'fld_phone' => substr($values['phone'], 0, 10),
                'fld_mobile' => substr($values['mobile'], 0, 10),
                'fld_fax' => $values['fax'],
                'fld_email' => $values['email'],
            ]);
        }
    }

    /** Default meta / content rows the legacy add-hotel script creates for every new hotel. */
    private function seedDefaults(int $hotelId, array $row): void
    {
        $name = $row['fld_hotelname'];
        $cityId = LegacyHelper::parseCommaIds($row['fld_city'] ?? '')[0] ?? 0;
        $city = trim((string) DB::table('tbl_city')->where('fld_id', $cityId)->value('fld_city'));
        $country = trim((string) DB::table('tbl_country')->where('fld_id', (int) ($row['fld_country'] ?? 0))->value('fld_country_name'));

        for ($i = 1; $i <= 12; $i++) {
            DB::table('tbl_meta_info')->insert(['fld_hotelid' => $hotelId, 'fld_metatitle' => '', 'fld_metakeyword' => '', 'fld_metadesc' => '', 'fld_type' => $i]);
        }

        $title = "Welcome to {$name} {$city} {$country}, Book Online Hotel Rooms in {$name}, Best Hotel deals in {$city}";
        $keywords = "{$name} {$city}, Hotels in {$city}, {$name} Room Rates, Hotel Rooms Rates, Cheap Hotels, Budget Hotels, Discount Hotels, {$city} Hotels, HotelGds.com";
        $desc = "HotelGds offers best deals on {$name} room reservations at discounted prices. Find hotel reviews, room rates, amenities and location details of {$name} {$city} and book online at discounted rates.";
        foreach (self::CONTENT_PAGES as $svid) {
            if (!DB::table('tbl_hotel_contents')->where('fld_hotelid', $hotelId)->where('fld_svid', $svid)->exists()) {
                DB::table('tbl_hotel_contents')->insert([
                    'fld_hotelid' => $hotelId, 'fld_svid' => $svid,
                    'fld_metatitle' => $title, 'fld_metadesc' => $desc, 'fld_metakeyword' => $keywords,
                ]);
            }
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'hotel';
        $slug = $base;
        for ($i = 2; DB::table('tbl_hotel_info')->where('fld_seourl', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private function safeBack(?string $url): ?string
    {
        return $url && str_starts_with($url, url('/admin')) ? $url : null;
    }

    private function formData(?object $hotel): array
    {
        $selectedCities = $hotel ? LegacyHelper::parseCommaIds((string) $hotel->fld_city) : [];
        $primaryCityId = (int) old('city', $selectedCities[0] ?? 0);
        $parentQuery = DB::table('tbl_parenthotel')->orderBy('fld_name');

        // Keep a stored id that no longer exists in its master table selectable, so saving does not drop it.
        $withCurrent = function (array $options, $current) {
            $current = (string) (int) $current;
            if ($current !== '0' && !isset($options[$current])) {
                $options = [$current => '#'.$current.' (missing from master list)'] + $options;
            }

            return $options;
        };

        return [
            'hotel' => $hotel,
            'cities' => $withCurrent(Defs::cities(), $selectedCities[0] ?? 0),
            'states' => $withCurrent(Defs::states(), $hotel->fld_state ?? 0),
            'countries' => $withCurrent(Defs::countries(), $hotel->fld_country ?? 0),
            'hotelTypes' => DB::table('tbl_hoteltype')->orderBy('fld_name')->get(['fld_id', 'fld_name', 'fld_status']),
            // Include inactive groups so an existing assignment is never silently dropped on save.
            'parentHotels' => $parentQuery->get(['fld_id', 'fld_name', 'fld_status'])
                ->mapWithKeys(fn ($p) => [(string) $p->fld_id => trim((string) $p->fld_name).((int) $p->fld_status === 1 ? '' : ' (inactive)')])->all(),
            'designations' => DB::table('tbl_mgmt_desig')->orderBy('fld_id')->get(),
            'mgmtContacts' => $hotel ? DB::table('tbl_hotel_mgmt_info')->where('fld_hotel_id', $hotel->fld_id)->get()->keyBy('fld_design_id') : collect(),
            'primaryCityId' => $primaryCityId,
            'otherCityIds' => array_map('intval', (array) old('othcity', array_slice($selectedCities, 1))),
            'selectedTypes' => array_map('intval', (array) old('hotel_type', $hotel ? LegacyHelper::parseCommaIds((string) $hotel->fld_hoteltype) : [])),
            'selectedLocations' => array_map('intval', (array) old('ar_location', $hotel ? LegacyHelper::parseCommaIds((string) $hotel->fld_location) : [])),
            'locations' => $primaryCityId
                ? DB::table('tbl_location')->whereIn('fld_cityid', array_unique(array_merge([$primaryCityId], array_slice($selectedCities, 1))))->orderBy('fld_name')->pluck('fld_name', 'fld_id')->all()
                : [],
            'starOptions' => ['0' => 'Not rated'] + LegacyHelper::starOptions(),
            'rateTypes' => self::RATE_TYPES,
            'isSuper' => AdminAuth::isSuperAdmin(),
        ];
    }

    // ------------------------------------------------------------------ status / approval / login

    public function toggleStatus(int $hotelId)
    {
        $hotel = DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->first();
        abort_unless($hotel, 404);
        $new = (int) $hotel->fld_status === 1 ? 0 : 1;
        DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->update(['fld_status' => $new]);

        return back()->with('success', '“'.$hotel->fld_hotelname.'” is now '.($new ? 'active' : 'inactive').'.');
    }

    public function approvePending(int $hotelId)
    {
        $hotel = DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->first();
        abort_unless($hotel, 404);
        DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->update(['fld_status' => 1]);

        return back()->with('success', '“'.$hotel->fld_hotelname.'” approved and activated. Use “Send login” to email the hotel its credentials.');
    }

    /**
     * Create (or reset) the hotel's extranet login and email the credentials - siteadmin "Authorize Mail".
     * scope=hotel  -> login limited to this hotel; scope=parent -> login for every hotel in the parent group.
     */
    public function authorizeMail(Request $request, int $hotelId)
    {
        $hotel = DB::table('tbl_hotel_info as h')->leftJoin('tbl_parenthotel as p', 'p.fld_id', '=', 'h.fld_parentid')
            ->where('h.fld_id', $hotelId)->select('h.*', 'p.fld_name as parent_name')->first();
        abort_unless($hotel, 404);

        $scope = $request->validate(['scope' => 'nullable|in:hotel,parent'])['scope'] ?? 'hotel';
        if ($scope === 'parent' && (int) $hotel->fld_parentid <= 0) {
            return back()->with('error', 'This hotel is not part of a parent group.');
        }
        $email = trim(explode(',', (string) $hotel->fld_email)[0]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'The hotel has no valid email address. Edit the hotel and add one first.');
        }

        $password = Str::lower(Str::random(8));
        $isParent = $scope === 'parent';
        $displayName = $isParent ? (string) $hotel->parent_name : (string) $hotel->fld_hotelname;

        $created = DB::transaction(function () use ($hotel, $email, $password, $isParent) {
            $existing = DB::table('tbl_login_detail')->where('fld_login_type', 2)
                ->where(fn ($q) => $q->where('fld_email', $email)->orWhere('fld_login_id', $email))->first();
            if ($existing) {
                DB::table('tbl_login_detail')->where('fld_id', $existing->fld_id)->update(['fld_password' => md5($password), 'fld_status' => '1']);

                return false;
            }
            $row = [
                'fld_name' => $hotel->fld_hotelname, 'fld_email' => $email, 'fld_login_id' => $email,
                'fld_hotelid' => $isParent ? 0 : $hotel->fld_id, 'fld_parent_id' => $isParent ? (int) $hotel->fld_parentid : 0,
                'fld_password' => md5($password), 'fld_cms' => '1', 'fld_login_type' => 2, 'fld_status' => '1',
            ];
            // The welcome mail promises access to every hotel section, so grant all module permissions.
            foreach (AdminAuth::PERMISSION_MAP as $col) {
                $row[$col] = '1';
            }
            DB::table('tbl_login_detail')->insert(TableSchema::fillRequired('tbl_login_detail', $row));
            if ($isParent) {
                DB::table('tbl_parenthotel')->where('fld_id', $hotel->fld_parentid)->update(['fld_status' => 1]);
            }

            return true;
        });

        $html = view('admin.hotels.login-mail', [
            'name' => $displayName, 'loginId' => $email, 'password' => $password, 'loginUrl' => route('admin.login'),
        ])->render();
        try {
            Mail::html($html, fn ($m) => $m->to($email)->subject('Your Hotel Login Information in HotelGds.com'));
        } catch (\Throwable $e) {
            Log::error('Hotel login mail failed', ['hotel' => $hotelId, 'error' => $e->getMessage()]);

            return back()->with('error', 'The login was '.($created ? 'created' : 'reset').' but the email could not be sent: '.$e->getMessage());
        }

        return back()->with('success', ($created ? 'Login created' : 'Password reset').' for '.$email.' and the credentials were emailed.');
    }

    // ------------------------------------------------------------------ delete

    /**
     * Hotels with rooms, deals, bookings or logins are never hard-deleted (deactivate them instead);
     * otherwise the hotel and the rows created alongside it are removed in one transaction.
     */
    public function destroy(int $hotelId)
    {
        $hotel = DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->first();
        abort_unless($hotel, 404);

        $blockers = array_filter([
            'rooms' => DB::table('tbl_mghotel_roomstype')->where('fld_hotelid', $hotelId)->count(),
            'deals' => DB::table('tbl_deals')->where('fld_hotelid', $hotelId)->count(),
            'bookings' => DB::table('tbl_roominfo')->where('fld_hotel_id', $hotelId)->count(),
            'logins' => DB::table('tbl_login_detail')->where('fld_hotelid', $hotelId)->count(),
            'photos' => DB::table('tbl_photogallery')->where('fld_hotelid', $hotelId)->count(),
        ]);
        if ($blockers) {
            $parts = collect($blockers)->map(fn ($n, $k) => $n.' '.$k)->implode(', ');

            return back()->with('error', '“'.$hotel->fld_hotelname.'” cannot be deleted because it has '.$parts.'. Deactivate it instead.');
        }

        DB::transaction(function () use ($hotelId) {
            $related = [
                'tbl_meta_info' => 'fld_hotelid', 'tbl_hotel_contents' => 'fld_hotelid', 'tbl_hotel_amenities' => 'fld_hotelid',
                'tbl_taxinfo_hotel' => 'fld_HotelId', 'tbl_hotel_rate_amenities' => 'fld_hotelid', 'tbl_metatags' => 'hotel_id',
                'tbl_hotel_mgmt_info' => 'fld_hotel_id', 'main_info_page' => 'fld_hotel_id', 'main_info_line_page' => 'fld_hotel_id',
            ];
            foreach ($related as $table => $col) {
                DB::table($table)->where($col, $hotelId)->delete();
            }
            DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->delete();
        });

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel “'.$hotel->fld_hotelname.'” deleted.');
    }

    public function locationsByCity(int $cityId)
    {
        return response()->json(
            DB::table('tbl_location')->where('fld_cityid', $cityId)->orderBy('fld_name')->get(['fld_id', 'fld_name'])
        );
    }
}
