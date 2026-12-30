<?php

namespace App\Admin\Crud\Definitions;

use Illuminate\Support\Facades\DB;

/**
 * Global lookup tables ("Masters & Rules") managed by the super admin.
 */
class Masters
{
    /** Order and labels used for the sidebar. */
    public const MENU = [
        'room-types' => ['Room Types', 'squares'],
        'room-amenities' => ['Room Amenities', 'check-circle'],
        'rate-types' => ['Rate Types / Meal Plans', 'chart'],
        'amenities' => ['Hotel Amenities', 'sparkles'],
        'hotel-types' => ['Hotel Types', 'building'],
        'parent-hotels' => ['Parent Hotels / Chains', 'briefcase'],
        'deal-types' => ['Deal Types (Nights)', 'tag'],
        'deal-for' => ['Deal For', 'users'],
        'maps' => ['Deal Plans', 'map'],
        'cancellation-rules' => ['Cancellation Rules', 'document'],
        'child-policy-rules' => ['Child Policy Rules', 'users'],
        'inclusions' => ['Inclusions', 'list'],
        'venue-types' => ['Venue Types', 'building'],
        'function-types' => ['Function Types', 'calendar'],
        'meeting-layouts' => ['Meeting Layouts', 'squares'],
    ];

    public static function definitions(): array
    {
        return [
            [
                'key' => 'room-types', 'title' => 'Room Types', 'singular' => 'Room Type', 'table' => 'tbl_roomstype',
                'description' => 'Master list of room categories that hotels pick from when adding rooms.',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_roomtype', 'label' => 'Room Type', 'required' => true, 'list' => true],
                ],
                'default_sort' => ['key' => 'fld_roomtype', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_roomtype']]],
                'in_use' => [
                    ['table' => 'tbl_mghotel_roomstype', 'col' => 'fld_roomtype', 'label' => 'hotel room(s)'],
                    ['table' => 'tbl_deals', 'col' => 'fld_roomtype', 'label' => 'deal(s)'],
                ],
            ],
            [
                'key' => 'room-amenities', 'title' => 'Room Amenities', 'singular' => 'Room Amenity', 'table' => 'tbl_amenities_rooms',
                'description' => 'Amenities that can be ticked for each hotel room.',
                'status' => [],
                'scope' => fn ($q) => $q->where('t.fld_mid', '>', 0),
                'insert_defaults' => ['fld_mid' => 1],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Amenity', 'required' => true, 'list' => true],
                ],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [['table' => 'tbl_room_amenities', 'col' => 'fld_amenities', 'mode' => 'csv', 'label' => 'room(s)']],
            ],
            [
                'key' => 'rate-types', 'title' => 'Rate Types', 'singular' => 'Rate Type', 'table' => 'tbl_ratetype',
                'description' => 'Meal plans / rate types (EP, CP, MAP…). Sort order controls the column order of tariff grids.',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_catrate', 'label' => 'Rate Type', 'required' => true, 'list' => true],
                    ['name' => 'fld_sortinord', 'label' => 'Sort Order', 'type' => 'number', 'min' => 0, 'list' => true, 'default' => 0],
                    ['name' => 'fld_description', 'label' => 'Description', 'type' => 'rich'],
                ],
                'default_sort' => ['key' => 'fld_sortinord', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_catrate']]],
                'in_use' => [['table' => 'tbl_tariffs', 'col' => 'fld_type', 'label' => 'tariff row(s)']],
            ],
            [
                'key' => 'amenities', 'title' => 'Hotel Amenities', 'singular' => 'Amenity', 'table' => 'tbl_amenities',
                'description' => 'Hotel-level amenities with their enabled / disabled icons. Default amenities are pre-ticked for new hotels.',
                'status' => [],
                // id 1 is the hidden root every amenity hangs from
                'scope' => fn ($q) => $q->where('t.fld_id', '!=', 1),
                'insert_defaults' => ['fld_mid' => 1],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Amenity', 'required' => true, 'list' => true],
                    ['name' => 'fld_default', 'label' => 'Default amenity', 'type' => 'checkbox', 'list' => true, 'help' => 'Pre-selected for every new hotel.'],
                    ['name' => 'fld_image', 'label' => 'Icon (enabled)', 'type' => 'image', 'folder' => 'uploads/amenities', 'legacy_folder' => 'amenties icon', 'list' => true, 'span' => 1],
                    ['name' => 'fld_image_disa', 'label' => 'Icon (disabled)', 'type' => 'image', 'folder' => 'uploads/amenities', 'legacy_folder' => 'amenties icon/disable', 'span' => 1],
                ],
                'filters' => [['key' => 'default', 'label' => 'Default', 'col' => 't.fld_default', 'options' => ['1' => 'Default', '0' => 'Optional']]],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [['table' => 'tbl_hotel_amenities', 'col' => 'fld_amenities', 'mode' => 'csv', 'label' => 'hotel(s)']],
            ],
            [
                'key' => 'hotel-types', 'title' => 'Hotel Types', 'singular' => 'Hotel Type', 'table' => 'tbl_hoteltype',
                'status' => [],
                'fields' => [['name' => 'fld_name', 'label' => 'Hotel Type', 'required' => true, 'list' => true]],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [['table' => 'tbl_hotel_info', 'col' => 'fld_hoteltype', 'mode' => 'csv', 'label' => 'hotel(s)']],
            ],
            [
                'key' => 'parent-hotels', 'title' => 'Parent Hotels', 'singular' => 'Parent Hotel', 'table' => 'tbl_parenthotel',
                'description' => 'Hotel chains / groups. A parent login can manage every hotel linked to its parent.',
                'status' => [],
                'selects' => [DB::raw('(select count(*) from tbl_hotel_info h where h.fld_parentid = t.fld_id) as hotels_count')],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Parent / Chain Name', 'required' => true, 'list' => true],
                    ['name' => 'hotels_count', 'label' => 'Hotels', 'virtual' => true, 'form' => false, 'list' => true, 'sort_col' => 'hotels_count'],
                ],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [
                    ['table' => 'tbl_hotel_info', 'col' => 'fld_parentid', 'label' => 'hotel(s)'],
                    ['table' => 'tbl_login_detail', 'col' => 'fld_parent_id', 'label' => 'login(s)'],
                ],
            ],
            [
                'key' => 'deal-types', 'title' => 'Deal Types', 'singular' => 'Deal Type', 'table' => 'tbl_deals_master',
                'description' => 'Package length of a deal. The label is generated automatically, e.g. “2 Night(s) + 3 Day(s)”.',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Number of Nights', 'type' => 'number', 'min' => 1, 'max' => 60, 'required' => true, 'list' => true],
                    ['name' => 'fld_description', 'label' => 'Label', 'form' => false, 'list' => true],
                ],
                'before_save' => function (array $data) {
                    $n = (int) ($data['fld_name'] ?? 0);
                    $data['fld_description'] = $n.' Night(s) + '.($n + 1).' Day(s)';

                    return $data;
                },
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name'], 'message' => 'A deal type with this number of nights already exists.']],
                'in_use' => [['table' => 'tbl_deals', 'col' => 'fld_dealtype', 'label' => 'deal(s)']],
            ],
            [
                'key' => 'deal-for', 'title' => 'Deal For', 'singular' => 'Deal For', 'table' => 'tbl_dealfor',
                'description' => 'Audience a deal is targeted at (Honeymoon, Family, Corporate…).',
                'status' => [],
                'fields' => [['name' => 'fld_dealfor', 'label' => 'Deal For', 'required' => true, 'list' => true]],
                'default_sort' => ['key' => 'fld_dealfor', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_dealfor']]],
                'in_use' => [['table' => 'tbl_deals', 'col' => 'fld_dealforid', 'label' => 'deal(s)']],
            ],
            [
                'key' => 'maps', 'title' => 'Deal Plans', 'singular' => 'Deal Plan', 'table' => 'tbl_map',
                'description' => 'Plans (MAP, AP…) offered with deals.',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Plan', 'required' => true, 'list' => true],
                    ['name' => 'fld_description', 'label' => 'Description', 'type' => 'textarea', 'list' => true],
                ],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [['table' => 'tbl_deals', 'col' => 'fld_deal_plan', 'label' => 'deal(s)']],
            ],
            [
                'key' => 'cancellation-rules', 'title' => 'Cancellation Rules', 'singular' => 'Cancellation Rule', 'table' => 'tbl_canc_rules',
                'description' => 'Rules used by hotel cancellation policies. Level 0 rules are the main rule; level 1 rules are the additional rules 2–4.',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Rule', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_level', 'label' => 'Level', 'type' => 'select', 'required' => true, 'options' => ['0' => 'Level 0 – main rule', '1' => 'Level 1 – additional rule'], 'list' => true, 'default' => '0'],
                    ['name' => 'fld_description', 'label' => 'Description', 'type' => 'rich'],
                ],
                'filters' => [['key' => 'level', 'label' => 'Level', 'col' => 't.fld_level', 'options' => ['0' => 'Level 0', '1' => 'Level 1']]],
                'default_sort' => ['key' => 'fld_level', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [
                    ['table' => 'tbl_canc_policy', 'col' => 'fld_rule1', 'label' => 'cancellation polic(ies)'],
                    ['table' => 'tbl_canc_policy', 'col' => 'fld_rule2', 'label' => 'cancellation polic(ies)'],
                    ['table' => 'tbl_canc_policy', 'col' => 'fld_rule3', 'label' => 'cancellation polic(ies)'],
                    ['table' => 'tbl_canc_policy', 'col' => 'fld_rule4', 'label' => 'cancellation polic(ies)'],
                ],
            ],
            [
                'key' => 'child-policy-rules', 'title' => 'Child Policy Rules', 'singular' => 'Child Policy Rule', 'table' => 'tbl_childpolcy',
                'description' => 'Child policy texts hotels attach to rooms. One rule can be marked as the default.',
                'status' => [],
                'scope' => fn ($q) => $q->where(fn ($w) => $w->whereNull('t.fld_hotelid')->orWhere('t.fld_hotelid', 0)),
                'insert_defaults' => ['fld_hotelid' => 0],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Rule', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_default', 'label' => 'Default rule', 'type' => 'checkbox', 'list' => true, 'help' => 'Only one rule can be the default; ticking this clears the others.'],
                    ['name' => 'fld_description', 'label' => 'Description', 'type' => 'rich'],
                ],
                'after_save' => function (int $id, array $data) {
                    if ((string) ($data['fld_default'] ?? '0') === '1') {
                        DB::table('tbl_childpolcy')->where('fld_id', '!=', $id)->where(fn ($w) => $w->whereNull('fld_hotelid')->orWhere('fld_hotelid', 0))->update(['fld_default' => 0]);
                    }
                },
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [
                    ['table' => 'tbl_mghotel_roomstype', 'col' => 'fld_child_policy', 'label' => 'room(s)'],
                    ['table' => 'tbl_hotel_child_policy', 'col' => 'fld_rule1', 'label' => 'hotel child polic(ies)'],
                ],
            ],
            [
                'key' => 'inclusions', 'title' => 'Inclusions', 'singular' => 'Inclusion', 'table' => 'tbl_inclusion',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Inclusion', 'required' => true, 'list' => true],
                    ['name' => 'fld_description', 'label' => 'Description', 'type' => 'textarea', 'list' => true],
                ],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
            ],
            [
                'key' => 'venue-types', 'title' => 'Venue Types', 'singular' => 'Venue Type', 'table' => 'tbl_venue_type',
                'status' => [],
                'fields' => [['name' => 'fld_name', 'label' => 'Venue Type', 'required' => true, 'list' => true]],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [['table' => 'tbl_events', 'col' => 'fld_venuetype', 'mode' => 'csv', 'label' => 'event(s)']],
            ],
            [
                'key' => 'function-types', 'title' => 'Function Types', 'singular' => 'Function Type', 'table' => 'tbl_function_type',
                'status' => [],
                'fields' => [['name' => 'fld_name', 'label' => 'Function Type', 'required' => true, 'list' => true]],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [['table' => 'tbl_events', 'col' => 'fld_functiontype', 'mode' => 'csv', 'label' => 'event(s)']],
            ],
            [
                'key' => 'meeting-layouts', 'title' => 'Meeting Layouts', 'singular' => 'Meeting Layout', 'table' => 'tbl_meeting_layout',
                'description' => 'Seating layouts (theatre, boardroom…) used by events and banquets.',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Layout', 'required' => true, 'list' => true],
                    ['name' => 'fld_image', 'label' => 'Layout Image', 'type' => 'image', 'folder' => 'uploads/meeting_layout', 'legacy_folder' => 'meeting_layout', 'list' => true],
                ],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [['table' => 'tbl_meeting_layout_detail', 'col' => 'fld_meetingid', 'label' => 'event layout(s)']],
            ],
            [
                'key' => 'currencies', 'title' => 'Currencies', 'singular' => 'Currency', 'table' => 'tbl_currencies', 'pk' => 'id',
                'description' => 'Exchange rates are maintained manually. Rates are relative to INR.',
                'status' => [],
                'fields' => [
                    ['name' => 'code', 'label' => 'Code', 'required' => true, 'list' => true, 'placeholder' => 'USD', 'rules' => ['alpha', 'size:3']],
                    ['name' => 'description', 'label' => 'Currency Name', 'required' => true, 'list' => true],
                    ['name' => 'rate', 'label' => 'Rate', 'type' => 'decimal', 'step' => '0.0001', 'min' => 0, 'required' => true, 'list' => true],
                    ['name' => 'fld_order', 'label' => 'Display Order', 'type' => 'number', 'min' => 0, 'list' => true, 'default' => 0],
                ],
                'before_save' => function (array $data) {
                    $data['code'] = strtoupper((string) ($data['code'] ?? ''));

                    return $data;
                },
                'default_sort' => ['key' => 'fld_order', 'dir' => 'asc'],
                'unique' => [['cols' => ['code'], 'message' => 'This currency code already exists.']],
            ],
            [
                'key' => 'feedback', 'title' => 'Customer Feedback', 'singular' => 'Feedback', 'table' => 'tbl_feedback',
                'description' => 'Feedback submitted from the website contact form.',
                'can' => ['view', 'delete', 'export', 'bulk'],
                'joins' => [['tbl_country as co', 't.fld_country', 'co.fld_id']],
                'selects' => ['co.fld_country_name as country_name'],
                'search' => ['t.fld_id', 't.fld_name', 't.fld_email', 't.fld_phone', 't.fld_city', 't.fld_feedback'],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Name', 'list' => true],
                    ['name' => 'fld_email', 'label' => 'Email', 'type' => 'email', 'list' => true],
                    ['name' => 'fld_phone', 'label' => 'Phone', 'list' => true],
                    ['name' => 'fld_city', 'label' => 'City', 'list' => true],
                    ['name' => 'fld_state', 'label' => 'State'],
                    ['name' => 'fld_country', 'label' => 'Country', 'display_col' => 'country_name'],
                    ['name' => 'fld_zipcode', 'label' => 'Zip Code'],
                    ['name' => 'fld_feedback', 'label' => 'Feedback', 'type' => 'textarea', 'list' => true],
                    ['name' => 'fld_feedbackdate', 'label' => 'Date', 'type' => 'date', 'list' => true],
                    // Exact page the enquiry form was submitted from (added by the 2026_12_24 migration; older rows show "—").
                    ['name' => 'fld_source_url', 'label' => 'Source Page URL', 'list' => true,
                        'display' => function ($row) {
                            $url = trim((string) ($row->fld_source_url ?? ''));
                            if ($url === '' || !preg_match('#^https?://#i', $url)) {
                                return '—';
                            }

                            return '<a class="text-blue-600 hover:underline break-all" target="_blank" rel="noopener noreferrer" href="'
                                .e($url).'">'.e($url).'</a>';
                        }],
                ],
                'filters' => [['key' => 'date', 'label' => 'Date', 'col' => 't.fld_feedbackdate', 'type' => 'date_range']],
            ],
            [
                'key' => 'enquiries', 'title' => 'Enquiries', 'singular' => 'Enquiry', 'table' => 'enquiry', 'pk' => 'id',
                'description' => 'Hotel enquiries received from customers.',
                'can' => ['view', 'delete', 'export', 'bulk'],
                'joins' => [['tbl_city as ci', 't.city_id', 'ci.fld_id']],
                'selects' => ['ci.fld_city as city_name'],
                'search' => ['t.id', 't.guest_name', 't.mobile', 't.email', 't.refer_hotel', 't.hotel_query'],
                'fields' => [
                    ['name' => 'query_date', 'label' => 'Enquiry Date', 'type' => 'date', 'list' => true],
                    ['name' => 'guest_name', 'label' => 'Guest', 'list' => true],
                    ['name' => 'mobile', 'label' => 'Mobile', 'list' => true],
                    ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
                    ['name' => 'city_id', 'label' => 'City', 'display_col' => 'city_name', 'list' => true],
                    ['name' => 'chk_in', 'label' => 'Check-in', 'type' => 'date', 'list' => true],
                    ['name' => 'chk_out', 'label' => 'Check-out', 'type' => 'date'],
                    ['name' => 'adult', 'label' => 'Adults', 'type' => 'number'],
                    ['name' => 'children', 'label' => 'Children', 'type' => 'number'],
                    ['name' => 'total_room', 'label' => 'Rooms', 'type' => 'number'],
                    ['name' => 'budget', 'label' => 'Budget', 'type' => 'decimal'],
                    ['name' => 'refer_hotel', 'label' => 'Referred Hotel'],
                    ['name' => 'hotel_query', 'label' => 'Query', 'type' => 'textarea'],
                    ['name' => 'remarks', 'label' => 'Remarks', 'type' => 'textarea'],
                    ['name' => 'reply_date', 'label' => 'Reply Date', 'type' => 'date'],
                    ['name' => 'confirmation_date', 'label' => 'Confirmation Date', 'type' => 'date'],
                ],
                'filters' => [['key' => 'date', 'label' => 'Enquiry date', 'col' => 't.query_date', 'type' => 'date_range']],
                'sortable' => ['query_date' => 't.query_date'],
                'default_sort' => ['key' => 'id', 'dir' => 'desc'],
            ],
        ];
    }
}
