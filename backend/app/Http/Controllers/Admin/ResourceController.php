<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Crud\Field;
use App\Admin\Crud\ParentContext;
use App\Admin\Crud\Resource;
use App\Admin\Crud\ResourceRegistry;
use App\Http\Controllers\Controller;
use App\Support\AdminAuth;
use App\Support\Admin\ListQuery;
use App\Support\Admin\TableSchema;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Generic CRUD for every table-backed admin module declared in ResourceRegistry.
 */
class ResourceController extends Controller
{
    // ================================================================ pages

    public function index(Request $request)
    {
        [$res, $ctx] = $this->boot($request);

        $query = $this->baseQuery($res, $ctx);
        ListQuery::search($query, $request->input('q'), $res->searchColumns());
        $this->applyFilters($query, $res, $request, $ctx);

        $default = $res->get('default_sort', ['key' => 'id', 'dir' => 'desc']);
        [$sort, $dir] = ListQuery::sort($query, $request, $res->sortable(), $default['key'], $default['dir']);

        if (ListQuery::wantsExport($request) && $res->can('export')) {
            return ListQuery::exportCsv($query, $this->exportColumns($res, $ctx), $res->title);
        }

        $items = ListQuery::paginate($query, $request, $res->get('per_page', ListQuery::DEFAULT_PER_PAGE));

        return view('admin.crud.index', $this->viewData($res, $ctx) + compact('items', 'sort', 'dir'));
    }

    public function create(Request $request)
    {
        [$res, $ctx] = $this->boot($request);
        abort_unless($res->can('create'), 404);

        return view('admin.crud.form', $this->viewData($res, $ctx) + ['record' => null, 'mode' => 'create']);
    }

    public function store(Request $request)
    {
        [$res, $ctx] = $this->boot($request);
        abort_unless($res->can('create'), 404);

        $this->validateForm($request, $res, $ctx, 'create', null);
        $data = $this->collect($request, $res, $ctx, 'create', null);

        $id = DB::transaction(function () use ($res, $ctx, $request, $data) {
            $data = TableSchema::fillRequired($res->table, $data);
            $id = DB::table($res->table)->insertGetId($data, $res->pk);
            if ($hook = $res->get('after_save')) {
                $hook((int) $id, $data, $request, null, $ctx);
            }

            return $id;
        });

        $msg = $res->singular.' created successfully.';
        if ($request->input('_after') === 'new') {
            return redirect()->to($res->url('create', $ctx))->with('success', $msg);
        }

        return redirect()->to($this->backToIndex($request, $res, $ctx))->with('success', $msg)->with('highlight', $id);
    }

    public function show(Request $request)
    {
        [$res, $ctx] = $this->boot($request);
        abort_unless($res->can('view'), 404);
        $record = $this->findOrFail($res, $ctx, $request->route('id'));

        return view('admin.crud.show', $this->viewData($res, $ctx) + compact('record'));
    }

    public function edit(Request $request)
    {
        [$res, $ctx] = $this->boot($request);
        abort_unless($res->can('edit'), 404);
        $record = $this->findOrFail($res, $ctx, $request->route('id'));

        return view('admin.crud.form', $this->viewData($res, $ctx) + ['record' => $record, 'mode' => 'edit']);
    }

    public function update(Request $request)
    {
        [$res, $ctx] = $this->boot($request);
        abort_unless($res->can('edit'), 404);
        $record = $this->findOrFail($res, $ctx, $request->route('id'));

        $this->validateForm($request, $res, $ctx, 'edit', $record);
        $data = $this->collect($request, $res, $ctx, 'edit', $record);
        $id = $record->{$res->pk};

        DB::transaction(function () use ($res, $ctx, $request, $data, $record, $id) {
            if ($data) {
                DB::table($res->table)->where($res->pk, $id)->update($data);
            }
            if ($hook = $res->get('after_save')) {
                $hook((int) $id, $data, $request, $record, $ctx);
            }
        });

        if ($request->input('_after') === 'stay') {
            return redirect()->to($res->url('edit', $ctx, $id))->with('success', $res->singular.' updated successfully.');
        }

        return redirect()->to($this->backToIndex($request, $res, $ctx))->with('success', $res->singular.' updated successfully.')->with('highlight', $id);
    }

    public function destroy(Request $request)
    {
        [$res, $ctx] = $this->boot($request);
        abort_unless($res->can('delete'), 404);
        $record = $this->findOrFail($res, $ctx, $request->route('id'));

        if ($reason = $this->deleteBlocker($res, $record)) {
            return back()->with('error', $reason);
        }

        $this->deleteRecord($res, $ctx, $record);

        return redirect()->to($this->backToIndex($request, $res, $ctx))->with('success', $res->singular.' deleted.');
    }

    public function toggle(Request $request)
    {
        [$res, $ctx] = $this->boot($request);
        abort_unless($res->can('toggle'), 404);
        $record = $this->findOrFail($res, $ctx, $request->route('id'));
        $s = $res->status();

        $new = $res->isActive($record) ? $s['off'] : $s['on'];
        DB::table($res->table)->where($res->pk, $record->{$res->pk})->update([
            $s['col'] => TableSchema::cast($res->table, $s['col'], $new),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['active' => (string) $new === (string) $s['on']]);
        }

        return back()->with('success', $res->singular.' marked '.((string) $new === (string) $s['on'] ? 'active' : 'inactive').'.');
    }

    public function bulk(Request $request)
    {
        [$res, $ctx] = $this->boot($request);
        abort_unless($res->can('bulk'), 404);

        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Select at least one record first.']);

        $ids = array_map('intval', $validated['ids']);
        // re-scope ids through the base query so nobody can touch another parent's rows
        $rows = $this->baseQuery($res, $ctx)->whereIn('t.'.$res->pk, $ids)->get();

        if ($validated['action'] === 'delete') {
            abort_unless($res->can('delete'), 403);
            $done = 0;
            $skipped = [];
            foreach ($rows as $row) {
                if ($reason = $this->deleteBlocker($res, $row)) {
                    $skipped[] = '#'.$row->{$res->pk};
                    continue;
                }
                $this->deleteRecord($res, $ctx, $row);
                $done++;
            }
            $msg = "$done record(s) deleted.";
            if ($skipped) {
                return back()->with('success', $msg)->with('error', 'Skipped (still in use): '.implode(', ', $skipped));
            }

            return back()->with('success', $msg);
        }

        $s = $res->status() ?? abort(403);
        $value = $validated['action'] === 'activate' ? $s['on'] : $s['off'];
        $count = DB::table($res->table)->whereIn($res->pk, $rows->pluck($res->pk)->all())
            ->update([$s['col'] => TableSchema::cast($res->table, $s['col'], $value)]);

        return back()->with('success', $rows->count().' record(s) '.($validated['action'] === 'activate' ? 'activated' : 'deactivated').'.');
    }

    /** JSON options for a dependent select: [{id,label}]. */
    public function options(Request $request)
    {
        [$res, $ctx] = $this->boot($request);
        $field = $res->field((string) $request->query('field')) ?? abort(404);
        abort_unless($field->get('depends'), 404);

        $rows = [];
        foreach ($field->dependentOptions((string) $request->query('parent', ''), $ctx) as $id => $label) {
            $rows[] = ['id' => (string) $id, 'label' => $label];
        }

        return response()->json($rows);
    }

    // ================================================================ internals

    /** @return array{0:Resource,1:?ParentContext} */
    private function boot(Request $request): array
    {
        $res = ResourceRegistry::find((string) $request->route('resource')) ?? abort(404);

        $type = null;
        $id = null;
        foreach (ParentContext::TYPES as $t => $cfg) {
            if ($request->route($cfg['param']) !== null) {
                $type = $t;
                $id = (int) $request->route($cfg['param']);
            }
        }
        if ($res->parent !== $type) {
            abort(404);
        }
        if (!$res->authorize()) {
            abort(403, 'You do not have permission for this module.');
        }
        if ($type === 'hotel' && !AdminAuth::canAccessHotel($id)) {
            abort(403, 'You do not have access to this hotel.');
        }

        $ctx = ParentContext::resolve($type, $id);
        $res->context = $ctx;

        return [$res, $ctx];
    }

    private function baseQuery(Resource $res, ?ParentContext $ctx): Builder
    {
        $q = DB::table($res->table.' as t')->select(array_merge(['t.*'], $res->get('selects', [])));
        foreach ($res->get('joins', []) as $j) {
            $q->leftJoin($j[0], $j[1], '=', $j[2]);
        }
        if ($ctx && $res->parentCol) {
            $q->where('t.'.$res->parentCol, $ctx->id);
        }
        if ($scope = $res->get('scope')) {
            $scope($q, $ctx);
        }

        return $q;
    }

    private function findOrFail(Resource $res, ?ParentContext $ctx, $id): object
    {
        return $this->baseQuery($res, $ctx)->where('t.'.$res->pk, (int) $id)->first() ?? abort(404);
    }

    private function applyFilters(Builder $query, Resource $res, Request $request, ?ParentContext $ctx): void
    {
        foreach ($res->filters() as $f) {
            $type = $f['type'] ?? 'select';
            if ($type === 'date_range') {
                ListQuery::dateRange($query, $request, $f['col'], $f['key'].'_from', $f['key'].'_to');
                continue;
            }
            if (!$request->filled($f['key'])) {
                continue;
            }
            $value = $request->input($f['key']);
            if (isset($f['apply'])) {
                $f['apply']($query, $value, $ctx);
            } elseif ($type === 'text') {
                $query->where($f['col'], 'like', '%'.addcslashes(trim($value), '%_\\').'%');
            } elseif (!empty($f['csv'])) {
                $query->whereRaw('FIND_IN_SET(?, '.$f['col'].')', [$value]);
            } else {
                $query->where($f['col'], $value);
            }
        }
    }

    private function validateForm(Request $request, Resource $res, ?ParentContext $ctx, string $mode, ?object $record): void
    {
        $rules = [];
        $attributes = [];
        foreach ($res->formFields($mode) as $field) {
            $r = $field->rules($mode, $record);
            if (!$r) {
                continue;
            }
            $rules[$field->name] = $r;
            $attributes[$field->name] = $field->label;
            if ($field->type === 'multiselect') {
                $rules[$field->name.'.*'] = array_merge(['nullable', 'string', 'max:50'], $field->get('item_rules', []));
            }
        }
        $validator = Validator::make($request->all(), $rules, [], $attributes);

        // business rules run in the same pass so every problem is reported at once
        $validator->after(function ($v) use ($request, $res, $ctx, $record) {
            foreach ($res->get('unique', []) as $u) {
                $cols = (array) $u['cols'];
                if ($v->errors()->has($cols[0])) {
                    continue;
                }
                $q = DB::table($res->table);
                foreach ($cols as $fieldName) {
                    $field = $res->field($fieldName);
                    $value = $field->type === 'slug' ? $field->fromRequest($request, null)[1] : $request->input($fieldName);
                    if ($field->type === 'slug' && $value === '') {
                        continue 2;
                    }
                    $q->whereRaw('LOWER(TRIM(`'.$field->col.'`)) = ?', [mb_strtolower(trim((string) $value))]);
                }
                if ($ctx && $res->parentCol) {
                    $q->where($res->parentCol, $ctx->id);
                }
                if ($record) {
                    $q->where($res->pk, '!=', $record->{$res->pk});
                }
                if ($q->exists()) {
                    $v->errors()->add($cols[0], $u['message'] ?? 'This '.strtolower($res->field($cols[0])->label).' already exists.');
                }
            }

            if ($hook = $res->get('validate')) {
                try {
                    $hook($request, $record, $ctx);
                } catch (ValidationException $e) {
                    foreach ($e->errors() as $key => $messages) {
                        foreach ($messages as $m) {
                            $v->errors()->add($key, $m);
                        }
                    }
                }
            }
        });

        $validator->validate();
    }

    private function collect(Request $request, Resource $res, ?ParentContext $ctx, string $mode, ?object $record): array
    {
        $data = [];
        foreach ($res->formFields($mode) as $field) {
            if ($field->get('virtual')) {
                continue;
            }
            [$write, $value] = $field->fromRequest($request, $record);
            if ($write) {
                $data[$field->col] = $value;
            }
        }

        if ($mode === 'create') {
            if ($ctx && $res->parentCol) {
                $data[$res->parentCol] = TableSchema::cast($res->table, $res->parentCol, $ctx->id);
            }
            if (($s = $res->status()) && !array_key_exists($s['col'], $data)) {
                $data[$s['col']] = TableSchema::cast($res->table, $s['col'], $s['on']);
            }
            foreach ($res->get('insert_defaults', []) as $col => $val) {
                $data[$col] ??= $val instanceof \Closure ? $val($request, $ctx) : $val;
            }
        }

        if ($hook = $res->get('before_save')) {
            $data = $hook($data, $request, $record, $ctx);
        }

        // never write unknown columns
        return array_filter($data, fn ($col) => TableSchema::has($res->table, $col), ARRAY_FILTER_USE_KEY);
    }

    private function deleteBlocker(Resource $res, object $row): ?string
    {
        $id = $row->{$res->pk};
        foreach ($res->get('in_use', []) as $u) {
            $q = DB::table($u['table']);
            if (($u['mode'] ?? 'eq') === 'csv') {
                $q->whereRaw('FIND_IN_SET(?, `'.$u['col'].'`)', [$id]);
            } else {
                $q->where($u['col'], $id);
            }
            if ($count = $q->count()) {
                return "Cannot delete “".($row->{$res->fields()[array_key_first($res->fields())]->col} ?? '#'.$id)."”: it is used by {$count} {$u['label']}. Deactivate it instead.";
            }
        }

        return null;
    }

    private function deleteRecord(Resource $res, ?ParentContext $ctx, object $row): void
    {
        DB::transaction(function () use ($res, $ctx, $row) {
            $id = $row->{$res->pk};
            if ($hook = $res->get('before_delete')) {
                $hook($row, $ctx);
            }
            foreach ($res->get('cascade', []) as $c) {
                DB::table($c['table'])->where($c['col'], $id)->delete();
            }
            DB::table($res->table)->where($res->pk, $id)->delete();
        });
    }

    private function exportColumns(Resource $res, ?ParentContext $ctx): array
    {
        $cols = ['ID' => $res->pk];
        foreach ($res->fields() as $f) {
            if (in_array($f->type, ['password', 'image', 'file'], true) || $f->get('virtual')) {
                continue;
            }
            $cols[$f->label] = fn ($row) => html_entity_decode(strip_tags($f->display($row, $ctx, true) === '—' ? '' : $f->display($row, $ctx, false)));
        }
        if ($s = $res->status()) {
            $cols['Status'] = fn ($row) => $res->isActive($row) ? 'Active' : 'Inactive';
        }

        return $cols;
    }

    private function backToIndex(Request $request, Resource $res, ?ParentContext $ctx): string
    {
        $back = (string) $request->input('_back', '');
        $index = $res->url('index', $ctx);

        return ($back !== '' && str_starts_with($back, $index)) ? $back : $index;
    }

    private function viewData(Resource $res, ?ParentContext $ctx): array
    {
        return [
            'res' => $res,
            'ctx' => $ctx,
            'currentHotel' => $ctx && $ctx->type === 'hotel' ? $ctx->record : null,
        ];
    }
}
