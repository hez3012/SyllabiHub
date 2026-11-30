<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SyllabiHub')</title>
    <link rel="stylesheet" href="/css/syllabihub.css">
</head>
<body>
<header class="sh-topbar">
    <div class="sh-brand">SyllabiHub <span class="sh-muted" style="color:#9ca3af;font-weight:400;">FoR</span></div>
    <div style="display:flex;align-items:center;gap:14px;">
        <span class="sh-role">{{ $navProfile ?? 'Unknown' }}</span>
        <a href="/auth/frrs/back">Go back to FRRS</a>
    </div>
</header>

<div class="sh-shell">
    <nav class="sh-nav" aria-label="SyllabiHub navigation">
        <h2>Home</h2>
        <ul>
            <li><a href="/workspace" class="{{ request()->is('workspace') ? 'is-active' : '' }}">Overview</a></li>
            <li><a href="/modules" class="{{ request()->is('modules') ? 'is-active' : '' }}">Modules</a></li>
        </ul>

        <h2>Workspace</h2>
        <ul>
            @if (in_array('workspace.view', $navEffective ?? [], true))
                <li><a href="/workspaces" class="{{ request()->is('workspaces*') ? 'is-active' : '' }}">My workspaces</a></li>
            @endif
            @if (in_array('templates.source.view', $navEffective ?? [], true) || in_array('templates.mapping.view', $navEffective ?? [], true) || in_array('templates.readiness.view', $navEffective ?? [], true) || in_array('template.package.create', $navEffective ?? [], true))
                <li><a href="/templates" class="{{ request()->is('templates*') ? 'is-active' : '' }}">Templates &amp; documents</a></li>
            @endif
            @if (in_array('handoff.view_own_status', $navEffective ?? [], true) || in_array('handoff.oversight.view', $navEffective ?? [], true))
                <li><a href="/handoffs" class="{{ request()->is('handoffs*') ? 'is-active' : '' }}">Submission handoffs</a></li>
            @endif
            @if (in_array('oversight.reports.view', $navEffective ?? [], true) || in_array('oversight.operational.view', $navEffective ?? [], true) || in_array('oversight.progress.view_own', $navEffective ?? [], true))
                <li><a href="/oversight" class="{{ request()->is('oversight*') ? 'is-active' : '' }}">Academic oversight</a></li>
            @endif
        </ul>

        <h2>Administration</h2>
        <ul>
            @if (in_array('maintenance.view', $navEffective ?? [], true))
                <li><a href="/maintenance" class="{{ request()->is('maintenance*') ? 'is-active' : '' }}">Maintenance</a></li>
            @endif
            @if (in_array('audit.view', $navEffective ?? [], true) || in_array('audit.view.own', $navEffective ?? [], true) || in_array('audit.summary.view', $navEffective ?? [], true) || in_array('audit.operational.view', $navEffective ?? [], true))
                <li><a href="/audit" class="{{ request()->is('audit*') ? 'is-active' : '' }}">Audit trail</a></li>
            @endif
            @if (in_array('system_config.view', $navEffective ?? [], true))
                <li><a href="/settings" class="{{ request()->is('settings*') ? 'is-active' : '' }}">System configuration</a></li>
            @endif
            @if (in_array('public_catalogue.view', $navEffective ?? [], true))
                <li><a href="/catalogue" class="{{ request()->is('catalogue*') ? 'is-active' : '' }}">Public catalogue</a></li>
            @endif
        </ul>

        @php($canGovern = in_array('rbac.profiles.view', $navEffective ?? [], true) || in_array('rbac.overrides.delegate', $navEffective ?? [], true) || ($navHasDelegation ?? false))
        @if ($canGovern)
            <h2>Governance</h2>
            <ul>
                @if (in_array('rbac.profiles.view', $navEffective ?? [], true))
                    <li><a href="/rbac/checklists" class="{{ request()->is('rbac/checklists') ? 'is-active' : '' }}">Global checklists</a></li>
                @endif
                @if (in_array('rbac.overrides.delegate', $navEffective ?? [], true))
                    <li><a href="/rbac/delegations" class="{{ request()->is('rbac/delegations') ? 'is-active' : '' }}">Admin delegations</a></li>
                @endif
                @if (in_array('rbac.permissions.audit.view', $navEffective ?? [], true))
                    <li><a href="/rbac/history" class="{{ request()->is('rbac/history') ? 'is-active' : '' }}">Permission history</a></li>
                @endif
                @if ($navHasDelegation ?? false)
                    <li><a href="/rbac/overrides" class="{{ request()->is('rbac/overrides') ? 'is-active' : '' }}">Account overrides</a></li>
                @endif
            </ul>
        @endif
    </nav>

    <main class="sh-main">
        @if (session('status'))
            <div class="sh-alert sh-alert--ok">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="sh-alert sh-alert--deny">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
