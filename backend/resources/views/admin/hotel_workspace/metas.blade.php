@extends('admin.layouts.app')
@section('title', 'Meta Tags – '.$currentHotel->fld_hotelname)
@section('page_title', 'Meta Tags & SEO')

@section('content')
    @include('admin.hotel_workspace._header')

    <x-admin.page-header title="Meta Tags & SEO" subtitle="Per-page meta tags and headings used by the hotel's website. Meta tags are entered as HTML (e.g. &lt;title&gt;, &lt;meta name=&quot;description&quot;&gt;)."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), $currentHotel->fld_hotelname => route('admin.hotels.show', $currentHotel->fld_id), 'Meta Tags' => null]"/>

    <form method="POST" action="{{ route('admin.hotel.metas.save', $currentHotel->fld_id) }}" class="mt-6 space-y-4" novalidate>
        @csrf
        @foreach($pages as $key => $label)
            @php $m = $metaTags->get($key); @endphp
            <details class="card group" @if($loop->first || $errors->has("pages.$key.*")) open @endif>
                <summary class="card-header cursor-pointer list-none flex items-center justify-between">
                    <span class="card-title">{{ $label }}</span>
                    <span class="flex items-center gap-2 text-xs text-slate-500">
                        @if($m && trim((string) $m->metas) !== '')<span class="badge badge-green">set</span>@else<span class="badge badge-slate">empty</span>@endif
                        @if($m && $m->updated_by)<span class="hidden sm:inline">updated by {{ $m->updated_by }}</span>@endif
                        <x-admin.icon name="chevron-down" class="w-4 h-4 transition group-open:rotate-180"/>
                    </span>
                </summary>
                <div class="card-body grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="lg:col-span-2">
                        <x-admin.field :name="'pages['.$key.'][heading]'" :id="'h_'.$key" label="Page heading (H1)" :value="$m->heading ?? ''"/>
                    </div>
                    <x-admin.field :name="'pages['.$key.'][metas]'" :id="'m_'.$key" label="Meta tags" type="textarea" rows="6" :value="$m->metas ?? ''" class="font-mono"/>
                    <x-admin.field :name="'pages['.$key.'][metas_amp]'" :id="'a_'.$key" label="Meta tags (AMP page)" type="textarea" rows="6" :value="$m->metas_amp ?? ''"/>
                </div>
            </details>
        @endforeach

        <div class="sticky bottom-0 z-10 flex justify-end gap-2 rounded-2xl border border-slate-200 bg-white/95 px-5 py-3 backdrop-blur">
            <a href="{{ route('admin.hotels.show', $currentHotel->fld_id) }}" class="btn btn-secondary">Cancel</a>
            <button class="btn btn-primary"><x-admin.icon name="check"/>Save meta tags</button>
        </div>
    </form>
@endsection
