@extends('admin.layouts.app')
@php
    $filterKeys = ['q', 'hotel_type', 'state', 'city', 'added_from', 'added_to'];
    $isFiltered = collect($filterKeys)->contains(fn ($k) => request()->filled($k));
    $resetUrl = route('admin.hotels.pending');
@endphp
@section('title', 'Pending hotel registrations')
@section('page_title', 'Pending hotel registrations')

@section('content')
    <x-admin.page-header title="Pending hotel registrations" subtitle="Hotels that signed up on the website and are waiting for approval. Approving activates the hotel; then send it a login."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), 'Pending approval' => null]"/>

    <div class="card mt-6">
        <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
            <input type="hidden" name="sort" value="{{ request('sort') }}">
            <input type="hidden" name="dir" value="{{ request('dir') }}">
            <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            <div class="relative flex-1 min-w-[220px]">
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                <label for="pq" class="sr-only">Search</label>
                <input id="pq" type="search" name="q" value="{{ request('q') }}" placeholder="Name, ID, address or email…" class="input pl-9">
            </div>
            <label for="pcity" class="sr-only">City</label>
            <input id="pcity" type="text" name="city" value="{{ request('city') }}" placeholder="City…" class="input w-36">
            <label for="ptype" class="sr-only">Hotel type</label>
            <select id="ptype" name="hotel_type" class="input w-auto max-w-[170px]" data-autosubmit>
                <option value="">All types</option>
                @foreach($filterOptions['types'] as $k => $l)<option value="{{ $k }}" @selected((string) request('hotel_type') === (string) $k)>{{ $l }}</option>@endforeach
            </select>
            <label for="pstate" class="sr-only">State</label>
            <select id="pstate" name="state" class="input w-auto max-w-[200px]" data-autosubmit data-searchable data-placeholder="State">
                <option value="">All states</option>
                @foreach($filterOptions['states'] as $k => $l)<option value="{{ $k }}" @selected((string) request('state') === (string) $k)>{{ $l }}</option>@endforeach
            </select>
            <div class="flex items-center gap-1.5" title="Registered">
                <label class="sr-only" for="padded_from">Registered from</label>
                <input id="padded_from" type="date" name="added_from" value="{{ request('added_from') }}" class="input w-auto py-1.5">
                <span class="text-xs text-slate-400">to</span>
                <label class="sr-only" for="padded_to">Registered to</label>
                <input id="padded_to" type="date" name="added_to" value="{{ request('added_to') }}" class="input w-auto py-1.5">
            </div>
            <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
            @if($isFiltered)<a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>@endif
        </form>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                <tr>
                    <x-admin.sort-th key="id" label="ID" :sort="$sort" :dir="$dir" class="w-20"/>
                    <x-admin.sort-th key="name" label="Hotel" :sort="$sort" :dir="$dir"/>
                    <th>Address</th>
                    <x-admin.sort-th key="state" label="State" :sort="$sort" :dir="$dir"/>
                    <th>Contact</th>
                    <x-admin.sort-th key="added" label="Registered" :sort="$sort" :dir="$dir"/>
                    <th class="text-right">Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse($hotels as $h)
                    @php $cLabel = collect(\App\Support\LegacyHelper::parseCommaIds($h->fld_city))->map(fn ($id) => $cityNames[$id] ?? null)->filter()->implode(', '); @endphp
                    <tr>
                        <td class="text-xs font-mono text-slate-400">#{{ $h->fld_id }}</td>
                        <td class="font-medium text-slate-900"><a href="{{ route('admin.hotels.show', $h->fld_id) }}" class="hover:text-brand-600">{{ $h->fld_hotelname }}</a>
                            <div class="text-xs text-slate-500">{{ \App\Support\LegacyHelper::starLabel($h->fld_starrating) }}</div></td>
                        <td class="max-w-[260px] text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($h->fld_address, 80) }}<div class="text-xs text-slate-500">{{ $cLabel }}</div></td>
                        <td class="text-sm">{{ $h->state_name ?: '—' }}<div class="text-xs text-slate-500">{{ $h->country_name }}</div></td>
                        <td class="text-xs text-slate-600"><div>{{ $h->fld_email }}</div><div>{{ $h->fld_phone }}</div></td>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ $h->fld_add_date && $h->fld_add_date !== '0000-00-00' ? \Carbon\Carbon::parse($h->fld_add_date)->format('d M Y') : '—' }}</td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <form method="POST" action="{{ route('admin.hotels.approve', $h->fld_id) }}" class="inline" data-confirm="Approve “{{ $h->fld_hotelname }}”?" data-confirm-text="The hotel becomes active and visible on the website." data-confirm-ok="Approve" data-confirm-tone="primary">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary"><x-admin.icon name="check"/>Approve</button>
                                </form>
                                <a href="{{ route('admin.hotels.edit', ['hotelId' => $h->fld_id, '_back' => request()->fullUrl()]) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $h->fld_hotelname }}"><x-admin.icon name="pencil"/></a>
                                <form method="POST" action="{{ route('admin.hotels.destroy', $h->fld_id) }}" class="inline" data-confirm="Delete “{{ $h->fld_hotelname }}”?" data-confirm-text="The registration will be permanently removed.">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-danger" title="Delete" aria-label="Delete {{ $h->fld_hotelname }}"><x-admin.icon name="trash"/></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="!p-0">
                        <x-admin.empty-state title="No pending registrations" text="New hotel sign-ups from the website will appear here." icon="check-circle" :filtered="$isFiltered" :reset-url="$resetUrl"/>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :paginator="$hotels" label="registrations"/>
    </div>
@endsection
