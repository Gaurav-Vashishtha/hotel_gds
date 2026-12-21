@extends('admin.layouts.app')
@php
    use App\Admin\Crud\Field;
    use App\Http\Controllers\Admin\LoginAccountController as L;
    $editing = (bool) $agent;
    $v = fn (string $col, $default = '') => $agent->{$col} ?? $default;
    $title = $editing ? 'Edit travel agent' : 'New travel agent';
    $hasBank = $editing && collect(range(1, 3))->contains(fn ($n) => collect(array_keys(L::BANK_FIELDS))->contains(fn ($f) => filled($v("fld_{$f}{$n}"))));
@endphp
@section('title', $title)
@section('page_title', $title)

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.($agent->fld_compname ?: $agent->fld_login_id) : 'New travel agent'"
        :subtitle="$editing ? 'Leave the password empty to keep the current one.' : 'Creates the agent profile and a website login using the e-mail address.'"
        :breadcrumbs="$editing ? ['Travel agents' => route('admin.agent-logins.index'), ($agent->fld_compname ?: '#'.$agent->fld_id) => route('admin.agent-logins.show', $agent->fld_id), 'Edit' => null] : ['Travel agents' => route('admin.agent-logins.index'), 'New' => null]"/>

    @if($editing && !$agent->detail_id)
        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">This login has no agent profile yet. Saving the form creates one.</div>
    @endif

    <form method="POST" action="{{ $editing ? route('admin.agent-logins.update', $agent->fld_id) : route('admin.agent-logins.store') }}" enctype="multipart/form-data" class="mt-6 space-y-6" novalidate autocomplete="off">
        @csrf
        @if($editing) @method('PUT') @endif

        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Login</h2></div>
            <div class="card-body grid gap-4 md:grid-cols-3">
                <x-admin.field name="email" label="E-mail (login ID)" type="email" :value="$v('fld_login_id')" required maxlength="100"/>
                <x-admin.field name="password" :label="$editing ? 'New password' : 'Password'" type="password" :required="!$editing" help="6–30 characters." autocomplete="new-password"/>
                <x-admin.field name="password_confirmation" label="Confirm password" type="password" :required="!$editing" autocomplete="new-password"/>
                <x-admin.field name="status" label="Active (can sign in)" type="checkbox" :value="(string) old('status', $editing ? ($v('fld_status') === '1' ? '1' : '0') : '1')"/>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Agency & contact</h2></div>
            <div class="card-body grid gap-4 md:grid-cols-3">
                <x-admin.field name="compname" label="Company name" :value="$v('fld_compname')" required maxlength="255"/>
                <x-admin.field name="name" label="First name" :value="$v('fld_name')" required maxlength="100"/>
                <x-admin.field name="lname" label="Last name" :value="$v('fld_lname')" maxlength="100"/>
                <x-admin.field name="mobile" label="Mobile" :value="$v('fld_mobile')" required maxlength="20"/>
                <x-admin.field name="altmobile" label="Alternate mobile" :value="$v('fld_altmobile')" maxlength="20"/>
                <x-admin.field name="altemail" label="Alternate e-mail" type="email" :value="$v('fld_altemail')" maxlength="100"/>
                <x-admin.field name="tele" label="Telephone" :value="$v('fld_tele')" maxlength="50"/>
                <x-admin.field name="fax" label="Fax" :value="$v('fld_fax')" maxlength="50"/>
                <x-admin.field name="pan" label="PAN / tax no." :value="$v('fld_pan')" maxlength="100"/>
                <x-admin.field name="address" label="Address" type="textarea" :value="$v('fld_address')" required rows="2" span="md:col-span-3"/>
                <x-admin.field name="country" id="agCountry" label="Country" type="select" :options="$countries" :value="(string) $v('fld_country')" required placeholder="— Select country —"/>
                <x-admin.field name="state" id="agState" label="State" type="select" :options="$states" :value="(string) $v('fld_state')" required placeholder="— Select state —" :searchable="false"/>
                <x-admin.field name="city" id="agCity" label="City" type="select" :options="$cities" :value="(string) $v('fld_city')" required placeholder="— Select city —" :searchable="false"/>
                <x-admin.field name="zipcode" label="Postcode" :value="$v('fld_zipcode')" maxlength="20"/>
                <x-admin.field name="paypal" label="PayPal" :value="$v('fld_paypal')" maxlength="100"/>
                <x-admin.field name="skype" label="Skype" :value="$v('fld_skype')" maxlength="100"/>
                <x-admin.field name="message" label="Notes" type="textarea" :value="$v('fld_message')" rows="3" span="md:col-span-3"/>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Photo & logo</h2></div>
            <div class="card-body grid gap-6 md:grid-cols-2">
                @foreach([['photo', 'Agent photo', 'fld_photo', 'agent_photo', 'remove_photo'], ['logo', 'Agency logo', 'fld_logo', 'agent_logo', 'remove_logo']] as [$input, $label, $col, $folder, $remove])
                    @php $cur = $v($col); @endphp
                    <div>
                        <label for="f_{{ $input }}" class="label">{{ $label }}</label>
                        <div class="flex items-start gap-4">
                            <div data-preview-wrap class="{{ $cur ? '' : 'hidden' }} flex-shrink-0">
                                <img id="prev_{{ $input }}" src="{{ $cur ? Field::fileUrl($cur, $folder) : '' }}" alt="{{ $label }} preview" class="h-20 w-20 rounded-lg border border-slate-200 bg-slate-50 object-contain">
                            </div>
                            <div class="flex-1 space-y-2">
                                <input type="file" id="f_{{ $input }}" name="{{ $input }}" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="prev_{{ $input }}" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-slate-200">
                                <p class="help">JPG, PNG, GIF or WebP, max 2 MB.{{ $cur ? ' Leave empty to keep the current image.' : '' }}</p>
                                @if($cur)<label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="{{ $remove }}" value="1" class="rounded border-slate-300"> Remove current image</label>@endif
                                @error($input)<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <details class="card group" @if($hasBank || $errors->has('bank.*')) open @endif>
            <summary class="card-header cursor-pointer list-none">
                <h2 class="text-sm font-semibold text-slate-900">Bank accounts <span class="font-normal text-slate-500">(optional, up to 3)</span></h2>
                <x-admin.icon name="chevrons" class="w-4 h-4 text-slate-400"/>
            </summary>
            <div class="card-body space-y-6">
                @foreach(range(1, 3) as $n)
                    <fieldset class="grid gap-4 md:grid-cols-4">
                        <legend class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Account {{ $n }}</legend>
                        @foreach(L::BANK_FIELDS as $f => $label)
                            <x-admin.field name="bank[{{ $n }}][{{ $f }}]" :label="$label" :value="$v('fld_'.$f.$n)" :maxlength="$f === 'branchaddress' ? 255 : 100"/>
                        @endforeach
                    </fieldset>
                @endforeach
            </div>
        </details>

        <div class="flex justify-end gap-2">
            <a href="{{ $editing ? route('admin.agent-logins.show', $agent->fld_id) : route('admin.agent-logins.index') }}" class="btn btn-secondary">Cancel</a>
            <button class="btn btn-primary"><x-admin.icon name="check"/>{{ $editing ? 'Save changes' : 'Create agent' }}</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const base = @json(url('/admin/ajax/geo'));
    const country = document.getElementById('agCountry'), state = document.getElementById('agState'), city = document.getElementById('agCity');
    const fill = async (select, type, parent) => {
        select.length = 1;
        if (!parent) return;
        try {
            const data = await (await fetch(base + '/' + type + '/' + encodeURIComponent(parent), { headers: { Accept: 'application/json' } })).json();
            data.forEach(o => select.add(new Option(o.label, o.id)));
        } catch (e) { Admin.toast('Could not load the list.', 'error'); }
    };
    country.addEventListener('change', () => { city.length = 1; fill(state, 'states', country.value); });
    state.addEventListener('change', () => fill(city, 'cities', state.value));
})();
</script>
@endpush
