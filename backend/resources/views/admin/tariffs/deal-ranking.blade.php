@extends('admin.layouts.app')
@php
    $isFiltered = collect(['q', 'status', 'valid'])->contains(fn ($k) => request()->filled($k));
    $resetUrl = route('admin.rankings.deals');
@endphp
@section('title', 'Deal ranking')
@section('page_title', 'Deal ranking')

@section('content')
    <x-admin.page-header title="Deal ranking" subtitle="Higher ranks (0–100) are shown first on the website. Only rows you change are saved."
        :breadcrumbs="['Promotional deals' => route('admin.prom-deals.index'), 'Deal ranking' => null]"/>

    <div class="card mt-6">
        <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
            <input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}"><input type="hidden" name="per_page" value="{{ request('per_page') }}">
            <div class="relative flex-1 min-w-[220px]">
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                <label for="rq" class="sr-only">Search</label>
                <input id="rq" type="search" name="q" value="{{ request('q') }}" placeholder="Deal, hotel or ID…" class="input pl-9">
            </div>
            <label for="rvalid" class="sr-only">Validity</label>
            <select id="rvalid" name="valid" class="input w-auto" data-autosubmit>
                <option value="">Any validity</option>
                @foreach(['current' => 'Currently valid', 'upcoming' => 'Upcoming', 'expired' => 'Expired'] as $k => $l)<option value="{{ $k }}" @selected(request('valid') === $k)>{{ $l }}</option>@endforeach
            </select>
            <label for="rstatus" class="sr-only">Status</label>
            <select id="rstatus" name="status" class="input w-auto" data-autosubmit>
                <option value="">All statuses</option>
                <option value="1" @selected(request('status') === '1')>Active</option>
                <option value="0" @selected(request('status') === '0')>Inactive</option>
            </select>
            <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
            @if($isFiltered)<a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>@endif
        </form>

        <form method="POST" action="{{ route('admin.rankings.deals.save') }}">
            @csrf
            <div class="overflow-x-auto">
                <table class="table-modern">
                    <thead><tr>
                        <x-admin.sort-th key="id" label="ID" :sort="$sort" :dir="$dir" class="w-16"/>
                        <x-admin.sort-th key="name" label="Deal" :sort="$sort" :dir="$dir"/>
                        <x-admin.sort-th key="hotel" label="Hotel" :sort="$sort" :dir="$dir"/>
                        <th>Status</th>
                        <x-admin.sort-th key="ranking" label="Rank (0–100)" :sort="$sort" :dir="$dir" class="w-40"/>
                    </tr></thead>
                    <tbody>
                    @forelse($deals as $d)
                        <tr>
                            <td class="text-xs font-mono text-slate-400">#{{ $d->fld_id }}</td>
                            <td class="font-medium text-slate-900">{{ $d->fld_deal_name }}</td>
                            <td>{{ $d->fld_hotelname ?? 'Hotel #'.$d->fld_hotelid }}</td>
                            <td><x-admin.status-badge :active="(int) $d->fld_showstatus === 1"/></td>
                            <td>
                                <input type="number" min="0" max="100" name="rankings[{{ $d->fld_id }}]" value="{{ old('rankings.'.$d->fld_id, (int) $d->fld_ranking) }}" class="input w-24 py-1.5 @error('rankings.'.$d->fld_id) input-error @enderror" aria-label="Rank for {{ $d->fld_deal_name }}">
                                @error('rankings.'.$d->fld_id)<p class="error-text">{{ $message }}</p>@enderror
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="!p-0"><x-admin.empty-state title="No deals" icon="bars" :filtered="$isFiltered" :reset-url="$resetUrl"/></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($deals->count())
                <div class="flex justify-end border-t border-slate-100 px-5 py-3"><button class="btn btn-primary"><x-admin.icon name="check"/>Save rankings on this page</button></div>
            @endif
        </form>
        <x-admin.pagination :paginator="$deals" label="deals"/>
    </div>
@endsection
