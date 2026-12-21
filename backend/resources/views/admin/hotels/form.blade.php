@extends('admin.layouts.app')
@php
    use App\Admin\Crud\Field;
    $editing = (bool) $hotel;
    $v = fn (string $col, $default = '') => $hotel->{$col} ?? $default;
    $title = $editing ? 'Edit hotel' : 'Add hotel';
    $back = request('_back');
    $cancelUrl = $back && str_starts_with($back, url('/admin')) ? $back : ($editing ? route('admin.hotels.show', $hotel->fld_id) : route('admin.hotels.index'));
    $typeOptions = $hotelTypes->mapWithKeys(fn ($t) => [(int) $t->fld_id => trim($t->fld_name).((int) $t->fld_status === 1 ? '' : ' (inactive)')]);
    $parentVal = (string) old('parent_hotel_type', (string) (int) $v('fld_parentid', 0));
@endphp
@section('title', $title)
@section('page_title', $title)

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.$hotel->fld_hotelname : 'Add hotel'"
        :subtitle="$editing ? 'Changes are saved to the hotel profile only; rooms, rates and content are edited in the hotel workspace.' : 'Create the hotel profile. Default page content and meta rows are created automatically.'"
        :breadcrumbs="$editing ? ['Hotels' => route('admin.hotels.index'), $hotel->fld_hotelname => route('admin.hotels.show', $hotel->fld_id), 'Edit' => null] : ['Hotels' => route('admin.hotels.index'), 'Add' => null]"/>

    <form method="POST" action="{{ $editing ? route('admin.hotels.update', $hotel->fld_id) : route('admin.hotels.store') }}" enctype="multipart/form-data" class="mt-6 space-y-6" novalidate>
        @csrf
        @if($editing) @method('PUT') @endif
        @if($back)<input type="hidden" name="_back" value="{{ $back }}">@endif

        {{-- Basic --}}
        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Basic information</h2></div>
            <div class="card-body grid gap-4 md:grid-cols-3">
                <x-admin.field name="hotelname" label="Hotel name" :value="$v('fld_hotelname')" required span="md:col-span-2" maxlength="250"/>
                <x-admin.field name="hotelno" label="Hotel code / number" :value="$v('fld_hotel_number')" maxlength="250"/>
                <x-admin.field name="star_rating" label="Star rating" type="select" :options="$starOptions" :value="(string) (int) $v('fld_starrating', 0)" placeholder="— Select rating —" :searchable="false"/>
                @if($isSuper)
                    <x-admin.field name="parent_hotel_type" label="Parent hotel group" type="select" :options="['0' => '— Independent —'] + $parentHotels" :value="$parentVal" placeholder="— Independent —"/>
                    <x-admin.field name="seo_url" label="SEO URL" :value="$v('fld_seourl')" help="Leave blank to keep the current URL{{ $editing ? '' : ' (a URL is generated from the name)' }}." maxlength="250"/>
                @else
                    <div><span class="label">Parent hotel group</span><p class="input bg-slate-50 text-slate-600">{{ $parentHotels[$parentVal] ?? '— Independent —' }}</p></div>
                    <div><span class="label">SEO URL</span><p class="input bg-slate-50 font-mono text-slate-600">{{ $v('fld_seourl') ?: '—' }}</p><p class="help">Contact the portal team to change the URL.</p></div>
                @endif
                <div class="md:col-span-3">
                    <span class="label">Hotel types / categories</span>
                    <input type="hidden" name="hotel_type[]" value="">
                    <div class="grid max-h-44 grid-cols-2 gap-x-4 gap-y-1.5 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-3 lg:grid-cols-5">
                        @foreach($typeOptions as $tid => $tname)
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="hotel_type[]" value="{{ $tid }}" class="rounded border-slate-300 text-brand-600" @checked(in_array($tid, $selectedTypes, true))>
                                <span>{{ $tname }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('hotel_type.*')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- Location --}}
        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Address & location</h2></div>
            <div class="card-body grid gap-4 md:grid-cols-3">
                <x-admin.field name="country" label="Country" type="select" :options="$countries" :value="(string) $v('fld_country')" required placeholder="— Select country —"/>
                <x-admin.field name="state" label="State" type="select" :options="$states" :value="(string) $v('fld_state')" required placeholder="— Select state —"/>
                <x-admin.field name="city" id="citySelect" label="Primary city" type="select" :options="$cities" :value="(string) $primaryCityId" required placeholder="— Select city —"/>

                <x-admin.field name="zipcode" label="Zip code" :value="$v('fld_zipcode')" maxlength="20"/>
                <x-admin.field name="txt_latitude" label="Latitude" type="number" step="any" :value="$v('fld_latidute') ?: ''"/>
                <x-admin.field name="txt_logitude" label="Longitude" type="number" step="any" :value="$v('fld_longitude') ?: ''"/>

                <div class="md:col-span-3 grid gap-4 md:grid-cols-2 items-stretch">
                    <div>
                        <label for="locationSelect" class="label">Nearby locations / areas</label>
                        <input type="hidden" name="ar_location[]" value="">
                        <select name="ar_location[]" id="locationSelect" multiple class="input h-40 w-full">
                            @foreach($locations as $lid => $lname)
                                <option value="{{ $lid }}" @selected(in_array((int) $lid, $selectedLocations, true))>{{ $lname }}</option>
                            @endforeach
                        </select>
                        <p class="help" id="locationHelp">{{ $locations ? 'Hold Ctrl / ⌘ to select several.' : 'Choose a city to load its locations.' }}</p>
                    </div>
                    <div>
                        <label for="address" class="label">Address <span class="text-red-500">*</span></label>
                        <textarea name="address" id="address" maxlength="250" required class="input h-40 w-full resize-none">{{ $v('fld_address') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Contact --}}
        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Contact details</h2></div>
            <div class="card-body grid gap-4 md:grid-cols-3">
                <x-admin.field name="phone" label="Phone" :value="$v('fld_phone')" required maxlength="200"/>
                <x-admin.field name="mobile" label="Mobile" :value="$v('fld_mobile')" maxlength="200"/>
                <x-admin.field name="fax" label="Fax" :value="$v('fld_fax')" maxlength="200"/>
                <x-admin.field name="email" label="Email" :value="$v('fld_email')" required help="Separate several addresses with commas. The first one receives the extranet login." span="md:col-span-2" maxlength="200"/>
                <x-admin.field name="website" label="Website" :value="$v('fld_website')" maxlength="200"/>
            </div>
        </div>

        {{-- Commercial --}}
        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Commercial & visibility</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-admin.field name="txt_service" label="Service charge (%)" type="number" step="0.01" min="0" max="100" :value="$v('fld_service', 0)"/>
                <x-admin.field name="advdays" label="Advance booking days" type="number" min="0" :value="$v('fld_advdays', 0)"/>
                @if($isSuper)
                    <x-admin.field name="port_comm" label="Portal commission (%)" type="number" min="0" max="100" :value="$v('fld_port_comm', 0)"/>
                    <x-admin.field name="txt_b2b" label="B2B commission (%)" type="number" min="0" max="100" :value="$v('fld_b2b', 0)"/>
                    <x-admin.field name="ranking" label="Ranking" type="number" min="0" :value="$v('fld_ranking', 0)"/>
                    <x-admin.field name="orderno" label="Display order" type="number" min="0" :value="$v('fld_order', 0)"/>
                    <fieldset class="sm:col-span-2">
                        <legend class="label">Rate type</legend>
                        @php $rt = (string) old('rate_type', (string) (int) $v('fld_rate_type', 0)); @endphp
                        <div class="flex flex-wrap gap-x-5 gap-y-2 pt-1">
                            @foreach($rateTypes as $k => $l)
                                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="radio" name="rate_type" value="{{ $k }}" class="text-brand-600" @checked($rt === (string) $k)> {{ $l }}</label>
                            @endforeach
                        </div>
                        @error('rate_type')<p class="error-text">{{ $message }}</p>@enderror
                    </fieldset>
                    <div class="flex flex-wrap items-end gap-6 sm:col-span-2 lg:col-span-4">
                        <x-admin.field name="homepage_yes" label="Show on home page" type="checkbox" :value="(string) (int) $v('fld_homepage', 0)"/>
                        <x-admin.field name="recommended_yes" label="Recommended hotel" type="checkbox" :value="(string) (int) $v('fld_recomended', 0)"/>
                    </div>
                @endif
            </div>
        </div>

        {{-- Media & policy --}}
        <div class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Images & policy</h2></div>
            <div class="card-body grid gap-6 md:grid-cols-2">
                @foreach([['image_upload', 'Hotel logo', 'fld_logo', 'hotel_logo', 'remove_logo', '2 MB'], ['slider_img', 'Slider banner', 'slider_image', null, 'remove_slider', '4 MB']] as [$input, $label, $col, $folder, $remove, $max])
                    @php $current = $v($col); @endphp
                    <div>
                        <label for="f_{{ $input }}" class="label">{{ $label }}</label>
                        <div class="flex items-start gap-4">
                            <div data-preview-wrap class="{{ $current ? '' : 'hidden' }} flex-shrink-0">
                                <img id="prev_{{ $input }}" src="{{ $current ? Field::fileUrl($current, $folder) : '' }}" alt="{{ $label }} preview" class="h-20 w-28 rounded-lg border border-slate-200 bg-slate-50 object-contain">
                            </div>
                            <div class="flex-1 space-y-2">
                                <input type="file" id="f_{{ $input }}" name="{{ $input }}" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="prev_{{ $input }}" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-slate-200">
                                <p class="help">JPG, PNG, GIF or WebP, max {{ $max }}.{{ $current ? ' Leave empty to keep the current image.' : '' }}</p>
                                @if($current)
                                    <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="{{ $remove }}" value="1" class="rounded border-slate-300"> Remove current image</label>
                                @endif
                                @error($input)<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                @endforeach
                <x-admin.field name="canc_policy" label="Cancellation policy summary" type="rich" :value="$v('fld_policy')" span="md:col-span-2" rows="5"/>
            </div>
        </div>

        {{-- Management contacts --}}
        @if($designations->isNotEmpty())
            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Management contacts</h2><span class="text-xs text-slate-500">Rows left empty are not saved.</span></div>
                <div class="overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th class="w-44">Designation</th><th>Name</th><th class="w-32">Phone</th><th class="w-32">Mobile</th><th class="w-36">Fax</th><th>Email</th></tr></thead>
                        <tbody>
                        @foreach($designations as $i => $d)
                            @php $c = $mgmtContacts->get($d->fld_id); @endphp
                            <tr>
                                <td class="text-sm font-medium text-slate-700">{{ $d->fld_name }}<input type="hidden" name="mgmt[{{ $i }}][design_id]" value="{{ $d->fld_id }}"></td>
                                @foreach(['name' => [250, 'text'], 'phone' => [10, 'tel'], 'mobile' => [10, 'tel'], 'fax' => [250, 'text'], 'email' => [350, 'email']] as $k => [$len, $type])
                                    <td>
                                        <input type="{{ $type }}" name="mgmt[{{ $i }}][{{ $k }}]" value="{{ old("mgmt.$i.$k", $c->{'fld_'.$k} ?? '') }}" maxlength="{{ $len }}"
                                               class="input py-1.5 @error("mgmt.$i.$k") input-error @enderror" aria-label="{{ $d->fld_name }} {{ $k }}">
                                        @error("mgmt.$i.$k")<p class="error-text">{{ $message }}</p>@enderror
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="sticky bottom-0 z-10 -mx-4 flex items-center justify-end gap-2 border-t border-slate-200 bg-white/90 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-2xl sm:border">
            <a href="{{ $cancelUrl }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><x-admin.icon name="check"/>{{ $editing ? 'Save changes' : 'Create hotel' }}</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const city = document.getElementById('citySelect');
    const loc = document.getElementById('locationSelect');
    const help = document.getElementById('locationHelp');
    const base = @json(url('/admin/ajax/locations-by-city'));
    city && city.addEventListener('change', async () => {
        const keep = new Set([...loc.selectedOptions].map(o => o.value));
        loc.innerHTML = '';
        if (!city.value) { help.textContent = 'Choose a city to load its locations.'; return; }
        help.textContent = 'Loading…';
        try {
            const res = await fetch(base + '/' + encodeURIComponent(city.value), { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            data.forEach(item => {
                const o = new Option(item.fld_name, item.fld_id, false, keep.has(String(item.fld_id)));
                loc.add(o);
            });
            help.textContent = data.length ? 'Hold Ctrl / ⌘ to select several.' : 'This city has no locations yet.';
        } catch (e) { help.textContent = 'Could not load locations.'; }
    });

    const filter = document.getElementById('otherCityFilter');
    const other = document.getElementById('otherCities');
    filter && filter.addEventListener('input', () => {
        const t = filter.value.trim().toLowerCase();
        [...other.options].forEach(o => { o.hidden = !!t && !o.selected && !o.text.toLowerCase().includes(t); });
    });
})();
</script>
@endpush
