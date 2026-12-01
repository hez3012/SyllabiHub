@extends('layouts.app')

@section('title', 'Syllabus workspace')
@section('heading', 'Syllabus workspace')

@php
    $statusBadge = fn (string $status): string => match ($status) {
        'draft' => 'sh-badge-info',
        'in_review' => 'sh-badge-warning',
        'submitted' => 'sh-badge-warning',
        'sent' => 'sh-badge-success',
        'approved' => 'sh-badge-success',
        'rejected' => 'sh-badge-danger',
        'archived' => 'sh-badge-neutral',
        default => 'sh-badge-neutral',
    };

    $hasFilters = $filters['q'] !== '' || $filters['status'] !== '' || $filters['sort'] !== 'updated_desc';
@endphp

@section('content')
    <div class="sh-stack"
         x-data="{
            q: '',
            showCreate: false,
            showPreview: false,
            previewUrl: '',
            previewTitle: '',
            showDelete: false,
            deleteUrl: '',
            deleteTitle: '',
            title: '',
            query: '',
            suggestions: [],
            searching: false,
            chosen: null,
            async searchOfferings() {
                const term = this.query.trim();

                // Typing again means the user is looking for a different course.
                if (term !== '' && this.chosen) {
                    this.chosen = null;
                }

                if (term.length < 3) {
                    this.suggestions = [];
                    return;
                }

                this.searching = true;

                try {
                    const response = await fetch('{{ route('workspace.offerings') }}?q=' + encodeURIComponent(term), {
                        headers: { Accept: 'application/json' },
                    });
                    const data = await response.json();
                    this.suggestions = data.data || [];
                } catch (error) {
                    this.suggestions = [];
                } finally {
                    this.searching = false;
                }
            },
            chooseOffering(offering) {
                this.chosen = offering;
                this.suggestions = [];

                // Keep the field empty so the choice shows once, in the card below.
                this.query = '';

                if (this.title.trim() === '') {
                    this.title = offering.course_code + ' Course Syllabus';
                }
            },
            clearOffering() {
                this.chosen = null;
                this.query = '';
                this.suggestions = [];
            },
            openPreview(url, title) {
                this.previewUrl = url;
                this.previewTitle = title;
                this.showPreview = true;
            },
            confirmDelete(url, title) {
                this.deleteUrl = url;
                this.deleteTitle = title;
                this.showDelete = true;
            },
            get visibleCount() {
                const term = this.q.trim().toLowerCase();
                const groups = Array.from(document.querySelectorAll('tbody[data-group]'));
                return term === '' ? groups.length : groups.filter((el) => (el.dataset.search || '').includes(term)).length;
            }
         }"
         style="gap: var(--sh-space-6);">

        <div class="sh-row" style="justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
            <div class="sh-stack" style="max-width: 620px; gap: 8px;">
                <span class="sh-eyebrow">{{ $canAuthorView ? 'Template authoring' : 'Faculty workspace' }}</span>
                <h1 class="sh-title-sm" style="font-size: 22px;">Syllabus workspace</h1>
                <p class="sh-muted" style="font-size: 13px; margin: 0;">
                    @if($canAuthorView)
                        Author course syllabus templates from the PUP structure, keep revisions, and
                        send a saved version to FRRS as a draft.
                    @else
                        {{ app(\App\Support\Configuration\ConfigurationService::class)->values()['workspace_intro'] }}
                    @endif
                </p>
            </div>

            @if($canCreate)
                <button class="sh-btn sh-btn-primary" type="button" @click="showCreate = true">
                    <i data-lucide="plus" aria-hidden="true" style="width: 16px; height: 16px;"></i>
                    New template
                </button>
            @endif
        </div>

        @php
            $facultyView = ! $canAuthorView;
            $rowCount = count($groups);
            $officialCount = $groups ? collect($groups)->filter(fn ($group) => $group['template'] !== null)->count() : 0;
            $templateMeaning = fn ($template): string => \App\Models\TemplatePackage::STATUS_MEANINGS[$template->readiness_status] ?? '';
        @endphp

        @if($rowCount > 0)
            <form method="GET" action="{{ route('workspace.index') }}" class="sh-filter-bar" role="search">
                <div class="sh-filter-search">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <label class="visually-hidden" for="workspace-search">Search workspaces</label>
                    <input class="sh-input" id="workspace-search" type="search" name="q"
                           value="{{ $filters['q'] }}" x-model="q" autocomplete="off"
                           placeholder="Search course code, program or title">
                </div>

                <div class="sh-filter-selects">
                    <label class="visually-hidden" for="workspace-status">Status</label>
                    <select class="sh-select" id="workspace-status" name="status" onchange="this.form.submit()">
                        <option value="">All statuses</option>
                        @foreach($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <label class="visually-hidden" for="workspace-sort">Sort</label>
                    <select class="sh-select" id="workspace-sort" name="sort" onchange="this.form.submit()">
                        <option value="updated_desc" @selected($filters['sort'] === 'updated_desc')>Updated (newest)</option>
                        <option value="updated_asc" @selected($filters['sort'] === 'updated_asc')>Updated (oldest)</option>
                        <option value="title_asc" @selected($filters['sort'] === 'title_asc')>Title (A–Z)</option>
                    </select>

                    @if($hasFilters)
                        <a class="sh-btn sh-btn-ghost" href="{{ route('workspace.index') }}">Reset</a>
                    @endif
                </div>
            </form>

            <div class="sh-row" style="justify-content: space-between; font-size: 13px;">
                <span class="sh-muted">
                    Showing <span x-text="visibleCount">{{ $rowCount }}</span>
                    of {{ $rowCount }} {{ $rowCount === 1 ? 'item' : 'items' }}
                </span>
                <span class="sh-muted">
                    {{ $workspaces->where('status', 'draft')->count() }} draft
                    @if($officialCount > 0)
                        · {{ $officialCount }} official
                        {{ $officialCount === 1 ? 'template' : 'templates' }}
                    @endif
                </span>
            </div>
        @endif

        @if($rowCount === 0)
            <div class="sh-card">
                <div class="sh-card-body">
                    <div class="sh-empty">
                        <div class="sh-empty-icon">
                            <i data-lucide="file-text" aria-hidden="true"></i>
                        </div>
                        <div class="sh-empty-title">No workspace yet.</div>
                        <div>
                            @if($canCreate)
                                Create a template from the PUP structure to get started.
                            @else
                                No official course template is available yet. A HAP administrator marks
                                the official template; it then appears here for you to start from.
                            @endif
                        </div>
                        @if($canCreate)
                            <div style="margin-top: 16px;">
                                <button class="sh-btn sh-btn-primary sh-btn-sm" type="button" @click="showCreate = true">
                                    New template
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="sh-table-wrap sh-table-bordered">
                <table class="sh-table">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 132px;">Preview</th>
                            <th scope="col">Title</th>
                            <th scope="col">Program and section</th>
                            <th scope="col">Status</th>
                            <th scope="col">Versions</th>
                            <th scope="col">Updated</th>
                            <th scope="col" style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    @foreach($groups as $group)
                        @php
                            $groupWorkspace = $group['active'];
                            $groupTemplate = $group['template'];
                        @endphp

                        <tbody x-data="{ open: false }"
                               data-group
                               data-search="{{ $group['search'] }}"
                               x-show="q === '' || $el.dataset.search.includes(q.trim().toLowerCase())">
                            @if($group['primary_kind'] === 'template')
                                <tr>
                                    <td>
                                        <span class="sh-file-icon" style="width: 44px; height: 56px;" aria-hidden="true">
                                            <i data-lucide="file-text" style="width: 18px; height: 18px;"></i>
                                        </span>
                                    </td>
                                    <td>
                                        <strong style="font-size: 14px;">{{ $groupTemplate['course_code'] }}</strong>
                                        <span class="sh-cell-note">
                                            <span class="sh-badge sh-badge-brand" style="margin-right: 6px;">Finalized in FRRS</span>
                                            {{ $groupTemplate['course_subject'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-size: 13px;">{{ $groupTemplate['program_key'] }}</div>
                                        <span class="sh-cell-note">Program and section</span>
                                    </td>
                                    <td>
                                        <span class="sh-badge sh-badge-success">
                                            Ready for Faculty Use
                                        </span>
                                        <span class="sh-cell-note" style="margin-top: 6px;">
                                            {{ $groupTemplate['file_name'] ?: 'Finalized course syllabus' }}
                                        </span>
                                    </td>
                                    <td class="sh-muted" style="font-size: 13px;">—</td>
                                    <td class="sh-muted" style="font-size: 13px; white-space: nowrap;">
                                        {{ \Illuminate\Support\Carbon::parse($groupTemplate['updated_at'])->format('M d, Y · g:i A') }}
                                    </td>
                                    <td>
                                        <div class="sh-action-group" style="justify-content: flex-end;">
                                            <form method="POST" action="{{ route('workspace.from-template') }}">
                                                @csrf
                                                <input type="hidden" name="course_id" value="{{ $groupTemplate['course_id'] }}">
                                                <input type="hidden" name="course_code" value="{{ $groupTemplate['course_code'] }}">
                                                <input type="hidden" name="course_subject" value="{{ $groupTemplate['course_subject'] }}">
                                                <input type="hidden" name="program_id" value="{{ $groupTemplate['program_id'] }}">
                                                <input type="hidden" name="program_key" value="{{ $groupTemplate['program_key'] }}">
                                                <input type="hidden" name="section_id" value="{{ $groupTemplate['section_id'] }}">
                                                <input type="hidden" name="syllabus_id" value="{{ $groupTemplate['syllabus_id'] }}">
                                                <button class="sh-action-btn" type="submit">
                                                    <i data-lucide="plus" aria-hidden="true"></i>
                                                    Start my syllabus
                                                </button>
                                            </form>

                                            @if($group['children'] > 0)
                                                <button class="sh-collapse-link" type="button"
                                                        @click="open = !open" :aria-expanded="open">
                                                    <i data-lucide="chevron-down" aria-hidden="true"></i>
                                                    <span x-show="!open">
                                                        {{ $group['archived'] !== [] ? 'See archived copies' : 'See official template' }}
                                                    </span>
                                                    <span x-show="open" x-cloak>
                                                        {{ $group['archived'] !== [] ? 'Hide archived copies' : 'Hide official template' }}
                                                    </span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @else
                                @php
                                    $workspace = $groupWorkspace;
                                    $titleHasCode = $workspace->course_code
                                        && str_contains(
                                            mb_strtolower($workspace->title),
                                            mb_strtolower($workspace->course_code)
                                        );
                                @endphp

                                <tr>
                                    <td>
                                        <button class="sh-doc-thumb" type="button"
                                                data-url="{{ route('workspace.preview', $workspace) }}"
                                                data-title="{{ $workspace->title }}"
                                                @click="openPreview($el.dataset.url, $el.dataset.title)"
                                                aria-label="Preview {{ $workspace->title }}">
                                            <iframe src="{{ route('workspace.preview', $workspace) }}"
                                                    sandbox
                                                    tabindex="-1"
                                                    aria-hidden="true"
                                                    loading="lazy"
                                                    title="{{ $workspace->title }} preview"></iframe>
                                        </button>
                                    </td>
                                    <td>
                                        <strong style="font-size: 14px;">{{ $workspace->title }}</strong>
                                        @if($facultyView || ! $titleHasCode)
                                            <span class="sh-cell-note">
                                                @if($facultyView)
                                                    <span class="sh-badge sh-badge-neutral" style="margin-right: 6px;">My workspace</span>
                                                @endif
                                                @unless($titleHasCode)
                                                    {{ $workspace->course_code ?: 'No course code' }}
                                                @endunless
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="font-size: 13px;">{{ $workspace->program_key ?: '—' }}</div>
                                        <span class="sh-cell-note">{{ $workspace->program_key ? 'Program and section' : 'No program or section' }}</span>
                                    </td>
                                    <td>
                                        <span class="sh-badge {{ $statusBadge($workspace->status) }}">
                                            {{ $workspace->statusLabel() }}
                                        </span>
                                        @if($workspace->status === 'rejected' && filled($workspace->review_note))
                                            <span class="sh-cell-note" style="margin-top: 6px; white-space: normal; max-width: 30ch; color: var(--sh-warning);">
                                                Director: {{ \Illuminate\Support\Str::limit($workspace->review_note, 70) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="font-size: 13px; white-space: nowrap;">
                                            {{ $workspace->currentRevision?->title() ?? '—' }}
                                        </div>
                                        <span class="sh-cell-note">
                                            {{ $workspace->revisions_count }}
                                            {{ $workspace->revisions_count === 1 ? 'revision' : 'revisions' }}
                                        </span>
                                    </td>
                                    <td class="sh-muted" style="font-size: 13px; white-space: nowrap;">
                                        {{ $workspace->last_saved_at?->format('M d, Y · g:i A') ?? '—' }}
                                    </td>
                                    <td>
                                        <div class="sh-action-group" style="justify-content: flex-end;">
                                            <a class="sh-action-btn" href="{{ route('workspace.editor', $workspace) }}">
                                                <i data-lucide="file-text" aria-hidden="true"></i>
                                                Open editor
                                            </a>

                                            @if($canManage)
                                                @if($workspace->status === 'sent')
                                                    <span class="sh-cell-note" style="white-space: nowrap;">
                                                        Locked in FRRS
                                                    </span>
                                                @elseif($workspace->status === 'submitted')
                                                    <span class="sh-cell-note" style="white-space: nowrap;">
                                                        With the Director
                                                    </span>
                                                @elseif($workspace->status === 'approved')
                                                    <span class="sh-cell-note" style="white-space: nowrap;">
                                                        Official
                                                    </span>
                                                @else
                                                    @if($workspace->status === 'archived')
                                                        <form method="POST" action="{{ route('workspace.restore', $workspace) }}">
                                                            @csrf
                                                            <button class="sh-action-btn" type="submit">
                                                                <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                                                                Restore
                                                            </button>
                                                        </form>
                                                    @else
                                                        <form method="POST" action="{{ route('workspace.archive', $workspace) }}">
                                                            @csrf
                                                            <button class="sh-action-btn" type="submit">
                                                                <i data-lucide="archive" aria-hidden="true"></i>
                                                                Archive
                                                            </button>
                                                        </form>
                                                    @endif

                                                    <button class="sh-action-btn sh-action-btn-danger" type="button"
                                                            data-url="{{ route('workspace.destroy', $workspace) }}"
                                                            data-title="{{ $workspace->title }} · {{ $workspace->revisions_count }} revisions"
                                                            @click="confirmDelete($el.dataset.url, $el.dataset.title)">
                                                        <i data-lucide="trash-2" aria-hidden="true"></i>
                                                        Delete
                                                    </button>
                                                @endif
                                            @endif

                                            @if($group['children'] > 0)
                                                <button class="sh-collapse-link" type="button"
                                                        @click="open = !open" :aria-expanded="open">
                                                    <i data-lucide="chevron-down" aria-hidden="true"></i>
                                                    <span x-show="!open">
                                                        {{ $group['archived'] !== [] ? 'See archived copies' : 'See official template' }}
                                                    </span>
                                                    <span x-show="open" x-cloak>
                                                        {{ $group['archived'] !== [] ? 'Hide archived copies' : 'Hide official template' }}
                                                    </span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endif

                            @if($group['children'] > 0)
                                <tr x-show="open" x-cloak>
                                    <td colspan="7" style="background: var(--sh-surface-soft);">
                                        <table class="sh-table sh-table-compact sh-table-quiet">
                                            <tbody>
                                                @if($group['primary_kind'] === 'workspace' && $groupTemplate !== null)
                                                    <tr>
                                                        <td>
                                                            <span class="sh-badge sh-badge-brand">Finalized in FRRS</span>
                                                            <span class="sh-muted" style="margin-left: 6px;">
                                                                {{ $groupTemplate['file_name'] }}
                                                            </span>
                                                        </td>
                                                        <td>Ready for Faculty Use</td>
                                                        <td class="sh-muted" style="white-space: nowrap;">
                                                            {{ \Illuminate\Support\Carbon::parse($groupTemplate['updated_at'])->format('M d, Y · g:i A') }}
                                                        </td>
                                                        <td style="text-align: right;">
                                                            <span class="sh-cell-note">Your copy started from this file</span>
                                                        </td>
                                                    </tr>
                                                @endif

                                                @foreach($group['archived'] as $archived)
                                                    <tr>
                                                        <td>
                                                            <span class="sh-badge sh-badge-neutral">Archived</span>
                                                            <span style="margin-left: 6px;">
                                                                {{ $archived->currentRevision?->title() ?? $archived->title }}
                                                            </span>
                                                        </td>
                                                        <td>{{ $archived->statusLabel() }}</td>
                                                        <td class="sh-muted" style="white-space: nowrap;">
                                                            {{ $archived->last_saved_at?->format('M d, Y · g:i A') ?? '—' }}
                                                        </td>
                                                        <td style="text-align: right;">
                                                            @if($canManage)
                                                                <div class="sh-action-group" style="justify-content: flex-end;">
                                                                    <form method="POST" action="{{ route('workspace.restore', $archived) }}">
                                                                        @csrf
                                                                        <button class="sh-action-btn" type="submit">
                                                                            <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                                                                            Restore
                                                                        </button>
                                                                    </form>

                                                                    <button class="sh-action-btn sh-action-btn-danger" type="button"
                                                                            data-url="{{ route('workspace.destroy', $archived) }}"
                                                                            data-title="{{ $archived->title }} · {{ $archived->revisions_count }} revisions"
                                                                            @click="confirmDelete($el.dataset.url, $el.dataset.title)">
                                                                        <i data-lucide="trash-2" aria-hidden="true"></i>
                                                                        Delete
                                                                    </button>
                                                                </div>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    @endforeach
                </table>
            </div>

            <div class="sh-search-empty" x-show="visibleCount === 0" x-cloak>
                No workspace or template matches “<span x-text="q"></span>”.
            </div>
        @endif

        {{-- Preview modal (view mode) --}}
        <div class="sh-modal-backdrop" x-show="showPreview" x-cloak
             @keydown.escape.window="showPreview = false" @click.self="showPreview = false"
             role="dialog" aria-modal="true" aria-labelledby="preview-title">
            <div class="sh-preview-modal">
                <div class="sh-modal-head">
                    <div style="min-width: 0;">
                        <h2 class="sh-modal-title" id="preview-title" x-text="previewTitle"></h2>
                        <div class="sh-modal-subtitle">Read-only preview · scroll to read</div>
                    </div>

                    <button class="sh-icon-btn" type="button" @click="showPreview = false" aria-label="Close">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-preview-body">
                    <iframe :src="previewUrl" sandbox title="Document preview"
                            x-show="showPreview"></iframe>
                </div>

                <div class="sh-modal-foot">
                    <button class="sh-btn sh-btn-secondary" type="button" @click="showPreview = false">Close</button>
                </div>
            </div>
        </div>

        {{-- Delete workspace confirmation --}}
        <div class="sh-modal-backdrop" x-show="showDelete" x-cloak
             @keydown.escape.window="showDelete = false" @click.self="showDelete = false"
             role="dialog" aria-modal="true" aria-labelledby="delete-workspace-title">
            <div class="sh-modal">
                <div class="sh-modal-head">
                    <div>
                        <h2 class="sh-modal-title" id="delete-workspace-title">Delete this workspace?</h2>
                        <div class="sh-modal-subtitle">This cannot be undone.</div>
                    </div>

                    <button class="sh-icon-btn" type="button" @click="showDelete = false" aria-label="Close">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="sh-modal-body sh-stack" style="gap: 12px;">
                    <p style="margin: 0; font-size: 13px;">
                        You are about to permanently delete
                        <strong x-text="deleteTitle"></strong>.
                    </p>

                    <div class="sh-notice sh-notice-danger" style="margin: 0;">
                        <div>
                            <div class="sh-notice-title">Gone for good</div>
                            <div>
                                The workspace, every saved revision and its push history are removed.
                                Archive it instead if you only want to hide it.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sh-modal-foot">
                    <button class="sh-btn sh-btn-secondary" type="button" @click="showDelete = false">Cancel</button>
                    <form method="POST" :action="deleteUrl">
                        @csrf
                        @method('DELETE')
                        <button class="sh-btn sh-btn-danger" type="submit">Delete permanently</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Create modal --}}
        <div class="sh-modal-backdrop" x-show="showCreate" x-cloak @click.self="showCreate = false"
             @keydown.escape.window="showCreate = false" role="dialog" aria-modal="true" aria-labelledby="create-title">
            <div class="sh-modal">
                <form method="POST" action="{{ route('workspace.store') }}">
                    @csrf

                    <div class="sh-modal-head">
                        <div>
                            <h2 class="sh-modal-title" id="create-title">New template</h2>
                            <div class="sh-modal-subtitle">
                                Starts from the PUP syllabus structure with institutional content filled in.
                            </div>
                        </div>

                        <button class="sh-icon-btn" type="button" @click="showCreate = false" aria-label="Close">
                            <i data-lucide="x" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="sh-modal-body sh-stack" style="gap: 14px;">
                        @if(! $frrsOnline)
                            <div class="sh-notice sh-notice-danger" style="margin: 0;">
                                <div>
                                    <div class="sh-notice-title">FRRS is unavailable</div>
                                    <div>
                                        The course list could not be loaded, so a template cannot be
                                        created right now. Check that FRRS is running and try again.
                                    </div>
                                </div>
                            </div>
                        @endif

                        <label class="sh-label" for="ws-offering">Course, program and section</label>

                        <div class="sh-combobox">
                            <div class="sh-combobox-input">
                                <i data-lucide="search" aria-hidden="true"></i>
                                <input class="sh-input" id="ws-offering" type="text" x-model="query"
                                       @input.debounce.300ms="searchOfferings"
                                       @disabled(! $frrsOnline)
                                       autocomplete="off"
                                       :placeholder="chosen ? 'Search to change the course' : 'Type at least 3 characters, e.g. INTE 403 or BSIT'">

                                <button v-show="chosen" class="sh-combobox-clear" type="button"
                                        @click="clearOffering" aria-label="Clear selection">&times;</button>
                            </div>

                            <span v-show="searching && ! chosen" class="sh-combobox-hint" x-cloak>Searching…</span>

                            <ul class="sh-combobox-list" x-show="! chosen && suggestions.length > 0" x-cloak>
                                <template x-for="offering in suggestions" :key="offering.key">
                                    <li>
                                        <button type="button" class="sh-combobox-option" @click="chooseOffering(offering)">
                                            <span class="sh-combobox-code" x-text="offering.course_code"></span>
                                            <span class="sh-combobox-meta" x-text="offering.program_key + ' · ' + offering.course_subject"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>

                            <div class="sh-combobox-empty" x-show="! chosen && query.trim().length >= 3 && ! searching && suggestions.length === 0" x-cloak>
                                No FRRS course matches “<span x-text="query"></span>”.
                            </div>
                        </div>

                        <div v-show="chosen" class="sh-combobox-selected">
                            <span class="sh-badge sh-badge-brand" x-text="chosen?.course_code"></span>
                            <span class="sh-muted" x-text="chosen?.program_key"></span>
                            <span class="sh-muted" x-text="chosen?.course_subject"></span>
                            <button class="sh-combobox-clear" type="button" @click="clearOffering"
                                    aria-label="Clear selection" style="position: static; margin-left: auto;">
                                &times;
                            </button>
                        </div>

                        <label class="sh-label" for="ws-title">Title</label>
                        <input class="sh-input" id="ws-title" name="title" x-model="title" required maxlength="200"
                               placeholder="e.g. INTE 403 Course Syllabus">

                        <input type="hidden" name="course_code" :value="chosen?.course_code || ''">
                        <input type="hidden" name="program_key" :value="chosen?.program_key || ''">
                        <input type="hidden" name="frrs_course_id" :value="chosen?.course_id || ''">
                        <input type="hidden" name="frrs_program_id" :value="chosen?.program_id || ''">
                        <input type="hidden" name="frrs_section_id" :value="chosen?.section_id || ''">
                    </div>

                    <div class="sh-modal-foot">
                        <button class="sh-btn sh-btn-secondary" type="button" @click="showCreate = false">Cancel</button>
                        <button class="sh-btn sh-btn-primary" type="submit"
                                :disabled="! chosen || title.trim() === ''">
                            Create workspace
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
