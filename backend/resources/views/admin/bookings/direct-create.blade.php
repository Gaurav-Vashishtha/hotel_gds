@extends('admin.layouts.app')
@php
    $oldHotel = old('hotel_id');
    $oldHotelName = $oldHotel ? \Illuminate\Support\Facades\DB::table('tbl_hotel_info')->where('fld_id', (int) $oldHotel)->value('fld_hotelname') : null;
    $svc = \App\Http\Controllers\Admin\BookingController::SERVICE_CHARGE_PCT;
@endphp
@section('title', 'New direct booking')
@section('page_title', 'New direct booking')

@section('content')
    <x-admin.page-header title="New direct booking" subtitle="Record a booking taken by phone, email or walk-in. It is saved as pending until you confirm it."
        :breadcrumbs="['Bookings' => route('admin.bookings.index'), 'Direct bookings' => route('admin.bookings.direct'), 'New' => null]"/>

    <form method="POST" action="{{ route('admin.bookings.direct.store') }}" class="mt-6 grid gap-6 lg:grid-cols-3" novalidate>
        @csrf
        <div class="space-y-6 lg:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Hotel & room</h2></div>
                <div class="card-body grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="dbHotelSearch" class="label">Hotel <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="hidden" name="hotel_id" id="dbHotel" value="{{ $oldHotel }}">
                            <input type="text" id="dbHotelSearch" value="{{ $oldHotelName }}" placeholder="Type a hotel name or ID…" autocomplete="off" class="input @error('hotel_id') input-error @enderror" role="combobox" aria-expanded="false" aria-controls="dbHotelList">
                            <ul id="dbHotelList" class="hidden absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-slate-200 bg-white py-1 text-sm shadow-lg" role="listbox"></ul>
                        </div>
                        @error('hotel_id')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="dbRoom" class="label">Room <span class="text-rose-500">*</span></label>
                        <select id="dbRoom" name="room_id" class="input @error('room_id') input-error @enderror" data-old="{{ old('room_id') }}"><option value="">Choose a hotel first</option></select>
                        @error('room_id')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <x-admin.field name="no_rooms" label="Rooms" type="number" min="1" max="50" :value="old('no_rooms', 1)" required/>
                    <x-admin.field name="arrival_date" label="Check-in" type="date" :value="old('arrival_date')" required min="{{ now()->format('Y-m-d') }}"/>
                    <x-admin.field name="departure_date" label="Check-out" type="date" :value="old('departure_date')" required/>
                    <x-admin.field name="adults" label="Adults" type="number" min="1" :value="old('adults', 2)" required/>
                    <x-admin.field name="children" label="Children" type="number" min="0" :value="old('children', 0)"/>
                    <x-admin.field name="price" label="Price per room per night (₹)" type="number" step="0.01" min="0" :value="old('price')" required help="Pre-filled with the room's rack rate; adjust to the agreed rate."/>
                    <x-admin.field name="tax" label="Tax (%)" type="number" step="0.01" min="0" max="100" :value="old('tax', 0)"/>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Guest</h2></div>
                <div class="card-body grid gap-4 md:grid-cols-2">
                    <x-admin.field name="guest_name" label="Full name" :value="old('guest_name')" required maxlength="200"/>
                    <x-admin.field name="guest_email" label="Email" type="email" :value="old('guest_email')" required maxlength="200"/>
                    <x-admin.field name="guest_mobile" label="Mobile" type="tel" :value="old('guest_mobile')" required maxlength="20"/>
                    <x-admin.field name="country" label="Country" type="select" :options="$countries" :value="old('country', 1)"/>
                    <x-admin.field name="address" label="Address" :value="old('address')" span="md:col-span-2" maxlength="200"/>
                    <x-admin.field name="city" label="City" :value="old('city')" maxlength="200"/>
                    <x-admin.field name="state" label="State" :value="old('state')" maxlength="200"/>
                    <x-admin.field name="zipcode" label="Zip code" :value="old('zipcode')" maxlength="20"/>
                    <x-admin.field name="flight_train" label="Flight / train details" :value="old('flight_train')" maxlength="250"/>
                    <x-admin.field name="pickup" label="Needs pickup" type="checkbox" :value="old('pickup', '0')"/>
                    <x-admin.field name="special_request" label="Special request" type="textarea" rows="2" :value="old('special_request')" span="md:col-span-2"/>
                </div>
            </div>
        </div>

        <div>
            <div class="card sticky top-20">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Summary</h2></div>
                <dl class="card-body space-y-2 text-sm" id="dbSummary">
                    <div class="flex justify-between"><dt class="text-slate-500">Nights</dt><dd data-s="nights">—</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Rooms total incl. tax</dt><dd data-s="total">—</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Service charge ({{ $svc }}%)</dt><dd data-s="service">—</dd></div>
                    <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-semibold"><dt>Invoice amount</dt><dd data-s="invoice">—</dd></div>
                </dl>
                <div class="border-t border-slate-100 px-5 py-3 flex gap-2 justify-end">
                    <a href="{{ route('admin.bookings.direct') }}" class="btn btn-secondary">Cancel</a>
                    <button class="btn btn-primary"><x-admin.icon name="check"/>Create booking</button>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const hotel = document.getElementById('dbHotel'), search = document.getElementById('dbHotelSearch'), list = document.getElementById('dbHotelList');
    const room = document.getElementById('dbRoom'), price = document.getElementById('f_price');
    const roomsUrl = @json(url('/admin/ajax/rooms-by-hotel')), hotelsUrl = @json(route('admin.ajax.hotels'));
    let rates = {};
    const loadRooms = async () => {
        const keep = room.dataset.old; room.dataset.old = '';
        room.innerHTML = '<option value="">' + (hotel.value ? 'Loading…' : 'Choose a hotel first') + '</option>';
        if (!hotel.value) return;
        const data = await (await fetch(roomsUrl + '/' + encodeURIComponent(hotel.value), { headers: { Accept: 'application/json' } })).json();
        room.innerHTML = '<option value="">' + (data.length ? '— Select room —' : 'This hotel has no rooms') + '</option>';
        rates = {};
        data.forEach(r => { rates[r.fld_id] = r; room.add(new Option((r.fld_roomtype || 'Room #' + r.fld_id) + (String(r.fld_status) === '1' ? '' : ' (inactive)'), r.fld_id, false, String(r.fld_id) === keep)); });
    };
    room.addEventListener('change', () => { const r = rates[room.value]; if (r && !price.value) { price.value = r.fld_rackrate_doub || r.fld_rackrate_sing || ''; calc(); } });
    hotel.addEventListener('change', loadRooms); loadRooms();

    let t; const close = () => { list.classList.add('hidden'); search.setAttribute('aria-expanded', 'false'); };
    search.addEventListener('input', () => {
        if (hotel.value) { hotel.value = ''; hotel.dispatchEvent(new Event('change')); }
        clearTimeout(t); const q = search.value.trim(); if (q.length < 2) { close(); return; }
        t = setTimeout(async () => {
            const data = await (await fetch(hotelsUrl + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })).json();
            list.innerHTML = data.length ? '' : '<li class="px-3 py-2 text-slate-400">No hotels found</li>';
            data.forEach(h => {
                const li = document.createElement('li'); li.className = 'px-3 py-1.5 cursor-pointer hover:bg-brand-50'; li.setAttribute('role', 'option');
                li.textContent = h.fld_hotelname + ' (#' + h.fld_id + ')' + (String(h.fld_status) === '1' ? '' : ' – inactive');
                li.onmousedown = e => { e.preventDefault(); hotel.value = h.fld_id; search.value = h.fld_hotelname; close(); hotel.dispatchEvent(new Event('change')); };
                list.appendChild(li);
            });
            list.classList.remove('hidden'); search.setAttribute('aria-expanded', 'true');
        }, 250);
    });
    search.addEventListener('blur', () => setTimeout(close, 150));

    // live invoice (same formula as the server)
    const val = id => parseFloat(document.getElementById(id)?.value || '0') || 0;
    const out = (k, v) => document.querySelector('#dbSummary [data-s="' + k + '"]').textContent = v;
    const money = v => '₹' + v.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const calc = () => {
        const a = document.getElementById('f_arrival_date').value, d = document.getElementById('f_departure_date').value;
        const nights = a && d && d > a ? Math.round((new Date(d) - new Date(a)) / 86400000) : 0;
        out('nights', nights || '—');
        if (!nights) { ['total', 'service', 'invoice'].forEach(k => out(k, '—')); return; }
        const base = val('f_price') * Math.max(1, val('f_no_rooms')) * nights, total = base * (1 + val('f_tax') / 100), svc = base * {{ $svc }} / 100;
        out('total', money(total)); out('service', money(svc)); out('invoice', money(total + svc));
    };
    ['f_arrival_date', 'f_departure_date', 'f_price', 'f_no_rooms', 'f_tax'].forEach(id => document.getElementById(id)?.addEventListener('input', calc));
    calc();
})();
</script>
@endpush
