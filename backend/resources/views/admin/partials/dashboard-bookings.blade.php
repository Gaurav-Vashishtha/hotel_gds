{{-- Recent bookings table used on the dashboard. Expects $recentBookings, $badgeTone, $date. --}}
<div class="overflow-x-auto">
    <table class="table-modern">
        <thead><tr><th>Booking</th><th>Guest</th><th>Stay</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($recentBookings as $bk)
            @php $badge = \App\Support\LegacyHelper::formatStatusBadge((int) $bk->fld_status); @endphp
            <tr>
                <td>
                    <a href="{{ route('admin.bookings.show', $bk->fld_id) }}" class="font-medium text-slate-900 hover:text-brand-600">{{ $bk->fld_bookingno ?: '#'.$bk->fld_id }}</a>
                    <div class="text-xs text-slate-500">{{ $date($bk->fld_booking_date) }}</div>
                </td>
                <td class="text-sm">{{ $bk->guest_name ?: '—' }}<div class="text-xs text-slate-500">{{ $bk->guest_email }}</div></td>
                <td class="whitespace-nowrap text-xs text-slate-600">{{ $date($bk->fld_arrival_date) }} → {{ $date($bk->fld_departure_date) }}</td>
                <td><span class="badge badge-{{ $badgeTone[$badge['color']] ?? 'slate' }}">{{ ucfirst(strtolower($badge['label'])) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="4" class="!p-0"><x-admin.empty-state title="No bookings yet" icon="ticket"/></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
