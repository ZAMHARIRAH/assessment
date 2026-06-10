<?php

namespace App\Http\Controllers;

use App\Models\AssessmentClass;
use App\Models\AssessmentSchool;
use App\Models\AssessmentStaff;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class AssessmentManagementController extends Controller
{
    public function overview(): View
    {
        return view('assessment.management.overview', [
            'schools' => $this->visibleSchools()->load([
                'staff' => fn ($q) => $q->with(['classes.school', 'classes.students'])->orderBy('name'),
                'classes' => fn ($q) => $q->with(['teachers', 'students'])->withCount('students')->orderBy('name'),
            ]),
            'adminOperators' => AssessmentStaff::superAdmin()->with('schools')->orderBy('name')->get(),
            'teachers' => AssessmentStaff::assessmentAdmin()->with(['schools', 'classes.school'])->orderBy('name')->get(),
            'classes' => AssessmentClass::with(['school', 'teachers'])->withCount('students')->orderBy('name')->get(),
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
            'showPrincipalColumn' => $this->isSystemAdminManagement(),
        ]);
    }

    public function schools(): View
    {
        abort_unless($this->isSystemAdminManagement(), 403);
        $this->ensurePresetClassesForSchools(AssessmentSchool::orderBy('name')->get());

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
        abort_unless($this->isSystemAdminManagement(), 403);

        $school = AssessmentSchool::create($request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:assessment_schools,name'],
            'address' => ['nullable', 'string'],
        ]));
        $school->ensureDefaultClasses();

        return back()->with('success', 'Playschool saved with preset classes.');
    }

    public function editSchool(AssessmentSchool $school): View
    {
        abort_unless($this->isSystemAdminManagement(), 403);
        $school->ensureDefaultClasses();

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
        abort_unless($this->isSystemAdminManagement(), 403);

        $school->update($request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:assessment_schools,name,'.$school->id],
            'address' => ['nullable', 'string'],
        ]));

        return redirect()->route($this->baseRoute().'.schools')->with('success', 'Playschool updated.');
    }

    public function destroySchool(AssessmentSchool $school): RedirectResponse
    {
        abort_unless($this->isSystemAdminManagement(), 403);

        $school->delete();
        return back()->with('success', 'Playschool deleted.');
    }

    public function downloadPlayschoolTemplate()
    {
        abort_unless($this->isSystemAdminManagement(), 403);

        return $this->csvTemplate('playschool_import_template.csv', [
            ['name', 'address'],
            ['Playschool Taman Contoh', 'No 1, Jalan Contoh'],
        ]);
    }

    public function downloadAdminOperatorTemplate()
    {
        abort_unless($this->isSystemAdminManagement(), 403);

        return $this->csvTemplate('super_admin_import_template.csv', [
            ['name', 'email', 'phone', 'role', 'assigned playschool'],
            ['Super Admin Contoh', 'superadmin.contoh@example.com', '0111111111', 'super_admin', 'Playschool Taman Contoh'],
        ]);
    }

    public function downloadTeacherTemplate()
    {
        abort_unless($this->isSystemAdminManagement(), 403);

        return $this->csvTemplate('admin_import_template.csv', [
            ['name', 'email', 'phone', 'assigned playschool', 'assigned class'],
            ['Admin Contoh', 'admin.contoh@example.com', '0113333333', 'Playschool Taman Contoh', 'Class 2 Year Old; Class 3 Year Old'],
        ]);
    }

    public function importPlayschools(Request $request): RedirectResponse
    {
        abort_unless($this->isSystemAdminManagement(), 403);

        $rows = $this->csvRows($request, ['name', 'address']);
        $summary = ['title' => 'Playschool Import Result', 'success' => 0, 'failed' => 0, 'errors' => []];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $name = trim((string) ($row['name'] ?? ''));
            $address = trim((string) ($row['address'] ?? ''));

            if ($name === '') {
                $summary['failed']++;
                $summary['errors'][] = "Row {$line}: name is required.";
                continue;
            }

            try {
                $school = AssessmentSchool::updateOrCreate(
                    ['name' => $name],
                    ['address' => $address ?: null]
                );
                $school->ensureDefaultClasses();
                $summary['success']++;
            } catch (\Throwable $e) {
                $summary['failed']++;
                $summary['errors'][] = "Row {$line}: ".$e->getMessage();
            }
        }

        return back()->with('success', 'Bulk import completed.')->with('importSummary', $summary);
    }

    public function importAdminOperators(Request $request): RedirectResponse
    {
        abort_unless($this->isSystemAdminManagement(), 403);

        return $this->importStaffCsv($request, ['super_admin'], 'Super Admin Import Result');
    }

    public function importTeachers(Request $request): RedirectResponse
    {
        abort_unless($this->isSystemAdminManagement(), 403);

        return $this->importStaffCsv($request, ['admin'], 'Admin Import Result');
    }

    public function principalOperators(): View
    {
        abort_unless($this->isSystemAdminManagement(), 403);

        return $this->staffIndex(['super_admin'], 'Super Admin List');
    }

    public function teachers(): View
    {
        return $this->staffIndex(['admin'], 'Admin List');
    }

    private function staffIndex(array $roles, string $heading): View
    {
        $adminOperatorMode = ! $this->isSystemAdminManagement();
        $teacherSection = $roles === ['admin'];
        $schools = $adminOperatorMode ? $this->principalSchools() : AssessmentSchool::orderBy('name')->get();
        $this->ensurePresetClassesForSchools($schools);
        $schoolIds = $schools->pluck('id');

        return view('assessment.management.staff', [
            'heading' => $heading,
            'staffList' => AssessmentStaff::whereIn('role', $roles)
                ->with(['schools', 'classes.school', 'classes.students'])
                ->when($adminOperatorMode, fn ($q) => $q->whereHas('schools', fn ($s) => $s->whereIn('assessment_schools.id', $schoolIds)))
                ->orderBy('name')
                ->get(),
            'staff' => new AssessmentStaff(['role' => $roles[0], 'status' => 'active']),
            'mode' => 'create',
            'roles' => $adminOperatorMode ? ['admin'] : $roles,
            'schools' => $schools,
            'classes' => AssessmentClass::with('school')
                ->withCount('students')
                ->whereIn('name', AssessmentSchool::presetClassNames())
                ->whereIn('assessment_school_id', $schoolIds)
                ->orderBy('assessment_school_id')
                ->orderBy('name')
                ->get(),
            'classOptions' => AssessmentSchool::presetClassNames(),
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
            'section' => $teacherSection ? 'teachers' : 'principal-operators',
            'adminOperatorMode' => $adminOperatorMode,
            'hideCreateFormByDefault' => false,
        ]);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $validated = $this->staffRules($request);
        $staffData = collect($validated)->except(['school_ids', 'class_ids', 'class_names'])->all();
        $staffData['password'] = $this->defaultStaffPasswordHash();

        $staff = AssessmentStaff::create($staffData);
        $this->syncStaffRelations($staff, $validated);

        return back()->with('success', ($staff->role === 'admin' ? 'Admin saved.' : 'Super Admin saved.').' Credential saved in staff table.');
    }

    public function editStaff(AssessmentStaff $staff): View
    {
        $section = $staff->role === 'admin' ? 'teachers' : 'principal-operators';
        $adminOperatorMode = ! $this->isSystemAdminManagement();
        $schools = $adminOperatorMode ? $this->principalSchools() : AssessmentSchool::orderBy('name')->get();
        $this->ensurePresetClassesForSchools($schools);
        $schoolIds = $schools->pluck('id');

        abort_if($adminOperatorMode && ! $staff->schools()->whereIn('assessment_schools.id', $schoolIds)->exists(), 403);
        abort_if($adminOperatorMode && $staff->role !== 'admin', 403);

        return view('assessment.management.staff', [
            'heading' => $staff->role === 'admin' ? 'Admin List' : 'Super Admin List',
            'staffList' => AssessmentStaff::whereIn('role', $staff->role === 'admin' ? ['admin'] : ['super_admin'])
                ->with(['schools', 'classes.school', 'classes.students'])
                ->when($adminOperatorMode, fn ($q) => $q->whereHas('schools', fn ($s) => $s->whereIn('assessment_schools.id', $schoolIds)))
                ->orderBy('name')
                ->get(),
            'staff' => $staff->load(['schools', 'classes.school']),
            'mode' => 'edit',
            'roles' => $adminOperatorMode ? ['admin'] : ($staff->role === 'admin' ? ['admin'] : ['super_admin']),
            'schools' => $schools,
            'classes' => AssessmentClass::with('school')
                ->withCount('students')
                ->whereIn('name', AssessmentSchool::presetClassNames())
                ->whereIn('assessment_school_id', $schoolIds)
                ->orderBy('name')
                ->get(),
            'classOptions' => AssessmentSchool::presetClassNames(),
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
            'section' => $section,
            'adminOperatorMode' => $adminOperatorMode,
            'hideCreateFormByDefault' => false,
        ]);
    }

    public function updateStaff(Request $request, AssessmentStaff $staff): RedirectResponse
    {
        $validated = $this->staffRules($request, $staff);
        $staffData = collect($validated)->except(['school_ids', 'class_ids', 'class_names'])->all();
        if (blank($staff->password)) {
            $staffData['password'] = $this->defaultStaffPasswordHash();
        }

        $staff->update($staffData);
        $this->syncStaffRelations($staff, $validated);

        return redirect()->route($this->baseRoute().'.'.$this->staffSection($staff).'.index')->with('success', ($staff->role === 'admin' ? 'Admin updated.' : 'Super Admin updated.').' Credential saved in staff table.');
    }

    public function destroyStaff(AssessmentStaff $staff): RedirectResponse
    {
        $section = $this->staffSection($staff);
        $staff->delete();
        return redirect()->route($this->baseRoute().'.'.$section.'.index')->with('success', 'Record deleted.');
    }

    public function classes(): View
    {
        abort(403, 'Class creation is preset. Use Admin list to assign classes.');

        $schools = $this->principalSchools();
        $schoolIds = $schools->pluck('id');

        return view('assessment.management.classes', [
            'classes' => AssessmentClass::with(['school', 'teachers'])->withCount('students')->whereIn('assessment_school_id', $schoolIds)->orderBy('name')->get(),
            'classItem' => new AssessmentClass(),
            'schools' => $schools,
            'mode' => 'create',
            'roleLabel' => $this->roleLabel(),
            'baseRoute' => $this->baseRoute(),
            'adminOperatorMode' => $adminOperatorMode,
        ]);
    }

    public function storeClass(Request $request): RedirectResponse
    {
        abort(403, 'Class creation is preset. Use Admin list to assign classes.');
        $allowed = $this->principalSchools()->pluck('id')->all();

        $validated = $request->validate([
            'assessment_school_id' => ['required', 'exists:assessment_schools,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        abort_unless(in_array((int) $validated['assessment_school_id'], $allowed, true), 403);

        AssessmentClass::create($validated);

        return back()->with('success', 'Class saved. Now assign the class from Admin list.');
    }

    public function editClass(AssessmentClass $classItem): View
    {
        abort(403, 'Class creation is preset. Use Admin list to assign classes.');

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
        abort(403, 'Class creation is preset. Use Admin list to assign classes.');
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
        abort(403, 'Class creation is preset. Use Admin list to assign classes.');
        $allowed = $this->principalSchools()->pluck('id')->all();
        abort_unless(in_array((int) $classItem->assessment_school_id, $allowed, true), 403);

        $classItem->delete();
        return back()->with('success', 'Class deleted.');
    }

    private function staffRules(Request $request, ?AssessmentStaff $staff = null): array
    {
        $adminOperatorMode = ! $this->isSystemAdminManagement();
        $allowedRoles = $adminOperatorMode ? ['admin'] : ['super_admin', 'admin'];
        $role = (string) $request->input('role');
        $isTeacher = $role === 'admin';

        $classRules = $isTeacher ? ['nullable', 'array'] : ['prohibited'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:assessment_staff,email'.($staff ? ','.$staff->id : '')],
            'role' => ['required', Rule::in($allowedRoles)],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive'],
            'school_ids' => ['required', 'array', 'min:1'],
            'school_ids.*' => ['exists:assessment_schools,id'],
            'class_names' => $classRules,
            'class_names.*' => ['string', Rule::in(AssessmentSchool::presetClassNames())],
        ]);

        $allowedSchoolIds = ($adminOperatorMode ? $this->principalSchools() : AssessmentSchool::orderBy('name')->get())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();

        $requestedSchoolIds = collect($validated['school_ids'] ?? [])->map(fn ($id) => (int) $id);
        abort_unless($requestedSchoolIds->diff($allowedSchoolIds)->isEmpty(), 403);

        if ($isTeacher) {
            $requestedClassNames = collect($validated['class_names'] ?? [])->map(fn ($name) => (string) $name)->unique()->values();
            abort_unless($requestedClassNames->diff(AssessmentSchool::presetClassNames())->isEmpty(), 403);
        }

        return $validated;
    }


    private function importStaffCsv(Request $request, array $allowedRoles, string $title): RedirectResponse
    {
        $requiredHeaders = in_array('admin', $allowedRoles, true) && count($allowedRoles) === 1
            ? ['name', 'email', 'phone', 'assigned playschool', 'assigned class']
            : ['name', 'email', 'phone', 'role', 'assigned playschool'];

        $rows = $this->csvRows($request, $requiredHeaders);
        $summary = ['title' => $title, 'success' => 0, 'failed' => 0, 'errors' => []];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $name = trim((string) ($row['name'] ?? ''));
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $phone = trim((string) ($row['phone'] ?? ''));
            $role = in_array('admin', $allowedRoles, true) && count($allowedRoles) === 1
                ? 'admin'
                : strtolower(trim((string) ($row['role'] ?? '')));
            $playschoolInput = trim((string) ($row['assigned playschool'] ?? ''));
            $classInput = trim((string) ($row['assigned class'] ?? ''));

            if ($name === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $summary['failed']++;
                $summary['errors'][] = "Row {$line}: valid name and email are required.";
                continue;
            }

            if (! in_array($role, $allowedRoles, true)) {
                $summary['failed']++;
                $summary['errors'][] = "Row {$line}: role must be ".implode(' or ', $allowedRoles).'.';
                continue;
            }

            $schoolMatch = $this->matchPlayschools($playschoolInput);
            if (! $schoolMatch['ok']) {
                $summary['failed']++;
                $summary['errors'][] = "Row {$line}: ".$schoolMatch['error'];
                continue;
            }

            $schools = $schoolMatch['schools'];
            $schoolIds = $schools->pluck('id')->map(fn ($id) => (int) $id)->values();
            $this->ensurePresetClassesForSchools($schools);

            try {
                $staff = AssessmentStaff::firstOrNew(['email' => $email]);
                $staff->fill([
                    'name' => $name,
                    'phone' => $phone ?: null,
                    'role' => $role,
                    'status' => 'active',
                ]);
                if (blank($staff->password)) {
                    $staff->password = $this->defaultStaffPasswordHash();
                }
                $staff->save();
                $staff->schools()->sync($schoolIds->all());

                if ($role === 'admin') {
                    $classNames = $this->matchClassNames($classInput);
                    $classIds = AssessmentClass::whereIn('assessment_school_id', $schoolIds->all())
                        ->whereIn('name', $classNames->all())
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->values();
                    $staff->classes()->sync($classIds->all());
                } else {
                    $staff->classes()->sync([]);
                }

                $summary['success']++;
            } catch (\Throwable $e) {
                $summary['failed']++;
                $summary['errors'][] = "Row {$line}: ".$e->getMessage();
            }
        }

        return back()->with('success', 'Bulk import completed.')->with('importSummary', $summary);
    }


    private function matchClassNames(string $input)
    {
        $parts = collect(preg_split('/[;|,]+/', $input) ?: [])
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->values();

        if ($parts->isEmpty()) {
            return collect();
        }

        return $parts
            ->map(fn ($name) => AssessmentSchool::normalizePresetClassName($name))
            ->filter()
            ->unique()
            ->values();
    }

    private function csvRows(Request $request, array $requiredHeaders): array
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');
        abort_if($handle === false, 422, 'Cannot read CSV file.');

        $header = fgetcsv($handle);
        abort_if($header === false, 422, 'CSV header is missing.');

        $header = array_map(fn ($value) => $this->normalizeHeader((string) $value), $header);
        foreach ($requiredHeaders as $requiredHeader) {
            abort_unless(in_array($requiredHeader, $header, true), 422, 'Missing CSV header: '.$requiredHeader);
        }

        $rows = [];
        while (($data = fgetcsv($handle)) !== false) {
            if (count(array_filter($data, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($header as $key => $field) {
                $row[$field] = $data[$key] ?? null;
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    private function normalizeHeader(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', strtolower($value)) ?? '');
    }

    private function matchPlayschools(string $input): array
    {
        if (trim($input) === '') {
            return ['ok' => false, 'error' => 'assigned playschool is required.', 'schools' => collect()];
        }

        $parts = collect(preg_split('/[;|]+/', $input) ?: [])
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values();

        if ($parts->isEmpty()) {
            $parts = collect([$input]);
        }

        $allSchools = AssessmentSchool::orderBy('name')->get();
        $matched = collect();

        foreach ($parts as $part) {
            $needle = $this->normalizeMatchText($part);
            $matches = $allSchools->filter(function (AssessmentSchool $school) use ($needle) {
                $schoolName = $this->normalizeMatchText($school->name);
                return $schoolName === $needle || str_contains($schoolName, $needle) || str_contains($needle, $schoolName);
            })->values();

            if ($matches->count() === 0) {
                return ['ok' => false, 'error' => "playschool not found for '{$part}'.", 'schools' => collect()];
            }

            if ($matches->count() > 1) {
                return ['ok' => false, 'error' => "playschool match is ambiguous for '{$part}'. Use the exact playschool name.", 'schools' => collect()];
            }

            $matched->push($matches->first());
        }

        return ['ok' => true, 'error' => null, 'schools' => $matched->unique('id')->values()];
    }

    private function normalizeMatchText(string $value): string
    {
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/i', ' ', $value) ?? '';
        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    private function csvTemplate(string $filename, array $rows)
    {
        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function defaultStaffPasswordHash(): string
    {
        return Hash::make((string) env('ASSESSMENT_DEFAULT_STAFF_PASSWORD', env('ASSESSMENT_DEFAULT_USER_PASSWORD', 'Password123!')));
    }


    private function syncStaffRelations(AssessmentStaff $staff, array $validated): void
    {
        $adminOperatorMode = ! $this->isSystemAdminManagement();
        $allowedSchoolIds = ($adminOperatorMode ? $this->principalSchools() : AssessmentSchool::orderBy('name')->get())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();

        $schoolIds = collect($validated['school_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->intersect($allowedSchoolIds)
            ->values();

        if ($staff->role !== 'admin') {
            $staff->schools()->sync($schoolIds->all());
            $staff->classes()->sync([]);
            return;
        }

        $classNames = collect($validated['class_names'] ?? [])
            ->map(fn ($name) => (string) $name)
            ->intersect(AssessmentSchool::presetClassNames())
            ->unique()
            ->values();

        $classIds = AssessmentClass::whereIn('assessment_school_id', $schoolIds->all())
            ->whereIn('name', $classNames->all())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();

        $staff->schools()->sync($schoolIds->all());
        $staff->classes()->sync($classIds->all());
    }

    private function visibleSchools()
    {
        return $this->isSystemAdminManagement()
            ? AssessmentSchool::orderBy('name')->get()
            : $this->principalSchools();
    }

    private function principalSchools()
    {
        $email = $this->currentEmail();
        if ($email) {
            $staff = AssessmentStaff::where('email', $email)->superAdmin()->with('schools')->first();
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

        return request('admin_email') ?: request('operator_email') ?: request('principal_email') ?: request('email') ?: env('ASSESSMENT_DUMMY_PRINCIPAL_EMAIL');
    }

    private function currentSection(): string
    {
        return $this->isSystemAdminManagement() ? 'system-admin' : 'admin-operator';
    }

    private function isSystemAdminManagement(): bool
    {
        return request()->routeIs('system-admin.assessment.management.*') || request()->routeIs('super-admin.assessment.management.*');
    }

    private function baseRoute(): string
    {
        if (request()->routeIs('system-admin.assessment.management.*')) {
            return 'system-admin.assessment.management';
        }

        if (request()->routeIs('admin.assessment.management.*')) {
            return 'admin.assessment.management';
        }

        return 'principal.assessment.management';
    }

    private function roleLabel(): string
    {
        return $this->isSystemAdminManagement() ? 'Master Admin' : 'Super Admin';
    }

    private function ensurePresetClassesForSchools($schools): void
    {
        foreach ($schools as $school) {
            if ($school instanceof AssessmentSchool) {
                $school->ensureDefaultClasses();
            }
        }
    }

    private function staffSection(AssessmentStaff $staff): string
    {
        return $staff->role === 'admin' ? 'teachers' : 'principal-operators';
    }
}
