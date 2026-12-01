@extends('layouts.public')

@section('title', 'SyllabiHub · Prepare, review, publish')

@section('content')
    <section class="home-hero" aria-labelledby="home-title">
        <div class="home-hero-copy">
            <span class="home-kicker">PUP-Taguig · Course syllabi</span>

            <h1 class="home-title" id="home-title">
                Every course syllabus, <em>prepared, reviewed and published</em> in one place.
            </h1>

            <p class="home-lead">
                SyllabiHub is the faculty workspace that completes FRRS. Start from the finalized
                course template, keep every revision, and send your syllabus to the Director for
                approval — then let the whole campus read the approved version.
            </p>

            <div class="home-actions">
                <a class="sh-btn home-btn-light" href="{{ route('frrs.redirect') }}">
                    <i data-lucide="log-in" aria-hidden="true" style="width: 16px; height: 16px;"></i>
                    Login Locally via FRRS
                </a>
                <a class="sh-btn home-btn-outline" href="{{ route('public.catalogue') }}">
                    <i data-lucide="book-open" aria-hidden="true" style="width: 16px; height: 16px;"></i>
                    Public View Access
                </a>
            </div>

            <p class="home-lead" style="font-size: 12.5px; margin: 0; color: rgba(255, 255, 255, 0.62);">
                Sign-in uses your FRRS account — no separate SyllabiHub password.
            </p>
        </div>

        <div class="home-visual" aria-hidden="true">
            <span class="home-visual-glow"></span>
            <img src="{{ asset('brand/syllabihub-logo.png') }}" alt="">
        </div>
    </section>

    <div class="home-strip">
        <div class="home-fact">
            <div class="home-fact-label">Identity</div>
            <div class="home-fact-value">FRRS account</div>
        </div>
        <div class="home-fact">
            <div class="home-fact-label">Approval</div>
            <div class="home-fact-value">Director decision</div>
        </div>
        <div class="home-fact">
            <div class="home-fact-label">Published</div>
            <div class="home-fact-value">Official version</div>
        </div>
        <div class="home-fact">
            <div class="home-fact-label">History</div>
            <div class="home-fact-value">Every revision kept</div>
        </div>
    </div>

    <section class="home-section" aria-labelledby="access-heading">
        <div class="home-section-head">
            <div>
                <span class="sh-eyebrow">Access</span>
                <h2 class="sh-title-sm" id="access-heading" style="margin-top: 4px;">Choose how you enter</h2>
            </div>
            <p class="sh-muted" style="font-size: 13px; max-width: 420px;">
                Three doors, one system. The public catalogue needs no account at all.
            </p>
        </div>

        <div class="home-access">
            <article class="home-access-card">
                <span class="home-access-icon">
                    <i data-lucide="log-in" aria-hidden="true" style="width: 20px; height: 20px;"></i>
                </span>
                <h3>Login Locally via FRRS</h3>
                <p>
                    Sign in with your FRRS account. After FRRS role selection you return here in
                    the same tab.
                </p>
                <a class="sh-btn sh-btn-primary" href="{{ route('frrs.redirect') }}">
                    Login Locally via FRRS
                </a>
                <div class="home-access-note">Same tab · no separate SyllabiHub password</div>
            </article>

            <article class="home-access-card is-static" aria-disabled="true">
                <span class="home-access-icon" style="background: var(--sh-surface-muted); color: var(--sh-ink-400);">
                    <i data-lucide="shield-check" aria-hidden="true" style="width: 20px; height: 20px;"></i>
                </span>
                <h3>Login SyllabiHub via FRRS (IDP)</h3>
                <p>
                    Institutional IDP sign-in is not active during FoR. This entry stays visible
                    but static until Capstone.
                </p>
                <button class="sh-btn sh-btn-secondary" type="button" disabled aria-disabled="true">
                    Login SyllabiHub via FRRS (IDP)
                </button>
                <div class="home-access-note">Activated in Capstone after institutional authorization</div>
            </article>

            <article class="home-access-card">
                <span class="home-access-icon">
                    <i data-lucide="book-open" aria-hidden="true" style="width: 20px; height: 20px;"></i>
                </span>
                <h3>Public View Access</h3>
                <p>
                    Read published syllabus versions without logging in. Only Director-approved,
                    publicly eligible versions appear.
                </p>
                <a class="sh-btn sh-btn-secondary" href="{{ route('public.catalogue') }}">
                    Public View Access
                </a>
                <div class="home-access-note">No drafts, no private files, no login</div>
            </article>
        </div>
    </section>

    <section class="home-section" aria-labelledby="flow-heading">
        <div class="home-section-head">
            <div>
                <span class="sh-eyebrow">How it works</span>
                <h2 class="sh-title-sm" id="flow-heading" style="margin-top: 4px;">Three steps, no lost work</h2>
            </div>
        </div>

        <div class="home-steps">
            <article class="home-step">
                <h3>Start from the finalized template</h3>
                <p>
                    The finalized FRRS course syllabus becomes your starting copy. Edit it in the
                    workspace with autosave and a full revision history.
                </p>
            </article>
            <article class="home-step">
                <h3>Prepare and send</h3>
                <p>
                    Export the exact saved revision as DOCX and PDF, then send it to the Director
                    with a note. Nothing is published yet.
                </p>
            </article>
            <article class="home-step">
                <h3>Director approves, campus reads</h3>
                <p>
                    Approval publishes the official version to the public catalogue. The previous
                    official stays readable as history.
                </p>
            </article>
        </div>

        <div class="home-band">
            <span>
                <strong>FRRS stays the system of record</strong> for identity, roles and the
                official course templates. SyllabiHub never replaces it.
            </span>
            <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('public.catalogue') }}">
                Browse the catalogue
            </a>
        </div>
    </section>
@endsection
