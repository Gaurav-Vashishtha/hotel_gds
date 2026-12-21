@extends('admin.layouts.app')
@php
    use App\Support\LegacyHelper;
    $badge = LegacyHelper::formatStatusBadge((int) $booking->fld_status);
    $badgeClass = ['amber' => 'badge-amber', 'emerald' => 'badge-green', 'rose' => 'badge-red'][$badge['color']] ?? 'badge-slate';
    $fmt = fn ($d) => $d && !str_starts_with((string) $d, '0000') ? \Carbon\Carbon::parse($d)->format('D, d M Y') : '—';
    $money = fn ($v) => '₹'.number_format((float) $v, 2);
    $no = $booking->fld_bookingno ?: '#'.$booking->fld_id;
@endphp
@section('title', 'Booking '.$no)
@section('page_title', 'Booking '.$no)

@section('content')
    <x-admin.page-header :title="'Booking '.$no" :breadcrumbs="['Bookings' => route('admin.bookings.index'), $no => null]"
        :subtitle="'Booked '.$fmt($booking->fld_booking_date).' · '.((int) $booking->fld_type === 1 ? 'Direct booking' : 'Online booking')">
        <span class="badge {{ $badgeClass }} text-sm">{{ ucfirst(strtolower($badge['label'])) }}</span>
        <a href="{{ route('admin.bookings.voucher', $booking->fld_id) }}" target="_blank" rel="noopener" class="btn btn-secondary"><x-admin.icon name="printer"/>Voucher</a>
    </x-admin.page-header>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Stay</h2><span class="text-sm text-slate-600">{{ $nights }} night(s)</span></div>
                <div class="card-body grid gap-4 sm:grid-cols-2 text-sm">
                    <div><div class="text-slate-500">Check-in</div><div class="font-medium text-slate-900">{{ $fmt($contact->fld_arrival_date ?? null) }}</div></div>
                    <div><div class="text-slate-500">Check-out</div><div class="font-medium text-slate-900">{{ $fmt($contact->fld_departure_date ?? null) }}</div></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Rooms & invoice</h2></div>
                <div class="overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>Hotel / room</th><th>Guests</th><th class="text-right">Rate incl. tax</th><th class="text-right">Rooms</th><th class="text-right">Total ({{ $nights }}N)</th></tr></thead>
                        <tbody>
                        @forelse($rooms as $r)
                            @php $line = $invoice['lines'][$r->fld_id]; @endphp
                            <tr>
                                <td><div class="font-medium text-slate-900">{{ $r->fld_hotelname ?: 'Hotel #'.$r->fld_hotel_id }}</div><div class="text-xs text-slate-500">{{ $r->room_name ?: 'Room #'.$r->fld_roomid }}</div></td>
                                <td class="text-sm">{{ (int) $r->fld_adult }} adult(s){{ (int) $r->fld_children ? ', '.(int) $r->fld_children.' child(ren)' : '' }}</td>
                                <td class="text-right text-sm">{{ $money($line['unit']) }}<div class="text-xs text-slate-400">{{ $money($r->fld_price) }} + {{ (float) $r->fld_tax }}% tax</div></td>
                                <td class="text-right text-sm">{{ $line['qty'] }}</td>
                                <td class="text-right font-medium">{{ $money($line['total']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-sm text-slate-500">No rooms recorded for this booking.</td></tr>
                        @endforelse
                        </tbody>
                        @if($rooms->isNotEmpty())
                            <tfoot class="text-sm">
                                <tr><td colspan="4" class="text-right text-slate-500">Total tax</td><td class="text-right">{{ $money($invoice['tax']) }}</td></tr>
                                <tr><td colspan="4" class="text-right text-slate-500">Total amount</td><td class="text-right">{{ $money($invoice['total']) }}</td></tr>
                                <tr><td colspan="4" class="text-right text-slate-500">Service charge ({{ \App\Http\Controllers\Admin\BookingController::SERVICE_CHARGE_PCT }}%, non-refundable)</td><td class="text-right">{{ $money($invoice['service']) }}</td></tr>
                                <tr><td colspan="4" class="text-right font-semibold text-slate-900">Invoice amount</td><td class="text-right text-base font-semibold text-rose-700">{{ $money($invoice['invoice']) }}</td></tr>
                                @if($contact && (float) $contact->fld_bookingamount > 0 && abs((float) $contact->fld_bookingamount - $invoice['invoice']) > 1)
                                    <tr><td colspan="5" class="text-right text-xs text-slate-500">Amount recorded at booking time: {{ $money($contact->fld_bookingamount) }}</td></tr>
                                @endif
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.bookings.status', $booking->fld_id) }}" class="card">
                @csrf
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Status</h2></div>
                <div class="card-body space-y-3">
                    <fieldset class="space-y-1.5">
                        <legend class="sr-only">Booking status</legend>
                        @foreach($statuses as $code => $label)
                            <label class="flex items-center gap-2 text-sm"><input type="radio" name="status" value="{{ $code }}" class="text-brand-600" @checked((int) $booking->fld_status === $code)> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    @if($contact && filter_var(trim((string) $contact->fld_email), FILTER_VALIDATE_EMAIL))
                        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="notify" value="1" checked class="rounded border-slate-300 text-brand-600"> Email the guest when confirmed or cancelled</label>
                    @endif
                    <button class="btn btn-primary w-full justify-center"><x-admin.icon name="check"/>Update status</button>
                </div>
            </form>

            <div class="card">
                <div class="card-header"><h2 class="text-sm font-semibold text-slate-900">Guest</h2></div>
                @if($contact)
                    <dl class="divide-y divide-slate-100 text-sm">
                        @foreach([
                            'Name' => $contact->fld_name, 'Email' => $contact->fld_email, 'Mobile' => $contact->fld_mobile,
                            'Phone' => collect([$contact->fld_phone_office, $contact->fld_phone_home])->filter()->implode(' / '),
                            'Address' => collect([$contact->fld_address, $contact->fld_city, $contact->fld_state, $contact->fld_zipcode])->filter()->implode(', '),
                            'Flight / train' => $contact->fld_flight_train, 'Pickup' => $contact->fld_pickup === '1' ? 'Yes' : null,
                            'Preferences' => collect(['Smoking' => $contact->fld_smocking, 'Non-smoking' => $contact->fld_nonsmocking, 'Baby cot' => $contact->fld_babycot])->filter(fn ($v) => $v && $v !== '0')->keys()->implode(', '),
                            'Special request' => trim(($contact->fld_special_request ?? '').' '.($contact->fld_other_specify ?? '')),
                        ] as $k => $v)
                            @if(trim((string) $v) !== '')
                                <div class="flex gap-3 px-5 py-2"><dt class="w-28 flex-shrink-0 text-slate-500">{{ $k }}</dt><dd class="min-w-0 break-words text-slate-800">{{ $v }}</dd></div>
                            @endif
                        @endforeach
                    </dl>
                @else
                    <div class="card-body text-sm text-slate-500">No guest details were recorded.</div>
                @endif
            </div>

            @if(\App\Support\AdminAuth::isSuperAdmin())
                <form method="POST" action="{{ route('admin.bookings.delete', $booking->fld_id) }}" class="card card-body border-rose-200"
                      data-confirm="Delete booking {{ $no }}?" data-confirm-text="The booking, guest details, rooms and member assignments are permanently removed.">
                    @csrf @method('DELETE')
                    <p class="mb-2 text-xs text-slate-500">Deleting removes the booking permanently. Prefer cancelling it.</p>
                    <button class="btn btn-sm btn-danger"><x-admin.icon name="trash"/>Delete booking</button>
                </form>
            @endif
        </div>
    </div>
@endsection
