@extends('layouts.app')

@section('title', 'Catalogue administration')

@section('content')
    <section class="sh-card">
        <h1>Public catalogue administration</h1>
        <p class="sh-muted">
            This manages SyllabiHub presentation entries only. <strong>OPEN-012 remains unresolved:</strong>
            SyllabiHub does not decide institutional publication or public eligibility. Listing an entry here
            is not an FRRS approval, and the public view states that limitation.
        </p>
        @if ($introNotice !== '')
            <div class="sh-alert sh-alert--warn">{{ $introNotice }}</div>
        @endif
    </section>

    @if ($canManage)
        <section class="sh-card">
            <h2>Add or update a course entry</h2>
            <form method="POST" action="/catalogue">
                @csrf
                <div class="sh-form-row">
                    <label for="course_code">Course code</label>
                    <input id="course_code" name="course_code" required maxlength="32">
                </div>
                <div class="sh-form-row">
                    <label for="course_title">Course title</label>
                    <input id="course_title" name="course_title" required maxlength="255">
                </div>
                <div class="sh-form-row">
                    <label for="program">Program (optional)</label>
                    <input id="program" name="program" maxlength="128">
                </div>
                <div class="sh-form-row">
                    <label for="academic_term">Academic term</label>
                    <input id="academic_term" name="academic_term" required maxlength="64">
                </div>
                <div class="sh-form-row">
                    <label for="summary">Public summary (optional)</label>
                    <input id="summary" name="summary" maxlength="2000">
                </div>
                <button class="sh-btn" type="submit">Save entry</button>
            </form>
        </section>
    @endif

    <section class="sh-card">
        <h2>Entries</h2>
        @if ($entries->isEmpty())
            <p class="sh-note">No catalogue entry exists yet.</p>
        @else
            <table class="sh-table">
                <thead><tr><th>Course</th><th>Term</th><th>Status</th><th>Listed by</th><th></th></tr></thead>
                <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td>{{ $entry->course_code }} — {{ $entry->course_title }}<div class="sh-note">{{ $entry->program }}</div></td>
                        <td>{{ $entry->academic_term }}</td>
                        <td>
                            <span class="sh-badge {{ $entry->status === 'listed' ? 'sh-badge--ok' : '' }}">{{ $entry->status }}</span>
                        </td>
                        <td class="sh-note">{{ $entry->listed_by_subject ?? '—' }}</td>
                        <td>
                            @if ($canManage)
                                <form method="POST" action="/catalogue/{{ $entry->id }}/toggle"
                                      onsubmit="return confirm('Change this catalogue presentation state?');">
                                    @csrf
                                    <button class="sh-btn sh-btn--ghost" type="submit">
                                        {{ $entry->status === 'listed' ? 'Unlist' : 'List' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="sh-note">
                @if ($entries->previousPageUrl())<a href="{{ $entries->previousPageUrl() }}">&larr; Previous</a>@endif
                Page {{ $entries->currentPage() }} of {{ $entries->lastPage() }}
                @if ($entries->nextPageUrl()) · <a href="{{ $entries->nextPageUrl() }}">Next &rarr;</a>@endif
            </p>
        @endif
    </section>
@endsection
