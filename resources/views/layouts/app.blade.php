{{-- Phase 3 authenticated shell. Navigation is extended in later phases. --}}
@php
    $actor = \App\Support\Http\ActorContext::fromRequest(request());
    $permissions = app(\App\Support\Rbac\PermissionEvaluator::class);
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
            <a class="sh-brand" href="{{ route('frrs.complete') }}">
                <span class="sh-brand-mark" aria-hidden="true">S</span>
                <span class="sh-brand-name">SyllabiHub</span>
            </a>

            <nav class="sh-nav" aria-label="Workspace sections">
                <a class="sh-nav-link" href="{{ route('frrs.complete') }}">Session</a>

                @if($actor && $permissions->allows($actor, 'rbac.profiles.view'))
                    <a class="sh-nav-link" href="{{ route('rbac.checklists') }}">Permission checklists</a>
                @endif

                @if($actor && $permissions->allows($actor, 'rbac.overrides.view'))
                    <a class="sh-nav-link" href="{{ route('rbac.overrides') }}">Account overrides</a>
                @endif

                @if($actor && $permissions->allows($actor, 'rbac.overrides.delegate'))
                    <a class="sh-nav-link" href="{{ route('rbac.delegations') }}">Delegations</a>
                @endif

                @if($actor && $permissions->allows($actor, 'rbac.permissions.audit.view'))
                    <a class="sh-nav-link" href="{{ route('rbac.history') }}">Permission history</a>
                @endif
            </nav>

            <div style="margin-top: auto;">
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
                <span class="sh-role-chip">
                    {{ $actor ? ucfirst($actor['role_key']).' (via FRRS)' : 'Role context pending' }}
                </span>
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
