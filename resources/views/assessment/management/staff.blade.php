@extends('layouts.app')

@section('content')
@php
    $selectedSchools = old('school_ids', $staff->schools?->pluck('id')->map(fn($id) => (string) $id)->all() ?? []);
    $selectedClasses = old('class_ids', $staff->classes?->pluck('id')->map(fn($id) => (string) $id)->all() ?? []);
    $isTeacherSection = $section === 'teachers';
    $showClassAssignment = $principalMode && $isTeacherSection;
    $entityLabel = $isTeacherSection ? 'Teacher' : 'Principal / Operator';
@endphp
<section class="page-header">
    <div>
        <p class="eyebrow">{{ $roleLabel }} Workspace</p>
        <h1>{{ $heading }}</h1>
        <p class="header-copy"> </p>
    </div>
</section>
@include('assessment.management._nav')

@if(session('success')) <div class="alert success">{{ session('success') }}</div> @endif
@if($errors->any())
    <div class="alert error">{{ $errors->first() }}</div>
@endif

<section class="panel">
    <details class="create-toggle" @if($mode === 'edit' || !($hideCreateFormByDefault ?? false)) open @endif>
        <summary class="btn primary">{{ $mode === 'edit' ? 'Edit '.$entityLabel : 'Add '.$heading }}</summary>
        <div class="panel-header"><div><h2>{{ $mode === 'edit' ? 'Edit '.$entityLabel : 'Create '.$entityLabel }}</h2><p> </p></div></div>
        <form method="POST" action="{{ $mode === 'edit' ? route($baseRoute.'.staff.update', $staff) : route($baseRoute.'.staff.store') }}" class="management-form">
            @csrf
            @if($mode === 'edit') @method('PUT') @endif
            <div class="form-grid management-form-grid">
                <label><span>Name</span><input type="text" name="name" value="{{ old('name', $staff->name) }}" required></label>
                <label><span>Email</span><input type="email" name="email" value="{{ old('email', $staff->email) }}" required></label>
                <label><span>Phone</span><input type="text" name="phone" value="{{ old('phone', $staff->phone) }}"></label>
                <label><span>Status</span>
                    <select name="status" required>
                        <option value="active" @selected(old('status', $staff->status ?: 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $staff->status) === 'inactive')>Inactive</option>
                    </select>
                </label>
            </div>

            <label><span>Role</span>
                <select name="role" required>
                    @foreach($roles as $role)
                        <option value="{{ $role }}" @selected(old('role', $staff->role) === $role)>{{ ucwords(str_replace('_', ' / ', $role)) }}</option>
                    @endforeach
                </select>
            </label>

            <div>
                <span class="field-title">Assigned School</span>
                <input type="search" class="checkbox-list-search" data-filter-target="school-checkbox-list" placeholder="Search school name..." autocomplete="off">
                <div id="school-checkbox-list" class="checkbox-grid school-checkbox-grid">
                    @foreach($schools as $school)
                        <label class="check-card" data-filter-label="{{ strtolower($school->name) }}">
                            <input type="checkbox" name="school_ids[]" value="{{ $school->id }}" @checked(in_array((string) $school->id, $selectedSchools, true))>
                            <span>{{ $school->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            @if($showClassAssignment)
                <div>
                    <span class="field-title">Assigned Class</span>
                    <p class="muted small-note"> </p>
                    <input type="search" class="checkbox-list-search" data-filter-target="class-checkbox-list" placeholder="Search class or school name..." autocomplete="off">
                    <div id="class-checkbox-list" class="checkbox-grid class-checkbox-grid">
                        @foreach($classes as $class)
                            @php
                                $classSearchLabel = strtolower(($class->school?->name ?? '').' '.$class->name);
                            @endphp
                            <label class="check-card" data-filter-label="{{ $classSearchLabel }}">
                                <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(in_array((string) $class->id, $selectedClasses, true))>
                                <span>{{ $class->school?->name }} — {{ $class->name }} <em>({{ $class->students_count ?? 0 }} students)</em></span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="form-actions"><button class="btn primary" type="submit">{{ $mode === 'edit' ? 'Update '.$entityLabel : 'Save '.$entityLabel }}</button></div>
        </form>
    </details>
</section>

<section class="panel">
    <div class="panel-header"><div><h2>{{ $heading }}</h2><p> </p></div></div>
    <div class="table-wrap">
        <table class="dashboard-table compact-table">
            <thead>
                <tr>
                    <th>Name</th><th>Email</th><th>Role</th><th>School</th>
                    @if($isTeacherSection)<th>Class</th><th>Total Student</th>@endif
                    <th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($staffList as $item)
                    @php
                        $teacherRows = collect();
                        if ($isTeacherSection) {
                            foreach ($item->schools as $school) {
                                $schoolClasses = $item->classes->where('assessment_school_id', $school->id)->values();
                                if ($schoolClasses->isEmpty()) {
                                    $teacherRows->push(['school' => $school->name, 'class' => '-', 'students' => 0]);
                                } else {
                                    foreach ($schoolClasses as $class) {
                                        $teacherRows->push(['school' => $school->name, 'class' => $class->name, 'students' => $class->students->count()]);
                                    }
                                }
                            }
                            if ($teacherRows->isEmpty()) {
                                $teacherRows->push(['school' => '-', 'class' => '-', 'students' => 0]);
                            }
                        }
                    @endphp
                    <tr>
                        <td><strong>{{ $item->name }}</strong><span class="muted block">{{ $item->phone ?: '-' }}</span></td>
                        <td>{{ $item->email }}</td>
                        <td>{{ ucwords(str_replace('_', ' / ', $item->role)) }}</td>
                        <td>
                            @if($isTeacherSection)
                                <div class="stacked-lines">@foreach($teacherRows as $row)<span>{{ $row['school'] }}</span>@endforeach</div>
                            @else
                                <div class="stacked-lines">@forelse($item->schools as $school)<span>{{ $school->name }}</span>@empty<span>-</span>@endforelse</div>
                            @endif
                        </td>
                        @if($isTeacherSection)
                            <td><div class="stacked-lines">@foreach($teacherRows as $row)<span>{{ $row['class'] }}</span>@endforeach</div></td>
                            <td><div class="stacked-lines">@foreach($teacherRows as $row)<span>{{ $row['students'] }}</span>@endforeach</div></td>
                        @endif
                        <td><span class="score-pill">{{ ucfirst($item->status) }}</span></td>
                        <td class="action-cell">
                            <a class="btn small ghost" href="{{ route($baseRoute.'.staff.edit', $item) }}">Edit</a>
                            <form method="POST" action="{{ route($baseRoute.'.staff.destroy', $item) }}" onsubmit="return confirm('Delete this record?')">
                                @csrf @method('DELETE')
                                <button class="btn small danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $isTeacherSection ? 8 : 6 }}" class="empty-state">No {{ strtolower($entityLabel) }} found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<script>
document.querySelectorAll('.checkbox-list-search').forEach(function(input) {
    input.addEventListener('input', function() {
        var target = document.getElementById(input.dataset.filterTarget);
        if (!target) return;
        var keyword = input.value.trim().toLowerCase();
        target.querySelectorAll('[data-filter-label]').forEach(function(item) {
            item.style.display = item.dataset.filterLabel.includes(keyword) ? '' : 'none';
        });
    });
});
</script>
@endsection
