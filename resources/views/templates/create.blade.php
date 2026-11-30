@extends('layouts.app')

@section('title', 'Retrieve template package')

@section('content')
    <section class="sh-card">
        <p class="sh-note"><a href="/templates">&larr; Template readiness</a></p>
        <h1>Retrieve a template package</h1>
        <p class="sh-muted">
            Record the FRRS source identity and version you are onboarding. This creates a SyllabiHub
            technical package in <strong>Retrieved</strong> state; it does not change FRRS.
        </p>

        @if ($errors->any())
            <div class="sh-alert sh-alert--deny">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form method="POST" action="/templates">
            @csrf
            <div class="sh-form-row">
                <label for="title">Package title</label>
                <input id="title" name="title" value="{{ old('title') }}" required maxlength="255">
            </div>
            <div class="sh-form-row">
                <label for="source_reference">FRRS source template reference</label>
                <input id="source_reference" name="source_reference" value="{{ old('source_reference') }}" required maxlength="255">
            </div>
            <div class="sh-form-row">
                <label for="source_version">Source version</label>
                <input id="source_version" name="source_version" value="{{ old('source_version') }}" maxlength="64">
            </div>
            <div class="sh-form-row">
                <label for="mapping_version">SyllabiHub mapping version</label>
                <input id="mapping_version" name="mapping_version" value="{{ old('mapping_version') }}" maxlength="64">
            </div>
            <div class="sh-form-row">
                <label for="notes">Notes</label>
                <input id="notes" name="notes" value="{{ old('notes') }}" maxlength="4000">
            </div>
            <button class="sh-btn" type="submit">Create package</button>
        </form>
    </section>
@endsection
