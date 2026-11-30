<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $entry->course_code }} — SyllabiHub public catalogue</title>
    <link rel="stylesheet" href="/css/syllabihub.css">
</head>
<body>
<header class="sh-topbar">
    <div class="sh-brand">SyllabiHub</div>
    <div><a href="/public/catalogue">Back to search</a></div>
</header>

<main class="sh-shell" style="display:block;max-width:900px;margin:0 auto;">
    <section class="sh-card">
        <h1>{{ $entry->course_code }} — {{ $entry->course_title }}</h1>
        <p>
            <span class="sh-badge">{{ $entry->academic_term }}</span>
            @if ($entry->program)<span class="sh-badge">{{ $entry->program }}</span>@endif
        </p>
        @if ($entry->summary)
            <p>{{ $entry->summary }}</p>
        @endif

        <div class="sh-alert sh-alert--warn">
            <strong>No approved syllabus file is currently available.</strong><br>
            SyllabiHub does not publish an official syllabus unless FRRS approval and public eligibility are
            both established. Those institutional decisions are not configured in this local environment
            (OPEN-012 remains unresolved), so no file is served.
        </div>

        <p><a class="sh-btn sh-btn--ghost" href="/public/catalogue">Return to search</a></p>

        <p class="sh-note">
            No draft, working revision, private submission metadata or faculty content is exposed on this page.
        </p>
    </section>
</main>
</body>
</html>
