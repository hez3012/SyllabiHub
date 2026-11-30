@extends('layouts.app')

@section('title', 'SyllabiHub Workspace')

@section('content')
    <section class="sh-card">
        <h1>{{ $profile }} workspace</h1>
        <p class="sh-muted">
            Authenticated through FRRS. SyllabiHub stores no password and has no separate role selector.
            The profile follows the currently selected FRRS role and is re-verified on every protected request.
        </p>
        <p>
            <span class="sh-badge sh-badge--info">Authenticated profile: {{ $profile }} ({{ $roleKey }})</span>
            <span class="sh-badge">FRRS subject {{ $subject }}</span>
            <span class="sh-badge">Effective permissions: {{ count($effective) }}</span>
        </p>
    </section>

    <section class="sh-card">
        <h2>Modules</h2>
        <p class="sh-muted">
            Access is evaluated server-side for each module. A module you cannot open is not listed
            with an active link, and a direct URL is rejected with 403.
        </p>
        <div class="sh-grid">
            @foreach ($modules as $moduleKey => $module)
                @php($accessible = in_array($moduleKey, $accessibleModules, true))
                <div class="sh-tile">
                    <h3>{{ $module['label'] }}</h3>
                    <p class="sh-note">{{ $module['purpose'] }}</p>
                    <p>
                        @if ($accessible)
                            <span class="sh-badge sh-badge--ok">Authorized</span>
                            <a href="/modules/{{ $moduleKey }}">Open module</a>
                        @else
                            <span class="sh-badge sh-badge--deny">Not authorized</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="sh-card">
        <h2>Effective permissions by category</h2>
        <p class="sh-muted">
            These are the permissions the server actually evaluates for the current FRRS context.
            Unchecked role defaults are absent, an explicit denial always wins, and resource scope is
            rechecked on each record action.
        </p>

        @foreach ($categories as $categoryKey => $categoryLabel)
            @php($granted = $grantedByCategory[$categoryKey] ?? [])
            <h3>{{ $categoryLabel }} <span class="sh-badge">{{ count($granted) }}</span></h3>
            @if ($granted === [])
                <p class="sh-note">No permission in this category for the current profile.</p>
            @else
                <ul class="sh-perm-list">
                    @foreach ($granted as $permission)
                        <li><span class="sh-code">{{ $permission }}</span></li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    </section>

    @if (in_array('rbac.profiles.view', $effective, true) || in_array('rbac.overrides.delegate', $effective, true) || $hasDelegation)
        <section class="sh-card">
            <h2>Governance</h2>
            <p class="sh-muted">
                Changes here affect SyllabiHub role defaults or bounded account overrides. They never
                change an FRRS institutional role assignment.
            </p>
            <ul>
                @if (in_array('rbac.profiles.view', $effective, true))
                    <li><a href="/rbac/checklists">Global role-default checklists</a></li>
                @endif
                <li><a href="/rbac/overrides">Account permission overrides</a></li>
                @if (in_array('rbac.overrides.delegate', $effective, true))
                    <li><a href="/rbac/delegations">Bounded Admin delegations</a></li>
                    <li><a href="/rbac/history">Permission change history</a></li>
                @endif
            </ul>
        </section>
    @endif
@endsection
