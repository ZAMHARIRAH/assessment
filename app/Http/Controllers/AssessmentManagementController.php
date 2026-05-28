<?php

namespace App\Http\Controllers;

use App\Models\AssessmentClass;
use App\Models\AssessmentSchool;
use App\Models\AssessmentStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssessmentManagementController extends Controller
{
    public function overview(): View
    {
        return view('assessment.management.overview', [
            'schools' => $this->visibleSchools()->load([
                'staff' => fn ($q) => $q->with(['classes.school', 'classes.students'])->orderBy('name'),
                'classes' => fn ($q) => $q->with(['teachers', 'students'])->withCount('students')->orderBy('name'),
            ]),
            'principals' => AssessmentStaff::principalOperator()->with('schools')->orderBy('name')->get(),
            'teachers' => AssessmentStaff::teacher()->with(['schools', 'classes.school'])->orderBy('name')->get(),
            'classes' => AssessmentClass::with(['school', 'teachers'])->withCount('students')->orderBy('name')->get(),
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
            'showPrincipalColumn' => $this->currentSection() !== 'principal',
        ]);
    }

    public function schools(): View
    {
        return view('assessment.management.schools', [
            'schools' => AssessmentSchool::orderBy('name')->get(),
            'school' => new AssessmentSchool(),
            'mode' => 'create',
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
        ]);
    }

    public function storeSchool(Request $request): RedirectResponse
    {
        AssessmentSchool::create($request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:assessment_schools,name'],
            'address' => ['nullable', 'string'],
        ]));

        return back()->with('success', 'School saved.');
    }

    public function editSchool(AssessmentSchool $school): View
    {
        return view('assessment.management.schools', [
            'schools' => AssessmentSchool::orderBy('name')->get(),
            'school' => $school,
            'mode' => 'edit',
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
        ]);
    }

    public function updateSchool(Request $request, AssessmentSchool $school): RedirectResponse
    {
        $school->update($request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:assessment_schools,name,'.$school->id],
            'address' => ['nullable', 'string'],
        ]));

        return redirect()->route($this->baseRoute().'.schools')->with('success', 'School updated.');
    }

    public function destroySchool(AssessmentSchool $school): RedirectResponse
    {
        $school->delete();
        return back()->with('success', 'School deleted.');
    }

    public function principalOperators(): View
    {
        return $this->staffIndex(['principal', 'operator'], 'Principal / Operator List');
    }

    public function teachers(): View
    {
        return $this->staffIndex(['teacher'], 'Teacher List');
    }

    private function staffIndex(array $roles, string $heading): View
    {
        $principalMode = $this->currentSection() === 'principal';
        $teacherSection = $roles === ['teacher'];
        $schools = $principalMode ? $this->principalSchools() : AssessmentSchool::orderBy('name')->get();
        $schoolIds = $schools->pluck('id');

        return view('assessment.management.staff', [
            'heading' => $heading,
            'staffList' => AssessmentStaff::whereIn('role', $roles)
                ->with(['schools', 'classes.school', 'classes.students'])
                ->when($principalMode, fn ($q) => $q->whereHas('schools', fn ($s) => $s->whereIn('assessment_schools.id', $schoolIds)))
                ->orderBy('name')
                ->get(),
            'staff' => new AssessmentStaff(['role' => $roles[0], 'status' => 'active']),
            'mode' => 'create',
            'roles' => $roles,
            'schools' => $schools,
            'classes' => AssessmentClass::with('school')
                ->withCount('students')
                ->when($principalMode, fn ($q) => $q->whereIn('assessment_school_id', $schoolIds))
                ->orderBy('name')
                ->get(),
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
            'section' => $teacherSection ? 'teachers' : 'principal-operators',
            'principalMode' => $principalMode,
            'hideCreateFormByDefault' => ! $principalMode,
        ]);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $validated = $this->staffRules($request);
        $staff = AssessmentStaff::create(collect($validated)->except(['school_ids', 'class_ids'])->all());
        $this->syncStaffRelations($staff, $validated);

        return back()->with('success', $staff->role === 'teacher' ? 'Teacher saved.' : 'Principal / Operator saved.');
    }

    public function editStaff(AssessmentStaff $staff): View
    {
        $section = $staff->role === 'teacher' ? 'teachers' : 'principal-operators';
        $principalMode = $this->currentSection() === 'principal';
        $schools = $principalMode ? $this->principalSchools() : AssessmentSchool::orderBy('name')->get();
        $schoolIds = $schools->pluck('id');

        abort_if($principalMode && ! $staff->schools()->whereIn('assessment_schools.id', $schoolIds)->exists(), 403);

        return view('assessment.management.staff', [
            'heading' => $staff->role === 'teacher' ? 'Teacher List' : 'Principal / Operator List',
            'staffList' => AssessmentStaff::whereIn('role', $staff->role === 'teacher' ? ['teacher'] : ['principal', 'operator'])
                ->with(['schools', 'classes.school', 'classes.students'])
                ->when($principalMode, fn ($q) => $q->whereHas('schools', fn ($s) => $s->whereIn('assessment_schools.id', $schoolIds)))
                ->orderBy('name')
                ->get(),
            'staff' => $staff->load(['schools', 'classes.school']),
            'mode' => 'edit',
            'roles' => $staff->role === 'teacher' ? ['teacher'] : ['principal', 'operator'],
            'schools' => $schools,
            'classes' => AssessmentClass::with('school')
                ->withCount('students')
                ->when($principalMode, fn ($q) => $q->whereIn('assessment_school_id', $schoolIds))
                ->orderBy('name')
                ->get(),
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
            'section' => $section,
            'principalMode' => $principalMode,
            'hideCreateFormByDefault' => false,
        ]);
    }

    public function updateStaff(Request $request, AssessmentStaff $staff): RedirectResponse
    {
        $validated = $this->staffRules($request, $staff);
        $staff->update(collect($validated)->except(['school_ids', 'class_ids'])->all());
        $this->syncStaffRelations($staff, $validated);

        return redirect()->route($this->baseRoute().'.'.$this->staffSection($staff).'.index')->with('success', $staff->role === 'teacher' ? 'Teacher updated.' : 'Principal / Operator updated.');
    }

    public function destroyStaff(AssessmentStaff $staff): RedirectResponse
    {
        $section = $this->staffSection($staff);
        $staff->delete();
        return redirect()->route($this->baseRoute().'.'.$section.'.index')->with('success', 'Record deleted.');
    }

    public function classes(): View
    {
        $principalMode = $this->currentSection() === 'principal';
        abort_unless($principalMode, 403);

        $schools = $this->principalSchools();
        $schoolIds = $schools->pluck('id');

        return view('assessment.management.classes', [
            'classes' => AssessmentClass::with(['school', 'teachers'])->withCount('students')->whereIn('assessment_school_id', $schoolIds)->orderBy('name')->get(),
            'classItem' => new AssessmentClass(),
            'schools' => $schools,
            'mode' => 'create',
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
            'principalMode' => $principalMode,
        ]);
    }

    public function storeClass(Request $request): RedirectResponse
    {
        abort_unless($this->currentSection() === 'principal', 403);
        $allowed = $this->principalSchools()->pluck('id')->all();

        $validated = $request->validate([
            'assessment_school_id' => ['required', 'exists:assessment_schools,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        abort_unless(in_array((int) $validated['assessment_school_id'], $allowed, true), 403);

        AssessmentClass::create($validated);

        return back()->with('success', 'Class saved. Now assign the class from Teacher list.');
    }

    public function editClass(AssessmentClass $classItem): View
    {
        abort_unless($this->currentSection() === 'principal', 403);

        $schools = $this->principalSchools();
        $schoolIds = $schools->pluck('id');
        abort_if(! $schoolIds->contains($classItem->assessment_school_id), 403);

        return view('assessment.management.classes', [
            'classes' => AssessmentClass::with(['school', 'teachers'])->withCount('students')->whereIn('assessment_school_id', $schoolIds)->orderBy('name')->get(),
            'classItem' => $classItem,
            'schools' => $schools,
            'mode' => 'edit',
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
            'principalMode' => true,
        ]);
    }

    public function updateClass(Request $request, AssessmentClass $classItem): RedirectResponse
    {
        abort_unless($this->currentSection() === 'principal', 403);
        $allowed = $this->principalSchools()->pluck('id')->all();

        $validated = $request->validate([
            'assessment_school_id' => ['required', 'exists:assessment_schools,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        abort_unless(in_array((int) $classItem->assessment_school_id, $allowed, true), 403);
        abort_unless(in_array((int) $validated['assessment_school_id'], $allowed, true), 403);

        $classItem->update($validated);

        return redirect()->route($this->baseRoute().'.classes.index')->with('success', 'Class updated.');
    }

    public function destroyClass(AssessmentClass $classItem): RedirectResponse
    {
        abort_unless($this->currentSection() === 'principal', 403);
        $allowed = $this->principalSchools()->pluck('id')->all();
        abort_unless(in_array((int) $classItem->assessment_school_id, $allowed, true), 403);

        $classItem->delete();
        return back()->with('success', 'Class deleted.');
    }

    private function staffRules(Request $request, ?AssessmentStaff $staff = null): array
    {
        $principalMode = $this->currentSection() === 'principal';

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:assessment_staff,email'.($staff ? ','.$staff->id : '')],
            'role' => ['required', 'in:system_admin,admin,principal,operator,teacher'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive'],
            'school_ids' => ['required', 'array', 'min:1'],
            'school_ids.*' => ['exists:assessment_schools,id'],
            'class_ids' => [$principalMode && $request->input('role') === 'teacher' ? 'nullable' : 'prohibited', 'array'],
            'class_ids.*' => ['exists:assessment_classes,id'],
        ]);
    }

    private function syncStaffRelations(AssessmentStaff $staff, array $validated): void
    {
        $schoolIds = collect($validated['school_ids'] ?? [])->map(fn ($id) => (int) $id)->values();

        if ($this->currentSection() === 'principal') {
            $allowedSchoolIds = $this->principalSchools()->pluck('id')->map(fn ($id) => (int) $id)->values();
            $existingOutsidePrincipalScope = $staff->schools()
                ->pluck('assessment_schools.id')
                ->map(fn ($id) => (int) $id)
                ->diff($allowedSchoolIds)
                ->values();

            $schoolIds = $schoolIds->intersect($allowedSchoolIds)->merge($existingOutsidePrincipalScope)->unique()->values();
        }

        $staff->schools()->sync($schoolIds->all());

        if ($staff->role !== 'teacher') {
            $staff->classes()->sync([]);
            return;
        }

        if ($this->currentSection() !== 'principal') {
            return;
        }

        $allowedSchoolIds = $this->principalSchools()->pluck('id')->map(fn ($id) => (int) $id)->values();
        $allowedClassIds = AssessmentClass::whereIn('assessment_school_id', $allowedSchoolIds->all())->pluck('id')->map(fn ($id) => (int) $id)->values();
        $requestedClassIds = collect($validated['class_ids'] ?? [])->map(fn ($id) => (int) $id)->intersect($allowedClassIds);
        $existingOutsidePrincipalScope = $staff->classes()
            ->pluck('assessment_classes.id')
            ->map(fn ($id) => (int) $id)
            ->diff($allowedClassIds);

        $classIds = $requestedClassIds->merge($existingOutsidePrincipalScope)->unique()->values();
        $staff->classes()->sync($classIds->all());

        foreach ($staff->fresh('classes')->classes as $class) {
            $staff->schools()->syncWithoutDetaching([$class->assessment_school_id]);
        }
    }

    private function visibleSchools()
    {
        return $this->currentSection() === 'principal'
            ? $this->principalSchools()
            : AssessmentSchool::orderBy('name')->get();
    }

    private function principalSchools()
    {
        $email = $this->currentEmail();
        if ($email) {
            $staff = AssessmentStaff::where('email', $email)->principalOperator()->with('schools')->first();
            if ($staff && $staff->schools->isNotEmpty()) {
                return $staff->schools->sortBy('name')->values();
            }
        }

        return AssessmentSchool::orderBy('name')->get();
    }

    private function currentEmail(): ?string
    {
        try {
            if (auth()->check()) {
                return auth()->user()->email ?? null;
            }
        } catch (\Throwable $e) {
        }

        return request('principal_email') ?: request('email') ?: env('ASSESSMENT_DUMMY_PRINCIPAL_EMAIL');
    }

    private function currentSection(): string
    {
        return request()->routeIs('principal.assessment.management.*') ? 'principal' : 'admin';
    }

    private function baseRoute(): string
    {
        if (request()->routeIs('principal.assessment.management.*')) {
            return 'principal.assessment.management';
        }

        if (request()->routeIs('admin.assessment.management.*')) {
            return 'admin.assessment.management';
        }

        return 'system-admin.assessment.management';
    }

    private function roleLabel(): string
    {
        if (request()->routeIs('principal.assessment.management.*')) {
            return 'Principal / Operator';
        }

        if (request()->routeIs('admin.assessment.management.*')) {
            return 'Admin';
        }

        return 'System Admin';
    }

    private function staffSection(AssessmentStaff $staff): string
    {
        return $staff->role === 'teacher' ? 'teachers' : 'principal-operators';
    }
}
