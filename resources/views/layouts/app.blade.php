@php
    $actor = \App\Support\Http\ActorContext::fromRequest(request());
    $permissions = app(\App\Support\Rbac\PermissionEvaluator::class);

    // The switch is an account-level capability (DEC-183): an account that also
    // holds a governance role keeps the control in faculty mode, while a
    // faculty-only account has none.
    $switchRoles = $actor !== null ? app(\App\Support\Frrs\RoleDirectory::class)->for($actor) : [];
    $canSwitchRole = $actor !== null && app(\App\Support\Frrs\RoleDirectory::class)->canSwitch($switchRoles);

    $navModules = collect(\App\Support\Modules\ModuleRegistry::MODULES)->filter(
        fn (array $module): bool => $actor !== null
            && collect($module['keys'])->contains(fn (string $key): bool => $permissions->allows($actor, $key))
    );

    $currentUrl = url()->current();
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
<body x-data="roleSwitcher(@js($switchRoles))">
    <div class="sh-shell">
        <aside class="sh-sidebar" aria-label="Primary navigation">
            <a class="sh-brand" href="{{ route('modules.index') }}" aria-label="SyllabiHub home">
                <span class="sh-brand-mark" aria-hidden="true">
                    <img src="{{ asset('brand/syllabihub-icon.png') }}" alt="">
                </span>
                <span>
                    <span class="sh-brand-name">SyllabiHub</span>
                    <span class="sh-brand-sub">PUP-Taguig</span>
                </span>
            </a>

            <div class="sh-nav-label">Workspace</div>

            <nav class="sh-nav" aria-label="Workspace sections">
                <a class="sh-nav-link" href="{{ route('modules.index') }}"
                   @if(request()->routeIs('modules.*')) aria-current="page" @endif>
                    Modules
                </a>

                @foreach($navModules as $moduleKey => $module)
                    @php
                        $href = $module['route'] ? route($module['route']) : route('modules.show', $moduleKey);
                    @endphp
                    <a class="sh-nav-link" href="{{ $href }}"
                       @if($currentUrl === $href) aria-current="page" @endif>
                        {{ $module['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="sh-nav-label">Session</div>

            <nav class="sh-nav" aria-label="Session">
                <a class="sh-nav-link" href="{{ route('frrs.complete') }}"
                   @if(request()->routeIs('frrs.complete')) aria-current="page" @endif>
                    Current session
                </a>
            </nav>

            <div class="sh-sidebar-foot">
                <a class="sh-sidebar-ghost" href="{{ route('frrs.back') }}">
                    <i data-lucide="arrow-left" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                    Go back to FRRS
                </a>
            </div>
        </aside>

        <div>
            <header class="sh-topbar">
                <div class="sh-topbar-title">
                    @unless(request()->routeIs('modules.index'))
                        <button class="sh-back" type="button"
                                onclick="if (history.length > 1) { history.back(); } else { window.location.href = '{{ route('modules.index') }}'; }"
                                aria-label="Go back to the previous page" title="Go back">
                            <i data-lucide="arrow-left" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                        </button>
                    @endunless

                    <strong>@yield('heading', 'Workspace')</strong>
                </div>

                <div class="sh-topbar-actions">
                    @if($canSwitchRole)
                        <button class="sh-btn sh-btn-secondary sh-btn-sm" type="button" @click="load()">
                            <i data-lucide="refresh-cw" aria-hidden="true" style="width: 14px; height: 14px;"></i>
                            Switch role
                        </button>
                    @endif

                    <span class="sh-role-chip">
                        {{ $actor ? ucfirst($actor['role_key']).' (via FRRS)' : 'Role context pending' }}
                    </span>
                </div>
            </header>

            <main class="sh-content">
                <div class="sh-content-inner">
                    @include('components.toast')

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    @include('components.public-notice-modal')

    {{-- Switch role: the list always comes from FRRS --}}
    @if($canSwitchRole)
        <div class="sh-modal-backdrop"
             x-show="open" x-cloak
             @keydown.escape.window="close()"
             @click.self="close()"
             role="dialog" aria-modal="true" aria-labelledby="switch-role-title">
            <div class="sh-modal">
                <div class="sh-modal-head">
                    <div>
                        <h2 class="sh-modal-title" id="switch-role-title">Switch role</h2>
                        <div class="sh-modal-subtitle">
                            Your FRRS account decides which roles are available.
                        </div>
                    </div>
                    <button class="sh-icon-btn" type="button" @click="close()" aria-label="Close">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-modal-body sh-stack" style="gap: 10px;">
                    <template x-for="role in roles" :key="role.role_id">
                        <form method="POST" action="{{ route('session.switch-role') }}">
                            @csrf
                            <input type="hidden" name="role_id" :value="role.role_id">
                            <button class="sh-role-option" type="submit" :disabled="role.active">
                                <span x-text="role.label"></span>
                                <span class="sh-badge sh-badge-success" x-show="role.active" x-cloak>Current</span>
                            </button>
                        </form>
                    </template>

                    <p class="sh-muted" style="font-size: 12px; margin: 0;">
                        Switching also changes the role in FRRS, so going back keeps the same role.
                    </p>
                </div>

                <div class="sh-modal-foot">
                    <button class="sh-btn sh-btn-secondary" type="button" @click="close()">Close</button>
                </div>
            </div>
        </div>
    @endif
</body>
</html>
