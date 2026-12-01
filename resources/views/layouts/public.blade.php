<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SyllabiHub')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sh-public">
    <a class="visually-hidden-focusable" href="#main">Skip to content</a>

    <header class="sh-public-header">
        <a class="sh-brand" href="{{ url('/') }}" aria-label="SyllabiHub home">
            <span class="sh-brand-mark" aria-hidden="true">
                <img src="{{ asset('brand/syllabihub-logo.png') }}" alt="">
            </span>
            <span>
                <span class="sh-brand-name">SyllabiHub</span>
                <span class="sh-brand-sub" style="color: var(--sh-ink-400);">PUP-Taguig</span>
            </span>
        </a>

        <div class="sh-topbar-actions">
            <a class="sh-btn sh-btn-ghost sh-btn-sm" href="{{ route('public.catalogue') }}">Public catalogue</a>
            <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ url('/') }}">Go back to home page</a>
        </div>
    </header>

    <main id="main" class="sh-public-main">
        @yield('content')
    </main>

    <footer class="sh-public-footer">
        <span>SyllabiHub · PUP-Taguig</span>
        <span class="sh-muted">
            Need help? {{ app(\App\Support\Configuration\ConfigurationService::class)->values()['support_contact'] }}
        </span>
    </footer>

    @include('components.public-notice-modal')
</body>
</html>
