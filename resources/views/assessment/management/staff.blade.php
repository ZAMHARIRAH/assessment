@extends('layouts.app')

@section('content')
@php
    $selectedSchools = old('school_ids', $staff->schools ? $staff->schools->pluck('id')->map(function($id) { return (string) $id; })->all() : []);
    $selectedClassNames = old('class_names', $staff->classes ? $staff->classes->pluck('name')->unique()->values()->all() : []);
    $isTeacherSection = $section === 'teachers';
    $showClassAssignment = $isTeacherSection;
    $entityLabel = $isTeacherSection ? 'Admin' : 'Super Admin';
@endphp
<section class="page-header">
    <div>
        <p class="eyebrow">{{ $roleLabel }} Workspace</p>
        <h1>{{ $heading }}</h1>
        <p class="header-copy"> </p>
    </div>
</section>
@include('assessment.management._nav')

<?php if (session('success')): ?>
    <div class="alert success">{{ session('success') }}</div>
<?php endif; ?>

<?php if (session('importSummary')): ?>
    <?php $summary = session('importSummary'); ?>
    <div class="alert success import-result">
        <strong>{{ $summary['title'] ?? 'Import Result' }}</strong><br>
        Success: {{ $summary['success'] ?? 0 }} | Failed: {{ $summary['failed'] ?? 0 }}
        <?php if (!empty($summary['errors'])): ?>
            <ul>
                <?php foreach ($summary['errors'] as $error): ?>
                    <li>{{ $error }}</li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($errors->any()): ?>
    <div class="alert error">{{ $errors->first() }}</div>
<?php endif; ?>

<?php if (str_starts_with($baseRoute, 'system-admin.') && $isTeacherSection): ?>
<section class="panel">
    <div class="panel-header"><div><h2>Bulk Import {{ $entityLabel }}</h2></div></div>
    <form method="POST" action="{{ $isTeacherSection ? route($baseRoute.'.teachers.import') : route($baseRoute.'.admin-operators.import') }}" enctype="multipart/form-data" class="management-form import-form">
        {!! csrf_field() !!}
        <label><span>CSV File</span><input type="file" name="csv_file" accept=".csv,text/csv" required></label>
        <div class="form-actions import-actions">
            <a class="btn ghost" href="{{ $isTeacherSection ? route($baseRoute.'.teachers.template') : route($baseRoute.'.admin-operators.template') }}">Download CSV Template</a>
            <button class="btn primary" type="submit">Import {{ $entityLabel }}</button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <details class="create-toggle" <?php if ($mode === 'edit' || !($hideCreateFormByDefault ?? false)): ?>open<?php endif; ?>>
        <summary class="btn primary">{{ $mode === 'edit' ? 'Edit '.$entityLabel : 'Add '.$heading }}</summary>
        <div class="panel-header"><div><h2>{{ $mode === 'edit' ? 'Edit '.$entityLabel : 'Create '.$entityLabel }}</h2><p> </p></div></div>
        <form method="POST" action="{{ $mode === 'edit' ? route($baseRoute.'.staff.update', $staff) : route($baseRoute.'.staff.store') }}" class="management-form">
            {!! csrf_field() !!}
            <?php if ($mode === 'edit'): ?>
                {!! method_field('PUT') !!}
            <?php endif; ?>
            <div class="form-grid management-form-grid">
                <label><span>Name</span><input type="text" name="name" value="{{ old('name', $staff->name) }}" required></label>
                <label><span>Email</span><input type="email" name="email" value="{{ old('email', $staff->email) }}" required></label>
                <label><span>Phone</span><input type="text" name="phone" value="{{ old('phone', $staff->phone) }}"></label>
                <label><span>Status</span>
                    <select name="status" required>
                        <?php $selectedStatus = old('status', $staff->status ?: 'active'); ?>
                        <option value="active" <?php if ($selectedStatus === 'active'): ?>selected<?php endif; ?>>Active</option>
                        <option value="inactive" <?php if ($selectedStatus === 'inactive'): ?>selected<?php endif; ?>>Inactive</option>
                    </select>
                </label>
            </div>

            <label><span>Role</span>
                <select name="role" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="{{ $role }}" <?php if (old('role', $staff->role) === $role): ?>selected<?php endif; ?>>{{ $role === 'super_admin' ? 'Super Admin' : ($role === 'admin' ? 'Admin' : ucwords(str_replace('_', ' ', $role))) }}</option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div>
                <span class="field-title">Assigned Playschool</span>
                <input type="search" class="checkbox-list-search" data-filter-target="school-checkbox-list" placeholder="Search playschool name..." autocomplete="off">
                <div id="school-checkbox-list" class="checkbox-grid school-checkbox-grid">
                    <?php foreach ($schools as $school): ?>
                        <label class="check-card" data-filter-label="{{ strtolower($school->name) }}">
                            <input type="checkbox" name="school_ids[]" value="{{ $school->id }}" <?php if (in_array((string) $school->id, $selectedSchools, true)): ?>checked<?php endif; ?>>
                            <span>{{ $school->name }}</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($showClassAssignment): ?>
                <div>
                    <span class="field-title">Assigned Class</span>
                    <div class="checkbox-grid class-checkbox-grid compact-checkbox-grid">
                        <?php foreach ($classOptions as $className): ?>
                            <label class="check-card compact-check-card">
                                <input type="checkbox" name="class_names[]" value="{{ $className }}" <?php if (in_array($className, $selectedClassNames, true)): ?>checked<?php endif; ?>>
                                <span>{{ $className }}</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-note">Tick one or more classes. Leave empty if class will be assigned later.</p>
                </div>
            <?php endif; ?>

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
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Playschool</th>
                    <?php if ($isTeacherSection): ?>
                        <th>Class</th>
                        <th>Total Student</th>
                    <?php endif; ?>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($staffList->isEmpty()): ?>
                    <tr>
                        <td colspan="{{ $isTeacherSection ? 8 : 6 }}" class="empty-state">No {{ strtolower($entityLabel) }} found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($staffList as $item): ?>
                        <?php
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
                        ?>
                        <tr>
                            <td><strong>{{ $item->name }}</strong><span class="muted block">{{ $item->phone ?: '-' }}</span></td>
                            <td>{{ $item->email }}</td>
                            <td>{{ $item->role === 'super_admin' ? 'Super Admin' : ($item->role === 'admin' ? 'Admin' : ucwords(str_replace('_', ' ', $item->role))) }}</td>
                            <td>
                                <?php if ($isTeacherSection): ?>
                                    <div class="stacked-lines">
                                        <?php foreach ($teacherRows as $row): ?>
                                            <span>{{ $row['school'] }}</span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="stacked-lines">
                                        <?php if ($item->schools->isNotEmpty()): ?>
                                            <?php foreach ($item->schools as $school): ?>
                                                <span>{{ $school->name }}</span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span>-</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <?php if ($isTeacherSection): ?>
                                <td>
                                    <div class="stacked-lines">
                                        <?php foreach ($teacherRows as $row): ?>
                                            <span>{{ $row['class'] }}</span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="stacked-lines">
                                        <?php foreach ($teacherRows as $row): ?>
                                            <span>{{ $row['students'] }}</span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                            <td><span class="score-pill">{{ ucfirst($item->status) }}</span></td>
                            <td class="action-cell action-cell-nowrap">
                                <a class="btn small ghost" href="{{ route($baseRoute.'.staff.edit', $item) }}">Edit</a>
                                <form method="POST" action="{{ route($baseRoute.'.staff.destroy', $item) }}" onsubmit="return confirm('Delete this record?')">
                                    {!! csrf_field() !!}
                                    {!! method_field('DELETE') !!}
                                    <button class="btn small danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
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
