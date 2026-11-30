@extends('layouts.app')

@section('title', 'Compare revisions')

@section('content')
    <section class="sh-card">
        <p class="sh-note"><a href="/workspaces/{{ $workspace->id }}/revisions">&larr; Revision history</a></p>
        <h1>Compare revisions</h1>
        <p class="sh-note">Side-by-side content. The historical revision is never modified.</p>
    </section>

    <div class="sh-compare">
        <section class="sh-card">
            <h2>r{{ $left->revision_number }} ({{ $left->created_at }})</h2>
            <div class="sh-preview">{!! \App\Support\Documents\ContentSanitizer::clean((string) $left->content_html) !!}</div>
        </section>
        <section class="sh-card">
            <h2>Current @if ($right) r{{ $right->revision_number }} ({{ $right->created_at }}) @endif</h2>
            @if ($right)
                <div class="sh-preview">{!! \App\Support\Documents\ContentSanitizer::clean((string) $right->content_html) !!}</div>
            @else
                <p class="sh-note">No current revision.</p>
            @endif
        </section>
    </div>
@endsection
