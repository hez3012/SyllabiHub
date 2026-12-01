@extends('layouts.app')

@section('title', 'Delegations')
@section('heading', 'Delegations')

@section('content')
    <div class="sh-stack">
        <p class="sh-lead">
            Bounded, expiring, revocable delegation from Super Admin to an Admin account.
            Protected keys can never be delegated.
        </p>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Create delegation</h2>
                <span class="sh-badge sh-badge-warning">Super Admin only</span>
            </div>
            <div class="sh-card-body">
                <form method="POST" action="{{ route('rbac.delegations.store') }}" class="sh-stack">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="sh-label" for="delegated_issuer">Delegated Admin issuer</label>
                            <input class="sh-input" id="delegated_issuer" name="delegated_issuer"
                                   value="{{ old('delegated_issuer', config('services.frrs.issuer')) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="sh-label" for="delegated_subject">Delegated Admin subject</label>
                            <input class="sh-input" id="delegated_subject" name="delegated_subject"
                                   value="{{ old('delegated_subject') }}" required>
                        </div>
                    </div>

                    <div>
                        <span class="sh-label">Target profiles</span>
                        <div class="sh-row">
                            @foreach(['faculty', 'director', 'admin'] as $target)
                                <label class="sh-row" style="gap: 6px;">
                                    <input type="checkbox" name="target_profiles[]" value="{{ $target }}"
                                           @checked(in_array($target, old('target_profiles', []), true))>
                                    <span>{{ ucfirst($target) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="sh-label" for="permission_keys">Permission keys (comma-separated)</label>
                            <input class="sh-input" id="permission_keys" name="permission_keys"
                                   value="{{ old('permission_keys') }}" placeholder="templates.mapping.manage, handoff.retry.manage" required>
                        </div>
                        <div class="col-md-3">
                            <label class="sh-label" for="modules">Modules (optional)</label>
                            <input class="sh-input" id="modules" name="modules"
                                   value="{{ old('modules') }}" placeholder="syllabus_workspace">
                        </div>
                        <div class="col-md-3">
                            <label class="sh-label" for="expires_at">Expires (optional)</label>
                            <input class="sh-input" id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at') }}">
                        </div>
                    </div>

                    <div>
                        <button class="sh-btn sh-btn-primary" type="submit">Create delegation</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Recent delegations</h2>
                <span class="sh-badge sh-badge-neutral">{{ $delegations->count() }}</span>
            </div>
            <div class="sh-card-body">
                @if($delegations->isEmpty())
                    <div class="sh-empty">
                        <div class="sh-empty-title">No delegations yet.</div>
                        <div>Delegation is off by default.</div>
                    </div>
                @else
                    <div class="sh-table-wrap">
                        <table class="sh-table">
                            <thead>
                            <tr>
                                <th>Delegated Admin</th>
                                <th>Target profiles</th>
                                <th>Keys</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($delegations as $delegation)
                                <tr>
                                    <td>
                                        <div class="sh-mono">{{ $delegation->delegated_subject }}</div>
                                        <div class="sh-muted" style="font-size: 12px;">{{ $delegation->delegated_issuer }}</div>
                                    </td>
                                    <td>{{ implode(', ', $delegation->target_profiles ?? []) }}</td>
                                    <td class="sh-mono" style="font-size: 12px;">{{ implode(', ', $delegation->permission_keys ?? []) }}</td>
                                    <td>
                                        @if($delegation->revoked_at)
                                            <span class="sh-badge sh-badge-neutral">Revoked</span>
                                        @elseif($delegation->expires_at && $delegation->expires_at->isPast())
                                            <span class="sh-badge sh-badge-warning">Expired</span>
                                        @else
                                            <span class="sh-badge sh-badge-success">Active</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(! $delegation->revoked_at)
                                            <form method="POST" action="{{ route('rbac.delegations.revoke', $delegation) }}">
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
