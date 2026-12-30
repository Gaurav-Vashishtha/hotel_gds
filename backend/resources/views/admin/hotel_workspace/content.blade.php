@extends('admin.layouts.app')
@section('title', $heading.' – '.$currentHotel->fld_hotelname)
@section('page_title', $heading)

@section('content')
    @include('admin.hotel_workspace._header')

    <x-admin.page-header :title="$heading" subtitle="Content shown on the hotel's website page."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), $currentHotel->fld_hotelname => route('admin.hotels.show', $currentHotel->fld_id), $heading => null]"/>

    <form method="POST" action="{{ route($saveRoute, $currentHotel->fld_id) }}" enctype="multipart/form-data" class="mt-6 space-y-6" novalidate>
        @csrf
        <section class="card">
            <div class="card-header"><h2 class="card-title">Content</h2></div>
            <div class="card-body grid grid-cols-1 gap-4">
                <x-admin.field name="title" label="Heading / Title" :value="$content->fld_title ?? ''"/>
                @if($svid === 1 && \App\Support\LegacyHelper::hasColumn('tbl_hotel_contents', 'fld_intro_line'))
                    <x-admin.field name="intro_line" label="Intro Line" type="textarea" rows="2" :value="$content->fld_intro_line ?? ''"
                        :help="'One line shown on the hotel website just before the about content. Leave empty to show the default: \''.$currentHotel->fld_hotelname.' is a preferred stay in [city], offering welcoming accommodation for couples, families, and business travellers.\''"/>
                @endif
                <x-admin.field name="description" label="Content" type="rich" :value="$content->fld_description ?? ''"/>
                <div>
                    <label class="label" for="f_image">Image</label>
                    <div class="flex flex-col sm:flex-row gap-4 items-start">
                        <div data-preview-wrap class="{{ empty($content->fld_image) ? 'hidden' : '' }}">
                            <img id="f_image_preview" src="{{ !empty($content->fld_image) ? \App\Admin\Crud\Field::fileUrl($content->fld_image, 'hotel_contents') : '' }}" alt="Current image"
                                 class="h-28 w-40 object-cover rounded-xl border border-slate-200 bg-slate-50" onerror="this.onerror=null;this.classList.add('opacity-40');">
                        </div>
                        <div class="space-y-2">
                            <input type="file" id="f_image" name="image" accept="image/*" data-preview="f_image_preview" class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700">
                            @if(!empty($content->fld_image))
                                <label class="inline-flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="image_remove" value="1" class="rounded border-slate-300"> Remove current image</label>
                            @endif
                            @error('image')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">SEO</h2></div>
            <div class="card-body grid grid-cols-1 gap-4">
                <x-admin.field name="metatitle" label="Meta Title" type="textarea" rows="2" :value="$content->fld_metatitle ?? ''"/>
                <x-admin.field name="metakeyword" label="Meta Keywords" type="textarea" rows="2" :value="$content->fld_metakeyword ?? ''"/>
                <x-admin.field name="metadesc" label="Meta Description" type="textarea" rows="3" :value="$content->fld_metadesc ?? ''"/>
            </div>
        </section>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.hotels.show', $currentHotel->fld_id) }}" class="btn btn-secondary">Cancel</a>
            <button class="btn btn-primary"><x-admin.icon name="check"/>Save {{ strtolower($heading) }}</button>
        </div>
    </form>
@endsection
