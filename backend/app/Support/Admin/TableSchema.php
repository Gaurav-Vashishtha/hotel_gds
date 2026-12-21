<?php

namespace App\Support\Admin;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Lightweight introspection of the legacy tables so generic CRUD can cast values
 * to the real column types, derive max lengths and fill NOT NULL columns on insert.
 */
class TableSchema
{
    /** @var array<string,array<string,array>> */
    private static array $memo = [];

    /**
     * @return array<string,array{type:string,base:string,length:?int,nullable:bool,default:mixed,auto:bool}>
     */
    public static function columns(string $table): array
    {
        if (isset(self::$memo[$table])) {
            return self::$memo[$table];
        }

        $loader = function () use ($table) {
            $cols = [];
            foreach (DB::select('SHOW COLUMNS FROM `'.str_replace('`', '', $table).'`') as $c) {
                preg_match('/^([a-z]+)(?:\((\d+))?/i', $c->Type, $m);
                $cols[$c->Field] = [
                    'type' => strtolower($c->Type),
                    'base' => strtolower($m[1] ?? $c->Type),
                    'length' => isset($m[2]) ? (int) $m[2] : null,
                    'nullable' => $c->Null === 'YES',
                    'default' => $c->Default,
                    'auto' => str_contains((string) $c->Extra, 'auto_increment'),
                ];
            }

            return $cols;
        };

        // Schema never changes at runtime; cache briefly to avoid a SHOW COLUMNS per request.
        try {
            $cols = Cache::remember('admin_schema_'.DB::getDatabaseName().'_'.$table, 3600, $loader);
        } catch (\Throwable $e) {
            $cols = $loader();
        }

        return self::$memo[$table] = $cols;
    }

    public static function has(string $table, string $column): bool
    {
        return array_key_exists($column, self::columns($table));
    }

    public static function isNumeric(string $table, string $column): bool
    {
        $base = self::columns($table)[$column]['base'] ?? '';

        return in_array($base, ['int', 'tinyint', 'smallint', 'mediumint', 'bigint', 'decimal', 'float', 'double'], true);
    }

    public static function cast(string $table, string $column, $value)
    {
        $meta = self::columns($table)[$column] ?? null;
        if (!$meta) {
            return $value;
        }
        if ($value === null) {
            return $meta['nullable'] ? null : self::emptyValue($meta);
        }

        return match (true) {
            in_array($meta['base'], ['int', 'tinyint', 'smallint', 'mediumint', 'bigint'], true) => (int) $value,
            in_array($meta['base'], ['decimal', 'float', 'double'], true) => (float) $value,
            in_array($meta['base'], ['date', 'datetime', 'timestamp'], true) => ($value === '' ? ($meta['nullable'] ? null : self::emptyValue($meta)) : $value),
            default => (string) $value,
        };
    }

    public static function maxLength(string $table, string $column): ?int
    {
        $meta = self::columns($table)[$column] ?? null;
        if (!$meta || !in_array($meta['base'], ['varchar', 'char'], true)) {
            return null;
        }

        return $meta['length'];
    }

    /**
     * Fill every NOT NULL column without a default so inserts also succeed on strict MySQL servers.
     */
    public static function fillRequired(string $table, array $data): array
    {
        foreach (self::columns($table) as $name => $meta) {
            if ($meta['auto'] || array_key_exists($name, $data) || $meta['nullable'] || $meta['default'] !== null) {
                continue;
            }
            $data[$name] = self::emptyValue($meta);
        }

        return $data;
    }

    private static function emptyValue(array $meta)
    {
        return match (true) {
            in_array($meta['base'], ['int', 'tinyint', 'smallint', 'mediumint', 'bigint', 'decimal', 'float', 'double'], true) => 0,
            $meta['base'] === 'date' => now()->format('Y-m-d'),
            in_array($meta['base'], ['datetime', 'timestamp'], true) => now()->format('Y-m-d H:i:s'),
            $meta['base'] === 'enum' => self::firstEnum($meta['type']),
            default => '',
        };
    }

    private static function firstEnum(string $type): string
    {
        return preg_match("/enum\('([^']*)'/", $type, $m) ? $m[1] : '';
    }
}
