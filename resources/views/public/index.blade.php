@extends('layouts.public')

@section('title', 'SyllabiHub · Public catalogue')

@section('content')
    @include('components.public-notice-modal')

    <div class="sh-stack" style="gap: var(--sh-space-8);">
        <section class="sh-stack" style="max-width: 720px;">
            <span class="sh-eyebrow">Public access</span>
            <h1 class="sh-title">Published syllabi.</h1>
            <p class="sh-lead">
                Read course syllabi approved by the Director. Only versions cleared for public
                release appear here; drafts and returned work never do.
            </p>
        </section>

        <form method="GET" action="{{ route('public.catalogue') }}" class="sh-row" role="search">
            <label class="visually-hidden" for="public-q">Search course code, program or title</label>
            <input class="sh-input" id="public-q" name="q" value="{{ $term }}"
                   placeholder="Search course code, program or title" style="max-width: 420px;">
            <button class="sh-btn sh-btn-primary" type="submit">Search</button>
            @if($term !== '')
                <a class="sh-btn sh-btn-ghost" href="{{ route('public.catalogue') }}">Clear</a>
            @endif
        </form>

        @if($groups->isEmpty())
            <div class="sh-card">
                <div class="sh-card-body">
                    <div class="sh-empty">
                        <div class="sh-empty-icon">
                            <i data-lucide="book-open" aria-hidden="true"></i>
                        </div>
                        <div class="sh-empty-title">
                            {{ $term !== '' ? 'No published syllabus matches “'.$term.'”.' : 'Nothing is published yet.' }}
                        </div>
                        <div>
                            {{ $term !== ''
                                ? 'Try a different course code or clear the search.'
                                : 'Approved syllabi appear here once the Director publishes them.' }}
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="sh-stack" style="gap: var(--sh-space-3);">
                <div class="sh-row" style="justify-content: space-between;">
                    <h2 class="sh-title-sm" style="font-size: 16px;">Catalogue</h2>
                    <span class="sh-badge sh-badge-neutral">{{ $groups->count() }}</span>
                </div>

                <div class="sh-table-wrap sh-table-bordered">
                    <table class="sh-table">
                        <thead>
                            <tr>
                                <th scope="col">Course</th>
                                <th scope="col">Program</th>
                                <th scope="col">Published</th>
                                <th scope="col">Versions</th>
                                <th scope="col" style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        @foreach($groups as $group)
                            @php($current = $group['current'])
                            <tbody x-data="{ open: false }">
                                <tr>
                                    <td>
                                        <strong style="font-size: 14px;">{{ $current->course_code }}</strong>
                                        <span class="sh-cell-note">
                                            {{ $current->sourceTemplate?->course_subject ?: $current->title }}
                                        </span>
                                    </td>
                                    <td style="font-size: 13px;">{{ $current->program_key ?: '—' }}</td>
                                    <td class="sh-muted" style="font-size: 13px; white-space: nowrap;">
                                        {{ $current->published_at?->format('M d, Y') ?? '—' }}
                                    </td>
                                    <td style="font-size: 13px;">
                                        @if($current->isOfficial())
                                            <span class="sh-badge sh-badge-brand">Current</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="sh-action-group" style="justify-content: flex-end;">
                                            <a class="sh-action-btn" href="{{ route('public.show', $current) }}">
                                                <i data-lucide="file-text" aria-hidden="true"></i>
                                                Read
                                            </a>
                                            <a class="sh-action-btn" href="{{ route('public.pdf', $current) }}"
                                               target="_blank" rel="noopener">
                                                <i data-lucide="external-link" aria-hidden="true"></i>
                                                PDF
                                            </a>

                                            @if($group['previous']->isNotEmpty())
                                                <button class="sh-collapse-link" type="button"
                                                        @click="open = !open" :aria-expanded="open">
                                                    <i data-lucide="chevron-down" aria-hidden="true"></i>
                                                    <span x-show="!open">See archived versions</span>
                                                    <span x-show="open" x-cloak>Hide archived versions</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                @if($group['previous']->isNotEmpty())
                                    <tr x-show="open" x-cloak>
                                        <td colspan="5" style="background: var(--sh-surface-soft);">
                                            <table class="sh-table sh-table-compact sh-table-quiet">
                                                <tbody>
                                                    @foreach($group['previous'] as $version)
                                                        <tr>
                                                            <td>
                                                                <span class="sh-badge sh-badge-neutral">Archived</span>
                                                                <span class="sh-muted" style="margin-left: 6px;">
                                                                    {{ $version->published_at?->format('M d, Y') ?? '—' }}
                                                                </span>
                                                            </td>
                                                            <td style="text-align: right;">
                                                                <div class="sh-action-group" style="justify-content: flex-end;">
                                                                    <a class="sh-action-btn" href="{{ route('public.show', $version) }}">
                                                                        <i data-lucide="file-text" aria-hidden="true"></i>
                                                                        Read
                                                                    </a>
                                                                    <a class="sh-action-btn" href="{{ route('public.pdf', $version) }}"
                                                                       target="_blank" rel="noopener">
                                                                        <i data-lucide="external-link" aria-hidden="true"></i>
                                                                        PDF
                                                                    </a>
                                                                </div>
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
            </div>
        @endif
    </div>
@endsection
