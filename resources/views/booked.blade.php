<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your booking | Savannah Grill</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #faf6f0; color: #2b2118; }
        main { max-width: 440px; margin: 0 auto; padding: 20px; }
        .card { background: #fff; border-radius: 10px; padding: 16px; border: 1px solid #e2d8c8; }
    </style>
</head>
<body>
<main>
    @if ($booking->status === 'confirmed')
        <h1>You're booked!</h1>
    @else
        <h1>Request received</h1>
        <p>The owner will confirm your booking soon.</p>
    @endif
    <div class="card">
        <p><strong>{{ $booking->starts_at->format('l j F, H:i') }}</strong></p>
        <p>{{ $booking->party_size }} people, under the name {{ $booking->name }}</p>
        @if ($booking->deposit_required)
            <p>Deposit of KES {{ number_format($cfg['deposit_amount']) }} is needed. We will contact you to arrange it.</p>
        @endif
    </div>
    <p>Save this page. You can use it to cancel later.</p>
</main>
</body>
</html>
