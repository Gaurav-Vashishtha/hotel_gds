@extends('admin.layouts.app')
@php
    use App\Support\AdminAuth;
    use App\Support\LegacyHelper;
    $badgeTone = ['emerald' => 'green', 'rose' => 'red', 'amber' => 'amber'];
    $date = fn ($d) => $d && !str_starts_with((string) $d, '0000') ? \Carbon\Carbon::parse($d)->format('d M Y') : '—';
@endphp
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
    <x-admin.page-header :title="'Welcome back'.(session('admin_name') ? ', '.session('admin_name') : '')"
        :subtitle="$isSuper ? 'Portal overview: hotels, bookings and accounts.' : 'Overview of the hotels assigned to your login.'"/>

    @if($isSuper)
        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['Hotels', number_format($stats['total_hotels']), number_format($stats['active_hotels']).' active', 'building', route('admin.hotels.index')],
                ['New registrations', number_format($stats['pending_registrations']), 'awaiting approval', 'inbox', route('admin.hotels.pending')],
                ['Bookings', number_format($stats['total_bookings']), number_format($stats['bookings_30d']).' in the last 30 days', 'ticket', route('admin.bookings.index')],
                ['Travel agents', number_format($stats['travel_agents']), number_format($stats['active_agents']).' active', 'briefcase', route('admin.agent-logins.index')],
            ] as [$label, $value, $sub, $icon, $url])
                <a href="{{ $url }}" class="card card-body flex items-center gap-4 transition hover:border-brand-300 hover:shadow-md">
                    <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-admin.icon :name="$icon" class="h-5 w-5"/></span>
                    <span>
                        <span class="block text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</span>
                        <span class="block text-2xl font-bold text-slate-900 tabular-nums">{{ $value }}</span>
                        <span class="block text-xs text-slate-500">{{ $sub }}</span>
                    </span>
                </a>
            @endforeach
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-slate-900">Recent bookings</h2>
                    <a href="{{ route('admin.bookings.index') }}" class="text-xs font-medium text-brand-700 hover:underline">All bookings →</a>
                </div>
                <div class="flex flex-wrap gap-2 border-b border-slate-100 px-5 py-3 text-xs">
                    <a href="{{ route('admin.bookings.index', ['status' => 0]) }}" class="badge badge-amber">{{ number_format($stats['pending_bookings']) }} pending</a>
                    <a href="{{ route('admin.bookings.index', ['status' => 1]) }}" class="badge badge-green">{{ number_format($stats['confirmed_bookings']) }} confirmed</a>
                    <a href="{{ route('admin.bookings.index', ['status' => 2]) }}" class="badge badge-red">{{ number_format($stats['cancelled_bookings']) }} cancelled</a>
                </div>
                @include('admin.partials.dashboard-bookings')
            </div>

            <div class="space-y-6">
                <div class="card">
                    <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Awaiting approval</h2><a href="{{ route('admin.hotels.pending') }}" class="text-xs font-medium text-brand-700 hover:underline">Review →</a></div>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse($pendingHotels as $h)
                            <li class="flex items-center justify-between gap-3 px-5 py-2.5">
                                <a href="{{ route('admin.hotels.show', $h->fld_id) }}" class="truncate font-medium text-slate-800 hover:text-brand-600">{{ $h->fld_hotelname }}</a>
                                <span class="whitespace-nowrap text-xs text-slate-500">{{ $date($h->fld_add_date) }}</span>
                            </li>
                        @empty
                            <li class="px-5 py-6 text-center text-slate-500">No registrations waiting.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="card">
                    <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Quick links</h2></div>
                    <div class="card-body grid grid-cols-2 gap-2 text-sm">
                        <a href="{{ route('admin.hotels.create') }}" class="btn btn-secondary justify-start"><x-admin.icon name="plus"/>Add hotel</a>
                        <a href="{{ route('admin.bookings.direct.create') }}" class="btn btn-secondary justify-start"><x-admin.icon name="ticket"/>Direct booking</a>
                        <a href="{{ route('admin.hotel-logins.create') }}" class="btn btn-secondary justify-start"><x-admin.icon name="key"/>Hotel login</a>
                        <a href="{{ route('admin.stop-selling.index') }}" class="btn btn-secondary justify-start"><x-admin.icon name="power"/>Stop selling</a>
                        <a href="{{ route('admin.res.index', ['resource' => 'cities']) }}" class="btn btn-secondary justify-start"><x-admin.icon name="map"/>Cities ({{ number_format($stats['total_cities']) }})</a>
                        <a href="{{ route('admin.prom-deals.index') }}" class="btn btn-secondary justify-start"><x-admin.icon name="tag"/>Deals ({{ number_format($stats['active_deals']) }})</a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Session</h2></div>
                    <dl class="card-body space-y-2 text-sm">
                        @foreach(['E-mail' => session('admin_email') ?: '—', 'Last sign-in' => session('admin_last_login') ?: '—', 'Last IP' => session('admin_last_ip') ?: '—', 'Current IP' => session('admin_current_ip') ?: '—'] as $k => $val)
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $k }}</dt><dd class="truncate font-medium text-slate-800">{{ $val }}</dd></div>
                        @endforeach
                        <div class="flex justify-between gap-3 border-t border-slate-100 pt-2"><dt class="text-slate-500">USD rate</dt>
                            <dd><a href="{{ route('admin.res.index', ['resource' => 'currencies']) }}" class="font-medium text-brand-700 hover:underline">1 USD = ₹{{ number_format((float) session('admin_usd_inr', 0), 2) }}</a></dd></div>
                    </dl>
                </div>
            </div>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['Hotels', $stats['my_hotels'], $stats['active_hotels'].' active', 'building'],
                ['Bookings', number_format($stats['bookings']), $stats['pending'].' pending', 'ticket'],
                ['Active deals', $stats['active_deals'], 'shown on the website', 'tag'],
                ['Stop-sell entries', $stats['stop_sell'], 'current and upcoming', 'power'],
            ] as [$label, $value, $sub, $icon])
                <div class="card card-body flex items-center gap-4">
                    <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-admin.icon :name="$icon" class="h-5 w-5"/></span>
                    <span>
                        <span class="block text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</span>
                        <span class="block text-2xl font-bold text-slate-900 tabular-nums">{{ $value }}</span>
                        <span class="block text-xs text-slate-500">{{ $sub }}</span>
                    </span>
                </div>
            @endforeach
        </div>

        <div class="mt-6 grid gap-6 {{ $canBook ? 'lg:grid-cols-2' : '' }}">
            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Your hotels</h2><a href="{{ route('admin.hotels.index') }}" class="text-xs font-medium text-brand-700 hover:underline">Full list →</a></div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse($hotels as $h)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-slate-900">{{ $h->fld_hotelname }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $h->fld_address }}</span>
                            </span>
                            <span class="flex items-center gap-2">
                                <x-admin.status-badge :active="(int) $h->fld_status === 1"/>
                                <a href="{{ AdminAuth::firstAllowedHotelRoute($h->fld_id) }}" class="btn btn-sm btn-secondary">Manage</a>
                            </span>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-slate-500">No hotels are assigned to this login.</li>
                    @endforelse
                </ul>
                <x-admin.pagination :paginator="$hotels" label="hotels"/>
            </div>
            @if($canBook)
                <div class="card">
                    <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Recent bookings</h2><a href="{{ route('admin.bookings.index') }}" class="text-xs font-medium text-brand-700 hover:underline">All bookings →</a></div>
                    @include('admin.partials.dashboard-bookings')
                </div>
            @endif
        </div>
    @endif
@endsection
