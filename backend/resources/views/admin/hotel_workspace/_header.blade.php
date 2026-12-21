@php
    /** @var object $currentHotel */
    $hotelActive = (int) $currentHotel->fld_status === 1;
    $cityName = \Illuminate\Support\Facades\DB::table('tbl_city')->where('fld_id', (int) $currentHotel->fld_city)->value('fld_city');
@endphp
<div class="card mb-6">
    <div class="card-body flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="flex items-center gap-4 min-w-0">
            <div class="hidden sm:flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                <x-admin.icon name="building" class="w-6 h-6"/>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-medium uppercase tracking-wide text-brand-600">Hotel workspace · #{{ $currentHotel->fld_id }}</span>
                    <x-admin.status-badge :active="$hotelActive"/>
                </div>
                <h2 class="truncate text-lg font-semibold text-slate-900">{{ $currentHotel->fld_hotelname }}</h2>
                <p class="truncate text-xs text-slate-500">
                    {{ trim($cityName ?? '') ?: 'City not set' }}
                    · {{ \App\Support\LegacyHelper::starLabel($currentHotel->fld_starrating) }}
                    @if($currentHotel->fld_seourl) · <span class="font-mono">{{ $currentHotel->fld_seourl }}</span>@endif
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if(Route::has('admin.hotels.show') && !request()->routeIs('admin.hotels.show'))
                <a href="{{ route('admin.hotels.show', $currentHotel->fld_id) }}" class="btn btn-sm btn-secondary"><x-admin.icon name="eye"/>Overview</a>
            @endif
            <a href="{{ route('admin.hotels.edit', $currentHotel->fld_id) }}" class="btn btn-sm btn-secondary"><x-admin.icon name="pencil"/>Edit profile</a>
            <a href="{{ route('admin.hotels.index') }}" class="btn btn-sm btn-ghost"><x-admin.icon name="arrow-left"/>All hotels</a>
        </div>
    </div>
</div>
