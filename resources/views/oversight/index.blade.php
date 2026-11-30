@extends('layouts.app')

@section('title', 'Academic oversight')

@section('content')
    <section class="sh-card">
        <h1>Academic oversight</h1>
        <p class="sh-muted">
            Aggregate, read-only reporting. Syllabus body content is never read or returned here. Official
            institutional approval, rejection and finalisation remain FRRS responsibilities.
        </p>
        @if ($ownOnly)
            <div class="sh-alert sh-alert--warn">Showing your own progress only.</div>
        @else
            <div class="sh-alert sh-alert--info">Authorised oversight scope for the {{ $profile }} profile.</div>
        @endif
        @if ($canExport)
            <p><a class="sh-btn sh-btn--ghost" href="/oversight/export">Export this summary (CSV)</a></p>
        @endif
    </section>

    @php($groups = collect($metrics)->groupBy('group'))
    @foreach ($groups as $group => $rows)
        <section class="sh-card">
            <h2>{{ $group }}</h2>
            <table class="sh-table">
                <tbody>
                @foreach ($rows as $row)
                    <tr><th style="width:320px">{{ $row['label'] }}</th><td>{{ $row['value'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @endforeach
@endsection
