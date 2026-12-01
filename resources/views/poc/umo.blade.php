@extends('layouts.fullscreen')

@section('title', 'Syllabus workspace · Umo proof of concept')

@section('content')
    <iframe
        src="{{ asset('poc/umo-app/index.html') }}#csrf={{ urlencode($csrfToken) }}"
        title="Umo editor proof of concept"
        style="width: 100%; height: 100vh; border: 0; display: block;"
    ></iframe>
@endsection
