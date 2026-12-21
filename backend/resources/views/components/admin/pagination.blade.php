@props(['paginator', 'label' => 'records'])
@php
    $perPage = $paginator->perPage();
    $options = \App\Support\Admin\ListQuery::PER_PAGE_OPTIONS;
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $window = collect(range(max(1, $current - 2), min($last, $current + 2)));
@endphp
<div class="flex flex-col-reverse gap-3 border-t border-slate-100 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex flex-wrap items-center gap-3 text-sm text-slate-500">
        <span>
            @if($paginator->total())
                Showing <span class="font-semibold text-slate-800">{{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }}</span>
                of <span class="font-semibold text-slate-800">{{ number_format($paginator->total()) }}</span> {{ $label }}
            @else
                0 {{ $label }}
            @endif
        </span>
        <form method="GET" class="flex items-center gap-1.5">
            @foreach(request()->except(['per_page', 'page']) as $k => $v)
                @if(is_array($v))
                    @foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
                @else
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endif
            @endforeach
            <label for="perPage" class="text-xs">Rows</label>
            <select id="perPage" name="per_page" data-autosubmit class="rounded-lg border border-slate-300 py-1 pl-2 pr-7 text-xs focus:border-brand-500 focus:outline-none">
                @foreach($options as $o)<option value="{{ $o }}" @selected($o == $perPage)>{{ $o }}</option>@endforeach
            </select>
        </form>
    </div>
    @if($last > 1)
        <nav class="flex items-center gap-1" aria-label="Pagination">
            <a href="{{ $paginator->previousPageUrl() ?? '#' }}" class="icon-btn {{ $paginator->onFirstPage() ? 'pointer-events-none opacity-40' : '' }}" aria-label="Previous page"><x-admin.icon name="chevron-left"/></a>
            @if($window->first() > 1)
                <a href="{{ $paginator->url(1) }}" class="icon-btn text-sm">1</a>
                @if($window->first() > 2)<span class="px-1 text-slate-400">…</span>@endif
            @endif
            @foreach($window as $p)
                <a href="{{ $paginator->url($p) }}" class="icon-btn text-sm {{ $p === $current ? 'bg-brand-600 text-white hover:bg-brand-600 hover:text-white' : '' }}" @if($p === $current) aria-current="page" @endif>{{ $p }}</a>
            @endforeach
            @if($window->last() < $last)
                @if($window->last() < $last - 1)<span class="px-1 text-slate-400">…</span>@endif
                <a href="{{ $paginator->url($last) }}" class="icon-btn text-sm">{{ $last }}</a>
            @endif
            <a href="{{ $paginator->nextPageUrl() ?? '#' }}" class="icon-btn {{ $paginator->hasMorePages() ? '' : 'pointer-events-none opacity-40' }}" aria-label="Next page"><x-admin.icon name="chevron-right"/></a>
            <span class="ml-2 hidden text-xs text-slate-500 md:inline">Page {{ $current }} of {{ $last }}</span>
        </nav>
    @endif
</div>
