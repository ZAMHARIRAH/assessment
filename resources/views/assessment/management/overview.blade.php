@extends('layouts.app')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">{{ $roleLabel }} Workspace</p>
        <h1>Assessment Data Management</h1>
        <p class="header-copy"> </p>
    </div>
    <div class="header-actions">
        <a class="btn back-dashboard-btn" href="{{ str_starts_with($baseRoute, 'principal.') ? route('principal.assessment.dashboard') : (str_starts_with($baseRoute, 'admin.') ? route('admin.assessment.dashboard') : route('system-admin.assessment.dashboard')) }}">Back Dashboard</a>
    </div>
</section>
@include('assessment.management._nav')

@if($showPrincipalColumn)
<section class="stats-grid management-stats">
    <div class="stat-card"><span>Total Playschools</span><strong>{{ $schools->count() }}</strong></div>
    <div class="stat-card"><span>Super Admin</span><strong>{{ $adminOperators->count() }}</strong></div>
    <div class="stat-card"><span>Admins</span><strong>{{ $teachers->count() }}</strong></div>
    <div class="stat-card"><span>Classes</span><strong>{{ $classes->count() }}</strong></div>
</section>
@endif

<section class="panel">
    <div class="panel-header"><div><h2> </h2><p></p></div></div>
    <div class="table-wrap">
        <table class="dashboard-table compact-table merged-overview-table">
            <thead><tr><th>Playschool</th>@if($showPrincipalColumn)<th>Super Admin Assigned</th>@endif<th>Assigned Admin</th><th>Class</th><th>Total Student</th></tr></thead>
            <tbody>
                @forelse($schools as $school)
                    @php
                        $rows = collect();
                        $adminOperatorNames = $school->staff
                            ->whereIn('role', ['super_admin', 'operator', 'principal'])
                            ->sortBy('name')
                            ->map(fn ($principal) => $principal->name.' ('.str_replace('_', ' ', ucfirst($principal->role)).')')
                            ->values();
                        foreach ($school->staff->whereIn('role', ['admin', 'teacher'])->sortBy('name') as $teacher) {
                            $teacherClasses = $teacher->classes->where('assessment_school_id', $school->id)->values();
                            if ($teacherClasses->isEmpty()) {
                                $rows->push(['teacher' => $teacher->name, 'class' => '-', 'students' => 0]);
                            } else {
                                foreach ($teacherClasses as $class) {
                                    $rows->push(['teacher' => $teacher->name, 'class' => $class->name, 'students' => $class->students->count()]);
                                }
                            }
                        }
                        if ($rows->isEmpty()) {
                            $rows->push(['teacher' => '-', 'class' => '-', 'students' => 0]);
                        }
                    @endphp
                    @foreach($rows as $index => $row)
                        <tr>
                            @if($index === 0)
                                <td rowspan="{{ $rows->count() }}"><strong>{{ $school->name }}</strong><span class="muted block">{{ $school->address ?: '-' }}</span></td>
                                @if($showPrincipalColumn)
                                    <td rowspan="{{ $rows->count() }}">
                                        @forelse($adminOperatorNames as $adminOperatorName)
                                            <span class="block">{{ $adminOperatorName }}</span>
                                        @empty
                                            <span class="muted">-</span>
                                        @endforelse
                                    </td>
                                @endif
                            @endif
                            <td>{{ $row['teacher'] }}</td>
                            <td>{{ $row['class'] }}</td>
                            <td>{{ $row['students'] }}</td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="{{ $showPrincipalColumn ? 5 : 4 }}" class="empty-state">No playschool data yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
