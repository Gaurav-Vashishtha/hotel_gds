<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\LegacyHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GdsApiController extends Controller
{
    private const ZONE_DATA = [
        'zone1' => ['states' => [8, 19, 26, 27, 30, 355, 34, 39, 40, 11, 12, 13, 14, 7, 17, 18, 33, 6, 35, 358, 373], 'phone' => '+91 11 65660202', 'mobile' => '+91 8796475377', 'email' => '-5'],
        'zone6' => ['states' => [20, 21], 'phone' => '+91 11 65660303', 'mobile' => '+91 8796475377', 'email' => '-6'],
        'zone2' => ['states' => [15, 28, 32], 'phone' => '+91 11 65660303', 'mobile' => '+91 9312660954', 'email' => '-2'],
        'zone3' => ['states' => [9, 10, 22, 23, 24, 25, 29, 31], 'phone' => '+91 11 65660303', 'mobile' => '+91 7428844440', 'email' => '-4'],
    ];

    private const LEGACY_FACILITIES = [
        '', 'Audio-Visual Equipment', 'Catering', 'Computer Available', 'Computer Printing', 'Computers',
        'Copy Center', 'Copy Service', 'Equipment Rental', 'Fax Machine', 'Internet Connectivity',
        'Pager Rental', 'Shipping service', 'Wireless Lan in entire building free of charge',
        'High Speed Internet in all rooms free of charge', 'Internet Corner free of charge',
        'Business Center', 'Cellular Phone Rental', 'Computer Modem Hookups', 'Computer Rental',
        'Conference Services', 'Copy Machine', 'Courier service', 'Exhibit Services', 'Fax Service',
        'Notary Public', 'Secretarial Services', 'Video Conferencing',
        'Wireless Lan in entire building at cost', 'High Speed Internet in all rooms at cost',
        'Internet Corner at cost', 'Indian, Chinese and Continental cuisine', 'Multi Cuisine Restaurant',
        '24 Hours Service', 'Timings: 6:00 AM - 12:00 Midnight', 'Timings: 7:00 AM - 11:00 PM',
        'Timings: 6:00 AM - 11:00 PM', 'Buffet Breakfast', 'All day dining Restaurant',
        'Authentic Italian cuisine', 'A-LA-Carte Menu Available', 'India & Chinese Cuisine',
        'Indian & Continental Cuisine', 'Chef De Choice Menu', 'Aesthetically Designed Look Restaurant',
        'Heritage India Look Restaurant', 'Modern Facility Restaurant', 'Family Suitable Restaurant',
        'Live Music & Dance', 'Indian Music & Ghajal- Live', 'Breakfast Lunch & Dinner Available',
        'Candle Night Dinner', 'Separate set up for Couple', 'Cocktail Menu Available',
        'Mocktail menu Available', 'Seafood Menu Available', 'Punjabi & North India Menu',
        'Punjabi, North & South Indian Menu', 'Special Request can be served', 'Open Air Restaurant',
        'Rooftop Restaurant', 'Rooftop Restaurant with Umbrella', 'Open Air Restaurant with Umbrella',
        'Separate Cabin for Couple', 'Separate Cabin for Honeymoon Couple',
        'Discotheque & live Music & Band', 'Non Smoking Seats Available', 'Smoking Seats Available',
        'Non Alcoholic Sets Available', 'Alcoholic Seats Available', 'Gay Friendly Restaurant',
        'All Major Credit Card Accepted', 'Tandoori Menu Available', 'Barbeque Facility',
        'Restaurant near Swimming Pool', 'Restaurant near Beach', 'River Side Restaurant',
        'Poolside Restaurant', 'Beachside Restaurant', 'Restaurant in white sand', 'Umbrella Restaurant',
    ];

    private function zoneContact(int $stateId, string $hotelName): array
    {
        $phone = '+91 11 65660303';
        $mobile = '+91 7428844440';
        $email = '-4';

        foreach (self::ZONE_DATA as $cfg) {
            if (in_array($stateId, $cfg['states'], true)) {
                $phone = $cfg['phone'];
                $mobile = $cfg['mobile'];
                $email = $cfg['email'];
                break;
            }
        }

        if (str_contains($hotelName, 'by AHR') || str_contains($hotelName, 'RTDC') || str_contains($hotelName, 'HPTDC') || str_contains($hotelName, 'JKTDC')) {
            $mobile = '+91 8796475377';
            $email = '-6';
        } elseif (str_contains($hotelName, 'MPTDC')) {
            $mobile = '+91 9953832147';
            $email = '-5';
        }

        return ['phone' => $phone, 'mobile' => $mobile, 'email' => $email];
    }

    private function starBreakdown($rating): array
    {
        $r = (string) $rating;
        return match ($r) {
            '4' => ['stars' => 3, 'half' => false, 'label' => '3 Star'],
            '5', '3D' => ['stars' => 3, 'half' => true, 'label' => '3 Star Deluxe'],
            '6' => ['stars' => 4, 'half' => false, 'label' => '4 Star'],
            '7', '4D' => ['stars' => 4, 'half' => true, 'label' => '4 Star Deluxe'],
            '8' => ['stars' => 5, 'half' => false, 'label' => '5 Star'],
            '9', '5D' => ['stars' => 5, 'half' => true, 'label' => '5 Star Deluxe'],
            '3' => ['stars' => 2, 'half' => false, 'label' => '2 Star'],
            '2', '1' => ['stars' => 1, 'half' => false, 'label' => '1 Star'],
            default => ['stars' => 0, 'half' => false, 'label' => is_numeric($r) ? $r.' Star' : ($r ?: 'Budget')],
        };
    }

    private function parseFacilities(?string $csv): array
    {
        if (!$csv) {
            return [];
        }
        $out = [];
        foreach (explode(',', $csv) as $item) {
            $trim = trim($item);
            if ($trim === '') {
                continue;
            }
            if (is_numeric($trim) && isset(self::LEGACY_FACILITIES[(int) $trim]) && self::LEGACY_FACILITIES[(int) $trim] !== '') {
                $out[] = self::LEGACY_FACILITIES[(int) $trim];
            } else {
                $out[] = $trim;
            }
        }
        return array_values(array_unique($out));
    }

    private function enrichHotels($hotels): array
    {
        $cityIds = [];
        $hotelIds = [];
        foreach ($hotels as $h) {
            $hotelIds[] = $h->fld_id;
            foreach (LegacyHelper::parseCommaIds($h->fld_city ?? '') as $cid) {
                $cityIds[$cid] = true;
            }
        }

        $cityMap = !empty($cityIds)
            ? LegacyHelper::whereActive(DB::table('tbl_city')->whereIn('fld_id', array_keys($cityIds)), 'tbl_city')
                ->pluck('fld_city', 'fld_id')
                ->all()
            : [];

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

        $descs = !empty($hotelIds)
            ? LegacyHelper::whereActive(
                DB::table('tbl_hotel_contents')
                    ->whereIn('fld_hotelid', $hotelIds)
                    ->where('fld_svid', 1),
                'tbl_hotel_contents'
            )
                ->pluck('fld_description', 'fld_hotelid')
                ->all()
            : [];

        $result = [];
        foreach ($hotels as $h) {
            $cIds = LegacyHelper::parseCommaIds($h->fld_city ?? '');
            $h->city_name = $cityMap[$cIds[0] ?? 0] ?? ($h->city_name ?? '');
            $h->starting_price = $minRates[$h->fld_id] ?? $rackRates[$h->fld_id] ?? null;
            $h->short_description = strip_tags((string) ($descs[$h->fld_id] ?? ''));
            $h->star_info = $this->starBreakdown($h->fld_starrating ?? '');
            $result[] = $h;
        }

        return $result;
    }

    public function portal(Request $request)
    {
        $featuredQuery = DB::table('tbl_hotel_info as h')
            ->leftJoin('tbl_state as s', 'h.fld_state', '=', 's.fld_id')
            ->leftJoin('tbl_country as co', 'h.fld_country', '=', 'co.fld_id')
            ->where('h.fld_status', 1)
            ->select('h.*', 's.fld_state_name', 'co.fld_country_name')
            ->orderByDesc('h.fld_homepage')
            ->orderBy('h.fld_ranking')
            ->orderBy('h.fld_id');

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $cityIds = DB::table('tbl_city')->where('fld_city', 'like', "%{$q}%")->pluck('fld_id')->all();
            $featuredQuery->where(function ($sub) use ($q, $cityIds) {
                $sub->where('h.fld_hotelname', 'like', "%{$q}%")
                    ->orWhere('h.fld_address', 'like', "%{$q}%")
                    ->orWhere('h.fld_seourl', 'like', "%{$q}%");
                foreach ($cityIds as $cid) {
                    $sub->orWhereRaw('FIND_IN_SET(?, h.fld_city)', [$cid]);
                }
            });
        }

        $featuredHotels = $this->enrichHotels($featuredQuery->limit(18)->get());

        $topCities = DB::table('tbl_city')
            ->where('fld_status', 1)
            ->where(function ($q) {
                $q->where('fld_ismenu', 1)->orWhere('fld_id', 5);
            })
            ->orderBy('fld_sorting_order')
            ->limit(12)
            ->get(['fld_id', 'fld_city', 'fld_home_image']);

        foreach ($topCities as $city) {
            $city->hotel_count = DB::table('tbl_hotel_info')
                ->where('fld_status', 1)
                ->whereRaw('FIND_IN_SET(?, fld_city)', [$city->fld_id])
                ->count();
        }

        $countries = DB::table('tbl_country')->where('fld_status', '1')->orderBy('fld_country_name')->get();
        $states = DB::table('tbl_state')->where('fld_status', '1')->orderBy('fld_state_name')->limit(40)->get();

        $dealsQuery = DB::table('tbl_deals as d')
            ->join('tbl_hotel_info as h', 'd.fld_hotelid', '=', 'h.fld_id')
            ->leftJoin('tbl_mghotel_roomstype as hr', 'd.fld_roomtype', '=', 'hr.fld_id')
            ->where('h.fld_status', 1)
            ->where(fn ($q) => $q->where('d.fld_roomtype', 0)->orWhereNull('hr.fld_id')->orWhere('hr.fld_status', 1))
            ->select('d.*', 'h.fld_hotelname', 'h.fld_seourl', 'h.fld_logo')
            ->orderBy('d.fld_ranking')
            ->limit(8);
        LegacyHelper::whereActiveDeal($dealsQuery, 'd');
        $deals = $dealsQuery->get();

        $packagesQuery = LegacyHelper::whereActivePackage(
            DB::table('tbl_trvpart_contents')
                ->orderByDesc('fld_id')
                ->limit(8)
        );
        $packages = LegacyHelper::enrichPackages(
            $packagesQuery->get(['fld_id', 'fld_catid', 'fld_packageid', 'fld_pagename', 'fld_travelpartner', 'fld_shortdesc', 'fld_thumsnail', 'fld_days', 'fld_price'])
        );

        // Countries that actually have active hotels listed (homepage "Browse Hotels by Country").
        $hotelCountries = DB::table('tbl_country as co')
            ->join('tbl_hotel_info as h', 'h.fld_country', '=', 'co.fld_id')
            ->where('co.fld_status', '1')
            ->where('h.fld_status', 1)
            ->groupBy('co.fld_id', 'co.fld_country_name')
            ->orderByDesc(DB::raw('COUNT(h.fld_id)'))
            ->orderBy('co.fld_country_name')
            ->get(['co.fld_id', 'co.fld_country_name', DB::raw('COUNT(h.fld_id) as hotel_count')]);

        $hotelsList = DB::table('tbl_hotel_info')
            ->where('fld_status', 1)
            ->where('fld_seourl', '!=', '')
            ->orderByDesc('fld_homepage')
            ->orderBy('fld_hotelname')
            ->limit(60)
            ->get(['fld_id', 'fld_hotelname', 'fld_seourl', 'fld_starrating']);

        return response()->json([
            'featured_hotels' => $featuredHotels,
            'top_cities' => $topCities,
            'countries' => $countries,
            'hotel_countries' => $hotelCountries,
            'states' => $states,
            'deals' => $deals,
            'packages' => $packages,
            'hotels_list' => $hotelsList,
        ]);
    }

    public function hotel(Request $request, ?string $identifier = null)
    {
        $idOrSlug = $identifier ?: $request->input('hurl') ?: $request->input('hotel_id');

        $hotel = null;
        if ($idOrSlug) {
            $hotelQuery = DB::table('tbl_hotel_info')->where('fld_status', 1);
            $hotel = is_numeric($idOrSlug)
                ? $hotelQuery->where('fld_id', (int) $idOrSlug)->first()
                : $hotelQuery->where('fld_seourl', trim((string) $idOrSlug))->first();
        }

        if (!$hotel) {
            if ($idOrSlug) {
                return response()->json(['message' => 'Hotel not found'], 404);
            }
            $hotel = DB::table('tbl_hotel_info')
                ->where('fld_status', 1)
                ->where('fld_seourl', '!=', '')
                ->orderByDesc('fld_homepage')
                ->orderBy('fld_ranking')
                ->orderBy('fld_id')
                ->first();
        }

        if (!$hotel) {
            return response()->json(['message' => 'No active hotel found'], 404);
        }

        $cityIds = LegacyHelper::parseCommaIds($hotel->fld_city ?? '');
        $city = !empty($cityIds) ? DB::table('tbl_city')->where('fld_status', 1)->where('fld_id', $cityIds[0])->first() : null;
        $state = DB::table('tbl_state')->where('fld_status', '1')->where('fld_id', $hotel->fld_state)->first();
        $country = DB::table('tbl_country')->where('fld_status', '1')->where('fld_id', $hotel->fld_country)->first();

        $zone = $this->zoneContact((int) $hotel->fld_state, (string) $hotel->fld_hotelname);
        $hotel->city_name = $city->fld_city ?? '';
        $hotel->city_id = $city->fld_id ?? 0;
        $hotel->state_name = $state->fld_state_name ?? '';
        $hotel->country_name = $country->fld_country_name ?? '';
        $hotel->star_info = $this->starBreakdown($hotel->fld_starrating ?? '');
        $hotel->zone_phone = $zone['phone'];
        $hotel->zone_mobile = $zone['mobile'];
        $hotel->zone_email = $zone['email'];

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
            ->orderBy('hr.fld_id')
            ->select('hr.*', 'rt.fld_roomtype as room_type_name')
            ->get();

        foreach ($rooms as $room) {
            $roomAmenIds = [];
            if (Schema::hasTable('tbl_room_amenities')) {
                $ra = DB::table('tbl_room_amenities')
                    ->where('fld_hotelid', $hotel->fld_id)
                    ->where('fld_roomid', $room->fld_id)
                    ->first();
                if ($ra && !empty($ra->fld_amenities)) {
                    $roomAmenIds = LegacyHelper::parseCommaIds($ra->fld_amenities);
                }
            }
            $room->amenities = (!empty($roomAmenIds) && Schema::hasTable('tbl_amenities_rooms'))
                ? LegacyHelper::whereActive(DB::table('tbl_amenities_rooms')->whereIn('fld_id', $roomAmenIds), 'tbl_amenities_rooms')->get()
                : collect();
        }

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
            ->leftJoin('tbl_roomstype as rt', 'hr.fld_roomtype', '=', 'rt.fld_id')
            ->where('d.fld_hotelid', $hotel->fld_id)
            ->where(fn ($q) => $q->where('d.fld_roomtype', 0)->orWhereNull('hr.fld_id')->orWhere('hr.fld_status', 1))
            ->select('d.*', 'rt.fld_roomtype as room_name');
        LegacyHelper::whereActiveDeal($dealsQuery, 'd');
        $deals = $dealsQuery->get();

        $restaurants = LegacyHelper::whereActive(
            DB::table('tbl_restaurants')->where('fld_hotelid', $hotel->fld_id),
            'tbl_restaurants'
        )->get();
        foreach ($restaurants as $rest) {
            $rest->facilities_list = $this->parseFacilities($rest->fld_facilities ?? '');
        }

        $banquets = LegacyHelper::whereActive(
            DB::table('tbl_banquets')->where('fld_hotelid', $hotel->fld_id),
            'tbl_banquets'
        )->get();
        foreach ($banquets as $banq) {
            $banq->facilities_list = $this->parseFacilities($banq->fld_facilities ?? '');
            $vIds = LegacyHelper::parseCommaIds($banq->fld_venuetype ?? '');
            $fIds = LegacyHelper::parseCommaIds($banq->fld_functiontype ?? '');
            $banq->venue_types = !empty($vIds) ? DB::table('tbl_venue_type')->where('fld_status', 1)->whereIn('fld_id', $vIds)->pluck('fld_name')->all() : [];
            $banq->function_types = !empty($fIds) ? DB::table('tbl_function_type')->where('fld_status', 1)->whereIn('fld_id', $fIds)->pluck('fld_name')->all() : [];
        }

        $photos = LegacyHelper::whereActive(
            DB::table('tbl_photogallery')->where('fld_hotelid', $hotel->fld_id),
            'tbl_photogallery'
        )->orderBy('fld_sort_order')->get();
        $attractions = DB::table('tbl_attraction')->where('fld_hotelid', $hotel->fld_id)->where('fld_status', '1')->get();
        $cityAttraction = $city
            ? LegacyHelper::whereActive(DB::table('tbl_attrac_citywise')->where('fld_cityid', $city->fld_id), 'tbl_attrac_citywise')->first()
            : null;
        $packages = LegacyHelper::enrichPackages(
            LegacyHelper::whereActivePackage(
                DB::table('tbl_trvpart_contents')->orderByDesc('fld_id')->limit(6)
            )->get()
        );
        $reviews = DB::table('tbl_reviews')->where('fld_hotel_id', $hotel->fld_id)->where('fld_status', '1')->orderByDesc('fld_id')->get();
        $faqs = Schema::hasTable('tbl_hotel_faq')
            ? DB::table('tbl_hotel_faq')->where('fld_hotel_id', $hotel->fld_id)->where('fld_status', 1)
                ->orderBy('fld_order')->orderBy('fld_id')->get(['fld_id', 'fld_question', 'fld_answer', 'fld_order'])
            : collect();
        $mainInfo = DB::table('main_info_page')->where('fld_hotel_id', $hotel->fld_id)->first();

        $metaTags = Schema::hasTable('tbl_metatags')
            ? DB::table('tbl_metatags')->where('hotel_id', $hotel->fld_id)->get()->keyBy('page_name')
            : collect();
        $metaInfo = Schema::hasTable('tbl_meta_info')
            ? DB::table('tbl_meta_info')->where('fld_hotelid', $hotel->fld_id)->get()->keyBy('fld_type')
            : collect();

        $otherHotelsRaw = DB::table('tbl_hotel_info')
            ->where('fld_id', '!=', $hotel->fld_id)
            ->where('fld_status', 1)
            ->where('fld_seourl', '!=', '')
            ->inRandomOrder()
            ->limit(5)
            ->get(['fld_id', 'fld_hotelname', 'fld_seourl', 'fld_logo', 'fld_city', 'fld_starrating']);
        $otherHotels = $this->enrichHotels($otherHotelsRaw);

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
            'photos' => $photos,
            'attractions' => $attractions,
            'city_attraction' => $cityAttraction,
            'packages' => $packages,
            'reviews' => $reviews,
            'faqs' => $faqs,
            'main_info' => $mainInfo,
            'meta_tags' => $metaTags,
            'meta_info' => $metaInfo,
            'other_hotels' => $otherHotels,
        ]);
    }

    public function roomDetail(int $roomId)
    {
        $room = DB::table('tbl_mghotel_roomstype as hr')
            ->join('tbl_hotel_info as h', 'hr.fld_hotelid', '=', 'h.fld_id')
            ->leftJoin('tbl_roomstype as rt', 'hr.fld_roomtype', '=', 'rt.fld_id')
            ->where('hr.fld_id', $roomId)
            ->where('hr.fld_status', 1)
            ->where('h.fld_status', 1)
            ->select('hr.*', 'rt.fld_roomtype as room_type_name')
            ->first();

        if (!$room) {
            return response()->json(['message' => 'Room not found'], 404);
        }

        $roomAmenIds = [];
        if (Schema::hasTable('tbl_room_amenities')) {
            $ra = DB::table('tbl_room_amenities')
                ->where('fld_hotelid', $room->fld_hotelid)
                ->where('fld_roomid', $room->fld_id)
                ->first();
            if ($ra && !empty($ra->fld_amenities)) {
                $roomAmenIds = LegacyHelper::parseCommaIds($ra->fld_amenities);
            }
        }
        $roomAmenities = (!empty($roomAmenIds) && Schema::hasTable('tbl_amenities_rooms'))
            ? LegacyHelper::whereActive(DB::table('tbl_amenities_rooms')->whereIn('fld_id', $roomAmenIds), 'tbl_amenities_rooms')->get()
            : collect();

        $tariffsQuery = DB::table('tbl_tariffs as t')
            ->leftJoin('tbl_ratetype as rt', 't.fld_type', '=', 'rt.fld_id')
            ->where('t.fld_hotelid', $room->fld_hotelid)
            ->where('t.fld_roomtype', $room->fld_id)
            ->where('t.fld_showstatus', 1)
            ->select('t.*', 'rt.fld_catrate as rate_type_name')
            ->orderByDesc('t.fld_date_to')
            ->limit(25);
        LegacyHelper::whereActive($tariffsQuery, 'tbl_tariffs', 't');
        $tariffs = $tariffsQuery->get();

        return response()->json([
            'room' => $room,
            'room_amenities' => $roomAmenities,
            'tariffs' => $tariffs,
        ]);
    }

    public function country(Request $request, ?string $name = null)
    {
        $raw = $name ?: $request->input('country') ?: 'India';
        $clean = str_replace('-', ' ', trim((string) $raw));

        $country = DB::table('tbl_country')
            ->where('fld_status', '1')
            ->where('fld_country_name', 'like', "%{$clean}%")
            ->first()
            ?? DB::table('tbl_country')->where('fld_status', '1')->orderBy('fld_id')->first();

        if (!$country) {
            return response()->json(['message' => 'Country not found'], 404);
        }

        $states = DB::table('tbl_state')
            ->where('fld_status', '1')
            ->where('fld_country_id', $country->fld_id)
            ->orderBy('fld_state_name')
            ->get();

        foreach ($states as $s) {
            $s->hotel_count = DB::table('tbl_hotel_info')->where('fld_status', 1)->where('fld_state', $s->fld_id)->count();
        }

        $topCities = DB::table('tbl_city as c')
            ->join('tbl_state as s', 'c.fld_state_id', '=', 's.fld_id')
            ->where('s.fld_country_id', $country->fld_id)
            ->where('c.fld_status', 1)
            ->where('c.fld_ismenu', 1)
            ->orderBy('c.fld_sorting_order')
            ->select('c.fld_id', 'c.fld_city', 'c.fld_home_image', 's.fld_state_name')
            ->limit(12)
            ->get();

        foreach ($topCities as $c) {
            $c->hotel_count = DB::table('tbl_hotel_info')->where('fld_status', 1)->whereRaw('FIND_IN_SET(?, fld_city)', [$c->fld_id])->count();
        }

        $pages = Schema::hasTable('tbl_country_pages')
            ? DB::table('tbl_country_pages')->where('fld_country_id', $country->fld_id)->where('fld_status', '1')->get()
            : collect();

        $allCountries = DB::table('tbl_country')->where('fld_status', '1')->orderBy('fld_country_name')->get();

        // "Switch Country" dropdown: only countries with active hotels listed (plus the current one).
        $countryHotelCounts = DB::table('tbl_hotel_info')
            ->where('fld_status', 1)
            ->groupBy('fld_country')
            ->get(['fld_country', DB::raw('COUNT(*) as hotel_count')])
            ->mapWithKeys(fn ($r) => [(int) $r->fld_country => (int) $r->hotel_count]);
        $hotelCountries = $allCountries
            ->map(function ($c) use ($countryHotelCounts) {
                $c->hotel_count = $countryHotelCounts[(int) $c->fld_id] ?? 0;

                return $c;
            })
            ->filter(fn ($c) => $c->hotel_count > 0 || (int) $c->fld_id === (int) $country->fld_id)
            ->values();

        return response()->json([
            'country' => $country,
            'states' => $states,
            'top_cities' => $topCities,
            'pages' => $pages,
            'all_countries' => $allCountries,
            'hotel_countries' => $hotelCountries,
        ]);
    }

    public function state(Request $request, ?string $name = null)
    {
        $raw = $name ?: $request->input('state') ?: '';
        $clean = str_replace('-', ' ', trim((string) $raw));

        $state = $clean !== ''
            ? DB::table('tbl_state')->where('fld_status', '1')->where('fld_state_name', 'like', "%{$clean}%")->first()
            : DB::table('tbl_state')->where('fld_status', '1')->orderBy('fld_state_name')->first();

        if (!$state) {
            return response()->json(['message' => 'State not found'], 404);
        }

        $country = DB::table('tbl_country')->where('fld_status', '1')->where('fld_id', $state->fld_country_id)->first();
        $cities = DB::table('tbl_city')
            ->where('fld_status', 1)
            ->where('fld_state_id', $state->fld_id)
            ->orderBy('fld_city')
            ->get();

        foreach ($cities as $c) {
            $c->hotel_count = DB::table('tbl_hotel_info')->where('fld_status', 1)->whereRaw('FIND_IN_SET(?, fld_city)', [$c->fld_id])->count();
        }

        $hotels = $this->enrichHotels(
            DB::table('tbl_hotel_info')
                ->where('fld_status', 1)
                ->where('fld_state', $state->fld_id)
                ->orderBy('fld_ranking')
                ->limit(24)
                ->get()
        );

        $pages = Schema::hasTable('tbl_state_pages')
            ? DB::table('tbl_state_pages')->where('fld_state_id', $state->fld_id)->where('fld_status', '1')->get()
            : collect();

        return response()->json([
            'state' => $state,
            'country' => $country,
            'cities' => $cities,
            'hotels' => $hotels,
            'pages' => $pages,
        ]);
    }

    /** Hotel cards shown on a city page; the rest are listed by name (see cityHotelLinks). */
    private const CITY_CARD_LIMIT = 20;

    /** Hotels shown per star group ("Top 5 Star Hotels in ..."). */
    private const CITY_STAR_LIMIT = 8;

    public function city(Request $request, ?string $name = null)
    {
        $city = $this->resolveCity($request, $name);
        if (!$city) {
            return response()->json(['message' => 'City not found'], 404);
        }

        $state = DB::table('tbl_state')->where('fld_status', '1')->where('fld_id', $city->fld_state_id)->first();
        $country = $state ? DB::table('tbl_country')->where('fld_status', '1')->where('fld_id', $state->fld_country_id)->first() : null;

        // light list of every hotel of the city (no big text columns): used for counts, star groups and the first cards
        $allHotels = $this->cityHotelsQuery((int) $city->fld_id)
            ->get(['fld_id', 'fld_hotelname', 'fld_seourl', 'fld_starrating', 'fld_location', 'fld_city', 'fld_logo', 'slider_image']);

        $locations = LegacyHelper::whereActive(
            DB::table('tbl_location')->where('fld_cityid', $city->fld_id),
            'tbl_location'
        )->orderBy('fld_name')->get();
        $locCounts = [];
        foreach ($allHotels as $h) {
            foreach (array_unique(LegacyHelper::parseCommaIds($h->fld_location ?? '')) as $lid) {
                $locCounts[$lid] = ($locCounts[$lid] ?? 0) + 1;
            }
        }
        foreach ($locations as $loc) {
            $loc->hotel_count = $locCounts[$loc->fld_id] ?? 0;
        }
        $locMap = $locations->pluck('fld_name', 'fld_id')->all();

        $byStar = ['5_star' => [], '4_star' => [], '3_star' => [], '2_star' => [], 'budget' => []];
        foreach ($allHotels as $h) {
            $group = $this->starGroup((string) ($h->fld_starrating ?? ''));
            if (count($byStar[$group]) < self::CITY_STAR_LIMIT) {
                $byStar[$group][] = $h;
            }
        }
        $cards = $allHotels->take(self::CITY_CARD_LIMIT)->all();

        // enrich (price, description, stars) only the hotels actually shown as cards
        $shown = collect($cards)->merge(array_merge(...array_values($byStar)))->keyBy('fld_id');
        $enriched = collect($this->enrichHotels($shown->values()))->keyBy('fld_id');
        $card = function ($h) use ($enriched, $locMap) {
            $e = $enriched[$h->fld_id] ?? $h;
            $lIds = LegacyHelper::parseCommaIds($e->fld_location ?? '');

            return [
                'fld_id' => (int) $e->fld_id,
                'fld_hotelname' => $e->fld_hotelname,
                'fld_seourl' => $e->fld_seourl,
                'fld_logo' => $e->fld_logo,
                'slider_image' => $e->slider_image,
                'fld_starrating' => $e->fld_starrating,
                'star_info' => $e->star_info ?? null,
                'starting_price' => $e->starting_price ?? null,
                'city_name' => $e->city_name ?? null,
                'location_name' => $locMap[$lIds[0] ?? 0] ?? '',
                'short_description' => mb_substr(trim(preg_replace('/\s+/u', ' ', html_entity_decode((string) ($e->short_description ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''), 0, 400),
            ];
        };

        $attractions = LegacyHelper::whereActive(
            DB::table('tbl_attrac_citywise')->where('fld_cityid', $city->fld_id),
            'tbl_attrac_citywise'
        )->get();
        $cityPages = Schema::hasTable('tbl_pages')
            ? DB::table('tbl_pages')->where('fld_city_id', $city->fld_id)->where('fld_status', '1')->get()
            : collect();

        $cityCounts = $this->cityHotelCounts();

        return $this->json([
            'city' => $city,
            'state' => $state,
            'country' => $country,
            'locations' => $locations,
            'total_hotels' => $allHotels->count(),
            'hotels' => array_map($card, $cards),
            'hotels_by_star' => array_map(fn ($group) => array_map($card, $group), $byStar),
            // the other hotels are listed by name, loaded separately: GET /gds/geo/city/{name}/hotels?offset=20
            'more_hotels' => max(0, $allHotels->count() - self::CITY_CARD_LIMIT),
            'attractions' => $attractions,
            'city_pages' => $cityPages,
            // city switcher: popular (menu) cities + other cities of this state, only cities that have hotels
            'popular_cities' => DB::table('tbl_city')->where('fld_status', 1)->where('fld_ismenu', 1)
                ->whereIn('fld_id', array_keys($cityCounts))
                ->orderBy('fld_sorting_order')->orderBy('fld_city')->get(['fld_id', 'fld_city'])
                ->map(fn ($c) => ['fld_id' => (int) $c->fld_id, 'fld_city' => trim($c->fld_city)])->values(),
            'state_cities' => $state ? $this->stateCitiesWithHotels((int) $state->fld_id, $cityCounts) : [],
            // city page "Switch City" dropdown: every city of this country (all cities if unknown) that has hotels
            'all_cities' => $this->citiesWithHotels(
                DB::table('tbl_city as c')
                    ->join('tbl_state as s', 'c.fld_state_id', '=', 's.fld_id')
                    ->when($country, fn ($q) => $q->where('s.fld_country_id', $country->fld_id))
                    ->select('c.fld_id', 'c.fld_city'),
                $cityCounts
            ),
        ]);
    }

    /**
     * Hotels of a city listed by name only (the "Quick Online Hotels Booking Links" block).
     * GET /gds/geo/city/{name}/hotels?offset=20
     */
    public function cityHotelLinks(Request $request, string $name)
    {
        $city = $this->resolveCity($request, $name);
        if (!$city) {
            return response()->json(['message' => 'City not found'], 404);
        }
        $offset = max(0, (int) $request->input('offset', 0));

        $hotels = $this->cityHotelsQuery((int) $city->fld_id)
            ->offset($offset)->limit(20000)
            ->get(['fld_id', 'fld_hotelname', 'fld_seourl'])
            ->map(fn ($h) => ['fld_id' => (int) $h->fld_id, 'fld_hotelname' => trim((string) $h->fld_hotelname), 'fld_seourl' => $h->fld_seourl]);

        return $this->json(['city' => trim($city->fld_city), 'offset' => $offset, 'hotels' => $hotels]);
    }

    /** Active hotels of a city in display order. */
    private function cityHotelsQuery(int $cityId)
    {
        return DB::table('tbl_hotel_info')
            ->where('fld_status', 1)
            ->whereRaw('FIND_IN_SET(?, fld_city)', [$cityId])
            ->orderBy('fld_ranking')
            ->orderBy('fld_hotelname');
    }

    /**
     * City from ?id=, a name / slug ("new-delhi"), or the first menu city (Goa) by default.
     * Some cities exist twice (e.g. "Kolhapur" and "Kolhapur "): the one with the most hotels wins.
     */
    private function resolveCity(Request $request, ?string $name)
    {
        $raw = $name ?: $request->input('city') ?: $request->input('name') ?: '';
        $cityId = (int) $request->input('id', 0);
        $clean = trim(str_replace('-', ' ', trim((string) $raw)));

        if ($cityId > 0) {
            return DB::table('tbl_city')->where('fld_status', 1)->where('fld_id', $cityId)->first();
        }
        if ($clean === '') {
            return DB::table('tbl_city')->where('fld_status', 1)->where('fld_ismenu', 1)->orderBy('fld_sorting_order')->first();
        }

        $matches = DB::table('tbl_city')->where('fld_status', 1)->whereRaw('TRIM(fld_city) LIKE ?', [$clean])->get();
        if ($matches->isEmpty()) {
            $matches = DB::table('tbl_city')->where('fld_status', 1)->where('fld_city', 'like', "%{$clean}%")->limit(1)->get();
        }
        if ($matches->count() > 1) {
            $counts = $this->cityHotelCounts();
            $matches = $matches->sortByDesc(fn ($c) => [(int) $c->fld_ismenu, $counts[$c->fld_id] ?? 0])->values();
        }

        return $matches->first();
    }

    /** city id => number of active hotels (hotels can list several cities). Cached for 10 minutes. */
    private function cityHotelCounts(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('gds.city_hotel_counts', 600, function () {
            $counts = [];
            foreach (DB::table('tbl_hotel_info')->where('fld_status', 1)->pluck('fld_city') as $csv) {
                foreach (array_unique(LegacyHelper::parseCommaIds((string) $csv)) as $id) {
                    $counts[$id] = ($counts[$id] ?? 0) + 1;
                }
            }

            return $counts;
        });
    }

    private function starGroup(string $rating): string
    {
        return match (true) {
            in_array($rating, ['8', '9', '5', '5D'], true) => '5_star',
            in_array($rating, ['6', '7', '4', '4D'], true) => '4_star',
            in_array($rating, ['3', '3D'], true) => '3_star',
            $rating === '2' => '2_star',
            default => 'budget',
        };
    }

    /** JSON that survives legacy rows with broken UTF-8 (they used to turn the whole response into a 500). */
    private function json(array $data, int $status = 200)
    {
        return response()->json($data, $status, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * Active cities of a state that have at least one active hotel, with their hotel count.
     * Duplicate names ("Kolhapur" / "Kolhapur ") are listed once: the one with the most hotels.
     */
    private function stateCitiesWithHotels(int $stateId, array $counts): array
    {
        return $this->citiesWithHotels(
            DB::table('tbl_city as c')->where('c.fld_state_id', $stateId)->select('c.fld_id', 'c.fld_city'),
            $counts
        );
    }

    /**
     * Active cities from the given tbl_city query (aliased "c") that have at least one active hotel, with their
     * hotel count, sorted by name. Duplicate names are listed once: the one with the most hotels.
     */
    private function citiesWithHotels(\Illuminate\Database\Query\Builder $query, array $counts): array
    {
        if (!$counts) {
            return [];
        }
        $byName = [];
        $rows = $query->where('c.fld_status', 1)
            ->whereIn('c.fld_id', array_keys($counts))
            ->get();
        foreach ($rows as $c) {
            $label = trim((string) $c->fld_city);
            $key = mb_strtolower($label);
            $n = $counts[$c->fld_id] ?? 0;
            if ($label === '' || (isset($byName[$key]) && $byName[$key]['hotel_count'] >= $n)) {
                continue;
            }
            $byName[$key] = ['fld_id' => (int) $c->fld_id, 'fld_city' => $label, 'hotel_count' => $n];
        }
        uasort($byName, fn ($a, $b) => strcasecmp($a['fld_city'], $b['fld_city']));

        return array_values($byName);
    }

    public function location(Request $request)
    {
        $cityRaw = str_replace('-', ' ', trim((string) $request->input('city', '')));
        $locRaw = str_replace('-', ' ', trim((string) $request->input('location', '')));

        $city = $cityRaw !== ''
            ? (DB::table('tbl_city')->where('fld_status', 1)->where('fld_city', 'like', $cityRaw)->first()
                ?? DB::table('tbl_city')->where('fld_status', 1)->where('fld_city', 'like', "%{$cityRaw}%")->first())
            : DB::table('tbl_city')->where('fld_status', 1)->first();

        if (!$city) {
            return response()->json(['message' => 'City not found'], 404);
        }

        $state = DB::table('tbl_state')->where('fld_status', '1')->where('fld_id', $city->fld_state_id)->first();
        $country = $state ? DB::table('tbl_country')->where('fld_status', '1')->where('fld_id', $state->fld_country_id)->first() : null;

        $query = DB::table('tbl_hotel_info')
            ->where('fld_status', 1)
            ->whereRaw('FIND_IN_SET(?, fld_city)', [$city->fld_id]);

        $locationRow = null;
        if (strtolower($locRaw) === 'others' || $locRaw === '') {
            if (strtolower($locRaw) === 'others') {
                $query->where(fn ($q) => $q->where('fld_location', '')->orWhereNull('fld_location'));
            }
        } else {
            $locationQuery = DB::table('tbl_location')
                ->where('fld_cityid', $city->fld_id)
                ->where('fld_name', 'like', "%{$locRaw}%");
            LegacyHelper::whereActive($locationQuery, 'tbl_location');
            $locationRow = $locationQuery->first();
            if ($locationRow) {
                $query->whereRaw('FIND_IN_SET(?, fld_location)', [$locationRow->fld_id]);
            }
        }

        $hotels = $this->enrichHotels($query->orderBy('fld_ranking')->get());
        $locations = LegacyHelper::whereActive(
            DB::table('tbl_location')->where('fld_cityid', $city->fld_id),
            'tbl_location'
        )->orderBy('fld_name')->get();

        return response()->json([
            'city' => $city,
            'state' => $state,
            'country' => $country,
            'location' => $locationRow,
            'location_name' => $locationRow->fld_name ?? ($locRaw ?: 'All Locations'),
            'hotels' => $hotels,
            'locations' => $locations,
        ]);
    }

    public function submitQuery(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:200',
            'email' => 'required|email|max:200',
            'mobile' => 'nullable|string|max:50',
            'message' => 'required|string|max:4000',
        ]);

        $hotelName = trim((string) $request->input('hotel_name', ''));
        $checkIn = trim((string) $request->input('check_in', ''));
        $checkOut = trim((string) $request->input('check_out', ''));
        $adults = (int) $request->input('adults', 2);
        $kids = (int) $request->input('kids', 0);

        $summaryParts = [];
        if ($hotelName !== '') {
            $summaryParts[] = "Hotel: {$hotelName}";
        }
        if ($checkIn !== '' || $checkOut !== '') {
            $summaryParts[] = "Dates: {$checkIn} to {$checkOut}";
        }
        $summaryParts[] = "Guests: {$adults} Adults, {$kids} Kids";
        $summaryParts[] = trim((string) $request->input('message'));

        $id = DB::table('tbl_feedback')->insertGetId([
            'fld_name' => trim((string) $request->input('name')),
            'fld_email' => trim((string) $request->input('email')),
            'fld_phone' => trim((string) $request->input('mobile', '')),
            'fld_state' => (string) $request->input('state', ''),
            'fld_city' => (string) $request->input('city', ''),
            'fld_country' => (int) $request->input('country', 1),
            'fld_zipcode' => (string) $request->input('zipcode', ''),
            'fld_feedback' => implode(' | ', $summaryParts),
            'fld_status' => 1,
            'fld_feedbackdate' => now()->format('Y-m-d'),
        ] + LegacyHelper::feedbackSourceUrl($request));

        return response()->json([
            'id' => $id,
            'message' => 'Thank you! Your enquiry has been submitted. Our reservation team will reach out shortly.',
        ]);
    }

    /**
     * Footer pages and GDS service pages managed from admin "Manage Footer" (tbl_gds_pages).
     *
     * GET /gds/pages                      all published pages (optional ?section=footer|gds, ?menu=1)
     * GET /gds/pages/{id or seo-url}      one published page
     */
    public function gdsPage(Request $request, ?string $pageId = null)
    {
        if (!Schema::hasTable('tbl_gds_pages')) {
            return response()->json(['message' => 'tbl_gds_pages table not found'], 404);
        }

        $col = fn (array $candidates) => LegacyHelper::firstColumn('tbl_gds_pages', $candidates);
        $idCol = $col(['fld_id', 'id', 'page_id']);
        $titleCol = $col(['fld_title', 'fld_page_title', 'fld_page_name', 'fld_name', 'title', 'page_title', 'name']);
        $headingCol = $col(['fld_heading', 'fld_page_heading', 'heading']);
        $subtitleCol = $col(['fld_subtitle', 'fld_sub_title']);
        $labelCol = $col(['fld_menu_label']);
        $contentCol = $col(['fld_description', 'fld_content', 'fld_contents', 'fld_page_content', 'fld_details', 'description', 'content']);
        $imageCol = $col(['fld_image']);
        $metaTitleCol = $col(['fld_metatitle', 'fld_meta_title', 'meta_title']);
        $metaDescCol = $col(['fld_metadesc', 'fld_meta_description', 'meta_description']);
        $metaKeyCol = $col(['fld_metakeyword', 'fld_meta_keywords', 'meta_keywords']);
        $publishCol = $col(['fld_webpublish', 'webpublish']);
        $slugCol = $col(['fld_seo_url', 'fld_seourl', 'fld_slug', 'slug', 'seo_url']);
        $sectionCol = $col(['fld_section']);
        $menuCol = $col(['fld_show_in_menu']);
        $sortCol = $col(['fld_sort_order']);

        $get = fn ($row, ?string $c) => $c ? ($row->{$c} ?? null) : null;
        // plain-text columns may hold HTML entities (the table is latin1)
        $text = fn ($v) => trim(html_entity_decode(LegacyHelper::unescapeLegacyHtml((string) ($v ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $formatRow = function ($row) use ($get, $text, $idCol, $titleCol, $headingCol, $subtitleCol, $labelCol, $contentCol, $imageCol,
            $metaTitleCol, $metaDescCol, $metaKeyCol, $slugCol, $sectionCol, $menuCol, $sortCol) {
            $title = $text($get($row, $titleCol));

            return [
                'id' => $get($row, $idCol),
                'title' => $title,
                'heading' => $text($get($row, $headingCol)) ?: $title,
                'subtitle' => $text($get($row, $subtitleCol)) ?: null,
                'menu_label' => $text($get($row, $labelCol)) ?: $title,
                'slug' => $get($row, $slugCol) ?: null,
                'section' => $get($row, $sectionCol) ?: 'footer',
                'show_in_menu' => $menuCol ? (string) $get($row, $menuCol) === '1' : true,
                'sort_order' => (int) $get($row, $sortCol),
                'image' => $get($row, $imageCol) ?: null,
                'content' => LegacyHelper::unescapeLegacyHtml((string) $get($row, $contentCol)),
                'meta_title' => $text($get($row, $metaTitleCol)) ?: null,
                'meta_description' => $text($get($row, $metaDescCol)) ?: null,
                'meta_keywords' => $text($get($row, $metaKeyCol)) ?: null,
            ];
        };

        // fld_status is legacy and unmanaged (most rows hold '0'); publishing is controlled by fld_webpublish.
        $query = DB::table('tbl_gds_pages');
        if ($publishCol) {
            $query->where($publishCol, '1');
        }

        $target = trim((string) ($pageId ?: $request->input('page_id', '')));
        if ($target !== '') {
            if (ctype_digit($target) && $idCol) {
                $query->where($idCol, (int) $target);
            } elseif ($slugCol) {
                $query->whereRaw('LOWER(`'.$slugCol.'`) = ?', [mb_strtolower($target)]);
            } else {
                return response()->json(['message' => 'Page not found'], 404);
            }

            $row = $query->first();
            if (!$row) {
                return response()->json(['message' => 'Page not found'], 404);
            }

            return response()->json(['page' => $formatRow($row)]);
        }

        if ($sectionCol && in_array($request->input('section'), ['footer', 'gds'], true)) {
            $query->where($sectionCol, $request->input('section'));
        }
        if ($menuCol && $request->boolean('menu')) {
            $query->where($menuCol, '1');
        }
        if ($sortCol) {
            $query->orderBy($sortCol);
        }
        if ($idCol) {
            $query->orderBy($idCol);
        }

        $pages = $query->get()->map($formatRow);
        // listings are for menus: leave the (large) HTML out unless asked for
        if (!$request->boolean('with_content')) {
            $pages = $pages->map(fn ($p) => array_diff_key($p, ['content' => true]));
        }

        return response()->json(['pages' => $pages->values()]);
    }
}
