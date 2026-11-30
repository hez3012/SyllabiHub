@extends('layouts.public')

@section('title', 'SyllabiHub · Public catalogue')

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-8);">
        <section class="sh-stack" style="max-width: 720px;">
            <span class="sh-eyebrow">Public access</span>
            <h1 class="sh-title">Published syllabi.</h1>
            <p class="sh-lead">
                Search published course syllabi without logging in. Only versions approved by the
                Director and cleared for public release appear here.
            </p>
        </section>

        <form method="GET" action="{{ route('public.catalogue') }}" class="sh-row" role="search">
            <label class="visually-hidden" for="public-q">Search course code or title</label>
            <input class="sh-input" id="public-q" name="q" value="{{ request('q') }}"
                   placeholder="Search course code or title" style="max-width: 420px;">
            <button class="sh-btn sh-btn-primary" type="submit">Search</button>
        </form>

        <div class="sh-notice sh-notice-info">
            <div>
                <div class="sh-notice-title">Catalogue is being prepared</div>
                <div>
                    The public catalogue is built in Phase 10. Published versions will appear here
                    after the Director review and publication flow is implemented.
                </div>
            </div>
        </div>

        @if(request('q'))
            <div class="sh-empty">
                <div class="sh-empty-icon">
                    <i data-lucide="search" aria-hidden="true"></i>
                </div>
                <div class="sh-empty-title">No published syllabus matches “{{ request('q') }}”.</div>
                <div>Try a different course code or clear the search.</div>
                <div style="margin-top: 16px;">
                    <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('public.catalogue') }}">
                        Clear search
                    </a>
                </div>
            </div>
        @endif
    </div>
@endsection
