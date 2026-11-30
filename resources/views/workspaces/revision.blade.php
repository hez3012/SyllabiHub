@extends('layouts.app')

@section('title', 'Revision r'.$revision->revision_number)

@section('content')
    <section class="sh-card">
        <p class="sh-note"><a href="/workspaces/{{ $workspace->id }}/revisions">&larr; Revision history</a></p>
        <h1>Revision r{{ $revision->revision_number }}</h1>
        <p class="sh-note">
            Saved {{ $revision->created_at }} · hash <span class="sh-code">{{ substr($revision->content_hash, 0, 16) }}</span>
            @if ($revision->sourceTemplate) · source {{ $revision->sourceTemplate->title }} @endif
        </p>
        <div class="sh-preview">{!! \App\Support\Documents\ContentSanitizer::clean((string) $revision->content_html) !!}</div>
        @if ($canRestore)
            <form method="POST" action="/workspaces/{{ $workspace->id }}/revisions/{{ $revision->id }}/restore"
                  onsubmit="return confirm('Restore this revision as a new current revision?');">
                @csrf
                <button class="sh-btn" type="submit">Restore as new revision</button>
            </form>
        @endif
    </section>
@endsection
