<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Crud\Definitions\Defs;
use App\Http\Controllers\Controller;
use App\Support\LegacyHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Single-record pages inside a hotel workspace (content, property info, taxes, amenities, banquets, metas).
 * List-style hotel modules (rooms, deals, policies…) are generic resources, see Definitions\Hotel.
 */
class HotelWorkspaceController extends Controller
{
    /** Website pages that have their own meta block in tbl_metatags (read by the public API). */
    public const META_PAGES = [
        'home' => 'Home', 'about' => 'About Us', 'amenities' => 'Amenities', 'restaurant' => 'Restaurant',
        'conference' => 'Conference / Banquets', 'rooms' => 'Rooms', 'tariffs' => 'Tariffs',
        'packages' => 'Packages', 'gallery' => 'Photo Gallery', 'contact' => 'Contact Us',
    ];

    /**
     * main_info_line_page item groups that carry a yes/no flag and a detail per item.
     * type id => [id column, flag column, detail column, detail label]
     */
    public const LINE_DETAIL_TYPES = [
        '1' => ['fld_accessibility_id', 'fld_accessibility', 'fld_accessibility_desc', 'Description'],
        '14' => ['fld_loc_linked_id', 'fld_loc_linked', 'fld_loc_linked_dis', 'Distance'],
        '15' => ['fld_loc_area_id', 'fld_loc_area', 'fld_loc_area_dis', 'Distance'],
        '16' => ['fld_loc_water_id', 'fld_loc_water', 'fld_loc_water_dis', 'Distance'],
        '17' => ['fld_loc_nearby_id', 'fld_loc_nearby', 'fld_loc_nearby_dis', 'Distance'],
    ];

    /** Plain checklists: type id => [input name, column]. */
    public const LINE_CHECK_TYPES = [
        '23' => ['style_of_build', 'fld_style_of_build'],
        '24' => ['proof_for_checkin', 'fld_proof_for_checkin'],
        '19' => ['payment_methods', 'fld_payment_method'],
        '20' => ['credit_cards', 'fld_credit_cards'],
        '22' => ['means_of_transport', 'fld_availabe_means_of_tpt'],
    ];

    private function hotel(int $hotelId): object
    {
        return DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->first() ?? abort(404);
    }

    // ==================== CONTENT PAGES (tbl_hotel_contents) ====================

    public function home(int $hotelId)
    {
        return $this->contentForm($hotelId, 1, 'Home Content', 'admin.hotel.home.save');
    }

    public function saveHome(Request $request, int $hotelId)
    {
        return $this->saveContent($request, $hotelId, 1, 'Home content saved.');
    }

    public function about(int $hotelId)
    {
        return $this->contentForm($hotelId, 2, 'About Us', 'admin.hotel.about.save');
    }

    public function saveAbout(Request $request, int $hotelId)
    {
        return $this->saveContent($request, $hotelId, 2, 'About Us content saved.');
    }

    /** Hotel attractions are the svid 3 content block, as in the legacy admin. */
    public function attractions(int $hotelId)
    {
        return $this->contentForm($hotelId, 3, 'Attractions', 'admin.hotel.attractions.save');
    }

    public function saveAttractions(Request $request, int $hotelId)
    {
        return $this->saveContent($request, $hotelId, 3, 'Attractions saved.');
    }

    private function contentForm(int $hotelId, int $svid, string $heading, string $saveRoute)
    {
        $currentHotel = $this->hotel($hotelId);
        $content = DB::table('tbl_hotel_contents')->where('fld_hotelid', $hotelId)->where('fld_svid', $svid)->first();

        return view('admin.hotel_workspace.content', compact('currentHotel', 'content', 'svid', 'heading', 'saveRoute'));
    }

    private function saveContent(Request $request, int $hotelId, int $svid, string $msg)
    {
        $this->hotel($hotelId);
        $request->validate([
            'title' => 'nullable|string|max:255',
            'intro_line' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'metatitle' => 'nullable|string|max:5000',
            'metakeyword' => 'nullable|string|max:5000',
            'metadesc' => 'nullable|string|max:5000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:4096',
        ], [], ['metatitle' => 'meta title', 'metakeyword' => 'meta keywords', 'metadesc' => 'meta description', 'intro_line' => 'intro line']);

        $existing = DB::table('tbl_hotel_contents')->where('fld_hotelid', $hotelId)->where('fld_svid', $svid)->first();

        $data = [];
        foreach (['title' => 'fld_title', 'description' => 'fld_description', 'metatitle' => 'fld_metatitle', 'metadesc' => 'fld_metadesc', 'metakeyword' => 'fld_metakeyword'] as $in => $col) {
            if ($request->exists($in)) {
                $data[$col] = (string) $request->input($in, '');
            }
        }
        // Intro line shown before the about content on the microsite (column added by the 2026_12_24_000001 migration).
        if ($request->exists('intro_line') && LegacyHelper::hasColumn('tbl_hotel_contents', 'fld_intro_line')) {
            $data['fld_intro_line'] = trim((string) $request->input('intro_line', ''));
        }
        if ($image = LegacyHelper::uploadImage($request, 'image', 'uploads/hotel_contents')) {
            $data['fld_image'] = $image;
        } elseif ($request->boolean('image_remove')) {
            $data['fld_image'] = '';
        }

        if ($existing) {
            DB::table('tbl_hotel_contents')->where('fld_id', $existing->fld_id)->update($data);
        } else {
            DB::table('tbl_hotel_contents')->insert($data + ['fld_hotelid' => $hotelId, 'fld_svid' => $svid]);
        }

        return back()->with('success', $msg);
    }

    // ==================== PROPERTY INFORMATION (main_info_page + main_info_line_page) ====================

    public function mainInfo(int $hotelId)
    {
        $currentHotel = $this->hotel($hotelId);
        $info = DB::table('main_info_page')->where('fld_hotel_id', $hotelId)->first();
        $lineRows = DB::table('main_info_line_page')->where('fld_hotel_id', $hotelId)->get()->groupBy('fld_type_id');
        $lists = DB::table('tbl_listing_data')->where('fld_status', '1')
            ->orderByRaw('CAST(fld_order_no AS UNSIGNED)')->orderBy('fld_name')->get()->groupBy('fld_sub_id');
        $listNames = DB::table('tbl_sub_category')->pluck('fld_name', 'fld_id');

        $checked = [];
        foreach (self::LINE_CHECK_TYPES as $type => [$input, $col]) {
            $checked[$type] = collect($lineRows->get($type, []))->pluck($col)->map(fn ($v) => (string) $v)->all();
        }
        $details = [];
        foreach (self::LINE_DETAIL_TYPES as $type => [$idCol, $flagCol, $detailCol]) {
            $details[$type] = collect($lineRows->get($type, []))->keyBy(fn ($r) => (string) $r->{$idCol});
        }

        return view('admin.hotel_workspace.main-info', compact('currentHotel', 'info', 'lists', 'listNames', 'checked', 'details'));
    }

    public function saveMainInfo(Request $request, int $hotelId)
    {
        $this->hotel($hotelId);

        // every scalar column of main_info_page is a varchar/text; only columns present in the form are written
        $columns = array_diff(array_keys(\App\Support\Admin\TableSchema::columns('main_info_page')), ['fld_id', 'fld_hotel_id']);
        $rules = [];
        foreach ($columns as $c) {
            $rules[$c] = ['nullable', 'string', 'max:'.(\App\Support\Admin\TableSchema::maxLength('main_info_page', $c) ?? 65000)];
        }
        foreach (['fld_year_built', 'fld_year_renovation'] as $c) {
            $rules[$c][] = 'regex:/^(1[89]|20)\d\d$/';
        }
        $request->validate($rules, ['regex' => 'Enter a 4-digit year.']);

        DB::transaction(function () use ($request, $hotelId, $columns) {
            $payload = [];
            foreach ($columns as $c) {
                if ($request->exists($c)) {
                    $payload[$c] = trim((string) $request->input($c, ''));
                }
            }
            $exists = DB::table('main_info_page')->where('fld_hotel_id', $hotelId)->first();
            if ($exists) {
                DB::table('main_info_page')->where('fld_id', $exists->fld_id)->update($payload);
            } else {
                DB::table('main_info_page')->insert(\App\Support\Admin\TableSchema::fillRequired('main_info_page', $payload + ['fld_hotel_id' => (string) $hotelId]));
            }

            // plain checklists
            foreach (self::LINE_CHECK_TYPES as $type => [$input, $col]) {
                if (!$request->exists($input)) {
                    continue;
                }
                // only items offered on the form are replaced; rows for inactive list items are kept
                $offered = DB::table('tbl_listing_data')->where('fld_sub_id', $type)->where('fld_status', '1')->pluck('fld_id')->map(fn ($v) => (string) $v)->all();
                DB::table('main_info_line_page')->where('fld_hotel_id', $hotelId)->where('fld_type_id', $type)->whereIn($col, $offered)->delete();
                foreach (array_intersect(array_unique(array_filter((array) $request->input($input, []))), $offered) as $val) {
                    DB::table('main_info_line_page')->insert(['fld_hotel_id' => (string) $hotelId, 'fld_type_id' => $type, $col => (string) (int) $val]);
                }
            }

            // items with yes/no + detail (accessibility, location distances)
            foreach (self::LINE_DETAIL_TYPES as $type => [$idCol, $flagCol, $detailCol]) {
                $rows = $request->input('line.'.$type);
                if (!is_array($rows)) {
                    continue;
                }
                DB::table('main_info_line_page')->where('fld_hotel_id', $hotelId)->where('fld_type_id', $type)
                    ->whereIn($idCol, array_map('strval', array_keys($rows)))->delete();
                foreach ($rows as $itemId => $row) {
                    $flag = ($row['flag'] ?? '') === '1' ? '1' : (($row['flag'] ?? '') === '0' ? '0' : '');
                    $detail = mb_substr(trim((string) ($row['detail'] ?? '')), 0, 1000);
                    if ($flag === '' && $detail === '') {
                        continue;
                    }
                    DB::table('main_info_line_page')->insert([
                        'fld_hotel_id' => (string) $hotelId, 'fld_type_id' => $type,
                        $idCol => (string) (int) $itemId, $flagCol => $flag, $detailCol => $detail,
                    ]);
                }
            }
        });

        return back()->with('success', 'Property information saved.');
    }

    // ==================== TAXES ====================

    public function taxes(int $hotelId)
    {
        $currentHotel = $this->hotel($hotelId);
        $taxMasters = DB::table('tbl_taxmaster')->where('fld_status', '1')->orderBy('fld_id')->get();
        $hotelTaxes = DB::table('tbl_taxinfo_hotel')->where('fld_HotelId', $hotelId)->get()->keyBy('fld_TaxId');

        return view('admin.hotel_workspace.taxes', compact('currentHotel', 'taxMasters', 'hotelTaxes'));
    }

    public function saveTaxes(Request $request, int $hotelId)
    {
        $this->hotel($hotelId);
        $request->validate([
            'taxes' => 'array',
            'taxes.*.percentage' => 'nullable|numeric|min:0|max:100',
            'taxes.*.flat' => 'nullable|numeric|min:0',
            'taxes.*.applied' => 'nullable|in:0,1',
        ], [], ['taxes.*.percentage' => 'percentage', 'taxes.*.flat' => 'flat amount']);

        $valid = DB::table('tbl_taxmaster')->pluck('fld_id')->map(fn ($v) => (int) $v)->all();
        DB::transaction(function () use ($request, $hotelId, $valid) {
            DB::table('tbl_taxinfo_hotel')->where('fld_HotelId', $hotelId)->delete();
            foreach ((array) $request->input('taxes', []) as $taxId => $row) {
                $pct = (float) ($row['percentage'] ?? 0);
                $flat = (float) ($row['flat'] ?? 0);
                if (!in_array((int) $taxId, $valid, true) || ($pct <= 0 && $flat <= 0)) {
                    continue;
                }
                DB::table('tbl_taxinfo_hotel')->insert([
                    'fld_HotelId' => $hotelId, 'fld_TaxId' => (int) $taxId,
                    'fld_Percentage' => $pct, 'fld_FlatAmount' => $flat,
                    'fld_Applied' => ($row['applied'] ?? '0') === '1' ? '1' : '0',
                ]);
            }
        });

        return back()->with('success', 'Hotel taxes saved.');
    }

    // ==================== AMENITIES ====================

    public function amenities(int $hotelId)
    {
        $currentHotel = $this->hotel($hotelId);
        $amenities = DB::table('tbl_amenities')->where('fld_status', 1)->where('fld_id', '!=', 1)->orderBy('fld_name')->get();
        $row = DB::table('tbl_hotel_amenities')->where('fld_hotelid', $hotelId)->first();
        $selected = $row ? LegacyHelper::parseCommaIds($row->fld_amenities) : [];

        return view('admin.hotel_workspace.amenities', compact('currentHotel', 'amenities', 'selected', 'row'));
    }

    public function saveAmenities(Request $request, int $hotelId)
    {
        $this->hotel($hotelId);
        $valid = DB::table('tbl_amenities')->pluck('fld_id')->map(fn ($v) => (int) $v)->all();
        $ids = array_values(array_intersect(array_map('intval', (array) $request->input('amenities', [])), $valid));
        $csv = implode(',', array_unique($ids));

        DB::table('tbl_hotel_amenities')->updateOrInsert(['fld_hotelid' => $hotelId], ['fld_amenities' => $csv]);

        return back()->with('success', count($ids).' amenities saved.');
    }

    // ==================== FAQS (tbl_hotel_faq, many per hotel) ====================

    public function faqs(int $hotelId)
    {
        $currentHotel = $this->hotel($hotelId);
        $faqs = DB::table('tbl_hotel_faq')->where('fld_hotel_id', $hotelId)->orderBy('fld_order')->orderBy('fld_id')->get();

        return view('admin.hotel_workspace.faqs', compact('currentHotel', 'faqs'));
    }

    /**
     * Saves the whole FAQ list in one go: existing rows are updated, new rows inserted and rows
     * removed on the form deleted. The order on the form becomes fld_order.
     */
    public function saveFaqs(Request $request, int $hotelId)
    {
        $this->hotel($hotelId);
        $request->validate([
            'faqs' => 'nullable|array|max:200',
            'faqs.*.id' => 'nullable|integer',
            'faqs.*.question' => 'nullable|string|max:20000',
            'faqs.*.answer' => 'nullable|string|max:200000',
            'faqs.*.status' => 'nullable|in:0,1',
        ]);

        $isBlank = fn ($html) => trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5), " \t\n\r\0\x0B\xC2\xA0") === '';
        $rows = [];
        $errors = [];
        foreach (array_values((array) $request->input('faqs', [])) as $i => $faq) {
            $q = (string) ($faq['question'] ?? '');
            $a = (string) ($faq['answer'] ?? '');
            if ($isBlank($q) && $isBlank($a)) {
                continue; // untouched empty block
            }
            if ($isBlank($q)) {
                $errors['faqs.'.$i.'.question'] = 'FAQ #'.($i + 1).': the question is required.';
                continue;
            }
            if ($isBlank($a)) {
                $errors['faqs.'.$i.'.answer'] = 'FAQ #'.($i + 1).': the answer is required.';
                continue;
            }
            $rows[] = ['id' => (int) ($faq['id'] ?? 0), 'question' => $q, 'answer' => $a, 'status' => (int) ($faq['status'] ?? 1)];
        }
        if ($errors) {
            return back()->withInput()->withErrors($errors);
        }

        DB::transaction(function () use ($rows, $hotelId) {
            $existing = DB::table('tbl_hotel_faq')->where('fld_hotel_id', $hotelId)->pluck('fld_id')->map(fn ($v) => (int) $v)->all();
            $kept = [];
            $now = now();
            foreach ($rows as $order => $r) {
                $data = ['fld_question' => $r['question'], 'fld_answer' => $r['answer'], 'fld_status' => $r['status'], 'fld_order' => $order + 1, 'updated_at' => $now];
                if ($r['id'] && in_array($r['id'], $existing, true)) {
                    DB::table('tbl_hotel_faq')->where('fld_id', $r['id'])->where('fld_hotel_id', $hotelId)->update($data);
                    $kept[] = $r['id'];
                } else {
                    DB::table('tbl_hotel_faq')->insert($data + ['fld_hotel_id' => $hotelId, 'created_at' => $now]);
                }
            }
            $removed = array_diff($existing, $kept);
            if ($removed) {
                DB::table('tbl_hotel_faq')->where('fld_hotel_id', $hotelId)->whereIn('fld_id', $removed)->delete();
            }
        });

        return redirect()->route('admin.hotel.faqs', $hotelId)->with('success', count($rows) === 1 ? '1 FAQ saved.' : count($rows).' FAQs saved.');
    }

    // ==================== BANQUETS (one record per hotel) ====================

    public function banquets(int $hotelId)
    {
        $currentHotel = $this->hotel($hotelId);
        $banquet = DB::table('tbl_banquets')->where('fld_hotelid', $hotelId)->first();
        // legacy: gallery images are keyed by the HOTEL id, not the banquet id
        $images = DB::table('tbl_banquet_img')->where('fld_banqid', $hotelId)->orderBy('fld_id')->get();
        $venues = DB::table('tbl_venue_type')->where('fld_status', 1)->orderBy('fld_name')->pluck('fld_name', 'fld_id');
        $functions = DB::table('tbl_function_type')->where('fld_status', 1)->orderBy('fld_name')->pluck('fld_name', 'fld_id');
        $layouts = DB::table('tbl_meeting_layout')->where('fld_status', 1)->orderBy('fld_name')->pluck('fld_name', 'fld_id');
        $facilities = Defs::facilities();

        return view('admin.hotel_workspace.banquets', compact('currentHotel', 'banquet', 'images', 'venues', 'functions', 'layouts', 'facilities'));
    }

    public function saveBanquet(Request $request, int $hotelId)
    {
        $hotel = $this->hotel($hotelId);
        $request->validate([
            'event_title' => 'required|string|max:100',
            'maxpersons' => 'nullable|integer|min:0',
            'expecteddate' => 'nullable|date',
            'meetingid' => ['nullable', Rule::in(array_merge(['0'], DB::table('tbl_meeting_layout')->pluck('fld_id')->map(fn ($v) => (string) $v)->all()))],
            'venuetype' => 'array', 'venuetype.*' => 'nullable|integer',
            'functiontype' => 'array', 'functiontype.*' => 'nullable|integer',
            'facilities' => 'array', 'facilities.*' => 'nullable|integer',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:4096',
            'gallery' => 'array|max:20', 'gallery.*' => 'image|mimes:jpg,jpeg,png,gif,webp|max:4096',
        ], [], ['event_title' => 'title', 'maxpersons' => 'max persons', 'expecteddate' => 'date']);

        $facilities = implode(',', array_intersect(array_map('intval', (array) $request->input('facilities', [])), array_keys(Defs::facilities())));
        if (strlen($facilities) > 250) {
            return back()->withInput()->withErrors(['facilities' => 'Too many facilities selected (limited to 250 characters).']);
        }

        // Only fields present in the request are written, so a partial post never blanks stored values
        // (the form sends hidden empty markers for the checkbox groups so they can be cleared).
        $csvIds = fn (string $key) => implode(',', array_filter(array_map('intval', (array) $request->input($key, []))));
        $map = [
            'event_title' => fn () => (string) $request->input('event_title'),
            'description' => fn () => (string) $request->input('description', ''),
            'facilities' => fn () => $facilities,
            'functiontype' => fn () => $csvIds('functiontype'),
            'venuetype' => fn () => $csvIds('venuetype'),
            'maxpersons' => fn () => (int) $request->input('maxpersons', 0),
            'expecteddate' => fn () => $request->input('expecteddate') ?: now()->toDateString(),
            'meetingid' => fn () => (int) $request->input('meetingid', 0),
            'event_desc' => fn () => (string) $request->input('event_desc', ''),
            'listing_description' => fn () => (string) $request->input('listing_description', ''),
            'status' => fn () => $request->boolean('status') ? '1' : '0',
        ];
        $cols = ['listing_description' => 'listing_description'];
        $exists = DB::table('tbl_banquets')->where('fld_hotelid', $hotelId)->exists();
        $data = ['fld_hotel' => $hotelId, 'fld_city' => (int) $hotel->fld_city];
        foreach ($map as $key => $value) {
            if (!$exists || $request->has($key)) {
                $data[$cols[$key] ?? 'fld_'.$key] = $value();
            }
        }
        if ($image = LegacyHelper::uploadImage($request, 'image', 'uploads/banquet')) {
            $data['fld_image'] = $image;
        }

        DB::transaction(function () use ($request, $hotelId, $data, $exists) {
            $exists
                ? DB::table('tbl_banquets')->where('fld_hotelid', $hotelId)->update($data)
                : DB::table('tbl_banquets')->insert(\App\Support\Admin\TableSchema::fillRequired('tbl_banquets', $data + ['fld_hotelid' => $hotelId, 'fld_image' => $data['fld_image'] ?? '']));
            foreach ((array) $request->file('gallery', []) as $file) {
                if ($file && $file->isValid()) {
                    $name = time().'_'.uniqid().'.'.strtolower($file->getClientOriginalExtension());
                    $file->move(public_path('uploads/banquet'), $name);
                    DB::table('tbl_banquet_img')->insert(['fld_banqid' => $hotelId, 'fld_imgname' => 'uploads/banquet/'.$name]);
                }
            }
        });

        return back()->with('success', 'Banquet details saved.');
    }

    public function deleteBanquetImage(int $hotelId, int $imageId)
    {
        $deleted = DB::table('tbl_banquet_img')->where('fld_id', $imageId)->where('fld_banqid', $hotelId)->delete();

        return back()->with($deleted ? 'success' : 'error', $deleted ? 'Image removed.' : 'Image not found.');
    }

    // ==================== META TAGS (tbl_metatags, used by the website) ====================

    public function metas(int $hotelId)
    {
        $currentHotel = $this->hotel($hotelId);
        $metaTags = DB::table('tbl_metatags')->where('hotel_id', $hotelId)->whereIn('page_name', array_keys(self::META_PAGES))->get()->keyBy('page_name');
        $pages = self::META_PAGES;

        return view('admin.hotel_workspace.metas', compact('currentHotel', 'metaTags', 'pages'));
    }

    public function saveMetas(Request $request, int $hotelId)
    {
        $this->hotel($hotelId);
        $request->validate([
            'pages' => 'array',
            'pages.*.metas' => 'nullable|string|max:16000000',
            'pages.*.metas_amp' => 'nullable|string|max:65000',
            'pages.*.heading' => 'nullable|string|max:65000',
        ]);

        $user = mb_substr((string) (session('admin_name') ?: session('admin_login_id') ?: 'admin'), 0, 50);
        DB::transaction(function () use ($request, $hotelId, $user) {
            foreach ((array) $request->input('pages', []) as $page => $row) {
                if (!array_key_exists($page, self::META_PAGES)) {
                    continue;
                }
                $values = [
                    'metas' => (string) ($row['metas'] ?? ''),
                    'metas_amp' => (string) ($row['metas_amp'] ?? ''),
                    'heading' => (string) ($row['heading'] ?? ''),
                ];
                $existing = DB::table('tbl_metatags')->where('hotel_id', $hotelId)->where('page_name', $page)->first();
                if ($existing) {
                    if ($existing->metas !== $values['metas'] || (string) $existing->metas_amp !== $values['metas_amp'] || (string) $existing->heading !== $values['heading']) {
                        DB::table('tbl_metatags')->where('id', $existing->id)->update($values + ['updated_by' => $user]);
                    }
                } elseif (implode('', $values) !== '') {
                    DB::table('tbl_metatags')->insert($values + ['hotel_id' => $hotelId, 'page_name' => $page, 'added_by' => $user]);
                }
            }
        });

        return back()->with('success', 'Meta tags saved.');
    }
}
