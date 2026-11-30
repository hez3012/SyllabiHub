<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Public catalogue — SyllabiHub</title>
    <link rel="stylesheet" href="/css/syllabihub.css">
</head>
<body>
<header class="sh-topbar">
    <div class="sh-brand">SyllabiHub <span class="sh-muted" style="color:#9ca3af;font-weight:400;">Public View Access</span></div>
    <div><a href="/">Back to access choices</a></div>
</header>

<main class="sh-shell" style="display:block;max-width:1000px;margin:0 auto;">
    <section class="sh-card">
        <h1>Public syllabus catalogue</h1>
        <p class="sh-muted">
            Anonymous browsing. Only entries explicitly listed for SyllabiHub presentation are shown.
            Official FRRS approval and public eligibility remain institutional decisions.
        </p>
        @if ($introNotice !== '')
            <div class="sh-alert sh-alert--warn">{{ $introNotice }}</div>
        @endif
        <form method="GET" action="/public/catalogue">
            <div class="sh-form-row">
                <label for="q">Search by course code or title</label>
                <input id="q" name="q" value="{{ $search }}" placeholder="e.g. IT 101 or Syllabus">
            </div>
            <button class="sh-btn" type="submit">Search</button>
            @if ($search !== '')
                <a class="sh-btn sh-btn--ghost" href="/public/catalogue">Clear</a>
            @endif
        </form>
    </section>

    <section class="sh-card">
        @if ($entries->isEmpty())
            <div class="sh-alert sh-alert--warn">No listed course matches this search.</div>
        @else
            <table class="sh-table">
                <thead><tr><th>Course</th><th>Term</th><th>Program</th><th></th></tr></thead>
                <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td>{{ $entry->course_code }} — {{ $entry->course_title }}</td>
                        <td>{{ $entry->academic_term }}</td>
                        <td>{{ $entry->program ?: '—' }}</td>
                        <td><a href="/public/catalogue/{{ $entry->id }}">View</a></td>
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
</main>
</body>
</html>
