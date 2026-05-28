@php($baseRoute = $baseRoute ?? 'system-admin.assessment.management')
<div class="management-tabs">
    <a class="btn ghost" href="{{ route($baseRoute.'.overview') }}">Overview</a>
    @if (!str_starts_with($baseRoute, 'principal.'))
        <a class="btn ghost" href="{{ route($baseRoute.'.schools') }}">List of School</a>
        <a class="btn ghost" href="{{ route($baseRoute.'.principal-operators.index') }}">Principal / Operator</a>
    @endif
    <a class="btn ghost" href="{{ route($baseRoute.'.teachers.index') }}">Teacher</a>
    @if (str_starts_with($baseRoute, 'principal.'))
        <a class="btn ghost" href="{{ route($baseRoute.'.classes.index') }}">Class</a>
    @endif
</div>
