@extends('layouts.public')

@section('title', 'SyllabiHub · Maintenance')

@section('content')
    <div class="sh-stack" style="gap: var(--sh-space-5); max-width: 640px;">
        <span class="sh-eyebrow">Maintenance</span>
        <h1 class="sh-title">The public catalogue is paused.</h1>
        <p class="sh-lead">
            We are doing scheduled work on SyllabiHub. Published syllabi will be available again shortly.
        </p>

        <div class="sh-notice sh-notice-warning" style="margin: 0;">
            <div>
                <div class="sh-notice-title">Nothing is lost</div>
                <div>
                    Published versions and their history are unchanged. Only the public view is closed
                    while maintenance is active.
                </div>
            </div>
        </div>

        <div>
            <a class="sh-btn sh-btn-secondary" href="{{ url('/') }}">Back to the homepage</a>
        </div>
    </div>
@endsection
