@extends('admin.layouts.app')
@php
    use App\Support\AdminAuth;
    use App\Support\LegacyHelper;
    $isSuper = AdminAuth::isSuperAdmin();
    $active = (int) $hotel->fld_status === 1;
    $id = $hotel->fld_id;
    $p = ['hotelId' => $id];
    $res = fn (string $key) => route('admin.hotel.res.index', $p + ['resource' => $key]);
    $can = fn (string $perm) => AdminAuth::hasPermission($perm);
    $cities = collect(LegacyHelper::parseCommaIds((string) $hotel->fld_city))->map(fn ($c) => $cityNames[$c] ?? null)->filter()->implode(', ');
    $locations = collect(LegacyHelper::parseCommaIds((string) $hotel->fld_location))->map(fn ($l) => $locationNames[$l] ?? null)->filter()->implode(', ');
    $sections = array_filter([
        ['Content', [
            $can('home') ? ['Home content', route('admin.hotel.home', $p), 'home'] : null,
            $can('home') ? ['Property information', route('admin.hotel.main-info', $p), 'document'] : null,
            $can('about') ? ['About us', route('admin.hotel.about', $p), 'info'] : null,
            $can('attractions') ? ['Attractions', route('admin.hotel.attractions', $p), 'map'] : null,
            $can('home') ? ['FAQs', route('admin.hotel.faqs', $p), 'chat', $stats['faqs']] : null,
            $can('photos') ? ['Photo gallery', $res('hotel-photos'), 'photo', $stats['photos']] : null,
            ['Meta tags & SEO', route('admin.hotel.metas', $p), 'globe'],
        ]],
        ['Rooms & rates', [
            $can('rooms') ? ['Rooms', $res('hotel-rooms'), 'squares', $stats['rooms']] : null,
            $can('deals') ? ['Deals', $res('hotel-deals'), 'tag', $stats['deals']] : null,
            $can('tariffs') ? ['Online rates (B2C)', route('admin.hotel.tariffs', $p), 'chart'] : null,
            $can('tariffs') ? ['B2B / offline rates', route('admin.hotel.tariffs-b2b', $p), 'chart'] : null,
            $can('tariffs') ? ['Rate inclusions', route('admin.hotel.rate-inclusions', $p), 'list'] : null,
            $can('tariffs') ? ['Special rates', $res('hotel-special-rates'), 'star'] : null,
            $can('promo_price') ? ['Promotional prices', $res('hotel-promo-prices'), 'tag'] : null,
            $can('promo_inv') ? ['Promotional inventory', $res('hotel-promo-inventory'), 'inbox'] : null,
        ]],
        ['Policies & facilities', [
            $can('taxes') ? ['Taxes', route('admin.hotel.taxes', $p), 'currency'] : null,
            $can('canc_policy') ? ['Cancellation policy', $res('hotel-canc-policies'), 'document'] : null,
            $can('child_policy') ? ['Child policy', $res('hotel-child-policies'), 'users'] : null,
            $can('amenities') ? ['Amenities', route('admin.hotel.amenities', $p), 'check-circle', $stats['amenities']] : null,
            $can('restaurant') ? ['Restaurants', $res('hotel-restaurants'), 'briefcase'] : null,
            $can('banquets') ? ['Banquets', route('admin.hotel.banquets', $p), 'users'] : null,
            ['Bank accounts', $res('hotel-accounts'), 'currency'],
            ['Testimonials', $res('testimonials'), 'chat'],
        ]],
    ], fn ($s) => array_filter($s[1]));

@endphp
@section('title', $hotel->fld_hotelname)
@section('page_title', $hotel->fld_hotelname)

@section('content')
    <x-admin.page-header :title="$hotel->fld_hotelname" :breadcrumbs="['Hotels' => route('admin.hotels.index'), $hotel->fld_hotelname => null]"
        :subtitle="'#'.$id.' · '.LegacyHelper::starLabel($hotel->fld_starrating).($cities ? ' · '.$cities : '')">
        <a href="{{ route('admin.hotels.edit', $id) }}" class="btn btn-primary"><x-admin.icon name="pencil"/>Edit profile</a>
        @if($isSuper)
            <form method="POST" action="{{ route('admin.hotels.toggle-status', $id) }}" class="inline"
                  data-confirm="{{ $active ? 'Deactivate' : 'Activate' }} this hotel?" data-confirm-text="{{ $active ? 'The hotel will be hidden from the website.' : 'The hotel will be shown on the website.' }}" data-confirm-ok="{{ $active ? 'Deactivate' : 'Activate' }}" data-confirm-tone="primary">
                @csrf
                <button class="btn btn-secondary"><x-admin.icon name="power"/>{{ $active ? 'Deactivate' : 'Activate' }}</button>
            </form>
        @endif
    </x-admin.page-header>

    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach([['Status', $active ? 'Active' : 'Inactive', 'power'], ['Rooms', $stats['rooms'], 'squares'], ['Deals', $stats['deals'], 'tag'], ['Photos', $stats['photos'], 'photo'], ['Bookings', $stats['bookings'], 'ticket'], ['Logins', $stats['logins'], 'key']] as [$label, $value, $icon])
            <div class="card card-body flex items-center gap-3 !py-4">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-admin.icon :name="$icon" class="w-5 h-5"/></div>
                <div><div class="text-xs text-slate-500">{{ $label }}</div><div class="text-lg font-semibold text-slate-900">{{ is_numeric($value) ? number_format($value) : $value }}</div></div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @foreach($sections as [$title, $links])
                <div class="card">
                    <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">{{ $title }}</h2></div>
                    <div class="grid gap-2 p-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach(array_filter($links) as $l)
                            <a href="{{ $l[1] }}" class="group flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 transition hover:border-brand-300 hover:bg-brand-50/60">
                                <x-admin.icon :name="$l[2]" class="w-4 h-4 text-slate-400 group-hover:text-brand-600"/>
                                <span class="flex-1">{{ $l[0] }}</span>
                                @isset($l[3])<span class="badge badge-slate">{{ $l[3] }}</span>@endisset
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if($contacts->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Management contacts</h2></div>
                    <div class="overflow-x-auto">
                        <table class="table-modern">
                            <thead><tr><th>Designation</th><th>Name</th><th>Phone / mobile</th><th>Fax</th><th>Email</th></tr></thead>
                            <tbody>
                            @foreach($contacts as $c)
                                <tr><td class="text-slate-500">{{ $c->designation }}</td><td class="font-medium">{{ $c->fld_name ?: '—' }}</td>
                                    <td>{{ collect([$c->fld_phone, $c->fld_mobile])->filter()->implode(' / ') ?: '—' }}</td><td>{{ $c->fld_fax ?: '—' }}</td><td>{{ $c->fld_email ?: '—' }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Profile</h2><x-admin.status-badge :active="$active"/></div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach([
                        'Code' => $hotel->fld_hotel_number,
                        'Type' => implode(', ', $types),
                        'Parent group' => $hotel->parent_name,
                        'Address' => $hotel->fld_address,
                        'Cities' => $cities,
                        'Locations' => $locations,
                        'State' => $hotel->state_name,
                        'Country' => $hotel->country_name,
                        'Zip code' => $hotel->fld_zipcode,
                        'Phone' => $hotel->fld_phone,
                        'Mobile' => $hotel->fld_mobile,
                        'Fax' => $hotel->fld_fax,
                        'Email' => $hotel->fld_email,
                        'Website' => $hotel->fld_website,
                        'SEO URL' => $hotel->fld_seourl,
                        'Rate type' => \App\Http\Controllers\Admin\HotelController::RATE_TYPES[(string) (int) $hotel->fld_rate_type] ?? '—',
                        'Portal commission' => $hotel->fld_port_comm.'%',
                        'B2B commission' => $hotel->fld_b2b.'%',
                        'Service charge' => $hotel->fld_service.'%',
                        'Advance booking' => $hotel->fld_advdays.' days',
                        'Ranking / order' => $hotel->fld_ranking.' / '.($hotel->fld_order ?? 0),
                        'Home page / recommended' => ((int) $hotel->fld_homepage ? 'Yes' : 'No').' / '.((int) $hotel->fld_recomended ? 'Yes' : 'No'),
                        'Coordinates' => ($hotel->fld_latidute || $hotel->fld_longitude) ? $hotel->fld_latidute.', '.$hotel->fld_longitude : null,
                        'Added' => $hotel->fld_add_date && $hotel->fld_add_date !== '0000-00-00' ? \Carbon\Carbon::parse($hotel->fld_add_date)->format('d M Y') : null,
                    ] as $k => $v)
                        <div class="flex gap-3 px-5 py-2"><dt class="w-36 flex-shrink-0 text-slate-500">{{ $k }}</dt><dd class="min-w-0 break-words text-slate-800">{{ trim((string) $v) !== '' ? $v : '—' }}</dd></div>
                    @endforeach
                </dl>
            </div>

            @if($hotel->fld_logo || $hotel->slider_image)
                <div class="card card-body space-y-3">
                    @if($hotel->fld_logo)<div><div class="label">Logo</div><img src="{{ \App\Admin\Crud\Field::fileUrl($hotel->fld_logo, 'hotel_logo') }}" alt="Logo" class="max-h-24 rounded-lg border border-slate-200 bg-slate-50 object-contain"></div>@endif
                    @if($hotel->slider_image)<div><div class="label">Slider banner</div><img src="{{ \App\Admin\Crud\Field::fileUrl($hotel->slider_image) }}" alt="Slider" class="max-h-32 w-full rounded-lg border border-slate-200 object-cover"></div>@endif
                </div>
            @endif

            @if($isSuper)
                <div class="card">
                    <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Extranet login</h2></div>
                    <form method="POST" action="{{ route('admin.hotels.authorize-mail', $id) }}" class="card-body space-y-3"
                          data-confirm="Email login details?" data-confirm-text="A login is created (or its password reset) and the new credentials are emailed to {{ trim(explode(',', (string) $hotel->fld_email)[0]) ?: 'the hotel' }}." data-confirm-ok="Send" data-confirm-tone="primary">
                        @csrf
                        <p class="text-sm text-slate-600">Create the hotel's login (or reset its password) and email the credentials to the hotel's first email address.</p>
                        @if((int) $hotel->fld_parentid > 0)
                            <fieldset class="space-y-1.5 text-sm">
                                <legend class="label">Login covers</legend>
                                <label class="flex items-center gap-2"><input type="radio" name="scope" value="hotel" checked> This hotel only</label>
                                <label class="flex items-center gap-2"><input type="radio" name="scope" value="parent"> All hotels in “{{ $hotel->parent_name }}”</label>
                            </fieldset>
                        @endif
                        <button class="btn btn-secondary w-full justify-center"><x-admin.icon name="key"/>Send login details</button>
                    </form>
                </div>

                <div class="card border-rose-200">
                    <div class="card-body space-y-2">
                        <h2 class="text-sm font-semibold text-rose-700">Delete hotel</h2>
                        <p class="text-xs text-slate-500">Only possible for hotels without rooms, deals, photos, logins or bookings. Otherwise deactivate the hotel.</p>
                        <form method="POST" action="{{ route('admin.hotels.destroy', $id) }}" data-confirm="Delete “{{ $hotel->fld_hotelname }}”?" data-confirm-text="The hotel and its default content rows are permanently removed.">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger"><x-admin.icon name="trash"/>Delete hotel</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
