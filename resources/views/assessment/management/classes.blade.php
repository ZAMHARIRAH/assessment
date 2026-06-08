@extends('layouts.app')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">{{ $roleLabel }} Workspace</p>
        <h1>Class Management</h1>
        <p class="header-copy"> </p>
    </div>
</section>
@include('assessment.management._nav')

@if(session('success')) <div class="alert success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert error">{{ $errors->first() }}</div> @endif

<section class="panel">
    <div class="panel-header"><div><h2>{{ $mode === 'edit' ? 'Edit Class' : 'Create Class' }}</h2><p> </p></div></div>
    <form method="POST" action="{{ $mode === 'edit' ? route($baseRoute.'.classes.update', $classItem) : route($baseRoute.'.classes.store') }}" class="management-form">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <div class="form-grid management-form-grid three">
            <label><span>Playschool</span>
                <select name="assessment_school_id" required>
                    <option value="">Select playschool</option>
                    @foreach($schools as $school)
                        <option value="{{ $school->id }}" @selected((string) old('assessment_school_id', $classItem->assessment_school_id) === (string) $school->id)>{{ $school->name }}</option>
                    @endforeach
                </select>
            </label>
            <label><span>Class Name</span><input type="text" name="name" value="{{ old('name', $classItem->name) }}" required></label>
            <label><span>Description</span><input type="text" name="description" value="{{ old('description', $classItem->description) }}"></label>
        </div>
        <div class="form-actions"><button class="btn primary" type="submit">{{ $mode === 'edit' ? 'Update Class' : 'Save Class' }}</button></div>
    </form>
</section>

<section class="panel">
    <div class="panel-header"><div><h2>Class List</h2><p> </p></div></div>
    <div class="table-wrap">
        <table class="dashboard-table compact-table">
            <thead><tr><th>Playschool</th><th>Class</th><th>Description</th><th>Assigned Teacher</th><th>Total Student</th><th>Action</th></tr></thead>
            <tbody>
                @forelse($classes as $item)
                    <tr>
                        <td>{{ $item->school?->name ?: '-' }}</td>
                        <td><strong>{{ $item->name }}</strong></td>
                        <td>{{ $item->description ?: '-' }}</td>
                        <td><div class="stacked-lines">@forelse($item->teachers as $teacher)<span>{{ $teacher->name }}</span>@empty<span>-</span>@endforelse</div></td>
                        <td>{{ $item->students_count ?? 0 }}</td>
                        <td class="action-cell">
                            <a class="btn small ghost" href="{{ route($baseRoute.'.classes.edit', $item) }}">Edit</a>
                            <form method="POST" action="{{ route($baseRoute.'.classes.destroy', $item) }}" onsubmit="return confirm('Delete this class?')">
                                @csrf @method('DELETE')
                                <button class="btn small danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">No class found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
