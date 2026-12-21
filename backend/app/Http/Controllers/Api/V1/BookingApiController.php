<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\LegacyHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingApiController extends Controller
{
    public function getCart(Request $request)
    {
        $sessionId = $request->header('X-Cart-Session') ?: $request->input('session_id', 'default');
        $items = DB::table('tbl_cart as c')
            ->leftJoin('tbl_hotel_info as h', 'c.HotelId', '=', 'h.fld_id')
            ->where('c.session_id', $sessionId)
            ->select('c.*', 'h.fld_hotelname')
            ->get();

        return response()->json(['session_id' => $sessionId, 'items' => $items]);
    }

    public function addToCart(Request $request)
    {
        $request->validate([
            'session_id' => 'required|string',
            'hotel_id' => 'required|integer',
            'room_id' => 'required|integer',
            'checkin' => 'required|date',
            'checkout' => 'required|date|after:checkin',
            'qty' => 'nullable|integer|min:1',
            'adults' => 'nullable|integer|min:1',
            'children' => 'nullable|integer|min:0',
        ]);

        $hotelId = (int) $request->input('hotel_id');
        $roomId = (int) $request->input('room_id');
        $tariffId = (int) $request->input('tariff_id', 0);
        $dealId = (int) $request->input('deal_id', 0);
        $nights = max(1, Carbon::parse($request->input('checkin'))->diffInDays(Carbon::parse($request->input('checkout'))));
        $qty = (int) $request->input('qty', 1);

        $baseRate = (float) $request->input('base_rate', 0);
        $itemName = (string) $request->input('item_name', 'Room');
        $rateType = (int) $request->input('rate_type', 1);

        if ($tariffId > 0) {
            $tQuery = DB::table('tbl_tariffs')->where('fld_id', $tariffId)->where('fld_showstatus', 1);
            LegacyHelper::whereActive($tQuery, 'tbl_tariffs');
            $t = $tQuery->first();
            if ($t) {
                $baseRate = (float) $t->fld_price_sing;
                $rateType = (int) $t->fld_type;
            }
        } elseif ($dealId > 0) {
            $dQuery = DB::table('tbl_deals')->where('fld_id', $dealId);
            LegacyHelper::whereActiveDeal($dQuery, '');
            $d = $dQuery->first();
            if ($d) {
                $baseRate = (float) $d->fld_price_deal;
                $itemName = $d->fld_deal_name;
            }
        }

        $id = DB::table('tbl_cart')->insertGetId([
            'session_id' => $request->input('session_id'),
            'HotelId' => $hotelId,
            'RoomId' => $roomId,
            'RateType' => $rateType,
            'Price_Breakup' => '',
            'ItemId' => $dealId > 0 ? $dealId : $tariffId,
            'ItemType' => $dealId > 0 ? 2 : 1,
            'ItemName' => $itemName,
            'BaseRate' => $baseRate,
            'Tax' => (float) $request->input('tax', 0),
            'ExtraAdult' => (float) $request->input('extra_adult', 0),
            'ExtraChild' => (float) $request->input('extra_child', 0),
            'Qty' => $qty,
            'Nights' => $nights,
            'Adults' => (int) $request->input('adults', 1),
            'Children' => (int) $request->input('children', 0),
            'CheckInDate' => $request->input('checkin'),
            'CheckOutDate' => $request->input('checkout'),
            'RateFactor' => 1,
            'Status' => 1,
        ]);

        return response()->json(['id' => $id, 'message' => 'Added to cart.']);
    }

    public function removeFromCart(Request $request, int $id)
    {
        $sessionId = $request->header('X-Cart-Session') ?: $request->input('session_id', 'default');
        DB::table('tbl_cart')->where('id', $id)->where('session_id', $sessionId)->delete();
        return response()->json(['message' => 'Removed from cart.']);
    }

    public function createBooking(Request $request)
    {
        $request->validate([
            'guest_name' => 'required|string|max:200',
            'guest_email' => 'required|email|max:200',
            'guest_mobile' => 'required|string|max:50',
            'arrival_date' => 'required|date',
            'departure_date' => 'required|date|after:arrival_date',
            'hotel_id' => 'required|integer',
            'room_id' => 'required|integer',
        ]);

        $nights = max(1, Carbon::parse($request->input('arrival_date'))->diffInDays(Carbon::parse($request->input('departure_date'))));
        $noRooms = max(1, (int) $request->input('no_rooms', 1));
        $price = (float) $request->input('price', 0);
        $tax = (float) $request->input('tax', 0);
        $totalAmount = ($price + $tax) * $noRooms * $nights;

        $bookingId = DB::table('tbl_booking')->insertGetId([
            'fld_bookingno' => 'TEMP',
            'fld_agentid' => (int) $request->input('agent_id', 0),
            'fld_version' => 1,
            'fld_type' => 0,
            'fld_booking_date' => now()->format('Y-m-d'),
            'fld_status' => 0,
            'fld_curr_id' => (int) $request->input('curr_id', 1),
        ]);

        $bookingNo = 'MHT'.now()->format('Ymd').'/'.$bookingId;
        DB::table('tbl_booking')->where('fld_id', $bookingId)->update(['fld_bookingno' => $bookingNo]);

        DB::table('fld_booking_contact')->insert([
            'fld_bookingid' => $bookingId,
            'fld_version' => 1,
            'fld_name' => $request->input('guest_name'),
            'fld_address' => (string) $request->input('address', ''),
            'fld_city' => (string) $request->input('city', ''),
            'fld_state' => (string) $request->input('state', ''),
            'fld_country' => (int) $request->input('country', 1),
            'fld_zipcode' => (string) $request->input('zipcode', ''),
            'fld_phone_office' => '',
            'fld_phone_home' => '',
            'fld_mobile' => $request->input('guest_mobile'),
            'fld_email' => $request->input('guest_email'),
            'fld_flight_train' => (string) $request->input('flight_train', ''),
            'fld_pickup' => $request->boolean('pickup') ? '1' : '0',
            'fld_arrival_date' => $request->input('arrival_date'),
            'fld_departure_date' => $request->input('departure_date'),
            'fld_special_request' => (string) $request->input('special_request', ''),
            'fld_bookingamount' => $totalAmount,
        ]);

        DB::table('tbl_roominfo')->insert([
            'fld_bookingno' => $bookingId,
            'fld_version' => 1,
            'fld_hotel_id' => (int) $request->input('hotel_id'),
            'fld_roomid' => (int) $request->input('room_id'),
            'fld_tarriffid' => (int) $request->input('tariff_id', 0),
            'fld_no_rooms' => $noRooms,
            'fld_price' => $price,
            'fld_tax' => $tax,
            'fld_amount' => $totalAmount,
            'fld_date' => now()->format('Y-m-d'),
            'fld_adult' => (int) $request->input('adults', 1),
            'fld_children' => (int) $request->input('children', 0),
            'fld_arrival_date' => $request->input('arrival_date'),
            'fld_departure_date' => $request->input('departure_date'),
            'fld_service' => 0,
        ]);

        if ($request->filled('session_id')) {
            DB::table('tbl_cart')->where('session_id', $request->input('session_id'))->delete();
        }

        return response()->json([
            'booking_id' => $bookingId,
            'booking_no' => $bookingNo,
            'total_amount' => $totalAmount,
            'nights' => $nights,
        ], 201);
    }

    public function lookup(Request $request)
    {
        $bookingNo = trim((string) $request->input('booking_number', ''));
        $email = trim((string) $request->input('email', ''));
        $name = trim((string) $request->input('name', ''));

        if ($bookingNo === '' && $email === '') {
            return response()->json(['message' => 'Please enter a booking number or email.'], 422);
        }

        $query = DB::table('tbl_booking as b')
            ->join('fld_booking_contact as bc', function ($join) {
                $join->on('bc.fld_bookingid', '=', 'b.fld_id')->on('bc.fld_version', '=', 'b.fld_version');
            })
            ->select('b.*', 'bc.*');

        if ($bookingNo !== '') {
            $query->where('b.fld_bookingno', $bookingNo);
        }
        if ($email !== '') {
            $query->where('bc.fld_email', $email);
        }
        if ($name !== '') {
            $query->where('bc.fld_name', 'like', "%{$name}%");
        }

        $results = $query->orderByDesc('b.fld_id')->limit(20)->get();
        foreach ($results as $row) {
            $row->rooms = DB::table('tbl_roominfo as ri')
                ->leftJoin('tbl_hotel_info as h', 'ri.fld_hotel_id', '=', 'h.fld_id')
                ->leftJoin('tbl_mghotel_roomstype as hr', 'ri.fld_roomid', '=', 'hr.fld_id')
                ->leftJoin('tbl_roomstype as rt', 'hr.fld_roomtype', '=', 'rt.fld_id')
                ->where('ri.fld_bookingno', $row->fld_bookingid)
                ->select('ri.*', 'h.fld_hotelname', 'h.fld_address as hotel_address', 'rt.fld_roomtype as room_name')
                ->get();
        }

        return response()->json(['bookings' => $results]);
    }

    public function cancel(int $id)
    {
        DB::table('tbl_booking')->where('fld_id', $id)->update(['fld_status' => 2]);
        return response()->json(['message' => 'Booking cancelled successfully.']);
    }

    public function modify(Request $request, int $id)
    {
        $request->validate([
            'arrival_date' => 'required|date',
            'departure_date' => 'required|date|after:arrival_date',
        ]);

        $booking = DB::table('tbl_booking')->where('fld_id', $id)->firstOrFail();
        DB::table('fld_booking_contact')
            ->where('fld_bookingid', $id)
            ->where('fld_version', $booking->fld_version)
            ->update([
                'fld_arrival_date' => $request->input('arrival_date'),
                'fld_departure_date' => $request->input('departure_date'),
                'fld_special_request' => (string) $request->input('special_request', ''),
            ]);

        return response()->json(['message' => 'Booking dates updated successfully.']);
    }
}
