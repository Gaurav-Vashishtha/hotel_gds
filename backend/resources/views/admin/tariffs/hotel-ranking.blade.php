@extends('admin.layouts.app')
@php
    $isFiltered = collect(['q', 'state', 'city', 'ranked', 'status'])->contains(fn ($k) => request()->filled($k));
    $resetUrl = route('admin.rankings.hotels');
@endphp
@section('title', 'Hotel ranking')
@section('page_title', 'Hotel ranking')

@section('content')
    <x-admin.page-header title="Hotel ranking" subtitle="Ranking and display order decide the listing order on the website. Only rows you change are saved."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), 'Hotel ranking' => null]"/>

    <div class="card mt-6">
        <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
            <input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}"><input type="hidden" name="per_page" value="{{ request('per_page') }}">
            <div class="relative flex-1 min-w-[200px]">
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                <label for="hrq" class="sr-only">Search</label>
                <input id="hrq" type="search" name="q" value="{{ request('q') }}" placeholder="Hotel name or ID…" class="input pl-9">
            </div>
            <label for="hrstate" class="sr-only">State</label>
            <select id="hrstate" name="state" class="input w-auto max-w-[200px]" data-autosubmit data-searchable data-placeholder="State">
                <option value="">All states</option>
                @foreach($states as $k => $l)<option value="{{ $k }}" @selected((string) request('state') === (string) $k)>{{ $l }}</option>@endforeach
            </select>
            @if($cities)
                <label for="hrcity" class="sr-only">City</label>
                <select id="hrcity" name="city" class="input w-auto max-w-[200px]" data-autosubmit @if(count($cities) > 15) data-searchable data-placeholder="City" @endif>
                    <option value="">All cities</option>
                    @foreach($cities as $k => $l)<option value="{{ $k }}" @selected((string) request('city') === (string) $k)>{{ $l }}</option>@endforeach
                </select>
            @endif
            <label for="hrranked" class="sr-only">Ranked</label>
            <select id="hrranked" name="ranked" class="input w-auto" data-autosubmit>
                <option value="">All hotels</option>
                <option value="1" @selected(request('ranked') === '1')>Ranked only</option>
            </select>
            <label for="hrstatus" class="sr-only">Status</label>
            <select id="hrstatus" name="status" class="input w-auto" data-autosubmit>
                <option value="">All statuses</option>
                <option value="1" @selected(request('status') === '1')>Active</option>
                <option value="0" @selected(request('status') === '0')>Inactive</option>
            </select>
            <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
            @if($isFiltered)<a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>@endif
        </form>

        <form method="POST" action="{{ route('admin.rankings.hotels.save') }}">
            @csrf
            <div class="overflow-x-auto">
                <table class="table-modern">
                    <thead><tr>
                        <x-admin.sort-th key="id" label="ID" :sort="$sort" :dir="$dir" class="w-16"/>
                        <x-admin.sort-th key="name" label="Hotel" :sort="$sort" :dir="$dir"/>
                        <x-admin.sort-th key="state" label="State" :sort="$sort" :dir="$dir"/>
                        <th>Status</th>
                        <x-admin.sort-th key="ranking" label="Ranking" :sort="$sort" :dir="$dir" class="w-36"/>
                        <x-admin.sort-th key="order" label="Display order" :sort="$sort" :dir="$dir" class="w-36"/>
                    </tr></thead>
                    <tbody>
                    @forelse($hotels as $h)
                        <tr>
                            <td class="text-xs font-mono text-slate-400">#{{ $h->fld_id }}</td>
                            <td class="font-medium text-slate-900"><a href="{{ route('admin.hotels.show', $h->fld_id) }}" class="hover:text-brand-600">{{ $h->fld_hotelname }}</a></td>
                            <td class="text-sm">{{ $h->fld_state_name ?: '—' }}</td>
                            <td><x-admin.status-badge :active="(int) $h->fld_status === 1"/></td>
                            @foreach(['ranking' => 'fld_ranking', 'order' => 'fld_order'] as $k => $col)
                                <td>
                                    <input type="number" min="0" name="rankings[{{ $h->fld_id }}][{{ $k }}]" value="{{ old("rankings.{$h->fld_id}.$k", (int) $h->$col) }}" class="input w-24 py-1.5 @error("rankings.{$h->fld_id}.$k") input-error @enderror" aria-label="{{ ucfirst($k) }} for {{ $h->fld_hotelname }}">
                                    @error("rankings.{$h->fld_id}.$k")<p class="error-text">{{ $message }}</p>@enderror
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="6" class="!p-0"><x-admin.empty-state title="No hotels" icon="bars" :filtered="$isFiltered" :reset-url="$resetUrl"/></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($hotels->count())
                <div class="flex justify-end border-t border-slate-100 px-5 py-3"><button class="btn btn-primary"><x-admin.icon name="check"/>Save rankings on this page</button></div>
            @endif
        </form>
        <x-admin.pagination :paginator="$hotels" label="hotels"/>
    </div>
@endsection
