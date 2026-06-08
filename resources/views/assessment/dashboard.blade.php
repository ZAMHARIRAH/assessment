@extends('layouts.app')

@section('content')
    @php
        $role = $role ?? 'teacher';
        $roleLabel = $roleLabel ?? 'Teacher';
        $isSuperAdmin = $isSuperAdmin ?? false;
        $isPrincipal = $isPrincipal ?? false;
        $isAdmin = $isAdmin ?? false;
        $isTeacher = $isTeacher ?? !($isSuperAdmin || $isPrincipal);
        $canCreateStudent = $canCreateStudent ?? $isTeacher;
        $canEditScores = $canEditScores ?? $isTeacher;
        $dashboardRoute = $dashboardRoute ?? route('assessment.dashboard');
        $resetRoute = $resetRoute ?? $dashboardRoute;
        $editRouteName = $editRouteName ?? 'assessment.edit';
        $roleDashboardUrl = $roleDashboardUrl ?? route('assessment.dashboard');
        $selectedSchool = $selectedSchool ?? null;
        $teacherClass = $teacherClass ?? null;
        $teacherSchool = $teacherSchool ?? null;
        $teacherAssignedSchools = collect($teacherAssignedSchools ?? []);
        $teacherAssignedClasses = collect($teacherAssignedClasses ?? []);
        $availableTeachers = collect($availableTeachers ?? []);

        $pageTitle = match (true) {
            $isSuperAdmin && $selectedSchool => $selectedSchool.' Student List',
            $isSuperAdmin => 'System Admin Playschool Student List',
            $isPrincipal && $selectedSchool => $selectedSchool.' Student List',
            $isPrincipal => 'Admin / Operator Student Assessment List',
            default => 'Student Assessment Dashboard',
        };

        $headerCopy = match (true) {
            $isSuperAdmin && $selectedSchool => ' ',
            $isSuperAdmin => ' ',
            $isPrincipal => ' ',
            default => ' ',
        };
    @endphp

    <section class="page-header">
        <div>
            <p class="eyebrow">{{ $roleLabel }} Workspace</p>
            <h1>{{ $pageTitle }}</h1>
            <p class="header-copy">{{ $headerCopy }}</p>
        </div>
        <div class="header-actions">
            <a class="btn back-dashboard-btn" href="{{ ($isSuperAdmin || ($isAdmin ?? false) || $isPrincipal) ? $roleDashboardUrl : 'javascript:history.back()' }}">Back</a>

            @if ($canCreateStudent)
                <a class="btn primary" href="{{ route('assessment.create') }}">+ Add Student</a>
            @endif
        </div>
    </section>

    
    <section class="panel dashboard-filter-panel">
        <div class="panel-header">
            <div>
                <h2>Filter Students</h2>
                <p> </p>
            </div>
        </div>

        <form method="GET" action="{{ $dashboardRoute }}" class="dashboard-filter-form">
            <label>
                <span>Student Name</span>
                <input type="text" name="student_name" value="{{ $filters['student_name'] ?? '' }}" placeholder="Search student name">
            </label>

            @if ($isTeacher)
                <label>
                    <span>Assigned Playschool</span>
                    @if ($teacherAssignedSchools->count() > 1)
                        <select name="location" onchange="this.form.submit()">
                            <option value="">All assigned playschools</option>
                            @foreach ($teacherAssignedSchools as $schoolName)
                                <option value="{{ $schoolName }}" @selected(($filters['location'] ?? '') === $schoolName)>{{ $schoolName }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" value="{{ $teacherAssignedSchools->first() ?: '-' }}" readonly>
                        <input type="hidden" name="location" value="{{ $teacherAssignedSchools->first() }}">
                    @endif
                </label>
            @elseif ($selectedSchool)
                <label>
                    <span>Playschool</span>
                    <input type="text" value="{{ $selectedSchool }}" readonly>
                </label>
            @else
                <label>
                    <span>Playschool</span>
                    <select name="location">
                        <option value="">All allowed playschools</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location }}" @selected(($filters['location'] ?? '') === $location)>{{ $location }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            @if ($isTeacher)
                <label>
                    <span>Class</span>
                    @if ($classes->count() > 1)
                        <select name="class_name">
                            <option value="">All assigned classes</option>
                            @foreach ($classes as $className)
                                <option value="{{ $className }}" @selected(($filters['class_name'] ?? '') === $className)>{{ $className }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" value="{{ $classes->first() ?: 'No class assigned yet' }}" readonly>
                        <input type="hidden" name="class_name" value="{{ $classes->first() }}">
                    @endif
                </label>
            @else
                <label>
                    <span>Class</span>
                    <select name="class_name">
                        <option value="">All classes</option>
                        @foreach ($classes as $className)
                            <option value="{{ $className }}" @selected(($filters['class_name'] ?? '') === $className)>{{ $className }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            @if (! $isTeacher)
                <label class="teacher-filter-field">
                    <span>Teacher</span>
                    <select name="teacher_id">
                        <option value="">All teachers</option>
                        @foreach ($availableTeachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected(($filters['teacher_id'] ?? '') === (string) $teacher->id)>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @endif

            <div class="filter-actions">
                <button type="submit" class="btn primary">Filter</button>
                <a href="{{ $resetRoute }}" class="btn ghost">Reset</a>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Student List</h2>
                <p> </p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Playschool</th>
                        <th>Class</th>
                        <th>Assessment Result</th>
                        <th>Sem 1</th>
                        <th>Sem 2</th>
                        <th>Total Score</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        @php
                            $rows = [
                                [
                                    'label' => '2 Years',
                                    'sem_1' => $student->summary[1]['overall_percentage'] ?? 0,
                                    'sem_2' => $student->summary[2]['overall_percentage'] ?? 0,
                                ],
                                [
                                    'label' => '3 Years',
                                    'sem_1' => $student->summary[3]['overall_percentage'] ?? 0,
                                    'sem_2' => $student->summary[4]['overall_percentage'] ?? 0,
                                ],
                            ];
                        @endphp

                        @foreach ($rows as $index => $row)
                            @php
                                $totalScore = collect([$row['sem_1'], $row['sem_2']])->avg();
                            @endphp
                            <tr>
                                @if ($index === 0)
                                    <td rowspan="2">
                                        <strong>{{ $student->student_name }}</strong>
                                        <span class="muted block">Created {{ $student->date_create_student?->format('d M Y') ?? $student->created_at?->format('d M Y') }}</span>
                                    </td>
                                    <td rowspan="2">{{ $student->location ?: '-' }}</td>
                                    <td rowspan="2">{{ $student->class_name ?: '-' }}</td>
                                @endif

                                <td><strong>{{ $row['label'] }}</strong></td>
                                <td><span class="score-pill">{{ number_format($row['sem_1'], 1) }}%</span></td>
                                <td><span class="score-pill">{{ number_format($row['sem_2'], 1) }}%</span></td>
                                <td><strong>{{ number_format($totalScore, 1) }}%</strong></td>

                                @if ($index === 0)
                                    <td rowspan="2"><a href="{{ route($editRouteName, $student) }}" class="btn small ghost">{{ $canEditScores ? 'View / Edit Score' : 'View / Print Report' }}</a></td>
                                @endif
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state">No student found for this role access.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
