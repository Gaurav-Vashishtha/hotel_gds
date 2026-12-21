<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Admin\ListQuery;
use App\Support\AdminAuth;
use App\Support\LegacyHelper;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/**
 * Bookings (tbl_booking + fld_booking_contact + tbl_roominfo). Mirrors siteadmin booking_mgmt / booking_details /
 * sub-booking-status / direct_booking / del_booking_info.
 */
class BookingController extends Controller
{
    /** Statuses an admin can set (legacy $arrayStatus). 3 = "rejected" exists only for display of old rows. */
    public const SETTABLE_STATUSES = [0 => 'Pending', 1 => 'Confirmed', 2 => 'Cancelled'];

    /** Non-refundable service charge, % of the room price before tax (legacy booking_details.php). */
    public const SERVICE_CHARGE_PCT = 10;

    public function index(Request $request)
    {
        return $this->listBookings($request, 'all', 'Bookings');
    }

    public function direct(Request $request)
    {
        return $this->listBookings($request, 'direct', 'Direct bookings');
    }

    public function cancelled(Request $request)
    {
        return $this->listBookings($request, 'cancelled', 'Cancelled bookings');
    }

    // ------------------------------------------------------------------ listing

    private function listBookings(Request $request, string $mode, string $heading)
    {
        $this->authorizeBookings();
        $query = DB::table('tbl_booking as b')
            ->leftJoin('fld_booking_contact as bc', function ($join) {
                $join->on('bc.fld_bookingid', '=', 'b.fld_id')->on('bc.fld_version', '=', 'b.fld_version');
            })
            ->select('b.*', 'bc.fld_name as guest_name', 'bc.fld_email as guest_email', 'bc.fld_mobile as guest_mobile',
                'bc.fld_arrival_date', 'bc.fld_departure_date', 'bc.fld_bookingamount');

        if ($mode === 'direct') {
            $query->where('b.fld_type', 1);
        } elseif ($mode === 'cancelled') {
            $query->where('b.fld_status', 2);
        }

        // Restrict to bookings that contain at least one room of a matching hotel.
        $hotelScope = function (\Closure $hotelFilter) use ($query) {
            $query->whereIn('b.fld_id', function ($sub) use ($hotelFilter) {
                $sub->select('ri.fld_bookingno')->from('tbl_roominfo as ri')->join('tbl_hotel_info as h', 'h.fld_id', '=', 'ri.fld_hotel_id');
                $hotelFilter($sub);
            });
        };
        if (AdminAuth::isHotelAdmin()) {
            $allowed = AdminAuth::allowedHotelIds() ?: [0];
            $hotelScope(fn ($q) => $q->whereIn('ri.fld_hotel_id', $allowed));
        }

        ListQuery::search($query, $request->input('q'), ['b.fld_id', 'b.fld_bookingno', 'bc.fld_name', 'bc.fld_email', 'bc.fld_mobile']);
        if ($mode !== 'cancelled' && $request->filled('status') && array_key_exists((int) $request->input('status'), LegacyHelper::BOOKING_STATUSES)) {
            $query->where('b.fld_status', (int) $request->input('status'));
        }
        if ($mode === 'all' && in_array((string) $request->input('type'), ['0', '1'], true)) {
            $query->where('b.fld_type', (int) $request->input('type'));
        }
        if ($request->filled('hotel')) {
            $term = trim((string) $request->input('hotel'));
            $hotelScope(fn ($q) => ctype_digit($term) ? $q->where('h.fld_id', (int) $term) : $q->where('h.fld_hotelname', 'like', '%'.addcslashes($term, '%_\\').'%'));
        }
        if ($request->filled('state')) {
            $hotelScope(fn ($q) => $q->where('h.fld_state', (int) $request->input('state')));
        }
        if ($request->filled('city')) {
            $term = trim((string) $request->input('city'));
            $cityIds = DB::table('tbl_city')->where('fld_city', 'like', '%'.addcslashes($term, '%_\\').'%')->limit(200)->pluck('fld_id')->all();
            $hotelScope(function ($q) use ($cityIds) {
                $q->where(function ($w) use ($cityIds) {
                    $w->whereRaw('1 = 0');
                    foreach ($cityIds as $cid) {
                        $w->orWhereRaw('FIND_IN_SET(?, h.fld_city)', [(int) $cid]);
                    }
                });
            });
        }
        if ($request->filled('hotel_type')) {
            $hotelScope(fn ($q) => $q->whereRaw('FIND_IN_SET(?, h.fld_hoteltype)', [(int) $request->input('hotel_type')]));
        }
        ListQuery::dateRange($query, $request, 'b.fld_booking_date', 'from_date', 'to_date');
        ListQuery::dateRange($query, $request, 'bc.fld_arrival_date', 'arrival_from', 'arrival_to');

        [$sort, $dir] = ListQuery::sort($query, $request, [
            'id' => 'b.fld_id', 'date' => 'b.fld_booking_date', 'guest' => 'bc.fld_name', 'arrival' => 'bc.fld_arrival_date',
            'amount' => 'bc.fld_bookingamount', 'status' => 'b.fld_status',
        ], 'id');

        if (ListQuery::wantsExport($request)) {
            return ListQuery::exportCsv($query, [
                'ID' => 'fld_id', 'Booking no' => 'fld_bookingno', 'Booked on' => 'fld_booking_date',
                'Type' => fn ($b) => (int) $b->fld_type === 1 ? 'Direct' : 'Online',
                'Hotels' => fn ($b) => DB::table('tbl_roominfo as ri')->join('tbl_hotel_info as h', 'h.fld_id', '=', 'ri.fld_hotel_id')
                    ->where('ri.fld_bookingno', $b->fld_id)->distinct()->pluck('h.fld_hotelname')->implode(' | '),
                'Guest' => 'guest_name', 'Email' => 'guest_email', 'Mobile' => 'guest_mobile',
                'Check-in' => 'fld_arrival_date', 'Check-out' => 'fld_departure_date', 'Amount' => 'fld_bookingamount',
                'Status' => fn ($b) => ucfirst(strtolower(LegacyHelper::formatStatusBadge((int) $b->fld_status)['label'])),
            ], str_replace(' ', '-', strtolower($heading)));
        }

        $bookings = ListQuery::paginate($query, $request);
        $ids = $bookings->pluck('fld_id')->all();
        $roomSummary = $ids ? DB::table('tbl_roominfo as ri')
            ->leftJoin('tbl_hotel_info as h', 'ri.fld_hotel_id', '=', 'h.fld_id')
            ->whereIn('ri.fld_bookingno', $ids)
            ->select('ri.fld_bookingno', 'ri.fld_hotel_id', 'ri.fld_version', 'ri.fld_no_rooms', 'h.fld_hotelname')
            ->get()->groupBy('fld_bookingno') : collect();

        $filterOptions = [
            'states' => DB::table('tbl_state')->orderBy('fld_state_name')->pluck('fld_state_name', 'fld_id')->all(),
            'types' => DB::table('tbl_hoteltype')->orderBy('fld_name')->pluck('fld_name', 'fld_id')->all(),
        ];

        return view('admin.bookings.index', compact('bookings', 'roomSummary', 'mode', 'heading', 'sort', 'dir', 'filterOptions'));
    }

    // ------------------------------------------------------------------ detail / voucher

    /** Load a booking with its current-version contact and rooms; enforces hotel scope. */
    private function loadBooking(int $id): array
    {
        $this->authorizeBookings();
        $booking = DB::table('tbl_booking')->where('fld_id', $id)->first();
        abort_unless($booking, 404);

        $version = (int) ($booking->fld_version ?: 1);
        $rooms = DB::table('tbl_roominfo as ri')
            ->leftJoin('tbl_hotel_info as h', 'ri.fld_hotel_id', '=', 'h.fld_id')
            // fld_roomid holds a hotel room id (tbl_mghotel_roomstype) for new bookings and a master room type id for old ones.
            ->leftJoin('tbl_mghotel_roomstype as hr', function ($j) {
                $j->on('ri.fld_roomid', '=', 'hr.fld_id')->on('hr.fld_hotelid', '=', 'ri.fld_hotel_id');
            })
            ->leftJoin('tbl_roomstype as rt', 'hr.fld_roomtype', '=', 'rt.fld_id')
            ->leftJoin('tbl_roomstype as rt2', 'ri.fld_roomid', '=', 'rt2.fld_id')
            ->select('ri.*', 'h.fld_hotelname', 'h.fld_address as hotel_address', 'h.fld_phone as hotel_phone', 'h.fld_email as hotel_email',
                DB::raw('COALESCE(rt.fld_roomtype, rt2.fld_roomtype) as room_name'))
            ->where('ri.fld_bookingno', $id)
            ->orderBy('ri.fld_id')
            ->get();
        // Only show the booking's current version when versioned rows exist.
        if ($rooms->contains(fn ($r) => (int) $r->fld_version === $version)) {
            $rooms = $rooms->filter(fn ($r) => (int) $r->fld_version === $version)->values();
        }

        if (AdminAuth::isHotelAdmin()) {
            $allowed = AdminAuth::allowedHotelIds();
            if (!$rooms->contains(fn ($r) => in_array((int) $r->fld_hotel_id, $allowed, true))) {
                abort(403);
            }
            // A hotel only sees its own rooms of a multi-hotel booking.
            $rooms = $rooms->filter(fn ($r) => in_array((int) $r->fld_hotel_id, $allowed, true))->values();
        }

        $contact = DB::table('fld_booking_contact')->where('fld_bookingid', $id)->where('fld_version', $version)->first()
            ?? DB::table('fld_booking_contact')->where('fld_bookingid', $id)->orderByDesc('fld_version')->first();

        $nights = self::nights($contact->fld_arrival_date ?? null, $contact->fld_departure_date ?? null);
        $invoice = self::invoice($rooms, $nights);

        return compact('booking', 'contact', 'rooms', 'nights', 'invoice');
    }

    public static function nights(?string $arrival, ?string $departure): int
    {
        if (!$arrival || !$departure || str_starts_with($arrival, '0000') || str_starts_with($departure, '0000')) {
            return 1;
        }

        return max(1, (int) Carbon::parse($arrival)->diffInDays(Carbon::parse($departure)));
    }

    /**
     * Legacy invoice: per room line = price x (1 + tax%) x rooms; total = sum x nights;
     * service charge = 10% of (price x rooms) x nights; invoice = total + service charge.
     */
    public static function invoice(Collection $rooms, int $nights): array
    {
        $lines = [];
        $total = $tax = $base = 0.0;
        foreach ($rooms as $r) {
            $qty = max(1, (int) $r->fld_no_rooms);
            $price = (float) $r->fld_price;
            $taxPct = (float) $r->fld_tax;
            $unit = $price * (1 + $taxPct / 100);
            $lineTotal = $unit * $qty * $nights;
            $lines[$r->fld_id] = ['unit' => $unit, 'qty' => $qty, 'total' => $lineTotal, 'tax' => $price * $taxPct / 100 * $qty * $nights];
            $total += $lineTotal;
            $tax += $price * $taxPct / 100 * $qty * $nights;
            $base += $price * $qty * $nights;
        }
        $service = $base * self::SERVICE_CHARGE_PCT / 100;

        return ['lines' => $lines, 'tax' => round($tax, 2), 'total' => round($total, 2), 'service' => round($service, 2), 'invoice' => round($total + $service, 2)];
    }

    public function show(int $id)
    {
        return view('admin.bookings.show', $this->loadBooking($id) + ['statuses' => self::SETTABLE_STATUSES]);
    }

    public function voucher(int $id)
    {
        return view('admin.bookings.voucher', $this->loadBooking($id));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $this->loadBooking($id); // scope check
        $request->validate(['status' => 'required|integer|in:'.implode(',', array_keys(self::SETTABLE_STATUSES))]);
        $new = (int) $request->input('status');
        $booking = $data['booking'];
        if ($new === (int) $booking->fld_status) {
            return back()->with('info', 'The booking is already '.strtolower(self::SETTABLE_STATUSES[$new]).'.');
        }
        DB::table('tbl_booking')->where('fld_id', $id)->update(['fld_status' => $new]);

        $msg = 'Booking '.$booking->fld_bookingno.' marked '.strtolower(self::SETTABLE_STATUSES[$new]).'.';
        $email = trim((string) ($data['contact']->fld_email ?? ''));
        if ($request->boolean('notify') && in_array($new, [1, 2], true) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                $data['booking']->fld_status = $new;
                $html = view('admin.bookings.status-mail', $data + ['status' => self::SETTABLE_STATUSES[$new]])->render();
                Mail::html($html, fn ($m) => $m->to($email)->subject('Booking '.self::SETTABLE_STATUSES[$new].' – '.$booking->fld_bookingno.' – HotelGds.com'));
                $msg .= ' The guest was emailed at '.$email.'.';
            } catch (\Throwable $e) {
                Log::error('Booking status mail failed', ['booking' => $id, 'error' => $e->getMessage()]);

                return back()->with('error', $msg.' The guest email could not be sent: '.$e->getMessage());
            }
        }

        return back()->with('success', $msg);
    }

    // ------------------------------------------------------------------ direct booking

    public function createDirect()
    {
        $countries = DB::table('tbl_country')->orderBy('fld_country_name')->pluck('fld_country_name', 'fld_id')->all();

        return view('admin.bookings.direct-create', compact('countries'));
    }

    public function storeDirect(Request $request)
    {
        $v = Validator::make($request->all(), [
            'hotel_id' => 'required|integer|exists:tbl_hotel_info,fld_id',
            'room_id' => 'required|integer',
            'arrival_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'departure_date' => 'required|date_format:Y-m-d|after:arrival_date',
            'no_rooms' => 'required|integer|min:1|max:50',
            'adults' => 'required|integer|min:1|max:200',
            'children' => 'nullable|integer|min:0|max:200',
            'price' => 'required|numeric|min:0|max:9999999',
            'tax' => 'nullable|numeric|min:0|max:100',
            'guest_name' => 'required|string|max:200',
            'guest_email' => 'required|email|max:200',
            'guest_mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'address' => 'nullable|string|max:200',
            'city' => 'nullable|string|max:200',
            'state' => 'nullable|string|max:200',
            'country' => 'nullable|integer|exists:tbl_country,fld_id',
            'zipcode' => 'nullable|string|max:20',
            'flight_train' => 'nullable|string|max:250',
            'special_request' => 'nullable|string|max:255',
        ], [
            'hotel_id.required' => 'Choose a hotel.', 'arrival_date.after_or_equal' => 'Check-in cannot be in the past.',
            'departure_date.after' => 'Check-out must be after check-in.', 'guest_mobile.regex' => 'Enter a valid mobile number.',
        ], ['room_id' => 'room', 'tax' => 'tax %']);
        $v->after(function ($v) use ($request) {
            if ($request->filled('hotel_id') && $request->filled('room_id')
                && !DB::table('tbl_mghotel_roomstype')->where('fld_id', (int) $request->input('room_id'))->where('fld_hotelid', (int) $request->input('hotel_id'))->exists()) {
                $v->errors()->add('room_id', 'Choose one of the selected hotel\'s rooms.');
            }
        });
        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $nights = self::nights($request->input('arrival_date'), $request->input('departure_date'));
        $room = (object) ['fld_id' => 0, 'fld_no_rooms' => (int) $request->input('no_rooms'), 'fld_price' => (float) $request->input('price'), 'fld_tax' => (float) $request->input('tax', 0)];
        $invoice = self::invoice(collect([$room]), $nights);

        [$bookingId, $bookingNo] = DB::transaction(function () use ($request, $invoice) {
            $bookingId = DB::table('tbl_booking')->insertGetId([
                'fld_bookingno' => '', 'fld_agentid' => 0, 'fld_version' => 1, 'fld_type' => 1,
                'fld_booking_date' => now()->format('Y-m-d'), 'fld_status' => 0, 'fld_curr_id' => 1,
            ]);
            $bookingNo = 'BMH'.now()->format('Ymd').'/'.$bookingId; // legacy direct-booking numbering
            DB::table('tbl_booking')->where('fld_id', $bookingId)->update(['fld_bookingno' => $bookingNo]);

            DB::table('fld_booking_contact')->insert([
                'fld_bookingid' => $bookingId, 'fld_version' => 1,
                'fld_name' => trim($request->input('guest_name')), 'fld_address' => (string) $request->input('address', ''),
                'fld_city' => (string) $request->input('city', ''), 'fld_state' => (string) $request->input('state', ''),
                'fld_country' => (int) $request->input('country', 1), 'fld_zipcode' => (string) $request->input('zipcode', ''),
                'fld_phone_office' => '', 'fld_phone_home' => '', 'fld_mobile' => trim($request->input('guest_mobile')),
                'fld_email' => trim($request->input('guest_email')), 'fld_flight_train' => (string) $request->input('flight_train', ''),
                'fld_pickup' => $request->boolean('pickup') ? '1' : '0',
                'fld_arrival_date' => $request->input('arrival_date'), 'fld_departure_date' => $request->input('departure_date'),
                'fld_special_request' => (string) $request->input('special_request', ''),
                'fld_bookingamount' => $invoice['invoice'],
            ]);

            DB::table('tbl_roominfo')->insert([
                'fld_bookingno' => $bookingId, 'fld_version' => 1,
                'fld_hotel_id' => (int) $request->input('hotel_id'), 'fld_roomid' => (int) $request->input('room_id'),
                'fld_tarriffid' => 0, 'fld_no_rooms' => (int) $request->input('no_rooms'),
                'fld_price' => (float) $request->input('price'), 'fld_tax' => (float) $request->input('tax', 0),
                'fld_amount' => $invoice['total'], 'fld_date' => now()->format('Y-m-d'),
                'fld_adult' => (int) $request->input('adults', 1), 'fld_children' => (int) $request->input('children', 0),
                'fld_arrival_date' => $request->input('arrival_date'), 'fld_departure_date' => $request->input('departure_date'),
                'fld_service' => $invoice['service'],
            ]);

            return [$bookingId, $bookingNo];
        });

        return redirect()->route('admin.bookings.show', $bookingId)->with('success', "Direct booking {$bookingNo} created as pending. Confirm it once payment is received.");
    }

    /** Rooms of a hotel with their rack rates (direct booking form). */
    public function roomsByHotelAjax(int $hotelId)
    {
        abort_unless(AdminAuth::canAccessHotel($hotelId), 403);

        return response()->json(DB::table('tbl_mghotel_roomstype as hr')
            ->leftJoin('tbl_roomstype as rt', 'hr.fld_roomtype', '=', 'rt.fld_id')
            ->select('hr.fld_id', 'rt.fld_roomtype', 'hr.fld_rackrate_sing', 'hr.fld_rackrate_doub', 'hr.fld_status')
            ->where('hr.fld_hotelid', $hotelId)
            ->orderBy('rt.fld_roomtype')
            ->get());
    }

    public function destroy(int $id)
    {
        $booking = DB::table('tbl_booking')->where('fld_id', $id)->first();
        abort_unless($booking, 404);
        DB::transaction(function () use ($id) {
            DB::table('fld_booking_contact')->where('fld_bookingid', $id)->delete();
            DB::table('tbl_membersassigned')->where('fld_bookingid', $id)->delete();
            DB::table('tbl_roominfo')->where('fld_bookingno', $id)->delete();
            DB::table('tbl_booking')->where('fld_id', $id)->delete();
        });

        return redirect()->route('admin.bookings.index')->with('success', 'Booking '.($booking->fld_bookingno ?: '#'.$id).' deleted.');
    }

    private function authorizeBookings(): void
    {
        if (AdminAuth::isHotelAdmin() && !AdminAuth::hasPermission('booking')) {
            abort(403, 'Your login does not include bookings.');
        }
    }
}

