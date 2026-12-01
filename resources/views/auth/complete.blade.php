@extends('layouts.app')

@section('title', 'SyllabiHub · Signed in')
@section('heading', 'Session')

@section('content')
    @include('components.login-scene')

    <div class="sh-stack" style="max-width: 760px;">
        <span class="sh-eyebrow">Signed in via FRRS</span>
        <h1 class="sh-title">Welcome to SyllabiHub.</h1>
        <p class="sh-lead">
            Your FRRS context has been verified and your SyllabiHub session is active.
            Governance pages are available from the sidebar; the full workspace arrives in Phase 4.
        </p>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Session context</h2>
                <span class="sh-badge sh-badge-success">Active</span>
            </div>
            <div class="sh-card-body">
                <div class="sh-status-list">
                    <div class="sh-status-row">
                        <span class="sh-status-label">Role</span>
                        <span class="sh-status-value">{{ ucfirst($context->role_key ?? 'unknown') }}</span>
                    </div>
                    <div class="sh-status-row">
                        <span class="sh-status-label">FRRS subject</span>
                        <span class="sh-status-value sh-mono">{{ $identity->subject ?? '—' }}</span>
                    </div>
                    <div class="sh-status-row">
                        <span class="sh-status-label">Issuer</span>
                        <span class="sh-status-value sh-mono">{{ $identity->issuer ?? '—' }}</span>
                    </div>
                    <div class="sh-status-row">
                        <span class="sh-status-label">Context</span>
                        <span class="sh-status-value sh-mono">{{ $context->context_id ?? '—' }}</span>
                    </div>
                </div>
            </div>
        </section>

        <div class="sh-notice sh-notice-info">
            <div>
                <div class="sh-notice-title">Phase 3 verification surface</div>
                <div>
                    The handoff and per-request FRRS context check are active.
                    Permission checklists and account overrides are available to authorized profiles.
                </div>
            </div>
        </div>
    </div>
@endsection
