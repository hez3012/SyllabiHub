@extends('layouts.app')

@section('title', 'Submission handoff monitoring')

@section('content')
    <section class="sh-card">
        <h1>Submission handoff monitoring</h1>
        <p class="sh-muted">
            A SyllabiHub handoff attempt is not an FRRS receipt. A receipt is not an approval. Only FRRS may
            confirm receipt or decide the official review outcome.
        </p>
        @if (! $submissionConfigured)
            <div class="sh-alert sh-alert--warn">
                No authorised FRRS submission-receipt endpoint is configured in this environment. Attempts are
                recorded locally as blocked; FRRS receipt is never claimed. This is documented as an integration
                dependency, not a completed submission.
            </div>
        @endif
    </section>

    <section class="sh-card">
        @if ($attempts->isEmpty())
            <div class="sh-alert sh-alert--warn">No handoff attempt exists in the visible scope.</div>
        @else
            <table class="sh-table">
                <thead><tr><th>When</th><th>Course / revision</th><th>Status</th><th>Correlation</th><th>Message</th><th></th></tr></thead>
                <tbody>
                @foreach ($attempts as $attempt)
                    <tr>
                        <td>{{ $attempt->created_at }}</td>
                        <td>
                            {{ $attempt->document?->workspace?->course_code ?? '—' }}
                            <div class="sh-note">r{{ $attempt->revision?->revision_number ?? '—' }}</div>
                        </td>
                        <td><span class="sh-badge {{ $attempt->status === 'received' ? 'sh-badge--ok' : ($attempt->status === 'failed' ? 'sh-badge--deny' : 'sh-badge--warn') }}">{{ $attempt->statusLabel() }}</span></td>
                        <td><span class="sh-code">{{ $attempt->correlation_id }}</span></td>
                        <td class="sh-note">{{ $attempt->message }}</td>
                        <td>
                            @if (! $canOversee && $attempt->status === 'failed')
                                <form method="POST" action="/handoffs/{{ $attempt->id }}/retry"
                                      onsubmit="return confirm('Retry this handoff attempt?');">
                                    @csrf
                                    <button class="sh-btn sh-btn--ghost" type="submit">Retry</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="sh-note">
                @if ($attempts->previousPageUrl())<a href="{{ $attempts->previousPageUrl() }}">&larr; Previous</a>@endif
                Page {{ $attempts->currentPage() }} of {{ $attempts->lastPage() }}
                @if ($attempts->nextPageUrl()) · <a href="{{ $attempts->nextPageUrl() }}">Next &rarr;</a>@endif
            </p>
        @endif
    </section>
@endsection
