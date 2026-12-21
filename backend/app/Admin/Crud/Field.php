<?php

namespace App\Admin\Crud;

use App\Support\Admin\Html;
use App\Support\Admin\TableSchema;
use App\Support\LegacyHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One form field of a CRUD resource.
 *
 * Supported types: text, email, url, tel, number, decimal, date, time, textarea, rich,
 * select, multiselect (comma separated ids), checkbox, radio, image, file, password, color, hidden.
 */
class Field
{
    public string $name;
    public string $col;
    public string $label;
    public string $type;
    public bool $required;
    public array $def;
    private ?array $resolvedOptions = null;

    public function __construct(array $def, public Resource $resource)
    {
        $this->def = $def;
        $this->name = $def['name'] ?? $def['col'];
        $this->col = $def['col'] ?? $def['name'];
        $this->label = $def['label'] ?? Str::headline($this->name);
        $this->type = $def['type'] ?? 'text';
        $this->required = (bool) ($def['required'] ?? false);
    }

    public function get(string $key, $default = null)
    {
        return $this->def[$key] ?? $default;
    }

    public function inForm(string $mode): bool
    {
        if ($this->get('form') === false) {
            return false;
        }
        if ($mode === 'edit' && $this->get('create_only')) {
            return false;
        }
        if ($mode === 'create' && $this->get('edit_only')) {
            return false;
        }

        return true;
    }

    public function inList(): bool
    {
        return (bool) $this->get('list', false);
    }

    public function isFile(): bool
    {
        return in_array($this->type, ['image', 'file'], true);
    }

    // ------------------------------------------------------------------ options

    /** @return array<string,string> value => label */
    public function options(?ParentContext $ctx = null, ?object $record = null): array
    {
        if ($dep = $this->get('depends')) {
            return $this->dependentOptions($this->parentValue($record), $ctx);
        }
        if ($this->resolvedOptions !== null) {
            return $this->resolvedOptions;
        }

        $opts = $this->get('options');
        if ($opts instanceof \Closure) {
            $opts = $opts($ctx);
        } elseif ($q = $this->get('options_query')) {
            $query = DB::table($q['table']);
            foreach ($q['where'] ?? [] as $col => $val) {
                $query->where($col, $val);
            }
            if (!empty($q['scope_parent']) && $ctx && $ctx->id) {
                $query->where($q['scope_parent'], $ctx->id);
            }
            $label = $q['label'];
            $rows = $query->orderBy($q['order'] ?? $label)->get([$q['value'].' as v', DB::raw((str_contains($label, '(') ? $label : '`'.$label.'`').' as l')]);
            $opts = [];
            foreach ($rows as $r) {
                $opts[(string) $r->v] = (string) $r->l;
            }
        }

        return $this->resolvedOptions = array_map('strval', (array) ($opts ?? []));
    }

    /** Options of a dependent select for one value of its parent field. */
    public function dependentOptions($parentValue, ?ParentContext $ctx = null): array
    {
        $dep = $this->get('depends');
        if ($parentValue === null || $parentValue === '' || $parentValue === '0') {
            return [];
        }

        return array_map('strval', (array) $dep['options']($parentValue, $ctx));
    }

    /** Current value of the field this one depends on (old input, then the record, then the request). */
    public function parentValue(?object $record)
    {
        $dep = $this->get('depends');
        $parent = $this->resource->field($dep['field']);
        $old = old($dep['field']);
        if ($old !== null) {
            return $old;
        }
        if ($record && $parent) {
            return $record->{$parent->col} ?? null;
        }

        return request()->input($dep['field'], $parent ? $parent->formValue(null) : null);
    }

    // ------------------------------------------------------------------ values

    /** Value to pre-fill the form input with. */
    public function formValue(?object $record, ?ParentContext $ctx = null)
    {
        $old = old($this->name);
        if ($old !== null && !$this->isFile()) {
            return $old;
        }

        if (!$record) {
            $default = $this->get('default');

            return $default instanceof \Closure ? $default($ctx) : $default;
        }

        if ($fn = $this->get('value')) {
            return $fn($record, $ctx);
        }
        $raw = $record->{$this->col} ?? null;

        return match ($this->type) {
            'date' => self::normalizeDate($raw, $this->get('date_format', 'Y-m-d')),
            'multiselect' => array_map('strval', self::splitCsv($raw)),
            'checkbox' => (string) $raw === (string) $this->get('on', '1'),
            'password' => '',
            'rich', 'textarea' => (string) $raw,
            default => $raw,
        };
    }

    /**
     * Convert the submitted request value into the DB value.
     * Returns [true, value] when the column must be written, [false, null] to leave it untouched.
     */
    public function fromRequest(Request $request, ?object $existing): array
    {
        $table = $this->resource->table;

        // on update, a field that was not posted at all is left untouched (never wipe data that was not on the form)
        if ($existing && !$this->isFile() && $this->type !== 'password' && !$request->exists($this->name)) {
            return [false, null];
        }

        switch ($this->type) {
            case 'image':
            case 'file':
                $folder = $this->get('folder', 'uploads/'.$this->resource->key);
                $uploaded = LegacyHelper::uploadImage($request, $this->name, $folder);
                if ($uploaded !== null) {
                    return [true, $uploaded];
                }
                if ($existing && $request->boolean($this->name.'_remove')) {
                    return [true, ''];
                }

                return $existing ? [false, null] : [true, ''];

            case 'password':
                $value = (string) $request->input($this->name, '');
                if ($value === '') {
                    return $existing ? [false, null] : [true, ''];
                }

                return [true, ($this->get('hash') === 'md5') ? md5($value) : $value];

            case 'checkbox':
                $on = $this->get('on', '1');
                $off = $this->get('off', '0');

                return [true, TableSchema::cast($table, $this->col, $request->boolean($this->name) ? $on : $off)];

            case 'multiselect':
                $values = array_values(array_filter(array_map('strval', (array) $request->input($this->name, [])), fn ($v) => $v !== ''));
                $csv = implode(',', $values);
                if ($csv !== '' && $this->get('csv_trailing')) {
                    $csv .= ',';
                }

                return [true, $csv];

            case 'date':
                $value = (string) $request->input($this->name, '');
                if ($value !== '' && ($fmt = $this->get('date_format', 'Y-m-d')) !== 'Y-m-d') {
                    try {
                        $value = \Carbon\Carbon::createFromFormat('Y-m-d', $value)->format($fmt);
                    } catch (\Throwable) {
                        // keep raw
                    }
                }

                return [true, TableSchema::cast($table, $this->col, $value)];

            case 'rich':
                return [true, (string) $request->input($this->name, '')];

            case 'slug':
                $value = trim((string) $request->input($this->name, ''));
                if ($value === '' && ($from = $this->get('from'))) {
                    $value = (string) $request->input($from, '');
                }

                return [true, Str::slug($value)];

            default:
                $value = $request->input($this->name);
                if (is_string($value)) {
                    $value = trim($value);
                }
                if (($value === null || $value === '') && $this->get('default') !== null && !($this->get('default') instanceof \Closure)) {
                    $value = $this->get('default');
                }

                return [true, TableSchema::cast($table, $this->col, $value ?? '')];
        }
    }

    // ------------------------------------------------------------------ validation

    public function rules(string $mode, ?object $existing): array
    {
        if (!$this->inForm($mode) || $this->type === 'hidden') {
            return [];
        }

        $required = $this->required;
        if (in_array($this->type, ['image', 'file', 'password'], true) && $mode === 'edit') {
            // keep the stored file / password when nothing new is supplied
            $required = $required && empty($existing->{$this->col} ?? null) && $this->type !== 'password';
        }

        $rules = [$required ? 'required' : 'nullable'];

        switch ($this->type) {
            case 'email': $rules[] = 'email'; break;
            case 'url': $rules[] = 'url'; break;
            case 'number': $rules[] = 'integer'; break;
            case 'decimal': $rules[] = 'numeric'; break;
            case 'date': $rules[] = 'date'; break;
            case 'multiselect': $rules[] = 'array'; break;
            case 'checkbox': $rules = ['nullable']; break;
            case 'image': $rules[] = 'image'; $rules[] = 'mimes:jpg,jpeg,png,gif,webp,svg'; $rules[] = 'max:'.$this->get('max_kb', 4096); break;
            case 'file': $rules[] = 'file'; $rules[] = 'max:'.$this->get('max_kb', 8192); break;
            case 'password': $rules[] = 'string'; $rules[] = 'min:'.$this->get('min', 4); break;
        }

        if (in_array($this->type, ['select', 'radio', 'multiselect'], true) && !$this->get('free_value')) {
            // only values that were offered may be stored
            if ($this->get('depends')) {
                $allowed = array_keys($this->dependentOptions(request()->input($this->get('depends')['field']), $this->resource->context));
            } else {
                $allowed = array_keys($this->options($this->resource->context));
            }
            $allowed = array_map('strval', $allowed);
            // a value already stored on the record stays valid even if it is no longer offered
            if ($existing && !$this->get('virtual')) {
                $allowed = array_merge($allowed, $this->type === 'multiselect' ? array_map('strval', self::splitCsv($existing->{$this->col} ?? '')) : [(string) ($existing->{$this->col} ?? '')]);
            }
            $in = \Illuminate\Validation\Rule::in(array_merge($allowed, $this->required ? [] : ['', '0']));
            if ($this->type === 'multiselect') {
                $this->def['item_rules'] = [$in];
            } else {
                $rules[] = $in;
            }
        }
        if ($this->get('min') !== null && in_array($this->type, ['number', 'decimal'], true)) {
            $rules[] = 'min:'.$this->get('min');
        }
        if ($this->get('max') !== null && in_array($this->type, ['number', 'decimal'], true)) {
            $rules[] = 'max:'.$this->get('max');
        }
        if (in_array($this->type, ['text', 'email', 'url', 'tel', 'textarea', 'slug', 'color'], true)) {
            $max = $this->get('maxlength') ?? TableSchema::maxLength($this->resource->table, $this->col);
            if ($max) {
                $rules[] = 'max:'.$max;
            }
        }
        if ($after = $this->get('after_field')) {
            $rules[] = 'after_or_equal:'.$after;
        }

        return array_merge($rules, (array) $this->get('rules', []));
    }

    // ------------------------------------------------------------------ display

    /** Plain/HTML-safe display string for list & view pages. */
    public function display(object $row, ?ParentContext $ctx = null, bool $forList = false): string
    {
        if ($fmt = $this->get('display')) {
            return (string) $fmt($row, $ctx);
        }
        $alias = $this->get('display_col');
        $raw = $alias ? ($row->{$alias} ?? null) : ($row->{$this->col} ?? null);

        if ($alias) {
            return e((string) ($raw ?: '—'));
        }

        switch ($this->type) {
            case 'select':
            case 'radio':
                $opts = $this->options($ctx, $row);

                return e($opts[(string) $raw] ?? ((string) $raw === '' || (string) $raw === '0' ? '—' : (string) $raw));
            case 'multiselect':
                $opts = $this->options($ctx, $row);
                $labels = array_map(fn ($v) => $opts[(string) $v] ?? $v, self::splitCsv($raw));

                return $labels ? e(implode(', ', $labels)) : '—';
            case 'checkbox':
                return (string) $raw === (string) $this->get('on', '1') ? 'Yes' : 'No';
            case 'image':
                if (!$raw) {
                    return '—';
                }
                $url = e(self::fileUrl($raw, $this->get('legacy_folder')));

                return '<img src="'.$url.'" alt="" loading="lazy" class="'.($forList ? 'h-10 w-14' : 'max-h-48 max-w-full').' object-cover rounded-lg border border-slate-200">';
            case 'file':
                return $raw ? '<a class="text-blue-600 hover:underline" target="_blank" href="'.e(self::fileUrl($raw, $this->get('legacy_folder'))).'">'.e(basename((string) $raw)).'</a>' : '—';
            case 'password':
                return '••••••';
            case 'rich':
            case 'textarea':
                if ($forList) {
                    return e(Str::limit(trim(html_entity_decode(strip_tags((string) $raw))), 90));
                }

                return $this->type === 'rich' ? Html::clean((string) $raw) : nl2br(e((string) $raw));
            case 'date':
                $d = self::normalizeDate($raw, $this->get('date_format', 'Y-m-d'));

                return $d ? e(\Carbon\Carbon::parse($d)->format('d M Y')) : '—';
            case 'decimal':
                return $raw === null || $raw === '' ? '—' : e(number_format((float) $raw, 2));
            default:
                $s = (string) $raw;

                return $s === '' ? '—' : e($forList ? Str::limit($s, 70) : $s);
        }
    }

    // ------------------------------------------------------------------ helpers

    public static function splitCsv($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $value)), fn ($v) => $v !== '' && $v !== '0'));
    }

    /** Normalise legacy date strings (Y-m-d, d-m-Y, d/m/Y, zero dates) to Y-m-d for <input type=date>. */
    public static function normalizeDate($raw, string $format = 'Y-m-d'): string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || str_starts_with($raw, '0000-00-00')) {
            return '';
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
        if (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$#', $raw, $m)) {
            // legacy forms used dd-mm-yyyy; honour an explicit m-d-Y format when configured
            [$d, $mo] = str_starts_with($format, 'm') ? [$m[2], $m[1]] : [$m[1], $m[2]];

            return sprintf('%04d-%02d-%02d', $m[3], $mo, $d);
        }
        try {
            return \Carbon\Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return '';
        }
    }

    /** Public URL for a stored upload path (Laravel uploads/ or legacy images folder). */
    public static function fileUrl(string $path, ?string $legacyFolder = null): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        if (str_starts_with($path, 'uploads/')) {
            return asset($path);
        }
        $path = ltrim($path, '/');
        if ($legacyFolder && !str_contains($path, '/')) {
            $path = trim($legacyFolder, '/').'/'.$path;
        }

        return url('legacy-images/'.$path);
    }
}
