@extends('layouts.app')

@section('content')
    @php
        $role = $role ?? 'system-admin';
        $roleLabel = $roleLabel ?? 'System Admin';
        $heading = $heading ?? 'Playschool Assessment Overview';
        $copy = $copy ?? 'Click a playschool card to view students and edit scores.';
        $showAllStudentsCard = false;
    @endphp

    <section class="page-header">
        <div>
            <p class="eyebrow">{{ $roleLabel }} Workspace</p>
            <h1>{{ $heading }}</h1>
            <p class="header-copy">{{ $copy }}</p>
        </div>
        <div class="header-actions">
            <a class="btn back-dashboard-btn" href="javascript:history.back()">Back</a>
        </div>
    </section>


    @php
        $managementRoute = match ($role) {
            'principal' => route('principal.assessment.management.overview'),
            'admin' => route('admin.assessment.management.overview'),
            default => route('system-admin.assessment.management.overview'),
        };
    @endphp

    <section class="management-shortcut panel">
        <div>
            <h2>Setup Data</h2>
            <p class="header-copy"> </p>
        </div>
        <a class="btn primary" href="{{ $managementRoute }}">Open Setup Data</a>
    </section>

    @if(in_array($role, ['system-admin', 'super-admin'], true))
        <section class="panel playschool-search-panel">
            <label class="playschool-search-label" for="playschool-card-search">Search Playschool</label>
            <input
                type="search"
                id="playschool-card-search"
                class="playschool-card-search"
                placeholder="Search playschool name..."
                autocomplete="off"
            >
        </section>
    @endif

    <section class="school-card-grid" id="playschool-card-grid">
        @forelse ($schoolCards as $school)
            @php
                $schoolRoute = match ($role) {
                    'principal' => route('principal.assessment.school', $school['key']),
                    'admin' => route('admin.assessment.school', $school['key']),
                    default => route('system-admin.assessment.school', $school['key']),
                };
            @endphp
            <a class="school-card" href="{{ $schoolRoute }}" data-playschool-card data-playschool-name="{{ strtolower($school['name']) }}">
                <div class="school-card-top">
                    <span class="school-badge">Playschool</span>
                    <span class="muted">View students</span>
                </div>
                <h2>{{ $school['name'] }}</h2>
                <div class="school-card-metrics">
                    <div>
                        <span>Total Teachers</span>
                        <strong>{{ $school['teacher_count'] }}</strong>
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
            <div class="panel empty-state">No playschool data found yet.</div>
        @endforelse
    </section>

    @if(in_array($role, ['system-admin', 'super-admin'], true))
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            var searchInput = document.getElementById('playschool-card-search');
            var cards = document.querySelectorAll('[data-playschool-card]');

            if (!searchInput) return;

            searchInput.addEventListener('input', function () {
                var keyword = searchInput.value.trim().toLowerCase();

                cards.forEach(function (card) {
                    var name = card.dataset.playschoolName || '';
                    card.style.display = name.includes(keyword) ? '' : 'none';
                });
            });
        });
        </script>
    @endif

@endsection
