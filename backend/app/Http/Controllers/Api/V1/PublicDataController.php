<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\LegacyHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicDataController extends Controller
{
    public function bootstrap()
    {
        $menuCities = DB::table('tbl_city')
            ->where('fld_ismenu', 1)
            ->where('fld_status', 1)
            ->orderBy('fld_sorting_order')
            ->get(['fld_id', 'fld_city', 'fld_home_image']);

        $allCities = DB::table('tbl_city')
            ->where('fld_status', 1)
            ->orderBy('fld_city')
            ->get(['fld_id', 'fld_city']);

        $currencies = DB::table('tbl_currencies')
            ->where('fld_status', 1)
            ->orderBy('fld_order')
            ->get(['id', 'code', 'description', 'rate']);

        $hotelTypes = DB::table('tbl_hoteltype')
            ->where('fld_status', 1)
            ->orderBy('fld_id')
            ->get(['fld_id', 'fld_name']);

        $packageCategories = DB::table('tbl_travpartnercategory')
            ->where('fld_status', 1)
            ->orderBy('fld_mcatid')
            ->orderBy('fld_travelcatname')
            ->get(['fld_id', 'fld_mcatid', 'fld_travelcatname']);

        return response()->json([
            'menu_cities' => $menuCities,
            'cities' => $allCities,
            'currencies' => $currencies,
            'usd_inr' => LegacyHelper::usdToInr(),
            'hotel_types' => $hotelTypes,
            'package_categories' => $packageCategories,
        ]);
    }

    public function home()
    {
        $featuredHotels = DB::table('tbl_hotel_info as h')
            ->leftJoin('tbl_state as s', 'h.fld_state', '=', 's.fld_id')
            ->where('h.fld_homepage', 1)
            ->where('h.fld_status', 1)
            ->select('h.fld_id', 'h.fld_hotelname', 'h.fld_address', 'h.fld_city', 'h.fld_starrating', 'h.fld_seourl', 'h.fld_logo', 'h.slider_image', 's.fld_state_name')
            ->orderBy('h.fld_ranking')
            ->limit(12)
            ->get();

        $cityIds = [];
        foreach ($featuredHotels as $h) {
            foreach (LegacyHelper::parseCommaIds($h->fld_city) as $cid) {
                $cityIds[$cid] = true;
            }
        }
        $cityMap = !empty($cityIds)
            ? DB::table('tbl_city')->whereIn('fld_id', array_keys($cityIds))->pluck('fld_city', 'fld_id')->all()
            : [];

        $featuredHotels->transform(function ($h) use ($cityMap) {
            $cIds = LegacyHelper::parseCommaIds($h->fld_city);
            $h->city_name = $cityMap[$cIds[0] ?? 0] ?? '';
            return $h;
        });

        $dealsQuery = DB::table('tbl_deals as d')
            ->join('tbl_hotel_info as h', 'd.fld_hotelid', '=', 'h.fld_id')
            ->leftJoin('tbl_mghotel_roomstype as hr', 'd.fld_roomtype', '=', 'hr.fld_id')
            ->where('h.fld_status', 1)
            ->where(fn ($q) => $q->where('d.fld_roomtype', 0)->orWhereNull('hr.fld_id')->orWhere('hr.fld_status', 1))
            ->select('d.fld_id', 'd.fld_deal_name', 'd.fld_hotelid', 'd.fld_price_deal', 'd.fld_rackrate_price', 'd.fld_fromdate', 'd.fld_todate', 'h.fld_hotelname', 'h.fld_seourl', 'h.fld_logo')
            ->orderBy('d.fld_ranking')
            ->limit(8);
        LegacyHelper::whereActiveDeal($dealsQuery, 'd');
        $deals = $dealsQuery->get();

        $packages = LegacyHelper::enrichPackages(
            LegacyHelper::whereActivePackage(
                DB::table('tbl_trvpart_contents')->orderByDesc('fld_id')->limit(8)
            )->get(['fld_id', 'fld_catid', 'fld_packageid', 'fld_pagename', 'fld_travelpartner', 'fld_shortdesc', 'fld_thumsnail', 'fld_days', 'fld_price'])
        );

        $popularCities = DB::table('tbl_city')
            ->where('fld_ismenu', 1)
            ->where('fld_status', 1)
            ->orderBy('fld_sorting_order')
            ->limit(12)
            ->get(['fld_id', 'fld_city', 'fld_home_image']);

        return response()->json([
            'featured_hotels' => $featuredHotels,
            'deals' => $deals,
            'packages' => $packages,
            'popular_cities' => $popularCities,
        ]);
    }

    public function hotels(Request $request)
    {
        $query = DB::table('tbl_hotel_info as h')
            ->leftJoin('tbl_state as s', 'h.fld_state', '=', 's.fld_id')
            ->leftJoin('tbl_country as co', 'h.fld_country', '=', 'co.fld_id')
            ->where('h.fld_status', 1)
            ->select(
                'h.fld_id', 'h.fld_hotelname', 'h.fld_address', 'h.fld_city', 'h.fld_state',
                'h.fld_country', 'h.fld_starrating', 'h.fld_seourl', 'h.fld_logo',
                'h.fld_hoteltype', 'h.fld_recomended', 'h.fld_ranking', 'h.fld_order',
                'h.fld_location', 's.fld_state_name', 'co.fld_country_name'
            );

        $cityName = trim((string) $request->input('city', ''));
        if ($cityName !== '') {
            $cityRow = DB::table('tbl_city')->where('fld_status', 1)->where('fld_city', 'like', $cityName)->first()
                ?? DB::table('tbl_city')->where('fld_status', 1)->where('fld_city', 'like', "%{$cityName}%")->first();
            if ($cityRow) {
                $query->whereRaw('FIND_IN_SET(?, h.fld_city)', [$cityRow->fld_id]);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('hoteltype')) {
            $query->whereRaw('FIND_IN_SET(?, h.fld_hoteltype)', [(int) $request->input('hoteltype')]);
        }

        if ($request->boolean('international')) {
            $query->where('h.fld_country', '!=', '1');
        }

        $qText = trim((string) ($request->input('q') ?? $request->input('searchkeywords', '')));
        if ($qText !== '') {
            $cityIds = DB::table('tbl_city')->where('fld_city', 'like', "%{$qText}%")->pluck('fld_id')->all();
            $query->where(function ($sub) use ($qText, $cityIds) {
                $sub->where('h.fld_hotelname', 'like', "%{$qText}%")
                    ->orWhere('h.fld_address', 'like', "%{$qText}%");
                foreach ($cityIds as $cid) {
                    $sub->orWhereRaw('FIND_IN_SET(?, h.fld_city)', [$cid]);
                }
            });
        }

        $sortBy = (string) $request->input('sortby', '');
        $ord = strtoupper((string) $request->input('ordby', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        match ($sortBy) {
            '2' => $query->orderBy('h.fld_hotelname', $ord),
            '3' => $query->orderBy('h.fld_location', $ord),
            '4' => $query->orderByDesc('h.fld_recomended')->orderBy('h.fld_ranking'),
            '5' => $query->orderBy('h.fld_starrating', $ord),
            default => $query->orderBy('h.fld_ranking')->orderBy('h.fld_order')->orderBy('h.fld_id'),
        };

        $hotels = $query->paginate(20);

        $hotelIds = $hotels->pluck('fld_id')->all();
        $minRatesQuery = !empty($hotelIds)
            ? LegacyHelper::whereActive(
                DB::table('tbl_tariffs')
                    ->whereIn('fld_hotelid', $hotelIds)
                    ->where('fld_showstatus', 1)
                    ->where('fld_price_sing', '>', 0),
                'tbl_tariffs'
            )
            : null;
        $minRates = $minRatesQuery
            ? $minRatesQuery->groupBy('fld_hotelid')
                ->selectRaw('fld_hotelid, MIN(fld_price_sing) as min_rate')
                ->pluck('min_rate', 'fld_hotelid')
                ->all()
            : [];

        $rackRates = !empty($hotelIds)
            ? DB::table('tbl_mghotel_roomstype')
                ->whereIn('fld_hotelid', $hotelIds)
                ->where('fld_status', 1)
                ->where('fld_rackrate_sing', '>', 0)
                ->groupBy('fld_hotelid')
                ->selectRaw('fld_hotelid, MIN(fld_rackrate_sing) as min_rack')
                ->pluck('min_rack', 'fld_hotelid')
                ->all()
            : [];

        $cityIdSet = [];
        foreach ($hotels as $h) {
            foreach (LegacyHelper::parseCommaIds($h->fld_city) as $cid) {
                $cityIdSet[$cid] = true;
            }
        }
        $cityMap = !empty($cityIdSet)
            ? DB::table('tbl_city')->where('fld_status', 1)->whereIn('fld_id', array_keys($cityIdSet))->pluck('fld_city', 'fld_id')->all()
            : [];

        $hotels->getCollection()->transform(function ($h) use ($minRates, $rackRates, $cityMap) {
            $cIds = LegacyHelper::parseCommaIds($h->fld_city);
            $h->city_name = $cityMap[$cIds[0] ?? 0] ?? '';
            $h->starting_price = $minRates[$h->fld_id] ?? $rackRates[$h->fld_id] ?? null;
            return $h;
        });

        return response()->json($hotels);
    }

    public function hotelDetail(Request $request, string $identifier)
    {
        $hotelQuery = DB::table('tbl_hotel_info')->where('fld_status', 1);
        $hotel = is_numeric($identifier)
            ? $hotelQuery->where('fld_id', (int) $identifier)->first()
            : $hotelQuery->where('fld_seourl', $identifier)->first();

        if (!$hotel) {
            return response()->json(['message' => 'Hotel not found'], 404);
        }

        $cityIds = LegacyHelper::parseCommaIds($hotel->fld_city);
        $city = !empty($cityIds) ? DB::table('tbl_city')->where('fld_status', 1)->where('fld_id', $cityIds[0])->first() : null;
        $state = DB::table('tbl_state')->where('fld_status', '1')->where('fld_id', $hotel->fld_state)->first();
        $country = DB::table('tbl_country')->where('fld_status', '1')->where('fld_id', $hotel->fld_country)->first();

        $contents = LegacyHelper::whereActive(
            DB::table('tbl_hotel_contents')->where('fld_hotelid', $hotel->fld_id),
            'tbl_hotel_contents'
        )->get()->keyBy('fld_svid');
        $amenRow = DB::table('tbl_hotel_amenities')->where('fld_hotelid', $hotel->fld_id)->first();
        $amenIds = $amenRow ? LegacyHelper::parseCommaIds($amenRow->fld_amenities) : [];
        $amenities = !empty($amenIds)
            ? LegacyHelper::whereActive(DB::table('tbl_amenities')->whereIn('fld_id', $amenIds), 'tbl_amenities')->get()
            : collect();

        $rooms = DB::table('tbl_mghotel_roomstype as hr')
            ->leftJoin('tbl_roomstype as rt', 'hr.fld_roomtype', '=', 'rt.fld_id')
            ->where('hr.fld_hotelid', $hotel->fld_id)
            ->where('hr.fld_status', 1)
            ->where(fn ($q) => $q->whereNull('rt.fld_id')->orWhere('rt.fld_status', 1))
            ->select('hr.*', 'rt.fld_roomtype as room_type_name')
            ->get();

        $checkin = $request->input('checkin', now()->addDays(3)->format('Y-m-d'));
        $tariffsQuery = DB::table('tbl_tariffs as t')
            ->leftJoin('tbl_ratetype as rt', 't.fld_type', '=', 'rt.fld_id')
            ->leftJoin('tbl_mghotel_roomstype as hr', 't.fld_roomtype', '=', 'hr.fld_id')
            ->leftJoin('tbl_roomstype as rname', 'hr.fld_roomtype', '=', 'rname.fld_id')
            ->where('t.fld_hotelid', $hotel->fld_id)
            ->where('t.fld_showstatus', 1)
            ->where(fn ($q) => $q->whereNull('hr.fld_id')->orWhere('hr.fld_status', 1))
            ->select('t.*', 'rt.fld_catrate as rate_type_name', 'rname.fld_roomtype as room_type_name')
            ->orderByDesc('t.fld_date_to')
            ->limit(100);
        LegacyHelper::whereActive($tariffsQuery, 'tbl_tariffs', 't');
        $tariffs = $tariffsQuery->get();

        $dealsQuery = DB::table('tbl_deals as d')
            ->leftJoin('tbl_mghotel_roomstype as hr', 'd.fld_roomtype', '=', 'hr.fld_id')
            ->where('d.fld_hotelid', $hotel->fld_id)
            ->where(fn ($q) => $q->where('d.fld_roomtype', 0)->orWhereNull('hr.fld_id')->orWhere('hr.fld_status', 1))
            ->select('d.*');
        LegacyHelper::whereActiveDeal($dealsQuery, 'd');
        $deals = $dealsQuery->get();

        $restaurants = LegacyHelper::whereActive(DB::table('tbl_restaurants')->where('fld_hotelid', $hotel->fld_id), 'tbl_restaurants')->get();
        $banquets = LegacyHelper::whereActive(DB::table('tbl_banquets')->where('fld_hotelid', $hotel->fld_id), 'tbl_banquets')->get();
        $attractions = DB::table('tbl_attraction')->where('fld_hotelid', $hotel->fld_id)->where('fld_status', '1')->get();
        $faqs = \Illuminate\Support\Facades\Schema::hasTable('tbl_hotel_faq')
            ? DB::table('tbl_hotel_faq')->where('fld_hotel_id', $hotel->fld_id)->where('fld_status', 1)
                ->orderBy('fld_order')->orderBy('fld_id')->get(['fld_id', 'fld_question', 'fld_answer', 'fld_order'])
            : collect();
        $photos = LegacyHelper::whereActive(DB::table('tbl_photogallery')->where('fld_hotelid', $hotel->fld_id), 'tbl_photogallery')->orderBy('fld_sort_order')->get();
        $reviews = DB::table('tbl_reviews')->where('fld_hotel_id', $hotel->fld_id)->where('fld_status', '1')->orderByDesc('fld_id')->get();
        $mainInfo = DB::table('main_info_page')->where('fld_hotel_id', $hotel->fld_id)->first();
        $taxes = DB::table('tbl_taxinfo_hotel as th')
            ->leftJoin('tbl_taxmaster as tm', 'th.fld_TaxId', '=', 'tm.fld_id')
            ->where('th.fld_HotelId', $hotel->fld_id)
            ->select('th.*', 'tm.fld_TaxName')
            ->get();

        return response()->json([
            'hotel' => $hotel,
            'city' => $city,
            'state' => $state,
            'country' => $country,
            'home_content' => $contents->get(1),
            'about_content' => $contents->get(2),
            'amenities' => $amenities,
            'rooms' => $rooms,
            'tariffs' => $tariffs,
            'deals' => $deals,
            'restaurants' => $restaurants,
            'banquets' => $banquets,
            'attractions' => $attractions,
            'faqs' => $faqs,
            'photos' => $photos,
            'reviews' => $reviews,
            'main_info' => $mainInfo,
            'taxes' => $taxes,
        ]);
    }

    public function deals(Request $request)
    {
        $query = DB::table('tbl_deals as d')
            ->join('tbl_hotel_info as h', 'd.fld_hotelid', '=', 'h.fld_id')
            ->leftJoin('tbl_mghotel_roomstype as hr', 'd.fld_roomtype', '=', 'hr.fld_id')
            ->leftJoin('tbl_roomstype as rt', 'hr.fld_roomtype', '=', 'rt.fld_id')
            ->where('h.fld_status', 1)
            ->where(fn ($q) => $q->where('d.fld_roomtype', 0)->orWhereNull('hr.fld_id')->orWhere('hr.fld_status', 1))
            ->select('d.*', 'h.fld_hotelname', 'h.fld_address', 'h.fld_city', 'h.fld_seourl', 'h.fld_logo', 'h.fld_starrating', 'rt.fld_roomtype as room_name');
        LegacyHelper::whereActiveDeal($query, 'd');

        // deals menu: cities ticked "Show in deals menu" (admin -> Cities), in "Deals menu order", with their deal counts
        $dealCityCounts = [];
        foreach ((clone $query)->pluck('h.fld_city') as $csv) {
            foreach (array_unique(LegacyHelper::parseCommaIds((string) $csv)) as $cid) {
                $dealCityCounts[$cid] = ($dealCityCounts[$cid] ?? 0) + 1;
            }
        }
        $menuCities = DB::table('tbl_city')->where('fld_status', 1)->where('fld_ismenu_deal', 1)
            ->orderBy('fld_sorting_order_deal')->orderBy('fld_city')
            ->get(['fld_id', 'fld_city'])
            ->map(fn ($c) => ['fld_id' => (int) $c->fld_id, 'fld_city' => trim($c->fld_city), 'deal_count' => $dealCityCounts[$c->fld_id] ?? 0])
            ->values();

        $city = null;
        if ($request->filled('city_id')) {
            $city = DB::table('tbl_city')->where('fld_status', 1)->where('fld_id', (int) $request->input('city_id'))->first();
        } elseif ($request->filled('city')) {
            $name = trim(str_replace('-', ' ', (string) $request->input('city')));
            // exact name first ("Goa"), then a partial match
            $city = DB::table('tbl_city')->where('fld_status', 1)->whereRaw('TRIM(fld_city) LIKE ?', [$name])
                ->orderByDesc('fld_ismenu_deal')->first()
                ?? DB::table('tbl_city')->where('fld_status', 1)->where('fld_city', 'like', '%'.$name.'%')->first();
        }
        if ($request->filled('city') || $request->filled('city_id')) {
            if ($city) {
                $query->whereRaw('FIND_IN_SET(?, h.fld_city)', [$city->fld_id]);
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        if ($request->filled('dealid')) {
            $query->where('d.fld_id', (int) $request->input('dealid'));
        }

        $deals = $query->orderBy('d.fld_ranking')->paginate(20);
        $cms = DB::table('tbl_hotel_contents')->where('fld_svid', 10)->first();

        return response()->json([
            'deals' => $deals,
            'cms' => $cms,
            'city' => $city ? ['fld_id' => (int) $city->fld_id, 'fld_city' => trim($city->fld_city)] : null,
            'menu_cities' => $menuCities,
        ]);
    }

    public function packages(Request $request)
    {
        $query = DB::table('tbl_trvpart_contents as p')
            ->leftJoin('tbl_travpartnercategory as c', 'p.fld_catid', '=', 'c.fld_id')
            ->where(fn ($q) => $q->whereNull('c.fld_id')->orWhere('c.fld_status', 1))
            ->select(
                'p.fld_id', 'p.fld_catid', 'p.fld_packageid', 'p.fld_pagename',
                'p.fld_travelpartner', 'p.fld_title', 'p.fld_shortdesc',
                'p.fld_thumsnail', 'p.fld_days', 'p.fld_price', 'c.fld_travelcatname as category_name'
            );
        LegacyHelper::whereActivePackage($query, 'p');

        if ($request->filled('packid')) {
            $query->where('p.fld_catid', (int) $request->input('packid'));
        }
        if ($request->filled('mpackid')) {
            $query->where('p.fld_packageid', (int) $request->input('mpackid'));
        }
        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(fn ($sub) => $sub->where('p.fld_travelpartner', 'like', "%$q%")->orWhere('p.fld_shortdesc', 'like', "%$q%"));
        }

        $packages = $query->orderByDesc('p.fld_id')->paginate(20);
        $packages->getCollection()->transform(fn ($pkg) => LegacyHelper::enrichPackages([$pkg])[0]);
        $categories = DB::table('tbl_travpartnercategory')->where('fld_status', 1)->get();

        return response()->json(['packages' => $packages, 'categories' => $categories]);
    }

    public function packageDetail(string $identifier)
    {
        $pkgQuery = LegacyHelper::whereActivePackage(DB::table('tbl_trvpart_contents'));
        $pkg = is_numeric($identifier)
            ? $pkgQuery->where('fld_id', (int) $identifier)->first()
            : $pkgQuery->where('fld_pagename', $identifier)->first();

        if (!$pkg) {
            return response()->json(['message' => 'Package not found'], 404);
        }

        $pkg = LegacyHelper::enrichPackages([$pkg])[0];

        return response()->json(['package' => $pkg]);
    }

    public function events(Request $request)
    {
        $events = DB::table('tbl_events as e')
            ->leftJoin('tbl_city as c', 'e.fld_city', '=', 'c.fld_id')
            ->leftJoin('tbl_hotel_info as h', 'e.fld_hotel', '=', 'h.fld_id')
            ->where('e.fld_showstatus', 1)
            ->where(fn ($q) => $q->whereNull('h.fld_id')->orWhere('h.fld_status', 1))
            ->select('e.*', 'c.fld_city as city_name', 'h.fld_hotelname')
            ->orderByDesc('e.fld_id')
            ->paginate(20);

        return response()->json($events);
    }

    public function submitEnquiry(Request $request)
    {
        $type = $request->input('type', 'feedback');

        if ($type === 'review') {
            $request->validate(['hotel_id' => 'required|integer', 'name' => 'required|string', 'email' => 'required|email', 'description' => 'required|string']);
            DB::table('tbl_reviews')->insert([
                'fld_city_id' => (int) $request->input('city_id', 0),
                'fld_hotel_id' => (int) $request->input('hotel_id'),
                'fld_name' => $request->input('name'),
                'fld_email' => $request->input('email'),
                'fld_description' => $request->input('description'),
                'fld_photo_path' => '',
                'fld_status' => '0',
            ]);
            return response()->json(['message' => 'Thank you! Your review has been submitted for moderation.']);
        }

        if ($type === 'join_hotel') {
            $request->validate(['hotelname' => 'required|string|max:250', 'email' => 'required|email', 'phone' => 'required|string']);
            $id = DB::table('tbl_hotel_info')->insertGetId([
                'fld_categoryid' => 0,
                'fld_hoteltype' => '1',
                'fld_hotelname' => trim($request->input('hotelname')),
                'fld_address' => (string) $request->input('address', ''),
                'fld_city' => ((int) $request->input('city', 1)).',',
                'fld_state' => (int) $request->input('state', 0),
                'fld_zipcode' => (string) $request->input('zipcode', ''),
                'fld_country' => (string) $request->input('country', '1'),
                'fld_phone' => $request->input('phone'),
                'fld_email' => $request->input('email'),
                'fld_website' => (string) $request->input('website', ''),
                'fld_status' => 0,
                'fld_add_date' => now()->format('Y-m-d'),
                'fld_homepage' => 0,
                'fld_port_comm' => 0,
                'fld_parentid' => 0,
                'fld_ranking' => 0,
                'byfront' => '1',
                'fld_isparent' => '0',
                'fld_service' => 0,
                'fld_advdays' => 0,
                'fld_b2b' => 0,
            ]);
            return response()->json(['message' => 'Hotel registration submitted for admin approval.', 'hotel_id' => $id]);
        }

        // Default: feedback / contact / query -> tbl_feedback
        $request->validate(['name' => 'required|string', 'email' => 'required|email', 'message' => 'required|string']);
        DB::table('tbl_feedback')->insert([
            'fld_name' => $request->input('name'),
            'fld_email' => $request->input('email'),
            'fld_phone' => (string) $request->input('phone', ''),
            'fld_state' => (string) $request->input('state', ''),
            'fld_city' => (string) $request->input('city', ''),
            'fld_country' => (int) $request->input('country', 1),
            'fld_zipcode' => (string) $request->input('zipcode', ''),
            'fld_feedback' => $request->input('message'),
            'fld_status' => 1,
            'fld_feedbackdate' => now()->format('Y-m-d'),
        ] + LegacyHelper::feedbackSourceUrl($request));

        return response()->json(['message' => 'Thank you! Your message has been received.']);
    }
}
