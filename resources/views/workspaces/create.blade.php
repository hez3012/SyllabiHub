@extends('layouts.app')

@section('title', 'Create workspace')

@section('content')
    <section class="sh-card">
        <h1>Create syllabus workspace</h1>
        <p class="sh-muted">
            Only a template package in <strong>Ready for Faculty Use</strong> can be assigned. The official
            FRRS HAP template status is separate and is not changed here.
        </p>

        @if ($errors->any())
            <div class="sh-alert sh-alert--deny">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="/workspaces">
            @csrf
            <div class="sh-form-row">
                <label for="course_code">Course code</label>
                <input id="course_code" name="course_code" value="{{ old('course_code') }}" required maxlength="32">
            </div>
            <div class="sh-form-row">
                <label for="course_title">Course title</label>
                <input id="course_title" name="course_title" value="{{ old('course_title') }}" required maxlength="255">
            </div>
            <div class="sh-form-row">
                <label for="program">Program (optional)</label>
                <input id="program" name="program" value="{{ old('program') }}" maxlength="128">
            </div>
            <div class="sh-form-row">
                <label for="academic_term">Academic term</label>
                <input id="academic_term" name="academic_term" value="{{ old('academic_term') }}" placeholder="e.g. First Semester 2026-2027" required maxlength="64">
            </div>
            <div class="sh-form-row">
                <label for="template_package_id">Ready template package</label>
                <select id="template_package_id" name="template_package_id">
                    <option value="">No template linked</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}" @selected(old('template_package_id') == $template->id)>
                            {{ $template->title }} (source {{ $template->source_version ?: 'n/a' }})
                        </option>
                    @endforeach
                </select>
                @if ($templates->isEmpty())
                    <div class="sh-note">No package is Ready for Faculty Use yet. An authorized template manager must complete the readiness lifecycle first.</div>
                @endif
            </div>
            <button type="submit" class="sh-btn">Create workspace</button>
        </form>
    </section>
@endsection
