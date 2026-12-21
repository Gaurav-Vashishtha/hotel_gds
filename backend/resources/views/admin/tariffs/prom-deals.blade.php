@extends('admin.layouts.app')
@php
    $isFiltered = collect(['q', 'status', 'valid'])->contains(fn ($k) => request()->filled($k));
    $resetUrl = route('admin.prom-deals.index');
    $fmtDate = fn ($d) => $d && $d !== '0000-00-00' ? \Carbon\Carbon::parse($d)->format('d M Y') : '—';
@endphp
@section('title', 'Promotional deals')
@section('page_title', 'Promotional deals')

@section('content')
    <x-admin.page-header title="Promotional deals" subtitle="Deals across all hotels. Deals are created and edited inside each hotel's workspace."
        :breadcrumbs="['Promotional deals' => null]">
        <a href="{{ route('admin.rankings.deals') }}" class="btn btn-secondary"><x-admin.icon name="bars"/>Deal ranking</a>
        @if($deals->total())
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'page' => null]) }}" class="btn btn-secondary" download><x-admin.icon name="download"/>Export CSV</a>
        @endif
    </x-admin.page-header>

    <div class="card mt-6">
        <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
            <input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}"><input type="hidden" name="per_page" value="{{ request('per_page') }}">
            <div class="relative flex-1 min-w-[220px]">
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                <label for="dq" class="sr-only">Search</label>
                <input id="dq" type="search" name="q" value="{{ request('q') }}" placeholder="Deal, hotel or ID…" class="input pl-9">
            </div>
            <label for="dvalid" class="sr-only">Validity</label>
            <select id="dvalid" name="valid" class="input w-auto" data-autosubmit>
                <option value="">Any validity</option>
                @foreach(['current' => 'Currently valid', 'upcoming' => 'Upcoming', 'expired' => 'Expired'] as $k => $l)<option value="{{ $k }}" @selected(request('valid') === $k)>{{ $l }}</option>@endforeach
            </select>
            <label for="dstatus" class="sr-only">Status</label>
            <select id="dstatus" name="status" class="input w-auto" data-autosubmit>
                <option value="">All statuses</option>
                <option value="1" @selected(request('status') === '1')>Active</option>
                <option value="0" @selected(request('status') === '0')>Inactive</option>
            </select>
            <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
            @if($isFiltered)<a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>@endif
        </form>

        <form id="bulkForm" method="POST" action="{{ route('admin.prom-deals.bulk') }}" data-confirm="Apply bulk action?" data-confirm-text="The selected deals will be updated." data-confirm-ok="Apply" data-confirm-tone="primary">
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
                    <x-admin.sort-th key="name" label="Deal" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="hotel" label="Hotel" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="from" label="Valid" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="price" label="Price (₹)" :sort="$sort" :dir="$dir"/>
                    <th>Total tax (₹)</th>
                    <x-admin.sort-th key="ranking" label="Rank" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="status" label="Status" :sort="$sort" :dir="$dir"/>
                    <th class="text-right">Actions</th>
                </tr></thead>
                <tbody>
                @forelse($deals as $d)
                    @php $active = (int) $d->fld_showstatus === 1; $expired = $d->fld_fromdate && $d->fld_fromdate !== '0000-00-00' && $d->fld_fromdate < now()->format('Y-m-d'); @endphp
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="{{ $d->fld_id }}" form="bulkForm" data-bulk-item class="rounded border-slate-300 text-brand-600" aria-label="Select deal #{{ $d->fld_id }}"></td>
                        <td class="text-xs font-mono text-slate-400">#{{ $d->fld_id }}</td>
                        <td class="max-w-[240px]"><div class="font-medium text-slate-900">{{ $d->fld_deal_name }}</div><div class="text-xs text-slate-500">{{ $d->room_name }}</div></td>
                        <td class="max-w-[220px]">
                            @if($d->fld_hotelname)<a href="{{ route('admin.hotels.show', $d->fld_hotelid) }}" class="hover:text-brand-600">{{ $d->fld_hotelname }}</a>@else<span class="text-slate-400">Hotel #{{ $d->fld_hotelid }}</span>@endif
                        </td>
                        <td class="whitespace-nowrap text-xs {{ $expired ? 'text-slate-400' : 'text-slate-600' }}">{{ $fmtDate($d->fld_todate) }} – {{ $fmtDate($d->fld_fromdate) }}@if($expired)<div><span class="badge badge-slate">expired</span></div>@endif</td>
                        <td class="whitespace-nowrap text-sm"><div class="font-medium">{{ number_format((float) $d->fld_price_deal, 2) }}</div><div class="text-xs text-slate-400 line-through">{{ (float) $d->fld_rackrate_price ? number_format((float) $d->fld_rackrate_price, 2) : '' }}</div></td>
                        <td class="text-sm">{{ number_format($totalTax($d), 2) }}</td>
                        <td class="text-sm">{{ $d->fld_ranking }}</td>
                        <td><x-admin.status-badge :active="$active"/></td>
                        <td class="text-right whitespace-nowrap">
                            @if($d->fld_hotelname)
                                <a href="{{ route('admin.hotel.res.edit', ['hotelId' => $d->fld_hotelid, 'resource' => 'hotel-deals', 'id' => $d->fld_id, '_back' => request()->fullUrl()]) }}" class="icon-btn" title="Edit deal" aria-label="Edit deal #{{ $d->fld_id }}"><x-admin.icon name="pencil"/></a>
                                <a href="{{ route('admin.hotel.res.index', ['hotelId' => $d->fld_hotelid, 'resource' => 'hotel-deals']) }}" class="icon-btn" title="Hotel's deals" aria-label="All deals of {{ $d->fld_hotelname }}"><x-admin.icon name="list"/></a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="!p-0"><x-admin.empty-state title="No deals yet" text="Deals added to hotels appear here." icon="tag" :filtered="$isFiltered" :reset-url="$resetUrl"/></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :paginator="$deals" label="deals"/>
    </div>
@endsection
