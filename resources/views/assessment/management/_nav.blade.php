@php($baseRoute = $baseRoute ?? 'system-admin.assessment.management')
@php($isSystemAdminManagement = str_starts_with($baseRoute, 'system-admin.') || str_starts_with($baseRoute, 'super-admin.'))
<div class="management-tabs">
    <a class="btn ghost" href="{{ route($baseRoute.'.overview') }}">Overview</a>
    @if ($isSystemAdminManagement)
        <a class="btn ghost" href="{{ route($baseRoute.'.schools') }}">List of Playschool</a>
        <a class="btn ghost" href="{{ route($baseRoute.'.principal-operators.index') }}">Admin / Operator</a>
    @endif
    <a class="btn ghost" href="{{ route($baseRoute.'.teachers.index') }}">Teacher</a>
</div>
