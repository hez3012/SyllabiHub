@extends('layouts.app')

@section('title', 'SyllabiHub shell')

@section('content')
    <section class="sh-card">
        <h1>{{ $profile }} shell</h1>
        <p class="sh-muted">
            Authenticated through FRRS. SyllabiHub stores no password and has no separate role selector.
            The profile follows the currently selected FRRS role and is re-verified on every protected request.
        </p>
        <p>
            <span class="sh-badge sh-badge--info">Authenticated profile: {{ $profile }} ({{ $actor['role_key'] }})</span>
            <span class="sh-badge">Effective permissions: {{ count($effective) }}</span>
            <span class="sh-badge">Active workspaces: {{ $workspaceCount }}</span>
            <span class="sh-badge">Handoff attempts: {{ $handoffCount }}</span>
        </p>
    </section>

    @if ($notices->isNotEmpty())
        <section class="sh-card">
            <h2>Maintenance notices</h2>
            @foreach ($notices as $notice)
                <div class="sh-alert sh-alert--{{ $notice->severity === 'critical' ? 'deny' : ($notice->severity === 'warning' ? 'warn' : 'ok') }}">
                    <strong>{{ $notice->title }}</strong><br>
                    {{ $notice->body }}
                </div>
            @endforeach
        </section>
    @endif

    <section class="sh-card">
        <h2>Quick actions</h2>
        <ul class="sh-quick">
            @if (in_array('workspace.view', $effective, true))
                <li><a href="/workspaces">My syllabus workspaces</a></li>
            @endif
            @if (in_array('workspace.create', $effective, true))
                <li><a href="/workspaces/create">Create a workspace</a></li>
            @endif
            @if (in_array('handoff.view_own_status', $effective, true) || in_array('handoff.oversight.view', $effective, true))
                <li><a href="/handoffs">Submission handoff monitoring</a></li>
            @endif
            @if (in_array('templates.mapping.view', $effective, true) || in_array('templates.readiness.view', $effective, true) || in_array('template.package.create', $effective, true))
                <li><a href="/templates">Template readiness</a></li>
            @endif
            @if (in_array('oversight.reports.view', $effective, true) || in_array('oversight.operational.view', $effective, true) || in_array('oversight.progress.view_own', $effective, true))
                <li><a href="/oversight">Academic oversight</a></li>
            @endif
            @if (in_array('maintenance.manage', $effective, true))
                <li><a href="/maintenance">Maintenance management</a></li>
            @endif
            @if (in_array('system_config.manage', $effective, true))
                <li><a href="/settings">System configuration</a></li>
            @endif
            @if (in_array('public_catalogue.maintenance.manage', $effective, true))
                <li><a href="/catalogue">Catalogue administration</a></li>
            @endif
        </ul>
    </section>

    <section class="sh-card">
        <h2>Nine approved modules</h2>
        <p class="sh-muted">Access is evaluated server-side for each module.</p>
        <table class="sh-table">
            <thead><tr><th>#</th><th>Module</th><th>Status</th><th>Your access</th></tr></thead>
            <tbody>
            @foreach ($modules as $moduleKey => $module)
                @php($allowed = in_array($moduleKey, $accessible, true))
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        @if ($allowed)
                            <a href="/modules/{{ $moduleKey }}">{{ $module['label'] }}</a>
                        @else
                            {{ $module['label'] }}
                        @endif
                        <div class="sh-note">{{ $module['purpose'] }}</div>
                    </td>
                    <td>
                        <span class="sh-badge {{ $module['status'] === 'IMPLEMENTED' ? 'sh-badge--ok' : ($module['status'] === 'PARTIAL' ? 'sh-badge--warn' : '') }}">
                            {{ \App\Support\Modules\ModuleRegistry::STATUS_LABELS[$module['status']] ?? $module['status'] }}
                        </span>
                    </td>
                    <td>
                        @if ($allowed)
                            <span class="sh-badge sh-badge--ok">Authorized</span>
                        @else
                            <span class="sh-badge sh-badge--deny">Not authorized</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
@endsection
