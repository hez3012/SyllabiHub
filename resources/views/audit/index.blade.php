@extends('layouts.app')

@section('title', 'SyllabiHub Audit Trail')

@section('content')
    <section class="sh-card">
        <h1>SyllabiHub audit trail</h1>
        <p class="sh-muted">
            Audit rows are append-only through the application and contain no password, token, cookie,
            authorization code, session identifier or document text. Role permissions can never edit or
            permanently delete them.
        </p>
        <p>
            <span class="sh-badge">{{ $counts['total'] }} events</span>
            <span class="sh-badge sh-badge--ok">{{ $counts['allowed'] }} success</span>
            <span class="sh-badge sh-badge--deny">{{ $counts['denied'] }} denied</span>
        </p>
        @if ($canExport)
            <p><a href="/audit/export">Export the rows visible to this profile (CSV)</a></p>
        @endif
    </section>

    @if ($summaryOnly)
        <section class="sh-card">
            <h2>Summary view</h2>
            <p class="sh-note">
                The current profile holds summary-level audit reporting only. Individual records are not
                returned by the server for this scope.
            </p>
        </section>
    @else
        <section class="sh-card">
            <h2>Events visible to this profile</h2>
            @if (count($events) === 0)
                <p class="sh-note">No audit event is visible in this scope.</p>
            @else
                <table class="sh-table">
                    <thead>
                    <tr><th>Occurred</th><th>Event</th><th>Action</th><th>Actor</th><th>Result</th><th>Reason</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td>{{ $event->occurred_at }}</td>
                            <td><span class="sh-code">{{ $event->event_type }}</span></td>
                            <td>{{ $event->action }}</td>
                            <td>{{ $event->actor_subject }} / {{ $event->actor_role_key }}</td>
                            <td>
                                <span class="sh-badge {{ $event->result === 'success' ? 'sh-badge--ok' : 'sh-badge--deny' }}">
                                    {{ $event->result }}
                                </span>
                            </td>
                            <td>{{ $event->reason_code }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endif
@endsection
