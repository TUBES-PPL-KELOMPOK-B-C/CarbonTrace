<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Preview PBI-17 — CarbonTrace</title>
    @vite(['resources/css/app.css', 'resources/css/rekomendasi-aksi-365.css', 'resources/js/rekomendasi-preview-365.js'])
</head>
<body>
    <header class="preview-365__header"><a href="{{ url('/') }}" class="preview-365__brand">CARBONTRACE</a><span class="preview-365__label">PREVIEW PBI-17</span></header>
    <main>@yield('content')</main>
</body>
</html>
