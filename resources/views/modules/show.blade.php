@extends('layouts.app')

@section('title', $module['label'])

@section('content')
    <section class="sh-card">
        <p class="sh-note"><a href="/modules">&larr; All modules</a></p>
        <h1>{{ $module['label'] }}</h1>
        <p class="sh-muted">{{ $module['purpose'] }}</p>
        <p>
            <span class="sh-badge {{ $module['status'] === 'IMPLEMENTED' ? 'sh-badge--ok' : ($module['status'] === 'PARTIAL' ? 'sh-badge--warn' : '') }}">
                {{ \App\Support\Modules\ModuleRegistry::STATUS_LABELS[$module['status']] ?? $module['status'] }}
            </span>
            <span class="sh-badge sh-badge--info">{{ $profile }}</span>
        </p>
    </section>

    <section class="sh-card">
        <h2>Operational facts</h2>
        <table class="sh-table">
            <tbody>
            @foreach ($facts as $label => $value)
                <tr>
                    <th style="width:250px;">{{ $label }}</th>
                    <td>{{ $value }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section class="sh-card">
        <h2>Actions enforced in this module</h2>
        <p class="sh-muted">
            Every key below is evaluated server-side for the current FRRS context. The scope column
            states whose data the action may touch; holding a key never widens that scope.
        </p>
        <table class="sh-table">
            <thead>
            <tr><th>Action</th><th>Key</th><th>Scope</th><th>Your result</th></tr>
            </thead>
            <tbody>
            @foreach ($categoryPermissions as $permissionKey => $definition)
                <tr>
                    <td>
                        {{ $definition['label'] }}
                        @if ($definition['protected'])
                            <span class="sh-badge sh-badge--warn">Protected</span>
                        @endif
                        <div class="sh-note">{{ $definition['description'] }}</div>
                    </td>
                    <td><span class="sh-code">{{ $permissionKey }}</span></td>
                    <td class="sh-note">{{ \App\Support\Rbac\PermissionRegistry::SCOPE_LABELS[$definition['scope']] ?? $definition['scope'] }}</td>
                    <td>
                        @if (in_array($permissionKey, $effective, true))
                            <span class="sh-badge sh-badge--ok">Allowed</span>
                        @else
                            <span class="sh-badge sh-badge--deny">Denied</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    @php($links = [
        'workspace' => array_values(array_filter([
            in_array('workspace.view', $effective, true) ? ['label' => 'My workspaces', 'href' => '/workspaces'] : null,
            in_array('workspace.create', $effective, true) ? ['label' => 'Create workspace', 'href' => '/workspaces/create'] : null,
            in_array('workspace.oversight.view', $effective, true) ? ['label' => 'Oversight summary', 'href' => '/oversight'] : null,
        ])),
        'templates' => [['label' => 'Template readiness', 'href' => '/templates']],
        'handoffs' => [['label' => 'Handoff monitoring', 'href' => '/handoffs']],
        'oversight' => [['label' => 'Academic oversight', 'href' => '/oversight']],
        'maintenance' => [['label' => 'Maintenance', 'href' => '/maintenance']],
        'configuration' => [['label' => 'System configuration', 'href' => '/settings']],
        'catalogue' => array_values(array_filter([
            in_array('public_catalogue.view', $effective, true) ? ['label' => 'Catalogue administration', 'href' => '/catalogue'] : null,
        ])),
    ][$moduleKey] ?? [])

    @if ($links !== [])
        <section class="sh-card">
            <h2>Open</h2>
            <ul class="sh-quick">
                @foreach ($links as $link)
                    <li><a href="{{ $link['href'] }}">{{ $link['label'] }}</a></li>
                @endforeach
                @if ($moduleKey === 'catalogue')
                    <li><a href="/public/catalogue" target="_blank" rel="noopener">View the public catalogue</a></li>
                @endif
            </ul>
        </section>
    @endif

    @if ($moduleKey === 'users')
        <section class="sh-card">
            <h2>Permission management</h2>
            <ul>
                @if (in_array('rbac.profiles.view', $effective, true))
                    <li><a href="/rbac/checklists">Global role-default checklists</a> (Super Admin only)</li>
                @endif
                @if (in_array('rbac.overrides.view', $effective, true) || in_array('rbac.overrides.manage', $effective, true))
                    <li><a href="/rbac/overrides">Account permission overrides</a></li>
                @endif
                @if (in_array('rbac.overrides.delegate', $effective, true))
                    <li><a href="/rbac/delegations">Bounded Admin delegations</a></li>
                @endif
                @if (in_array('rbac.permissions.audit.view', $effective, true))
                    <li><a href="/rbac/history">Permission change history</a></li>
                @endif
            </ul>
        </section>
    @endif

    @if ($moduleKey === 'audit')
        <section class="sh-card">
            <h2>Visible audit events</h2>
            @if ($events === [])
                <p class="sh-note">No audit events are visible to the current profile.</p>
            @else
                <table class="sh-table">
                    <thead>
                    <tr><th>Occurred</th><th>Event</th><th>Action</th><th>Result</th><th>Reason</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td>{{ $event->occurred_at }}</td>
                            <td><span class="sh-code">{{ $event->event_type }}</span></td>
                            <td>{{ $event->action }}</td>
                            <td>{{ $event->result }}</td>
                            <td>{{ $event->reason_code }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
            <p><a href="/audit">Open the full audit trail surface</a></p>
        </section>
    @endif
@endsection
