@extends('layouts.app')

@section('title', $package->title)

@section('content')
    <section class="sh-card">
        <p class="sh-note"><a href="/templates">&larr; Template readiness</a></p>
        <h1>{{ $package->title }}</h1>
        <p>
            <span class="sh-badge {{ $package->status === 'ready' ? 'sh-badge--ok' : ($package->status === 'retired' ? 'sh-badge--deny' : 'sh-badge--warn') }}">
                {{ $package->statusLabel() }}
            </span>
            <span class="sh-badge">Source {{ $package->source_version ?: 'n/a' }}</span>
            <span class="sh-badge">Mapping {{ $package->mapping_version ?: 'n/a' }}</span>
        </p>
        <table class="sh-table">
            <tbody>
            <tr><th style="width:220px">FRRS source reference</th><td><span class="sh-code">{{ $package->source_reference }}</span></td></tr>
            <tr><th>Retrieved</th><td>{{ $package->retrieved_at }}</td></tr>
            <tr><th>Prepared</th><td>{{ $package->prepared_at ?? '—' }}</td></tr>
            <tr><th>Validated</th><td>{{ $package->validated_at ?? '—' }}</td></tr>
            <tr><th>Ready</th><td>{{ $package->ready_at ?? '—' }}</td></tr>
            <tr><th>Retired</th><td>{{ $package->retired_at ?? '—' }}</td></tr>
            <tr><th>Notes</th><td>{{ $package->notes ?: '—' }}</td></tr>
            </tbody>
        </table>
        @if ($package->validation_findings)
            <h2>Validation findings</h2>
            <pre class="sh-preview">{{ json_encode($package->validation_findings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        @endif
    </section>

    <section class="sh-card">
        <h2>Lifecycle actions</h2>
        @php($actions = [
            'prepare' => ['label' => 'Mark Under Preparation', 'allowed' => $can['prepare'], 'from' => 'retrieved'],
            'validate' => ['label' => 'Start / record validation', 'allowed' => $can['validate'], 'from' => 'under_preparation'],
            'ready' => ['label' => 'Mark Ready for Faculty Use', 'allowed' => $can['ready'], 'from' => 'under_validation'],
            'retire' => ['label' => 'Retire package', 'allowed' => $can['retire'], 'from' => null],
        ])
        @foreach ($actions as $action => $meta)
            @if ($meta['allowed'] && $package->status !== 'retired' && ($meta['from'] === null || $package->status === $meta['from']))
                <form method="POST" action="/templates/{{ $package->id }}/transition" style="margin-bottom:10px"
                      onsubmit="return confirm('Apply this lifecycle transition?');">
                    @csrf
                    <input type="hidden" name="action" value="{{ $action }}">
                    @if ($action === 'validate')
                        <div class="sh-form-row">
                            <label for="findings">Validation findings (optional)</label>
                            <input id="findings" name="findings" maxlength="4000">
                        </div>
                    @endif
                    <button class="sh-btn {{ $action === 'retire' ? 'sh-btn--danger' : '' }}" type="submit">{{ $meta['label'] }}</button>
                </form>
            @endif
        @endforeach
        <p class="sh-note">Only a Ready package can be assigned to a faculty workspace. Retiring preserves the package and its workspace history.</p>
    </section>

    <section class="sh-card">
        <h2>Workspaces using this package</h2>
        @if ($workspaces->isEmpty())
            <p class="sh-note">No workspace uses this package yet.</p>
        @else
            <table class="sh-table">
                <thead><tr><th>Course</th><th>Term</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($workspaces as $workspace)
                    <tr>
                        <td>{{ $workspace->course_code }} — {{ $workspace->course_title }}</td>
                        <td>{{ $workspace->academic_term }}</td>
                        <td>{{ $workspace->status }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
