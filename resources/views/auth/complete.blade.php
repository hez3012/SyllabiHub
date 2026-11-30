@extends('layouts.public')

@section('title', 'SyllabiHub · Signed in')

@section('content')
    <div class="sh-stack" style="max-width: 720px; margin: 0 auto;">
        <span class="sh-eyebrow">Signed in via FRRS</span>
        <h1 class="sh-title">Welcome to SyllabiHub.</h1>
        <p class="sh-lead">
            Your FRRS context has been verified and your SyllabiHub session is active.
            The full workspace arrives in Phase 4.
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
            <div class="sh-card-foot">
                <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('frrs.back') }}">
                    Go back to FRRS
                </a>
            </div>
        </section>

        <div class="sh-notice sh-notice-info">
            <div>
                <div class="sh-notice-title">Phase 2 verification surface</div>
                <div>
                    This page proves the handoff and per-request FRRS context check.
                    Navigation, workspaces and the public catalogue are built in later phases.
                </div>
            </div>
        </div>
    </div>
@endsection
