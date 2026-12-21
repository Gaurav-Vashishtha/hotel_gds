{{-- One FAQ block. $key is the array key used in input names; $faq = ['id', 'question', 'answer', 'status']. --}}
<div class="card" data-faq-item>
    <div class="card-header flex flex-wrap items-center justify-between gap-2">
        <h2 class="card-title">FAQ <span data-faq-number>#{{ is_numeric($key) ? $key + 1 : '' }}</span></h2>
        <div class="flex flex-wrap items-center gap-2">
            <x-admin.field :name="'faqs['.$key.'][status]'" type="checkbox" label="Show on website" :value="(string) ($faq['status'] ?? '1')"/>
            <button type="button" class="btn btn-sm btn-ghost" data-faq-up title="Move up" aria-label="Move FAQ up">↑</button>
            <button type="button" class="btn btn-sm btn-ghost" data-faq-down title="Move down" aria-label="Move FAQ down">↓</button>
            <button type="button" class="btn btn-sm btn-danger" data-faq-remove><x-admin.icon name="trash"/>Remove</button>
        </div>
    </div>
    <div class="card-body grid grid-cols-1 gap-4">
        <input type="hidden" name="faqs[{{ $key }}][id]" value="{{ $faq['id'] ?? '' }}">
        <x-admin.field :name="'faqs['.$key.'][question]'" label="Question" type="rich" :required="true" :value="$faq['question'] ?? ''" data-editor-height="160"/>
        <x-admin.field :name="'faqs['.$key.'][answer]'" label="Answer" type="rich" :required="true" :value="$faq['answer'] ?? ''"/>
    </div>
</div>
