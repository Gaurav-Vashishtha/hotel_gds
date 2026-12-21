@php
    [$input] = \App\Http\Controllers\Admin\HotelWorkspaceController::LINE_CHECK_TYPES[$type];
    $sel = array_map('strval', (array) old($input, $checked[$type] ?? []));
    $cols = $cols ?? 3;
@endphp
<input type="hidden" name="{{ $input }}[]" value="">
<div class="grid grid-cols-1 {{ $cols > 1 ? 'sm:grid-cols-2 lg:grid-cols-'.$cols : '' }} gap-1.5">
    @foreach($lists->get($type, []) as $item)
        <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-2.5 py-1.5 text-sm cursor-pointer hover:bg-slate-50 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50">
            <input type="checkbox" name="{{ $input }}[]" value="{{ $item->fld_id }}" class="rounded border-slate-300 text-brand-600" @checked(in_array((string) $item->fld_id, $sel, true))>
            <span class="truncate">{{ $item->fld_name }}</span>
        </label>
    @endforeach
</div>
