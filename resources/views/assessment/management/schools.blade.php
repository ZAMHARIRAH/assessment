@extends('layouts.app')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">{{ $roleLabel }} Workspace</p>
        <h1>List of School</h1>
        <p class="header-copy"> </p>
    </div>
</section>
@include('assessment.management._nav')

@if(session('success')) <div class="alert success">{{ session('success') }}</div> @endif

<section class="panel">
    <div class="panel-header"><div><h2>{{ $mode === 'edit' ? 'Edit School' : 'Create School' }}</h2><p> </p></div></div>
    <form method="POST" action="{{ $mode === 'edit' ? route($baseRoute.'.schools.update', $school) : route($baseRoute.'.schools.store') }}" class="management-form">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <label><span>Name of School</span><input type="text" name="name" value="{{ old('name', $school->name) }}" required></label>
        <label><span>Address</span><textarea name="address" rows="3">{{ old('address', $school->address) }}</textarea></label>
        <div class="form-actions"><button class="btn primary" type="submit">{{ $mode === 'edit' ? 'Update School' : 'Save School' }}</button></div>
    </form>
</section>

<section class="panel">
    <div class="panel-header"><div><h2>School List</h2><p> </p></div></div>
    <div class="table-wrap">
        <table class="dashboard-table compact-table">
            <thead><tr><th>Name</th><th>Address</th><th>Action</th></tr></thead>
            <tbody>
                @forelse($schools as $item)
                    <tr>
                        <td><strong>{{ $item->name }}</strong></td>
                        <td>{{ $item->address ?: '-' }}</td>
                        <td class="action-cell">
                            <a class="btn small ghost" href="{{ route($baseRoute.'.schools.edit', $item) }}">Edit</a>
                            <form method="POST" action="{{ route($baseRoute.'.schools.destroy', $item) }}" onsubmit="return confirm('Delete this school?')">
                                @csrf @method('DELETE')
                                <button class="btn small danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-state">No school found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
