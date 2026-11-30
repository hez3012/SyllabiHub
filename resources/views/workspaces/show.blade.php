@extends('layouts.app')

@section('title', $workspace->course_code.' workspace')

@section('content')
    <section class="sh-card">
        <p class="sh-note"><a href="/workspaces">&larr; My workspaces</a></p>
        <h1>{{ $workspace->course_code }} — {{ $workspace->course_title }}</h1>
        <p>
            <span class="sh-badge">{{ $workspace->academic_term }}</span>
            <span class="sh-badge {{ $workspace->isArchived() ? 'sh-badge--warn' : 'sh-badge--ok' }}">{{ $workspace->status }}</span>
            @if ($workspace->templatePackage)
                <span class="sh-badge sh-badge--info">Template: {{ $workspace->templatePackage->title }}</span>
            @endif
        </p>
        <p class="sh-note">
            Source template lineage: {{ $workspace->templatePackage?->source_reference ?: 'not linked' }}
            @if ($workspace->templatePackage?->source_version)
                (version {{ $workspace->templatePackage->source_version }})
            @endif
        </p>

        @if ($isOwner)
            <p>
                @if ($canEdit)
                    <a class="sh-btn" href="/workspaces/{{ $workspace->id }}/edit">Open editor</a>
                @endif
                <a class="sh-btn sh-btn--ghost" href="/workspaces/{{ $workspace->id }}/revisions">Revision history</a>
                @if ($canArchive)
                    <form method="POST" action="/workspaces/{{ $workspace->id }}/archive" style="display:inline" onsubmit="return confirm('Archive this workspace? History is preserved.');">
                        @csrf
                        <button class="sh-btn sh-btn--danger" type="submit">Archive</button>
                    </form>
                @endif
                @if ($canRecover)
                    <form method="POST" action="/workspaces/{{ $workspace->id }}/recover" style="display:inline">
                        @csrf
                        <button class="sh-btn" type="submit">Recover workspace</button>
                    </form>
                @endif
            </p>
        @else
            <div class="sh-alert sh-alert--warn">
                Oversight view. You can see metadata only; syllabus body content is not exposed to this profile.
            </div>
        @endif
    </section>

    @if ($isOwner)
        <section class="sh-card">
            <h2>Outputs</h2>
            <table class="sh-table">
                <thead><tr><th>Format</th><th>Status</th><th>Revision</th><th></th></tr></thead>
                <tbody>
                @foreach (['pdf' => $pdf, 'docx' => $docx] as $format => $artifact)
                    <tr>
                        <td>{{ strtoupper($format) }}</td>
                        <td>{{ $artifact?->status ?? 'not generated' }}</td>
                        <td>{{ $artifact?->revision?->revision_number ? 'r'.$artifact->revision->revision_number : '—' }}</td>
                        <td>
                            @if ($artifact && $artifact->isAvailable())
                                <a href="/workspaces/{{ $workspace->id }}/artifacts/{{ $artifact->id }}/download">Download</a>
                                @if ($format === 'pdf')
                                    · <a href="/workspaces/{{ $workspace->id }}/artifacts/{{ $artifact->id }}/preview" target="_blank" rel="noopener">Preview</a>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <section class="sh-card">
            <h2>Handoff attempts</h2>
            @if ($handoffs->isEmpty())
                <p class="sh-note">No handoff attempt yet. A handoff is not an FRRS receipt or approval.</p>
            @else
                <table class="sh-table">
                    <thead><tr><th>When</th><th>Status</th><th>Correlation</th><th>Message</th></tr></thead>
                    <tbody>
                    @foreach ($handoffs as $attempt)
                        <tr>
                            <td>{{ $attempt->created_at }}</td>
                            <td><span class="sh-badge">{{ $attempt->statusLabel() }}</span></td>
                            <td><span class="sh-code">{{ $attempt->correlation_id }}</span></td>
                            <td class="sh-note">{{ $attempt->message }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endif

    @if ($canViewContent && $workspace->document?->content_html)
        <section class="sh-card">
            <h2>Saved content</h2>
            <div class="sh-preview">{!! \App\Support\Documents\ContentSanitizer::clean((string) $workspace->document->content_html) !!}</div>
        </section>
    @endif
@endsection
