<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f8fc">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('assets/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/app.css').'?v=3' }}">
    <script src="{{ asset('assets/app.js').'?v=3' }}" defer></script>
</head>
<body class="{{ $layout ?? 'app' }}-layout">
    @yield('body')
</body>
</html>
