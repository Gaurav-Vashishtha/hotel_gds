<?php

namespace App\Admin\Crud;

use App\Admin\Crud\Definitions\Cms;
use App\Admin\Crud\Definitions\Geo;
use App\Admin\Crud\Definitions\Hotel;
use App\Admin\Crud\Definitions\Masters;

/**
 * Central list of every generic CRUD module. Definitions are built lazily once per request.
 */
class ResourceRegistry
{
    /** @var array<string,array>|null */
    private static ?array $defs = null;

    /** @var array<string,Resource> */
    private static array $built = [];

    /** City CMS sections, in tab order. */
    public const CITY_SECTIONS = [
        'locations' => 'Locations',
        'city-pages' => 'Pages',
        'page-types' => 'Page Types',
        'menu-types' => 'Menus',
        'albums' => 'Albums',
        'city-photos' => 'Photos',
        'reviews' => 'Reviews',
        'city-pois' => 'Places of Interest',
    ];

    private static function defs(): array
    {
        if (self::$defs === null) {
            self::$defs = [];
            foreach ([Masters::definitions(), Geo::definitions(), Hotel::definitions(), Cms::definitions()] as $group) {
                foreach ($group as $def) {
                    self::$defs[$def['key']] = $def;
                }
            }
        }

        return self::$defs;
    }

    public static function find(string $key): ?Resource
    {
        if (isset(self::$built[$key])) {
            return self::$built[$key];
        }
        $def = self::defs()[$key] ?? null;

        return $def ? self::$built[$key] = new Resource($def) : null;
    }

    /** @return string[] */
    public static function keys(): array
    {
        return array_keys(self::defs());
    }

    /** @return array<string,array{0:string,1:string}> key => [label, icon] */
    public static function menuMasters(): array
    {
        return Masters::MENU;
    }

    /** Breadcrumb trail (label => url) for a resource's index page. */
    public static function breadcrumbs(Resource $res, ?ParentContext $ctx): array
    {
        $crumbs = [];
        if ($ctx) {
            switch ($ctx->type) {
                case 'hotel':
                    $crumbs['Hotels'] = route('admin.hotels.index');
                    $crumbs[$ctx->label()] = \Illuminate\Support\Facades\Route::has('admin.hotels.show')
                        ? route('admin.hotels.show', ['hotelId' => $ctx->id]) : null;
                    break;
                case 'city':
                    $crumbs['Cities'] = route('admin.res.index', ['resource' => 'cities']);
                    $crumbs[$ctx->label()] = null;
                    break;
                case 'country':
                    $crumbs['Countries'] = route('admin.res.index', ['resource' => 'countries']);
                    $crumbs[$ctx->label()] = null;
                    break;
                case 'state':
                    $crumbs['States'] = route('admin.res.index', ['resource' => 'states']);
                    $crumbs[$ctx->label()] = null;
                    break;
                case 'listing':
                    $crumbs['Info Categories'] = route('admin.res.index', ['resource' => 'listing-categories']);
                    $crumbs[$ctx->label()] = null;
                    break;
            }
        }
        $crumbs[$res->title] = $res->url('index', $ctx);

        return $crumbs;
    }

    /** Tabs shown above a scoped (non-hotel) resource, e.g. a city's CMS sections. */
    public static function siblings(?ParentContext $ctx): array
    {
        if (!$ctx) {
            return [];
        }
        $current = request()->route('resource');
        $keys = match ($ctx->type) {
            'city' => array_keys(self::CITY_SECTIONS),
            'country' => ['country-pages'],
            'state' => ['state-pages'],
            'listing' => ['listing-items'],
            default => [],
        };
        $tabs = [];
        foreach ($keys as $key) {
            $res = self::find($key);
            if (!$res || !$res->authorize()) {
                continue;
            }
            $tabs[] = [
                'label' => self::CITY_SECTIONS[$key] ?? $res->title,
                'url' => $res->url('index', $ctx),
                'active' => $current === $key,
            ];
        }

        return count($tabs) > 1 ? $tabs : [];
    }
}
