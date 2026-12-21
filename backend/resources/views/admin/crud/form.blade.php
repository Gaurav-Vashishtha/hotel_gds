@extends('admin.layouts.app')
@php
    $isEdit = $mode === 'edit';
    $id = $isEdit ? $record->{$res->pk} : null;
    $heading = $isEdit ? 'Edit '.$res->singular : 'Add '.$res->singular;
    $crumbs = \App\Admin\Crud\ResourceRegistry::breadcrumbs($res, $ctx) + [$heading => null];
    $hasFiles = collect($res->formFields($mode))->contains(fn ($f) => $f->isFile());
    $back = request('_back') ?: url()->previous();
    $indexUrl = $res->url('index', $ctx);
    $back = str_starts_with((string) $back, $indexUrl) ? $back : $indexUrl;
@endphp
@section('title', $heading)
@section('page_title', $heading)

@section('content')
    @include('admin.crud._context-header')

    <x-admin.page-header :title="$heading" :subtitle="$isEdit ? 'Record #'.$id : $res->get('description')" :breadcrumbs="$crumbs">
        @if($isEdit && $res->can('view'))
            <a href="{{ $res->url('show', $ctx, $id) }}" class="btn btn-secondary"><x-admin.icon name="eye"/>View</a>
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $isEdit ? $res->url('update', $ctx, $id) : $res->url('store', $ctx) }}" @if($hasFiles) enctype="multipart/form-data" @endif class="space-y-6" novalidate>
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="_back" value="{{ $back }}">

        @foreach($res->groupedFormFields($mode) as $group)
            <section class="card">
                @if($group['title'])
                    <div class="card-header"><h2 class="card-title">{{ $group['title'] }}</h2></div>
                @endif
                <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-5 gap-y-4">
                    @foreach($group['fields'] as $field)
                        @include('admin.crud._field', ['field' => $field])
                    @endforeach
                </div>
            </section>
        @endforeach

        @if($extra = $res->get('form_partial'))
            @include($extra)
        @endif

        <div class="sticky bottom-0 z-10 -mx-4 sm:mx-0 border-t sm:border sm:rounded-2xl border-slate-200 bg-white/95 backdrop-blur px-5 py-3 flex flex-wrap items-center justify-between gap-3 shadow-[0_-4px_12px_-6px_rgba(15,23,42,.12)]">
            <p class="text-xs text-slate-500"><span class="text-rose-500">*</span> Required fields</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $back }}" class="btn btn-secondary">Cancel</a>
                @if($isEdit)
                    <button type="submit" name="_after" value="stay" class="btn btn-secondary">Save &amp; continue editing</button>
                @elseif($res->can('create'))
                    <button type="submit" name="_after" value="new" class="btn btn-secondary">Save &amp; add another</button>
                @endif
                <button type="submit" class="btn btn-primary"><x-admin.icon name="check"/>{{ $isEdit ? 'Update' : 'Save' }} {{ strtolower($res->singular) }}</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // checklist filters + counters (multi-selects)
    document.querySelectorAll('[data-checklist]').forEach(box => {
        const f = box.querySelector('[data-checklist-filter]');
        const counter = box.querySelector('[data-checklist-count]');
        f && f.addEventListener('input', () => {
            const t = f.value.toLowerCase();
            box.querySelectorAll('[data-checklist-item]').forEach(i => i.classList.toggle('hidden', t && !i.textContent.toLowerCase().includes(t)));
        });
        counter && box.addEventListener('change', () => counter.textContent = box.querySelectorAll('input[type=checkbox]:checked').length);
    });
    // dependent selects: <select data-source="url/{value}"> repopulated when the parent changes
    document.querySelectorAll('select[data-depends]').forEach(child => {
        const parent = document.getElementById(child.dataset.depends);
        if (!parent) return;
        parent.addEventListener('change', async () => {
            const url = child.dataset.source.replace('__ID__', encodeURIComponent(parent.value || 0));
            child.disabled = true;
            try {
                const rows = await (await fetch(url, { headers: { 'Accept': 'application/json' } })).json();
                const keep = child.value;
                child.innerHTML = '<option value="">— Select —</option>' + rows.map(r => `<option value="${r.id}">${String(r.label).replace(/[<>&"]/g, c => ({'<':'&lt;','>':'&gt;','&':'&amp;','"':'&quot;'}[c]))}</option>`).join('');
                if ([...child.options].some(o => o.value === keep)) child.value = keep;
                child.dispatchEvent(new Event('options:changed'));
            } catch (e) { Admin.toast('Could not load options. Please retry.', 'error'); }
            child.disabled = false;
        });
    });
</script>
@endpush
