<?php

namespace App\Admin\Crud;

use App\Support\AdminAuth;
use Illuminate\Support\Str;

/**
 * Declarative definition of an admin CRUD module backed by one legacy table.
 *
 * Definition keys (all optional unless noted):
 *  key*, title*, singular, table*, pk (fld_id), description,
 *  parent (hotel|city|country|state) + parent_col,
 *  access ('super' or a hotel permission key such as 'restaurant'),
 *  fields* (see Field), groups (group key => heading),
 *  status (['col','on','off']), joins, selects, search (columns), filters, columns,
 *  default_sort (['key','dir']), can (['create','edit','view','delete','export','bulk','toggle']),
 *  unique, in_use, cascade, before_save, after_save, before_delete, insert_defaults,
 *  row_actions, page_actions, per_page.
 */
class Resource
{
    public string $key;
    public string $title;
    public string $singular;
    public string $table;
    public string $pk;
    public ?string $parent;
    public ?string $parentCol;
    public array $def;
    /** Parent record of the current request (set by the controller). */
    public ?ParentContext $context = null;
    /** @var Field[] */
    private array $fields = [];

    public function __construct(array $def)
    {
        $this->def = $def;
        $this->key = $def['key'];
        $this->title = $def['title'];
        $this->singular = $def['singular'] ?? Str::singular($def['title']);
        $this->table = $def['table'];
        $this->pk = $def['pk'] ?? 'fld_id';
        $this->parent = $def['parent'] ?? null;
        $this->parentCol = $def['parent_col'] ?? null;

        foreach ($def['fields'] ?? [] as $f) {
            $field = new Field($f, $this);
            $this->fields[$field->name] = $field;
        }
    }

    public function get(string $key, $default = null)
    {
        return $this->def[$key] ?? $default;
    }

    /** @return Field[] */
    public function fields(): array
    {
        return $this->fields;
    }

    public function field(string $name): ?Field
    {
        return $this->fields[$name] ?? null;
    }

    /** @return Field[] */
    public function formFields(string $mode): array
    {
        return array_filter($this->fields, fn (Field $f) => $f->inForm($mode));
    }

    /** Form fields grouped by section, preserving declaration order. */
    public function groupedFormFields(string $mode): array
    {
        $headings = $this->get('groups', []);
        $groups = [];
        foreach ($this->formFields($mode) as $field) {
            $g = $field->get('group', '_default');
            $groups[$g] ??= ['title' => $headings[$g] ?? ($g === '_default' ? null : Str::headline($g)), 'fields' => []];
            $groups[$g]['fields'][] = $field;
        }

        return $groups;
    }

    /** @return Field[] */
    public function listFields(): array
    {
        return array_filter($this->fields, fn (Field $f) => $f->inList());
    }

    public function can(string $ability): bool
    {
        $can = $this->get('can', ['create', 'edit', 'view', 'delete', 'export', 'bulk', 'toggle']);
        if (!in_array($ability, $can, true)) {
            return false;
        }
        if ($ability === 'toggle' || $ability === 'bulk') {
            return $ability === 'bulk' ? ($this->status() !== null || in_array('delete', $can, true)) : $this->status() !== null;
        }

        return true;
    }

    public function status(): ?array
    {
        $s = $this->def['status'] ?? null;

        return is_array($s) ? array_merge(['col' => 'fld_status', 'on' => '1', 'off' => '0'], $s) : null;
    }

    public function isActive(object $row): bool
    {
        $s = $this->status();

        return $s ? (string) ($row->{$s['col']} ?? '') === (string) $s['on'] : true;
    }

    /** Is the current admin allowed to use this resource at all? */
    public function authorize(): bool
    {
        $access = $this->get('access', 'super');
        if (AdminAuth::isSuperAdmin()) {
            return true;
        }
        if ($access === 'super' || $this->parent !== 'hotel') {
            return false;
        }
        if ($access === 'any') {
            return AdminAuth::isHotelAdmin();
        }

        return AdminAuth::hasPermission($access);
    }

    public function routeName(string $action, ?ParentContext $ctx): string
    {
        return ($ctx ? $ctx->routePrefix() : 'admin.res').'.'.$action;
    }

    public function url(string $action, ?ParentContext $ctx = null, $id = null, array $query = []): string
    {
        $params = ['resource' => $this->key];
        if ($ctx) {
            $params[$ctx->param()] = $ctx->id;
        }
        if ($id !== null) {
            $params['id'] = $id;
        }

        return route($this->routeName($action, $ctx), array_merge($params, $query));
    }

    /** Searchable SQL columns (explicit or derived from text-like list fields). */
    public function searchColumns(): array
    {
        if ($cols = $this->get('search')) {
            return $cols;
        }
        $cols = ['t.'.$this->pk];
        foreach ($this->fields as $f) {
            if (in_array($f->type, ['text', 'email', 'tel', 'url', 'slug', 'textarea'], true) && !$f->get('virtual') && !$f->get('display_col') && $f->get('searchable', $f->inList())) {
                $cols[] = 't.'.$f->col;
            }
        }

        return $cols;
    }

    /** @return array<string,string> sort key => SQL column */
    public function sortable(): array
    {
        $sortable = ['id' => 't.'.$this->pk];
        foreach ($this->listFields() as $f) {
            if ($f->get('sortable', !in_array($f->type, ['image', 'file', 'rich', 'textarea', 'multiselect'], true))) {
                $sortable[$f->name] = $f->get('sort_col', $f->get('display_col') ?: 't.'.$f->col);
            }
        }
        if ($s = $this->status()) {
            $sortable['status'] = 't.'.$s['col'];
        }

        return array_merge($sortable, $this->get('sortable', []));
    }

    public function filters(): array
    {
        $filters = $this->get('filters', []);
        if (($s = $this->status()) && $this->get('status_filter', true)) {
            $filters[] = ['key' => 'status', 'label' => 'Status', 'col' => 't.'.$s['col'], 'options' => [$s['on'] => 'Active', $s['off'] => 'Inactive']];
        }

        return $filters;
    }
}
