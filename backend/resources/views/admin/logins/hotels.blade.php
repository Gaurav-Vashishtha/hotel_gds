@extends('admin.layouts.app')
@php
    use App\Support\AdminAuth;
    $isSuper = AdminAuth::isSuperAdmin();
    $isFiltered = collect(['q', 'status', 'scope', 'parent', 'hotelid'])->contains(fn ($k) => request()->filled($k));
    $resetUrl = route('admin.hotel-logins.index');
    $ctrl = app(\App\Http\Controllers\Admin\LoginAccountController::class);
    $permCount = count(AdminAuth::PERMISSION_MAP);
@endphp
@section('title', 'Hotel logins')
@section('page_title', 'Hotel logins')

@section('content')
    <x-admin.page-header title="Hotel logins" subtitle="Extranet accounts for a single hotel or a whole parent chain, with the modules each one may use."
        :breadcrumbs="['Hotel logins' => null]">
        @if($logins->total())
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'page' => null]) }}" class="btn btn-secondary" download><x-admin.icon name="download"/>Export CSV</a>
        @endif
        <a href="{{ route('admin.hotel-logins.create') }}" class="btn btn-primary"><x-admin.icon name="plus"/>New login</a>
    </x-admin.page-header>

    <div class="card mt-6">
        <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
            <input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}"><input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @if(request('hotelid'))<input type="hidden" name="hotelid" value="{{ request('hotelid') }}">@endif
            <div class="relative flex-1 min-w-[220px]">
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                <label for="lq" class="sr-only">Search</label>
                <input id="lq" type="search" name="q" value="{{ request('q') }}" placeholder="Login ID, e-mail, name, hotel or chain…" class="input pl-9">
            </div>
            <label for="lscope" class="sr-only">Scope</label>
            <select id="lscope" name="scope" class="input w-auto" data-autosubmit>
                <option value="">Hotel & group logins</option>
                <option value="hotel" @selected(request('scope') === 'hotel')>Single hotel</option>
                <option value="group" @selected(request('scope') === 'group')>Parent chain (group)</option>
            </select>
            @if($isSuper)
                <label for="lparent" class="sr-only">Parent chain</label>
                <select id="lparent" name="parent" class="input w-auto max-w-[220px]" data-autosubmit data-searchable>
                    <option value="">Any chain</option>
                    @foreach($parents as $pid => $pn)<option value="{{ $pid }}" @selected((string) request('parent') === (string) $pid)>{{ $pn }}</option>@endforeach
                </select>
            @endif
            <label for="lstatus" class="sr-only">Status</label>
            <select id="lstatus" name="status" class="input w-auto" data-autosubmit>
                <option value="">Any status</option>
                <option value="1" @selected(request('status') === '1')>Active</option>
                <option value="0" @selected(request('status') === '0')>Inactive</option>
            </select>
            <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
            @if($isFiltered)<a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>@endif
        </form>

        <form id="bulkForm" method="POST" action="{{ route('admin.hotel-logins.bulk') }}" data-confirm="Apply bulk action?" data-confirm-text="The selected logins will be updated. Your own account is skipped." data-confirm-ok="Apply" data-confirm-tone="primary">
            @csrf
            <div id="bulkBar" class="hidden flex flex-wrap items-center gap-3 border-b border-brand-100 bg-brand-50/70 px-5 py-2.5 text-sm">
                <span class="font-medium text-brand-800"><span data-bulk-count>0</span> selected</span>
                <label for="bulkAction" class="sr-only">Bulk action</label>
                <select id="bulkAction" name="action" class="input w-auto py-1.5" required>
                    <option value="">Choose action…</option>
                    <option value="activate">Mark active</option>
                    <option value="deactivate">Mark inactive</option>
                </select>
                <button class="btn btn-sm btn-primary">Apply</button>
            </div>
        </form>

        <div class="overflow-x-auto" data-bulk-table data-bulk-bar="#bulkBar">
            <table class="table-modern">
                <thead><tr>
                    <th class="w-10"><input type="checkbox" data-bulk-all class="rounded border-slate-300 text-brand-600" aria-label="Select all on this page"></th>
                    <x-admin.sort-th key="id" label="ID" :sort="$sort" :dir="$dir" class="w-16"/>
                    <x-admin.sort-th key="login" label="Login" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="hotel" label="Manages" :sort="$sort" :dir="$dir"/>
                    <th>Modules</th>
                    <x-admin.sort-th key="status" label="Status" :sort="$sort" :dir="$dir"/>
                    <th class="text-right">Actions</th>
                </tr></thead>
                <tbody>
                @forelse($logins as $l)
                    @php
                        $own = AdminAuth::isHotelAdmin() && strcasecmp($l->fld_login_id, $ownLoginId) === 0;
                        $perms = array_filter($ctrl->permissionsOf($l));
                        $active = $l->fld_status === '1';
                    @endphp
                    <tr>
                        <td>@unless($own)<input type="checkbox" name="ids[]" value="{{ $l->fld_id }}" form="bulkForm" data-bulk-item class="rounded border-slate-300 text-brand-600" aria-label="Select login {{ $l->fld_login_id }}">@endunless</td>
                        <td class="text-xs font-mono text-slate-400">#{{ $l->fld_id }}</td>
                        <td>
                            <div class="font-medium text-slate-900">{{ $l->fld_login_id }} @if($own)<span class="badge badge-amber ml-1">you</span>@endif</div>
                            <div class="text-xs text-slate-500">{{ $l->fld_name && $l->fld_name !== $l->fld_login_id ? $l->fld_name.' · ' : '' }}{{ $l->fld_email }}</div>
                        </td>
                        <td class="max-w-[260px]">
                            @if((int) $l->fld_hotelid > 0)
                                <span class="badge badge-slate">Hotel</span>
                                <span class="text-sm">{{ $l->fld_hotelname ?: 'Hotel #'.$l->fld_hotelid.' (deleted)' }}</span>
                            @else
                                <span class="badge badge-amber">Group</span>
                                <span class="text-sm">{{ $l->parent_name ?: ((int) $l->fld_parent_id ? 'Chain #'.$l->fld_parent_id.' (deleted)' : 'Not assigned') }}</span>
                            @endif
                        </td>
                        <td class="text-xs text-slate-600">
                            <span title="{{ collect($perms)->keys()->map(fn ($k) => $ctrl::PERMISSION_LABELS[$k])->implode(', ') }}">{{ count($perms) }} / {{ $permCount }}</span>
                            @if($l->fld_cms === '1')<span class="badge badge-slate ml-1">CMS</span>@endif
                        </td>
                        <td>
                            @if($own)
                                <x-admin.status-badge :active="$active"/>
                            @else
                                <form method="POST" action="{{ route('admin.hotel-logins.toggle', $l->fld_id) }}" class="inline">@csrf
                                    <button type="submit" class="group" title="Click to mark {{ $active ? 'inactive' : 'active' }}"><x-admin.status-badge :active="$active" class="group-hover:ring-2"/></button>
                                </form>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-0.5">
                                <a href="{{ route('admin.hotel-logins.edit', $l->fld_id) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $l->fld_login_id }}"><x-admin.icon name="pencil"/></a>
                                @unless($own)
                                    <form method="POST" action="{{ route('admin.hotel-logins.delete', $l->fld_id) }}" class="inline"
                                          data-confirm="Delete login “{{ $l->fld_login_id }}”?" data-confirm-text="The account can no longer sign in. Hotel data is not affected.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="icon-btn icon-btn-danger" title="Delete" aria-label="Delete {{ $l->fld_login_id }}"><x-admin.icon name="trash"/></button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="!p-0">
                        <x-admin.empty-state title="No hotel logins" icon="key" :filtered="$isFiltered" :reset-url="$resetUrl">
                            @unless($isFiltered)<a href="{{ route('admin.hotel-logins.create') }}" class="btn btn-primary"><x-admin.icon name="plus"/>New login</a>@endunless
                        </x-admin.empty-state>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :paginator="$logins" label="logins"/>
    </div>
@endsection
