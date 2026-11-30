{{-- Phase 3/4 authenticated shell. Navigation is extended in later phases. --}}
@php
    $actor = \App\Support\Http\ActorContext::fromRequest(request());
    $permissions = app(\App\Support\Rbac\PermissionEvaluator::class);
    $navModules = collect(\App\Support\Modules\ModuleRegistry::MODULES)->filter(
        fn (array $module): bool => $actor !== null
            && collect($module['keys'])->contains(fn (string $key): bool => $permissions->allows($actor, $key))
    );
@endphp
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
            <a class="sh-brand" href="{{ route('modules.index') }}">
                <span class="sh-brand-mark" aria-hidden="true">S</span>
                <span class="sh-brand-name">SyllabiHub</span>
            </a>

            <nav class="sh-nav" aria-label="Workspace sections">
                <a class="sh-nav-link" href="{{ route('modules.index') }}">Modules</a>

                @foreach($navModules as $moduleKey => $module)
                    <a class="sh-nav-link" href="{{ route('modules.show', $moduleKey) }}">{{ $module['label'] }}</a>
                @endforeach
            </nav>

            <div class="sh-muted" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; padding: 0 8px;">
                Session
            </div>
            <nav class="sh-nav" aria-label="Session">
                <a class="sh-nav-link" href="{{ route('frrs.complete') }}">Current session</a>
            </nav>

            <div style="margin-top: auto; display: flex; flex-direction: column; gap: 8px;">
                <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('frrs.back') }}">
                    Go back to FRRS
                </a>
            </div>
        </aside>

        <div>
            <header class="sh-topbar">
                <div class="sh-row">
                    <strong>@yield('heading', 'Workspace')</strong>
                </div>
                <div class="sh-row">
                    <span class="sh-role-chip">
                        {{ $actor ? ucfirst($actor['role_key']).' (via FRRS)' : 'Role context pending' }}
                    </span>
                    <a class="sh-btn sh-btn-ghost sh-btn-sm"
                       href="{{ rtrim((string) config('services.frrs.base_url'), '/') }}/access-control">
                        Switch role in FRRS
                    </a>
                </div>
            </header>

            <main class="sh-content">
                @if(session('status'))
                    <div class="sh-notice sh-notice-success" style="margin-bottom: 16px;">
                        <div>
                            <div class="sh-notice-title">Saved</div>
                            <div>{{ session('status') }}</div>
                        </div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="sh-notice sh-notice-danger" style="margin-bottom: 16px;">
                        <div>
                            <div class="sh-notice-title">Action not completed</div>
                            <div>{{ $errors->first() }}</div>
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
