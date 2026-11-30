<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SyllabiHub')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="sh-shell">
        <aside class="sh-sidebar" aria-label="Primary navigation">
            <a class="sh-brand" href="{{ url('/') }}">
                <span class="sh-brand-mark" aria-hidden="true">S</span>
                <span class="sh-brand-name">SyllabiHub</span>
            </a>

            <nav class="sh-nav">
                <span class="sh-muted" style="font-size: 12px; padding: 0 8px;">
                    Navigation is enabled in Phase 4.
                </span>
            </nav>

            <div style="margin-top: auto;">
                <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ url('/') }}">
                    Go back to FRRS
                </a>
            </div>
        </aside>

        <div>
            <header class="sh-topbar">
                <div class="sh-row">
                    <strong>@yield('heading', 'Workspace')</strong>
                </div>
                <span class="sh-role-chip">Role context pending</span>
            </header>

            <main class="sh-content">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
