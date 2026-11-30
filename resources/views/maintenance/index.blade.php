@extends('layouts.app')

@section('title', 'Maintenance')

@section('content')
    <section class="sh-card">
        <h1>SyllabiHub maintenance</h1>
        <p class="sh-muted">
            SyllabiHub-owned notices and read-only mode only. FRRS maintenance, institutional accounts and
            official templates are never changed here.
        </p>
        <p>
            <span class="sh-badge {{ $readOnly ? 'sh-badge--deny' : 'sh-badge--ok' }}">
                {{ $readOnly ? 'Read-only mode is ON' : 'Writes are enabled' }}
            </span>
            @if ($canBypass)<span class="sh-badge sh-badge--warn">Bypass permitted</span>@endif
        </p>
        @if ($readOnly && $message !== '')
            <div class="sh-alert sh-alert--warn">{{ $message }}</div>
        @endif
    </section>

    @if ($canManage)
        <section class="sh-card">
            <h2>Read-only mode</h2>
            <form method="POST" action="/maintenance/mode">
                @csrf
                <label class="sh-check">
                    <input type="checkbox" name="read_only" value="1" @checked($readOnly)>
                    Block SyllabiHub writes (reads and the public catalogue stay available)
                </label>
                <div class="sh-form-row" style="margin-top:10px">
                    <label for="message">User-facing message</label>
                    <input id="message" name="message" value="{{ $message }}" maxlength="500">
                </div>
                <button class="sh-btn" type="submit">Save maintenance state</button>
            </form>
        </section>

        <section class="sh-card">
            <h2>Publish a notice</h2>
            <form method="POST" action="/maintenance/notices">
                @csrf
                <div class="sh-form-row">
                    <label for="title">Title</label>
                    <input id="title" name="title" required maxlength="255">
                </div>
                <div class="sh-form-row">
                    <label for="body">Body</label>
                    <input id="body" name="body" required maxlength="4000">
                </div>
                <div class="sh-form-row">
                    <label for="severity">Severity</label>
                    <select id="severity" name="severity">
                        <option value="info">Info</option>
                        <option value="warning">Warning</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="sh-form-row">
                    <label for="starts_at">Starts at (optional)</label>
                    <input id="starts_at" type="datetime-local" name="starts_at">
                </div>
                <div class="sh-form-row">
                    <label for="ends_at">Ends at (optional)</label>
                    <input id="ends_at" type="datetime-local" name="ends_at">
                </div>
                <button class="sh-btn" type="submit">Publish notice</button>
            </form>
        </section>
    @endif

    <section class="sh-card">
        <h2>Notices</h2>
        @if ($notices->isEmpty())
            <p class="sh-note">No notice exists.</p>
        @else
            <table class="sh-table">
                <thead><tr><th>Title</th><th>Severity</th><th>Window</th><th>Active</th><th></th></tr></thead>
                <tbody>
                @foreach ($notices as $notice)
                    <tr>
                        <td>{{ $notice->title }}<div class="sh-note">{{ $notice->body }}</div></td>
                        <td>{{ $notice->severity }}</td>
                        <td class="sh-note">{{ $notice->starts_at ?? 'now' }} → {{ $notice->ends_at ?? 'open' }}</td>
                        <td>
                            <span class="sh-badge {{ $notice->is_active ? 'sh-badge--ok' : 'sh-badge--deny' }}">
                                {{ $notice->is_active ? 'active' : 'retired' }}
                            </span>
                        </td>
                        <td>
                            @if ($canManage)
                                <form method="POST" action="/maintenance/notices/{{ $notice->id }}/toggle">
                                    @csrf
                                    <button class="sh-btn sh-btn--ghost" type="submit">{{ $notice->is_active ? 'Retire' : 'Reactivate' }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
