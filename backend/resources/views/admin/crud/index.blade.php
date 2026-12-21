@extends('admin.layouts.app')
@php
    /** @var \App\Admin\Crud\Resource $res */
    $listFields = $res->listFields();
    $status = $res->status();
    $filters = $res->filters();
    $sortable = $res->sortable();
    $activeFilterKeys = collect($filters)->flatMap(fn ($f) => ($f['type'] ?? 'select') === 'date_range' ? [$f['key'].'_from', $f['key'].'_to'] : [$f['key']])->all();
    $isFiltered = request()->filled('q') || collect($activeFilterKeys)->contains(fn ($k) => request()->filled($k));
    $resetUrl = $res->url('index', $ctx);
    $canBulk = $res->can('bulk') && ($res->can('delete') || $status);
    $colCount = count($listFields) + 2 + ($status ? 1 : 0) + ($canBulk ? 1 : 0);
    $highlight = session('highlight');
@endphp
@section('title', $res->title)
@section('page_title', $res->title)

@section('content')
    @include('admin.crud._context-header')

    <x-admin.page-header :title="$res->title" :subtitle="$res->get('description')" :breadcrumbs="$breadcrumbs ?? \App\Admin\Crud\ResourceRegistry::breadcrumbs($res, $ctx)">
        @if($pageActions = $res->get('page_actions'))
            @foreach($pageActions($ctx) as $a)
                <a href="{{ $a['url'] }}" class="btn btn-secondary"><x-admin.icon :name="$a['icon'] ?? 'external'"/>{{ $a['label'] }}</a>
            @endforeach
        @endif
        @if($res->can('export') && $items->total())
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'page' => null]) }}" class="btn btn-secondary" download><x-admin.icon name="download"/>Export CSV</a>
        @endif
        @if($res->can('create'))
            <a href="{{ $res->url('create', $ctx) }}" class="btn btn-primary"><x-admin.icon name="plus"/>Add {{ $res->singular }}</a>
        @endif
    </x-admin.page-header>

    <div class="card">
        {{-- Toolbar: search + filters --}}
        <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
            <input type="hidden" name="sort" value="{{ request('sort') }}">
            <input type="hidden" name="dir" value="{{ request('dir') }}">
            <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            <div class="relative flex-1 min-w-[220px]">
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                <label for="listSearch" class="sr-only">Search</label>
                <input id="listSearch" type="search" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($res->title) }}…" class="input pl-9">
            </div>
            @foreach($filters as $f)
                @php $ftype = $f['type'] ?? 'select'; @endphp
                @if($ftype === 'date_range')
                    <div class="flex items-center gap-1.5" title="{{ $f['label'] }}">
                        <label class="sr-only" for="ff_{{ $f['key'] }}_from">{{ $f['label'] }} from</label>
                        <input id="ff_{{ $f['key'] }}_from" type="date" name="{{ $f['key'] }}_from" value="{{ request($f['key'].'_from') }}" class="input w-auto py-1.5">
                        <span class="text-xs text-slate-400">to</span>
                        <label class="sr-only" for="ff_{{ $f['key'] }}_to">{{ $f['label'] }} to</label>
                        <input id="ff_{{ $f['key'] }}_to" type="date" name="{{ $f['key'] }}_to" value="{{ request($f['key'].'_to') }}" class="input w-auto py-1.5">
                    </div>
                @elseif($ftype === 'text')
                    <label class="sr-only" for="ff_{{ $f['key'] }}">{{ $f['label'] }}</label>
                    <input id="ff_{{ $f['key'] }}" type="text" name="{{ $f['key'] }}" value="{{ request($f['key']) }}" placeholder="{{ $f['label'] }}…" class="input w-44">
                @else
                    @php
                        $opts = $f['options'] ?? [];
                        if ($opts instanceof \Closure) { $opts = $opts($ctx); }
                        if (!$opts && isset($f['field'])) { $opts = $res->field($f['field'])->options($ctx); }
                    @endphp
                    <label class="sr-only" for="ff_{{ $f['key'] }}">{{ $f['label'] }}</label>
                    <select id="ff_{{ $f['key'] }}" name="{{ $f['key'] }}" class="input w-auto min-w-[150px] max-w-[220px]" data-autosubmit @if(count($opts) > 15) data-searchable data-placeholder="{{ $f['label'] }}" @endif>
                        <option value="">All {{ \Illuminate\Support\Str::plural(strtolower($f['label'])) }}</option>
                        @foreach($opts as $k => $l)
                            <option value="{{ $k }}" @selected((string) request($f['key']) === (string) $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                @endif
            @endforeach
            <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
            @if($isFiltered)
                <a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>
            @endif
        </form>

        {{-- Bulk action bar --}}
        @if($canBulk)
            <form id="bulkForm" method="POST" action="{{ $res->url('bulk', $ctx) }}" data-confirm="Apply bulk action?" data-confirm-text="The selected action will be applied to every selected record." data-confirm-ok="Apply" data-confirm-tone="primary">
                @csrf
                <div id="bulkBar" class="hidden flex flex-wrap items-center gap-3 border-b border-brand-100 bg-brand-50/70 px-5 py-2.5 text-sm">
                    <span class="font-medium text-brand-800"><span data-bulk-count>0</span> selected</span>
                    <label for="bulkAction" class="sr-only">Bulk action</label>
                    <select id="bulkAction" name="action" class="input w-auto py-1.5" required>
                        <option value="">Choose action…</option>
                        @if($status)
                            <option value="activate">Mark active</option>
                            <option value="deactivate">Mark inactive</option>
                        @endif
                        @if($res->can('delete'))<option value="delete">Delete permanently</option>@endif
                    </select>
                    <button class="btn btn-sm btn-primary">Apply</button>
                </div>
            </form>
        @endif

        <div class="overflow-x-auto" data-bulk-table data-bulk-bar="#bulkBar">
            <table class="table-modern">
                <thead>
                    <tr>
                        @if($canBulk)
                            <th class="w-10"><input type="checkbox" data-bulk-all class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Select all on this page"></th>
                        @endif
                        <x-admin.sort-th key="id" label="ID" :sort="$sort" :dir="$dir" class="w-20"/>
                        @foreach($listFields as $f)
                            @if(isset($sortable[$f->name]))
                                <x-admin.sort-th :key="$f->name" :label="$f->get('list_label', $f->label)" :sort="$sort" :dir="$dir"/>
                            @else
                                <th>{{ $f->get('list_label', $f->label) }}</th>
                            @endif
                        @endforeach
                        @if($status)<x-admin.sort-th key="status" label="Status" :sort="$sort" :dir="$dir"/>@endif
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $row)
                        @php $id = $row->{$res->pk}; $active = $res->isActive($row); @endphp
                        <tr class="{{ (string) $highlight === (string) $id ? 'is-highlight' : '' }}">
                            @if($canBulk)
                                <td><input type="checkbox" name="ids[]" value="{{ $id }}" form="bulkForm" data-bulk-item class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Select #{{ $id }}"></td>
                            @endif
                            <td class="text-xs font-mono text-slate-400">#{{ $id }}</td>
                            @foreach($listFields as $f)
                                <td class="{{ $loop->first ? 'font-medium text-slate-900' : '' }} {{ $f->get('list_class', '') }}">
                                    @if($loop->first && $res->can('view'))
                                        <a href="{{ $res->url('show', $ctx, $id) }}" class="hover:text-brand-600">{!! $f->display($row, $ctx, true) !!}</a>
                                    @else
                                        {!! $f->display($row, $ctx, true) !!}
                                    @endif
                                </td>
                            @endforeach
                            @if($status)
                                <td>
                                    @if($res->can('toggle'))
                                        <form method="POST" action="{{ $res->url('toggle', $ctx, $id) }}" class="inline">@csrf
                                            <button type="submit" class="group" title="Click to mark {{ $active ? 'inactive' : 'active' }}">
                                                <x-admin.status-badge :active="$active" class="group-hover:ring-2"/>
                                            </button>
                                        </form>
                                    @else
                                        <x-admin.status-badge :active="$active"/>
                                    @endif
                                </td>
                            @endif
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-0.5">
                                    @if($rowActions = $res->get('row_actions'))
                                        @foreach($rowActions($row, $ctx) as $a)
                                            <a href="{{ $a['url'] }}" class="icon-btn" title="{{ $a['label'] }}" aria-label="{{ $a['label'] }}"><x-admin.icon :name="$a['icon'] ?? 'external'"/></a>
                                        @endforeach
                                    @endif
                                    @if($res->can('view'))
                                        <a href="{{ $res->url('show', $ctx, $id) }}" class="icon-btn" title="View" aria-label="View #{{ $id }}"><x-admin.icon name="eye"/></a>
                                    @endif
                                    @if($res->can('edit'))
                                        <a href="{{ $res->url('edit', $ctx, $id, ['_back' => request()->fullUrl()]) }}" class="icon-btn" title="Edit" aria-label="Edit #{{ $id }}"><x-admin.icon name="pencil"/></a>
                                    @endif
                                    @if($res->can('delete'))
                                        <form method="POST" action="{{ $res->url('destroy', $ctx, $id) }}" class="inline"
                                              data-confirm="Delete this {{ strtolower($res->singular) }}?" data-confirm-text="#{{ $id }} will be permanently removed. This cannot be undone.">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="_back" value="{{ request()->fullUrl() }}">
                                            <button type="submit" class="icon-btn icon-btn-danger" title="Delete" aria-label="Delete #{{ $id }}"><x-admin.icon name="trash"/></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $colCount }}" class="!p-0">
                            <x-admin.empty-state :title="'No '.strtolower($res->title).' yet'" :filtered="$isFiltered" :reset-url="$resetUrl">
                                @if($res->can('create') && !$isFiltered)
                                    <a href="{{ $res->url('create', $ctx) }}" class="btn btn-primary"><x-admin.icon name="plus"/>Add {{ $res->singular }}</a>
                                @endif
                            </x-admin.empty-state>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :paginator="$items" :label="strtolower($res->title)"/>
    </div>
@endsection
