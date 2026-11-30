@extends('layouts.app')

@section('title', 'Edit '.$workspace->course_code)

@php($cleanContent = \App\Support\Documents\ContentSanitizer::clean((string) $document->content_html))

@section('content')
    <section class="sh-card">
        <p class="sh-note">
            <a href="/workspaces">&larr; My workspaces</a> ·
            <a href="/workspaces/{{ $workspace->id }}">Workspace overview</a>
        </p>
        <h1>{{ $workspace->course_code }} — {{ $workspace->course_title }}</h1>
        <p>
            <span class="sh-badge">{{ $workspace->academic_term }}</span>
            @if ($workspace->templatePackage)
                <span class="sh-badge sh-badge--info">{{ $workspace->templatePackage->title }} · {{ $workspace->templatePackage->statusLabel() }}</span>
            @endif
            <span class="sh-badge" id="save-state">
                {{ $document->last_saved_at ? 'Saved '.$document->last_saved_at->diffForHumans() : 'Not saved yet' }}
            </span>
        </p>
        @if ($errors->any())
            <div class="sh-alert sh-alert--deny">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
    </section>

    <section class="sh-card">
        <h2>Editor</h2>
        <p class="sh-note">
            Working draft editor for this local build. Umo Editor remains the approved primary editor but is
            not installed in this offline environment (see the technical notes). Content is sanitized on the
            server before storage and every save is ownership-checked.
        </p>

        <div class="sh-editor-toolbar" role="toolbar" aria-label="Formatting">
            <button type="button" data-cmd="formatBlock" data-value="h1" class="sh-btn sh-btn--ghost">H1</button>
            <button type="button" data-cmd="formatBlock" data-value="h2" class="sh-btn sh-btn--ghost">H2</button>
            <button type="button" data-cmd="formatBlock" data-value="p" class="sh-btn sh-btn--ghost">Paragraph</button>
            <button type="button" data-cmd="bold" class="sh-btn sh-btn--ghost"><strong>B</strong></button>
            <button type="button" data-cmd="italic" class="sh-btn sh-btn--ghost"><em>I</em></button>
            <button type="button" data-cmd="insertUnorderedList" class="sh-btn sh-btn--ghost">• List</button>
            <button type="button" data-cmd="insertOrderedList" class="sh-btn sh-btn--ghost">1. List</button>
        </div>

        <div id="editor" class="sh-editor" contenteditable="true" role="textbox" aria-multiline="true">{!! $cleanContent !!}</div>

        <form method="POST" action="/workspaces/{{ $workspace->id }}/save" id="save-form">
            @csrf
            <input type="hidden" name="content_html" id="content-input">
            <input type="hidden" name="checkpoint" id="checkpoint-input" value="0">
            <p>
                <button type="submit" class="sh-btn" data-checkpoint="0">Save Now</button>
                <button type="submit" class="sh-btn sh-btn--ghost" data-checkpoint="1">Save as checkpoint</button>
            </p>
        </form>
    </section>

    <section class="sh-card">
        <h2>Readiness (internal)</h2>
        <p class="sh-note">Internal SyllabiHub checks only. These are not FRRS official validation or approval.</p>
        @if ($readiness['passed'])
            <div class="sh-alert sh-alert--ok">All internal readiness checks pass for the saved revision.</div>
        @else
            <ul>
                @foreach ($readiness['issues'] as $issue)
                    <li>{{ $issue }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="sh-card">
        <h2>Outputs</h2>
        <table class="sh-table">
            <thead><tr><th>Format</th><th>State</th><th>Revision</th><th>Size</th><th></th></tr></thead>
            <tbody>
            @foreach (['pdf' => $pdf, 'docx' => $docx] as $format => $artifact)
                <tr>
                    <td>{{ strtoupper($format) }}</td>
                    <td>{{ $artifact?->status ?? 'not generated' }}</td>
                    <td>{{ $artifact?->revision?->revision_number ? 'r'.$artifact->revision->revision_number : '—' }}</td>
                    <td>{{ $artifact?->size_bytes ? number_format($artifact->size_bytes / 1024, 1).' KB' : '—' }}</td>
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

        @if ($canGenerateDocx)
            <form method="POST" action="/workspaces/{{ $workspace->id }}/artifacts/docx" style="margin-top:12px">
                @csrf
                <button class="sh-btn" type="submit">Generate DOCX from current revision</button>
            </form>
        @endif

        @if ($canUpload)
            <form method="POST" action="/workspaces/{{ $workspace->id }}/artifacts/upload" enctype="multipart/form-data" style="margin-top:16px">
                @csrf
                <div class="sh-form-row">
                    <label for="format">Attach a file (PDF or DOCX)</label>
                    <select id="format" name="format">
                        <option value="pdf">PDF</option>
                        <option value="docx">DOCX</option>
                    </select>
                </div>
                <div class="sh-form-row">
                    <input type="file" name="file" accept=".pdf,.docx" required>
                </div>
                <button class="sh-btn sh-btn--ghost" type="submit">Upload</button>
            </form>
        @endif
    </section>

    <section class="sh-card">
        <h2>Submit to FRRS</h2>
        @if (! $submissionConfigured)
            <div class="sh-alert sh-alert--warn">
                No authorised FRRS submission-receipt endpoint is configured. A handoff attempt is recorded
                locally and FRRS receipt is never claimed. This is an integration dependency, not a local success.
            </div>
        @endif
        @if ($preflight['issues'] !== [])
            <ul>
                @foreach ($preflight['issues'] as $issue)<li>{{ $issue }}</li>@endforeach
            </ul>
        @endif
        @if ($canHandoff)
            <form method="POST" action="/workspaces/{{ $workspace->id }}/handoff"
                  onsubmit="return confirm('Submit this revision to FRRS? A handoff attempt is not an approval.');">
                @csrf
                <label class="sh-check">
                    <input type="checkbox" name="confirm" value="1" @disabled(! $preflight['passed']) required>
                    I reviewed the revision and DOCX and confirm this submission attempt.
                </label>
                <p>
                    <button class="sh-btn" type="submit" @disabled(! $preflight['passed'])>Submit to FRRS</button>
                </p>
            </form>
        @endif

        @if ($handoffs->isNotEmpty())
            <table class="sh-table">
                <thead><tr><th>When</th><th>Status</th><th>Correlation</th></tr></thead>
                <tbody>
                @foreach ($handoffs as $attempt)
                    <tr>
                        <td>{{ $attempt->created_at }}</td>
                        <td>{{ $attempt->statusLabel() }}</td>
                        <td><span class="sh-code">{{ $attempt->correlation_id }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="sh-card">
        <h2>Recent revisions</h2>
        @if ($revisions->isEmpty())
            <p class="sh-note">No checkpoint yet. Save the document to create the first revision.</p>
        @else
            <table class="sh-table">
                <thead><tr><th>#</th><th>Saved</th><th>Hash</th><th></th></tr></thead>
                <tbody>
                @foreach ($revisions as $revision)
                    <tr>
                        <td>r{{ $revision->revision_number }}</td>
                        <td>{{ $revision->created_at }}</td>
                        <td><span class="sh-code">{{ substr($revision->content_hash, 0, 12) }}</span></td>
                        <td>
                            <a href="/workspaces/{{ $workspace->id }}/revisions/{{ $revision->id }}">View</a>
                            @if ($document->latestRevision() && $document->latestRevision()->id !== $revision->id)
                                · <a href="/workspaces/{{ $workspace->id }}/revisions/{{ $revision->id }}/compare">Compare</a>
                            @endif
                            @if ($canRestore)
                                <form method="POST" action="/workspaces/{{ $workspace->id }}/revisions/{{ $revision->id }}/restore" style="display:inline" onsubmit="return confirm('Restore r{{ $revision->revision_number }} as a new revision?');">
                                    @csrf
                                    <button class="sh-btn sh-btn--ghost" type="submit">Restore</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p><a href="/workspaces/{{ $workspace->id }}/revisions">Full revision history</a></p>
        @endif
    </section>

    <script>
        (function () {
            const editor = document.getElementById('editor');
            const input = document.getElementById('content-input');
            const form = document.getElementById('save-form');
            const checkpoint = document.getElementById('checkpoint-input');
            const state = document.getElementById('save-state');
            const token = form.querySelector('input[name="_token"]').value;
            let timer = null;

            const sync = () => { input.value = editor.innerHTML; };

            editor.addEventListener('input', () => {
                state.textContent = 'Unsaved changes…';
                sync();
                clearTimeout(timer);
                timer = setTimeout(autosave, 1500);
            });

            document.querySelectorAll('.sh-editor-toolbar button').forEach((button) => {
                button.addEventListener('click', () => {
                    document.execCommand(button.dataset.cmd, false, button.dataset.value || null);
                    editor.focus();
                    sync();
                });
            });

            function autosave() {
                sync();
                state.textContent = 'Saving…';
                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ content_html: input.value, checkpoint: 0 }),
                }).then((response) => {
                    if (!response.ok) { throw new Error('save failed'); }
                    state.textContent = 'Saved ' + new Date().toLocaleTimeString();
                }).catch(() => {
                    state.textContent = 'Save failed — changes remain in the editor';
                });
            }

            form.addEventListener('submit', () => { sync(); });
            document.querySelectorAll('#save-form button[data-checkpoint]').forEach((button) => {
                button.addEventListener('click', () => {
                    checkpoint.value = button.dataset.checkpoint;
                });
            });
        })();
    </script>
@endsection
