@extends('admin.layouts.app')
@section('title', 'FAQs – '.$currentHotel->fld_hotelname)
@section('page_title', 'FAQs')

@php
    // after a failed save, re-show what was submitted; otherwise the saved rows
    $items = old('faqs') !== null
        ? array_values((array) old('faqs'))
        : $faqs->map(fn ($f) => ['id' => $f->fld_id, 'question' => $f->fld_question, 'answer' => $f->fld_answer, 'status' => (string) $f->fld_status])->all();
@endphp

@section('content')
    @include('admin.hotel_workspace._header')

    <x-admin.page-header title="FAQs" subtitle="Frequently asked questions shown on this hotel's page. Add as many question / answer pairs as you need."
        :breadcrumbs="['Hotels' => route('admin.hotels.index'), $currentHotel->fld_hotelname => route('admin.hotels.show', $currentHotel->fld_id), 'FAQs' => null]"/>

    @if($errors->any())
        <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc pl-5 space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.hotel.faqs.save', $currentHotel->fld_id) }}" class="mt-6 space-y-6" id="faq-form" novalidate>
        @csrf

        <div class="space-y-6" data-faq-list>
            @foreach($items as $i => $faq)
                @include('admin.hotel_workspace._faq_item', ['key' => $i, 'faq' => $faq])
            @endforeach
        </div>

        <div data-faq-none class="card card-body text-center text-sm text-slate-500 {{ count($items) ? 'hidden' : '' }}">
            No FAQs yet. Click <strong>Add FAQ</strong> to create the first question.
        </div>

        <div class="flex flex-wrap justify-between gap-2">
            <button type="button" class="btn btn-secondary" data-faq-add><x-admin.icon name="plus"/>Add FAQ</button>
            <div class="flex gap-2">
                <a href="{{ route('admin.hotels.show', $currentHotel->fld_id) }}" class="btn btn-secondary">Cancel</a>
                <button class="btn btn-primary"><x-admin.icon name="check"/>Save FAQs</button>
            </div>
        </div>
    </form>

    <template id="faq-template">
        @include('admin.hotel_workspace._faq_item', ['key' => '__KEY__', 'faq' => ['status' => '1']])
    </template>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('faq-form');
    const list = form.querySelector('[data-faq-list]');
    const none = form.querySelector('[data-faq-none]');
    const tpl = document.getElementById('faq-template');
    let seq = 0;

    const items = () => [...list.querySelectorAll('[data-faq-item]')];
    const hasTiny = () => typeof tinymce !== 'undefined';

    // TinyMCE iframes do not survive being moved in the DOM: detach the editors first, re-attach after.
    const detach = block => {
        if (!hasTiny()) return;
        block.querySelectorAll('textarea.rich-editor').forEach(t => {
            const ed = tinymce.get(t.id);
            if (ed) { ed.save(); ed.remove(); }
            delete t.dataset.editorReady;
        });
    };
    const attach = block => typeof initEditors === 'function' && initEditors(block);

    const refresh = () => {
        const all = items();
        all.forEach((el, i) => {
            el.querySelector('[data-faq-number]').textContent = '#' + (i + 1);
            el.querySelector('[data-faq-up]').disabled = i === 0;
            el.querySelector('[data-faq-down]').disabled = i === all.length - 1;
        });
        none.classList.toggle('hidden', all.length > 0);
    };

    form.querySelector('[data-faq-add]').addEventListener('click', () => {
        const key = 'n' + Date.now().toString(36) + (seq++);
        const html = tpl.innerHTML.replaceAll('__KEY__', key);
        const wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        const block = wrap.firstElementChild;
        list.appendChild(block);
        attach(block);
        refresh();
        block.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    list.addEventListener('click', async e => {
        const block = e.target.closest('[data-faq-item]');
        if (!block) return;
        if (e.target.closest('[data-faq-remove]')) {
            const ok = window.Admin?.confirmAction
                ? await Admin.confirmAction({ title: 'Remove this FAQ?', text: 'It is deleted when you click “Save FAQs”.', ok: 'Remove', tone: 'danger' })
                : confirm('Remove this FAQ?');
            if (!ok) return;
            detach(block);
            block.remove();
            refresh();
        } else if (e.target.closest('[data-faq-up]') && block.previousElementSibling) {
            const prev = block.previousElementSibling;
            detach(block); detach(prev);
            list.insertBefore(block, prev);
            attach(prev); attach(block);
            refresh();
        } else if (e.target.closest('[data-faq-down]') && block.nextElementSibling) {
            const next = block.nextElementSibling;
            detach(block); detach(next);
            list.insertBefore(next, block);
            attach(next); attach(block);
            refresh();
        }
    });

    // number the inputs in on-screen order so validation messages and the saved order match what the user sees
    form.addEventListener('submit', () => {
        items().forEach((el, i) => el.querySelectorAll('[name^="faqs["]').forEach(input => {
            input.name = input.name.replace(/^faqs\[[^\]]*\]/, 'faqs[' + i + ']');
        }));
    }, true);

    refresh();
})();
</script>
@endpush
