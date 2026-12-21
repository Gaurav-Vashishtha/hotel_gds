@props(['active' => true, 'on' => 'Active', 'off' => 'Inactive'])
<span {{ $attributes->merge(['class' => 'badge '.($active ? 'badge-green' : 'badge-slate')]) }}>
    <span class="w-1.5 h-1.5 rounded-full {{ $active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $active ? $on : $off }}
</span>
