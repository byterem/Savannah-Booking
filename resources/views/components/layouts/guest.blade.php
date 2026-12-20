@props(['title', 'description' => 'Book a table online at restaurants across Nairobi.', 'ogImage' => null])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | Savannah</title>
    <meta name="description" content="{{ $description }}">
    <meta property="og:title" content="{{ $title }} | Savannah">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-ink antialiased">
    <div class="anim-page">
        {{ $slot }}
    </div>
</body>
</html>
