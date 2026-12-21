@extends('admin.layouts.app')
@php
    use App\Http\Controllers\Admin\LoginAccountController as L;
    $editing = (bool) $login;
    $v = fn (string $col, $default = '') => $login->{$col} ?? $default;
    $title = $editing ? 'Edit login' : 'New hotel login';
    $scope = old('scope', $editing ? ((int) $v('fld_hotelid') > 0 ? 'hotel' : 'group') : 'hotel');
    $hotelId = old('hotel_id', (int) $v('fld_hotelid') ?: '');
    $hotelName = $hotelId ? \Illuminate\Support\Facades\DB::table('tbl_hotel_info')->where('fld_id', (int) $hotelId)->value('fld_hotelname') : '';
    $postedPerms = old('perms');
@endphp
@section('title', $title)
@section('page_title', $title)

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit login “'.$login->fld_login_id.'”' : 'New hotel login'"
        :subtitle="$editing ? 'Leave the password empty to keep the current one.' : 'Create an extranet account for one hotel or for every hotel in a parent chain.'"
        :breadcrumbs="['Hotel logins' => route('admin.hotel-logins.index'), ($editing ? 'Edit' : 'New') => null]"/>

    <form method="POST" action="{{ $editing ? route('admin.hotel-logins.update', $login->fld_id) : route('admin.hotel-logins.store') }}" class="mt-6 space-y-6" novalidate autocomplete="off">
        @csrf
        @if($editing) @method('PUT') @endif

        @if($isOwn)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                This is the account you are signed in with. You can change its contact details and password; scope, status and module access can only be changed by a super admin.
            </div>
        @endif

        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Account</h2></div>
            <div class="card-body grid gap-4 md:grid-cols-2">
                <x-admin.field name="login_id" label="Login ID" :value="$v('fld_login_id')" required maxlength="200" help="Used to sign in. No spaces." autocomplete="off"/>
                <x-admin.field name="email" label="E-mail" type="email" :value="$v('fld_email')" required maxlength="350"/>
                <x-admin.field name="name" label="Contact name" :value="$v('fld_name')" maxlength="255"/>
                <x-admin.field name="mobile" label="Mobile" :value="$v('fld_mobile')" maxlength="20"/>
                <x-admin.field name="password" :label="$editing ? 'New password' : 'Password'" type="password" :required="!$editing" help="6–30 characters." autocomplete="new-password"/>
                <x-admin.field name="password_confirmation" label="Confirm password" type="password" :required="!$editing" autocomplete="new-password"/>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Scope</h2></div>
            <div class="card-body space-y-4">
                @if($isOwn)
                    <p class="text-sm text-slate-700">
                        @if($scope === 'hotel') Single hotel: <strong>{{ $login->fld_hotelname ?: '#'.$login->fld_hotelid }}</strong>
                        @else Parent chain: <strong>{{ $login->parent_name ?: '#'.$login->fld_parent_id }}</strong> @endif
                    </p>
                @else
                    <fieldset>
                        <legend class="label">This login manages</legend>
                        <div class="flex flex-wrap gap-x-6 gap-y-2 pt-1">
                            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="radio" name="scope" value="hotel" class="text-brand-600" @checked($scope === 'hotel') data-scope> One hotel (independent)</label>
                            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="radio" name="scope" value="group" class="text-brand-600" @checked($scope === 'group') data-scope> Every hotel in a parent chain (group)</label>
                        </div>
                        @error('scope')<p class="error-text">{{ $message }}</p>@enderror
                    </fieldset>

                    <div data-scope-pane="hotel" class="max-w-xl {{ $scope === 'hotel' ? '' : 'hidden' }}">
                        <label for="loginHotel" class="label">Hotel <span class="text-rose-500">*</span></label>
                        @if($ownHotels !== null)
                            <select id="loginHotel" name="hotel_id" class="input @error('hotel_id') input-error @enderror" @if(count($ownHotels) > 15) data-searchable @endif>
                                <option value="">— Select hotel —</option>
                                @foreach($ownHotels as $hid => $hn)<option value="{{ $hid }}" @selected((string) $hotelId === (string) $hid)>{{ $hn }}</option>@endforeach
                            </select>
                        @else
                            <div class="relative">
                                <input type="hidden" name="hotel_id" id="loginHotel" value="{{ $hotelId }}">
                                <input type="text" id="loginHotelSearch" value="{{ $hotelName }}" placeholder="Type a hotel name or ID…" autocomplete="off" class="input @error('hotel_id') input-error @enderror" role="combobox" aria-expanded="false" aria-controls="loginHotelList">
                                <ul id="loginHotelList" class="hidden absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-slate-200 bg-white py-1 text-sm shadow-lg" role="listbox"></ul>
                            </div>
                            <p class="help">Search by name or enter the hotel ID.</p>
                        @endif
                        @error('hotel_id')<p class="error-text">{{ $message }}</p>@enderror
                    </div>

                    <div data-scope-pane="group" class="max-w-xl {{ $scope === 'group' ? '' : 'hidden' }}">
                        <x-admin.field name="parent_id" label="Parent chain" type="select" :options="$parents" :value="old('parent_id', (int) $v('fld_parent_id') ?: (count($parents) === 1 ? array_key_first($parents) : ''))" required placeholder="— Select chain —"/>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-slate-900">Module access</h2>
                @unless($isOwn)
                    <span class="flex gap-1"><button type="button" class="btn btn-sm btn-ghost" data-perms="all">All</button><button type="button" class="btn btn-sm btn-ghost" data-perms="none">None</button></span>
                @endunless
            </div>
            <div class="card-body space-y-4">
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3" id="permGrid">
                    @foreach(L::PERMISSION_LABELS as $key => $label)
                        @php
                            $canGrant = !$isOwn && in_array($key, $grantable, true);
                            $checked = is_array($postedPerms) && $canGrant ? in_array($key, $postedPerms, true) : $current[$key];
                        @endphp
                        <label class="flex items-center gap-2.5 rounded-xl border px-3 py-2 text-sm {{ $canGrant ? 'border-slate-200 bg-white cursor-pointer hover:border-brand-300' : 'border-slate-100 bg-slate-50 text-slate-400' }}"
                               @unless($canGrant) title="{{ $isOwn ? 'You cannot change your own access.' : 'You do not have this module yourself, so you cannot change it.' }}" @endunless>
                            <input type="checkbox" name="perms[]" value="{{ $key }}" class="rounded border-slate-300 text-brand-600" @checked($checked) @disabled(!$canGrant)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('perms.*')<p class="error-text">{{ $message }}</p>@enderror
                @unless($isOwn)
                    <div class="flex flex-wrap gap-6 border-t border-slate-100 pt-4">
                        @if(\App\Support\AdminAuth::hasPermission('cms'))
                            <x-admin.field name="cms" label="Can edit CMS / SEO meta tags" type="checkbox" :value="(string) old('cms', $editing ? ($v('fld_cms') === '1' ? '1' : '0') : '1')"/>
                        @endif
                        <x-admin.field name="status" label="Active (can sign in)" type="checkbox" :value="(string) old('status', $editing ? ($v('fld_status') === '1' ? '1' : '0') : '1')"/>
                    </div>
                @endunless
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.hotel-logins.index') }}" class="btn btn-secondary">Cancel</a>
            <button class="btn btn-primary"><x-admin.icon name="check"/>{{ $editing ? 'Save changes' : 'Create login' }}</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('[data-scope]').forEach(r => r.addEventListener('change', () => {
        document.querySelectorAll('[data-scope-pane]').forEach(p => p.classList.toggle('hidden', p.dataset.scopePane !== r.value));
    }));
    document.querySelectorAll('[data-perms]').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('#permGrid input:not(:disabled)').forEach(c => c.checked = b.dataset.perms === 'all');
    }));

    const search = document.getElementById('loginHotelSearch');
    if (!search) return;
    const hidden = document.getElementById('loginHotel');
    const list = document.getElementById('loginHotelList');
    const url = @json(route('admin.ajax.hotels'));
    let t;
    const close = () => { list.classList.add('hidden'); search.setAttribute('aria-expanded', 'false'); };
    search.addEventListener('input', () => {
        hidden.value = '';
        clearTimeout(t);
        const q = search.value.trim();
        if (q.length < 2 && !/^\d+$/.test(q)) { close(); return; }
        t = setTimeout(async () => {
            try {
                const data = await (await fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })).json();
                list.innerHTML = '';
                if (!data.length) list.innerHTML = '<li class="px-3 py-2 text-slate-400">No hotels found</li>';
                data.forEach(h => {
                    const li = document.createElement('li');
                    li.className = 'px-3 py-1.5 cursor-pointer hover:bg-brand-50';
                    li.setAttribute('role', 'option');
                    li.textContent = h.fld_hotelname + ' (#' + h.fld_id + ')' + (String(h.fld_status) === '1' ? '' : ' – inactive');
                    li.onmousedown = e => { e.preventDefault(); hidden.value = h.fld_id; search.value = h.fld_hotelname; close(); };
                    list.appendChild(li);
                });
                list.classList.remove('hidden'); search.setAttribute('aria-expanded', 'true');
            } catch (e) { Admin.toast('Hotel search failed.', 'error'); }
        }, 250);
    });
    search.addEventListener('blur', () => setTimeout(close, 150));
})();
</script>
@endpush
