@extends('admin.layouts.app')
@section('title', 'Rate inclusions – '.$currentHotel->fld_hotelname)
@section('page_title', 'Rate inclusions')

@section('content')
    @include('admin.hotel_workspace._header')

    <x-admin.page-header title="Rate inclusions" subtitle="Switch on the rate plans this hotel sells and choose what each plan includes. Only enabled plans appear in the tariff grids."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), $currentHotel->fld_hotelname => route('admin.hotels.show', $currentHotel->fld_id), 'Rate inclusions' => null]">
        <a href="{{ route('admin.hotel.tariffs', $currentHotel->fld_id) }}" class="btn btn-secondary"><x-admin.icon name="chart"/>Online rates</a>
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.hotel.rate-inclusions.save', $currentHotel->fld_id) }}" class="mt-6 space-y-4">
        @csrf
        @foreach($rateTypes as $rt)
            @php
                $row = $existing->get($rt->fld_id);
                $on = (string) old("inclusions.{$rt->fld_id}.status", (int) ($row->fld_status ?? 0)) === '1';
                $sel = array_map('intval', (array) old("inclusions.{$rt->fld_id}.amenities", $row ? \App\Support\LegacyHelper::parseCommaIds((string) $row->fld_amenities) : []));
            @endphp
            <details class="card group" data-plan @if($on) open @endif>
                <summary class="card-header cursor-pointer list-none">
                    <div class="flex items-center gap-3">
                        <x-admin.icon name="chevron-right" class="w-4 h-4 text-slate-400 transition group-open:rotate-90"/>
                        <span class="text-sm font-semibold text-slate-900">{{ $rt->fld_catrate }}</span>
                        @if((int) $rt->fld_status !== 1)<span class="badge badge-slate" title="This plan is inactive in the master list">master inactive</span>@endif
                        <span class="text-xs text-slate-500" data-count>{{ count($sel) }} included</span>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm" onclick="event.stopPropagation()">
                        <input type="hidden" name="inclusions[{{ $rt->fld_id }}][status]" value="0">
                        <input type="checkbox" name="inclusions[{{ $rt->fld_id }}][status]" value="1" class="peer sr-only" @checked($on)>
                        <span class="relative h-5 w-9 rounded-full bg-slate-300 transition peer-checked:bg-brand-600 after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-4"></span>
                        <span class="text-slate-700">Enabled</span>
                    </label>
                </summary>
                <div class="card-body space-y-3">
                    <input type="hidden" name="inclusions[{{ $rt->fld_id }}][amenities][]" value="">
                    <div class="flex gap-2 text-xs">
                        <button type="button" class="btn btn-sm btn-ghost" data-all>Select all</button>
                        <button type="button" class="btn btn-sm btn-ghost" data-none>Clear</button>
                    </div>
                    <div class="grid gap-x-4 gap-y-1.5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($amenities as $a)
                            <label class="flex items-start gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="inclusions[{{ $rt->fld_id }}][amenities][]" value="{{ $a->fld_id }}" class="mt-0.5 rounded border-slate-300 text-brand-600" @checked(in_array((int) $a->fld_id, $sel, true))>
                                <span>{{ $a->fld_name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </details>
        @endforeach

        <div class="sticky bottom-0 z-10 flex justify-end rounded-2xl border border-slate-200 bg-white/90 px-4 py-3 backdrop-blur">
            <button class="btn btn-primary"><x-admin.icon name="check"/>Save rate inclusions</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-plan]').forEach(plan => {
    const boxes = () => [...plan.querySelectorAll('input[type=checkbox][name$="[amenities][]"]')];
    const count = () => plan.querySelector('[data-count]').textContent = boxes().filter(b => b.checked).length + ' included';
    plan.querySelector('[data-all]').addEventListener('click', () => { boxes().forEach(b => b.checked = true); count(); });
    plan.querySelector('[data-none]').addEventListener('click', () => { boxes().forEach(b => b.checked = false); count(); });
    plan.addEventListener('change', count);
});
</script>
@endpush
