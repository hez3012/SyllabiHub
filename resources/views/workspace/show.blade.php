@extends('layouts.fullscreen')

@section('title', $workspace->title)

@section('content')
    <div class="sh-workspace">
        <header class="sh-workspace-bar">
            <div class="sh-row" style="gap: 12px;">
                <a class="sh-workspace-back" href="{{ route('workspace.index') }}">
                    <i data-lucide="arrow-left" aria-hidden="true" style="width: 16px; height: 16px;"></i>
                    Workspace
                </a>

                <span class="sh-workspace-divider" aria-hidden="true"></span>

                <div class="sh-stack" style="gap: 2px;">
                    <strong style="font-size: 14px;">{{ $workspace->title }}</strong>
                    <span class="sh-workspace-meta">
                        {{ $workspace->course_code ?: 'No course code' }}
                        · {{ $workspace->program_key ?: 'No program or section' }}
                        · {{ $workspace->statusLabel() }}
                    </span>
                </div>
            </div>

            <div class="sh-row" style="gap: 8px;">
                <span class="sh-workspace-meta">
                    {{ $workspace->revisions->count() }} revisions ·
                    {{ $workspace->currentRevision?->title() ?? 'no revision yet' }}
                </span>

                @if($canManage)
                    <a class="sh-btn sh-btn-primary sh-btn-sm" href="{{ route('workspace.editor', $workspace) }}">
                        Open editor
                    </a>

                    @if($workspace->status === 'sent')
                        <span class="sh-workspace-meta">Sent to FRRS · manage it there</span>
                    @elseif($workspace->status === 'archived')
                        <form method="POST" action="{{ route('workspace.restore', $workspace) }}">
                            @csrf
                            <button class="sh-btn sh-btn-secondary sh-btn-sm" type="submit">Restore</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('workspace.archive', $workspace) }}">
                            @csrf
                            <button class="sh-btn sh-btn-secondary sh-btn-sm" type="submit">Archive</button>
                        </form>
                    @endif
                @endif
            </div>
        </header>

        <main class="sh-workspace-body">
            <div class="sh-workspace-inner">
                <div class="sh-card">
                    <div class="sh-card-head">
                        <h2 class="sh-title-sm" style="font-size: 15px;">Course syllabus editor</h2>
                        <span class="sh-badge sh-badge-success">Ready</span>
                    </div>
                    <div class="sh-card-body sh-stack" style="gap: 14px;">
                        <p class="sh-muted" style="font-size: 14px; margin: 0;">
                            Author the syllabus in the full-screen editor. Autosave runs every three
                            seconds; <strong>Ctrl+S</strong> creates a revision you can restore later.
                        </p>

                        <div class="sh-status-list">
                            <div class="sh-status-row">
                                <span>Preset</span>
                                <span class="sh-muted">{{ $workspace->preset?->name ?? 'None' }}</span>
                            </div>
                            <div class="sh-status-row">
                                <span>Current revision</span>
                                <span class="sh-muted">
                                    {{ $workspace->currentRevision?->title() ?? '—' }}
                                    · {{ number_format(($workspace->currentRevision?->byteSize() ?? 0) / 1024, 1) }} KB
                                </span>
                            </div>
                            <div class="sh-status-row">
                                <span>Last saved</span>
                                <span class="sh-muted">
                                    {{ $workspace->last_saved_at?->format('M d, Y · g:i A') ?? '—' }}
                                </span>
                            </div>
                            <div class="sh-status-row">
                                <span>Sent to FRRS</span>
                                <span class="sh-muted">
                                    {{ $workspace->pushes->where('status', 'succeeded')->count() }} successful
                                    push(es)
                                </span>
                            </div>
                        </div>

                        <div>
                            <a class="sh-btn sh-btn-primary" href="{{ route('workspace.editor', $workspace) }}">
                                <i data-lucide="file-text" aria-hidden="true" style="width: 16px; height: 16px;"></i>
                                Open editor
                            </a>
                        </div>
                    </div>
                </div>

                <div class="sh-card">
                    <div class="sh-card-head">
                        <h2 class="sh-title-sm" style="font-size: 15px;">Revisions</h2>
                        <span class="sh-badge sh-badge-neutral">{{ $workspace->revisions->count() }}</span>
                    </div>
                    <div class="sh-card-body">
                        <div class="sh-status-list">
                            @foreach($workspace->revisions as $revision)
                                <div class="sh-status-row">
                                    <div style="min-width: 0;">
                                        <div style="font-size: 13px; font-weight: 600;">
                                            {{ $revision->title() }}
                                            <span class="sh-muted" style="font-weight: 400;">
                                                · {{ $revision->note ?: 'Saved' }}
                                            </span>
                                        </div>
                                        <div class="sh-muted" style="font-size: 12px; margin-top: 2px;">
                                            {{ $revision->created_at?->format('M d, Y · g:i A') }}
                                            · {{ number_format($revision->byteSize() / 1024, 1) }} KB
                                        </div>
                                    </div>
                                    @if($workspace->current_revision_id === $revision->id)
                                        <span class="sh-badge sh-badge-success">Current</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
@endsection
