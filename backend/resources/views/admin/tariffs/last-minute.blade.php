@extends('admin.layouts.app')
@section('title', 'Last-minute deals page')
@section('page_title', 'Last-minute deals page')

@section('content')
    <x-admin.page-header title="Last-minute deals page" subtitle="Heading, text and SEO tags of the website's last-minute deals page."
        :breadcrumbs="['Promotional deals' => route('admin.prom-deals.index'), 'Last-minute page' => null]"/>

    <form method="POST" action="{{ route('admin.last-minute.save') }}" class="card mt-6" novalidate>
        @csrf
        <div class="card-body grid gap-4">
            <x-admin.field name="title" label="Page heading" :value="$content->fld_title ?? ''" required maxlength="255"/>
            <x-admin.field name="description" label="Page content" type="rich" :value="$content->fld_description ?? ''" rows="8"/>
            <div class="grid gap-4 md:grid-cols-3">
                <x-admin.field name="metatitle" label="Meta title" type="textarea" rows="3" :value="$content->fld_metatitle ?? ''"/>
                <x-admin.field name="metakeyword" label="Meta keywords" type="textarea" rows="3" :value="$content->fld_metakeyword ?? ''"/>
                <x-admin.field name="metadesc" label="Meta description" type="textarea" rows="3" :value="$content->fld_metadesc ?? ''"/>
            </div>
        </div>
        <div class="flex justify-end border-t border-slate-100 px-5 py-3"><button class="btn btn-primary"><x-admin.icon name="check"/>Save page</button></div>
    </form>
@endsection
