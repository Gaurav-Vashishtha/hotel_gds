<?php

namespace App\Admin\Crud\Definitions;

use App\Admin\Crud\ParentContext;
use App\Support\AdminAuth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modules inside a hotel's workspace (all scoped to /hotels/{hotelId}).
 */
class Hotel
{
    public const DEAL_POLICY_TABLES = [
        'tbl_inclussion' => 'Inclusions',
        'tbl_exclussion' => 'Exclusions',
        'tbl_childpolicy' => 'Child Policy',
        'tbl_cancelationpolicy' => 'Cancellation Policy',
        'tbl_termcondition' => 'Terms & Conditions',
        'tbl_attraction' => 'Special Attractions',
    ];

    public static function definitions(): array
    {
        $hotelRoomTypes = fn (?ParentContext $ctx) => $ctx ? Defs::hotelRoomTypes($ctx->id) : [];
        $hotelRooms = fn (?ParentContext $ctx) => $ctx ? DB::table('tbl_mghotel_roomstype as r')->join('tbl_roomstype as m', 'm.fld_id', '=', 'r.fld_roomtype')
            ->where('r.fld_hotelid', $ctx->id)->orderBy('m.fld_roomtype')->pluck('m.fld_roomtype', 'r.fld_id')->map(fn ($v) => (string) $v)->all() : [];
        $singleDefault = fn (string $table) => function (int $id, array $data, $request, $existing, ParentContext $ctx) use ($table) {
            if ((int) ($data['fld_default'] ?? 0) === 1) {
                DB::table($table)->where('fld_hotelid', $ctx->id)->where('fld_id', '!=', $id)->update(['fld_default' => 0]);
            }
        };

        return [
            // ------------------------------------------------------------ rooms
            [
                'key' => 'hotel-rooms', 'title' => 'Rooms', 'singular' => 'Room', 'table' => 'tbl_mghotel_roomstype',
                'parent' => 'hotel', 'parent_col' => 'fld_hotelid', 'access' => 'rooms',
                'status' => [],
                'joins' => [['tbl_roomstype as rt', 't.fld_roomtype', 'rt.fld_id']],
                'selects' => ['rt.fld_roomtype as room_type_name'],
                'groups' => [
                    '_default' => 'Room', 'occupancy' => 'Inventory & Occupancy', 'rack' => 'Rack Rates (published)',
                    'contract' => 'Contract Rates (net to HotelGds)', 'details' => 'Description & Amenities', 'seo' => 'SEO',
                ],
                'fields' => [
                    ['name' => 'fld_image', 'label' => 'Room Photo', 'type' => 'image', 'required' => true, 'folder' => 'uploads/rooms_img', 'legacy_folder' => 'rooms_img', 'list' => true, 'group' => 'details'],
                    ['name' => 'fld_roomtype', 'label' => 'Room Type', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'room_type_name', 'sort_col' => 'rt.fld_roomtype',
                        'options_query' => ['table' => 'tbl_roomstype', 'value' => 'fld_id', 'label' => 'fld_roomtype', 'where' => ['fld_status' => 1]]],
                    ['name' => 'fld_child_policy', 'label' => 'Child Policy', 'type' => 'select', 'default' => 0, 'span' => 2,
                        'options' => fn () => DB::table('tbl_childpolcy')->where('fld_status', '1')->orderBy('fld_name')->pluck('fld_name', 'fld_id')->all()],
                    ['name' => 'fld_tot_room', 'label' => 'Total Rooms', 'type' => 'number', 'min' => 0, 'required' => true, 'list' => true, 'group' => 'occupancy'],
                    ['name' => 'fld_avail_room', 'label' => 'Rooms Available Online', 'type' => 'number', 'min' => 0, 'required' => true, 'list' => true, 'group' => 'occupancy'],
                    ['name' => 'fld_maxadult', 'label' => 'Max Adults', 'type' => 'number', 'min' => 1, 'required' => true, 'default' => 2, 'group' => 'occupancy'],
                    ['name' => 'fld_maxchild', 'label' => 'Max Children', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'occupancy'],
                    ['name' => 'fld_maxextraadult', 'label' => 'Max Extra Adults', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'occupancy'],
                    ['name' => 'fld_maxextrachild', 'label' => 'Max Extra Children', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'occupancy'],
                    ['name' => 'fld_rackrate_sing', 'label' => 'Single', 'type' => 'decimal', 'min' => 0, 'required' => true, 'list' => true, 'list_label' => 'Rack SGL', 'group' => 'rack'],
                    ['name' => 'fld_rackrate_doub', 'label' => 'Double', 'type' => 'decimal', 'min' => 0, 'required' => true, 'list' => true, 'list_label' => 'Rack DBL', 'group' => 'rack'],
                    ['name' => 'fld_rack_extra_adult_price', 'label' => 'Extra Adult', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'rack'],
                    ['name' => 'fld_rack_extra_child_price', 'label' => 'Extra Child', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'rack'],
                    ['name' => 'fld_cont_sing', 'label' => 'Single', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'contract'],
                    ['name' => 'fld_cont_doub', 'label' => 'Double', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'contract'],
                    ['name' => 'fld_cont_extra_adult_price', 'label' => 'Extra Adult', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'contract'],
                    ['name' => 'fld_cont_extra_child_price', 'label' => 'Extra Child', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'contract'],
                    ['name' => 'fld_cont_maxadult', 'label' => 'Max Adults', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'contract'],
                    ['name' => 'fld_cont_maxchild', 'label' => 'Max Children', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'contract'],
                    ['name' => 'fld_cont_maxextraadult', 'label' => 'Max Extra Adults', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'contract'],
                    ['name' => 'fld_cont_maxextrachild', 'label' => 'Max Extra Children', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'contract'],
                    ['name' => 'fld_description', 'label' => 'Room Description', 'type' => 'rich', 'required' => true, 'group' => 'details'],
                    ['name' => 'room_amenities', 'label' => 'Room Amenities', 'type' => 'multiselect', 'virtual' => true, 'group' => 'details',
                        'options' => fn () => DB::table('tbl_amenities_rooms')->where('fld_mid', '>', 0)->where('fld_status', 1)->orderBy('fld_name')->pluck('fld_name', 'fld_id')->all(),
                        'value' => fn ($record) => \App\Admin\Crud\Field::splitCsv(DB::table('tbl_room_amenities')->where('fld_roomid', $record->fld_id)->value('fld_amenities')),
                        'display' => function ($row) {
                            $ids = \App\Admin\Crud\Field::splitCsv(DB::table('tbl_room_amenities')->where('fld_roomid', $row->fld_id)->value('fld_amenities'));

                            return $ids ? e(DB::table('tbl_amenities_rooms')->whereIn('fld_id', $ids)->orderBy('fld_name')->pluck('fld_name')->implode(', ')) : '—';
                        }],
                    ...Defs::meta(),
                ],
                'search' => ['t.fld_id', 'rt.fld_roomtype'],
                'default_sort' => ['key' => 'room_type_name', 'dir' => 'asc'],
                'sortable' => ['room_type_name' => 'rt.fld_roomtype'],
                'unique' => [['cols' => ['fld_roomtype'], 'message' => 'This hotel already has a room of this type; edit that room instead.']],
                'validate' => function ($request) {
                    if ((int) $request->input('fld_avail_room') > (int) $request->input('fld_tot_room')) {
                        throw ValidationException::withMessages(['fld_avail_room' => 'Rooms available online cannot exceed total rooms.']);
                    }
                },
                'after_save' => function (int $id, array $data, $request, $existing, ParentContext $ctx) {
                    if (!$request->exists('room_amenities')) {
                        return;
                    }
                    $csv = implode(',', array_map('intval', array_filter((array) $request->input('room_amenities', []))));
                    DB::table('tbl_room_amenities')->updateOrInsert(['fld_roomid' => $id, 'fld_hotelid' => $ctx->id], ['fld_amenities' => $csv]);
                },
                'in_use' => [['table' => 'tbl_roominfo', 'col' => 'fld_roomid', 'label' => 'booking(s)']],
                'before_delete' => function ($row, ParentContext $ctx) {
                    DB::table('tbl_tariffs')->where('fld_hotelid', $ctx->id)->where('fld_roomtype', $row->fld_id)->delete();
                    DB::table('tbl_room_amenities')->where('fld_roomid', $row->fld_id)->delete();
                    DB::table('tbl_mghotel_room_special_rate')->where('fld_roomid', $row->fld_id)->delete();
                },
            ],

            // ------------------------------------------------------------ deals
            [
                'key' => 'hotel-deals', 'title' => 'Deals', 'singular' => 'Deal', 'table' => 'tbl_deals',
                'parent' => 'hotel', 'parent_col' => 'fld_hotelid', 'access' => 'deals',
                'status' => ['col' => 'fld_showstatus'],
                'joins' => [['tbl_roomstype as rt', 't.fld_roomtype', 'rt.fld_id'], ['tbl_deals_master as dm', 't.fld_dealtype', 'dm.fld_id']],
                'selects' => ['rt.fld_roomtype as room_type_name', 'dm.fld_description as deal_type_name',
                    DB::raw('ROUND(t.fld_rackrate_price * t.fld_tax_rack / 100 + t.fld_price_deal * t.fld_tax_sale / 100 + t.fld_tax_flat, 2) as total_tax')],
                'groups' => ['_default' => 'Deal', 'prices' => 'Prices (INR)', 'occupancy' => 'Occupancy', 'details' => 'Description', 'seo' => 'SEO'],
                'form_partial' => 'admin.crud.partials.deal-extras',
                'fields' => [
                    ['name' => 'fld_deal_name', 'label' => 'Deal Name', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_ranking', 'label' => 'Ranking', 'type' => 'number', 'min' => 0, 'max' => 100, 'default' => 0, 'list' => true, 'help' => '0–100; higher shows first.'],
                    ['name' => 'fld_roomtype', 'label' => 'Room Type', 'type' => 'select', 'required' => true, 'options' => $hotelRoomTypes, 'list' => true, 'display_col' => 'room_type_name',
                        'help' => 'Only room types this hotel has rooms for.'],
                    ['name' => 'fld_dealtype', 'label' => 'Deal Type', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'deal_type_name',
                        'options_query' => ['table' => 'tbl_deals_master', 'value' => 'fld_id', 'label' => 'fld_description', 'order' => 'fld_name']],
                    ['name' => 'fld_dealforid', 'label' => 'Deal For', 'type' => 'select', 'default' => 0,
                        'options_query' => ['table' => 'tbl_dealfor', 'value' => 'fld_id', 'label' => 'fld_dealfor']],
                    // legacy semantics: fld_todate holds the START date and fld_fromdate the END date
                    ['name' => 'fld_todate', 'label' => 'Valid From', 'type' => 'date', 'required' => true, 'list' => true],
                    ['name' => 'fld_fromdate', 'label' => 'Valid To', 'type' => 'date', 'required' => true, 'list' => true, 'after_field' => 'fld_todate'],
                    ['name' => 'fld_deal_plan', 'label' => 'Deal Plan', 'type' => 'select', 'default' => 0,
                        'options_query' => ['table' => 'tbl_map', 'value' => 'fld_id', 'label' => 'fld_name']],
                    ['name' => 'fld_price_deal', 'label' => 'Deal Price', 'type' => 'decimal', 'min' => 0, 'required' => true, 'list' => true, 'group' => 'prices'],
                    ['name' => 'fld_rackrate_price', 'label' => 'Rack Rate', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'list' => true, 'group' => 'prices'],
                    ['name' => 'total_tax', 'label' => 'Total Tax', 'virtual' => true, 'form' => false, 'list' => true, 'sort_col' => 'total_tax'],
                    ['name' => 'fld_extra_adult_price', 'label' => 'Extra Adult (deal)', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'prices'],
                    ['name' => 'fld_extra_child_price', 'label' => 'Extra Child (deal)', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'prices'],
                    ['name' => 'fld_rack_extra_adult_price', 'label' => 'Extra Adult (rack)', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'prices'],
                    ['name' => 'fld_rack_extra_child_price', 'label' => 'Extra Child (rack)', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'prices'],
                    ['name' => 'fld_maxadult', 'label' => 'Max Adults', 'type' => 'number', 'min' => 0, 'default' => 2, 'group' => 'occupancy'],
                    ['name' => 'fld_maxchild', 'label' => 'Max Children', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'occupancy'],
                    ['name' => 'fld_maxextraadult', 'label' => 'Max Extra Adults', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'occupancy'],
                    ['name' => 'fld_maxextrachild', 'label' => 'Max Extra Children', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'occupancy'],
                    ['name' => 'fld_notes', 'label' => 'Notes', 'type' => 'textarea', 'group' => 'details'],
                    ['name' => 'fld_description', 'label' => 'Deal Description', 'type' => 'rich', 'group' => 'details'],
                    ...Defs::meta(),
                ],
                'search' => ['t.fld_id', 't.fld_deal_name', 'rt.fld_roomtype'],
                'filters' => [
                    ['key' => 'valid', 'label' => 'Validity', 'col' => 't.fld_todate', 'options' => ['current' => 'Currently valid', 'upcoming' => 'Upcoming', 'expired' => 'Expired'],
                        'apply' => function ($q, $v) {
                            $today = now()->toDateString();
                            match ($v) {
                                'current' => $q->where('t.fld_todate', '<=', $today)->where('t.fld_fromdate', '>=', $today),
                                'upcoming' => $q->where('t.fld_todate', '>', $today),
                                'expired' => $q->where('t.fld_fromdate', '<', $today),
                                default => null,
                            };
                        }],
                ],
                'default_sort' => ['key' => 'fld_ranking', 'dir' => 'desc'],
                'after_save' => [self::class, 'saveDealExtras'],
                'before_delete' => function ($row) {
                    foreach (array_keys(self::DEAL_POLICY_TABLES) as $table) {
                        DB::table($table)->where('fld_dealid', $row->fld_id)->delete();
                    }
                    DB::table('tbl_taxinfodeal')->where('fld_DealId', $row->fld_id)->delete();
                },
            ],

            // ------------------------------------------------------------ policies
            [
                'key' => 'hotel-canc-policies', 'title' => 'Cancellation Policies', 'singular' => 'Cancellation Policy', 'table' => 'tbl_canc_policy',
                'parent' => 'hotel', 'parent_col' => 'fld_hotelid', 'access' => 'canc_policy',
                'status' => [],
                'joins' => [['tbl_roomstype as rt', 't.fld_room_type_id', 'rt.fld_id'], ['tbl_canc_rules as r1', 't.fld_rule1', 'r1.fld_id']],
                'selects' => [DB::raw("COALESCE(rt.fld_roomtype, 'All Room Types') as room_type_name"), 'r1.fld_name as rule1_name'],
                'fields' => [
                    ['name' => 'fld_room_type_id', 'label' => 'Room Type', 'type' => 'select', 'placeholder' => false, 'list' => true, 'display_col' => 'room_type_name', 'default' => '0',
                        'options' => fn (?ParentContext $ctx) => ['0' => 'All Room Types'] + ($ctx ? Defs::hotelRoomTypes($ctx->id) : [])],
                    ['name' => 'fld_from_date', 'label' => 'Valid From', 'type' => 'date', 'required' => true, 'list' => true],
                    ['name' => 'fld_to_date', 'label' => 'Valid To', 'type' => 'date', 'required' => true, 'list' => true, 'after_field' => 'fld_from_date'],
                    ['name' => 'fld_rule1', 'label' => 'Main Rule', 'type' => 'select', 'required' => true, 'span' => 'full', 'list' => true, 'display_col' => 'rule1_name',
                        'options_query' => ['table' => 'tbl_canc_rules', 'value' => 'fld_id', 'label' => 'fld_name', 'where' => ['fld_level' => 0, 'fld_status' => '1']]],
                    ...array_map(fn ($n) => ['name' => 'fld_rule'.$n, 'label' => 'Additional Rule '.($n - 1), 'type' => 'select', 'span' => 'full', 'default' => 0, 'placeholder' => '— None —',
                        'options_query' => ['table' => 'tbl_canc_rules', 'value' => 'fld_id', 'label' => 'fld_name', 'where' => ['fld_level' => 1, 'fld_status' => '1']]], [2, 3, 4]),
                    ['name' => 'fld_default', 'label' => 'Default policy for this hotel', 'type' => 'checkbox', 'list' => true, 'help' => 'Only one default per hotel.'],
                ],
                'search' => ['t.fld_id', 'rt.fld_roomtype', 'r1.fld_name'],
                'default_sort' => ['key' => 'fld_from_date', 'dir' => 'desc'],
                'unique' => [['cols' => ['fld_room_type_id', 'fld_from_date', 'fld_to_date'], 'message' => 'A policy for this room type and period already exists.']],
                'after_save' => $singleDefault('tbl_canc_policy'),
            ],
            [
                'key' => 'hotel-child-policies', 'title' => 'Child Policies', 'singular' => 'Child Policy', 'table' => 'tbl_hotel_child_policy',
                'parent' => 'hotel', 'parent_col' => 'fld_hotelid', 'access' => 'child_policy',
                'status' => [],
                'joins' => [['tbl_childpolcy as cp', 't.fld_rule1', 'cp.fld_id']],
                'selects' => ['cp.fld_name as rule_name'],
                'fields' => [
                    ['name' => 'fld_from_date', 'label' => 'Valid From', 'type' => 'date', 'required' => true, 'list' => true],
                    ['name' => 'fld_to_date', 'label' => 'Valid To', 'type' => 'date', 'required' => true, 'list' => true, 'after_field' => 'fld_from_date'],
                    ['name' => 'fld_default', 'label' => 'Default policy for this hotel', 'type' => 'checkbox', 'list' => true, 'help' => 'Only one default per hotel.'],
                    ['name' => 'fld_rule1', 'label' => 'Child Policy Rule', 'type' => 'select', 'required' => true, 'span' => 'full', 'list' => true, 'display_col' => 'rule_name',
                        'options' => fn () => DB::table('tbl_childpolcy')->where('fld_status', '1')->orderBy('fld_name')->pluck('fld_name', 'fld_id')->all()],
                ],
                'default_sort' => ['key' => 'fld_from_date', 'dir' => 'desc'],
                'unique' => [['cols' => ['fld_from_date', 'fld_to_date'], 'message' => 'A child policy for this period already exists.']],
                'after_save' => $singleDefault('tbl_hotel_child_policy'),
            ],

            // ------------------------------------------------------------ rates & promotions
            [
                'key' => 'hotel-special-rates', 'title' => 'Special Rates', 'singular' => 'Special Rate', 'table' => 'tbl_mghotel_room_special_rate',
                'parent' => 'hotel', 'parent_col' => 'fld_hotelid', 'access' => 'tariffs',
                'description' => 'Date-bound special prices per room that override the normal tariff.',
                'status' => ['on' => 1, 'off' => 0],
                'joins' => [['tbl_mghotel_roomstype as hr', 't.fld_roomid', 'hr.fld_id'], ['tbl_roomstype as rt', 'hr.fld_roomtype', 'rt.fld_id']],
                'selects' => ['rt.fld_roomtype as room_name'],
                'groups' => ['_default' => 'Room & Period', 'special' => 'Special Rates', 'rack' => 'Rack Rates'],
                'fields' => [
                    ['name' => 'fld_roomid', 'label' => 'Room', 'type' => 'select', 'required' => true, 'options' => $hotelRooms, 'list' => true, 'display_col' => 'room_name'],
                    ['name' => 'fld_startdate', 'label' => 'Start Date', 'type' => 'date', 'required' => true, 'list' => true],
                    ['name' => 'fld_enddate', 'label' => 'End Date', 'type' => 'date', 'required' => true, 'list' => true, 'after_field' => 'fld_startdate'],
                    // column names are historical; the mapping below matches the legacy admin and the website
                    ['name' => 'fld_specialadult', 'label' => 'Single', 'type' => 'decimal', 'min' => 0, 'required' => true, 'group' => 'special', 'list' => true, 'list_label' => 'Special SGL'],
                    ['name' => 'fld_specialchild', 'label' => 'Double', 'type' => 'decimal', 'min' => 0, 'required' => true, 'group' => 'special', 'list' => true, 'list_label' => 'Special DBL'],
                    ['name' => 'fld_specialadult_new', 'label' => 'Extra Adult', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'special'],
                    ['name' => 'fld_specialchild_new', 'label' => 'Extra Child', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'special'],
                    ['name' => 'fld_rackadult_new', 'label' => 'Single', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'rack'],
                    ['name' => 'fld_rackchild_new', 'label' => 'Double', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'rack'],
                    ['name' => 'fld_rackadult', 'label' => 'Extra Adult', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'rack'],
                    ['name' => 'fld_rackchild', 'label' => 'Extra Child', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'group' => 'rack'],
                ],
                'search' => ['t.fld_id', 'rt.fld_roomtype'],
                'filters' => [['key' => 'dates', 'label' => 'Start date', 'col' => 't.fld_startdate', 'type' => 'date_range']],
                'default_sort' => ['key' => 'fld_startdate', 'dir' => 'desc'],
                'unique' => [['cols' => ['fld_roomid', 'fld_startdate', 'fld_enddate'], 'message' => 'A special rate for this room and period already exists.']],
            ],
            self::promoPrice(true),
            self::promoPrice(false),
            self::promoInventory(true),
            self::promoInventory(false),

            // ------------------------------------------------------------ content
            [
                'key' => 'hotel-restaurants', 'title' => 'Restaurant', 'singular' => 'Restaurant', 'table' => 'tbl_restaurants',
                'parent' => 'hotel', 'parent_col' => 'fld_hotelid', 'access' => 'restaurant',
                'description' => 'One restaurant / dining write-up per hotel.',
                'fields' => [
                    ['name' => 'fld_image', 'label' => 'Image', 'type' => 'image', 'folder' => 'uploads/restaurant', 'legacy_folder' => 'restaurant', 'list' => true],
                    ['name' => 'fld_title', 'label' => 'Title', 'required' => true, 'list' => true, 'span' => 'full'],
                    ['name' => 'fld_facilities', 'label' => 'Facilities', 'type' => 'multiselect', 'options' => fn () => Defs::facilities(), 'list' => true, 'maxlength' => 250],
                    ['name' => 'fld_description', 'label' => 'Description', 'type' => 'rich'],
                    ...Defs::meta(),
                ],
                'validate' => function ($request, $record, ParentContext $ctx) {
                    $csv = implode(',', (array) $request->input('fld_facilities', []));
                    if (strlen($csv) > 250) {
                        throw ValidationException::withMessages(['fld_facilities' => 'Too many facilities selected (the list is limited to 250 characters).']);
                    }
                    if (!$record && DB::table('tbl_restaurants')->where('fld_hotelid', $ctx->id)->exists()) {
                        throw ValidationException::withMessages(['fld_title' => 'This hotel already has a restaurant record. Edit the existing one instead.']);
                    }
                },
                'can' => ['create', 'edit', 'view', 'delete'],
            ],
            [
                'key' => 'hotel-photos', 'title' => 'Photo Gallery', 'singular' => 'Photo', 'table' => 'tbl_photogallery',
                'parent' => 'hotel', 'parent_col' => 'fld_hotelid', 'access' => 'photos',
                'fields' => [
                    ['name' => 'fld_bigimage', 'label' => 'Photo', 'type' => 'image', 'required' => true, 'folder' => 'uploads/photo_gallery', 'legacy_folder' => 'photo_gallery/original', 'list' => true],
                    ['name' => 'fld_title', 'label' => 'Title', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_sort_order', 'label' => 'Sort Order', 'type' => 'number', 'min' => 0, 'default' => 0, 'list' => true],
                    ['name' => 'fld_default_value', 'label' => 'Cover photo', 'type' => 'checkbox', 'list' => true, 'help' => 'Only one cover photo per hotel.'],
                    ...Defs::meta(),
                ],
                'default_sort' => ['key' => 'fld_sort_order', 'dir' => 'asc'],
                'before_save' => function (array $data) {
                    if (array_key_exists('fld_bigimage', $data)) {
                        $data['fld_smimage'] = $data['fld_bigimage'];
                    }

                    return $data;
                },
                'after_save' => function (int $id, array $data, $request, $existing, ParentContext $ctx) {
                    if ((int) ($data['fld_default_value'] ?? 0) === 1) {
                        DB::table('tbl_photogallery')->where('fld_hotelid', $ctx->id)->where('fld_id', '!=', $id)->update(['fld_default_value' => 0]);
                    }
                },
            ],
            [
                'key' => 'hotel-accounts', 'title' => 'Bank Accounts', 'singular' => 'Bank Account', 'table' => 'tbl_hotel_account',
                'parent' => 'hotel', 'parent_col' => 'fld_hotel_id', 'access' => 'any',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_com_name', 'label' => 'Account Holder / Company', 'required' => true, 'list' => true],
                    ['name' => 'fld_bank_name', 'label' => 'Bank', 'required' => true, 'list' => true],
                    ['name' => 'fld_ac_no', 'label' => 'Account Number', 'required' => true, 'list' => true, 'rules' => ['regex:/^[0-9A-Za-z -]+$/']],
                    ['name' => 'fld_ifsc_code', 'label' => 'IFSC Code', 'required' => true, 'list' => true, 'rules' => ['regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'], 'help' => 'Format: ABCD0123456'],
                    ['name' => 'fld_swift_code', 'label' => 'SWIFT Code', 'rules' => ['nullable', 'regex:/^[A-Za-z0-9]{8}([A-Za-z0-9]{3})?$/']],
                    ['name' => 'fld_branch_add', 'label' => 'Branch Address', 'type' => 'textarea', 'required' => true],
                ],
                'before_save' => function (array $data) {
                    foreach (['fld_ifsc_code', 'fld_swift_code'] as $c) {
                        if (isset($data[$c])) {
                            $data[$c] = strtoupper((string) $data[$c]);
                        }
                    }

                    return $data;
                },
                'unique' => [['cols' => ['fld_ac_no'], 'message' => 'This account number is already saved for this hotel.']],
            ],
            [
                'key' => 'testimonials', 'title' => 'Testimonials', 'singular' => 'Testimonial', 'table' => 'tbl_testimonial',
                'parent' => 'hotel', 'parent_col' => 'fld_hotel_id', 'access' => 'any',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_image', 'label' => 'Photo', 'type' => 'image', 'folder' => 'uploads/testimonial_img', 'legacy_folder' => 'testimonial_img', 'list' => true],
                    ['name' => 'fld_name', 'label' => 'Guest Name', 'required' => true, 'list' => true],
                    ['name' => 'fld_title', 'label' => 'Title', 'required' => true, 'list' => true],
                    ['name' => 'fld_date', 'label' => 'Date', 'type' => 'date', 'required' => true, 'list' => true, 'default' => fn () => now()->toDateString()],
                    ['name' => 'fld_description', 'label' => 'Testimonial', 'type' => 'rich', 'required' => true],
                ],
                'default_sort' => ['key' => 'fld_date', 'dir' => 'desc'],
            ],
        ];
    }

    /** Hotel-scoped (editable) or global (cross-hotel overview) promotional prices. */
    private static function promoPrice(bool $scoped): array
    {
        $def = [
            'key' => $scoped ? 'hotel-promo-prices' : 'promo-prices',
            'title' => 'Promotional Prices', 'singular' => 'Promotional Price', 'table' => 'tbl_promotionalprice',
            'status' => ['on' => 1, 'off' => 0],
            'joins' => [['tbl_roomstype as rt', 't.fld_roomtype', 'rt.fld_id'], ['tbl_hotel_info as h', 't.fld_hotelid', 'h.fld_id']],
            'selects' => ['rt.fld_roomtype as room_type_name', 'h.fld_hotelname as hotel_name'],
            'groups' => ['_default' => 'Promotion', 'seo' => 'SEO'],
            'fields' => [
                ['name' => 'fld_hotelid', 'label' => 'Hotel', 'form' => false, 'list' => !$scoped, 'display_col' => 'hotel_name', 'sort_col' => 'h.fld_hotelname'],
                ['name' => 'fld_roomtype', 'label' => 'Room Type', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'room_type_name',
                    'options' => fn (?ParentContext $ctx) => $ctx ? Defs::hotelRoomTypes($ctx->id) : []],
                ['name' => 'fld_startdate', 'label' => 'Start Date', 'type' => 'date', 'required' => true, 'list' => true],
                ['name' => 'fld_enddate', 'label' => 'End Date', 'type' => 'date', 'required' => true, 'list' => true, 'after_field' => 'fld_startdate'],
                ['name' => 'fld_price', 'label' => 'Promo Price', 'type' => 'decimal', 'min' => 0, 'required' => true, 'list' => true],
                ['name' => 'fld_dprice', 'label' => 'Discounted Price', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'list' => true],
                ['name' => 'fld_tax', 'label' => 'Tax (%)', 'type' => 'decimal', 'min' => 0, 'max' => 100, 'default' => 0],
                ['name' => 'fld_exadultsprice', 'label' => 'Extra Adult', 'type' => 'decimal', 'min' => 0, 'default' => 0],
                ['name' => 'fld_exchildrenprice', 'label' => 'Extra Child', 'type' => 'decimal', 'min' => 0, 'default' => 0],
                ...Defs::meta(),
            ],
            'search' => ['t.fld_id', 'rt.fld_roomtype', 'h.fld_hotelname'],
            'filters' => [['key' => 'dates', 'label' => 'Start date', 'col' => 't.fld_startdate', 'type' => 'date_range']],
            'default_sort' => ['key' => 'fld_startdate', 'dir' => 'desc'],
            'unique' => [['cols' => ['fld_roomtype', 'fld_startdate', 'fld_enddate'], 'message' => 'A promotional price for this room type and period already exists.']],
        ];

        return self::scopeVariant($def, $scoped, 'promo_price');
    }

    private static function promoInventory(bool $scoped): array
    {
        $def = [
            'key' => $scoped ? 'hotel-promo-inventory' : 'promo-inventory',
            'title' => 'Promotional Inventory', 'singular' => 'Promotional Inventory', 'table' => 'tbl_promotionalinv',
            'status' => ['on' => 1, 'off' => 0],
            'joins' => [['tbl_roomstype as rt', 't.fld_roomtype', 'rt.fld_id'], ['tbl_hotel_info as h', 't.fld_hotelid', 'h.fld_id']],
            'selects' => ['rt.fld_roomtype as room_type_name', 'h.fld_hotelname as hotel_name'],
            'groups' => ['_default' => 'Promotion', 'seo' => 'SEO'],
            'fields' => [
                ['name' => 'fld_hotelid', 'label' => 'Hotel', 'form' => false, 'list' => !$scoped, 'display_col' => 'hotel_name', 'sort_col' => 'h.fld_hotelname'],
                ['name' => 'fld_roomtype', 'label' => 'Room Type', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'room_type_name',
                    'options' => fn (?ParentContext $ctx) => $ctx ? Defs::hotelRoomTypes($ctx->id) : []],
                ['name' => 'fld_rooms', 'label' => 'Rooms', 'type' => 'number', 'min' => 1, 'required' => true, 'list' => true],
                ['name' => 'fld_startdate', 'label' => 'Start Date', 'type' => 'date', 'required' => true, 'list' => true],
                ['name' => 'fld_enddate', 'label' => 'End Date', 'type' => 'date', 'required' => true, 'list' => true, 'after_field' => 'fld_startdate'],
                ...Defs::meta(),
            ],
            'search' => ['t.fld_id', 'rt.fld_roomtype', 'h.fld_hotelname'],
            'filters' => [['key' => 'dates', 'label' => 'Start date', 'col' => 't.fld_startdate', 'type' => 'date_range']],
            'default_sort' => ['key' => 'fld_startdate', 'dir' => 'desc'],
            'unique' => [['cols' => ['fld_roomtype', 'fld_startdate', 'fld_enddate'], 'message' => 'Promotional inventory for this room type and period already exists.']],
        ];

        return self::scopeVariant($def, $scoped, 'promo_inv');
    }

    /**
     * Hotel-scoped variant: full CRUD for one hotel. Global variant: super-admin overview across hotels,
     * where adding/editing happens in the hotel's workspace (room types depend on the hotel).
     */
    private static function scopeVariant(array $def, bool $scoped, string $permission): array
    {
        if ($scoped) {
            return $def + ['parent' => 'hotel', 'parent_col' => 'fld_hotelid', 'access' => $permission];
        }
        $scopedKey = 'hotel-'.$def['key'];

        return array_merge($def, [
            'access' => 'super',
            'can' => ['view', 'delete', 'export', 'bulk', 'toggle'],
            'description' => 'All hotels. To add or edit, open the hotel’s workspace (room types depend on the hotel).',
            'filters' => [
                ['key' => 'hotel', 'label' => 'Hotel ID', 'col' => 't.fld_hotelid', 'type' => 'text', 'apply' => fn ($q, $v) => $q->where('t.fld_hotelid', (int) $v)],
                ['key' => 'dates', 'label' => 'Start date', 'col' => 't.fld_startdate', 'type' => 'date_range'],
            ],
            // Rows whose hotel was deleted (orphans in legacy data) can only be viewed or deleted here.
            'row_actions' => fn ($row) => ($row->hotel_name ?? null) === null ? [] : [[
                'label' => 'Edit in hotel workspace', 'icon' => 'pencil',
                'url' => route('admin.hotel.res.edit', ['hotelId' => $row->fld_hotelid, 'resource' => $scopedKey, 'id' => $row->fld_id]),
            ]],
            'page_actions' => fn () => [],
        ]);
    }

    /** Deal taxes (tbl_taxinfodeal + aggregates on the deal) and the six policy lists. */
    public static function saveDealExtras(int $id, array $data, $request, ?object $existing, ParentContext $ctx): void
    {
        // ---- taxes
        if ($request->has('taxes')) {
            $rows = [];
            $rack = $sale = $flat = 0.0;
            foreach ((array) $request->input('taxes', []) as $taxId => $t) {
                $pct = max(0, (float) ($t['pct'] ?? 0));
                $amt = max(0, (float) ($t['flat'] ?? 0));
                if ($pct == 0 && $amt == 0) {
                    continue;
                }
                $applied = ($t['applied'] ?? '0') === '1' ? '1' : '0';
                $rows[] = ['fld_DealId' => $id, 'fld_HotelId' => $ctx->id, 'fld_TaxId' => (int) $taxId, 'fld_Percentage' => $pct, 'fld_FlatAmount' => $amt, 'fld_Applied' => $applied];
                $applied === '1' ? $sale += $pct : $rack += $pct;
                $flat += $amt;
            }

            if ($existing) {
                $old = DB::table('tbl_taxinfodeal')->where('fld_DealId', $id)->get();
                foreach ($old as $o) {
                    DB::table('tbl_taxhistorydeals')->insert([
                        'fld_DealId' => $id, 'fld_HotelId' => $ctx->id, 'fld_TaxId' => $o->fld_TaxId,
                        'fld_Percentage' => $o->fld_Percentage, 'fld_FlatAmount' => $o->fld_FlatAmount,
                        'fld_Applied' => $o->fld_Applied, 'fld_date' => now()->toDateString(),
                    ]);
                }
            }
            DB::table('tbl_taxinfodeal')->where('fld_DealId', $id)->delete();
            if ($rows) {
                DB::table('tbl_taxinfodeal')->insert($rows);
            }
            DB::table('tbl_deals')->where('fld_id', $id)->update(['fld_tax_rack' => $rack, 'fld_tax_sale' => $sale, 'fld_tax_flat' => $flat]);
        }

        // ---- policies: one item per line
        foreach (self::DEAL_POLICY_TABLES as $table => $label) {
            if (!$request->has('policies.'.$table)) {
                continue;
            }
            $items = array_values(array_unique(array_filter(array_map(
                fn ($l) => mb_substr(trim($l), 0, 350),
                preg_split('/\r\n|\r|\n/', (string) $request->input('policies.'.$table, ''))
            ), fn ($l) => $l !== '')));
            DB::table($table)->where('fld_dealid', $id)->delete();
            foreach ($items as $item) {
                DB::table($table)->insert(['fld_dealid' => $id, 'fld_hotelid' => $ctx->id, 'fld_name' => $item, 'fld_status' => '1']);
            }
        }
    }
}
