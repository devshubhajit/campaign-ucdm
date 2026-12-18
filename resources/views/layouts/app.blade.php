<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Campaign Finder') — Admin Portal</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @php
        $hasInlineErrors = trim($__env->yieldContent('inline_errors')) !== '';
        $flashError = session('error')
            ?: ((! $hasInlineErrors && $errors->any()) ? $errors->first() : null);
    @endphp

    @if (session('success') || $flashError || session('warning'))
        <div
            id="app-flash"
            hidden
            data-success="{{ session('success') }}"
            data-success-title="{{ session('success_title', 'Success') }}"
            data-error="{{ $flashError }}"
            data-warning="{{ session('warning') }}"
            data-warning-title="{{ session('warning_title', 'Warning') }}"
        ></div>
    @endif

    @yield('body')
</body>
</html>
