@extends('admin.layouts.app')
@php
    use App\Admin\Crud\Field;
    use App\Support\LegacyHelper;
    use App\Http\Controllers\Admin\LoginAccountController as L;
    $name = $agent->fld_compname ?: $agent->fld_login_id;
    $active = $agent->fld_status === '1';
    $banks = collect(range(1, 3))->map(fn ($n) => collect(L::BANK_FIELDS)->mapWithKeys(fn ($label, $f) => [$label => $agent->{'fld_'.$f.$n} ?? null])->filter(fn ($x) => filled($x)))->filter(fn ($b) => $b->isNotEmpty());
@endphp
@section('title', $name)
@section('page_title', 'Travel agent')

@section('content')
    <x-admin.page-header :title="$name" :subtitle="trim(($agent->fld_name ?? '').' '.($agent->fld_lname ?? '')) ?: null"
        :breadcrumbs="['Travel agents' => route('admin.agent-logins.index'), $name => null]">
        <form method="POST" action="{{ route('admin.agent-logins.toggle', $agent->fld_id) }}" class="inline">@csrf
            <button class="btn btn-secondary"><x-admin.icon name="power"/>{{ $active ? 'Deactivate' : 'Activate' }}</button>
        </form>
        <a href="{{ route('admin.agent-logins.edit', $agent->fld_id) }}" class="btn btn-primary"><x-admin.icon name="pencil"/>Edit</a>
    </x-admin.page-header>

    @unless($agent->detail_id)
        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">This login has no agent profile. <a href="{{ route('admin.agent-logins.edit', $agent->fld_id) }}" class="underline">Complete the profile</a>.</div>
    @endunless

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Profile</h2><x-admin.status-badge :active="$active"/></div>
                <dl class="card-body grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    @foreach([
                        'Login / e-mail' => $agent->fld_login_id, 'Alternate e-mail' => $agent->fld_altemail ?? null,
                        'Mobile' => $agent->fld_mobile ?? null, 'Alternate mobile' => $agent->fld_altmobile ?? null,
                        'Telephone' => $agent->fld_tele ?? null, 'Fax' => $agent->fld_fax ?? null,
                        'Address' => $agent->fld_address ?? null,
                        'City / state' => collect([$agent->city_name, $agent->fld_state_name])->filter()->implode(', '),
                        'Country' => $agent->fld_country_name, 'Postcode' => $agent->fld_zipcode ?? null,
                        'PAN / tax no.' => $agent->fld_pan ?? null, 'PayPal' => $agent->fld_paypal ?? null, 'Skype' => $agent->fld_skype ?? null,
                    ] as $label => $val)
                        <div><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</dt><dd class="mt-0.5 text-slate-800 break-words">{{ filled($val) ? $val : '—' }}</dd></div>
                    @endforeach
                    @if(filled($agent->fld_message ?? null))
                        <div class="sm:col-span-2"><dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Notes</dt><dd class="mt-0.5 whitespace-pre-line text-slate-700 break-words">{{ $agent->fld_message }}</dd></div>
                    @endif
                </dl>
            </div>

            <div class="card" id="bookings">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Bookings</h2><span class="text-xs text-slate-500">{{ $bookingCount }} in total{{ $bookingCount > 10 ? ', latest 10 shown' : '' }}</span></div>
                <div class="overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>Booking</th><th>Guest</th><th>Booked on</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse($bookings as $b)
                            @php $badge = LegacyHelper::formatStatusBadge((int) $b->fld_status); @endphp
                            <tr>
                                <td><a href="{{ route('admin.bookings.show', $b->fld_id) }}" class="font-medium text-slate-900 hover:text-brand-600">{{ $b->fld_bookingno ?: '#'.$b->fld_id }}</a></td>
                                <td class="text-sm">{{ $b->guest_name ?: '—' }}</td>
                                <td class="text-sm whitespace-nowrap">{{ $b->fld_booking_date ? \Carbon\Carbon::parse($b->fld_booking_date)->format('d M Y') : '—' }}</td>
                                <td><span class="badge badge-{{ ['emerald' => 'green', 'rose' => 'red', 'amber' => 'amber'][$badge['color']] ?? 'slate' }}">{{ ucfirst(strtolower($badge['label'])) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="!p-0"><x-admin.empty-state title="No bookings yet" text="Bookings this agent makes on the website appear here." icon="ticket"/></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            @if(filled($agent->fld_photo ?? null) || filled($agent->fld_logo ?? null))
                <div class="card">
                    <div class="card-body flex items-center gap-4">
                        @if(filled($agent->fld_photo ?? null))<img src="{{ Field::fileUrl($agent->fld_photo, 'agent_photo') }}" alt="Agent photo" class="h-20 w-20 rounded-xl border border-slate-200 object-cover">@endif
                        @if(filled($agent->fld_logo ?? null))<img src="{{ Field::fileUrl($agent->fld_logo, 'agent_logo') }}" alt="Agency logo" class="h-20 max-w-[160px] rounded-xl border border-slate-200 bg-white object-contain p-1">@endif
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Bank accounts</h2></div>
                <div class="card-body space-y-4 text-sm">
                    @forelse($banks as $i => $bank)
                        <dl class="space-y-1 {{ $loop->first ? '' : 'border-t border-slate-100 pt-4' }}">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Account {{ $i + 1 }}</dt>
                            @foreach($bank as $label => $val)
                                <dd class="flex justify-between gap-3"><span class="text-slate-500">{{ $label }}</span><span class="text-right text-slate-800 break-all">{{ $val }}</span></dd>
                            @endforeach
                        </dl>
                    @empty
                        <p class="text-slate-500">No bank details recorded.</p>
                    @endforelse
                </div>
            </div>

            <div class="card border-rose-200">
                <div class="card-header"><h2 class="text-sm font-semibold text-rose-700">Delete agent</h2></div>
                <div class="card-body space-y-3 text-sm text-slate-600">
                    @if($bookingCount)
                        <p>This agent has {{ $bookingCount }} booking(s), so the account cannot be deleted. Deactivate it to block sign-in.</p>
                    @else
                        <p>Removes the login and the agent profile permanently.</p>
                        <form method="POST" action="{{ route('admin.agent-logins.delete', $agent->fld_id) }}" data-confirm="Delete agent “{{ $name }}”?" data-confirm-text="The login and the agent profile are permanently removed.">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger"><x-admin.icon name="trash"/>Delete agent</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
