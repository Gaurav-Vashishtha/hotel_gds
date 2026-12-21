<?php

namespace App\Admin\Crud\Definitions;

use App\Admin\Crud\ParentContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Countries, states, cities and the CMS pages hanging off them, plus site content modules.
 */
class Geo
{
    public static function definitions(): array
    {
        $cityLink = fn (string $resource, string $label, string $icon) => fn ($row) => [
            'label' => $label, 'icon' => $icon,
            'url' => route('admin.city.res.index', ['cityId' => $row->fld_id, 'resource' => $resource]),
        ];

        return [
            // ------------------------------------------------------------ countries / states
            [
                'key' => 'countries', 'title' => 'Countries', 'singular' => 'Country', 'table' => 'tbl_country',
                'status' => [],
                'selects' => [DB::raw('(select count(*) from tbl_state s where s.fld_country_id = t.fld_id) as states_count')],
                'fields' => [
                    ['name' => 'fld_country_name', 'label' => 'Country', 'required' => true, 'list' => true],
                    ['name' => 'states_count', 'label' => 'States', 'virtual' => true, 'form' => false, 'list' => true, 'sort_col' => 'states_count'],
                ],
                'default_sort' => ['key' => 'fld_country_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_country_name']]],
                'in_use' => [
                    ['table' => 'tbl_state', 'col' => 'fld_country_id', 'label' => 'state(s)'],
                    ['table' => 'tbl_hotel_info', 'col' => 'fld_country', 'label' => 'hotel(s)'],
                ],
                'cascade' => [['table' => 'tbl_country_pages', 'col' => 'fld_country_id']],
                'row_actions' => fn ($row) => [
                    ['label' => 'Country pages', 'icon' => 'document', 'url' => route('admin.country.res.index', ['countryId' => $row->fld_id, 'resource' => 'country-pages'])],
                    ['label' => 'States', 'icon' => 'map', 'url' => route('admin.res.index', ['resource' => 'states', 'country' => $row->fld_id])],
                ],
            ],
            [
                'key' => 'country-pages', 'title' => 'Country Pages', 'singular' => 'Country Page', 'table' => 'tbl_country_pages',
                'parent' => 'country', 'parent_col' => 'fld_country_id',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_title', 'label' => 'Page Title', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_seo_url', 'label' => 'SEO URL', 'type' => 'slug', 'from' => 'fld_title', 'list' => true, 'help' => 'Leave blank to generate it from the title.'],
                    ['name' => 'fld_description', 'label' => 'Content', 'type' => 'rich'],
                ],
                'unique' => [['cols' => ['fld_seo_url'], 'message' => 'Another page of this country already uses this SEO URL.']],
            ],
            [
                'key' => 'states', 'title' => 'States', 'singular' => 'State', 'table' => 'tbl_state',
                'status' => [],
                'joins' => [['tbl_country as co', 't.fld_country_id', 'co.fld_id']],
                'selects' => ['co.fld_country_name as country_name', DB::raw('(select count(*) from tbl_city c where c.fld_state_id = t.fld_id) as cities_count')],
                'fields' => [
                    ['name' => 'fld_country_id', 'label' => 'Country', 'type' => 'select', 'required' => true, 'options' => fn () => Defs::countries(), 'list' => true, 'display_col' => 'country_name', 'sort_col' => 'co.fld_country_name', 'default' => fn () => request('country')],
                    ['name' => 'fld_state_name', 'label' => 'State', 'required' => true, 'list' => true],
                    ['name' => 'cities_count', 'label' => 'Cities', 'virtual' => true, 'form' => false, 'list' => true, 'sort_col' => 'cities_count'],
                ],
                'search' => ['t.fld_id', 't.fld_state_name', 'co.fld_country_name'],
                'filters' => [['key' => 'country', 'label' => 'Country', 'col' => 't.fld_country_id', 'options' => fn () => Defs::countries()]],
                'default_sort' => ['key' => 'fld_state_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_country_id', 'fld_state_name'], 'message' => 'This state already exists in the selected country.']],
                'in_use' => [
                    ['table' => 'tbl_city', 'col' => 'fld_state_id', 'label' => 'cit(ies)'],
                    ['table' => 'tbl_hotel_info', 'col' => 'fld_state', 'label' => 'hotel(s)'],
                ],
                'cascade' => [['table' => 'tbl_state_pages', 'col' => 'fld_state_id']],
                'row_actions' => fn ($row) => [
                    ['label' => 'State pages', 'icon' => 'document', 'url' => route('admin.state.res.index', ['stateId' => $row->fld_id, 'resource' => 'state-pages'])],
                    ['label' => 'Cities', 'icon' => 'building', 'url' => route('admin.res.index', ['resource' => 'cities', 'state' => $row->fld_id])],
                ],
            ],
            [
                'key' => 'state-pages', 'title' => 'State Pages', 'singular' => 'State Page', 'table' => 'tbl_state_pages',
                'parent' => 'state', 'parent_col' => 'fld_state_id',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_title', 'label' => 'Page Title', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_seo_url', 'label' => 'SEO URL', 'type' => 'slug', 'from' => 'fld_title', 'list' => true, 'help' => 'Leave blank to generate it from the title.'],
                    ['name' => 'fld_description', 'label' => 'Content', 'type' => 'rich'],
                ],
                'unique' => [['cols' => ['fld_seo_url'], 'message' => 'Another page of this state already uses this SEO URL.']],
            ],

            // ------------------------------------------------------------ cities
            [
                'key' => 'cities', 'title' => 'Cities', 'singular' => 'City', 'table' => 'tbl_city',
                'description' => 'Cities appear in search and in the site menus. Changes are mirrored to the GDS city table.',
                'status' => [],
                'joins' => [['tbl_state as st', 't.fld_state_id', 'st.fld_id'], ['tbl_country as co', 'st.fld_country_id', 'co.fld_id']],
                'selects' => ['st.fld_state_name as state_name', 'co.fld_country_name as country_name'],
                'groups' => ['_default' => 'City', 'images' => 'Images', 'menu' => 'Site Menus', 'seo' => 'SEO (left blank = generated from the city name)'],
                'fields' => [
                    ['name' => 'fld_city', 'label' => 'City', 'required' => true, 'list' => true],
                    ['name' => 'fld_state_id', 'label' => 'State', 'type' => 'select', 'required' => true, 'options' => fn () => Defs::states(), 'list' => true, 'display_col' => 'state_name', 'sort_col' => 'st.fld_state_name', 'default' => fn () => request('state')],
                    ['name' => 'country_name', 'label' => 'Country', 'virtual' => true, 'form' => false, 'list' => true, 'sort_col' => 'co.fld_country_name'],
                    ['name' => 'fld_zipcode', 'label' => 'Zip Code', 'type' => 'number', 'min' => 0, 'default' => 0],
                    ['name' => 'camp_id', 'label' => 'Campaign ID', 'type' => 'number', 'min' => 0, 'default' => 0],
                    ['name' => 'fld_home_image', 'label' => 'Home Page Image', 'type' => 'image', 'group' => 'images', 'folder' => 'uploads/city_img', 'legacy_folder' => 'city_img', 'span' => 1],
                    ['name' => 'fld_city_image', 'label' => 'City Page Image', 'type' => 'image', 'group' => 'images', 'folder' => 'uploads/city_img', 'legacy_folder' => 'city_img', 'span' => 1],
                    ['name' => 'fld_ismenu', 'label' => 'Show in hotels menu', 'type' => 'checkbox', 'group' => 'menu', 'list' => true],
                    ['name' => 'fld_sorting_order', 'label' => 'Hotels menu order', 'type' => 'number', 'min' => 0, 'group' => 'menu'],
                    ['name' => 'fld_ismenu_deal', 'label' => 'Show in deals menu', 'type' => 'checkbox', 'group' => 'menu'],
                    ['name' => 'fld_sorting_order_deal', 'label' => 'Deals menu order', 'type' => 'number', 'min' => 0, 'group' => 'menu'],
                    ...Defs::meta(),
                ],
                'search' => ['t.fld_id', 't.fld_city', 'st.fld_state_name', 't.fld_zipcode'],
                'filters' => [
                    ['key' => 'country', 'label' => 'Country', 'col' => 'st.fld_country_id', 'options' => fn () => Defs::countries()],
                    ['key' => 'state', 'label' => 'State', 'col' => 't.fld_state_id', 'options' => fn () => Defs::states(request('country') ? (int) request('country') : null)],
                    ['key' => 'menu', 'label' => 'In menu', 'col' => 't.fld_ismenu', 'options' => ['1' => 'Hotels menu'], 'apply' => fn ($q) => $q->where('t.fld_ismenu', 1)],
                ],
                'default_sort' => ['key' => 'fld_city', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_state_id', 'fld_city'], 'message' => 'This city already exists in the selected state.']],
                'before_save' => function (array $data) {
                    $c = trim((string) ($data['fld_city'] ?? ''));
                    $templates = [
                        'fld_metatitle' => "$c Hotel Search Results, List of $c Hotels, Tariff and Rates of $c Hotels, $c Hotels, Hotels in $c, $c Hotels, $c Hotel price, $c Hotel Booking, Discount Hotels in $c, best deals on $c Hotels with HotelGds.com",
                        'fld_metakeyword' => "List of $c Hotels, $c Hotels, Hotels in $c, 3 Star Hotels in $c, 4 Star Hotels $c, Budget Hotels $c, Cheap Hotels $c, Tariff of $c Hotels, Rates for $c Hotels, stay in $c, Airport Hotels in $c, $c Airport Hotels, hotel at $c, Hotel in $c, online hotel reservation, accommodation in $c, $c Hotels Rate",
                        'fld_metadesc' => "$c Hotel Search Results, List of $c Hotels, Tariff and Rates of $c Hotels, $c Hotels, Hotels in $c, $c Hotel Reservation, $c Hotel Rates, $c Hotel Tariff, $c Hotel price, $c Hotel Booking, Discount Hotels in $c, Budget Hotels in $c, 1, 2, 3, 4, 5 star Hotels in $c, $c Hotels, best deals on $c Hotels with HotelGds.com",
                    ];
                    foreach ($templates as $col => $text) {
                        if ($c !== '' && array_key_exists($col, $data) && trim((string) $data[$col]) === '') {
                            $data[$col] = $text;
                        }
                    }

                    return $data;
                },
                // keep the GDS copy of the city in step (same primary key), as the legacy admin did
                'after_save' => function (int $id) {
                    $row = (array) DB::table('tbl_city')->where('fld_id', $id)->first();
                    $copy = array_intersect_key($row, array_flip(array_keys(\App\Support\Admin\TableSchema::columns('tbl_city_gds'))));
                    DB::table('tbl_city_gds')->updateOrInsert(['fld_id' => $id], $copy);
                },
                'in_use' => [
                    ['table' => 'tbl_hotel_info', 'col' => 'fld_city', 'label' => 'hotel(s)'],
                    ['table' => 'tbl_location', 'col' => 'fld_cityid', 'label' => 'location(s)'],
                ],
                'before_delete' => fn ($row) => DB::table('tbl_city_gds')->where('fld_id', $row->fld_id)->delete(),
                'row_actions' => fn ($row) => [
                    $cityLink('locations', 'Locations / areas', 'map')($row),
                    $cityLink('city-pages', 'City CMS (pages, menus, gallery, reviews)', 'document')($row),
                ],
            ],
            [
                'key' => 'locations', 'title' => 'Locations / Areas', 'singular' => 'Location', 'table' => 'tbl_location',
                'parent' => 'city', 'parent_col' => 'fld_cityid',
                'description' => 'Areas inside the city that hotels can be assigned to. Mirrored to the GDS location table.',
                'fields' => [['name' => 'fld_name', 'label' => 'Location / Area', 'required' => true, 'list' => true]],
                'default_sort' => ['key' => 'fld_name', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name'], 'message' => 'This location already exists in the city.']],
                'after_save' => function (int $id, array $data, $request, $existing, ParentContext $ctx) {
                    $name = (string) DB::table('tbl_location')->where('fld_id', $id)->value('fld_name');
                    $values = ['fld_cityid' => $ctx->id, 'fld_name' => $name];
                    if (!DB::table('tbl_location_gds')->where('fld_id', $id)->exists()) {
                        $values += ['fld_metatitle' => '', 'fld_metadesc' => '', 'fld_metakeyword' => ''];
                    }
                    DB::table('tbl_location_gds')->updateOrInsert(['fld_id' => $id], $values);
                },
                'in_use' => [['table' => 'tbl_hotel_info', 'col' => 'fld_location', 'label' => 'hotel(s)']],
                'before_delete' => fn ($row) => DB::table('tbl_location_gds')->where('fld_id', $row->fld_id)->delete(),
            ],

            // ------------------------------------------------------------ city CMS
            [
                'key' => 'page-types', 'title' => 'Page Types', 'singular' => 'Page Type', 'table' => 'tbl_page_type',
                'parent' => 'city', 'parent_col' => 'fld_city_id', 'status' => [],
                'fields' => [
                    ['name' => 'fld_title', 'label' => 'Page Type', 'required' => true, 'list' => true],
                    ['name' => 'fld_order_id', 'label' => 'Order', 'type' => 'number', 'min' => 0, 'default' => 0, 'list' => true],
                ],
                'default_sort' => ['key' => 'fld_order_id', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_title']]],
                'in_use' => [
                    ['table' => 'tbl_menu', 'col' => 'fld_page_type_id', 'label' => 'menu(s)'],
                    ['table' => 'tbl_pages', 'col' => 'fld_page_type_id', 'label' => 'page(s)'],
                ],
            ],
            [
                'key' => 'menu-types', 'title' => 'Menus', 'singular' => 'Menu', 'table' => 'tbl_menu',
                'parent' => 'city', 'parent_col' => 'fld_city_id', 'status' => [],
                'joins' => [['tbl_page_type as pt', 't.fld_page_type_id', 'pt.fld_id'], ['tbl_menu as pm', 't.fld_menu_id', 'pm.fld_id']],
                'selects' => ['pt.fld_title as page_type_title', 'pm.fld_title as parent_menu_title'],
                'fields' => [
                    ['name' => 'fld_title', 'label' => 'Menu Title', 'required' => true, 'list' => true],
                    ['name' => 'fld_page_type_id', 'label' => 'Page Type', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'page_type_title',
                        'options' => fn (?ParentContext $ctx) => DB::table('tbl_page_type')->where('fld_city_id', $ctx?->id)->orderBy('fld_order_id')->pluck('fld_title', 'fld_id')->all()],
                    ['name' => 'fld_menu_id', 'label' => 'Parent Menu', 'type' => 'select', 'list' => true, 'display_col' => 'parent_menu_title', 'placeholder' => '— Top level —', 'default' => 0,
                        'options' => fn (?ParentContext $ctx) => DB::table('tbl_menu')->where('fld_city_id', $ctx?->id)->where('fld_menu_id', 0)->orderBy('fld_title')->pluck('fld_title', 'fld_id')->all()],
                ],
                'filters' => [['key' => 'page_type', 'label' => 'Page type', 'col' => 't.fld_page_type_id',
                    'options' => fn () => DB::table('tbl_page_type')->where('fld_city_id', (int) request()->route('cityId'))->pluck('fld_title', 'fld_id')->all()]],
                'default_sort' => ['key' => 'fld_title', 'dir' => 'asc'],
                'validate' => function ($request, $record) {
                    if ($record && (int) $request->input('fld_menu_id') === (int) $record->fld_id) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['fld_menu_id' => 'A menu cannot be its own parent.']);
                    }
                },
                'in_use' => [
                    ['table' => 'tbl_pages', 'col' => 'fld_menu_type_id', 'label' => 'page(s)'],
                    ['table' => 'tbl_menu', 'col' => 'fld_menu_id', 'label' => 'sub-menu(s)'],
                ],
            ],
            [
                'key' => 'city-pages', 'title' => 'City Pages', 'singular' => 'City Page', 'table' => 'tbl_pages',
                'parent' => 'city', 'parent_col' => 'fld_city_id', 'status' => [],
                'joins' => [['tbl_page_type as pt', 't.fld_page_type_id', 'pt.fld_id'], ['tbl_menu as m', 't.fld_menu_type_id', 'm.fld_id']],
                'selects' => ['pt.fld_title as page_type_title', 'm.fld_title as menu_title'],
                'fields' => [
                    ['name' => 'fld_title', 'label' => 'Title', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_sub_title', 'label' => 'Sub Title'],
                    ['name' => 'fld_page_type_id', 'label' => 'Page Type', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'page_type_title',
                        'options' => fn (?ParentContext $ctx) => DB::table('tbl_page_type')->where('fld_city_id', $ctx?->id)->orderBy('fld_order_id')->pluck('fld_title', 'fld_id')->all()],
                    ['name' => 'fld_menu_type_id', 'label' => 'Menu', 'type' => 'select', 'list' => true, 'display_col' => 'menu_title', 'default' => 0,
                        'depends' => ['field' => 'fld_page_type_id', 'options' => fn ($pageType) => DB::table('tbl_menu')->where('fld_page_type_id', (int) $pageType)->orderBy('fld_title')->pluck('fld_title', 'fld_id')->all()]],
                    ['name' => 'fld_seo_url', 'label' => 'SEO URL', 'type' => 'slug', 'from' => 'fld_title', 'list' => true, 'help' => 'Leave blank to generate it from the title.'],
                    ['name' => 'fld_home_status', 'label' => 'Show on city home page', 'type' => 'radio', 'options' => Defs::yesNo(), 'default' => '0'],
                    ['name' => 'fld_image', 'label' => 'Image', 'type' => 'image', 'folder' => 'uploads/page_image', 'legacy_folder' => 'page_image'],
                    ['name' => 'fld_description', 'label' => 'Content', 'type' => 'rich'],
                ],
                'unique' => [['cols' => ['fld_seo_url'], 'message' => 'Another page of this city already uses this SEO URL.']],
            ],
            [
                'key' => 'albums', 'title' => 'Photo Albums', 'singular' => 'Album', 'table' => 'tbl_album',
                'parent' => 'city', 'parent_col' => 'fld_city_id', 'status' => [],
                'selects' => [DB::raw('(select count(*) from tbl_photos p where p.fld_album_id = t.fld_id) as photos_count')],
                'fields' => [
                    ['name' => 'fld_title', 'label' => 'Album', 'required' => true, 'list' => true],
                    ['name' => 'photos_count', 'label' => 'Photos', 'virtual' => true, 'form' => false, 'list' => true, 'sort_col' => 'photos_count'],
                ],
                'unique' => [['cols' => ['fld_title']]],
                'in_use' => [['table' => 'tbl_photos', 'col' => 'fld_album_id', 'label' => 'photo(s)']],
                'row_actions' => fn ($row, $ctx) => [['label' => 'Photos', 'icon' => 'photo', 'url' => route('admin.city.res.index', ['cityId' => $ctx->id, 'resource' => 'city-photos', 'album' => $row->fld_id])]],
            ],
            [
                'key' => 'city-photos', 'title' => 'City Photo Gallery', 'singular' => 'Photo', 'table' => 'tbl_photos',
                'parent' => 'city', 'parent_col' => 'fld_city_id', 'status' => [],
                'joins' => [['tbl_album as a', 't.fld_album_id', 'a.fld_id']],
                'selects' => ['a.fld_title as album_title'],
                'fields' => [
                    ['name' => 'fld_bigimage', 'label' => 'Photo', 'type' => 'image', 'required' => true, 'folder' => 'uploads/city_photo_gallery', 'legacy_folder' => 'city_photo_gallery/original', 'list' => true],
                    ['name' => 'fld_title', 'label' => 'Title', 'required' => true, 'list' => true],
                    ['name' => 'fld_album_id', 'label' => 'Album', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'album_title', 'default' => fn () => request('album'),
                        'options' => fn (?ParentContext $ctx) => DB::table('tbl_album')->where('fld_city_id', $ctx?->id)->orderBy('fld_title')->pluck('fld_title', 'fld_id')->all()],
                    ['name' => 'fld_order_id', 'label' => 'Order', 'type' => 'number', 'min' => 0, 'default' => 0, 'list' => true],
                    ['name' => 'fld_default_value', 'label' => 'Album cover', 'type' => 'checkbox', 'list' => true, 'help' => 'Only one cover per album.'],
                ],
                'filters' => [['key' => 'album', 'label' => 'Album', 'col' => 't.fld_album_id',
                    'options' => fn () => DB::table('tbl_album')->where('fld_city_id', (int) request()->route('cityId'))->pluck('fld_title', 'fld_id')->all()]],
                'default_sort' => ['key' => 'fld_order_id', 'dir' => 'asc'],
                'before_save' => function (array $data) {
                    if (array_key_exists('fld_bigimage', $data)) {
                        $data['fld_smimage'] = $data['fld_bigimage'];
                    }

                    return $data;
                },
                'after_save' => function (int $id, array $data) {
                    if ((int) ($data['fld_default_value'] ?? 0) === 1) {
                        $album = DB::table('tbl_photos')->where('fld_id', $id)->value('fld_album_id');
                        DB::table('tbl_photos')->where('fld_album_id', $album)->where('fld_id', '!=', $id)->update(['fld_default_value' => 0]);
                    }
                },
            ],
            [
                'key' => 'reviews', 'title' => 'Hotel Reviews', 'singular' => 'Review', 'table' => 'tbl_reviews',
                'parent' => 'city', 'parent_col' => 'fld_city_id', 'status' => [],
                'joins' => [['tbl_hotel_info as h', 't.fld_hotel_id', 'h.fld_id']],
                'selects' => ['h.fld_hotelname as hotel_name'],
                'fields' => [
                    ['name' => 'fld_hotel_id', 'label' => 'Hotel', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'hotel_name', 'span' => 2,
                        'options' => fn (?ParentContext $ctx) => Defs::hotelsInCity($ctx?->id)],
                    ['name' => 'fld_name', 'label' => 'Reviewer Name', 'required' => true, 'list' => true],
                    ['name' => 'fld_email', 'label' => 'Reviewer Email', 'type' => 'email', 'list' => true],
                    ['name' => 'fld_photo_path', 'label' => 'Reviewer Photo', 'type' => 'image', 'folder' => 'uploads/review_thums', 'legacy_folder' => 'review_thums'],
                    ['name' => 'fld_description', 'label' => 'Review', 'type' => 'textarea', 'rows' => 5, 'required' => true, 'list' => true],
                ],
                'search' => ['t.fld_id', 't.fld_name', 't.fld_email', 'h.fld_hotelname', 't.fld_description'],
            ],
            [
                'key' => 'city-pois', 'title' => 'Places of Interest', 'singular' => 'Place of Interest', 'table' => 'tbl_city_attraction',
                'parent' => 'city', 'parent_col' => 'fld_city_id', 'status' => [],
                'fields' => [
                    ['name' => 'fld_title', 'label' => 'Title', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_seo_url', 'label' => 'SEO URL', 'type' => 'slug', 'from' => 'fld_title', 'list' => true, 'help' => 'Leave blank to generate it from the title.'],
                    ['name' => 'fld_description', 'label' => 'Description', 'type' => 'rich'],
                ],
                'unique' => [['cols' => ['fld_seo_url'], 'message' => 'Another place of interest in this city already uses this SEO URL.']],
            ],

            // ------------------------------------------------------------ site content
            [
                'key' => 'city-attractions', 'title' => 'City Wise Attractions', 'singular' => 'City Attraction', 'table' => 'tbl_attrac_citywise',
                'description' => 'One attractions write-up per city, shown on the city page.',
                'status' => [],
                'joins' => [['tbl_city as c', 't.fld_cityid', 'c.fld_id']],
                'selects' => ['c.fld_city as city_name'],
                'fields' => [
                    ['name' => 'fld_cityid', 'label' => 'City', 'type' => 'select', 'required' => true, 'options' => fn () => Defs::cities(), 'list' => true, 'display_col' => 'city_name', 'sort_col' => 'c.fld_city', 'span' => 2],
                    ['name' => 'fld_details', 'label' => 'Attractions', 'type' => 'rich', 'required' => true, 'list' => true],
                ],
                'search' => ['t.fld_id', 'c.fld_city', 't.fld_details'],
                'default_sort' => ['key' => 'fld_cityid', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_cityid'], 'message' => 'This city already has an attractions page; edit that one instead.']],
            ],
            [
                'key' => 'events', 'title' => 'Events', 'singular' => 'Event', 'table' => 'tbl_events',
                'status' => ['col' => 'fld_showstatus'],
                'joins' => [['tbl_city as c', 't.fld_city', 'c.fld_id'], ['tbl_hotel_info as h', 't.fld_hotel', 'h.fld_id']],
                'selects' => ['c.fld_city as city_name', 'h.fld_hotelname as hotel_name'],
                'groups' => ['_default' => 'Event', 'venue' => 'Venue & Capacity', 'desc' => 'Description', 'seo' => 'SEO'],
                'form_partial' => 'admin.crud.partials.event-layouts',
                'fields' => [
                    ['name' => 'fld_event_title', 'label' => 'Event Title', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_expecteddate', 'label' => 'Expected Date', 'type' => 'date', 'required' => true, 'list' => true],
                    ['name' => 'fld_city', 'label' => 'City', 'type' => 'select', 'required' => true, 'options' => fn () => Defs::cities(), 'list' => true, 'display_col' => 'city_name', 'sort_col' => 'c.fld_city'],
                    ['name' => 'fld_hotel', 'label' => 'Hotel', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'hotel_name', 'span' => 2, 'searchable_select' => true,
                        'depends' => ['field' => 'fld_city', 'options' => fn ($city) => Defs::hotelsInCity($city)]],
                    ['name' => 'fld_venuetype', 'label' => 'Venue Types', 'type' => 'multiselect', 'required' => true, 'group' => 'venue', 'options_query' => ['table' => 'tbl_venue_type', 'value' => 'fld_id', 'label' => 'fld_name', 'where' => ['fld_status' => 1]]],
                    ['name' => 'fld_functiontype', 'label' => 'Function Types', 'type' => 'multiselect', 'required' => true, 'group' => 'venue', 'options_query' => ['table' => 'tbl_function_type', 'value' => 'fld_id', 'label' => 'fld_name', 'where' => ['fld_status' => 1]]],
                    ['name' => 'fld_maxpersons', 'label' => 'Max Persons', 'type' => 'number', 'min' => 1, 'required' => true, 'group' => 'venue', 'default' => 1],
                    ['name' => 'fld_meetingid', 'label' => 'Default Layout', 'type' => 'radio', 'group' => 'venue', 'span' => 'full', 'default' => '0',
                        'options' => fn () => ['0' => 'None'] + DB::table('tbl_meeting_layout')->where('fld_status', 1)->orderBy('fld_name')->pluck('fld_name', 'fld_id')->all()],
                    ['name' => 'fld_base_hall', 'label' => 'Base Hall', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'venue'],
                    ['name' => 'fld_ground_hall', 'label' => 'Ground Hall', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'venue'],
                    ['name' => 'fld_base_area', 'label' => 'Base Area (sq ft)', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'venue'],
                    ['name' => 'fld_ground_area', 'label' => 'Ground Area (sq ft)', 'type' => 'number', 'min' => 0, 'default' => 0, 'group' => 'venue'],
                    ['name' => 'fld_eventdes', 'label' => 'Event Description', 'type' => 'rich', 'group' => 'desc'],
                    ['name' => 'fld_pagetitle', 'label' => 'Page Title', 'type' => 'textarea', 'rows' => 2, 'group' => 'seo', 'span' => 'full'],
                    ['name' => 'fld_metakeywords', 'label' => 'Meta Keywords', 'type' => 'textarea', 'rows' => 2, 'group' => 'seo', 'span' => 'full'],
                    ['name' => 'fld_metadescription', 'label' => 'Meta Description', 'type' => 'textarea', 'rows' => 3, 'group' => 'seo', 'span' => 'full'],
                ],
                'search' => ['t.fld_id', 't.fld_event_title', 'c.fld_city', 'h.fld_hotelname'],
                'filters' => [['key' => 'date', 'label' => 'Expected date', 'col' => 't.fld_expecteddate', 'type' => 'date_range']],
                'unique' => [['cols' => ['fld_event_title'], 'message' => 'An event with this title already exists.']],
                'after_save' => function (int $id, array $data, $request) {
                    // per-layout capacities (theatre: 120 base / 80 ground …)
                    foreach ((array) $request->input('layouts', []) as $layoutId => $v) {
                        $layoutId = (int) $layoutId;
                        $base = max(0, (int) ($v['base'] ?? 0));
                        $ground = max(0, (int) ($v['ground'] ?? 0));
                        $key = ['fld_eventid' => $id, 'fld_meetingid' => $layoutId];
                        if ($base === 0 && $ground === 0) {
                            DB::table('tbl_meeting_layout_detail')->where($key)->delete();
                            continue;
                        }
                        DB::table('tbl_meeting_layout_detail')->updateOrInsert($key, ['fld_basevalue' => $base, 'fld_ground' => $ground, 'fld_status' => 1]);
                    }
                },
                'cascade' => [['table' => 'tbl_meeting_layout_detail', 'col' => 'fld_eventid']],
            ],
            [
                'key' => 'package-categories', 'title' => 'Package Categories', 'singular' => 'Package Category', 'table' => 'tbl_travpartnercategory',
                'description' => 'Top-level groups (e.g. Domestic, International) and their categories.',
                'status' => [],
                'joins' => [['tbl_travpartnercategory as pc', 't.fld_mcatid', 'pc.fld_id']],
                'selects' => ['pc.fld_travelcatname as group_name'],
                'fields' => [
                    ['name' => 'fld_travelcatname', 'label' => 'Category', 'required' => true, 'list' => true],
                    ['name' => 'fld_mcatid', 'label' => 'Group', 'type' => 'select', 'placeholder' => '— None (this is a top-level group) —', 'default' => 0, 'list' => true, 'display_col' => 'group_name', 'sort_col' => 'pc.fld_travelcatname',
                        'options' => fn () => DB::table('tbl_travpartnercategory')->where('fld_mcatid', 0)->orderBy('fld_travelcatname')->pluck('fld_travelcatname', 'fld_id')->all()],
                ],
                'filters' => [['key' => 'group', 'label' => 'Group', 'col' => 't.fld_mcatid',
                    'options' => fn () => ['0' => 'Top-level groups only'] + DB::table('tbl_travpartnercategory')->where('fld_mcatid', 0)->pluck('fld_travelcatname', 'fld_id')->all(),
                    'apply' => fn ($q, $v) => $q->where('t.fld_mcatid', (int) $v)]],
                'default_sort' => ['key' => 'fld_travelcatname', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_mcatid', 'fld_travelcatname'], 'message' => 'This category already exists in the selected group.']],
                'validate' => function ($request, $record) {
                    if ($record && (int) $request->input('fld_mcatid') === (int) $record->fld_id) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['fld_mcatid' => 'A category cannot be its own group.']);
                    }
                },
                'in_use' => [
                    ['table' => 'tbl_travpartnercategory', 'col' => 'fld_mcatid', 'label' => 'sub-categor(ies)'],
                    ['table' => 'tbl_trvpart_contents', 'col' => 'fld_catid', 'label' => 'package(s)'],
                    ['table' => 'tbl_trvpart_contents', 'col' => 'fld_packageid', 'label' => 'package(s)'],
                ],
            ],
            [
                'key' => 'packages', 'title' => 'Travel Packages', 'singular' => 'Travel Package', 'table' => 'tbl_trvpart_contents',
                'status' => [],
                'joins' => [['tbl_travpartnercategory as g', 't.fld_packageid', 'g.fld_id'], ['tbl_travpartnercategory as c', 't.fld_catid', 'c.fld_id']],
                'selects' => ['g.fld_travelcatname as group_name', 'c.fld_travelcatname as category_name'],
                'groups' => ['_default' => 'Package', 'content' => 'Content', 'seo' => 'SEO'],
                'fields' => [
                    ['name' => 'fld_thumsnail', 'label' => 'Thumbnail', 'type' => 'image', 'folder' => 'uploads/packages', 'legacy_folder' => 'package_thums', 'list' => true, 'form' => true, 'group' => 'content'],
                    ['name' => 'fld_travelpartner', 'label' => 'Package Name', 'required' => true, 'list' => true, 'span' => 2],
                    ['name' => 'fld_packageid', 'label' => 'Group', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'group_name', 'sort_col' => 'g.fld_travelcatname',
                        'options' => fn () => DB::table('tbl_travpartnercategory')->where('fld_mcatid', 0)->orderBy('fld_travelcatname')->pluck('fld_travelcatname', 'fld_id')->all()],
                    ['name' => 'fld_catid', 'label' => 'Category', 'type' => 'select', 'required' => true, 'list' => true, 'display_col' => 'category_name', 'sort_col' => 'c.fld_travelcatname',
                        'depends' => ['field' => 'fld_packageid', 'options' => fn ($group) => DB::table('tbl_travpartnercategory')->where('fld_mcatid', (int) $group)->orderBy('fld_travelcatname')->pluck('fld_travelcatname', 'fld_id')->all()]],
                    ['name' => 'fld_days', 'label' => 'Days', 'type' => 'number', 'min' => 1, 'default' => 1, 'list' => true],
                    ['name' => 'fld_price', 'label' => 'Price (INR)', 'type' => 'decimal', 'min' => 0, 'default' => 0, 'list' => true],
                    ['name' => 'fld_webpublish', 'label' => 'Publish on website', 'type' => 'radio', 'options' => Defs::yesNo(), 'default' => '1', 'list' => true],
                    ['name' => 'fld_pagename', 'label' => 'Page URL', 'form' => false],
                    ['name' => 'fld_shortdesc', 'label' => 'Short Description', 'type' => 'textarea', 'group' => 'content'],
                    ['name' => 'fld_contents', 'label' => 'Itinerary / Details', 'type' => 'rich', 'group' => 'content', 'height' => 400],
                    ['name' => 'fld_title', 'label' => 'Meta Title', 'type' => 'textarea', 'rows' => 2, 'group' => 'seo', 'span' => 'full'],
                    ['name' => 'fld_keywords', 'label' => 'Meta Keywords', 'type' => 'textarea', 'rows' => 2, 'group' => 'seo', 'span' => 'full'],
                    ['name' => 'fld_description', 'label' => 'Meta Description', 'type' => 'textarea', 'rows' => 3, 'group' => 'seo', 'span' => 'full'],
                ],
                'search' => ['t.fld_id', 't.fld_travelpartner', 't.fld_pagename', 'c.fld_travelcatname'],
                'filters' => [
                    ['key' => 'group', 'label' => 'Group', 'col' => 't.fld_packageid',
                        'options' => fn () => DB::table('tbl_travpartnercategory')->where('fld_mcatid', 0)->pluck('fld_travelcatname', 'fld_id')->all()],
                    ['key' => 'published', 'label' => 'Website', 'col' => 't.fld_webpublish', 'options' => ['1' => 'Published', '0' => 'Not published']],
                ],
                'before_save' => function (array $data) {
                    if (isset($data['fld_travelpartner'])) {
                        // legacy URL format: trimmed name with spaces replaced by dashes
                        $data['fld_pagename'] = preg_replace('/\s+/', '-', trim(preg_replace('/[^\pL\pN\s-]+/u', '', (string) $data['fld_travelpartner'])));
                    }

                    return $data;
                },
                'unique' => [['cols' => ['fld_travelpartner'], 'message' => 'A package with this name already exists.']],
            ],
            [
                'key' => 'listing-categories', 'title' => 'Info Categories', 'singular' => 'Info Category', 'table' => 'tbl_sub_category',
                'description' => 'Hotel information lists (cuisines, views, spa services…). Each list has its own items.',
                'status' => [],
                'insert_defaults' => ['fld_type' => '1'],
                'selects' => [DB::raw('(select count(*) from tbl_listing_data d where d.fld_sub_id = t.fld_id) as items_count')],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Category', 'required' => true, 'list' => true],
                    ['name' => 'fld_cat_id', 'label' => 'Section', 'type' => 'select', 'required' => true, 'default' => '1',
                        'options_query' => ['table' => 'tbl_categories', 'value' => 'fld_id', 'label' => 'fld_name']],
                    ['name' => 'fld_order_no', 'label' => 'Order', 'type' => 'number', 'min' => 0, 'list' => true, 'sort_col' => DB::raw('CAST(t.fld_order_no AS UNSIGNED)')],
                    ['name' => 'items_count', 'label' => 'Items', 'virtual' => true, 'form' => false, 'list' => true, 'sort_col' => 'items_count'],
                ],
                'default_sort' => ['key' => 'fld_order_no', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name']]],
                'in_use' => [['table' => 'tbl_listing_data', 'col' => 'fld_sub_id', 'label' => 'item(s)']],
                'row_actions' => fn ($row) => [['label' => 'Items', 'icon' => 'list', 'url' => route('admin.listing.res.index', ['subId' => $row->fld_id, 'resource' => 'listing-items'])]],
            ],
            [
                'key' => 'listing-items', 'title' => 'Info Items', 'singular' => 'Item', 'table' => 'tbl_listing_data',
                'parent' => 'listing', 'parent_col' => 'fld_sub_id',
                'status' => [],
                'fields' => [
                    ['name' => 'fld_name', 'label' => 'Item', 'required' => true, 'list' => true],
                    ['name' => 'fld_order_no', 'label' => 'Order', 'type' => 'number', 'min' => 0, 'list' => true, 'sort_col' => DB::raw('CAST(t.fld_order_no AS UNSIGNED)')],
                    ['name' => 'fld_description', 'label' => 'Description', 'type' => 'textarea', 'list' => true],
                ],
                'default_sort' => ['key' => 'fld_order_no', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_name'], 'message' => 'This item already exists in the list.']],
            ],
        ];
    }
}
