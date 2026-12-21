<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class AdminAuth
{
    public const PERMISSION_MAP = [
        'home' => 'fld_home',
        'taxes' => 'fld_taxs',
        'canc_policy' => 'fld_canc_policy',
        'child_policy' => 'fld_child_policy',
        'about' => 'fld_about_us',
        'amenities' => 'fld_amenity',
        'rooms' => 'fld_rooms',
        'deals' => 'fld_deals',
        'tariffs' => 'fld_tariffs',
        'restaurant' => 'fld_resturant',
        'promo_price' => 'fld_promotional_price',
        'promo_inv' => 'fld_promotional_inventory',
        'banquets' => 'fld_banqutes',
        'attractions' => 'fld_attraction',
        'photos' => 'fld_photo_gallery',
        'inventory' => 'fld_inventory',
        'booking' => 'fld_booking',
    ];

    public static function check(): bool
    {
        return session()->has('admin_role') && in_array(session('admin_role'), ['super_admin', 'hotel_admin'], true);
    }

    public static function isSuperAdmin(): bool
    {
        return session('admin_role') === 'super_admin';
    }

    public static function isHotelAdmin(): bool
    {
        return session('admin_role') === 'hotel_admin';
    }

    public static function isParentHotelLogin(): bool
    {
        return self::isHotelAdmin() && (int) session('admin_parent_id', 0) > 0;
    }

    /**
     * @return int[]
     */
    public static function allowedHotelIds(): array
    {
        if (self::isSuperAdmin()) {
            return [];
        }

        $ids = session('admin_hotel_ids', []);
        return array_values(array_filter(array_map('intval', is_array($ids) ? $ids : [])));
    }

    public static function canAccessHotel(int $hotelId): bool
    {
        if (self::isSuperAdmin()) {
            return true;
        }

        return in_array($hotelId, self::allowedHotelIds(), true);
    }

    public static function hasPermission(string $key): bool
    {
        if (self::isSuperAdmin()) {
            return true;
        }

        $permissions = session('admin_permissions', []);
        return !empty($permissions[$key]);
    }

    public static function firstAllowedHotelRoute(int $hotelId): string
    {
        // permission key => [route name, extra params]
        $order = [
            'home' => ['admin.hotel.home', []],
            'taxes' => ['admin.hotel.taxes', []],
            'canc_policy' => ['admin.hotel.res.index', ['resource' => 'hotel-canc-policies']],
            'child_policy' => ['admin.hotel.res.index', ['resource' => 'hotel-child-policies']],
            'about' => ['admin.hotel.about', []],
            'amenities' => ['admin.hotel.amenities', []],
            'rooms' => ['admin.hotel.res.index', ['resource' => 'hotel-rooms']],
            'deals' => ['admin.hotel.res.index', ['resource' => 'hotel-deals']],
            'tariffs' => ['admin.hotel.tariffs', []],
            'restaurant' => ['admin.hotel.res.index', ['resource' => 'hotel-restaurants']],
            'promo_price' => ['admin.hotel.res.index', ['resource' => 'hotel-promo-prices']],
            'promo_inv' => ['admin.hotel.res.index', ['resource' => 'hotel-promo-inventory']],
            'banquets' => ['admin.hotel.banquets', []],
            'attractions' => ['admin.hotel.attractions', []],
            'photos' => ['admin.hotel.res.index', ['resource' => 'hotel-photos']],
        ];

        foreach ($order as $perm => [$routeName, $params]) {
            if (self::hasPermission($perm)) {
                return route($routeName, ['hotelId' => $hotelId] + $params);
            }
        }

        return route('admin.hotels.show', ['hotelId' => $hotelId]);
    }

    public static function refreshHotelAdminHotels(): void
    {
        if (!self::isHotelAdmin()) {
            return;
        }

        $loginId = session('admin_login_id');
        $user = DB::table('tbl_login_detail')->where('fld_login_id', $loginId)->first();
        if (!$user) {
            return;
        }

        if ((int) $user->fld_hotelid > 0) {
            session(['admin_hotel_ids' => [(int) $user->fld_hotelid]]);
        } elseif ((int) $user->fld_parent_id > 0) {
            $ids = DB::table('tbl_hotel_info')
                ->where('fld_parentid', $user->fld_parent_id)
                ->pluck('fld_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            session(['admin_hotel_ids' => $ids]);
        }
    }
}
