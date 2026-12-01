@extends('layouts.app')

@section('title', 'Umo proof of concept')
@section('heading', 'Umo proof of concept')

@section('content')
    <div class="sh-stack" style="gap: 16px;">
        <div class="sh-notice sh-notice-warning">
            <div>
                <div class="sh-notice-title">Local proof of concept</div>
                <div>
                    Stage 5B.0 only. Import a real course syllabus, edit it, and export DOCX,
                    HTML and PDF. Everything runs inside an isolated iframe.
                </div>
            </div>
        </div>

        <div style="border: 1px solid var(--sh-border); border-radius: var(--sh-radius-md); overflow: hidden; background: #fff;">
            <iframe
                src="{{ asset('poc/umo-app/index.html') }}#csrf={{ urlencode($csrfToken) }}"
                title="Umo editor proof of concept"
                style="width: 100%; height: 78vh; border: 0; display: block;"
            ></iframe>
        </div>

        <div class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm" style="font-size: 15px;">Fidelity checklist</h2>
            </div>
            <div class="sh-card-body">
                <div class="sh-status-list">
                    <div class="sh-status-row">
                        <span>Text, headings and lists</span>
                        <span class="sh-muted">Compare import result with the source file</span>
                    </div>
                    <div class="sh-status-row">
                        <span>Simple tables</span>
                        <span class="sh-muted">Rows, columns and cell text</span>
                    </div>
                    <div class="sh-status-row">
                        <span>Merged cells</span>
                        <span class="sh-muted">PLO/CLO matrices and the OBTL plan</span>
                    </div>
                    <div class="sh-status-row">
                        <span>Nested tables</span>
                        <span class="sh-muted">Vision, mission and college goals block</span>
                    </div>
                    <div class="sh-status-row">
                        <span>Images and logos</span>
                        <span class="sh-muted">Imported as inline data</span>
                    </div>
                    <div class="sh-status-row">
                        <span>Page size</span>
                        <span class="sh-muted">13 × 8.5 in landscape</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
