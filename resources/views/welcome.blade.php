<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SyllabiHub — Centralized Course Syllabus Information System</title>
    <link rel="stylesheet" href="/css/syllabihub.css">
</head>
<body>
<div class="sh-public">
    <header class="sh-public__header">
        <div>
            <div class="sh-public__eyebrow">PUP — Taguig</div>
            <h1>SyllabiHub</h1>
            <p class="sh-muted">Centralized Course Syllabus Information System</p>
        </div>
        <div class="sh-public__mark" aria-hidden="true">SH</div>
    </header>

    <main class="sh-public__card">
        <h2>Choose an access method</h2>

        <a class="sh-access" href="/auth/frrs/redirect?entry=homepage">
            <span class="sh-access__title">Login Locally via FRRS</span>
            <span class="sh-access__meta">Same-tab FRRS login and role selection, then a verified return to SyllabiHub.</span>
        </a>

        <button type="button" class="sh-access sh-access--disabled" disabled aria-disabled="true">
            <span class="sh-access__title">Login SyllabiHub via FRRS (IDP)</span>
            <span class="sh-access__meta">Institutional IDP is not active during FoR local staging.</span>
        </button>

        <a class="sh-access" href="/public/catalogue">
            <span class="sh-access__title">Public View Access</span>
            <span class="sh-access__meta">Browse the public catalogue without signing in.</span>
        </a>

        <p class="sh-note">
            SyllabiHub keeps no institutional password. Identity and institutional roles stay in FRRS;
            SyllabiHub evaluates its own application permissions for the currently selected FRRS role.
        </p>
    </main>
</div>
</body>
</html>
