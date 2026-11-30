@extends('layouts.app')

@section('title', 'My syllabus workspaces')

@section('content')
    <section class="sh-card">
        <h1>My syllabus workspaces</h1>
        <p class="sh-muted">Only workspaces owned by the current FRRS identity are listed. Archived workspaces remain visible with their history preserved.</p>
        @if ($canCreate)
            <p><a class="sh-btn" href="/workspaces/create">Create workspace</a></p>
        @endif
    </section>

    <section class="sh-card">
        @if ($workspaces->isEmpty())
            <div class="sh-alert sh-alert--warn">No workspace yet. Create one for an assigned course and academic term.</div>
        @else
            <table class="sh-table">
                <thead><tr><th>Course</th><th>Term</th><th>Template</th><th>Status</th><th>DOCX</th><th></th></tr></thead>
                <tbody>
                @foreach ($workspaces as $workspace)
                    <tr>
                        <td>
                            <strong>{{ $workspace->course_code }}</strong> — {{ $workspace->course_title }}
                            <div class="sh-note">{{ $workspace->program ?: 'No program recorded' }}</div>
                        </td>
                        <td>{{ $workspace->academic_term }}</td>
                        <td>
                            @if ($workspace->templatePackage)
                                {{ $workspace->templatePackage->title }}
                                <div class="sh-note">{{ $workspace->templatePackage->statusLabel() }}</div>
                            @else
                                <span class="sh-note">None linked</span>
                            @endif
                        </td>
                        <td>
                            <span class="sh-badge {{ $workspace->isArchived() ? 'sh-badge--warn' : 'sh-badge--ok' }}">
                                {{ $workspace->status }}
                            </span>
                        </td>
                        <td>
                            @php($docx = $workspace->document?->artifact('docx'))
                            @if ($docx)
                                <span class="sh-badge {{ $docx->status === 'available' ? 'sh-badge--ok' : 'sh-badge--warn' }}">{{ $docx->status }}</span>
                            @else
                                <span class="sh-badge">not generated</span>
                            @endif
                        </td>
                        <td>
                            <a href="/workspaces/{{ $workspace->id }}">Open</a>
                            @if (! $workspace->isArchived())
                                · <a href="/workspaces/{{ $workspace->id }}/edit">Edit</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
