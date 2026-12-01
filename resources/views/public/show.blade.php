@extends('layouts.public')

@section('title', $workspace->course_code.' · SyllabiHub')

@section('content')
    @include('components.public-notice-modal')

    <div class="sh-stack" style="gap: var(--sh-space-5);">
        <div class="sh-stack" style="gap: 6px;">
            <a class="sh-btn sh-btn-ghost sh-btn-sm" href="{{ route('public.catalogue') }}" style="align-self: flex-start;">
                <i data-lucide="arrow-left" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                Catalogue
            </a>

            <h1 class="sh-title-sm" style="font-size: 22px;">
                {{ $workspace->course_code }} · {{ $workspace->program_key ?: 'No program' }}
            </h1>

            <div class="sh-row" style="gap: 8px; flex-wrap: wrap;">
                @if($workspace->isOfficial())
                    <span class="sh-badge sh-badge-brand">Current official version</span>
                @else
                    <span class="sh-badge sh-badge-neutral">Previous version</span>
                @endif
                <span class="sh-muted" style="font-size: 13px;">
                    Published {{ $workspace->published_at?->format('M d, Y') ?? '—' }}
                </span>
            </div>
        </div>

        <div class="sh-row" style="gap: 8px; flex-wrap: wrap;">
            @if($hasPdf)
                <a class="sh-btn sh-btn-primary sh-btn-sm" href="{{ route('public.pdf', $workspace) }}"
                   target="_blank" rel="noopener">
                    <i data-lucide="external-link" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                    Open PDF
                </a>
            @endif
            @if($hasDocx)
                <a class="sh-btn sh-btn-secondary sh-btn-sm" href="{{ route('public.docx', $workspace) }}">
                    <i data-lucide="download" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                    Download DOCX
                </a>
            @endif
            @unless($hasPdf || $hasDocx)
                <div class="sh-notice sh-notice-warning" style="margin: 0;">
                    <div>
                        <div class="sh-notice-title">This version is unavailable</div>
                        <div>The published files are missing. Please check back later.</div>
                    </div>
                </div>
            @endunless
        </div>

        @if($hasPdf)
            <div class="sh-docview">
                <div class="sh-docview-bar">
                    <span class="sh-docview-name">
                        <i data-lucide="file-text" aria-hidden="true" style="width: 15px; height: 15px;"></i>
                        <span>{{ $workspace->course_code }} · published syllabus</span>
                    </span>
                    <div class="sh-docview-actions">
                        <a class="sh-action-btn" href="{{ route('public.pdf', $workspace) }}" target="_blank" rel="noopener">
                            <i data-lucide="external-link" aria-hidden="true"></i>
                            Open
                        </a>
                    </div>
                </div>

                <div class="sh-docview-stage">
                    <iframe class="sh-docview-page"
                            src="{{ route('public.pdf', $workspace) }}#toolbar=0&navpanes=0&statusbar=0&view=FitH"
                            title="Published syllabus PDF"></iframe>
                </div>

                <div class="sh-docview-foot">
                    <span>Published {{ $workspace->published_at?->format('M d, Y') ?? '—' }}</span>
                    <span>PDF</span>
                </div>
            </div>
        @endif

        @if($previous->isNotEmpty())
            <section class="sh-stack" style="gap: var(--sh-space-3);">
                <h2 class="sh-title-sm" style="font-size: 16px;">Previous versions</h2>

                <div class="sh-table-wrap sh-table-bordered">
                    <table class="sh-table">
                        <thead>
                            <tr>
                                <th scope="col">Published</th>
                                <th scope="col">Status</th>
                                <th scope="col" style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($previous as $version)
                                <tr>
                                    <td style="font-size: 13px; white-space: nowrap;">
                                        {{ $version->published_at?->format('M d, Y') ?? '—' }}
                                    </td>
                                    <td style="font-size: 13px;">
                                        <span class="sh-badge sh-badge-neutral">Archived</span>
                                    </td>
                                    <td>
                                        <div class="sh-action-group" style="justify-content: flex-end;">
                                            <a class="sh-action-btn" href="{{ route('public.show', $version) }}">
                                                <i data-lucide="file-text" aria-hidden="true"></i>
                                                Read
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
