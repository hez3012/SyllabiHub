@extends('layouts.app')

@section('title', 'SyllabiHub Permission Overrides')

@php
    $isAdmin = ($actor['role_key'] ?? null) === 'admin';
@endphp

@section('content')
    <section class="sh-card">
        <h1>Account permission overrides</h1>
        <p class="sh-muted">
            An override is scoped to <span class="sh-code">(FRRS issuer, subject, selected role)</span>.
            It never changes the role default and never crosses profiles: the same person switching FRRS
            roles receives a different SyllabiHub profile with different effective permissions.
        </p>

        @if ($isAdmin)
            <div class="sh-alert sh-alert--info">
                <strong>Delegated Admin scope.</strong>
                @if ($scope['permission_keys'] === [])
                    No live delegation matches this Admin context, so no override may be changed.
                @else
                    Targets: {{ implode(', ', $scope['targets']) }}
                    &middot; Profiles: {{ implode(', ', $scope['profiles']) }}
                    &middot; Keys: {{ count($scope['permission_keys']) }}
                    &middot; Expires: {{ $scope['expires_at'] }}
                @endif
            </div>
        @else
            <div class="sh-alert sh-alert--warn">
                <strong>Super Admin scope.</strong> Global authority, but protected governance keys and the
                Super Admin profile itself remain out of reach for overrides. Self-escalation is denied.
            </div>
        @endif
    </section>

    @if ($canManage)
        <section class="sh-card">
            <h2>Create override</h2>
            <form method="POST" action="/rbac/overrides"
                  onsubmit="return confirm('Create this account override? It is audited and expires automatically.');">
                @csrf

                <div class="sh-form-row">
                    <label for="target_subject">Target FRRS subject</label>
                    @if ($isAdmin && $scope['targets'] !== [])
                        <select id="target_subject" name="target_subject" required>
                            @foreach ($scope['targets'] as $target)
                                <option value="{{ $target }}">{{ $target }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="target_subject" name="target_subject" inputmode="numeric" required>
                    @endif
                </div>

                <div class="sh-form-row">
                    <label for="target_role_key">Target profile</label>
                    <select id="target_role_key" name="target_role_key" required>
                        @foreach ($profiles as $profileKey => $profileLabel)
                            @continue($profileKey === 'superadmin')
                            @continue($isAdmin && ! in_array($profileKey, $scope['profiles'], true))
                            <option value="{{ $profileKey }}">{{ $profileLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sh-form-row">
                    <label for="permission_key">Permission key</label>
                    <select id="permission_key" name="permission_key" required>
                        @foreach ($byCategory as $categoryKey => $definitions)
                            @php
                                $options = array_filter(
                                    $definitions,
                                    fn ($definition, $key) => ! $definition['protected']
                                        && (! $isAdmin || in_array($key, $scope['permission_keys'], true)),
                                    ARRAY_FILTER_USE_BOTH
                                );
                            @endphp
                            @if ($options !== [])
                                <optgroup label="{{ \App\Support\Rbac\PermissionRegistry::CATEGORIES[$categoryKey] }}">
                                    @foreach ($options as $permissionKey => $definition)
                                        <option value="{{ $permissionKey }}">
                                            {{ $permissionKey }} — {{ $definition['label'] }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="sh-form-row">
                    <label for="effect">Effect</label>
                    <select id="effect" name="effect" required>
                        <option value="deny">Deny (always wins over an allow)</option>
                        <option value="allow">Allow (additional individual grant)</option>
                    </select>
                </div>

                <div class="sh-form-row">
                    <label for="reason">Reason</label>
                    <input id="reason" name="reason" maxlength="255" required>
                </div>

                <div class="sh-form-row">
                    <label for="expires_at">Expires at</label>
                    <input id="expires_at" type="datetime-local" name="expires_at" required>
                </div>

                <button type="submit" class="sh-btn">Create override</button>
            </form>
        </section>
    @else
        <section class="sh-card">
            <p class="sh-note">Your current profile has no override-management authority.</p>
        </section>
    @endif

    <section class="sh-card">
        <h2>Inspect effective permissions</h2>
        @if ($canManage)
            <form method="GET" action="/rbac/overrides">
                <div class="sh-form-row">
                    <label for="preview_subject">Subject</label>
                    @if ($isAdmin && $scope['targets'] !== [])
                        <select id="preview_subject" name="preview_subject">
                            @foreach ($scope['targets'] as $target)
                                <option value="{{ $target }}" @selected(($preview['subject'] ?? '') === $target)>{{ $target }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="preview_subject" name="preview_subject" inputmode="numeric"
                               value="{{ $preview['subject'] ?? '' }}">
                    @endif
                </div>
                <div class="sh-form-row">
                    <label for="preview_profile">Profile</label>
                    <select id="preview_profile" name="preview_profile">
                        @foreach ($profiles as $profileKey => $profileLabel)
                            @continue($profileKey === 'superadmin')
                            @continue($isAdmin && ! in_array($profileKey, $scope['profiles'], true))
                            <option value="{{ $profileKey }}" @selected(($preview['profile'] ?? '') === $profileKey)>{{ $profileLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="sh-btn sh-btn--ghost">Evaluate</button>
            </form>

            @if ($preview)
                <h3>{{ $preview['profile'] }} / subject {{ $preview['subject'] }}</h3>
                @if ($preview['permissions'] === [])
                    <p class="sh-note">No permission is granted in this inspectable scope.</p>
                @else
                    <ul class="sh-perm-list">
                        @foreach ($preview['permissions'] as $permission)
                            <li><span class="sh-code">{{ $permission }}</span></li>
                        @endforeach
                    </ul>
                @endif
            @endif
        @else
            <p class="sh-note">Inspection requires override-view authority within the current scope.</p>
        @endif
    </section>

    <section class="sh-card">
        <h2>Existing overrides</h2>
        @if ($overrides->isEmpty())
            <p class="sh-note">No override exists in the current visible scope.</p>
        @else
            <table class="sh-table">
                <thead>
                <tr><th>Subject</th><th>Profile</th><th>Permission</th><th>Effect</th><th>Expires</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                @foreach ($overrides as $override)
                    <tr>
                        <td>{{ $override->external_subject }}</td>
                        <td>{{ $override->role_key }}</td>
                        <td><span class="sh-code">{{ $override->permission_key }}</span></td>
                        <td>
                            <span class="sh-badge {{ $override->effect === 'deny' ? 'sh-badge--deny' : 'sh-badge--ok' }}">
                                {{ $override->effect }}
                            </span>
                        </td>
                        <td>{{ optional($override->expires_at)->toIso8601String() }}</td>
                        <td>{{ $override->revoked_at ? 'revoked' : ($override->isActive() ? 'active' : 'expired') }}</td>
                        <td>
                            @if ($canManage && $override->revoked_at === null)
                                <form method="POST" action="/rbac/overrides/{{ $override->id }}/revoke"
                                      onsubmit="return confirm('Revoke this override?');">
                                    @csrf
                                    <button type="submit" class="sh-btn sh-btn--danger">Revoke</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
