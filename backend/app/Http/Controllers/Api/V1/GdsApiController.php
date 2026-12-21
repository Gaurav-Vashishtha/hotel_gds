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

        return response()->json([
            'country' => $country,
            'states' => $states,
            'top_cities' => $topCities,
            'pages' => $pages,
            'all_countries' => $allCountries,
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

    public function city(Request $request, ?string $name = null)
    {
        $raw = $name ?: $request->input('city') ?: $request->input('name') ?: '';
        $cityId = (int) $request->input('id', 0);
        $clean = str_replace('-', ' ', trim((string) $raw));

        $city = null;
        if ($cityId > 0) {
            $city = DB::table('tbl_city')->where('fld_status', 1)->where('fld_id', $cityId)->first();
        } elseif ($clean !== '') {
            $city = DB::table('tbl_city')->where('fld_status', 1)->where('fld_city', 'like', $clean)->first()
                ?? DB::table('tbl_city')->where('fld_status', 1)->where('fld_city', 'like', "%{$clean}%")->first();
        } else {
            $city = DB::table('tbl_city')->where('fld_status', 1)->where('fld_ismenu', 1)->orderBy('fld_sorting_order')->first();
        }

        if (!$city) {
            return response()->json(['message' => 'City not found'], 404);
        }

        $state = DB::table('tbl_state')->where('fld_status', '1')->where('fld_id', $city->fld_state_id)->first();
        $country = $state ? DB::table('tbl_country')->where('fld_status', '1')->where('fld_id', $state->fld_country_id)->first() : null;

        $locations = LegacyHelper::whereActive(
            DB::table('tbl_location')->where('fld_cityid', $city->fld_id),
            'tbl_location'
        )->orderBy('fld_name')->get();
        foreach ($locations as $loc) {
            $loc->hotel_count = DB::table('tbl_hotel_info')
                ->where('fld_status', 1)
                ->whereRaw('FIND_IN_SET(?, fld_location)', [$loc->fld_id])
                ->count();
        }

        $locMap = $locations->pluck('fld_name', 'fld_id')->all();

        $allHotels = DB::table('tbl_hotel_info')
            ->where('fld_status', 1)
            ->whereRaw('FIND_IN_SET(?, fld_city)', [$city->fld_id])
            ->orderBy('fld_ranking')
            ->orderBy('fld_hotelname')
            ->get();

        $enriched = $this->enrichHotels($allHotels);
        foreach ($enriched as $h) {
            $lIds = LegacyHelper::parseCommaIds($h->fld_location ?? '');
            $h->location_name = $locMap[$lIds[0] ?? 0] ?? '';
        }

        $byStar = [
            '5_star' => [],
            '4_star' => [],
            '3_star' => [],
            '2_star' => [],
            'budget' => [],
        ];
        foreach ($enriched as $h) {
            $sr = (string) ($h->fld_starrating ?? '');
            if (in_array($sr, ['8', '9', '5', '5D'], true)) {
                $byStar['5_star'][] = $h;
            } elseif (in_array($sr, ['6', '7', '4', '4D'], true)) {
                $byStar['4_star'][] = $h;
            } elseif (in_array($sr, ['4', '5', '3', '3D'], true)) {
                $byStar['3_star'][] = $h;
            } elseif (in_array($sr, ['2', '3'], true)) {
                $byStar['2_star'][] = $h;
            } else {
                $byStar['budget'][] = $h;
            }
        }

        $attractions = LegacyHelper::whereActive(
            DB::table('tbl_attrac_citywise')->where('fld_cityid', $city->fld_id),
            'tbl_attrac_citywise'
        )->get();
        $cityPages = Schema::hasTable('tbl_pages')
            ? DB::table('tbl_pages')->where('fld_city_id', $city->fld_id)->where('fld_status', '1')->get()
            : collect();

        return response()->json([
            'city' => $city,
            'state' => $state,
            'country' => $country,
            'locations' => $locations,
            'hotels' => $enriched,
            'hotels_by_star' => $byStar,
            'attractions' => $attractions,
            'city_pages' => $cityPages,
        ]);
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
        ]);

        return response()->json([
            'id' => $id,
            'message' => 'Thank you! Your enquiry has been submitted. Our reservation team will reach out shortly.',
        ]);
    }

    /**
     * Fetch active footer / informational pages from tbl_gds_pages.
     */
    public function gdsPage(Request $request, ?string $pageId = null)
    {
        if (!Schema::hasTable('tbl_gds_pages')) {
            return response()->json(['message' => 'tbl_gds_pages table not found'], 404);
        }

        $idCol = LegacyHelper::firstColumn('tbl_gds_pages', ['fld_id', 'id', 'page_id']);
        $titleCol = LegacyHelper::firstColumn('tbl_gds_pages', [
            'fld_title', 'fld_page_title', 'fld_page_name', 'fld_name', 'fld_heading',
            'title', 'page_title', 'page_name', 'name',
        ]);
        $headingCol = LegacyHelper::firstColumn('tbl_gds_pages', [
            'fld_heading', 'fld_page_heading', 'fld_title', 'fld_page_title', 'fld_page_name',
            'heading', 'title',
        ]);
        $contentCol = LegacyHelper::firstColumn('tbl_gds_pages', [
            'fld_description', 'fld_content', 'fld_contents', 'fld_page_content', 'fld_details',
            'description', 'content', 'contents', 'page_content', 'details',
        ]);
        $metaTitleCol = LegacyHelper::firstColumn('tbl_gds_pages', ['fld_metatitle', 'fld_meta_title', 'meta_title']);
        $metaDescCol = LegacyHelper::firstColumn('tbl_gds_pages', ['fld_metadesc', 'fld_meta_description', 'meta_description']);
        $metaKeyCol = LegacyHelper::firstColumn('tbl_gds_pages', ['fld_metakeyword', 'fld_meta_keywords', 'meta_keywords']);
        $publishCol = LegacyHelper::firstColumn('tbl_gds_pages', ['fld_webpublish', 'webpublish']);
        $slugCol = LegacyHelper::firstColumn('tbl_gds_pages', ['fld_seo_url', 'fld_seourl', 'fld_slug', 'slug', 'seo_url']);

        $formatRow = function ($row) use ($idCol, $titleCol, $headingCol, $contentCol, $metaTitleCol, $metaDescCol, $metaKeyCol) {
            $title = LegacyHelper::unescapeLegacyHtml((string) ($titleCol ? ($row->{$titleCol} ?? '') : ''));
            $heading = LegacyHelper::unescapeLegacyHtml((string) ($headingCol ? ($row->{$headingCol} ?? '') : '')) ?: $title;
            $content = LegacyHelper::unescapeLegacyHtml((string) ($contentCol ? ($row->{$contentCol} ?? '') : ''));

            return [
                'id' => $idCol ? ($row->{$idCol} ?? null) : null,
                'title' => $title,
                'heading' => $heading,
                'content' => $content,
                'meta_title' => $metaTitleCol ? ($row->{$metaTitleCol} ?? null) : null,
                'meta_description' => $metaDescCol ? ($row->{$metaDescCol} ?? null) : null,
                'meta_keywords' => $metaKeyCol ? ($row->{$metaKeyCol} ?? null) : null,
            ];
        };

        // tbl_gds_pages has no status management (legacy rows keep fld_status = '0'), and the
        // live HotelsGDS site (page_content.php) shows every row, so fld_status is not filtered here.
        $query = DB::table('tbl_gds_pages');
        if ($publishCol) {
            $query->where($publishCol, '1');
        }

        $target = trim((string) ($pageId ?: $request->input('page_id', '')));
        if ($target !== '') {
            if (ctype_digit($target) && $idCol) {
                $query->where($idCol, (int) $target);
            } elseif ($slugCol) {
                $query->where($slugCol, $target);
            } elseif ($idCol) {
                $query->where($idCol, $target);
            }

            $row = $query->first();
            if (!$row) {
                return response()->json(['message' => 'Page not found'], 404);
            }

            return response()->json(['page' => $formatRow($row)]);
        }

        if ($idCol) {
            $query->orderBy($idCol);
        }

        return response()->json([
            'pages' => $query->get()->map($formatRow)->values(),
        ]);
    }
}
