<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book a table | Savannah Grill</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #faf6f0; color: #2b2118; }
        main { max-width: 440px; margin: 0 auto; padding: 20px; }
        label { display: block; margin-top: 14px; font-weight: 600; }
        input, select, button { width: 100%; font-size: 16px; padding: 12px; margin-top: 6px; box-sizing: border-box; border: 1px solid #b9a98f; border-radius: 8px; }
        button { background: #b4471f; color: #fff; border: 0; font-weight: 700; margin-top: 22px; }
        .error { color: #b00020; font-size: 14px; margin-top: 4px; }
        .note { font-size: 14px; color: #6b5b48; }
    </style>
</head>
<body>
<main>
    <h1>Book a table</h1>
    <p class="note">Open Tuesday to Sunday, 11:00 to 22:00. Your table is held for 90 minutes.</p>

    <form method="POST" action="{{ route('booking.store') }}">
        @csrf
        <label for="date">Date</label>
        <input id="date" type="date" name="date" value="{{ old('date') }}" min="{{ now()->toDateString() }}" required>
        @error('date')<div class="error">{{ $message }}</div>@enderror

        <label for="party_size">How many people?</label>
        <select id="party_size" name="party_size" required>
            @for ($i = 1; $i <= $cfg['max_party']; $i++)
                <option value="{{ $i }}" @selected(old('party_size', 2) == $i)>{{ $i }}</option>
            @endfor
        </select>
        @error('party_size')<div class="error">{{ $message }}</div>@enderror
        <div class="note">Groups of {{ $cfg['deposit_from'] }} or more pay a KES {{ number_format($cfg['deposit_amount']) }} deposit.</div>

        <label for="time">Time</label>
        <select id="time" name="time" required>
            @foreach ($slots as $slot)
                <option value="{{ $slot }}" @selected(old('time') === $slot)>{{ $slot }}</option>
            @endforeach
        </select>
        @error('time')<div class="error">{{ $message }}</div>@enderror

        <label for="name">Your name</label>
        <input id="name" name="name" value="{{ old('name') }}" maxlength="80" required autocomplete="name">
        @error('name')<div class="error">{{ $message }}</div>@enderror

        <label for="phone">Phone number</label>
        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="0712 345 678" required autocomplete="tel">
        @error('phone')<div class="error">{{ $message }}</div>@enderror

        <button type="submit">Book my table</button>
    </form>
</main>
</body>
</html>
