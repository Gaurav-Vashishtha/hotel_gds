@extends('admin.layouts.app')
@php
    $id = $record->{$res->pk};
    $titleField = collect($res->fields())->first(fn ($f) => !in_array($f->type, ['image', 'file', 'hidden', 'password'], true));
    $titleText = $titleField ? trim(strip_tags($titleField->display($record, $ctx, true))) : '';
    $crumbs = \App\Admin\Crud\ResourceRegistry::breadcrumbs($res, $ctx) + [($titleText !== '' && $titleText !== '—' ? $titleText : '#'.$id) => null];
    $groups = $res->groupedFormFields('edit');
    $status = $res->status();
@endphp
@section('title', $res->singular.' #'.$id)
@section('page_title', $res->singular.' details')

@section('content')
    @include('admin.crud._context-header')

    <x-admin.page-header :title="$titleText !== '' && $titleText !== '—' ? \Illuminate\Support\Str::limit($titleText, 80) : $res->singular.' #'.$id" :subtitle="$res->singular.' #'.$id" :breadcrumbs="$crumbs">
        <a href="{{ $res->url('index', $ctx) }}" class="btn btn-ghost"><x-admin.icon name="arrow-left"/>Back to list</a>
        @if($res->can('edit'))
            <a href="{{ $res->url('edit', $ctx, $id) }}" class="btn btn-primary"><x-admin.icon name="pencil"/>Edit</a>
        @endif
        @if($res->can('delete'))
            <form method="POST" action="{{ $res->url('destroy', $ctx, $id) }}" data-confirm="Delete this {{ strtolower($res->singular) }}?" data-confirm-text="#{{ $id }} will be permanently removed.">
                @csrf @method('DELETE')
                <button class="btn btn-secondary text-rose-600"><x-admin.icon name="trash"/>Delete</button>
            </form>
        @endif
    </x-admin.page-header>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            @foreach($groups as $group)
                <section class="card">
                    @if($group['title'])<div class="card-header"><h2 class="card-title">{{ $group['title'] }}</h2></div>@endif
                    <dl class="divide-y divide-slate-100">
                        @foreach($group['fields'] as $field)
                            @continue($field->type === 'password' || $field->type === 'hidden')
                            <div class="px-5 py-3 grid grid-cols-1 sm:grid-cols-3 gap-1 sm:gap-4">
                                <dt class="text-sm font-medium text-slate-500">{{ $field->label }}</dt>
                                <dd class="sm:col-span-2 text-sm text-slate-800 break-words {{ $field->type === 'rich' ? 'prose prose-sm max-w-none [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_a]:text-brand-600' : '' }}">{!! $field->display($record, $ctx, false) !!}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
            @if($partial = $res->get('show_partial'))
                @include($partial)
            @endif
        </div>
        <aside class="space-y-6">
            <section class="card card-body space-y-3 text-sm">
                <div class="flex items-center justify-between"><span class="text-slate-500">Record ID</span><span class="font-mono text-slate-800">#{{ $id }}</span></div>
                @if($status)
                    <div class="flex items-center justify-between"><span class="text-slate-500">Status</span><x-admin.status-badge :active="$res->isActive($record)"/></div>
                    @if($res->can('toggle'))
                        <form method="POST" action="{{ $res->url('toggle', $ctx, $id) }}">@csrf
                            <button class="btn btn-secondary w-full">{{ $res->isActive($record) ? 'Mark inactive' : 'Mark active' }}</button>
                        </form>
                    @endif
                @endif
                @if($ctx)
                    <div class="flex items-center justify-between"><span class="text-slate-500">{{ ucfirst($ctx->type) }}</span><span class="text-slate-800 text-right">{{ $ctx->label() }}</span></div>
                @endif
            </section>
        </aside>
    </div>
@endsection
