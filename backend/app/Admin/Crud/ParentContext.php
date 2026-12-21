<?php

namespace App\Admin\Crud;

use Illuminate\Support\Facades\DB;

/**
 * The record a scoped resource belongs to (a hotel, city, country or state).
 */
class ParentContext
{
    public const TYPES = [
        'hotel' => ['table' => 'tbl_hotel_info', 'label' => 'fld_hotelname', 'param' => 'hotelId', 'route' => 'admin.hotel.res'],
        'city' => ['table' => 'tbl_city', 'label' => 'fld_city', 'param' => 'cityId', 'route' => 'admin.city.res'],
        'country' => ['table' => 'tbl_country', 'label' => 'fld_country_name', 'param' => 'countryId', 'route' => 'admin.country.res'],
        'state' => ['table' => 'tbl_state', 'label' => 'fld_state_name', 'param' => 'stateId', 'route' => 'admin.state.res'],
        'listing' => ['table' => 'tbl_sub_category', 'label' => 'fld_name', 'param' => 'subId', 'route' => 'admin.listing.res'],
    ];

    public function __construct(
        public string $type,
        public int $id,
        public object $record,
    ) {
    }

    public static function resolve(?string $type, ?int $id): ?self
    {
        if (!$type || !$id) {
            return null;
        }
        $cfg = self::TYPES[$type] ?? abort(404);
        $record = DB::table($cfg['table'])->where('fld_id', $id)->first() ?? abort(404);

        return new self($type, $id, $record);
    }

    public function label(): string
    {
        return (string) ($this->record->{self::TYPES[$this->type]['label']} ?? '#'.$this->id);
    }

    public function param(): string
    {
        return self::TYPES[$this->type]['param'];
    }

    public function routePrefix(): string
    {
        return self::TYPES[$this->type]['route'];
    }
}
