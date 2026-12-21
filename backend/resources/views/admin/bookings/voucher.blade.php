@php
    $fmt = fn ($d) => $d && !str_starts_with((string) $d, '0000') ? \Carbon\Carbon::parse($d)->format('D, d M Y') : '—';
    $money = fn ($v) => 'INR '.number_format((float) $v, 2);
    $no = $booking->fld_bookingno ?: '#'.$booking->fld_id;
    $hotels = $rooms->groupBy('fld_hotel_id');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hotel voucher {{ $no }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1e293b; background: #f1f5f9; margin: 0; padding: 24px; font-size: 14px; }
        .sheet { max-width: 780px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 32px; }
        h1 { margin: 0; color: #1d4ed8; font-size: 22px; }
        .muted { color: #64748b; font-size: 12px; }
        .row { display: flex; justify-content: space-between; gap: 16px; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; margin-top: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #e2e8f0; padding: 8px 10px; text-align: left; }
        th { background: #f1f5f9; font-size: 12px; text-transform: uppercase; color: #475569; }
        .r { text-align: right; }
        .total td { font-weight: bold; }
        .alert { background: #fef3c7; border: 1px solid #fcd34d; color: #92400e; padding: 8px 12px; border-radius: 6px; margin-top: 16px; }
        button { background: #0f172a; color: #fff; border: 0; border-radius: 6px; padding: 6px 12px; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .sheet { border: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="row">
        <div><h1>HotelGds.com</h1><div class="muted">Hotel reservation voucher</div></div>
        <div style="text-align:right">
            <div style="font-weight:bold">Voucher {{ $no }}</div>
            <div class="muted">Booked on {{ $fmt($booking->fld_booking_date) }}</div>
            <div class="muted">Status: {{ ucfirst(strtolower(\App\Support\LegacyHelper::formatStatusBadge((int) $booking->fld_status)['label'])) }}</div>
            <button class="no-print" onclick="window.print()" style="margin-top:8px">Print</button>
        </div>
    </div>

    @if((int) $booking->fld_status !== 1)
        <div class="alert">This booking is not confirmed yet{{ (int) $booking->fld_status === 2 ? ' – it has been cancelled' : '' }}. The voucher is not valid for check-in.</div>
    @endif

    @foreach($hotels as $hotelRooms)
        @php $h = $hotelRooms->first(); @endphp
        <div class="box">
            <div class="muted" style="text-transform:uppercase;font-weight:bold">Hotel</div>
            <div style="font-size:17px;font-weight:bold">{{ $h->fld_hotelname ?: 'Hotel #'.$h->fld_hotel_id }}</div>
            <div>{{ $h->hotel_address }}</div>
            <div class="muted">Phone: {{ $h->hotel_phone ?: '—' }} · Email: {{ $h->hotel_email ?: '—' }}</div>
        </div>
    @endforeach

    @if($contact)
        <div class="box row" style="flex-wrap:wrap">
            <div><span class="muted">Guest</span><br><strong>{{ $contact->fld_name }}</strong><br>{{ $contact->fld_mobile }}</div>
            <div><span class="muted">Check-in</span><br><strong>{{ $fmt($contact->fld_arrival_date) }}</strong></div>
            <div><span class="muted">Check-out</span><br><strong>{{ $fmt($contact->fld_departure_date) }}</strong><br><span class="muted">{{ $nights }} night(s)</span></div>
        </div>
    @endif

    <table>
        <thead><tr><th>Room</th><th>Guests</th><th class="r">Rate incl. tax</th><th class="r">Rooms</th><th class="r">Total</th></tr></thead>
        <tbody>
        @foreach($rooms as $r)
            @php $line = $invoice['lines'][$r->fld_id]; @endphp
            <tr>
                <td>{{ $r->room_name ?: 'Room #'.$r->fld_roomid }}</td>
                <td>{{ (int) $r->fld_adult }} adult(s){{ (int) $r->fld_children ? ', '.(int) $r->fld_children.' child(ren)' : '' }}</td>
                <td class="r">{{ $money($line['unit']) }}</td>
                <td class="r">{{ $line['qty'] }}</td>
                <td class="r">{{ $money($line['total']) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="4" class="r">Total tax</td><td class="r">{{ $money($invoice['tax']) }}</td></tr>
            <tr><td colspan="4" class="r">Total amount</td><td class="r">{{ $money($invoice['total']) }}</td></tr>
            <tr><td colspan="4" class="r">Service charge (non-refundable)</td><td class="r">{{ $money($invoice['service']) }}</td></tr>
            <tr class="total"><td colspan="4" class="r">Invoice amount</td><td class="r">{{ $money($invoice['invoice']) }}</td></tr>
        </tfoot>
    </table>

    @if($contact && trim((string) $contact->fld_special_request) !== '')
        <p><strong>Special request:</strong> {{ $contact->fld_special_request }}</p>
    @endif
    <p class="muted" style="margin-top:24px">Please show this voucher at the hotel reception on arrival. For help call +91 11 32-02-02-02 or email customercare@HotelGds.com.</p>
</div>
</body>
</html>
