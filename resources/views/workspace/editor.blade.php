@extends('layouts.fullscreen')

@section('title', $workspace->title)

@section('content')
    @php
        $editorQuery = [
            'workspace' => $workspace->id,
            'csrf' => $csrfToken,
            'content' => route('workspace.content', $workspace),
            'draft' => route('workspace.draft', $workspace),
            'revision' => route('workspace.revisions.store', $workspace),
            'docx' => route('workspace.export.docx', $workspace),
            'pdf' => route('workspace.export.pdf', $workspace),
        ];

        if ($readOnly) {
            $editorQuery['readonly'] = 1;
        }

        // A build stamp in front of the hash keeps the iframe from reusing a
        // cached index.html after the editor bundle is rebuilt.
        $editorUrl = asset('poc/umo-app/index.html')
            .'?v='.filemtime(public_path('poc/umo-app/index.html'))
            .'#'.http_build_query($editorQuery);
    @endphp

    <div class="sh-editor" x-data='workspaceEditor(@json($editorConfig))'>
        <aside class="sh-editor-side" :class="{ 'is-collapsed': collapsed }" aria-label="Workspace">
            <button class="sh-editor-rail" type="button" x-show="collapsed" x-cloak
                    @click="collapsed = false" aria-label="Expand sidebar" title="Expand sidebar">
                <i data-lucide="chevron-right" aria-hidden="true"></i>
            </button>

            <div class="sh-editor-side-content" x-show="!collapsed">
                <div class="sh-row" style="justify-content: space-between; align-items: center;">
                    <a class="sh-workspace-back" href="{{ route('workspace.index') }}">
                        <i data-lucide="arrow-left" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                        Workspace
                    </a>

                    <button class="sh-icon-btn" type="button" @click="collapsed = true"
                            aria-label="Collapse sidebar" title="Collapse sidebar">
                        <i data-lucide="chevron-left" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-stack" style="gap: 6px;">
                    <strong style="font-size: 14px; color: var(--sh-ink-900);">{{ $workspace->title }}</strong>
                    <span class="sh-workspace-meta">
                        {{ $workspace->course_code ?: 'No course code' }} · {{ $workspace->program_key ?: 'No program or section' }}
                    </span>
                    <span class="sh-badge sh-badge-info">{{ $workspace->statusLabel() }}</span>
                </div>

                <div class="sh-row" style="justify-content: space-between; font-size: 12px;">
                    <span class="sh-muted">{{ $readOnly ? 'Read-only' : 'Autosave every 3s' }}</span>
                    <span class="sh-muted" x-text="saveState"></span>
                </div>

                @if($readOnly)
                    <div class="sh-notice sh-notice-info" style="margin: 0;">
                        <div>
                            <div class="sh-notice-title">{{ $readOnlyReason['title'] }}</div>
                            <div>{{ $readOnlyReason['body'] }}</div>
                        </div>
                    </div>
                @endif

                @if($workspace->status === 'rejected' && filled($workspace->review_note))
                    <div class="sh-notice sh-notice-warning" style="margin: 0;">
                        <div>
                            <div class="sh-notice-title">Returned by the Director</div>
                            <div style="white-space: pre-line;">{{ $workspace->review_note }}</div>
                        </div>
                    </div>
                @endif

                @if($canSubmit)
                    <button class="sh-btn sh-btn-secondary sh-btn-sm" type="button"
                            @click="$dispatch('open-submit')">
                        <i data-lucide="send" aria-hidden="true" style="width: 14px; height: 14px;"></i>
                        Send to Director
                    </button>
                @endif

                @if($canPush)
                    <button class="sh-btn sh-btn-secondary sh-btn-sm" type="button"
                            @click="$dispatch('open-push')" @disabled(! $isBound)>
                        <i data-lucide="send" aria-hidden="true" style="width: 14px; height: 14px;"></i>
                        Send to FRRS
                    </button>

                    @unless($isBound)
                        <span class="sh-workspace-meta">Bind this workspace to an FRRS course first.</span>
                    @endunless
                @endif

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
                                </div>

                                <div class="sh-row" style="gap: 6px;">
                                    @unless($readOnly)
                                        <button class="sh-action-btn" type="button" @click="restore(revision)">
                                            <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                                            Restore
                                        </button>

                                        @if($canManage)
                                            <button class="sh-action-btn sh-action-btn-danger" type="button"
                                                    @click="confirmDelete(revision)">
                                                <i data-lucide="trash-2" aria-hidden="true"></i>
                                                Delete
                                            </button>
                                        @endif
                                    @endunless
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </aside>

        <div class="sh-editor-frame">
            <iframe id="workspace-frame" src="{{ $editorUrl }}" title="{{ $workspace->title }}"></iframe>
        </div>

    {{-- Restore confirmation --}}
    <div class="sh-modal-backdrop"
         x-data="{ open: false, revision: null }"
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
                <form method="POST"
                      :action="revision ? '{{ url('/workspace/'.$workspace->id.'/revisions') }}/' + revision.id + '/restore' : '#'">
                    @csrf
                    <button class="sh-btn sh-btn-primary" type="submit">Restore revision</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Delete confirmation --}}
    <div class="sh-modal-backdrop"
         x-data="{ open: false, revision: null }"
         @delete-revision.window="open = true; revision = $event.detail"
         x-show="open" x-cloak
         @keydown.escape.window="open = false"
         @click.self="open = false"
         role="dialog" aria-modal="true">
        <div class="sh-modal">
            <div class="sh-modal-head">
                <div>
                    <h2 class="sh-modal-title">Delete this revision?</h2>
                    <div class="sh-modal-subtitle">This cannot be undone.</div>
                </div>
                <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>

            <div class="sh-modal-body sh-stack" style="gap: 12px;">
                <p style="margin: 0; font-size: 13px;">
                    You are about to permanently delete
                    <strong x-text="revision?.label"></strong>
                    <span class="sh-muted" x-text="revision?.created_at"></span>.
                </p>

                <div class="sh-notice sh-notice-danger" style="margin: 0;">
                    <div>
                        <div class="sh-notice-title">Gone for good</div>
                        <div>
                            The revision and its content are removed. A revision that was already sent to
                            FRRS cannot be deleted, and the workspace always keeps at least one revision.
                        </div>
                    </div>
                </div>
            </div>

            <div class="sh-modal-foot">
                <button class="sh-btn sh-btn-secondary" type="button" @click="open = false">Cancel</button>
                <form method="POST"
                      :action="revision ? '{{ url('/workspace/'.$workspace->id.'/revisions') }}/' + revision.id : '#'">
                    @csrf
                    @method('DELETE')
                    <button class="sh-btn sh-btn-danger" type="submit">Delete revision</button>
                </form>
            </div>
        </div>
    </div>
    {{-- Send to FRRS confirmation --}}
    <div class="sh-modal-backdrop"
         x-data="{ open: false }"
         @open-push.window="open = true"
         x-show="open" x-cloak
         @keydown.escape.window="open = false"
         @click.self="open = false"
         role="dialog" aria-modal="true" aria-labelledby="push-title">
        <div class="sh-modal">
            <form method="POST" action="{{ route('workspace.push', $workspace) }}">
                @csrf

                <div class="sh-modal-head">
                    <div>
                        <h2 class="sh-modal-title" id="push-title">Send to FRRS as draft?</h2>
                        <div class="sh-modal-subtitle">FRRS stores it as a draft, never as finalized.</div>
                    </div>
                    <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-modal-body sh-stack" style="gap: 12px;">
                    <div class="sh-status-list">
                        <div class="sh-status-row">
                            <span>Course</span>
                            <span class="sh-muted">{{ $workspace->course_code }}</span>
                        </div>
                        <div class="sh-status-row">
                            <span>Program and section</span>
                            <span class="sh-muted">{{ $workspace->program_key }}</span>
                        </div>
                    </div>

                    <div class="sh-stack" style="gap: 6px;">
                        <label class="sh-label" for="push-revision">Revision to send</label>
                        <select class="sh-select" id="push-revision" name="revision_id" required>
                            <template x-for="revision in revisions" :key="revision.id">
                                <option :value="revision.id" :selected="revision.current"
                                        x-text="revision.label + ' · ' + (revision.note || 'Saved')"></option>
                            </template>
                        </select>
                    </div>

                    <div class="sh-notice sh-notice-info" style="margin: 0;">
                        <div>
                            <div class="sh-notice-title">What happens next</div>
                            <div>
                                The chosen revision is generated as a DOCX and sent to FRRS. It appears there
                                as a <strong>draft</strong>. Finalizing stays in FRRS; once finalized and
                                retrieved, the template becomes available for faculty.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sh-modal-foot">
                    <button class="sh-btn sh-btn-secondary" type="button" @click="open = false">Cancel</button>
                    <button class="sh-btn sh-btn-primary" type="submit">Send as draft</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Read-only notice: shown once when the editor opens --}}
    @if($readOnly)
        <div class="sh-modal-backdrop"
             x-data="{ open: true }"
             x-show="open" x-cloak
             @keydown.escape.window="open = false"
             @click.self="open = false"
             role="dialog" aria-modal="true" aria-labelledby="read-only-title">
            <div class="sh-modal">
                <div class="sh-modal-head">
                    <div>
                        <h2 class="sh-modal-title" id="read-only-title">{{ $readOnlyReason['title'] }}</h2>
                        <div class="sh-modal-subtitle">This syllabus opens in read-only mode.</div>
                    </div>
                    <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-modal-body">
                    <p style="margin: 0; font-size: 14px; line-height: 1.6;">{{ $readOnlyReason['body'] }}</p>
                </div>

                <div class="sh-modal-foot">
                    <button class="sh-btn sh-btn-primary" type="button" @click="open = false">
                        Continue reading
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Returned notice: shown once when the workspace opens --}}
    @if($workspace->status === 'rejected')
        <div class="sh-modal-backdrop"
             x-data="{ open: true }"
             x-show="open" x-cloak
             @keydown.escape.window="open = false"
             @click.self="open = false"
             role="dialog" aria-modal="true" aria-labelledby="returned-title">
            <div class="sh-modal">
                <div class="sh-modal-head">
                    <div>
                        <h2 class="sh-modal-title" id="returned-title">Returned by the Director</h2>
                        <div class="sh-modal-subtitle">
                            This syllabus needs changes before it can be approved.
                        </div>
                    </div>
                    <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-modal-body sh-stack" style="gap: 12px;">
                    <div class="sh-notice sh-notice-warning" style="margin: 0;">
                        <div>
                            <div class="sh-notice-title">Director's note</div>
                            <div style="white-space: pre-line;">
                                {{ $workspace->review_note ?: 'No note was left.' }}
                            </div>
                        </div>
                    </div>

                    <p class="sh-muted" style="font-size: 13px; margin: 0;">
                        The workspace is editable again. Nothing is published until the Director
                        approves it, and you can send it back for review when you are ready.
                    </p>
                </div>

                <div class="sh-modal-foot">
                    <button class="sh-btn sh-btn-primary" type="button" @click="open = false">
                        Start editing
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Send to Director confirmation --}}
    <div class="sh-modal-backdrop"
         x-data="{ open: false }"
         @open-submit.window="open = true"
         x-show="open" x-cloak
         @keydown.escape.window="open = false"
         @click.self="open = false"
         role="dialog" aria-modal="true" aria-labelledby="submit-title">
        <div class="sh-modal">
            <form method="POST" action="{{ route('workspace.submit', $workspace) }}">
                @csrf

                <div class="sh-modal-head">
                    <div>
                        <h2 class="sh-modal-title" id="submit-title">Send to the Director?</h2>
                        <div class="sh-modal-subtitle">
                            The Director reviews this revision and either approves or returns it.
                        </div>
                    </div>
                    <button class="sh-icon-btn" type="button" @click="open = false" aria-label="Close">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-modal-body sh-stack" style="gap: 12px;">
                    <div class="sh-status-list">
                        <div class="sh-status-row">
                            <span>Course</span>
                            <span class="sh-muted">{{ $workspace->course_code }}</span>
                        </div>
                        <div class="sh-status-row">
                            <span>Program</span>
                            <span class="sh-muted">{{ $workspace->program_key }}</span>
                        </div>
                    </div>

                    <div class="sh-stack" style="gap: 6px;">
                        <label class="sh-label" for="submit-revision">Revision to send</label>
                        <select class="sh-select" id="submit-revision" name="revision_id" required>
                            <template x-for="revision in revisions" :key="revision.id">
                                <option :value="revision.id" :selected="revision.current"
                                        x-text="revision.label + ' · ' + (revision.note || 'Saved')"></option>
                            </template>
                        </select>
                    </div>

                    <div class="sh-stack" style="gap: 6px;">
                        <label class="sh-label" for="submit-note">Note to the Director (optional)</label>
                        <textarea class="sh-textarea" id="submit-note" name="note" rows="3" maxlength="2000"
                                  placeholder="Anything the Director should know about this syllabus."></textarea>
                    </div>

                    <div class="sh-notice sh-notice-info" style="margin: 0;">
                        <div>
                            <div class="sh-notice-title">What happens next</div>
                            <div>
                                A DOCX and PDF of the chosen revision are stored with the submission.
                                <strong>Editing pauses</strong> until the Director approves or returns it.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sh-modal-foot">
                    <button class="sh-btn sh-btn-secondary" type="button" @click="open = false">Cancel</button>
                    <button class="sh-btn sh-btn-primary" type="submit">Send to Director</button>
                </div>
            </form>
        </div>
    </div>
    </div>
@endsection
