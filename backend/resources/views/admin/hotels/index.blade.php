@extends('admin.layouts.app')
@php
    use App\Support\AdminAuth;
    use App\Support\LegacyHelper;
    $isSuper = AdminAuth::isSuperAdmin();
    $filterKeys = ['q', 'hotel_type', 'star', 'state', 'parent', 'city', 'status', 'added_from', 'added_to'];
    $isFiltered = collect($filterKeys)->contains(fn ($k) => request()->filled($k));
    $resetUrl = route('admin.hotels.index');
@endphp
@section('title', 'Hotels')
@section('page_title', 'Hotels')

@section('content')
    <x-admin.page-header title="Hotels" subtitle="Every property on the portal. Open a hotel to manage its rooms, rates, content and photos."
        :breadcrumbs="['Hotels' => null]">
        @if($isSuper)
            <a href="{{ route('admin.hotels.pending') }}" class="btn btn-secondary"><x-admin.icon name="calendar"/>Pending approval</a>
        @endif
        @if($hotels->total())
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'page' => null]) }}" class="btn btn-secondary" download><x-admin.icon name="download"/>Export CSV</a>
        @endif
        @if($isSuper)
            <a href="{{ route('admin.hotels.create') }}" class="btn btn-primary"><x-admin.icon name="plus"/>Add hotel</a>
        @endif
    </x-admin.page-header>

    <div class="card mt-6">
        <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
            <input type="hidden" name="sort" value="{{ request('sort') }}">
            <input type="hidden" name="dir" value="{{ request('dir') }}">
            <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            <div class="relative flex-1 min-w-[220px]">
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                <label for="hq" class="sr-only">Search</label>
                <input id="hq" type="search" name="q" value="{{ request('q') }}" placeholder="Name, ID, code, SEO URL, address or email…" class="input pl-9">
            </div>
            <label for="fcity" class="sr-only">City</label>
            <input id="fcity" type="text" name="city" value="{{ request('city') }}" placeholder="City…" class="input w-36">
            <label for="ftype" class="sr-only">Hotel type</label>
            <select id="ftype" name="hotel_type" class="input w-auto max-w-[170px]" data-autosubmit>
                <option value="">All types</option>
                @foreach($filterOptions['types'] as $k => $l)<option value="{{ $k }}" @selected((string) request('hotel_type') === (string) $k)>{{ $l }}</option>@endforeach
            </select>
            <label for="fstar" class="sr-only">Star rating</label>
            <select id="fstar" name="star" class="input w-auto" data-autosubmit>
                <option value="">All ratings</option>
                <option value="0" @selected(request('star') === '0')>Not rated</option>
                @foreach($filterOptions['stars'] as $k => $l)<option value="{{ $k }}" @selected((string) request('star') === (string) $k)>{{ $l }}</option>@endforeach
            </select>
            <label for="fstate" class="sr-only">State</label>
            <select id="fstate" name="state" class="input w-auto max-w-[200px]" data-autosubmit data-searchable data-placeholder="State">
                <option value="">All states</option>
                @foreach($filterOptions['states'] as $k => $l)<option value="{{ $k }}" @selected((string) request('state') === (string) $k)>{{ $l }}</option>@endforeach
            </select>
            @if($filterOptions['parents'])
                <label for="fparent" class="sr-only">Parent group</label>
                <select id="fparent" name="parent" class="input w-auto max-w-[200px]" data-autosubmit data-searchable data-placeholder="Parent group">
                    <option value="">All groups</option>
                    @foreach($filterOptions['parents'] as $k => $l)<option value="{{ $k }}" @selected((string) request('parent') === (string) $k)>{{ $l }}</option>@endforeach
                </select>
            @endif
            <label for="fstatus" class="sr-only">Status</label>
            <select id="fstatus" name="status" class="input w-auto" data-autosubmit>
                <option value="">All statuses</option>
                <option value="1" @selected(request('status') === '1')>Active</option>
                <option value="0" @selected(request('status') === '0')>Inactive</option>
            </select>
            <div class="flex items-center gap-1.5" title="Date added">
                <label class="sr-only" for="fadded_from">Added from</label>
                <input id="fadded_from" type="date" name="added_from" value="{{ request('added_from') }}" class="input w-auto py-1.5">
                <span class="text-xs text-slate-400">to</span>
                <label class="sr-only" for="fadded_to">Added to</label>
                <input id="fadded_to" type="date" name="added_to" value="{{ request('added_to') }}" class="input w-auto py-1.5">
            </div>
            <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
            @if($isFiltered)<a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>@endif
        </form>

        @if($isSuper)
            <form id="bulkForm" method="POST" action="{{ route('admin.hotels.bulk') }}" data-confirm="Apply bulk action?" data-confirm-text="The selected hotels will be updated." data-confirm-ok="Apply" data-confirm-tone="primary">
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
        @endif

        <div class="overflow-x-auto" data-bulk-table data-bulk-bar="#bulkBar">
            <table class="table-modern">
                <thead>
                <tr>
                    @if($isSuper)<th class="w-10"><input type="checkbox" data-bulk-all class="rounded border-slate-300 text-brand-600" aria-label="Select all on this page"></th>@endif
                    <x-admin.sort-th key="id" label="ID" :sort="$sort" :dir="$dir" class="w-20"/>
                    <x-admin.sort-th key="name" label="Hotel" :sort="$sort" :dir="$dir"/>
                    <th>Location</th>
                    <x-admin.sort-th key="state" label="State / Country" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="star" label="Rating" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="added" label="Added" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="status" label="Status" :sort="$sort" :dir="$dir"/>
                    <th class="text-right">Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse($hotels as $h)
                    @php
                        $cLabel = collect(LegacyHelper::parseCommaIds($h->fld_city))->map(fn ($id) => $cityNames[$id] ?? null)->filter()->implode(', ');
                        $lLabel = collect(LegacyHelper::parseCommaIds($h->fld_location ?? ''))->map(fn ($id) => $locationNames[$id] ?? null)->filter()->take(3)->implode(', ');
                        $active = (int) $h->fld_status === 1;
                    @endphp
                    <tr>
                        @if($isSuper)<td><input type="checkbox" name="ids[]" value="{{ $h->fld_id }}" form="bulkForm" data-bulk-item class="rounded border-slate-300 text-brand-600" aria-label="Select hotel #{{ $h->fld_id }}"></td>@endif
                        <td class="text-xs font-mono text-slate-400">#{{ $h->fld_id }}</td>
                        <td class="max-w-[300px]">
                            <a href="{{ route('admin.hotels.show', $h->fld_id) }}" class="font-medium text-slate-900 hover:text-brand-600">{{ $h->fld_hotelname }}</a>
                            <div class="text-xs text-slate-500 truncate">
                                @if($h->parent_name)<span class="badge badge-slate mr-1">{{ $h->parent_name }}</span>@endif
                                @if($h->fld_seourl)<span class="font-mono">{{ $h->fld_seourl }}</span>@endif
                            </div>
                        </td>
                        <td class="max-w-[260px]">
                            <div class="text-slate-800">{{ $cLabel ?: '—' }}</div>
                            <div class="text-xs text-slate-500 truncate" title="{{ $h->fld_address }}">{{ $lLabel ?: \Illuminate\Support\Str::limit($h->fld_address, 60) }}</div>
                        </td>
                        <td class="text-sm">{{ $h->state_name ?: '—' }}<div class="text-xs text-slate-500">{{ $h->country_name }}</div></td>
                        <td class="whitespace-nowrap text-sm">{{ LegacyHelper::starLabel($h->fld_starrating) }}</td>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ $h->fld_add_date && $h->fld_add_date !== '0000-00-00' ? \Carbon\Carbon::parse($h->fld_add_date)->format('d M Y') : '—' }}</td>
                        <td>
                            @if($isSuper)
                                <form method="POST" action="{{ route('admin.hotels.toggle-status', $h->fld_id) }}" class="inline">@csrf
                                    <button type="submit" class="group" title="Click to mark {{ $active ? 'inactive' : 'active' }}"><x-admin.status-badge :active="$active" class="group-hover:ring-2"/></button>
                                </form>
                            @else
                                <x-admin.status-badge :active="$active"/>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-0.5">
                                <a href="{{ route('admin.hotels.show', $h->fld_id) }}" class="icon-btn" title="Overview" aria-label="Open {{ $h->fld_hotelname }}"><x-admin.icon name="eye"/></a>
                                <a href="{{ route('admin.hotels.edit', ['hotelId' => $h->fld_id, '_back' => request()->fullUrl()]) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $h->fld_hotelname }}"><x-admin.icon name="pencil"/></a>
                                @if($isSuper)
                                    <form method="POST" action="{{ route('admin.hotels.destroy', $h->fld_id) }}" class="inline"
                                          data-confirm="Delete “{{ $h->fld_hotelname }}”?" data-confirm-text="Hotels that have rooms, deals, photos, logins or bookings cannot be deleted; deactivate them instead.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="icon-btn icon-btn-danger" title="Delete" aria-label="Delete {{ $h->fld_hotelname }}"><x-admin.icon name="trash"/></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="!p-0">
                        <x-admin.empty-state title="No hotels yet" icon="building" :filtered="$isFiltered" :reset-url="$resetUrl">
                            @if($isSuper && !$isFiltered)<a href="{{ route('admin.hotels.create') }}" class="btn btn-primary"><x-admin.icon name="plus"/>Add hotel</a>@endif
                        </x-admin.empty-state>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :paginator="$hotels" label="hotels"/>
    </div>
@endsection
