<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1e293b;line-height:1.55;max-width:600px">
    <p>Dear {{ $name }},</p>
    <p>Greetings from HotelGds.com – a discount hotel reservation expert in India.</p>
    <p>Welcome to HotelGds.com. We have reviewed your information. Below are the login details for your hotel.</p>
    <table cellpadding="6" style="border-collapse:collapse;background:#f8fafc;border:1px solid #e2e8f0">
        <tr><td><strong>Sign-in email ID</strong></td><td>{{ $loginId }}</td></tr>
        <tr><td><strong>Password</strong></td><td style="font-family:monospace">{{ $password }}</td></tr>
    </table>
    <p>Sign in at <a href="{{ $loginUrl }}">{{ $loginUrl }}</a>. Please change your password after your first sign-in.</p>
    <p>Once signed in you can manage:</p>
    <ol>
        <li>Hotel details</li>
        <li>Room details</li>
        <li>Facilities</li>
        <li>Tariffs</li>
        <li>Allotment, rates &amp; inventory</li>
        <li>Conference &amp; banquets</li>
        <li>Attractions (nearby places to visit)</li>
        <li>Photo gallery</li>
    </ol>
    <p>We look forward to working with your hotel for mutual benefit.</p>
    <p>Team HotelGds.com<br>Customer Support</p>
</div>
