@extends('layouts.app')

@section('content')
@php
    $id = Auth::user()->id;
    $profile = App\Models\User::find($id);
@endphp
    <section class="page-header">
        <div>
            <p class="eyebrow">Teacher Workspace</p>
            <h1>Student Assessment Dashboard</h1>
            <h2>Welcome back, {{ $profile->name }}</h2>
            <p class="header-copy"> </p>
        </div>
        <a class="btn primary" href="{{ route('assessment.create') }}">+ Add Student</a>
    </section>

    

    <section class="panel dashboard-filter-panel">
        <div class="panel-header">
            <div>
                <h2>Filter Students</h2>
                <p> </p>
            </div>
        </div>

        <form method="GET" action="{{ route('assessment.dashboard') }}" class="dashboard-filter-form">
            <label>
                <span>Student Name</span>
                <input type="text" name="student_name" value="{{ $filters['student_name'] ?? '' }}" placeholder="Search student name">
            </label>

            <label>
                <span>School</span>
                <select name="location">
                    <option value="">All schools</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location }}" @selected(($filters['location'] ?? '') === $location)>{{ $location }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                <span>Class</span>
                <select name="class_name">
                    <option value="">All classes</option>
                    @foreach ($classes as $className)
                        <option value="{{ $className }}" @selected(($filters['class_name'] ?? '') === $className)>{{ $className }}</option>
                    @endforeach
                </select>
            </label>

            <div class="filter-actions">
                <button type="submit" class="btn primary">Filter</button>
                <a href="{{ route('assessment.dashboard') }}" class="btn ghost">Reset</a>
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
                        <th>School</th>
                        <th>Class</th>
                        <th>Assessment Result</th>
                        <th>Sem 1</th>
                        <th>Sem 2</th>
                        <th>Total Score</th>
                        <th>Edit</th>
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
                                    <td rowspan="2"><a href="{{ route('assessment.edit', $student) }}" class="btn small ghost">Edit Score</a></td>
                                @endif
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state">No student assessment created yet. Click Add Student to start.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
