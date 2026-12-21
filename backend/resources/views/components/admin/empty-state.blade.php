@props(['title' => 'No records found', 'text' => null, 'icon' => 'inbox', 'filtered' => false, 'resetUrl' => null])
<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-4"><x-admin.icon :name="$filtered ? 'search' : $icon" class="w-7 h-7"/></div>
    <h3 class="text-sm font-semibold text-slate-900">{{ $filtered ? 'No results match your filters' : $title }}</h3>
    <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $filtered ? 'Try a different keyword or clear the filters.' : ($text ?? 'Records you add will appear here.') }}</p>
    <div class="mt-5 flex gap-2">
        @if($filtered && $resetUrl)<a href="{{ $resetUrl }}" class="btn btn-secondary">Clear filters</a>@endif
        {{ $slot }}
    </div>
</div>
