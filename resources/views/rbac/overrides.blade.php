@extends('layouts.app')

@section('title', 'Account overrides')
@section('heading', 'Account overrides')

@section('content')
    <div class="sh-stack">
        <p class="sh-lead">
            Individual overrides are scoped to issuer + subject + selected FRRS role.
            Admin may manage the modules it administers; Super Admin governs globally.
            Protected keys and self-targeting are always refused.
        </p>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Create override</h2>
                <span class="sh-badge sh-badge-brand">Scoped</span>
            </div>
            <div class="sh-card-body">
                <form method="POST" action="{{ route('rbac.overrides.store') }}" class="sh-stack">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="sh-label" for="target_issuer">FRRS issuer</label>
                            <input class="sh-input" id="target_issuer" name="target_issuer"
                                   value="{{ old('target_issuer', config('services.frrs.issuer')) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="sh-label" for="target_subject">FRRS subject</label>
                            <input class="sh-input" id="target_subject" name="target_subject"
                                   value="{{ old('target_subject') }}" placeholder="e.g. 12" required>
                        </div>
                        <div class="col-md-4">
                            <label class="sh-label" for="target_role">Selected role</label>
                            <select class="sh-select" id="target_role" name="target_role">
                                @foreach($profiles as $p)
                                    <option value="{{ $p }}" @selected(old('target_role') === $p)>{{ ucfirst($p) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="sh-label" for="permission_key">Permission</label>
                            <select class="sh-select" id="permission_key" name="permission_key">
                                @foreach($categories as $categoryKey => $categoryLabel)
                                    <optgroup label="{{ $categoryLabel }}">
                                        @foreach($keys as $key => $definition)
                                            @if($definition['category'] === $categoryKey && ! $definition['protected'])
                                                <option value="{{ $key }}" @selected(old('permission_key') === $key)>
                                                    {{ $definition['label'] }} ({{ $key }})
                                                </option>
                                            @endif
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="sh-label" for="effect">Effect</label>
                            <select class="sh-select" id="effect" name="effect">
                                <option value="allow">Allow</option>
                                <option value="deny">Deny</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="sh-label" for="expires_at">Expires (optional)</label>
                            <input class="sh-input" id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at') }}">
                        </div>
                    </div>

                    <div>
                        <label class="sh-label" for="reason">Reason (optional)</label>
                        <input class="sh-input" id="reason" name="reason" value="{{ old('reason') }}" maxlength="200">
                    </div>

                    <div>
                        <button class="sh-btn sh-btn-primary" type="submit">Save override</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Recent overrides</h2>
                <span class="sh-badge sh-badge-neutral">{{ $overrides->count() }}</span>
            </div>
            <div class="sh-card-body">
                @if($overrides->isEmpty())
                    <div class="sh-empty">
                        <div class="sh-empty-title">No overrides yet.</div>
                        <div>Create one above when an account needs a scoped exception.</div>
                    </div>
                @else
                    <div class="sh-table-wrap">
                        <table class="sh-table">
                            <thead>
                            <tr>
                                <th>Target</th>
                                <th>Role</th>
                                <th>Permission</th>
                                <th>Effect</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($overrides as $override)
                                <tr>
                                    <td>
                                        <div class="sh-mono">{{ $override->subject }}</div>
                                        <div class="sh-muted" style="font-size: 12px;">{{ $override->issuer }}</div>
                                    </td>
                                    <td>{{ ucfirst($override->role_key) }}</td>
                                    <td>
                                        <div>{{ $keys[$override->permission_key]['label'] ?? $override->permission_key }}</div>
                                        <div class="sh-muted sh-mono" style="font-size: 12px;">{{ $override->permission_key }}</div>
                                    </td>
                                    <td>
                                        <span class="sh-badge {{ $override->effect === 'allow' ? 'sh-badge-success' : 'sh-badge-danger' }}">
                                            {{ $override->effect }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($override->revoked_at)
                                            <span class="sh-badge sh-badge-neutral">Revoked</span>
                                        @elseif($override->expires_at && $override->expires_at->isPast())
                                            <span class="sh-badge sh-badge-warning">Expired</span>
                                        @else
                                            <span class="sh-badge sh-badge-success">Active</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(! $override->revoked_at)
                                            <form method="POST" action="{{ route('rbac.overrides.revoke', $override) }}">
                                                @csrf
                                                <button class="sh-btn sh-btn-secondary sh-btn-sm" type="submit">Revoke</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
