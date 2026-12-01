@extends('layouts.fullscreen')

@section('title', $workspace->title)

@section('content')
    @php
        $editorUrl = asset('poc/umo-app/index.html').'#'.http_build_query([
            'workspace' => $workspace->id,
            'csrf' => $csrfToken,
            'content' => route('workspace.content', $workspace),
            'draft' => route('workspace.draft', $workspace),
            'revision' => route('workspace.revisions.store', $workspace),
        ]);
    @endphp

    <div class="sh-editor" x-data='workspaceEditor(@json($editorConfig))'>
        <aside class="sh-editor-side" aria-label="Workspace">
            <div class="sh-stack" style="gap: 6px;">
                <a class="sh-workspace-back" href="{{ route('workspace.index') }}">
                    <i data-lucide="arrow-left" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                    Workspace
                </a>

                <strong style="font-size: 14px; color: var(--sh-ink-900);">{{ $workspace->title }}</strong>
                <span class="sh-workspace-meta">
                    {{ $workspace->course_code ?: 'No course code' }} · {{ $workspace->program_key ?: 'No program' }}
                </span>
                <span class="sh-badge sh-badge-info">{{ $workspace->statusLabel() }}</span>
            </div>

            @if($canManage)
                <button class="sh-btn sh-btn-primary sh-btn-sm" type="button" @click="saveNow">
                    <i data-lucide="save" aria-hidden="true" style="width: 14px; height: 14px;"></i>
                    Save revision
                </button>
            @endif

            <div class="sh-row" style="justify-content: space-between; font-size: 12px;">
                <span class="sh-muted">Autosave every 3s</span>
                <span class="sh-muted" x-text="saveState"></span>
            </div>

            <div class="sh-divider"></div>

            <div class="sh-stack" style="gap: 8px; min-height: 0;">
                <div class="sh-row" style="justify-content: space-between;">
                    <strong style="font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: var(--sh-ink-500);">
                        Revisions
                    </strong>
                    <span class="sh-badge sh-badge-neutral" x-text="revisions.length"></span>
                </div>

                <div class="sh-editor-revisions">
                    <template x-for="revision in revisions" :key="revision.id">
                        <div class="sh-editor-revision">
                            <div style="min-width: 0;">
                                <div class="sh-editor-revision-label">
                                    <span x-text="revision.label"></span>
                                    <span class="sh-badge sh-badge-success" x-show="revision.current">Current</span>
                                </div>
                                <div class="sh-workspace-meta" x-text="revision.note"></div>
                                <div class="sh-workspace-meta" x-text="revision.created_at"></div>
                            </div>

                            <button class="sh-action-btn" type="button"
                                    @click="restore(revision)">
                                <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                                Restore
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </aside>

        <div class="sh-editor-frame">
            <iframe id="workspace-frame" src="{{ $editorUrl }}" title="{{ $workspace->title }}"></iframe>
        </div>
    </div>

    {{-- Restore confirmation --}}
    <div class="sh-modal-backdrop"
         x-data="{ open: false, revision: null, url: '' }"
         @restore-revision.window="open = true; revision = $event.detail"
         x-show="open" x-cloak
         @keydown.escape.window="open = false"
         @click.self="open = false"
         role="dialog" aria-modal="true">
        <div class="sh-modal">
            <div class="sh-modal-head">
                <div>
                    <h2 class="sh-modal-title">Restore this revision?</h2>
                    <div class="sh-modal-subtitle">A new revision is created from the old content.</div>
                </div>
                <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>

            <div class="sh-modal-body">
                <p class="sh-muted" style="font-size: 13px; margin: 0;">
                    The current revision stays in history. Restoring
                    <strong x-text="revision?.label"></strong>
                    creates a new revision with its content.
                </p>
            </div>

            <div class="sh-modal-foot">
                <button class="sh-btn sh-btn-secondary" type="button" @click="open = false">Cancel</button>
                <form method="POST" :action="revision ? revision.restoreUrl : ''">
                    @csrf
                    <button class="sh-btn sh-btn-primary" type="submit">Restore revision</button>
                </form>
            </div>
        </div>
    </div>
@endsection
