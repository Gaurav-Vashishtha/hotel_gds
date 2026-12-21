@php
    $fmt = fn ($d) => $d && !str_starts_with((string) $d, '0000') ? \Carbon\Carbon::parse($d)->format('D, d M Y') : '—';
    $no = $booking->fld_bookingno ?: '#'.$booking->fld_id;
@endphp
<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1e293b;line-height:1.55;max-width:600px">
    <p>Dear {{ $contact->fld_name ?? 'Guest' }},</p>
    @if($status === 'Confirmed')
        <p>Your booking <strong>{{ $no }}</strong> is <strong>confirmed</strong>. Please show your hotel voucher at the reception when you check in.</p>
    @else
        <p>Your booking <strong>{{ $no }}</strong> has been <strong>cancelled</strong>. If you did not request this, please contact us.</p>
    @endif
    <table cellpadding="6" style="border-collapse:collapse;background:#f8fafc;border:1px solid #e2e8f0">
        @foreach($rooms->pluck('fld_hotelname')->filter()->unique() as $hotel)
            <tr><td><strong>Hotel</strong></td><td>{{ $hotel }}</td></tr>
        @endforeach
        <tr><td><strong>Check-in</strong></td><td>{{ $fmt($contact->fld_arrival_date ?? null) }}</td></tr>
        <tr><td><strong>Check-out</strong></td><td>{{ $fmt($contact->fld_departure_date ?? null) }} ({{ $nights }} night(s))</td></tr>
        <tr><td><strong>Invoice amount</strong></td><td>INR {{ number_format($invoice['invoice'], 2) }}</td></tr>
    </table>
    <p>Need help? Call +91 11 32-02-02-02 or email customercare@HotelGds.com.</p>
    <p>Team HotelGds.com</p>
</div>
