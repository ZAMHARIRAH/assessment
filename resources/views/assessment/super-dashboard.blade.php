@extends('layouts.app')

@section('content')
    @php
        $role = $role ?? 'super-admin';
        $roleLabel = $roleLabel ?? 'Super Admin';
        $heading = $heading ?? 'School Assessment Overview';
        $copy = $copy ?? 'Click a school card to view students and edit scores.';
        $showAllStudentsCard = false;
    @endphp

    <section class="page-header">
        <div>
            <p class="eyebrow">{{ $roleLabel }} Workspace</p>
            <h1>{{ $heading }}</h1>
            <p class="header-copy">{{ $copy }}</p>
        </div>
    </section>

    

    <section class="school-card-grid">
        @forelse ($schoolCards as $school)
            @php
                $schoolRoute = $role === 'principal'
                    ? route('principal.assessment.school', $school['key'])
                    : route('super-admin.assessment.school', $school['key']);
            @endphp
            <a class="school-card" href="{{ $schoolRoute }}">
                <div class="school-card-top">
                    <span class="school-badge">School</span>
                    <span class="muted">View students</span>
                </div>
                <h2>{{ $school['name'] }}</h2>
                <div class="school-card-metrics">
                    <div>
                        <span>Total Classes</span>
                        <strong>{{ $school['class_count'] }}</strong>
                    </div>
                    <div>
                        <span>Total Student</span>
                        <strong>{{ $school['student_count'] }}</strong>
                    </div>
                </div>
                <div class="school-card-footer">
                    <span>Latest update: {{ $school['latest_update'] ?: '-' }}</span>
                    <strong>View Students →</strong>
                </div>
            </a>
        @empty
            <div class="panel empty-state">No school data found yet.</div>
        @endforelse
    </section>
@endsection
