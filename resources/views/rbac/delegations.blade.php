@extends('layouts.app')

@section('title', 'SyllabiHub Admin Delegations')

@section('content')
    <section class="sh-card">
        <h1>Bounded Admin override delegations</h1>
        <p class="sh-muted">
            A delegation is the only way an Admin profile may manage account overrides. It is explicit,
            bounded to the named FRRS subjects, profiles and permission keys, time-limited, revocable and
            audited. It cannot target the Super Admin profile, and it cannot be re-delegated.
        </p>
        <p class="sh-note">
            Delegation grants management authority only. It does not give the Admin any faculty workspace,
            document or audit access.
        </p>
    </section>

    <section class="sh-card">
        <h2>Create delegation</h2>
        <form method="POST" action="/rbac/delegations"
              onsubmit="return confirm('Create this bounded delegation? It is audited and expires automatically.');">
            @csrf

            <div class="sh-form-row">
                <label for="delegatee_subject">Admin FRRS subject</label>
                <input id="delegatee_subject" name="delegatee_subject" inputmode="numeric" required>
                <div class="sh-note">The Admin account that receives the bounded authority. Self-delegation is rejected.</div>
            </div>

            <div class="sh-form-row">
                <label for="target_subjects">Target FRRS subjects (comma-separated)</label>
                <input id="target_subjects" name="target_subjects" required>
                <div class="sh-note">Only these accounts can receive overrides from the delegatee.</div>
            </div>

            <div class="sh-form-row">
                <label>Target profiles</label>
                @foreach ($profiles as $profileKey => $profileLabel)
                    @continue($profileKey === 'superadmin')
                    <label class="sh-check" style="display:flex;margin-bottom:4px;">
                        <input type="checkbox" name="target_profile_keys[]" value="{{ $profileKey }}">
                        {{ $profileLabel }}
                    </label>
                @endforeach
                <div class="sh-note">The Super Admin profile is not a valid delegation target.</div>
            </div>

            <div class="sh-form-row">
                <label>Permission keys</label>
                @foreach ($byCategory as $categoryKey => $definitions)
                    <fieldset style="border:1px solid var(--sh-line);border-radius:8px;margin:0 0 10px;padding:8px 12px;">
                        <legend class="sh-note">{{ \App\Support\Rbac\PermissionRegistry::CATEGORIES[$categoryKey] }}</legend>
                        @foreach ($definitions as $permissionKey => $definition)
                            @continue($definition['protected'])
                            <label class="sh-check" style="display:flex;margin-bottom:2px;">
                                <input type="checkbox" name="permission_keys[]" value="{{ $permissionKey }}">
                                <span><span class="sh-code">{{ $permissionKey }}</span> — {{ $definition['label'] }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
                <div class="sh-note">Protected governance keys are excluded by design.</div>
            </div>

            <div class="sh-form-row">
                <label for="reason">Reason</label>
                <input id="reason" name="reason" maxlength="255" required>
            </div>

            <div class="sh-form-row">
                <label for="expires_at">Expires at (maximum one year)</label>
                <input id="expires_at" type="datetime-local" name="expires_at" required>
            </div>

            <button type="submit" class="sh-btn">Create delegation</button>
        </form>
    </section>

    <section class="sh-card">
        <h2>Existing delegations</h2>
        @if ($delegations->isEmpty())
            <p class="sh-note">No delegation exists.</p>
        @else
            <table class="sh-table">
                <thead>
                <tr><th>Admin subject</th><th>Target subjects</th><th>Profiles</th><th>Permissions</th><th>Expires</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                @foreach ($delegations as $delegation)
                    <tr>
                        <td>{{ $delegation->delegatee_subject }}</td>
                        <td>{{ implode(', ', $delegation->target_subjects ?? []) }}</td>
                        <td>{{ implode(', ', $delegation->target_profile_keys ?? []) }}</td>
                        <td>
                            <span class="sh-note">{{ count($delegation->permission_keys ?? []) }} keys</span>
                            <details>
                                <summary class="sh-note">Show keys</summary>
                                <ul class="sh-perm-list">
                                    @foreach ($delegation->permission_keys ?? [] as $key)
                                        <li><span class="sh-code">{{ $key }}</span></li>
                                    @endforeach
                                </ul>
                            </details>
                        </td>
                        <td>{{ optional($delegation->expires_at)->toIso8601String() }}</td>
                        <td>{{ $delegation->revoked_at ? 'revoked' : ($delegation->isActive() ? 'active' : 'expired') }}</td>
                        <td>
                            @if ($delegation->revoked_at === null)
                                <form method="POST" action="/rbac/delegations/{{ $delegation->id }}/revoke"
                                      onsubmit="return confirm('Revoke this delegation immediately?');">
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
