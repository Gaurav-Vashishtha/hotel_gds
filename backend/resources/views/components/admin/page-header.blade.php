@props(['title', 'subtitle' => null, 'breadcrumbs' => []])
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if($breadcrumbs)
            <nav class="mb-1.5 flex flex-wrap items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-brand-600">Dashboard</a>
                @foreach($breadcrumbs as $label => $url)
                    <x-admin.icon name="chevron-right" class="w-3 h-3 text-slate-400"/>
                    @if($url && !$loop->last)
                        <a href="{{ $url }}" class="hover:text-brand-600 truncate max-w-[220px]">{{ $label }}</a>
                    @else
                        <span class="text-slate-700 font-medium truncate max-w-[260px]">{{ $label }}</span>
                    @endif
                @endforeach
            </nav>
        @endif
        <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
        @if($subtitle)<p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>@endif
    </div>
    @if(trim($slot) !== '')
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
