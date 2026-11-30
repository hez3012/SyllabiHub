@extends('layouts.app')

@section('title', 'Template readiness')

@section('content')
    <section class="sh-card">
        <h1>SyllabiHub template readiness</h1>
        <p class="sh-muted">
            Technical onboarding packages only. FRRS remains authoritative for the official HAP master
            template and its institutional status. Lifecycle: Retrieved → Under Preparation → Under
            Validation → Ready for Faculty Use → Retired.
        </p>
        @if ($canCreate)
            <p><a class="sh-btn" href="/templates/create">Retrieve a template package</a></p>
        @endif
    </section>

    <section class="sh-card">
        @if ($packages->isEmpty())
            <div class="sh-alert sh-alert--warn">No template package exists yet.</div>
        @else
            <table class="sh-table">
                <thead><tr><th>Title</th><th>Source reference</th><th>Source version</th><th>Status</th><th>Workspaces</th><th></th></tr></thead>
                <tbody>
                @foreach ($packages as $package)
                    <tr>
                        <td>{{ $package->title }}</td>
                        <td><span class="sh-code">{{ $package->source_reference }}</span></td>
                        <td>{{ $package->source_version ?: '—' }}</td>
                        <td>
                            <span class="sh-badge {{ $package->status === 'ready' ? 'sh-badge--ok' : ($package->status === 'retired' ? 'sh-badge--deny' : 'sh-badge--warn') }}">
                                {{ $package->statusLabel() }}
                            </span>
                        </td>
                        <td>{{ $package->workspaces()->count() }}</td>
                        <td><a href="/templates/{{ $package->id }}">Open</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="sh-note">
                @if ($packages->previousPageUrl())<a href="{{ $packages->previousPageUrl() }}">&larr; Previous</a>@endif
                Page {{ $packages->currentPage() }} of {{ $packages->lastPage() }}
                @if ($packages->nextPageUrl()) · <a href="{{ $packages->nextPageUrl() }}">Next &rarr;</a>@endif
            </p>
        @endif
    </section>
@endsection
