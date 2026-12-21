@php
    /** @var \App\Admin\Crud\Field $field */
    $name = $field->name;
    $id = 'f_'.$name;
    $value = $field->formValue($record, $ctx);
    $hasError = $errors->has($name) || $errors->has($name.'.*');
    $cls = 'input'.($hasError ? ' input-error' : '');
    $span = match ($field->get('span', in_array($field->type, ['rich', 'textarea', 'multiselect', 'image', 'file'], true) ? 'full' : 1)) {
        'full' => 'sm:col-span-2 lg:col-span-3',
        2 => 'sm:col-span-2',
        default => '',
    };
    $required = $field->required && !($mode === 'edit' && in_array($field->type, ['image', 'file', 'password'], true));
    $max = \App\Support\Admin\TableSchema::maxLength($field->resource->table, $field->col);
@endphp
<div class="{{ $span }}">
    @if($field->type !== 'checkbox' && $field->type !== 'hidden')
        <label for="{{ $id }}" class="label">{{ $field->label }} @if($required)<span class="text-rose-500" title="Required">*</span>@endif</label>
    @endif

    @switch($field->type)
        @case('hidden')
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @break
        @case('textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $field->get('rows', 3) }}" class="{{ $cls }}" @required($required) @if($max) maxlength="{{ $max }}" @endif placeholder="{{ $field->get('placeholder') }}">{{ $value }}</textarea>
            @break
        @case('rich')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="6" class="{{ $cls }} rich-editor" data-label="{{ $field->label }}" data-editor-height="{{ $field->get('height', 280) }}" @required($required)>{{ $value }}</textarea>
            @break
        @case('select')
            @php
                $opts = $field->options($ctx, $record);
                $dep = $field->get('depends');
                // keep the stored value visible even when it is no longer among the offered options
                if ($record && (string) $value !== '' && (string) $value !== '0' && !array_key_exists((string) $value, $opts)) {
                    $alias = $field->get('display_col');
                    $opts = [(string) $value => ($alias && !empty($record->{$alias}) ? $record->{$alias} : '#'.$value).' (current value)'] + $opts;
                }
            @endphp
            <select id="{{ $id }}" name="{{ $name }}" class="{{ $cls }}" @required($required) @if(count($opts) > 15 || $field->get('searchable_select')) data-searchable @endif
                    @if($dep) data-depends="f_{{ $dep['field'] }}" data-source="{{ $field->resource->url('options', $ctx, null, ['field' => $field->name]) }}&parent=__ID__" @endif>
                @if($field->get('placeholder', true) !== false)<option value="">{{ is_string($field->get('placeholder')) ? $field->get('placeholder') : '— Select '.strtolower($field->label).' —' }}</option>@endif
                @foreach($opts as $k => $l)
                    <option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $l }}</option>
                @endforeach
            </select>
            @break
        @case('radio')
            <div class="flex flex-wrap gap-2 pt-0.5" role="radiogroup">
                @foreach($field->options($ctx, $record) as $k => $l)
                    <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="radio" name="{{ $name }}" value="{{ $k }}" class="text-brand-600 focus:ring-brand-500" @checked((string) $value === (string) $k)> {{ $l }}
                    </label>
                @endforeach
            </div>
            @break
        @case('multiselect')
            @php
                $opts = $field->options($ctx, $record);
                $sel = array_map('strval', (array) $value);
                foreach ($sel as $v) {
                    if (!array_key_exists($v, $opts)) { $opts[$v] = '#'.$v.' (current value)'; }
                }
            @endphp
            <input type="hidden" name="{{ $name }}[]" value="">{{-- marks the list as submitted even when nothing is ticked --}}
            <div class="rounded-xl border {{ $hasError ? 'border-rose-400' : 'border-slate-300' }} bg-white" data-checklist>
                @if(count($opts) > 8)
                    <div class="border-b border-slate-100 p-2 flex items-center gap-2">
                        <input type="search" placeholder="Filter options…" class="input py-1.5 text-xs" data-checklist-filter aria-label="Filter {{ $field->label }}">
                        <span class="text-xs text-slate-500 whitespace-nowrap"><span data-checklist-count>{{ count($sel) }}</span> selected</span>
                    </div>
                @endif
                <div class="max-h-56 overflow-y-auto p-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-1">
                    @forelse($opts as $k => $l)
                        <label class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50 cursor-pointer" data-checklist-item>
                            <input type="checkbox" name="{{ $name }}[]" value="{{ $k }}" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(in_array((string) $k, $sel, true))>
                            <span class="truncate">{{ $l }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-400 p-2">No options available.</p>
                    @endforelse
                </div>
            </div>
            @break
        @case('checkbox')
            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none pt-6">
                <input type="hidden" name="{{ $name }}" value="0">
                <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" class="peer sr-only" @checked($value)>
                <span class="relative h-5 w-9 rounded-full bg-slate-300 transition peer-checked:bg-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-4"></span>
                <span class="text-sm font-medium text-slate-700">{{ $field->label }}</span>
            </label>
            @break
        @case('image')
        @case('file')
            @php $current = $record->{$field->col} ?? ''; @endphp
            <div class="flex flex-col sm:flex-row gap-4 items-start">
                @if($field->type === 'image')
                    <div data-preview-wrap class="{{ $current ? '' : 'hidden' }} flex-shrink-0">
                        <img id="{{ $id }}_preview" src="{{ $current ? \App\Admin\Crud\Field::fileUrl($current, $field->get('legacy_folder')) : '' }}" alt="Current {{ strtolower($field->label) }}"
                             class="h-28 w-40 object-cover rounded-xl border border-slate-200 bg-slate-50" onerror="this.onerror=null;this.classList.add('opacity-40');this.alt='Image file not found on this server';">
                    </div>
                @endif
                <div class="flex-1 w-full space-y-2">
                    <input type="file" id="{{ $id }}" name="{{ $name }}" @if($field->type === 'image') accept="image/*" data-preview="{{ $id }}_preview" @endif @required($required)
                           class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100">
                    @if($current)
                        <p class="help">Current file: <span class="font-mono">{{ basename($current) }}</span>. Leave empty to keep it.</p>
                        @if(!$field->required)
                            <label class="inline-flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="{{ $name }}_remove" value="1" class="rounded border-slate-300 text-rose-600"> Remove current file</label>
                        @endif
                    @else
                        <p class="help">{{ $field->type === 'image' ? 'JPG, PNG, GIF or WEBP, up to '.round($field->get('max_kb', 4096) / 1024).' MB.' : 'Max '.round($field->get('max_kb', 8192) / 1024).' MB.' }}</p>
                    @endif
                </div>
            </div>
            @break
        @case('password')
            <input type="password" id="{{ $id }}" name="{{ $name }}" class="{{ $cls }}" autocomplete="new-password" @required($required) placeholder="{{ $mode === 'edit' ? 'Leave blank to keep the current password' : '' }}">
            @break
        @default
            @php
                $htmlType = match ($field->type) { 'number', 'decimal' => 'number', 'email' => 'email', 'url' => 'url', 'tel' => 'tel', 'date' => 'date', 'time' => 'time', 'color' => 'color', default => 'text' };
            @endphp
            <input type="{{ $htmlType }}" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" class="{{ $cls }}" @required($required)
                   @if($field->type === 'decimal') step="{{ $field->get('step', '0.01') }}" @endif
                   @if($field->get('min') !== null) min="{{ $field->get('min') }}" @endif
                   @if($field->get('max') !== null) max="{{ $field->get('max') }}" @endif
                   @if($max && $htmlType === 'text') maxlength="{{ $max }}" @endif
                   @if($field->get('readonly_edit') && $mode === 'edit') readonly @endif
                   placeholder="{{ $field->get('placeholder') }}">
    @endswitch

    @if($errors->has($name))
        <p class="error-text">{{ $errors->first($name) }}</p>
    @elseif($errors->has($name.'.*'))
        <p class="error-text">{{ $errors->first($name.'.*') }}</p>
    @elseif($help = $field->get('help'))
        <p class="help">{{ $help }}</p>
    @endif
</div>
