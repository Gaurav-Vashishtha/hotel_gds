<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Crud\Definitions\Defs;
use App\Http\Controllers\Controller;
use App\Support\Admin\ListQuery;
use App\Support\AdminAuth;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Rates & inventory screens that do not fit the generic CRUD engine:
 * date x rate-plan tariff grids (online + B2B), rate inclusions, stop selling,
 * promotional deal overview, last-minute CMS page and hotel / deal rankings.
 * Promotional prices / inventory and special rates are generic resources (see Definitions\Hotel).
 */
class TariffInventoryController extends Controller
{
    private const MAX_GRID_DAYS = 62;
    private const PRICE_KEYS = ['single' => 'fld_price_sing', 'double' => 'fld_price_doub', 'adult' => 'fld_extra_adult_price', 'child' => 'fld_extra_child_price'];
    private const RULE_KEYS = ['abp' => 'fld_abp', 'ms' => 'fld_ms', 'bs' => 'fld_bs'];

    // ================================================================ tariff grids

    public function tariffs(Request $request, int $hotelId)
    {
        return $this->rateGrid($request, $hotelId, false);
    }

    public function tariffsB2b(Request $request, int $hotelId)
    {
        return $this->rateGrid($request, $hotelId, true);
    }

    /** Rate plans the hotel has switched on under "Rate inclusions" (legacy: tbl_hotel_rate_amenities.fld_status = 1). */
    private function enabledRateTypes(int $hotelId)
    {
        return DB::table('tbl_ratetype as r')
            ->join('tbl_hotel_rate_amenities as a', 'a.fld_rate_type', '=', 'r.fld_id')
            ->where('a.fld_hotelid', $hotelId)->where('a.fld_status', 1)
            ->orderBy('r.fld_sortinord')->orderBy('r.fld_catrate')
            ->get(['r.fld_id', 'r.fld_catrate']);
    }

    private function hotelRooms(int $hotelId)
    {
        return DB::table('tbl_mghotel_roomstype as hr')
            ->leftJoin('tbl_roomstype as rt', 'hr.fld_roomtype', '=', 'rt.fld_id')
            ->where('hr.fld_hotelid', $hotelId)
            ->orderBy('rt.fld_roomtype')
            ->get(['hr.fld_id', 'rt.fld_roomtype', 'hr.fld_status']);
    }

    private function rateGrid(Request $request, int $hotelId, bool $isB2b)
    {
        $currentHotel = DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->first();
        abort_unless($currentHotel, 404);
        $commission = (float) ($isB2b ? $currentHotel->fld_b2b : $currentHotel->fld_port_comm);
        $table = $isB2b ? 'tbl_tariffs_b2b' : 'tbl_tariffs';

        $hotelRooms = $this->hotelRooms($hotelId);
        $rateTypes = $this->enabledRateTypes($hotelId);

        $from = ListQuery::isDate($request->input('fromdate')) ? Carbon::parse($request->input('fromdate')) : now()->startOfDay();
        $to = ListQuery::isDate($request->input('todate')) ? Carbon::parse($request->input('todate')) : $from->copy()->addDays(13);
        $notice = null;
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) >= self::MAX_GRID_DAYS) {
            $to = $from->copy()->addDays(self::MAX_GRID_DAYS - 1);
            $notice = 'The grid shows at most '.self::MAX_GRID_DAYS.' days at a time; the end date was moved to '.$to->format('d M Y').'.';
        }
        $dates = collect(CarbonPeriod::create($from, $to))->map(fn ($d) => $d->format('Y-m-d'))->all();

        $roomId = (int) $request->input('room', 0);
        if (!$hotelRooms->contains('fld_id', $roomId)) {
            $roomId = (int) ($hotelRooms->first()->fld_id ?? 0);
        }
        $enabledIds = $rateTypes->pluck('fld_id')->map(fn ($v) => (int) $v)->all();
        $selectedRateTypes = array_values(array_intersect(array_map('intval', (array) $request->input('ratetypes', [])), $enabledIds));
        if (!$selectedRateTypes && $enabledIds) {
            $selectedRateTypes = [$enabledIds[0]];
        }

        // Existing rates: a stored row covers a date when fld_date_from <= date <= fld_date_to (single-day rows win).
        $existing = [];
        if ($roomId && $selectedRateTypes) {
            $rows = DB::table($table)->where('fld_hotelid', $hotelId)->where('fld_roomtype', $roomId)
                ->whereIn('fld_type', $selectedRateTypes)
                ->where('fld_date_from', '<=', end($dates))->where('fld_date_to', '>=', $dates[0])
                ->orderByRaw('fld_date_from = fld_date_to')->orderBy('fld_id')
                ->get();
            foreach ($rows as $r) {
                foreach ($dates as $d) {
                    if ($r->fld_date_from <= $d && $r->fld_date_to >= $d) {
                        $existing[$d.'_'.$r->fld_type] = $r; // later (single-day) rows overwrite range rows
                    }
                }
            }
        }

        return view('admin.tariffs.grid', compact(
            'currentHotel', 'isB2b', 'commission', 'from', 'to', 'notice',
            'roomId', 'selectedRateTypes', 'hotelRooms', 'rateTypes', 'dates', 'existing'
        ));
    }

    /**
     * Save a grid. Prices are entered as NET; the stored (sell) price is NET + commission%, as in the legacy grid.
     * Cells left completely blank are skipped unless a rate already exists for that day.
     */
    public function saveTariffs(Request $request, int $hotelId)
    {
        $hotel = DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->first();
        abort_unless($hotel, 404);
        $isB2b = $request->boolean('is_b2b');
        $table = $isB2b ? 'tbl_tariffs_b2b' : 'tbl_tariffs';
        $commission = (float) ($isB2b ? $hotel->fld_b2b : $hotel->fld_port_comm);

        $enabledIds = $this->enabledRateTypes($hotelId)->pluck('fld_id')->map(fn ($v) => (int) $v)->all();
        $roomIds = $this->hotelRooms($hotelId)->pluck('fld_id')->map(fn ($v) => (int) $v)->all();

        $v = Validator::make($request->all(), [
            'room' => ['required', 'integer', 'in:'.implode(',', $roomIds ?: [0])],
            'rates' => 'required|array|max:'.(self::MAX_GRID_DAYS),
            'rates.*' => 'array',
            'rates.*.*.single' => 'nullable|numeric|min:0|max:9999999',
            'rates.*.*.double' => 'nullable|numeric|min:0|max:9999999',
            'rates.*.*.adult' => 'nullable|numeric|min:0|max:9999999',
            'rates.*.*.child' => 'nullable|numeric|min:0|max:9999999',
            'rates.*.*.abp' => 'nullable|integer|min:0|max:365',
            'rates.*.*.ms' => 'nullable|integer|min:0|max:365',
            'rates.*.*.bs' => 'nullable|integer|min:0|max:365',
        ], ['room.in' => 'Choose one of this hotel\'s rooms.'], [
            'rates.*.*.single' => 'single rate', 'rates.*.*.double' => 'double rate', 'rates.*.*.adult' => 'extra adult rate',
            'rates.*.*.child' => 'extra child rate', 'rates.*.*.abp' => 'advance booking period', 'rates.*.*.ms' => 'minimum stay', 'rates.*.*.bs' => 'block stay',
        ]);
        $v->after(function ($v) use ($request, $enabledIds) {
            foreach ((array) $request->input('rates', []) as $date => $byType) {
                if (!ListQuery::isDate((string) $date)) {
                    $v->errors()->add('rates', 'Invalid date in the grid: '.$date);
                }
                foreach (array_keys((array) $byType) as $typeId) {
                    if (!in_array((int) $typeId, $enabledIds, true)) {
                        $v->errors()->add('rates', 'Rate plan #'.$typeId.' is not enabled for this hotel.');
                    }
                }
            }
        });
        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $roomId = (int) $request->input('room');
        $sell = fn ($net) => round((float) $net * (1 + $commission / 100), 2);
        $saved = $skipped = 0;

        DB::transaction(function () use ($request, $table, $hotelId, $roomId, $sell, &$saved, &$skipped) {
            foreach ((array) $request->input('rates', []) as $date => $byType) {
                foreach ((array) $byType as $typeId => $vals) {
                    $prices = array_map(fn ($k) => trim((string) ($vals[$k] ?? '')), array_combine(array_keys(self::PRICE_KEYS), array_keys(self::PRICE_KEYS)));
                    $exact = DB::table($table)->where('fld_hotelid', $hotelId)->where('fld_roomtype', $roomId)
                        ->where('fld_type', (int) $typeId)->where('fld_date_from', $date)->where('fld_date_to', $date)->first();
                    if (!$exact && implode('', $prices) === '') {
                        $skipped++;

                        continue;
                    }
                    $payload = [];
                    foreach (self::PRICE_KEYS as $k => $col) {
                        $payload[$col] = $sell($prices[$k] === '' ? 0 : $prices[$k]);
                    }
                    foreach (self::RULE_KEYS as $k => $col) {
                        $payload[$col] = (int) ($vals[$k] ?? 0);
                    }
                    if ($exact) {
                        DB::table($table)->where('fld_id', $exact->fld_id)->update($payload);
                    } else {
                        DB::table($table)->insert($payload + [
                            'fld_hotelid' => $hotelId, 'fld_roomtype' => $roomId, 'fld_type' => (int) $typeId,
                            'fld_tax_sale' => 0, 'fld_tax_rack' => 0, 'fld_tax_flat' => 0, 'fld_note' => '',
                            'fld_date_from' => $date, 'fld_date_to' => $date, 'fld_showstatus' => 1,
                            'fld_metatitle' => '', 'fld_metakeyword' => '', 'fld_metadesc' => '',
                        ]);
                    }
                    $saved++;
                }
            }
        });

        return back()->with('success', ($isB2b ? 'B2B / offline' : 'Online').' rates saved for '.$saved.' day(s)'.($skipped ? '; '.$skipped.' empty day(s) skipped' : '').'.');
    }

    // ================================================================ rate inclusions

    public function rateInclusions(int $hotelId)
    {
        $currentHotel = DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->first();
        abort_unless($currentHotel, 404);
        $rateTypes = DB::table('tbl_ratetype')->orderBy('fld_sortinord')->orderBy('fld_catrate')->get();
        $amenities = DB::table('tbl_amenities_tarrif')->where('fld_status', 1)->where('fld_mid', '>', 0)->orderBy('fld_name')->get(['fld_id', 'fld_name']);
        $existing = DB::table('tbl_hotel_rate_amenities')->where('fld_hotelid', $hotelId)->orderBy('fld_id')->get()->keyBy('fld_rate_type');

        return view('admin.tariffs.rate-inclusions', compact('currentHotel', 'rateTypes', 'amenities', 'existing'));
    }

    public function saveRateInclusions(Request $request, int $hotelId)
    {
        $rateIds = DB::table('tbl_ratetype')->pluck('fld_id')->map(fn ($v) => (int) $v)->all();
        $amenityIds = DB::table('tbl_amenities_tarrif')->pluck('fld_id')->map(fn ($v) => (int) $v)->all();
        $data = $request->validate([
            'inclusions' => 'required|array',
            'inclusions.*.status' => 'nullable|in:0,1',
            'inclusions.*.amenities' => 'nullable|array',
            'inclusions.*.amenities.*' => 'nullable|integer|in:'.implode(',', $amenityIds ?: [0]),
        ], ['inclusions.*.amenities.*.in' => 'One of the selected inclusions no longer exists; reload the page.']);

        $enabled = 0;
        DB::transaction(function () use ($data, $hotelId, $rateIds, &$enabled) {
            foreach ($data['inclusions'] as $rateTypeId => $row) {
                if (!in_array((int) $rateTypeId, $rateIds, true)) {
                    continue;
                }
                $status = (int) ($row['status'] ?? 0) === 1 ? 1 : 0;
                $enabled += $status;
                $values = ['fld_status' => $status, 'fld_amenities' => implode(',', array_unique(array_filter(array_map('intval', (array) ($row['amenities'] ?? [])))))];
                $exists = DB::table('tbl_hotel_rate_amenities')->where('fld_hotelid', $hotelId)->where('fld_rate_type', (int) $rateTypeId)->orderBy('fld_id')->first();
                if ($exists) {
                    DB::table('tbl_hotel_rate_amenities')->where('fld_id', $exists->fld_id)->update($values);
                } else {
                    DB::table('tbl_hotel_rate_amenities')->insert($values + ['fld_rate_type' => (int) $rateTypeId, 'fld_hotelid' => $hotelId]);
                }
            }
        });

        return back()->with('success', 'Rate inclusions saved; '.$enabled.' rate plan(s) are now available in the tariff grids.');
    }

    // ================================================================ stop selling

    private function stopSellQuery(Request $request): Builder
    {
        $query = DB::table('tbl_stopinventory as s')
            ->leftJoin('tbl_hotel_info as h', 's.fld_hotelid', '=', 'h.fld_id')
            ->leftJoin('tbl_roomstype as rt', 's.fld_roomtype', '=', 'rt.fld_id')
            ->select('s.*', 'h.fld_hotelname', 'h.fld_status as hotel_status', 'rt.fld_roomtype as room_name');

        if (AdminAuth::isHotelAdmin()) {
            $query->whereIn('s.fld_hotelid', AdminAuth::allowedHotelIds() ?: [0]);
        }
        ListQuery::search($query, $request->input('q'), ['s.fld_id', 'h.fld_hotelname']);
        if ($request->filled('hotelid')) {
            $query->where('s.fld_hotelid', (int) $request->input('hotelid'));
        }
        if ($request->filled('when')) {
            $today = now()->format('Y-m-d');
            match ($request->input('when')) {
                'current' => $query->whereDate('s.fld_startdate', '<=', $today)->whereDate('s.fld_enddate', '>=', $today),
                'upcoming' => $query->whereDate('s.fld_startdate', '>', $today),
                'past' => $query->whereDate('s.fld_enddate', '<', $today),
                default => null,
            };
        }
        if ($request->filled('from') && ListQuery::isDate($request->input('from'))) {
            $query->whereDate('s.fld_enddate', '>=', $request->input('from'));
        }
        if ($request->filled('to') && ListQuery::isDate($request->input('to'))) {
            $query->whereDate('s.fld_startdate', '<=', $request->input('to'));
        }

        return $query;
    }

    public function stopSelling(Request $request)
    {
        $this->authorizeInventory();
        $query = $this->stopSellQuery($request);
        [$sort, $dir] = ListQuery::sort($query, $request, ['id' => 's.fld_id', 'hotel' => 'h.fld_hotelname', 'start' => 's.fld_startdate', 'end' => 's.fld_enddate'], 'id');

        if (ListQuery::wantsExport($request)) {
            return ListQuery::exportCsv($query, [
                'ID' => 'fld_id', 'Hotel' => 'fld_hotelname', 'Room' => fn ($r) => (int) $r->fld_roomtype === 0 ? 'All rooms' : $r->room_name,
                'From' => fn ($r) => substr($r->fld_startdate, 0, 10), 'To' => fn ($r) => substr($r->fld_enddate, 0, 10),
                'Closed dates' => fn ($r) => implode(' ', $this->formatStopDates($r->selected_dates)),
            ], 'stop-selling');
        }

        $items = ListQuery::paginate($query, $request);
        $hotelFilter = $request->filled('hotelid') ? DB::table('tbl_hotel_info')->where('fld_id', (int) $request->input('hotelid'))->value('fld_hotelname') : null;
        $ownHotels = AdminAuth::isHotelAdmin()
            ? DB::table('tbl_hotel_info')->whereIn('fld_id', AdminAuth::allowedHotelIds() ?: [0])->orderBy('fld_hotelname')->pluck('fld_hotelname', 'fld_id')->all()
            : null;

        return view('admin.tariffs.stop-selling', compact('items', 'sort', 'dir', 'hotelFilter', 'ownHotels'));
    }

    public function storeStopSelling(Request $request)
    {
        $this->authorizeInventory();
        $v = Validator::make($request->all(), [
            'hotelid' => 'required|integer|exists:tbl_hotel_info,fld_id',
            'roomtype' => 'required|integer|min:0',
            'startdate' => 'required|date_format:Y-m-d',
            'enddate' => 'required|date_format:Y-m-d|after_or_equal:startdate',
            'dates' => 'required|array|min:1',
            'dates.*' => 'date_format:Y-m-d',
        ], [
            'hotelid.required' => 'Choose a hotel.', 'hotelid.exists' => 'Choose a hotel from the list.',
            'dates.required' => 'Tick at least one date to close.', 'enddate.after_or_equal' => 'The end date must be on or after the start date.',
        ]);
        $v->after(function ($v) use ($request) {
            $hotelId = (int) $request->input('hotelid');
            if ($hotelId && !AdminAuth::canAccessHotel($hotelId)) {
                $v->errors()->add('hotelid', 'You cannot manage this hotel.');
            }
            $room = (int) $request->input('roomtype');
            if ($room > 0 && !array_key_exists((string) $room, Defs::hotelRoomTypes($hotelId))) {
                $v->errors()->add('roomtype', 'This hotel has no room of that type.');
            }
            $start = (string) $request->input('startdate');
            $end = (string) $request->input('enddate');
            if (ListQuery::isDate($start) && ListQuery::isDate($end) && Carbon::parse($start)->diffInDays(Carbon::parse($end)) > 365) {
                $v->errors()->add('enddate', 'A stop-sell period can be at most one year long.');
            }
            foreach ((array) $request->input('dates', []) as $d) {
                if (is_string($d) && ($d < $start || $d > $end)) {
                    $v->errors()->add('dates', 'Closed dates must fall inside the chosen period.');
                    break;
                }
            }
            if (DB::table('tbl_stopinventory')->where('fld_hotelid', $hotelId)->where('fld_roomtype', $room)
                ->whereDate('fld_startdate', $start)->whereDate('fld_enddate', $end)->exists()) {
                $v->errors()->add('startdate', 'A stop-sell entry for this hotel, room and period already exists.');
            }
        });
        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $hotelId = (int) $request->input('hotelid');
        $room = (int) $request->input('roomtype');
        $dates = collect((array) $request->input('dates'))->unique()->sort()->map(fn ($d) => str_replace('-', '', $d))->implode(',');

        DB::transaction(function () use ($hotelId, $room, $request, $dates) {
            DB::table('tbl_stopinventory')->insert([
                'fld_hotelid' => $hotelId, 'fld_roomtype' => $room,
                'fld_startdate' => $request->input('startdate').' 00:00:00', 'fld_enddate' => $request->input('enddate').' 00:00:00',
                'selected_dates' => $dates,
            ]);
            if ($room === 0) {
                // Legacy behaviour: closing all rooms takes the hotel offline.
                DB::table('tbl_hotel_info')->where('fld_id', $hotelId)->update(['fld_status' => 0]);
            }
        });

        return redirect()->route('admin.stop-selling.index', array_filter(['hotelid' => $request->input('_filter_hotel')]))
            ->with('success', 'Stop selling saved'.($room === 0 ? '. All rooms are closed, so the hotel was set to inactive; reactivate it from the hotel page when sales resume.' : '.'));
    }

    public function deleteStopSelling(int $id)
    {
        $this->authorizeInventory();
        $row = DB::table('tbl_stopinventory')->where('fld_id', $id)->first();
        abort_unless($row, 404);
        if (!AdminAuth::canAccessHotel((int) $row->fld_hotelid)) {
            abort(403);
        }
        DB::table('tbl_stopinventory')->where('fld_id', $id)->delete();

        return back()->with('success', 'Stop-sell entry removed'.((int) $row->fld_roomtype === 0 ? '. The hotel stays inactive until you reactivate it.' : '.'));
    }

    /** Master room types of a hotel (stop selling & promotions refer to master ids). */
    public function roomTypesByHotel(int $hotelId)
    {
        abort_unless(AdminAuth::canAccessHotel($hotelId), 403);

        return response()->json(collect(Defs::hotelRoomTypes($hotelId))->map(fn ($label, $id) => ['id' => (int) $id, 'label' => $label])->values());
    }

    /** Ymd CSV (legacy) -> Y-m-d list. */
    public function formatStopDates(?string $csv): array
    {
        return collect(explode(',', (string) $csv))->map(fn ($d) => trim($d))->filter(fn ($d) => preg_match('/^\d{8}$/', $d))
            ->map(fn ($d) => substr($d, 0, 4).'-'.substr($d, 4, 2).'-'.substr($d, 6, 2))->values()->all();
    }

    private function authorizeInventory(): void
    {
        if (AdminAuth::isHotelAdmin() && !AdminAuth::hasPermission('inventory')) {
            abort(403, 'Your login does not include inventory management.');
        }
    }

    // ================================================================ promotional deals (all hotels)

    private function dealQuery(Request $request): Builder
    {
        $query = DB::table('tbl_deals as d')
            ->leftJoin('tbl_hotel_info as h', 'd.fld_hotelid', '=', 'h.fld_id')
            ->leftJoin('tbl_roomstype as rt', 'd.fld_roomtype', '=', 'rt.fld_id')
            ->select('d.fld_id', 'd.fld_deal_name', 'd.fld_hotelid', 'd.fld_ranking', 'd.fld_todate', 'd.fld_fromdate', 'd.fld_price_deal',
                'd.fld_rackrate_price', 'd.fld_tax_rack', 'd.fld_tax_sale', 'd.fld_tax_flat', 'd.fld_showstatus',
                'h.fld_hotelname', 'rt.fld_roomtype as room_name');
        ListQuery::search($query, $request->input('q'), ['d.fld_id', 'd.fld_deal_name', 'h.fld_hotelname']);
        if (in_array((string) $request->input('status'), ['0', '1'], true)) {
            $query->where('d.fld_showstatus', (int) $request->input('status'));
        }
        if ($request->filled('valid')) {
            $today = now()->format('Y-m-d');
            // Legacy deal dates: fld_todate = valid from, fld_fromdate = valid to.
            match ($request->input('valid')) {
                'current' => $query->where('d.fld_todate', '<=', $today)->where('d.fld_fromdate', '>=', $today),
                'upcoming' => $query->where('d.fld_todate', '>', $today),
                'expired' => $query->where('d.fld_fromdate', '<', $today),
                default => null,
            };
        }

        return $query;
    }

    public function promDeals(Request $request)
    {
        $query = $this->dealQuery($request);
        [$sort, $dir] = ListQuery::sort($query, $request, ['id' => 'd.fld_id', 'name' => 'd.fld_deal_name', 'hotel' => 'h.fld_hotelname',
            'from' => 'd.fld_todate', 'to' => 'd.fld_fromdate', 'price' => 'd.fld_price_deal', 'ranking' => 'd.fld_ranking', 'status' => 'd.fld_showstatus'], 'id');
        $totalTax = fn ($d) => round((float) $d->fld_rackrate_price * (float) $d->fld_tax_rack / 100 + (float) $d->fld_price_deal * (float) $d->fld_tax_sale / 100 + (float) $d->fld_tax_flat, 2);

        if (ListQuery::wantsExport($request)) {
            return ListQuery::exportCsv($query, [
                'ID' => 'fld_id', 'Deal' => 'fld_deal_name', 'Hotel' => 'fld_hotelname', 'Room' => 'room_name',
                'Valid from' => 'fld_todate', 'Valid to' => 'fld_fromdate', 'Rack rate' => 'fld_rackrate_price', 'Deal price' => 'fld_price_deal',
                'Total tax' => $totalTax, 'Ranking' => 'fld_ranking', 'Status' => fn ($d) => (int) $d->fld_showstatus === 1 ? 'Active' : 'Inactive',
            ], 'promotional-deals');
        }
        $deals = ListQuery::paginate($query, $request);

        return view('admin.tariffs.prom-deals', compact('deals', 'sort', 'dir', 'totalTax'));
    }

    public function bulkPromDeals(Request $request)
    {
        $v = Validator::make($request->all(), [
            'action' => 'required|in:activate,deactivate',
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Select at least one deal.', 'action.*' => 'Choose a valid bulk action.']);
        if ($v->fails()) {
            return back()->with('error', $v->errors()->first());
        }
        $n = DB::table('tbl_deals')->whereIn('fld_id', $request->input('ids'))
            ->update(['fld_showstatus' => $request->input('action') === 'activate' ? 1 : 0]);

        return back()->with('success', $n.' deal(s) marked '.($request->input('action') === 'activate' ? 'active' : 'inactive').'.');
    }

    // ================================================================ last-minute deals CMS page (site-wide)

    private function lastMinuteRow()
    {
        return DB::table('tbl_hotel_contents')->where('fld_svid', 10)->where('fld_hotelid', 0)->orderBy('fld_id')->first();
    }

    public function lastMinute()
    {
        return view('admin.tariffs.last-minute', ['content' => $this->lastMinuteRow()]);
    }

    public function saveLastMinute(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:65000',
            'metatitle' => 'nullable|string|max:1000',
            'metadesc' => 'nullable|string|max:2000',
            'metakeyword' => 'nullable|string|max:2000',
        ]);
        $values = [
            'fld_title' => trim($data['title']), 'fld_description' => (string) ($data['description'] ?? ''),
            'fld_metatitle' => (string) ($data['metatitle'] ?? ''), 'fld_metadesc' => (string) ($data['metadesc'] ?? ''),
            'fld_metakeyword' => (string) ($data['metakeyword'] ?? ''),
        ];
        if ($row = $this->lastMinuteRow()) {
            DB::table('tbl_hotel_contents')->where('fld_id', $row->fld_id)->update($values);
        } else {
            DB::table('tbl_hotel_contents')->insert($values + ['fld_hotelid' => 0, 'fld_svid' => 10]);
        }

        return back()->with('success', 'Last-minute deals page saved.');
    }

    // ================================================================ rankings

    public function hotelRanking(Request $request)
    {
        $query = DB::table('tbl_hotel_info as h')
            ->leftJoin('tbl_state as s', 'h.fld_state', '=', 's.fld_id')
            ->select('h.fld_id', 'h.fld_hotelname', 'h.fld_ranking', 'h.fld_order', 'h.fld_status', 'h.fld_city', 's.fld_state_name');
        ListQuery::search($query, $request->input('q'), ['h.fld_id', 'h.fld_hotelname']);
        if ($request->filled('state')) {
            $query->where('h.fld_state', (int) $request->input('state'));
        }
        if ($request->filled('city')) {
            $query->whereRaw('FIND_IN_SET(?, h.fld_city)', [(int) $request->input('city')]);
        }
        if ($request->input('ranked') === '1') {
            $query->where('h.fld_ranking', '>', 0);
        }
        if (in_array((string) $request->input('status'), ['0', '1'], true)) {
            $query->where('h.fld_status', (int) $request->input('status'));
        }
        [$sort, $dir] = ListQuery::sort($query, $request, ['id' => 'h.fld_id', 'name' => 'h.fld_hotelname', 'ranking' => 'h.fld_ranking', 'order' => 'h.fld_order', 'state' => 's.fld_state_name'], 'ranking', 'desc');
        $hotels = ListQuery::paginate($query, $request);
        $states = DB::table('tbl_state')->orderBy('fld_state_name')->pluck('fld_state_name', 'fld_id')->all();
        $cities = $request->filled('state')
            ? DB::table('tbl_city')->where('fld_state_id', (int) $request->input('state'))->orderBy('fld_city')->pluck('fld_city', 'fld_id')->all()
            : [];

        return view('admin.tariffs.hotel-ranking', compact('hotels', 'sort', 'dir', 'states', 'cities'));
    }

    public function saveHotelRanking(Request $request)
    {
        $data = $request->validate([
            'rankings' => 'required|array|max:100',
            'rankings.*.ranking' => 'nullable|integer|min:0|max:100000',
            'rankings.*.order' => 'nullable|integer|min:0|max:100000',
        ], [], ['rankings.*.ranking' => 'ranking', 'rankings.*.order' => 'display order']);

        $changed = 0;
        DB::transaction(function () use ($data, &$changed) {
            $current = DB::table('tbl_hotel_info')->whereIn('fld_id', array_map('intval', array_keys($data['rankings'])))->get(['fld_id', 'fld_ranking', 'fld_order'])->keyBy('fld_id');
            foreach ($data['rankings'] as $hotelId => $vals) {
                $row = $current->get((int) $hotelId);
                if (!$row) {
                    continue;
                }
                $new = ['fld_ranking' => (int) ($vals['ranking'] ?? 0), 'fld_order' => (int) ($vals['order'] ?? 0)];
                if ($new['fld_ranking'] !== (int) $row->fld_ranking || $new['fld_order'] !== (int) $row->fld_order) {
                    DB::table('tbl_hotel_info')->where('fld_id', (int) $hotelId)->update($new);
                    $changed++;
                }
            }
        });

        return back()->with('success', $changed ? $changed.' hotel ranking(s) updated.' : 'No ranking changes to save.');
    }

    public function dealRanking(Request $request)
    {
        $query = $this->dealQuery($request);
        [$sort, $dir] = ListQuery::sort($query, $request, ['id' => 'd.fld_id', 'name' => 'd.fld_deal_name', 'hotel' => 'h.fld_hotelname', 'ranking' => 'd.fld_ranking'], 'ranking', 'desc');
        $deals = ListQuery::paginate($query, $request);

        return view('admin.tariffs.deal-ranking', compact('deals', 'sort', 'dir'));
    }

    public function saveDealRanking(Request $request)
    {
        $data = $request->validate([
            'rankings' => 'required|array|max:100',
            'rankings.*' => 'nullable|integer|min:0|max:100',
        ], [], ['rankings.*' => 'ranking']);

        $changed = 0;
        DB::transaction(function () use ($data, &$changed) {
            $current = DB::table('tbl_deals')->whereIn('fld_id', array_map('intval', array_keys($data['rankings'])))->pluck('fld_ranking', 'fld_id');
            foreach ($data['rankings'] as $dealId => $rank) {
                if ($current->has((int) $dealId) && (int) $current[(int) $dealId] !== (int) $rank) {
                    DB::table('tbl_deals')->where('fld_id', (int) $dealId)->update(['fld_ranking' => (int) $rank]);
                    $changed++;
                }
            }
        });

        return back()->with('success', $changed ? $changed.' deal ranking(s) updated.' : 'No ranking changes to save.');
    }

    // ================================================================ ajax

    public function searchHotelsAjax(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $query = DB::table('tbl_hotel_info')->select('fld_id', 'fld_hotelname', 'fld_status');
        if (AdminAuth::isHotelAdmin()) {
            $query->whereIn('fld_id', AdminAuth::allowedHotelIds() ?: [0]);
        }
        if ($term !== '') {
            ctype_digit($term)
                ? $query->where('fld_id', (int) $term)
                : $query->where('fld_hotelname', 'like', '%'.addcslashes($term, '%_\\').'%');
        }

        return response()->json($query->orderByDesc('fld_status')->orderBy('fld_hotelname')->limit(25)->get());
    }
}
