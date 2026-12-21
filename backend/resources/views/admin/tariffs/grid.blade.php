@extends('admin.layouts.app')
@php
    $label = $isB2b ? 'B2B / offline rates' : 'Online rates (B2C)';
    $gridRoute = $isB2b ? 'admin.hotel.tariffs-b2b' : 'admin.hotel.tariffs';
    $net = fn ($sell) => $sell === null || $sell === '' ? '' : round((float) $sell / (1 + $commission / 100), 2);
    $kinds = ['single' => 'Single', 'double' => 'Double', 'adult' => 'Extra adult', 'child' => 'Extra child'];
    $rules = ['abp' => ['ABP', 'Advance booking period (cut-off days). 0 = same-day booking allowed.'], 'ms' => ['MS', 'Minimum stay in nights.'], 'bs' => ['BS', 'Block stay: bookings must be a multiple of this many nights.']];
    $selected = $rateTypes->whereIn('fld_id', $selectedRateTypes);
@endphp
@section('title', $label.' – '.$currentHotel->fld_hotelname)
@section('page_title', $label)

@section('content')
    @include('admin.hotel_workspace._header')

    <x-admin.page-header :title="$label" :breadcrumbs="['Hotels' => route('admin.hotels.index'), $currentHotel->fld_hotelname => route('admin.hotels.show', $currentHotel->fld_id), $label => null]"
        :subtitle="'Enter NET rates; the selling price adds the hotel\'s '.($isB2b ? 'B2B' : 'portal').' commission of '.rtrim(rtrim(number_format($commission, 2), '0'), '.').'% and is what gets stored.'">
        <a href="{{ route($isB2b ? 'admin.hotel.tariffs' : 'admin.hotel.tariffs-b2b', $currentHotel->fld_id) }}" class="btn btn-secondary"><x-admin.icon name="chart"/>{{ $isB2b ? 'Online rates' : 'B2B rates' }}</a>
        <a href="{{ route('admin.hotel.rate-inclusions', $currentHotel->fld_id) }}" class="btn btn-secondary"><x-admin.icon name="list"/>Rate inclusions</a>
    </x-admin.page-header>

    @if($hotelRooms->isEmpty() || $rateTypes->isEmpty())
        <div class="card mt-6">
            <x-admin.empty-state :title="$hotelRooms->isEmpty() ? 'This hotel has no rooms yet' : 'No rate plans are enabled for this hotel'"
                :text="$hotelRooms->isEmpty() ? 'Add a room first; rates are entered per room.' : 'Switch on at least one rate plan under Rate inclusions; only enabled plans appear in the grid.'" icon="chart">
                @if($hotelRooms->isEmpty())
                    <a href="{{ route('admin.hotel.res.create', ['hotelId' => $currentHotel->fld_id, 'resource' => 'hotel-rooms']) }}" class="btn btn-primary"><x-admin.icon name="plus"/>Add room</a>
                @else
                    <a href="{{ route('admin.hotel.rate-inclusions', $currentHotel->fld_id) }}" class="btn btn-primary"><x-admin.icon name="list"/>Rate inclusions</a>
                @endif
            </x-admin.empty-state>
        </div>
    @else
        <form method="GET" action="{{ route($gridRoute, $currentHotel->fld_id) }}" class="card mt-6">
            <div class="card-body grid gap-4 md:grid-cols-4">
                <div>
                    <label for="gRoom" class="label">Room</label>
                    <select id="gRoom" name="room" class="input">
                        @foreach($hotelRooms as $hr)
                            <option value="{{ $hr->fld_id }}" @selected($roomId == $hr->fld_id)>{{ $hr->fld_roomtype ?: 'Room #'.$hr->fld_id }}{{ (int) $hr->fld_status === 1 ? '' : ' (inactive)' }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label for="gFrom" class="label">From</label><input id="gFrom" type="date" name="fromdate" value="{{ $from->format('Y-m-d') }}" class="input"></div>
                <div><label for="gTo" class="label">To</label><input id="gTo" type="date" name="todate" value="{{ $to->format('Y-m-d') }}" class="input"><p class="help">Up to 62 days.</p></div>
                <div class="flex items-end"><button class="btn btn-primary w-full justify-center"><x-admin.icon name="filter"/>Load grid</button></div>
                <fieldset class="md:col-span-4">
                    <legend class="label">Rate plans</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach($rateTypes as $rt)
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50">
                                <input type="checkbox" name="ratetypes[]" value="{{ $rt->fld_id }}" class="rounded border-slate-300 text-brand-600" @checked(in_array((int) $rt->fld_id, $selectedRateTypes, true))>
                                {{ $rt->fld_catrate }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </div>
        </form>

        @if($notice)<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-800">{{ $notice }}</div>@endif

        <div class="card mt-6">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-slate-900">Fill quickly</h2>
                <span class="text-xs text-slate-500">Fills the matching weekdays in every rate plan below; fields left blank here are not changed.</span>
            </div>
            <div class="card-body space-y-3">
                <div class="flex flex-wrap gap-3 text-sm">
                    @foreach([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun'] as $wd => $dl)
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" class="af-day rounded border-slate-300 text-brand-600" value="{{ $wd }}" checked> {{ $dl }}</label>
                    @endforeach
                </div>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-8">
                    @foreach($kinds as $k => $kl)<input type="number" step="0.01" min="0" id="af_{{ $k }}" placeholder="{{ $kl }} net" aria-label="{{ $kl }} net rate" class="input py-1.5 text-sm">@endforeach
                    @foreach($rules as $k => [$rl, $tip])<input type="number" min="0" id="af_{{ $k }}" placeholder="{{ $rl }}" title="{{ $tip }}" aria-label="{{ $tip }}" class="input py-1.5 text-sm">@endforeach
                </div>
                <div class="flex gap-2">
                    <button type="button" id="afApply" class="btn btn-sm btn-primary"><x-admin.icon name="sparkles"/>Fill grid</button>
                    <button type="button" id="afClear" class="btn btn-sm btn-ghost">Clear selected weekdays</button>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.hotel.tariffs.save', $currentHotel->fld_id) }}" class="mt-6 space-y-6" id="rateGrid">
            @csrf
            <input type="hidden" name="is_b2b" value="{{ $isB2b ? 1 : 0 }}">
            <input type="hidden" name="room" value="{{ $roomId }}">

            @foreach($selected as $rt)
                <div class="card">
                    <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">{{ $rt->fld_catrate }}</h2><span class="text-xs text-slate-500">NET → sell (+{{ $commission }}%)</span></div>
                    <div class="overflow-x-auto">
                        <table class="table-modern text-sm">
                            <thead>
                            <tr>
                                <th class="w-28">Date</th>
                                @foreach($kinds as $kl)<th>{{ $kl }}</th>@endforeach
                                @foreach($rules as [$rl, $tip])<th class="w-20" title="{{ $tip }}">{{ $rl }}</th>@endforeach
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($dates as $date)
                                @php
                                    $row = $existing[$date.'_'.$rt->fld_id] ?? null;
                                    $c = \Carbon\Carbon::parse($date);
                                    $base = "rates[$date][{$rt->fld_id}]";
                                    $old = fn ($k, $default) => old("rates.$date.{$rt->fld_id}.$k", $default);
                                @endphp
                                <tr class="rate-row {{ $c->isWeekend() ? 'bg-slate-50/60' : '' }}" data-weekday="{{ $c->dayOfWeek }}">
                                    <td class="whitespace-nowrap"><div class="font-medium text-slate-800">{{ $c->format('d M') }}</div><div class="text-xs text-slate-400">{{ $c->format('D') }}</div></td>
                                    @foreach(['single' => 'fld_price_sing', 'double' => 'fld_price_doub', 'adult' => 'fld_extra_adult_price', 'child' => 'fld_extra_child_price'] as $k => $col)
                                        <td>
                                            <input type="number" step="0.01" min="0" name="{{ $base }}[{{ $k }}]" value="{{ $old($k, $row ? $net($row->$col) : '') }}" data-kind="{{ $k }}"
                                                   class="net-input input w-24 py-1 text-sm" aria-label="{{ $kinds[$k] }} net {{ $date }}">
                                            <div class="sell-out mt-0.5 text-[11px] text-slate-400" aria-live="polite"></div>
                                        </td>
                                    @endforeach
                                    @foreach(['abp' => 'fld_abp', 'ms' => 'fld_ms', 'bs' => 'fld_bs'] as $k => $col)
                                        <td><input type="number" min="0" name="{{ $base }}[{{ $k }}]" value="{{ $old($k, $row->$col ?? 0) }}" data-kind="{{ $k }}" class="input w-16 py-1 text-sm" aria-label="{{ $rules[$k][1] }} {{ $date }}"></td>
                                    @endforeach
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <div class="sticky bottom-0 z-10 flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white/90 px-4 py-3 backdrop-blur">
                <span class="text-xs text-slate-500">Days with all four prices blank are skipped. Sell prices are rounded to 2 decimals.</span>
                <button type="submit" class="btn btn-primary"><x-admin.icon name="check"/>Save rates</button>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    const comm = {{ (float) $commission }};
    const fmt = v => (Math.round(v * 100) / 100).toLocaleString(undefined, { maximumFractionDigits: 2 });
    const update = inp => {
        const out = inp.parentElement.querySelector('.sell-out');
        const v = parseFloat(inp.value);
        if (out) out.textContent = isNaN(v) ? '' : 'Sell ' + fmt(v * (1 + comm / 100));
    };
    document.querySelectorAll('.net-input').forEach(i => { update(i); i.addEventListener('input', () => update(i)); });

    const days = () => [...document.querySelectorAll('.af-day:checked')].map(e => e.value);
    document.getElementById('afApply')?.addEventListener('click', () => {
        const vals = {};
        ['single', 'double', 'adult', 'child', 'abp', 'ms', 'bs'].forEach(k => { const v = document.getElementById('af_' + k).value; if (v !== '') vals[k] = v; });
        if (!Object.keys(vals).length) { Admin.toast('Enter at least one value to fill.', 'info'); return; }
        let n = 0;
        document.querySelectorAll('.rate-row').forEach(row => {
            if (!days().includes(row.dataset.weekday)) return;
            Object.entries(vals).forEach(([k, v]) => { const i = row.querySelector('[data-kind="' + k + '"]'); if (i) { i.value = v; if (i.classList.contains('net-input')) update(i); } });
            n++;
        });
        Admin.toast(n + ' day(s) filled. Remember to save.', 'success');
    });
    document.getElementById('afClear')?.addEventListener('click', () => {
        document.querySelectorAll('.rate-row').forEach(row => {
            if (!days().includes(row.dataset.weekday)) return;
            row.querySelectorAll('.net-input').forEach(i => { i.value = ''; update(i); });
        });
    });
})();
</script>
@endpush
