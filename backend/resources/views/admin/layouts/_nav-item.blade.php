<a href="{{ $item['url'] }}" data-nav-item class="nav-link {{ $item['active'] ? 'is-active' : '' }}" @if($item['active']) aria-current="page" @endif>
    <x-admin.icon :name="$item['icon']" class="w-4 h-4 flex-shrink-0 {{ $item['active'] ? 'opacity-100' : 'opacity-60' }}"/>
    <span class="flex-1 truncate">{{ $item['label'] }}</span>
    @if(!empty($item['badge']))
        <span class="rounded-full bg-amber-400/90 px-1.5 text-[10px] font-bold text-slate-900">{{ $item['badge'] }}</span>
    @endif
</a>
