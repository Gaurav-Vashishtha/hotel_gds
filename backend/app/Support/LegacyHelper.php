<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LegacyHelper
{
    /** @var array<string,array<int,string>> */
    private static array $columnCache = [];
    public const BOOKING_STATUSES = [
        0 => ['label' => 'PENDING', 'color' => 'amber'],
        1 => ['label' => 'CONFIRMED', 'color' => 'emerald'],
        2 => ['label' => 'CANCELED', 'color' => 'rose'],
        3 => ['label' => 'REJECTED', 'color' => 'slate'],
    ];

    public const STAR_RATINGS = [
        'Budget', '1', '2', '3', '3D', '4', '4D', '5', '5D',
    ];

    /** Star rating is stored as a 1-based index into STAR_RATINGS (0 = not rated). */
    public static function starLabel($value): string
    {
        $v = (string) $value;
        if (ctype_digit($v) && (int) $v >= 1 && (int) $v <= count(self::STAR_RATINGS)) {
            $label = self::STAR_RATINGS[(int) $v - 1];

            return $label === 'Budget' ? 'Budget' : $label.' Star';
        }

        return $v === '' || $v === '0' ? 'Not rated' : $v;
    }

    /** Options for a star-rating select: index => label. */
    public static function starOptions(): array
    {
        $out = [];
        foreach (self::STAR_RATINGS as $i => $label) {
            $out[(string) ($i + 1)] = $label === 'Budget' ? 'Budget' : $label.' Star';
        }

        return $out;
    }

    public const HOTEL_SEARCH_TYPES = [
        1 => 'Hotel',
        2 => 'Resort',
        3 => 'Villa / Palaces',
    ];

    public static function parseCommaIds(?string $value): array
    {
        if (!$value) {
            return [];
        }

        return array_values(array_filter(array_map('intval', explode(',', $value)), fn ($v) => $v > 0));
    }

    public static function usdToInr(): float
    {
        $row = DB::table('tbl_administrator')->where('fld_id', 1)->first();
        return $row ? (float) $row->fld_inrvalue : 54.0;
    }

    public static function formatStatusBadge(int $status): array
    {
        return self::BOOKING_STATUSES[$status] ?? ['label' => 'UNKNOWN', 'color' => 'slate'];
    }

    /**
     * Save an uploaded image into backend/public/{folder} and return its relative path.
     */
    public static function uploadImage(Request $request, string $field, string $folder): ?string
    {
        $imagePath = null;
        if ($request->hasFile($field) && $request->file($field)->isValid()) {
            $image = $request->file($field);
            $ext = $image->getClientOriginalExtension() ?: $image->extension();
            $imageName = time() . '_' . uniqid() . ($ext ? '.' . $ext : '');
            $path = public_path($folder);

            is_dir($path) || mkdir($path, 0755, true);
            $image->move($path, $imageName);

            $imagePath = $folder . '/' . $imageName;
        }

        return $imagePath;
    }

    /**
     * Memoized list of column names for a legacy table.
     *
     * @return string[]
     */
    public static function tableColumns(string $table): array
    {
        if (!isset(self::$columnCache[$table])) {
            self::$columnCache[$table] = Schema::hasTable($table)
                ? Schema::getColumnListing($table)
                : [];
        }

        return self::$columnCache[$table];
    }

    public static function hasColumn(string $table, string $column): bool
    {
        return in_array($column, self::tableColumns($table), true);
    }

    /**
     * The page URL an enquiry form was submitted from, for tbl_feedback.fld_source_url.
     *
     * The frontend sends the browser's window.location.href as `source_url` (exact page incl. query string);
     * the Referer header is only a fallback for clients that do not send it. Returns [] when the column has
     * not been migrated yet, so inserts keep working.
     *
     * @return array<string, string>
     */
    public static function feedbackSourceUrl(Request $request): array
    {
        if (!self::hasColumn('tbl_feedback', 'fld_source_url')) {
            return [];
        }

        $url = trim((string) $request->input('source_url', ''));
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            $url = trim((string) $request->headers->get('referer', ''));
        }
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return [];
        }

        return ['fld_source_url' => Str::limit($url, 2048, '')];
    }

    /**
     * Pick the first existing column from a prioritized list.
     */
    public static function firstColumn(string $table, array $candidates): ?string
    {
        $cols = self::tableColumns($table);
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $cols, true)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Filter a query to active records only when the given status column exists.
     */
    public static function whereActive(Builder $query, string $table, ?string $alias = null, string $column = 'fld_status'): Builder
    {
        if (!self::hasColumn($table, $column)) {
            return $query;
        }
        $qualified = $alias ? "{$alias}.{$column}" : $column;

        return $query->where($qualified, '1');
    }

    /**
     * Filter deals to active records only (checks fld_showstatus and fld_status if present).
     */
    public static function whereActiveDeal(Builder $query, string $alias = 'd'): Builder
    {
        $prefix = $alias !== '' ? "{$alias}." : '';
        if (self::hasColumn('tbl_deals', 'fld_showstatus')) {
            $query->where("{$prefix}fld_showstatus", '1');
        }
        if (self::hasColumn('tbl_deals', 'fld_status')) {
            $query->where("{$prefix}fld_status", '1');
        }

        return $query;
    }

    /**
     * Filter packages to active & published records only (fld_status = 1 and fld_webpublish = 1).
     */
    public static function whereActivePackage(Builder $query, string $alias = ''): Builder
    {
        $prefix = $alias !== '' ? "{$alias}." : '';
        if (self::hasColumn('tbl_trvpart_contents', 'fld_status')) {
            $query->where("{$prefix}fld_status", 1);
        }
        if (self::hasColumn('tbl_trvpart_contents', 'fld_webpublish')) {
            $query->where("{$prefix}fld_webpublish", '1');
        }

        return $query;
    }

    /**
     * Clean legacy PHP addslashes-escaped HTML stored in older CMS tables.
     */
    public static function unescapeLegacyHtml(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }
        $cleaned = $html;
        if (str_contains($cleaned, '\"') || str_contains($cleaned, "\\'")) {
            $cleaned = stripslashes($cleaned);
        }
        // Normalize double-wrapped attribute quotes such as style=""font-size:16px;""
        $cleaned = preg_replace('/=""([^"]*)""/', '="$1"', $cleaned) ?? $cleaned;

        return trim($cleaned);
    }

    /**
     * Extract [nights, days] from text such as "06 Nights / 07 Days" or "3 Nights / Days".
     */
    public static function parsePackageDuration(string $text): ?array
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (!preg_match('/(\d{1,2})\s*Nights?\b/i', $text, $n)) {
            if (preg_match('/(\d{1,2})\s*Days?\b/i', $text, $d) && (int) $d[1] > 1) {
                return [(int) $d[1] - 1, (int) $d[1]];
            }

            return null;
        }
        $nights = (int) $n[1];
        if ($nights <= 0) {
            return null;
        }
        $days = preg_match('/Nights?\W{0,5}(\d{1,2})\s*Days?\b/i', $text, $d) ? (int) $d[1] : $nights + 1;

        return [$nights, $days > $nights ? $days : $nights + 1];
    }

    /**
     * Attach computed `nights` and external `itineraryindia.com` `link_url` to package rows.
     */
    public static function enrichPackages(iterable $packages): array
    {
        $out = [];
        foreach ($packages as $pkg) {
            $days = max(1, (int) ($pkg->fld_days ?? 1));
            $nights = isset($pkg->fld_nights) && $pkg->fld_nights !== null
                ? max(0, (int) $pkg->fld_nights)
                : max(0, $days - 1);

            // Legacy rows keep fld_days = 1; the real duration ("3 Nights / 4 Days") lives in the text.
            if ($nights === 0 && $days <= 1) {
                $parsed = self::parsePackageDuration(
                    ($pkg->fld_shortdesc ?? '').' '.($pkg->fld_title ?? '').' '.($pkg->fld_travelpartner ?? '')
                );
                if ($parsed) {
                    [$nights, $days] = $parsed;
                }
            }
            $pkg->nights = $nights;
            $pkg->fld_days = $days;

            $existingLink = isset($pkg->link_url) ? trim((string) $pkg->link_url) : '';
            if ($existingLink === '' || !preg_match('/^https?:\/\//i', $existingLink)) {
                $rawSlug = trim((string) ($pkg->fld_pagename ?? ''));
                if ($rawSlug === '') {
                    $rawSlug = trim((string) ($pkg->fld_travelpartner ?? ''));
                }
                $slug = Str::slug($rawSlug);
                if ($slug !== '' && !empty($pkg->fld_id)) {
                    $durationPart = $nights > 0
                        ? "{$nights}nights-".($nights + 1).'days'
                        : "{$days}days";
                    $pkg->link_url = "https://{$slug}-{$durationPart}-{$pkg->fld_id}.itineraryindia.com/";
                }
            }

            if (isset($pkg->fld_shortdesc)) {
                $pkg->fld_shortdesc = self::unescapeLegacyHtml((string) $pkg->fld_shortdesc);
            }
            if (isset($pkg->fld_contents)) {
                $pkg->fld_contents = self::unescapeLegacyHtml((string) $pkg->fld_contents);
            }

            $out[] = $pkg;
        }

        return $out;
    }
}
