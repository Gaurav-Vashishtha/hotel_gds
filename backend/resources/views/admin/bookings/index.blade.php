@extends('admin.layouts.app')
@php
    use App\Support\AdminAuth;
    use App\Support\LegacyHelper;
    $isSuper = AdminAuth::isSuperAdmin();
    $routeName = ['all' => 'admin.bookings.index', 'direct' => 'admin.bookings.direct', 'cancelled' => 'admin.bookings.cancelled'][$mode];
    $resetUrl = route($routeName);
    $isFiltered = collect(['q', 'status', 'type', 'hotel', 'state', 'city', 'hotel_type', 'from_date', 'to_date', 'arrival_from', 'arrival_to'])->contains(fn ($k) => request()->filled($k));
    $fmt = fn ($d) => $d && !str_starts_with((string) $d, '0000') ? \Carbon\Carbon::parse($d)->format('d M Y') : '—';
@endphp
@section('title', $heading)
@section('page_title', $heading)

@section('content')
    <x-admin.page-header :title="$heading" :breadcrumbs="$mode === 'all' ? ['Bookings' => null] : ['Bookings' => route('admin.bookings.index'), $heading => null]"
        :subtitle="['all' => 'Every website and direct booking.', 'direct' => 'Bookings entered by the reservation team.', 'cancelled' => 'Bookings with status cancelled.'][$mode]">
        @if($bookings->total())
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'page' => null]) }}" class="btn btn-secondary" download><x-admin.icon name="download"/>Export CSV</a>
        @endif
        @if($isSuper)
            <a href="{{ route('admin.bookings.direct.create') }}" class="btn btn-primary"><x-admin.icon name="plus"/>New direct booking</a>
        @endif
    </x-admin.page-header>

    <div class="card mt-6">
        <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
            <input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}"><input type="hidden" name="per_page" value="{{ request('per_page') }}">
            <div class="relative flex-1 min-w-[220px]">
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                <label for="bq" class="sr-only">Search</label>
                <input id="bq" type="search" name="q" value="{{ request('q') }}" placeholder="Booking no., guest name, email or mobile…" class="input pl-9">
            </div>
            <label for="bhotel" class="sr-only">Hotel</label>
            <input id="bhotel" type="text" name="hotel" value="{{ request('hotel') }}" placeholder="Hotel name or ID…" class="input w-44">
            @if($mode !== 'cancelled')
                <label for="bstatus" class="sr-only">Status</label>
                <select id="bstatus" name="status" class="input w-auto" data-autosubmit>
                    <option value="">All statuses</option>
                    @foreach(LegacyHelper::BOOKING_STATUSES as $k => $s)<option value="{{ $k }}" @selected((string) request('status') === (string) $k)>{{ ucfirst(strtolower($s['label'])) }}</option>@endforeach
                </select>
            @endif
            @if($mode === 'all')
                <label for="btype" class="sr-only">Type</label>
                <select id="btype" name="type" class="input w-auto" data-autosubmit>
                    <option value="">Online & direct</option>
                    <option value="0" @selected(request('type') === '0')>Online</option>
                    <option value="1" @selected(request('type') === '1')>Direct</option>
                </select>
            @endif
            <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
            @if($isFiltered)<a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>@endif
            <details class="w-full" @if(collect(['state', 'city', 'hotel_type', 'from_date', 'to_date', 'arrival_from', 'arrival_to'])->contains(fn ($k) => request()->filled($k))) open @endif>
                <summary class="cursor-pointer select-none text-xs font-medium text-brand-700">More filters</summary>
                <div class="mt-3 flex flex-wrap items-end gap-3">
                    <div><label for="bstate" class="label">Hotel state</label>
                        <select id="bstate" name="state" class="input w-56" data-searchable data-placeholder="Any state">
                            <option value="">Any state</option>
                            @foreach($filterOptions['states'] as $k => $l)<option value="{{ $k }}" @selected((string) request('state') === (string) $k)>{{ $l }}</option>@endforeach
                        </select></div>
                    <div><label for="bcity" class="label">Hotel city</label><input id="bcity" type="text" name="city" value="{{ request('city') }}" class="input w-40" placeholder="City name"></div>
                    <div><label for="bhtype" class="label">Hotel type</label>
                        <select id="bhtype" name="hotel_type" class="input w-44">
                            <option value="">Any type</option>
                            @foreach($filterOptions['types'] as $k => $l)<option value="{{ $k }}" @selected((string) request('hotel_type') === (string) $k)>{{ $l }}</option>@endforeach
                        </select></div>
                    <div><span class="label">Booked between</span>
                        <div class="flex items-center gap-1.5"><label class="sr-only" for="bfrom">Booked from</label><input id="bfrom" type="date" name="from_date" value="{{ request('from_date') }}" class="input w-auto py-1.5"><span class="text-xs text-slate-400">to</span><label class="sr-only" for="bto">Booked to</label><input id="bto" type="date" name="to_date" value="{{ request('to_date') }}" class="input w-auto py-1.5"></div></div>
                    <div><span class="label">Check-in between</span>
                        <div class="flex items-center gap-1.5"><label class="sr-only" for="afrom">Check-in from</label><input id="afrom" type="date" name="arrival_from" value="{{ request('arrival_from') }}" class="input w-auto py-1.5"><span class="text-xs text-slate-400">to</span><label class="sr-only" for="ato">Check-in to</label><input id="ato" type="date" name="arrival_to" value="{{ request('arrival_to') }}" class="input w-auto py-1.5"></div></div>
                </div>
            </details>
        </form>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr>
                    <x-admin.sort-th key="id" label="Booking" :sort="$sort" :dir="$dir"/>
                    <th>Hotel</th>
                    <x-admin.sort-th key="guest" label="Guest" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="arrival" label="Stay" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="amount" label="Amount (₹)" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="status" label="Status" :sort="$sort" :dir="$dir"/>
                    <th class="text-right">Actions</th>
                </tr></thead>
                <tbody>
                @forelse($bookings as $bk)
                    @php
                        $badge = LegacyHelper::formatStatusBadge((int) $bk->fld_status);
                        $rooms = $roomSummary->get($bk->fld_id, collect());
                        $hotels = $rooms->pluck('fld_hotelname')->filter()->unique();
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('admin.bookings.show', $bk->fld_id) }}" class="font-medium text-slate-900 hover:text-brand-600">{{ $bk->fld_bookingno ?: '#'.$bk->fld_id }}</a>
                            <div class="text-xs text-slate-500">{{ $fmt($bk->fld_booking_date) }} · {{ (int) $bk->fld_type === 1 ? 'Direct' : 'Online' }}</div>
                        </td>
                        <td class="max-w-[220px] text-sm">{{ $hotels->first() ?: '—' }}@if($hotels->count() > 1)<span class="text-xs text-slate-400"> +{{ $hotels->count() - 1 }}</span>@endif
                            <div class="text-xs text-slate-500">{{ $rooms->sum('fld_no_rooms') ?: 0 }} room(s)</div></td>
                        <td class="max-w-[220px]"><div class="text-slate-800">{{ $bk->guest_name ?: '—' }}</div><div class="truncate text-xs text-slate-500">{{ $bk->guest_email }}{{ $bk->guest_mobile ? ' · '.$bk->guest_mobile : '' }}</div></td>
                        <td class="whitespace-nowrap text-xs text-slate-600">{{ $fmt($bk->fld_arrival_date) }} →<br>{{ $fmt($bk->fld_departure_date) }}</td>
                        <td class="whitespace-nowrap text-sm font-medium">{{ $bk->fld_bookingamount !== null ? number_format((float) $bk->fld_bookingamount, 2) : '—' }}</td>
                        <td><span class="badge {{ ['amber' => 'badge-amber', 'emerald' => 'badge-green', 'rose' => 'badge-red'][$badge['color']] ?? 'badge-slate' }}">{{ ucfirst(strtolower($badge['label'])) }}</span></td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-0.5">
                                <a href="{{ route('admin.bookings.show', $bk->fld_id) }}" class="icon-btn" title="Details" aria-label="Open booking {{ $bk->fld_bookingno }}"><x-admin.icon name="eye"/></a>
                                <a href="{{ route('admin.bookings.voucher', $bk->fld_id) }}" target="_blank" rel="noopener" class="icon-btn" title="Voucher" aria-label="Voucher for {{ $bk->fld_bookingno }}"><x-admin.icon name="printer"/></a>
                                @if($isSuper)
                                    <form method="POST" action="{{ route('admin.bookings.delete', $bk->fld_id) }}" class="inline" data-confirm="Delete booking {{ $bk->fld_bookingno }}?" data-confirm-text="The booking, guest details and booked rooms are permanently removed. Consider cancelling it instead.">
                                        @csrf @method('DELETE')
                                        <button class="icon-btn icon-btn-danger" title="Delete" aria-label="Delete booking {{ $bk->fld_bookingno }}"><x-admin.icon name="trash"/></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="!p-0"><x-admin.empty-state title="No bookings" icon="ticket" :filtered="$isFiltered" :reset-url="$resetUrl"/></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :paginator="$bookings" label="bookings"/>
    </div>
@endsection
