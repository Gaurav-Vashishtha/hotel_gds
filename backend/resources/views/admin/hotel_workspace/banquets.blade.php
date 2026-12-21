@extends('admin.layouts.app')
@section('title', 'Banquets – '.$currentHotel->fld_hotelname)
@section('page_title', 'Banquets & Conferences')

@php
    $b = $banquet;
    $csv = fn ($v) => array_map('strval', \App\Support\LegacyHelper::parseCommaIds($v ?? ''));
    $selVenues = old('venuetype', $csv($b->fld_venuetype ?? ''));
    $selFunctions = old('functiontype', $csv($b->fld_functiontype ?? ''));
    $selFacilities = old('facilities', $csv($b->fld_facilities ?? ''));
    $chips = function (string $name, $options, array $selected) {
        $html = '<input type="hidden" name="'.$name.'[]" value="">';
        foreach ($options as $k => $l) {
            $checked = in_array((string) $k, array_map('strval', $selected), true) ? 'checked' : '';
            $html .= '<label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-1.5 text-sm cursor-pointer has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50">'
                .'<input type="checkbox" name="'.$name.'[]" value="'.e($k).'" class="rounded border-slate-300 text-brand-600" '.$checked.'> '.e($l).'</label>';
        }

        return new \Illuminate\Support\HtmlString($html);
    };
@endphp

@section('content')
    @include('admin.hotel_workspace._header')

    <x-admin.page-header title="Banquets & Conferences" subtitle="One banquet / conference write-up per hotel, with its gallery."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), $currentHotel->fld_hotelname => route('admin.hotels.show', $currentHotel->fld_id), 'Banquets' => null]"/>

    <form method="POST" action="{{ route('admin.hotel.banquets.save', $currentHotel->fld_id) }}" enctype="multipart/form-data" class="mt-6 space-y-6" novalidate>
        @csrf
        <section class="card">
            <div class="card-header flex items-center justify-between">
                <h2 class="card-title">Banquet</h2>
                <x-admin.field name="status" label="Show on website" type="checkbox" :value="($b->fld_status ?? '1') === '1' ? '1' : '0'"/>
            </div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <x-admin.field name="event_title" label="Title" :value="$b->fld_event_title ?? ''" required span="sm:col-span-2"/>
                <x-admin.field name="maxpersons" label="Max Persons" type="number" min="0" :value="$b->fld_maxpersons ?? ''"/>
                <x-admin.field name="expecteddate" label="Available From" type="date" :value="\App\Admin\Crud\Field::normalizeDate($b->fld_expecteddate ?? '')"/>
                <div class="sm:col-span-2">
                    <span class="label">Default Meeting Layout</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['0' => 'None'] + $layouts->all() as $id => $name)
                            <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-1.5 text-sm cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                <input type="radio" name="meetingid" value="{{ $id }}" class="text-brand-600" @checked((string) old('meetingid', $b->fld_meetingid ?? '0') === (string) $id)> {{ $name }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <span class="label">Venue Types</span>
                    <div class="flex flex-wrap gap-2">{{ $chips('venuetype', $venues, $selVenues) }}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <span class="label">Function Types</span>
                    <div class="flex flex-wrap gap-2">{{ $chips('functiontype', $functions, $selFunctions) }}</div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Descriptions</h2></div>
            <div class="card-body grid grid-cols-1 gap-4">
                <x-admin.field name="description" label="Banquet Description" type="rich" :value="$b->fld_description ?? ''"/>
                <x-admin.field name="event_desc" label="Event Description" type="rich" :value="$b->fld_event_desc ?? ''"/>
                <x-admin.field name="listing_description" label="Listing Description" type="rich" :value="$b->listing_description ?? ''"/>
            </div>
        </section>

        <section class="card" data-checklist>
            <div class="card-header flex flex-wrap items-center justify-between gap-3">
                <h2 class="card-title">Facilities</h2>
                <div class="flex items-center gap-3">
                    <input type="search" placeholder="Filter…" class="input w-48 py-1.5 text-xs" data-checklist-filter aria-label="Filter facilities">
                    <span class="text-xs text-slate-500"><span data-checklist-count>{{ count(array_filter($selFacilities)) }}</span> selected</span>
                </div>
            </div>
            <div class="card-body max-h-72 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-1">
                <input type="hidden" name="facilities[]" value="">
                @foreach($facilities as $k => $l)
                    <label class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50 cursor-pointer" data-checklist-item>
                        <input type="checkbox" name="facilities[]" value="{{ $k }}" class="rounded border-slate-300 text-brand-600" @checked(in_array((string) $k, array_map('strval', $selFacilities), true))>
                        <span class="truncate">{{ $l }}</span>
                    </label>
                @endforeach
            </div>
            @error('facilities')<p class="error-text px-5 pb-3">{{ $message }}</p>@enderror
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Images</h2></div>
            <div class="card-body grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div>
                    <label class="label" for="f_image">Main Image</label>
                    @if(!empty($b->fld_image))
                        <img src="{{ \App\Admin\Crud\Field::fileUrl($b->fld_image, 'banquet') }}" alt="Current banquet image" class="mb-2 h-28 w-40 object-cover rounded-xl border border-slate-200" onerror="this.classList.add('opacity-40')">
                    @endif
                    <input type="file" id="f_image" name="image" accept="image/*" class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700">
                    @error('image')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="f_gallery">Add Gallery Images</label>
                    <input type="file" id="f_gallery" name="gallery[]" accept="image/*" multiple class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700">
                    <p class="help">Up to 20 images at once, 4 MB each.</p>
                    @error('gallery.*')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.hotels.show', $currentHotel->fld_id) }}" class="btn btn-secondary">Cancel</a>
            <button class="btn btn-primary"><x-admin.icon name="check"/>Save banquet</button>
        </div>
    </form>

    @if($images->isNotEmpty())
        <section class="card mt-6">
            <div class="card-header"><h2 class="card-title">Gallery ({{ $images->count() }})</h2></div>
            <div class="card-body grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach($images as $img)
                    <figure class="group relative">
                        <img src="{{ \App\Admin\Crud\Field::fileUrl($img->fld_imgname, 'banquet') }}" alt="Banquet image {{ $loop->iteration }}" loading="lazy" class="h-28 w-full object-cover rounded-xl border border-slate-200 bg-slate-50" onerror="this.classList.add('opacity-40')">
                        <form method="POST" action="{{ route('admin.hotel.banquets.image.delete', [$currentHotel->fld_id, $img->fld_id]) }}" class="absolute right-1.5 top-1.5"
                              data-confirm data-confirm-text="Remove this image from the gallery?" data-confirm-ok="Remove" data-confirm-tone="danger">
                            @csrf @method('DELETE')
                            <button class="icon-btn icon-btn-danger bg-white/90" title="Remove image" aria-label="Remove image {{ $loop->iteration }}"><x-admin.icon name="trash"/></button>
                        </form>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-checklist]').forEach(box => {
        const f = box.querySelector('[data-checklist-filter]');
        const c = box.querySelector('[data-checklist-count]');
        f && f.addEventListener('input', () => {
            const t = f.value.toLowerCase();
            box.querySelectorAll('[data-checklist-item]').forEach(i => i.classList.toggle('hidden', t && !i.textContent.toLowerCase().includes(t)));
        });
        c && box.addEventListener('change', () => c.textContent = box.querySelectorAll('input[type=checkbox]:checked').length);
    });
</script>
@endpush
