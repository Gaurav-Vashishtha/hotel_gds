<?php

namespace App\Admin\Crud\Definitions;

use Illuminate\Support\Facades\DB;

/**
 * Small helpers shared by the resource definitions.
 */
class Defs
{
    /** The three SEO meta columns most legacy tables carry. */
    public static function meta(string $group = 'seo', string $prefix = 'fld_'): array
    {
        return [
            ['name' => $prefix.'metatitle', 'label' => 'Meta Title', 'type' => 'textarea', 'rows' => 2, 'group' => $group, 'span' => 'full'],
            ['name' => $prefix.'metakeyword', 'label' => 'Meta Keywords', 'type' => 'textarea', 'rows' => 2, 'group' => $group, 'span' => 'full'],
            ['name' => $prefix.'metadesc', 'label' => 'Meta Description', 'type' => 'textarea', 'rows' => 3, 'group' => $group, 'span' => 'full'],
        ];
    }

    public static function yesNo(): array
    {
        return ['1' => 'Yes', '0' => 'No'];
    }

    /** All cities as "City (State)". About 5k rows; rendered as a searchable select. */
    public static function cities(): array
    {
        static $rows = null;
        $rows ??= DB::table('tbl_city as c')->leftJoin('tbl_state as s', 's.fld_id', '=', 'c.fld_state_id')
            ->orderBy('c.fld_city')->get(['c.fld_id', 'c.fld_city', 's.fld_state_name'])
            ->mapWithKeys(fn ($r) => [(string) $r->fld_id => trim((string) $r->fld_city).($r->fld_state_name ? ' ('.trim($r->fld_state_name).')' : '')])
            ->all();

        return $rows;
    }

    public static function states(?int $countryId = null): array
    {
        $q = DB::table('tbl_state as s')->leftJoin('tbl_country as c', 'c.fld_id', '=', 's.fld_country_id')->orderBy('s.fld_state_name');
        if ($countryId) {
            $q->where('s.fld_country_id', $countryId);
        }

        return $q->get(['s.fld_id', 's.fld_state_name', 'c.fld_country_name'])
            ->mapWithKeys(fn ($r) => [(string) $r->fld_id => trim((string) $r->fld_state_name).($countryId ? '' : ' ('.trim((string) $r->fld_country_name).')')])
            ->all();
    }

    public static function countries(): array
    {
        return DB::table('tbl_country')->orderBy('fld_country_name')->pluck('fld_country_name', 'fld_id')
            ->mapWithKeys(fn ($v, $k) => [(string) $k => trim((string) $v)])->all();
    }

    public static function hotelsInCity($cityId): array
    {
        return DB::table('tbl_hotel_info')->where('fld_city', (int) $cityId)->orderBy('fld_hotelname')
            ->pluck('fld_hotelname', 'fld_id')->mapWithKeys(fn ($v, $k) => [(string) $k => trim((string) $v)])->all();
    }

    /** Master room types that this hotel has rooms for (deals, promos and cancellation policies refer to master ids). */
    public static function hotelRoomTypes(int $hotelId): array
    {
        return DB::table('tbl_mghotel_roomstype as r')->join('tbl_roomstype as m', 'm.fld_id', '=', 'r.fld_roomtype')
            ->where('r.fld_hotelid', $hotelId)->orderBy('m.fld_roomtype')->distinct()
            ->pluck('m.fld_roomtype', 'm.fld_id')->mapWithKeys(fn ($v, $k) => [(string) $k => (string) $v])->all();
    }

    /** Facilities list shared with the legacy site admin (stored as CSV of indexes). */
    public static function facilities(): array
    {
        return array_map('strval', config('legacy_lists.facilities', []));
    }

    /** Fill blank meta fields from a template, as the legacy forms did. */
    public static function defaultMeta(array $data, string $title, string $prefix = 'fld_'): array
    {
        $title = trim($title);
        if ($title === '') {
            return $data;
        }
        foreach ([
            'metatitle' => $title,
            'metakeyword' => $title,
            'metadesc' => $title,
        ] as $col => $value) {
            if (array_key_exists($prefix.$col, $data) && trim((string) $data[$prefix.$col]) === '') {
                $data[$prefix.$col] = $value;
            }
        }

        return $data;
    }
}
