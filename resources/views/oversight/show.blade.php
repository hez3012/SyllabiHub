@extends('layouts.app')

@section('title', $workspace->course_code.' · Review')
@section('heading', 'Academic oversight')

@section('content')
    @php
        $canDecide = $workspace->status === \App\Models\SyllabusWorkspace::STATUS_SUBMITTED;
        $statusBadge = match ($workspace->status) {
            'approved' => 'sh-badge-success',
            'rejected' => 'sh-badge-warning',
            'submitted' => 'sh-badge-warning',
            'archived' => 'sh-badge-neutral',
            default => 'sh-badge-info',
        };
    @endphp

    <div class="sh-stack" x-data="{ approveOpen: false, returnOpen: false }" style="gap: var(--sh-space-5);">
        <div class="sh-row" style="justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
            <div class="sh-stack" style="gap: 6px;">
                <a class="sh-btn sh-btn-ghost sh-btn-sm" href="{{ route('oversight.index') }}" style="align-self: flex-start;">
                    <i data-lucide="arrow-left" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                    Review queue
                </a>
                <h1 class="sh-title-sm" style="font-size: 22px;">
                    {{ $workspace->course_code }} · {{ $workspace->program_key ?: 'No program' }}
                </h1>
                <div class="sh-row" style="gap: 8px;">
                    <span class="sh-badge {{ $statusBadge }}">{{ $workspace->statusLabel() }}</span>
                    @if($workspace->isOfficial())
                        <span class="sh-badge sh-badge-brand">Official</span>
                    @endif
                    @if($workspace->isPublished())
                        <span class="sh-badge sh-badge-success">Public</span>
                    @elseif($workspace->status === 'approved')
                        <span class="sh-badge sh-badge-neutral">Private</span>
                    @endif
                </div>
            </div>

            @if($canDecide)
                <div class="sh-row" style="gap: 8px;">
                    <button class="sh-btn sh-btn-secondary" type="button" @click="returnOpen = true">
                        <i data-lucide="rotate-ccw" aria-hidden="true" style="width: 16px; height: 16px;"></i>
                        Return to faculty
                    </button>
                    <button class="sh-btn sh-btn-primary" type="button" @click="approveOpen = true">
                        <i data-lucide="check" aria-hidden="true" style="width: 16px; height: 16px;"></i>
                        Approve
                    </button>
                </div>
            @endif
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: var(--sh-space-6); align-items: flex-start;">
            <section style="flex: 1 1 620px; min-width: 0;">
                <div class="sh-docview">
                    <div class="sh-docview-bar">
                        <span class="sh-docview-name">
                            <i data-lucide="file-text" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                            <span>
                                {{ $workspace->course_code }}
                                · {{ $workspace->submittedRevision?->title() ?? 'Submitted syllabus' }}
                            </span>
                        </span>

                        <div class="sh-docview-actions">
                            @if($hasPdf)
                                <a class="sh-action-btn" href="{{ route('oversight.pdf', $workspace) }}"
                                   target="_blank" rel="noopener">
                                    <i data-lucide="external-link" aria-hidden="true"></i>
                                    Open
                                </a>
                            @endif
                            @if($hasDocx)
                                <a class="sh-action-btn" href="{{ route('oversight.docx', $workspace) }}">
                                    <i data-lucide="download" aria-hidden="true"></i>
                                    DOCX
                                </a>
                            @endif
                        </div>
                    </div>

                    @if($hasPdf)
                        <div class="sh-docview-stage">
                            <iframe class="sh-docview-page"
                                    src="{{ route('oversight.pdf', $workspace) }}#toolbar=0&navpanes=0&statusbar=0&view=FitH"
                                    title="Submitted syllabus PDF"></iframe>
                        </div>

                        <div class="sh-docview-foot">
                            <span>Read-only submission · this PDF is the frozen copy the faculty sent</span>
                            <span>PDF</span>
                        </div>
                    @else
                        <div class="sh-docview-empty">
                            <div class="sh-empty">
                                <div class="sh-empty-icon">
                                    <i data-lucide="triangle-alert" aria-hidden="true"></i>
                                </div>
                                <div class="sh-empty-title">The PDF is not available</div>
                                <div>
                                    This submission has no stored PDF. Review the DOCX instead, or return it
                                    so the faculty member can send it again.
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <aside style="flex: 0 1 340px; min-width: 280px; gap: var(--sh-space-4);" class="sh-stack">
                <div class="sh-card">
                    <div class="sh-card-body sh-stack" style="gap: 10px;">
                        <h2 class="sh-title-sm" style="font-size: 15px;">Submission</h2>

                        <div class="sh-status-list">
                            <div class="sh-status-row">
                                <span>Faculty reference</span>
                                <span class="sh-muted">#{{ $workspace->owner_subject }}</span>
                            </div>
                            <div class="sh-status-row">
                                <span>Revision</span>
                                <span class="sh-muted" style="text-align: right;">
                                    {{ $workspace->submittedRevision?->title() ?? $workspace->currentRevision?->title() ?? '—' }}
                                </span>
                            </div>
                            <div class="sh-status-row">
                                <span>Sent</span>
                                <span class="sh-muted">{{ $workspace->submitted_at?->format('M d, Y · g:i A') ?? '—' }}</span>
                            </div>
                            <div class="sh-status-row">
                                <span>Template</span>
                                <span class="sh-muted">{{ $workspace->sourceTemplate?->file_name ?? '—' }}</span>
                            </div>
                        </div>

                        @if(filled($workspace->submission_note))
                            <div class="sh-stack" style="gap: 4px;">
                                <span class="sh-label">Note from the faculty</span>
                                <p class="sh-muted" style="font-size: 13px; white-space: pre-line; margin: 0;">
                                    {{ $workspace->submission_note }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                @if(filled($workspace->review_note))
                    <div class="sh-card">
                        <div class="sh-card-body sh-stack" style="gap: 6px;">
                            <h2 class="sh-title-sm" style="font-size: 15px;">Your note</h2>
                            <p class="sh-muted" style="font-size: 13px; white-space: pre-line; margin: 0;">
                                {{ $workspace->review_note }}
                            </p>
                            <span class="sh-cell-note">
                                {{ $workspace->reviewed_at?->format('M d, Y · g:i A') ?? '' }}
                            </span>
                        </div>
                    </div>
                @endif

                @if(in_array($workspace->status, ['approved', 'archived'], true))
                    <div class="sh-card">
                        <div class="sh-card-body sh-stack" style="gap: 10px;">
                            <h2 class="sh-title-sm" style="font-size: 15px;">Public catalogue</h2>

                            <p class="sh-muted" style="font-size: 13px; margin: 0;">
                                @if($workspace->isPublished())
                                    This version is visible to anonymous visitors.
                                @else
                                    This version is approved but hidden from the public catalogue.
                                @endif
                            </p>

                            <form method="POST" action="{{ route('oversight.publication', $workspace) }}">
                                @csrf
                                <input type="hidden" name="publish" value="{{ $workspace->isPublished() ? 0 : 1 }}">
                                <button class="sh-btn {{ $workspace->isPublished() ? 'sh-btn-secondary' : 'sh-btn-primary' }} sh-btn-sm"
                                        type="submit">
                                    @if($workspace->isPublished())
                                        <i data-lucide="eye-off" aria-hidden="true" style="width: 14px; height: 14px;"></i>
                                        Remove from public catalogue
                                    @else
                                        <i data-lucide="eye" aria-hidden="true" style="width: 14px; height: 14px;"></i>
                                        Publish to public catalogue
                                    @endif
                                </button>
                            </form>

                            <span class="sh-cell-note">
                                Publication is separate from approval. Changing it here applies immediately.
                            </span>
                        </div>
                    </div>
                @endif

                @unless($canDecide)
                    <div class="sh-notice sh-notice-info" style="margin: 0;">
                        <div>
                            <div class="sh-notice-title">Already decided</div>
                            <div>
                                This syllabus is no longer waiting for review, so no decision can be made
                                here. A new submission is required for another decision.
                            </div>
                        </div>
                    </div>
                @endunless
            </aside>
        </div>

        {{-- Approve confirmation --}}
        <div class="sh-modal-backdrop"
             x-show="approveOpen" x-cloak
             @keydown.escape.window="approveOpen = false"
             @click.self="approveOpen = false"
             role="dialog" aria-modal="true" aria-labelledby="approve-title">
            <div class="sh-modal">
                <form method="POST" action="{{ route('oversight.approve', $workspace) }}">
                    @csrf

                    <div class="sh-modal-head">
                        <div>
                            <h2 class="sh-modal-title" id="approve-title">Approve this syllabus?</h2>
                            <div class="sh-modal-subtitle">
                                {{ $workspace->course_code }} · {{ $workspace->program_key ?: 'No program' }}
                            </div>
                        </div>
                        <button class="sh-icon-btn" type="button" @click="approveOpen = false" aria-label="Close">
                            <i data-lucide="x" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="sh-modal-body sh-stack" style="gap: 12px;">
                        <label style="display: flex; gap: 10px; align-items: flex-start; font-size: 13px; line-height: 1.5;">
                            <input type="checkbox" name="publish" value="1" checked style="margin-top: 3px;">
                            <span>
                                <strong>Publish to the public catalogue</strong><br>
                                Anonymous visitors can read this version. The previous official version for
                                this course and program becomes archived but stays visible.
                            </span>
                        </label>

                        <div class="sh-stack" style="gap: 6px;">
                            <label class="sh-label" for="approve-note">Note to the faculty (optional)</label>
                            <textarea class="sh-textarea" id="approve-note" name="note" rows="3" maxlength="1000"
                                      placeholder="Anything the faculty member should know about this approval."></textarea>
                        </div>

                        <div class="sh-notice sh-notice-info" style="margin: 0;">
                            <div>
                                <div class="sh-notice-title">What approving does</div>
                                <div>
                                    The syllabus becomes the official version for this course and program and
                                    is locked from further editing. Clear the checkbox to approve it privately.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="sh-modal-foot">
                        <button class="sh-btn sh-btn-secondary" type="button" @click="approveOpen = false">Cancel</button>
                        <button class="sh-btn sh-btn-primary" type="submit">Approve</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Return confirmation --}}
        <div class="sh-modal-backdrop"
             x-show="returnOpen" x-cloak
             @keydown.escape.window="returnOpen = false"
             @click.self="returnOpen = false"
             role="dialog" aria-modal="true" aria-labelledby="return-title">
            <div class="sh-modal">
                <form method="POST" action="{{ route('oversight.return', $workspace) }}">
                    @csrf

                    <div class="sh-modal-head">
                        <div>
                            <h2 class="sh-modal-title" id="return-title">Return to the faculty?</h2>
                            <div class="sh-modal-subtitle">The faculty member can edit and send it again.</div>
                        </div>
                        <button class="sh-icon-btn" type="button" @click="returnOpen = false" aria-label="Close">
                            <i data-lucide="x" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="sh-modal-body sh-stack" style="gap: 12px;">
                        <div class="sh-stack" style="gap: 6px;">
                            <label class="sh-label" for="return-note">What needs to change?</label>
                            <textarea class="sh-textarea" id="return-note" name="note" rows="4" maxlength="1000" required
                                      placeholder="Explain what the faculty member should fix before resending."></textarea>
                            @error('note')
                                <span class="sh-cell-note" style="color: var(--sh-danger);">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="sh-notice sh-notice-warning" style="margin: 0;">
                            <div>
                                <div class="sh-notice-title">Nothing is published</div>
                                <div>
                                    Returning only unlocks the workspace. No public version changes.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="sh-modal-foot">
                        <button class="sh-btn sh-btn-secondary" type="button" @click="returnOpen = false">Cancel</button>
                        <button class="sh-btn sh-btn-primary" type="submit">Return to faculty</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
