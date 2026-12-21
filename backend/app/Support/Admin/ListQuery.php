<?php

namespace App\Support\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared listing behaviour for every admin index page:
 * keyword search, whitelisted sorting, records-per-page, date ranges and CSV export.
 */
class ListQuery
{
    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];
    public const DEFAULT_PER_PAGE = 25;

    public static function perPage(Request $request, int $default = self::DEFAULT_PER_PAGE): int
    {
        $value = (int) $request->input('per_page', $default);

        return in_array($value, self::PER_PAGE_OPTIONS, true) ? $value : $default;
    }

    /**
     * Partial keyword search across several columns (OR).
     *
     * @param  string[]  $columns
     */
    public static function search(Builder $query, ?string $term, array $columns): Builder
    {
        $term = trim((string) $term);
        if ($term === '' || empty($columns)) {
            return $query;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $q) use ($columns, $like, $term) {
            foreach ($columns as $col) {
                $q->orWhere($col, 'like', $like);
            }
            // Allow "#123" or "123" to match the primary id when an id column is part of the search set.
            if (ctype_digit(ltrim($term, '#'))) {
                foreach ($columns as $col) {
                    if (preg_match('/(^|\.)(fld_id|id)$/', $col)) {
                        $q->orWhere($col, (int) ltrim($term, '#'));
                    }
                }
            }
        });
    }

    /**
     * Apply a whitelisted sort. $sortable maps request keys to SQL columns.
     *
     * @param  array<string,string>  $sortable
     * @return array{0:string,1:string} the active [sortKey, direction]
     */
    public static function sort(Builder $query, Request $request, array $sortable, string $defaultKey, string $defaultDir = 'desc'): array
    {
        $key = (string) $request->input('sort', $defaultKey);
        if (!array_key_exists($key, $sortable)) {
            $key = $defaultKey;
        }
        $dir = strtolower((string) $request->input('dir', $defaultDir)) === 'asc' ? 'asc' : 'desc';

        if (isset($sortable[$key])) {
            $query->orderBy($sortable[$key], $dir);
        }

        return [$key, $dir];
    }

    public static function dateRange(Builder $query, Request $request, string $column, string $fromKey = 'date_from', string $toKey = 'date_to'): Builder
    {
        if ($request->filled($fromKey) && self::isDate($request->input($fromKey))) {
            $query->where($column, '>=', $request->input($fromKey));
        }
        if ($request->filled($toKey) && self::isDate($request->input($toKey))) {
            $query->where($column, '<=', $request->input($toKey).(str_contains($column, 'time') ? ' 23:59:59' : ''));
        }

        return $query;
    }

    public static function paginate(Builder $query, Request $request, int $default = self::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        return $query->paginate(self::perPage($request, $default))->withQueryString();
    }

    public static function wantsExport(Request $request): bool
    {
        return $request->input('export') === 'csv';
    }

    /**
     * Stream a CSV of the (already filtered + sorted) query.
     *
     * @param  array<string,string|callable>  $columns  heading => column name on the row, or callable(row): string
     */
    public static function exportCsv(Builder $query, array $columns, string $filename): StreamedResponse
    {
        $filename = preg_replace('/[^A-Za-z0-9_\-]+/', '-', $filename).'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query, $columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens accents correctly
            fputcsv($out, array_keys($columns));

            // Cursor keeps memory flat on large tables (bookings, hotels).
            foreach ($query->cursor() as $row) {
                $line = [];
                foreach ($columns as $col) {
                    $value = is_callable($col) ? $col($row) : ($row->{$col} ?? '');
                    $line[] = self::csvSafe(trim(html_entity_decode(strip_tags((string) $value))));
                }
                fputcsv($out, $line);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection. */
    private static function csvSafe(string $value): string
    {
        return ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) && !is_numeric($value)) ? "'".$value : $value;
    }

    public static function isDate($value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }
}
