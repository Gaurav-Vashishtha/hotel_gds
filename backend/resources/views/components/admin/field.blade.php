{{-- Generic labelled form control used by every custom form. --}}
@props([
    'name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'help' => null,
    'options' => [], 'placeholder' => null, 'span' => null, 'rows' => 3, 'searchable' => null, 'id' => null,
])
@php
    $id = $id ?: 'f_'.preg_replace('/[^A-Za-z0-9_]/', '_', $name);
    $errKey = preg_replace('/\[(.*?)\]/', '.$1', str_replace('[]', '', $name));
    $hasError = $errors->has($errKey);
    $val = old($errKey, $value);
    $cls = 'input'.($hasError ? ' input-error' : '');
    $searchable ??= is_array($options) && count($options) > 15;
@endphp
<div {{ $attributes->except(['step', 'min', 'max', 'maxlength', 'readonly', 'pattern', 'autocomplete'])->merge(['class' => $span ?? '']) }}>
    @if($label && $type !== 'checkbox')
        <label for="{{ $id }}" class="label">{{ $label }} @if($required)<span class="text-rose-500" title="Required">*</span>@endif</label>
    @endif

    @switch($type)
        @case('textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="{{ $cls }}" placeholder="{{ $placeholder }}" @required($required)>{{ $val }}</textarea>
            @break
        @case('rich')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="{{ $cls }} rich-editor" data-label="{{ $label }}" @required($required)>{{ $val }}</textarea>
            @break
        @case('select')
            <select id="{{ $id }}" name="{{ $name }}" class="{{ $cls }}" @required($required) @if($searchable) data-searchable @endif>
                <option value="">{{ $placeholder ?? '— Select —' }}</option>
                @foreach($options as $k => $l)
                    <option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $l }}</option>
                @endforeach
            </select>
            @break
        @case('checkbox')
            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none py-1">
                <input type="hidden" name="{{ $name }}" value="0">
                <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" class="peer sr-only" @checked((string) $val === '1' || $val === true)>
                <span class="relative h-5 w-9 rounded-full bg-slate-300 transition peer-checked:bg-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-4"></span>
                <span class="text-sm text-slate-700">{{ $label }}</span>
            </label>
            @break
        @default
            <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" value="{{ $val }}" class="{{ $cls }}" placeholder="{{ $placeholder }}" @required($required) {{ $attributes->only(['step', 'min', 'max', 'maxlength', 'readonly', 'pattern', 'autocomplete']) }}>
    @endswitch

    @if($hasError)
        <p class="error-text">{{ $errors->first($errKey) }}</p>
    @elseif($help)
        <p class="help">{{ $help }}</p>
    @endif
</div>
