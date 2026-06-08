@extends('layouts.app')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">{{ $roleLabel }} Workspace</p>
        <h1>List of Playschool</h1>
    </div>
</section>
@include('assessment.management._nav')

@if(session('success')) <div class="alert success">{{ session('success') }}</div> @endif
@if(session('importSummary'))
    @php($summary = session('importSummary'))
    <div class="alert success import-result">
        <strong>{{ $summary['title'] ?? 'Import Result' }}</strong><br>
        Success: {{ $summary['success'] ?? 0 }} | Failed: {{ $summary['failed'] ?? 0 }}
        @if(!empty($summary['errors']))
            <ul>
                @foreach($summary['errors'] as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
@if($errors->any()) <div class="alert error">{{ $errors->first() }}</div> @endif

<section class="panel">
    <div class="panel-header"><div><h2>Bulk Import Playschool</h2></div></div>
    <form method="POST" action="{{ route($baseRoute.'.playschools.import') }}" enctype="multipart/form-data" class="management-form import-form">
        @csrf
        <label><span>CSV File</span><input type="file" name="csv_file" accept=".csv,text/csv" required></label>
        <div class="form-actions import-actions">
            <a class="btn ghost" href="{{ route($baseRoute.'.playschools.template') }}">Download CSV Template</a>
            <button class="btn primary" type="submit">Import Playschool</button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-header"><div><h2>{{ $mode === 'edit' ? 'Edit Playschool' : 'Create Playschool' }}</h2></div></div>
    <form method="POST" action="{{ $mode === 'edit' ? route($baseRoute.'.schools.update', $school) : route($baseRoute.'.schools.store') }}" class="management-form">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <label><span>Name of Playschool</span><input type="text" name="name" value="{{ old('name', $school->name) }}" required></label>
        <label><span>Address</span><textarea name="address" rows="3">{{ old('address', $school->address) }}</textarea></label>
        <div class="form-actions"><button class="btn primary" type="submit">{{ $mode === 'edit' ? 'Update Playschool' : 'Save Playschool' }}</button></div>
    </form>
</section>

<section class="panel">
    <div class="panel-header"><div><h2>Playschool List</h2></div></div>
    <div class="table-wrap">
        <table class="dashboard-table compact-table">
            <thead><tr><th>Name</th><th>Address</th><th>Action</th></tr></thead>
            <tbody>
                @forelse($schools as $item)
                    <tr>
                        <td><strong>{{ $item->name }}</strong></td>
                        <td>{{ $item->address ?: '-' }}</td>
                        <td class="action-cell action-cell-nowrap">
                            <a class="btn small ghost" href="{{ route($baseRoute.'.schools.edit', $item) }}">Edit</a>
                            <form method="POST" action="{{ route($baseRoute.'.schools.destroy', $item) }}" onsubmit="return confirm('Delete this playschool?')">
                                @csrf @method('DELETE')
                                <button class="btn small danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-state">No playschool found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
