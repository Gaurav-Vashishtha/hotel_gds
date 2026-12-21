@extends('admin.layouts.app')
@section('title', 'Taxes – '.$currentHotel->fld_hotelname)
@section('page_title', 'Hotel Taxes')

@section('content')
    @include('admin.hotel_workspace._header')

    <x-admin.page-header title="Hotel Taxes" subtitle="Enter either a percentage or a flat amount per tax. Leave both empty for taxes that do not apply."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), $currentHotel->fld_hotelname => route('admin.hotels.show', $currentHotel->fld_id), 'Taxes' => null]"/>

    <form method="POST" action="{{ route('admin.hotel.taxes.save', $currentHotel->fld_id) }}" class="mt-6 card" novalidate>
        @csrf
        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Tax</th><th class="w-44">Percentage (%)</th><th class="w-44">Flat amount (₹)</th><th>Applied on</th></tr></thead>
                <tbody>
                @foreach($taxMasters as $tax)
                    @php
                        $row = $hotelTaxes->get($tax->fld_id);
                        $pct = old("taxes.{$tax->fld_id}.percentage", $row && $row->fld_Percentage != 0 ? $row->fld_Percentage : '');
                        $flat = old("taxes.{$tax->fld_id}.flat", $row && $row->fld_FlatAmount != 0 ? $row->fld_FlatAmount : '');
                        $applied = (string) old("taxes.{$tax->fld_id}.applied", ($row->fld_Applied ?? '0') === '1' ? '1' : '0');
                    @endphp
                    <tr>
                        <td class="font-medium text-slate-800">{{ $tax->fld_TaxName }}</td>
                        <td>
                            <input type="number" step="0.01" min="0" max="100" name="taxes[{{ $tax->fld_id }}][percentage]" value="{{ $pct }}" class="input @error("taxes.{$tax->fld_id}.percentage") input-error @enderror" aria-label="{{ $tax->fld_TaxName }} percentage">
                            @error("taxes.{$tax->fld_id}.percentage")<p class="error-text">{{ $message }}</p>@enderror
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" name="taxes[{{ $tax->fld_id }}][flat]" value="{{ $flat }}" class="input @error("taxes.{$tax->fld_id}.flat") input-error @enderror" aria-label="{{ $tax->fld_TaxName }} flat amount">
                            @error("taxes.{$tax->fld_id}.flat")<p class="error-text">{{ $message }}</p>@enderror
                        </td>
                        <td>
                            <select name="taxes[{{ $tax->fld_id }}][applied]" class="input w-auto" aria-label="{{ $tax->fld_TaxName }} applied on">
                                <option value="0" @selected($applied === '0')>Rack rate</option>
                                <option value="1" @selected($applied === '1')>Sale rate</option>
                            </select>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3 flex justify-end">
            <button class="btn btn-primary"><x-admin.icon name="check"/>Save taxes</button>
        </div>
    </form>
@endsection
