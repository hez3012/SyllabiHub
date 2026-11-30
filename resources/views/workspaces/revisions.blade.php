@extends('layouts.app')

@section('title', 'Revision history — '.$workspace->course_code)

@section('content')
    <section class="sh-card">
        <p class="sh-note"><a href="/workspaces/{{ $workspace->id }}/edit">&larr; Back to editor</a></p>
        <h1>Revision history</h1>
        <p class="sh-muted">Revisions are immutable checkpoints. Restoring one creates a new revision and never overwrites history.</p>
    </section>

    <section class="sh-card">
        @if ($revisions->isEmpty())
            <div class="sh-alert sh-alert--warn">No revision exists yet.</div>
        @else
            <table class="sh-table">
                <thead><tr><th>#</th><th>Saved</th><th>Source template</th><th>Hash</th><th></th></tr></thead>
                <tbody>
                @foreach ($revisions as $revision)
                    <tr>
                        <td>r{{ $revision->revision_number }}</td>
                        <td>{{ $revision->created_at }}</td>
                        <td>{{ $revision->sourceTemplate?->title ?? '—' }}</td>
                        <td><span class="sh-code">{{ substr($revision->content_hash, 0, 16) }}</span></td>
                        <td>
                            <a href="/workspaces/{{ $workspace->id }}/revisions/{{ $revision->id }}">View</a>
                            @if ($document->latestRevision() && $document->latestRevision()->id !== $revision->id)
                                · <a href="/workspaces/{{ $workspace->id }}/revisions/{{ $revision->id }}/compare">Compare</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            <p class="sh-note">
                @if ($revisions->previousPageUrl())
                    <a href="{{ $revisions->previousPageUrl() }}">&larr; Newer</a>
                @endif
                Page {{ $revisions->currentPage() }} of {{ $revisions->lastPage() }}
                @if ($revisions->nextPageUrl())
                    · <a href="{{ $revisions->nextPageUrl() }}">Older &rarr;</a>
                @endif
            </p>
        @endif
    </section>
@endsection
