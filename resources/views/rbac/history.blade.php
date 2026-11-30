@extends('layouts.app')

@section('title', 'Permission change history')

@section('content')
    <section class="sh-card">
        <h1>Permission change history</h1>
        <p class="sh-muted">
            Every role-default change, account override and delegation creates an audit record with
            actor, action, target and result. This view is read-only.
        </p>
    </section>

    <section class="sh-card">
        @if ($events->isEmpty())
            <p class="sh-note">No permission change has been recorded yet.</p>
        @else
            <table class="sh-table">
                <thead>
                <tr><th>Occurred</th><th>Event</th><th>Actor</th><th>Action</th><th>Resource</th><th>Result</th></tr>
                </thead>
                <tbody>
                @foreach ($events as $event)
                    <tr>
                        <td>{{ $event->occurred_at }}</td>
                        <td><span class="sh-code">{{ $event->event_type }}</span></td>
                        <td>{{ $event->actor_subject }} / {{ $event->actor_role_key }}</td>
                        <td>{{ $event->action }}</td>
                        <td>{{ $event->resource_type }}#{{ $event->resource_ref }}</td>
                        <td>
                            <span class="sh-badge {{ $event->result === 'success' ? 'sh-badge--ok' : 'sh-badge--deny' }}">
                                {{ $event->result }}
                            </span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
