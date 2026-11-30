@extends('layouts.app')

@section('title', 'SyllabiHub Permission Checklists')

@section('content')
    <section class="sh-card">
        <h1>Global permission checklists</h1>
        <p class="sh-muted">
            These are <strong>SyllabiHub role defaults</strong> for the profile mapped from the currently
            selected FRRS role. They never change an FRRS institutional role or permission. A HAP Admin and
            the HAP Super Admin are the same FRRS person: each profile is evaluated separately, and
            permissions are never combined across profiles.
        </p>

        @if (! $canEdit)
            <div class="sh-alert sh-alert--warn">
                Your current mapped profile cannot edit global defaults. Only the mapped Super Admin profile
                may change them.
            </div>
        @endif

        <p class="sh-note">
            {{ count(\App\Support\Rbac\PermissionRegistry::all()) }} action keys,
            {{ count($categories) }} categories. Protected governance keys are shown but cannot be disabled.
            Unchecked means the profile receives no automatic grant; an explicitly authorized individual
            grant may still apply unless a denial or protection forbids it.
        </p>
    </section>

    <form method="POST" action="/rbac/checklists"
          onsubmit="return confirm('Apply these role-default changes? They take effect on the next protected request.');">
        @csrf

        @foreach ($categories as $categoryKey => $categoryLabel)
            @php($definitions = $byCategory[$categoryKey] ?? [])
            <section class="sh-card">
                <h2>{{ $categoryLabel }}</h2>
                <table class="sh-table">
                    <thead>
                    <tr>
                        <th style="min-width:280px;">Action and resource scope</th>
                        @foreach ($profiles as $profileKey => $profileLabel)
                            <th style="width:110px;">{{ $profileLabel }}</th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($definitions as $permissionKey => $definition)
                        <tr>
                            <td>
                                {{ $definition['label'] }}
                                @if ($definition['protected'])
                                    <span class="sh-badge sh-badge--warn">Protected</span>
                                @endif
                                <div class="sh-note"><span class="sh-code">{{ $permissionKey }}</span></div>
                                <div class="sh-note">{{ $definition['description'] }}</div>
                                <div class="sh-note">
                                    Scope: {{ $scopes[$definition['scope']] ?? $definition['scope'] }}
                                    &middot; Status: {{ $definition['status'] }}
                                </div>
                            </td>
                            @foreach ($profiles as $profileKey => $profileLabel)
                                <td>
                                    @if ($definition['protected'])
                                        <span class="sh-badge">Fixed</span>
                                    @else
                                        <label class="sh-check">
                                            <input type="checkbox"
                                                   name="defaults[{{ $profileKey }}][{{ $permissionKey }}]"
                                                   value="allow"
                                                   @checked(($defaults[$profileKey.'.'.$permissionKey]->effect ?? 'deny') === 'allow')
                                                   @disabled(! $canEdit)>
                                            Allow
                                        </label>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        @endforeach

        @if ($canEdit)
            <p><button type="submit" class="sh-btn">Save global defaults</button></p>
        @endif
    </form>

    <section class="sh-card">
        <h2>Recent checklist changes</h2>
        @if ($recentChanges->isEmpty())
            <p class="sh-note">No checklist change has been recorded yet.</p>
        @else
            <table class="sh-table">
                <thead><tr><th>Occurred</th><th>Actor</th><th>Action</th><th>Result</th></tr></thead>
                <tbody>
                @foreach ($recentChanges as $change)
                    <tr>
                        <td>{{ $change->occurred_at }}</td>
                        <td>{{ $change->actor_subject }} / {{ $change->actor_role_key }}</td>
                        <td>{{ $change->action }}</td>
                        <td>{{ $change->result }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
