@extends('layouts.public')

@section('title', 'SyllabiHub · Prepare, review, publish')

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-10);">
        <section class="sh-stack" style="max-width: 760px;">
            <span class="sh-eyebrow">PUP-Taguig · Syllabus preparation</span>
            <h1 class="sh-title">Prepare, review and publish course syllabi in one place.</h1>
            <p class="sh-lead">
                SyllabiHub is the faculty workspace that complements FRRS. Author from the approved
                course template, manage working revisions, generate documents, and publish
                Director-approved versions for public viewing.
            </p>
        </section>

        <section aria-labelledby="access-heading">
            <h2 id="access-heading" class="visually-hidden">Access options</h2>

            <div class="row g-4">
                <div class="col-lg-4">
                    <article class="sh-card h-100">
                        <div class="sh-card-body sh-stack">
                            <span class="sh-badge sh-badge-brand">Faculty</span>
                            <h3 class="sh-title-sm">Login Locally via FRRS</h3>
                            <p class="sh-lead" style="font-size: 14px;">
                                Sign in with your FRRS account. You will return to SyllabiHub
                                after FRRS role selection.
                            </p>
                            <div style="margin-top: auto;">
                                <a class="sh-btn sh-btn-primary" href="{{ route('frrs.redirect') }}">
                                    Login Locally via FRRS
                                </a>
                            </div>
                            <div class="sh-muted" style="font-size: 12px;">
                                Same tab · no separate SyllabiHub password
                            </div>
                        </div>
                    </article>
                </div>

                <div class="col-lg-4">
                    <article class="sh-card h-100" aria-disabled="true">
                        <div class="sh-card-body sh-stack">
                            <span class="sh-badge sh-badge-neutral">Capstone</span>
                            <h3 class="sh-title-sm">Login SyllabiHub via FRRS (IDP)</h3>
                            <p class="sh-lead" style="font-size: 14px;">
                                Institutional IDP sign-in is not active during FoR.
                                This entry remains visible but static.
                            </p>
                            <div style="margin-top: auto;">
                                <button class="sh-btn sh-btn-secondary" type="button" disabled aria-disabled="true">
                                    Login SyllabiHub via FRRS (IDP)
                                </button>
                            </div>
                            <div class="sh-muted" style="font-size: 12px;">
                                Activated in Capstone after institutional authorization
                            </div>
                        </div>
                    </article>
                </div>

                <div class="col-lg-4">
                    <article class="sh-card h-100">
                        <div class="sh-card-body sh-stack">
                            <span class="sh-badge sh-badge-info">Public</span>
                            <h3 class="sh-title-sm">Public View Access</h3>
                            <p class="sh-lead" style="font-size: 14px;">
                                Browse published syllabus versions without logging in.
                                Only Director-approved, publicly eligible versions are shown.
                            </p>
                            <div style="margin-top: auto;">
                                <a class="sh-btn sh-btn-secondary" href="{{ route('public.catalogue') }}">
                                    Public View Access
                                </a>
                            </div>
                            <div class="sh-muted" style="font-size: 12px;">
                                No drafts, no private files, no login
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="sh-card">
            <div class="sh-card-body">
                <div class="row g-4">
                    <div class="col-md-4">
                        <h3 class="sh-title-sm" style="font-size: 16px;">Author</h3>
                        <p class="sh-muted" style="font-size: 14px; margin-top: 6px;">
                            Start from the official course template, autosave your work and keep
                            a traceable revision history.
                        </p>
                    </div>
                    <div class="col-md-4">
                        <h3 class="sh-title-sm" style="font-size: 16px;">Prepare</h3>
                        <p class="sh-muted" style="font-size: 14px; margin-top: 6px;">
                            Run internal readiness checks, preview the PDF and generate the DOCX
                            from the exact saved revision.
                        </p>
                    </div>
                    <div class="col-md-4">
                        <h3 class="sh-title-sm" style="font-size: 16px;">Publish</h3>
                        <p class="sh-muted" style="font-size: 14px; margin-top: 6px;">
                            The Director reviews and decides in SyllabiHub. Approved versions
                            appear in the public catalogue.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
