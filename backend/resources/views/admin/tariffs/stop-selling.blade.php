@extends('admin.layouts.app')
@php
    $ctrl = app(\App\Http\Controllers\Admin\TariffInventoryController::class);
    $isFiltered = collect(['q', 'hotelid', 'when', 'from', 'to'])->contains(fn ($k) => request()->filled($k));
    $resetUrl = route('admin.stop-selling.index');
    $oldHotel = old('hotelid', request('hotelid'));
    $oldHotelName = $oldHotel ? \Illuminate\Support\Facades\DB::table('tbl_hotel_info')->where('fld_id', (int) $oldHotel)->value('fld_hotelname') : null;
@endphp
@section('title', 'Stop selling')
@section('page_title', 'Stop selling')

@section('content')
    <x-admin.page-header title="Stop selling" subtitle="Close a room type (or the whole hotel) for selected dates. Closing “All rooms” also sets the hotel to inactive."
        :breadcrumbs="['Stop selling' => null]">
        @if($items->total())
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'page' => null]) }}" class="btn btn-secondary" download><x-admin.icon name="download"/>Export CSV</a>
        @endif
        <a href="#newStop" class="btn btn-primary"><x-admin.icon name="plus"/>Close dates</a>
    </x-admin.page-header>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- list --}}
        <div class="card xl:col-span-2">
            <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
                <input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}"><input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @if(request('hotelid'))<input type="hidden" name="hotelid" value="{{ request('hotelid') }}">@endif
                <div class="relative flex-1 min-w-[200px]">
                    <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                    <label for="sq" class="sr-only">Search</label>
                    <input id="sq" type="search" name="q" value="{{ request('q') }}" placeholder="Hotel name or entry ID…" class="input pl-9">
                </div>
                <label for="swhen" class="sr-only">Period</label>
                <select id="swhen" name="when" class="input w-auto" data-autosubmit>
                    <option value="">Any period</option>
                    @foreach(['current' => 'Closed today', 'upcoming' => 'Upcoming', 'past' => 'Past'] as $k => $l)<option value="{{ $k }}" @selected(request('when') === $k)>{{ $l }}</option>@endforeach
                </select>
                <div class="flex items-center gap-1.5" title="Overlapping dates">
                    <label class="sr-only" for="sfrom">From</label><input id="sfrom" type="date" name="from" value="{{ request('from') }}" class="input w-auto py-1.5">
                    <span class="text-xs text-slate-400">to</span>
                    <label class="sr-only" for="sto">To</label><input id="sto" type="date" name="to" value="{{ request('to') }}" class="input w-auto py-1.5">
                </div>
                <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
                @if($isFiltered)<a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>@endif
            </form>
            @if($hotelFilter)
                <div class="border-b border-slate-100 bg-brand-50/50 px-5 py-2 text-sm text-brand-800">Showing entries for <strong>{{ $hotelFilter }}</strong> · <a href="{{ request()->fullUrlWithQuery(['hotelid' => null]) }}" class="underline">all hotels</a></div>
            @endif
            <div class="overflow-x-auto">
                <table class="table-modern">
                    <thead><tr>
                        <x-admin.sort-th key="id" label="ID" :sort="$sort" :dir="$dir" class="w-16"/>
                        <x-admin.sort-th key="hotel" label="Hotel" :sort="$sort" :dir="$dir"/>
                        <th>Room</th>
                        <x-admin.sort-th key="start" label="Period" :sort="$sort" :dir="$dir"/>
                        <th>Closed dates</th>
                        <th class="text-right">Actions</th>
                    </tr></thead>
                    <tbody>
                    @forelse($items as $s)
                        @php $dates = $ctrl->formatStopDates($s->selected_dates); @endphp
                        <tr>
                            <td class="text-xs font-mono text-slate-400">#{{ $s->fld_id }}</td>
                            <td>
                                @if($s->fld_hotelname)
                                    <a href="{{ request()->fullUrlWithQuery(['hotelid' => $s->fld_hotelid, 'page' => null]) }}" class="font-medium text-slate-900 hover:text-brand-600">{{ $s->fld_hotelname }}</a>
                                    @if((int) $s->hotel_status !== 1)<span class="badge badge-slate ml-1">hotel inactive</span>@endif
                                @else
                                    <span class="text-slate-400">{{ (int) $s->fld_hotelid ? 'Hotel #'.$s->fld_hotelid.' (deleted)' : 'No hotel' }}</span>
                                @endif
                            </td>
                            <td>{!! (int) $s->fld_roomtype === 0 ? '<span class="badge badge-red">All rooms</span>' : e($s->room_name ?: 'Room type #'.$s->fld_roomtype) !!}</td>
                            <td class="whitespace-nowrap text-sm">{{ \Carbon\Carbon::parse($s->fld_startdate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($s->fld_enddate)->format('d M Y') }}</td>
                            <td class="max-w-[260px] text-xs text-slate-600">
                                {{ collect($dates)->take(8)->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d M'))->implode(', ') }}@if(count($dates) > 8)<span class="text-slate-400"> +{{ count($dates) - 8 }} more</span>@endif
                            </td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('admin.stop-selling.delete', $s->fld_id) }}" class="inline" data-confirm="Reopen these dates?" data-confirm-text="The stop-sell entry is removed and the room can be sold again on these dates." data-confirm-ok="Remove">
                                    @csrf @method('DELETE')
                                    <button class="icon-btn icon-btn-danger" title="Remove" aria-label="Remove stop-sell #{{ $s->fld_id }}"><x-admin.icon name="trash"/></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="!p-0"><x-admin.empty-state title="No closed dates" text="Rooms are on sale on every date." icon="calendar" :filtered="$isFiltered" :reset-url="$resetUrl"/></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <x-admin.pagination :paginator="$items" label="entries"/>
        </div>

        {{-- add --}}
        <form method="POST" action="{{ route('admin.stop-selling.store') }}" id="newStop" class="card h-fit" novalidate>
            @csrf
            <input type="hidden" name="_filter_hotel" value="{{ request('hotelid') }}">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Close dates</h2></div>
            <div class="card-body space-y-4">
                <div>
                    <label for="stopHotel" class="label">Hotel <span class="text-rose-500">*</span></label>
                    @if($ownHotels !== null)
                        <select id="stopHotel" name="hotelid" class="input @error('hotelid') input-error @enderror">
                            <option value="">— Select hotel —</option>
                            @foreach($ownHotels as $hid => $hn)<option value="{{ $hid }}" @selected((string) $oldHotel === (string) $hid)>{{ $hn }}</option>@endforeach
                        </select>
                    @else
                        <div class="relative">
                            <input type="hidden" name="hotelid" id="stopHotel" value="{{ $oldHotel }}">
                            <input type="text" id="stopHotelSearch" value="{{ $oldHotelName }}" placeholder="Type a hotel name or ID…" autocomplete="off" class="input @error('hotelid') input-error @enderror" role="combobox" aria-expanded="false" aria-controls="stopHotelList">
                            <ul id="stopHotelList" class="hidden absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-slate-200 bg-white py-1 text-sm shadow-lg" role="listbox"></ul>
                        </div>
                    @endif
                    @error('hotelid')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="stopRoom" class="label">Room type <span class="text-rose-500">*</span></label>
                    <select id="stopRoom" name="roomtype" class="input @error('roomtype') input-error @enderror" data-old="{{ old('roomtype') }}">
                        <option value="0">All rooms (closes the hotel)</option>
                    </select>
                    @error('roomtype')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <x-admin.field name="startdate" id="stopStart" label="From" type="date" :value="old('startdate')" required/>
                    <x-admin.field name="enddate" id="stopEnd" label="To" type="date" :value="old('enddate')" required/>
                </div>
                <div>
                    <div class="flex items-center justify-between"><span class="label mb-0">Dates to close</span>
                        <span class="flex gap-1"><button type="button" class="btn btn-sm btn-ghost" id="datesAll">All</button><button type="button" class="btn btn-sm btn-ghost" id="datesWeekend">Weekends</button><button type="button" class="btn btn-sm btn-ghost" id="datesNone">None</button></span>
                    </div>
                    <div id="stopDates" class="mt-2 grid max-h-56 grid-cols-3 gap-1.5 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-2 text-xs" data-old='@json(old('dates', []))'>
                        <p class="col-span-3 py-3 text-center text-slate-400">Choose a period first.</p>
                    </div>
                    @error('dates')<p class="error-text">{{ $message }}</p>@enderror
                    @error('dates.*')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 flex justify-end">
                <button class="btn btn-danger"><x-admin.icon name="power"/>Stop selling</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const hotel = document.getElementById('stopHotel');
    const room = document.getElementById('stopRoom');
    const roomsUrl = @json(url('/admin/ajax/room-types-by-hotel'));
    const loadRooms = async () => {
        const keep = room.dataset.old;
        room.length = 1;
        if (!hotel.value) return;
        try {
            const data = await (await fetch(roomsUrl + '/' + encodeURIComponent(hotel.value), { headers: { Accept: 'application/json' } })).json();
            data.forEach(r => room.add(new Option(r.label, r.id, false, String(r.id) === keep)));
        } catch (e) { Admin.toast('Could not load the hotel\'s rooms.', 'error'); }
    };
    hotel.addEventListener('change', loadRooms);
    loadRooms();

    // hotel search combobox (super admin)
    const search = document.getElementById('stopHotelSearch');
    if (search) {
        const list = document.getElementById('stopHotelList');
        const url = @json(route('admin.ajax.hotels'));
        let t;
        const close = () => { list.classList.add('hidden'); search.setAttribute('aria-expanded', 'false'); };
        search.addEventListener('input', () => {
            hotel.value = ''; hotel.dispatchEvent(new Event('change'));
            clearTimeout(t);
            const q = search.value.trim();
            if (q.length < 2) { close(); return; }
            t = setTimeout(async () => {
                const data = await (await fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })).json();
                list.innerHTML = '';
                if (!data.length) list.innerHTML = '<li class="px-3 py-2 text-slate-400">No hotels found</li>';
                data.forEach(h => {
                    const li = document.createElement('li');
                    li.className = 'px-3 py-1.5 cursor-pointer hover:bg-brand-50';
                    li.setAttribute('role', 'option');
                    li.textContent = h.fld_hotelname + ' (#' + h.fld_id + ')' + (String(h.fld_status) === '1' ? '' : ' – inactive');
                    li.onmousedown = e => { e.preventDefault(); hotel.value = h.fld_id; search.value = h.fld_hotelname; close(); hotel.dispatchEvent(new Event('change')); };
                    list.appendChild(li);
                });
                list.classList.remove('hidden'); search.setAttribute('aria-expanded', 'true');
            }, 250);
        });
        search.addEventListener('blur', () => setTimeout(close, 150));
    }

    // per-date checkboxes
    const start = document.getElementById('stopStart'), end = document.getElementById('stopEnd'), box = document.getElementById('stopDates');
    let old = []; try { old = JSON.parse(box.dataset.old || '[]'); } catch (e) {}
    const render = () => {
        box.innerHTML = '';
        if (!start.value || !end.value || end.value < start.value) { box.innerHTML = '<p class="col-span-3 py-3 text-center text-slate-400">Choose a period first.</p>'; return; }
        const d = new Date(start.value + 'T00:00:00'), last = new Date(end.value + 'T00:00:00');
        let n = 0;
        while (d <= last && n < 366) {
            const iso = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
            const lbl = document.createElement('label');
            lbl.className = 'flex items-center gap-1.5 rounded-lg bg-white px-2 py-1 ' + ([0, 6].includes(d.getDay()) ? 'text-rose-700' : 'text-slate-700');
            lbl.innerHTML = '<input type="checkbox" name="dates[]" class="rounded border-slate-300 text-brand-600" data-dow="' + d.getDay() + '" value="' + iso + '"' + (!old.length || old.includes(iso) ? ' checked' : '') + '> ' + d.toLocaleDateString(undefined, { day: '2-digit', month: 'short', weekday: 'short' });
            box.appendChild(lbl);
            d.setDate(d.getDate() + 1); n++;
        }
        old = [];
    };
    start.addEventListener('change', render); end.addEventListener('change', render); render();
    const boxes = () => [...box.querySelectorAll('input')];
    document.getElementById('datesAll').onclick = () => boxes().forEach(b => b.checked = true);
    document.getElementById('datesNone').onclick = () => boxes().forEach(b => b.checked = false);
    document.getElementById('datesWeekend').onclick = () => boxes().forEach(b => b.checked = ['0', '6'].includes(b.dataset.dow));
})();
</script>
@endpush
