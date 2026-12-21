@extends('admin.layouts.app')
@section('title', 'Property Information – '.$currentHotel->fld_hotelname)
@section('page_title', 'Property Information')

@php
    use App\Http\Controllers\Admin\HotelWorkspaceController as W;
    $v = fn (string $col) => $info->{$col} ?? '';
    $num = fn (string $col, string $label) => ['col' => $col, 'label' => $label];
    $yesNo = ['1' => 'Yes', '0' => 'No'];
    $hours = collect(range(0, 23))->mapWithKeys(fn ($h) => [sprintf('%02d', $h) => sprintf('%02d', $h)])->all();
    $minutes = collect(range(0, 55, 5))->mapWithKeys(fn ($m) => [sprintf('%02d', $m) => sprintf('%02d', $m)])->all();
    $timePair = function (string $label, string $hCol, string $mCol) use ($v, $hours, $minutes) {
        return compact('label', 'hCol', 'mCol');
    };
@endphp

@section('content')
    @include('admin.hotel_workspace._header')

    <x-admin.page-header title="Property Information" subtitle="Facts and policies shown in the hotel's “Property information” section. Sections you do not change are kept as they are."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), $currentHotel->fld_hotelname => route('admin.hotels.show', $currentHotel->fld_id), 'Property Information' => null]"/>

    <form method="POST" action="{{ route('admin.hotel.main-info.save', $currentHotel->fld_id) }}" class="mt-6 space-y-6" novalidate>
        @csrf

        {{-- ------------------------------------------------ building --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">Building</h2></div>
            <div class="card-body grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                @foreach([
                    $num('fld_total_rooms', 'Total Rooms'), $num('fld_total_suites', 'Total Suites'), $num('fld_total_units', 'Total Units'),
                    $num('fld_total_floors', 'Floors'), $num('fld_total_buildings', 'Buildings'), $num('fld_total_huts', 'Huts'),
                    $num('fld_total_cottages', 'Cottages'), $num('fld_year_built', 'Year Built'), $num('fld_year_renovation', 'Year Renovated'),
                ] as $f)
                    <x-admin.field :name="$f['col']" :label="$f['label']" :value="$v($f['col'])" inputmode="numeric"/>
                @endforeach
                <x-admin.field name="fld_elevators" label="Elevators" type="select" :options="$yesNo" :value="$v('fld_elevators')" placeholder="—"/>
                <x-admin.field name="fld_no_of_elevators" label="No. of Elevators" :value="$v('fld_no_of_elevators')"/>
                <x-admin.field name="fld_escaltors" label="Escalators" type="select" :options="$yesNo" :value="$v('fld_escaltors')" placeholder="—"/>
                <x-admin.field name="fld_no_of_escaltors" label="No. of Escalators" :value="$v('fld_no_of_escaltors')"/>
            </div>
            @if($lists->has('23'))
                <div class="border-t border-slate-100 px-5 py-4">
                    <span class="label">{{ $listNames['23'] ?? 'Style of Building' }}</span>
                    @include('admin.hotel_workspace._checklist', ['type' => '23'])
                </div>
            @endif
        </section>

        {{-- ------------------------------------------------ check-in --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">Check-in &amp; Check-out</h2></div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach([
                    $timePair('Check-in time', 'fld_check_in_time_hour', 'fld_check_in_time_minute'),
                    $timePair('Check-out time', 'fld_check_out_time_hour', 'fld_check_out_time_minute'),
                    $timePair('Early check-in', 'fld_early_check_in_time_hour', 'fld_early_check_in_time_minute'),
                    $timePair('Early check-out', 'fld_early_check_out_time_hour', 'fld_early_check_out_time_minute'),
                    $timePair('Late check-in', 'fld_late_check_in_time_hour', 'fld_late_check_in_time_minute'),
                    $timePair('Late check-out', 'fld_late_check_out_time_hour', 'fld_late_check_out_time_minute'),
                    $timePair('Express check-in', 'fld_express_check_in_time_hour', 'fld_express_check_in_time_minute'),
                    $timePair('Express check-out', 'fld_express_check_out_time_hour', 'fld_express_check_out_time_minute'),
                ] as $t)
                    <div>
                        <span class="label">{{ $t['label'] }}</span>
                        <div class="flex items-center gap-1.5">
                            <select name="{{ $t['hCol'] }}" class="input" aria-label="{{ $t['label'] }} hour">
                                <option value="">HH</option>
                                @foreach($hours as $h)<option value="{{ $h }}" @selected(old($t['hCol'], $v($t['hCol'])) !== '' && (int) old($t['hCol'], $v($t['hCol'])) === (int) $h)>{{ $h }}</option>@endforeach
                            </select>
                            <span class="text-slate-400">:</span>
                            <select name="{{ $t['mCol'] }}" class="input" aria-label="{{ $t['label'] }} minute">
                                <option value="">MM</option>
                                @php $cur = old($t['mCol'], $v($t['mCol'])); @endphp
                                @if($cur !== '' && !isset($minutes[sprintf('%02d', (int) $cur)]))<option value="{{ $cur }}" selected>{{ $cur }}</option>@endif
                                @foreach($minutes as $m)<option value="{{ $m }}" @selected($cur !== '' && (int) $cur === (int) $m)>{{ $m }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                @endforeach
                <x-admin.field name="fld_express_check_in_time" label="Express check-in available" type="select" :options="$yesNo" :value="$v('fld_express_check_in_time')" placeholder="—"/>
                <x-admin.field name="fld_express_check_out_time" label="Express check-out available" type="select" :options="$yesNo" :value="$v('fld_express_check_out_time')" placeholder="—"/>
                <x-admin.field name="fld_private_check_in_time" label="Private check-in" type="select" :options="$yesNo" :value="$v('fld_private_check_in_time')" placeholder="—"/>
                <x-admin.field name="fld_private_check_out_time" label="Private check-out" type="select" :options="$yesNo" :value="$v('fld_private_check_out_time')" placeholder="—"/>
                <x-admin.field name="fld_private_check_in_time_desc" label="Private check-in details" type="textarea" rows="2" :value="$v('fld_private_check_in_time_desc')" span="sm:col-span-2"/>
                <x-admin.field name="fld_private_check_out_time_desc" label="Private check-out details" type="textarea" rows="2" :value="$v('fld_private_check_out_time_desc')" span="sm:col-span-2"/>
                <x-admin.field name="fld_minimum_check_in_age" label="Minimum check-in age" :value="$v('fld_minimum_check_in_age')"/>
                <x-admin.field name="fld_check_in_instructions" label="Check-in instructions" type="textarea" rows="2" :value="$v('fld_check_in_instructions')" span="sm:col-span-2 lg:col-span-3" help="Up to 255 characters."/>
            </div>
            @if($lists->has('24'))
                <div class="border-t border-slate-100 px-5 py-4">
                    <span class="label">{{ $listNames['24'] ?? 'Proof required for check-in' }}</span>
                    @include('admin.hotel_workspace._checklist', ['type' => '24'])
                </div>
            @endif
        </section>

        {{-- ------------------------------------------------ guest policies --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">Guest Policies</h2></div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <x-admin.field name="fld_adult_only" label="Adults only property" type="select" :options="$yesNo" :value="$v('fld_adult_only')" placeholder="—"/>
                <x-admin.field name="fld_both_adult_only" label="Adults & children welcome" type="select" :options="$yesNo" :value="$v('fld_both_adult_only')" placeholder="—"/>
                <x-admin.field name="fld_adult_only_not_child" label="Children not allowed" type="select" :options="$yesNo" :value="$v('fld_adult_only_not_child')" placeholder="—"/>
                <x-admin.field name="fld_min_checkin_age" label="Min. age of primary guest" :value="$v('fld_min_checkin_age')"/>
                <x-admin.field name="fld_during_spring_break" label="Restrictions during spring break" :value="$v('fld_during_spring_break')"/>
                <x-admin.field name="fld_child_stay_free" label="Children stay free" :value="$v('fld_child_stay_free')"/>
                <x-admin.field name="fld_marriage_proof" label="Marriage proof required (couples)" type="select" :options="$yesNo" :value="$v('fld_marriage_proof')" placeholder="—"/>
                <x-admin.field name="fld_guest_req_registeration" label="All guests must register" type="select" :options="$yesNo" :value="$v('fld_guest_req_registeration')" placeholder="—"/>
                <x-admin.field name="fld_property_restrictions" label="Property restrictions" :value="$v('fld_property_restrictions')"/>
                <x-admin.field name="fld_msg_to_foriegn" label="Note for foreign guests" :value="$v('fld_msg_to_foriegn')" span="sm:col-span-2 lg:col-span-3"/>
                @for($i = 1; $i <= 8; $i++)
                    <x-admin.field :name="'fld_other_polocies_'.$i" :label="'Other policy '.$i" :value="$v('fld_other_polocies_'.$i)"/>
                @endfor
            </div>
        </section>

        {{-- ------------------------------------------------ facilities --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">Facilities on site</h2></div>
            <div class="card-body grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-4">
                @foreach([
                    $num('fld_no_of_restro', 'Restaurants'), $num('fld_no_of_conf', 'Conference halls'), $num('fld_no_of_banquet', 'Banquet halls'),
                    $num('fld_no_of_lawan', 'Lawns'), $num('fld_no_of_bars', 'Bars'), $num('fld_no_of_disco', 'Discos'),
                    $num('fld_no_of_spa', 'Spas'), $num('fld_no_of_point_of_int', 'Points of interest'),
                ] as $f)
                    <x-admin.field :name="$f['col']" :label="$f['label']" :value="$v($f['col'])"/>
                @endforeach
            </div>
            <div class="border-t border-slate-100 card-body grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                @foreach(['fld_land_act' => 'Land activities', 'fld_water_act' => 'Water activities', 'fld_leisure_act' => 'Leisure', 'fld_golf_act' => 'Golf', 'fld_ext_sports_act' => 'Extreme sports', 'fld_winter_sports_act' => 'Winter sports'] as $col => $label)
                    <x-admin.field :name="$col" :label="$label" type="select" :options="$yesNo" :value="$v($col)" placeholder="—"/>
                @endforeach
            </div>
        </section>

        {{-- ------------------------------------------------ accessibility & location --}}
        @foreach(W::LINE_DETAIL_TYPES as $type => [$idCol, $flagCol, $detailCol, $detailLabel])
            @continue(!$lists->has($type))
            <section class="card">
                <div class="card-header"><h2 class="card-title">{{ $listNames[$type] ?? 'Items' }}</h2></div>
                <div class="overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>Item</th><th class="w-56">Available</th><th>{{ $detailLabel }}</th></tr></thead>
                        <tbody>
                        @foreach($lists->get($type) as $item)
                            @php
                                $saved = $details[$type]->get((string) $item->fld_id);
                                $flag = (string) old("line.$type.{$item->fld_id}.flag", $saved->{$flagCol} ?? '');
                                $detail = old("line.$type.{$item->fld_id}.detail", $saved->{$detailCol} ?? '');
                            @endphp
                            <tr>
                                <td class="font-medium text-slate-700">{{ $item->fld_name }}</td>
                                <td>
                                    <div class="flex gap-1.5" role="radiogroup" aria-label="{{ $item->fld_name }}">
                                        @foreach(['' => 'n/a', '1' => 'Yes', '0' => 'No'] as $fv => $fl)
                                            <label class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2 py-1 text-xs cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                                <input type="radio" name="line[{{ $type }}][{{ $item->fld_id }}][flag]" value="{{ $fv }}" class="text-brand-600" @checked($flag === (string) $fv)> {{ $fl }}
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                                <td><input type="text" name="line[{{ $type }}][{{ $item->fld_id }}][detail]" value="{{ $detail }}" class="input" maxlength="1000" aria-label="{{ $item->fld_name }} {{ strtolower($detailLabel) }}"></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        {{-- ------------------------------------------------ payments & transport --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">Payments &amp; Transport</h2></div>
            <div class="card-body grid grid-cols-1 lg:grid-cols-3 gap-6">
                @foreach(['19', '20', '22'] as $type)
                    @if($lists->has($type))
                        <div>
                            <span class="label">{{ $listNames[$type] ?? '' }}</span>
                            @include('admin.hotel_workspace._checklist', ['type' => $type, 'cols' => 1])
                        </div>
                    @endif
                @endforeach
                <x-admin.field name="fld_debit_cards" label="Debit cards accepted" type="select" :options="$yesNo" :value="$v('fld_debit_cards')" placeholder="—"/>
            </div>
        </section>

        {{-- ------------------------------------------------ emergency --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">Emergency Contact</h2></div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-admin.field name="fld_emer_name" label="Name" :value="$v('fld_emer_name')"/>
                <x-admin.field name="fld_emer_phone" label="Phone" :value="$v('fld_emer_phone')"/>
                <x-admin.field name="fld_emer_mobile" label="Mobile" :value="$v('fld_emer_mobile')"/>
            </div>
        </section>

        <div class="sticky bottom-0 z-10 flex justify-end gap-2 rounded-2xl border border-slate-200 bg-white/95 px-5 py-3 backdrop-blur">
            <a href="{{ route('admin.hotels.show', $currentHotel->fld_id) }}" class="btn btn-secondary">Cancel</a>
            <button class="btn btn-primary"><x-admin.icon name="check"/>Save property information</button>
        </div>
    </form>
@endsection
