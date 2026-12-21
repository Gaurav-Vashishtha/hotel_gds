@extends('admin.layouts.app')
@section('title', 'Amenities – '.$currentHotel->fld_hotelname)
@section('page_title', 'Hotel Amenities')

@section('content')
    @include('admin.hotel_workspace._header')

    <x-admin.page-header title="Hotel Amenities" subtitle="Tick everything this property offers. Default amenities are highlighted."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), $currentHotel->fld_hotelname => route('admin.hotels.show', $currentHotel->fld_id), 'Amenities' => null]"/>

    <form method="POST" action="{{ route('admin.hotel.amenities.save', $currentHotel->fld_id) }}" class="mt-6 card" data-checklist>
        @csrf
        <input type="hidden" name="amenities[]" value="">
        <div class="card-header flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <input type="search" placeholder="Filter amenities…" class="input w-64" data-checklist-filter aria-label="Filter amenities">
                <span class="text-sm text-slate-500"><span data-checklist-count>{{ count($selected) }}</span> of {{ $amenities->count() }} selected</span>
            </div>
            <div class="flex gap-2">
                <button type="button" class="btn btn-sm btn-secondary" data-check-all>Select all</button>
                <button type="button" class="btn btn-sm btn-secondary" data-check-none>Clear</button>
                <button type="button" class="btn btn-sm btn-secondary" data-check-default>Defaults</button>
            </div>
        </div>
        <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2">
            @forelse($amenities as $a)
                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 px-3 py-2 text-sm cursor-pointer hover:bg-slate-50 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50" data-checklist-item>
                    <input type="checkbox" name="amenities[]" value="{{ $a->fld_id }}" class="rounded border-slate-300 text-brand-600" @checked(in_array((int) $a->fld_id, $selected, true)) @if($a->fld_default === '1') data-default @endif>
                    <span class="truncate">{{ $a->fld_name }}</span>
                    @if($a->fld_default === '1')<span class="badge badge-blue ml-auto">default</span>@endif
                </label>
            @empty
                <x-admin.empty-state title="No amenities defined" text="Add amenities in Masters → Hotel Amenities first."/>
            @endforelse
        </div>
        <div class="border-t border-slate-100 px-5 py-3 flex justify-end">
            <button class="btn btn-primary"><x-admin.icon name="check"/>Save amenities</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (() => {
        const box = document.querySelector('[data-checklist]');
        const boxes = () => [...box.querySelectorAll('input[type=checkbox][name="amenities[]"]')];
        const sync = () => box.querySelector('[data-checklist-count]').textContent = boxes().filter(b => b.checked).length;
        box.querySelector('[data-checklist-filter]').addEventListener('input', e => {
            const t = e.target.value.toLowerCase();
            box.querySelectorAll('[data-checklist-item]').forEach(i => i.classList.toggle('hidden', t && !i.textContent.toLowerCase().includes(t)));
        });
        box.addEventListener('change', sync);
        box.querySelector('[data-check-all]').onclick = () => { boxes().forEach(b => { if (!b.closest('.hidden')) b.checked = true; }); sync(); };
        box.querySelector('[data-check-none]').onclick = () => { boxes().forEach(b => b.checked = false); sync(); };
        box.querySelector('[data-check-default]').onclick = () => { boxes().forEach(b => b.checked = b.hasAttribute('data-default')); sync(); };
    })();
</script>
@endpush
