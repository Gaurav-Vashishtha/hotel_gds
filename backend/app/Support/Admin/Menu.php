<?php

namespace App\Support\Admin;

use App\Admin\Crud\ResourceRegistry;
use App\Support\AdminAuth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Sidebar navigation definition. Every item is permission-aware and knows when it is active.
 */
class Menu
{
    public static function build(?int $hotelId = null, ?object $hotel = null): array
    {
        $super = AdminAuth::isSuperAdmin();
        $parent = AdminAuth::isParentHotelLogin();
        $groups = [];

        $groups[] = ['key' => 'overview', 'label' => 'Overview', 'icon' => 'home', 'flat' => true, 'items' => array_filter([
            self::route('Dashboard', 'admin.dashboard', [], 'home', ['admin.dashboard']),
            self::route('Hotels', 'admin.hotels.index', [], 'building', ['admin.hotels.index', 'admin.hotels.create', 'admin.hotels.edit', 'admin.hotels.show']),
            $super ? self::route('New Registrations', 'admin.hotels.pending', [], 'sparkles', ['admin.hotels.pending'], self::pendingCount()) : null,
        ])];

        if ($hotelId) {
            $h = fn (string $perm) => AdminAuth::hasPermission($perm);
            $p = ['hotelId' => $hotelId];
            $groups[] = ['key' => 'hotel', 'label' => $hotel->fld_hotelname ?? ('Hotel #'.$hotelId), 'icon' => 'building', 'accent' => true, 'items' => array_filter([
                self::route('Hotel Overview', 'admin.hotels.show', ['hotelId' => $hotelId], 'eye', ['admin.hotels.show']),
                $h('home') ? self::route('Home Content', 'admin.hotel.home', $p, 'home', ['admin.hotel.home*']) : null,
                $h('home') ? self::route('Property Information', 'admin.hotel.main-info', $p, 'document', ['admin.hotel.main-info*']) : null,
                $h('about') ? self::route('About Us', 'admin.hotel.about', $p, 'info', ['admin.hotel.about*']) : null,
                $h('taxes') ? self::route('Taxes', 'admin.hotel.taxes', $p, 'currency', ['admin.hotel.taxes*']) : null,
                $h('canc_policy') ? self::res('Cancellation Policy', 'hotel-canc-policies', 'hotel', $hotelId, 'document') : null,
                $h('child_policy') ? self::res('Child Policy', 'hotel-child-policies', 'hotel', $hotelId, 'users') : null,
                $h('amenities') ? self::route('Amenities', 'admin.hotel.amenities', $p, 'check-circle', ['admin.hotel.amenities*']) : null,
                $h('rooms') ? self::res('Rooms', 'hotel-rooms', 'hotel', $hotelId, 'squares') : null,
                $h('deals') ? self::res('Deals', 'hotel-deals', 'hotel', $hotelId, 'tag') : null,
                $h('tariffs') ? self::route('Online Rates (B2C)', 'admin.hotel.tariffs', $p, 'chart', ['admin.hotel.tariffs']) : null,
                $h('tariffs') ? self::route('B2B / Offline Rates', 'admin.hotel.tariffs-b2b', $p, 'chart', ['admin.hotel.tariffs-b2b']) : null,
                $h('tariffs') ? self::route('Rate Inclusions', 'admin.hotel.rate-inclusions', $p, 'list', ['admin.hotel.rate-inclusions*']) : null,
                $h('tariffs') ? self::res('Special Rates', 'hotel-special-rates', 'hotel', $hotelId, 'star') : null,
                $h('promo_price') ? self::res('Promotional Prices', 'hotel-promo-prices', 'hotel', $hotelId, 'tag') : null,
                $h('promo_inv') ? self::res('Promotional Inventory', 'hotel-promo-inventory', 'hotel', $hotelId, 'inbox') : null,
                $h('restaurant') ? self::res('Restaurants', 'hotel-restaurants', 'hotel', $hotelId, 'briefcase') : null,
                $h('banquets') ? self::route('Banquets', 'admin.hotel.banquets', $p, 'users', ['admin.hotel.banquets*']) : null,
                $h('attractions') ? self::route('Attractions', 'admin.hotel.attractions', $p, 'map', ['admin.hotel.attractions*']) : null,
                $h('home') ? self::route('FAQs', 'admin.hotel.faqs', $p, 'chat', ['admin.hotel.faqs*']) : null,
                $h('photos') ? self::res('Photo Gallery', 'hotel-photos', 'hotel', $hotelId, 'photo') : null,
                self::res('Bank Accounts', 'hotel-accounts', 'hotel', $hotelId, 'currency'),
                self::res('Testimonials', 'testimonials', 'hotel', $hotelId, 'chat'),
                $h('cms') ? self::route('Meta Tags & SEO', 'admin.hotel.metas', $p, 'globe', ['admin.hotel.metas*']) : null,
            ])];
        }

        $groups[] = ['key' => 'bookings', 'label' => 'Bookings & Inventory', 'icon' => 'ticket', 'items' => array_filter([
            ($super || AdminAuth::hasPermission('booking')) ? self::route('All Bookings', 'admin.bookings.index', [], 'ticket', ['admin.bookings.index', 'admin.bookings.show', 'admin.bookings.voucher']) : null,
            $super ? self::route('Direct Bookings', 'admin.bookings.direct', [], 'plus', ['admin.bookings.direct*']) : null,
            $super ? self::route('Cancelled Bookings', 'admin.bookings.cancelled', [], 'x-circle', ['admin.bookings.cancelled']) : null,
            ($super || AdminAuth::hasPermission('inventory')) ? self::route('Stop Selling', 'admin.stop-selling.index', [], 'power', ['admin.stop-selling.*']) : null,
            $super ? self::res('Promotional Prices', 'promo-prices', null, null, 'tag') : null,
            $super ? self::res('Promotional Inventory', 'promo-inventory', null, null, 'inbox') : null,
            $super ? self::route('Promotional Deals', 'admin.prom-deals.index', [], 'sparkles', ['admin.prom-deals.*']) : null,
            $super ? self::route('Last Minute Deals', 'admin.last-minute.index', [], 'calendar', ['admin.last-minute.*']) : null,
            $super ? self::route('Hotel Ranking', 'admin.rankings.hotels', [], 'bars', ['admin.rankings.hotels*']) : null,
            $super ? self::route('Deal Hotel Ranking', 'admin.rankings.deals', [], 'bars', ['admin.rankings.deals*']) : null,
        ])];

        if ($super) {
            $groups[] = ['key' => 'geo', 'label' => 'Locations & Content', 'icon' => 'globe', 'items' => array_filter([
                self::res('Countries', 'countries', null, null, 'globe', ['country']),
                self::res('States', 'states', null, null, 'map', ['state']),
                self::res('Cities', 'cities', null, null, 'building', ['city']),
                self::res('City Wise Attractions', 'city-attractions', null, null, 'star'),
                self::res('Events', 'events', null, null, 'calendar'),
                self::res('Package Categories', 'package-categories', null, null, 'squares'),
                self::res('Travel Packages', 'packages', null, null, 'briefcase'),
            ])];

            $isPages = fn (?string $section) => request()->route('resource') === 'gds-pages' && request()->routeIs('admin.res.*')
                && (string) request('section', '') === (string) $section;
            $groups[] = ['key' => 'cms', 'label' => 'Manage Footer', 'icon' => 'document', 'items' => array_filter([
                self::route('All Pages', 'admin.res.index', ['resource' => 'gds-pages'], 'list', [], null,
                    fn () => request()->route('resource') === 'gds-pages' && !in_array((string) request('section', ''), ['footer', 'gds'], true)),
                self::route('Footer Pages', 'admin.res.index', ['resource' => 'gds-pages', 'section' => 'footer'], 'document', [], null, fn () => $isPages('footer')),
                self::route('GDS Service Pages', 'admin.res.index', ['resource' => 'gds-pages', 'section' => 'gds'], 'globe', [], null, fn () => $isPages('gds')),
                self::route('Add New Page', 'admin.res.create', ['resource' => 'gds-pages'], 'plus', [], null,
                    fn () => request()->route('resource') === 'gds-pages' && request()->routeIs('admin.res.create')),
            ])];

            $masters = [];
            foreach (ResourceRegistry::menuMasters() as $key => [$label, $icon]) {
                $masters[] = self::res($label, $key, null, null, $icon);
            }
            $masters[] = self::route('Currency Management', 'admin.res.index', ['resource' => 'currencies'], 'currency', [], null, fn () => request()->route('resource') === 'currencies');
            $groups[] = ['key' => 'masters', 'label' => 'Masters & Rules', 'icon' => 'cog', 'items' => array_filter($masters)];

            $listing = [self::res('Info Categories', 'listing-categories', null, null, 'list')];
            foreach (self::listingCategories() as $sub) {
                $listing[] = self::route($sub->fld_name, 'admin.listing.res.index', ['subId' => $sub->fld_id, 'resource' => 'listing-items'], 'dot', [], null,
                    fn () => (int) request()->route('subId') === (int) $sub->fld_id);
            }
            $groups[] = ['key' => 'listing', 'label' => 'Hotel Info Master', 'icon' => 'list', 'items' => array_filter($listing)];

            $groups[] = ['key' => 'engagement', 'label' => 'Customers', 'icon' => 'chat', 'items' => array_filter([
                self::res('Feedback', 'feedback', null, null, 'chat'),
                self::res('Enquiries', 'enquiries', null, null, 'inbox'),
            ])];
        }

        $groups[] = ['key' => 'settings', 'label' => 'Users & Settings', 'icon' => 'users', 'items' => array_filter([
            ($super || $parent) ? self::route('Hotel Logins', 'admin.hotel-logins.index', [], 'key', ['admin.hotel-logins.*']) : null,
            $super ? self::route('Travel Agents', 'admin.agent-logins.index', [], 'users', ['admin.agent-logins.*']) : null,
            self::route('Change Password', 'admin.change-password', [], 'cog', ['admin.change-password*']),
        ])];

        // mark groups that contain the active page so they render expanded
        foreach ($groups as &$g) {
            $g['active'] = (bool) array_filter($g['items'], fn ($i) => $i['active']);
        }

        return array_values(array_filter($groups, fn ($g) => !empty($g['items'])));
    }

    private static function route(string $label, string $name, array $params, string $icon, array $patterns, $badge = null, ?\Closure $activeFn = null): ?array
    {
        if (!Route::has($name)) {
            return null;
        }
        $active = $activeFn ? (bool) $activeFn() : ($patterns && request()->routeIs(...$patterns));

        return ['label' => $label, 'url' => route($name, $params), 'icon' => $icon, 'active' => $active, 'badge' => $badge];
    }

    /** Link to a generic CRUD resource; also active for child scopes (e.g. a country's pages). */
    private static function res(string $label, string $key, ?string $parent, ?int $parentId, string $icon, array $childScopes = []): ?array
    {
        $res = ResourceRegistry::find($key);
        if (!$res || !$res->authorize()) {
            return null;
        }
        $routeBase = $parent ? 'admin.'.$parent.'.res' : 'admin.res';
        $params = ['resource' => $key] + ($parent ? [\App\Admin\Crud\ParentContext::TYPES[$parent]['param'] => $parentId] : []);
        if (!Route::has($routeBase.'.index')) {
            return null;
        }
        $active = request()->route('resource') === $key && request()->routeIs($routeBase.'.*');
        foreach ($childScopes as $scope) {
            $active = $active || request()->routeIs('admin.'.$scope.'.res.*');
        }

        return ['label' => $label, 'url' => route($routeBase.'.index', $params), 'icon' => $icon, 'active' => $active, 'badge' => null];
    }

    private static function pendingCount(): ?int
    {
        static $count = null;
        $count ??= DB::table('tbl_hotel_info')->where('byfront', '1')->where('fld_status', 0)->count();

        return $count ?: null;
    }

    private static function listingCategories()
    {
        static $rows = null;

        return $rows ??= DB::table('tbl_sub_category')->orderBy('fld_order_no')->get(['fld_id', 'fld_name']);
    }
}
