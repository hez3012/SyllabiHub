<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SyllabiHub') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body>
        <main class="sh-shell">
            <h1 class="sh-shell__title">{{ config('app.name', 'SyllabiHub') }}</h1>
            <p class="sh-shell__lead">
                Application foundation is running. The SyllabiHub interface is built in later sequences.
            </p>
            <dl class="sh-shell__meta">
                <dt>Laravel</dt>
                <dd>{{ app()->version() }}</dd>
                <dt>PHP</dt>
                <dd>{{ PHP_VERSION }}</dd>
                <dt>Environment</dt>
                <dd>{{ app()->environment() }}</dd>
            </dl>
        </main>
    </body>
</html>
