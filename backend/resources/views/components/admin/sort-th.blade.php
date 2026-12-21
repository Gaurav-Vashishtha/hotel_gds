@props(['key', 'label', 'sort' => null, 'dir' => 'desc', 'class' => ''])
@php
    $isActive = $sort === $key;
    $nextDir = $isActive && $dir === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $key, 'dir' => $nextDir, 'page' => null]);
@endphp
<th class="{{ $class }}" @if($isActive) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ $url }}" class="group inline-flex items-center gap-1 hover:text-slate-800 {{ $isActive ? 'text-slate-800' : '' }}">
        {{ $label }}
        <x-admin.icon :name="$isActive ? ($dir === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrows-up-down'" class="w-3 h-3 {{ $isActive ? '' : 'opacity-0 group-hover:opacity-60' }}"/>
    </a>
</th>
