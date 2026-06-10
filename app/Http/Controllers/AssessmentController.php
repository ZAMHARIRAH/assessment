<?php

namespace App\Http\Controllers;

use App\Models\AssessmentClass;
use App\Models\AssessmentResponse;
use App\Models\AssessmentSchool;
use App\Models\AssessmentSemester;
use App\Models\AssessmentStaff;
use App\Models\AssessmentStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    private const DUMMY_TEACHER_CLASS = 'Admin Class';
    private const DUMMY_TEACHER_SCHOOL = 'Admin Assigned Playschool';

    public function dashboard(Request $request): View
    {
        return $this->renderStudentList($request, 'teacher');
    }

    public function principalDashboard(Request $request): View
    {
        $schoolCards = $this->buildSchoolCardsForSchools($this->principalAssignedSchools());

        return view('assessment.super-dashboard', [
            'role' => 'principal',
            'roleLabel' => 'Super Admin',
            'heading' => 'Super Admin School Overview',
            'copy' => ' ',
            'schoolCards' => $schoolCards,
            'totalStudents' => $schoolCards->sum('student_count'),
            'totalSchools' => $schoolCards->count(),
            'showAllStudentsCard' => false,
            'allStudentsRoute' => null,
        ]);
    }

    private function adminOperatorDashboard(Request $request): View
    {
        $schoolCards = $this->buildSchoolCardsForSchools($this->principalAssignedSchools());

        return view('assessment.super-dashboard', [
            'role' => 'principal',
            'roleLabel' => 'Super Admin',
            'heading' => 'Super Admin School Overview',
            'copy' => ' ',
            'schoolCards' => $schoolCards,
            'totalStudents' => $schoolCards->sum('student_count'),
            'totalSchools' => $schoolCards->count(),
            'showAllStudentsCard' => false,
            'allStudentsRoute' => null,
        ]);
    }

    public function principalSchool(Request $request, string $schoolKey): View
    {
        $schoolName = $this->schoolNameFromKey($schoolKey, 'principal');
        abort_if($schoolName === null, 404);

        return $this->renderStudentList($request, 'principal', $schoolName, $schoolKey);
    }

    public function systemAdminDashboard(Request $request): View
    {
        return $this->adminOverviewDashboard('system-admin', 'Master Admin');
    }

    public function systemAdminSchool(Request $request, string $schoolKey): View
    {
        $schoolName = $this->schoolNameFromKey($schoolKey, 'system-admin');
        abort_if($schoolName === null, 404);

        return $this->renderStudentList($request, 'system-admin', $schoolName, $schoolKey);
    }

    public function adminDashboard(Request $request): View
    {
        return $this->adminOperatorDashboard($request);
    }

    public function adminSchool(Request $request, string $schoolKey): View
    {
        $schoolName = $this->schoolNameFromKey($schoolKey, 'admin');
        abort_if($schoolName === null, 404);

        return $this->renderStudentList($request, 'admin', $schoolName, $schoolKey);
    }

    public function superAdminDashboard(Request $request): View
    {
        return $this->systemAdminDashboard($request);
    }

    public function superAdminSchool(Request $request, string $schoolKey): View
    {
        return $this->systemAdminSchool($request, $schoolKey);
    }

    private function adminOverviewDashboard(string $role, string $roleLabel): View
    {
        $schoolCards = $this->buildSchoolCardsForSchools(AssessmentSchool::orderBy('name')->pluck('name'));

        return view('assessment.super-dashboard', [
            'role' => $role,
            'roleLabel' => $roleLabel,
            'heading' => $roleLabel,
            'copy' => ' ',
            'schoolCards' => $schoolCards,
            'totalStudents' => $schoolCards->sum('student_count'),
            'totalSchools' => $schoolCards->count(),
            'showAllStudentsCard' => false,
            'allStudentsRoute' => null,
        ]);
    }

    private function renderStudentList(Request $request, string $role, ?string $selectedSchool = null, ?string $selectedSchoolKey = null): View
    {
        $isTeacher = $role === 'teacher';
        $isPrincipal = in_array($role, ['principal', 'admin'], true);
        $isSystemAdmin = in_array($role, ['system-admin', 'super-admin'], true);
        $isAdmin = $role === 'admin';
        $isSuperAdmin = $isSystemAdmin;
        $teacherAssignedSchools = $this->teacherAssignedSchools();
        $teacherAssignedClasses = $this->teacherAssignedClasses();
        $teacherClass = $this->teacherAssignedClass();
        $teacherSchool = $this->teacherAssignedSchool();

        $filters = [
            'student_name' => trim((string) $request->query('student_name', '')),
            'location' => $isTeacher
                ? trim((string) $request->query('location', $teacherAssignedSchools->count() === 1 ? $teacherAssignedSchools->first() : ''))
                : ($selectedSchool ?: trim((string) $request->query('location', ''))),
            'class_name' => $isTeacher
                ? trim((string) $request->query('class_name', $teacherAssignedClasses->count() === 1 ? $teacherAssignedClasses->first() : ''))
                : trim((string) $request->query('class_name', '')),
            'teacher_id' => $isTeacher ? '' : trim((string) $request->query('teacher_id', '')),
        ];

        if ($isTeacher && $filters['location'] !== '' && ! $teacherAssignedSchools->contains($filters['location'])) {
            $filters['location'] = $teacherAssignedSchools->count() === 1 ? $teacherAssignedSchools->first() : '';
        }

        if ($isTeacher && $filters['class_name'] !== '' && ! $teacherAssignedClasses->contains($filters['class_name'])) {
            $filters['class_name'] = $teacherAssignedClasses->count() === 1 ? $teacherAssignedClasses->first() : '';
        }

        $baseQuery = $this->studentsForRoleQuery($role);

        $locations = $isTeacher
            ? $teacherAssignedSchools
            : (clone $baseQuery)
                ->get()
                ->map(fn (AssessmentStudent $student) => $this->schoolLabel($student->location))
                ->merge($isPrincipal ? $this->principalAssignedSchools() : collect())
                ->unique()
                ->sort()
                ->values();

        $classes = $isTeacher
            ? $this->teacherAssignedClassesForSchool($filters['location'])
            : $this->availableClassesForStudentList($role, $selectedSchool, $filters['location']);

        $teacherFilterSchools = $isTeacher ? collect() : $this->teacherFilterSchools($role, $selectedSchool, $filters['location']);
        $availableTeachers = $isTeacher ? collect() : $this->teachersForSchools($teacherFilterSchools);

        if (! $isTeacher && $filters['teacher_id'] !== '' && ! $availableTeachers->pluck('id')->map(fn ($id) => (string) $id)->contains($filters['teacher_id'])) {
            $filters['teacher_id'] = '';
        }

        $studentsQuery = $this->studentsForRoleQuery($role)
            ->with(['responses', 'semesters'])
            ->when($filters['student_name'] !== '', fn ($query) => $query->where('student_name', 'like', '%'.$filters['student_name'].'%'));

        if ($selectedSchool !== null) {
            $studentsQuery = $this->applySchoolScope($studentsQuery, $selectedSchool);
        } elseif ($filters['location'] !== '') {
            $studentsQuery = $this->applySchoolScope($studentsQuery, $filters['location']);
        }

        $students = $studentsQuery
            ->when($filters['class_name'] !== '', function ($query) use ($filters) {
                $query->where(function ($classQuery) use ($filters) {
                    $classQuery->where('class_name', $filters['class_name']);

                    $classModel = AssessmentClass::where('name', $filters['class_name'])->first();
                    if ($classModel) {
                        $classQuery->orWhere('assessment_class_id', $classModel->id);
                    }
                });
            })
            ->when(! $isTeacher && $filters['teacher_id'] !== '' && $this->assessmentStudentHasColumn('teacher_id'), fn ($query) => $query->where('teacher_id', $filters['teacher_id']))
            ->latest()
            ->get()
            ->map(function (AssessmentStudent $student) {
                $student->summary = $this->calculateStudentSummary($student);
                return $student;
            });

        return view('assessment.dashboard', [
            'students' => $students,
            'filters' => $filters,
            'locations' => $locations,
            'classes' => $classes,
            'role' => $role,
            'roleLabel' => $isSystemAdmin ? 'Master Admin' : ($isAdmin || $isPrincipal ? 'Super Admin' : 'Admin'),
            'isSuperAdmin' => $isSystemAdmin,
            'isAdmin' => $isAdmin,
            'isPrincipal' => $isPrincipal,
            'isTeacher' => $isTeacher,
            'canCreateStudent' => $isTeacher,
            'canEditScores' => $this->roleCanModify($role),
            'selectedSchool' => $selectedSchool,
            'selectedSchoolKey' => $selectedSchoolKey,
            'teacherClass' => $teacherClass,
            'teacherSchool' => $teacherSchool,
            'teacherAssignedSchools' => $teacherAssignedSchools,
            'teacherAssignedClasses' => $teacherAssignedClasses,
            'availableTeachers' => $availableTeachers,
            'dashboardRoute' => $this->studentListRoute($role, $selectedSchoolKey),
            'resetRoute' => $this->studentListRoute($role, $selectedSchoolKey),
            'editRouteName' => $this->roleRoutePrefix($role).'.edit',
            'roleDashboardUrl' => $this->roleDashboardUrl($role),
        ]);
    }

    public function create(): View
    {
        $teacherAssignedSchools = $this->teacherAssignedSchools();
        $teacherAssignedClasses = $this->teacherAssignedClasses();

        return view('assessment.form', [
            'student' => new AssessmentStudent([
                'teacher_id' => $this->teacherOwnerId(),
                'location' => $teacherAssignedSchools->first(),
                'class_name' => $teacherAssignedClasses->first(),
            ]),
            'modules' => $this->assessmentModules(),
            'responses' => collect(),
            'semesters' => collect(),
            'summary' => $this->blankSummary(),
            'lockState' => [],
            'mode' => 'create',
            'routePrefix' => 'assessment',
            'backDashboardUrl' => route('assessment.dashboard'),
            'isSuperAdmin' => false,
            'isPrincipal' => false,
            'isTeacher' => true,
            'canEditScores' => true,
            'roleLabel' => 'Admin',
            'teacherClass' => $teacherAssignedClasses->first(),
            'teacherSchool' => $teacherAssignedSchools->first(),
            'teacherAssignedSchools' => $teacherAssignedSchools,
            'teacherAssignedClasses' => $teacherAssignedClasses,
            'availableSchools' => $this->teacherAssignedSchoolModels(),
            'availableClasses' => $this->teacherAssignedClassModels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->studentValidationRules());
        $validated = $this->forceTeacherAssignedSchoolClass($validated);

        $validated = $this->normaliseStudentSchoolClass($validated);
        $validated['location'] = ($validated['location'] ?? null) ?: $this->teacherAssignedSchool();
        $validated['class_name'] = ($validated['class_name'] ?? null) ?: $this->teacherAssignedClass();
        $student = AssessmentStudent::create($validated + ['teacher_id' => $this->teacherOwnerId()]);
        $this->ensureStudentSemesters($student);

        return redirect()->route('assessment.edit', $student);
    }

    public function downloadStudentImportTemplate()
    {
        $this->ensureCurrentRoleCanImportStudents();

        $csv = "student name,class\nAli Bin Ahmad,PG1\nSiti Aminah,PG2\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=student_import_template.csv',
        ]);
    }

    public function importStudents(Request $request): RedirectResponse
    {
        $this->ensureCurrentRoleCanImportStudents();

        $validated = $request->validate([
            'school_name' => ['nullable', 'string', 'max:255'],
            'student_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $assignedSchools = $this->teacherAssignedSchools();
        $targetSchoolName = trim((string) ($validated['school_name'] ?? ''));

        if ($assignedSchools->count() === 1) {
            $targetSchoolName = $assignedSchools->first();
        }

        if ($targetSchoolName === '' || ! $assignedSchools->contains($targetSchoolName)) {
            return back()->with('studentImportSummary', [
                'success' => 0,
                'failed' => 1,
                'errors' => ['Choose one assigned playschool before importing students.'],
            ]);
        }

        $targetSchool = AssessmentSchool::where('name', $targetSchoolName)->first();
        if (! $targetSchool) {
            return back()->with('studentImportSummary', [
                'success' => 0,
                'failed' => 1,
                'errors' => ['Assigned playschool was not found in master data.'],
            ]);
        }

        $rows = $this->studentImportCsvRows($request);
        $assignedClassModels = $this->teacherAssignedClassModels()
            ->filter(fn (AssessmentClass $class) => (int) $class->assessment_school_id === (int) $targetSchool->id)
            ->values();

        $summary = ['success' => 0, 'failed' => 0, 'errors' => []];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $studentName = trim((string) ($row['student name'] ?? ''));
            $className = trim((string) ($row['class'] ?? ''));

            if ($studentName === '' || $className === '') {
                $summary['failed']++;
                $summary['errors'][] = "Line {$line}: student name and class are required.";
                continue;
            }

            $normalizedClassName = AssessmentSchool::normalizePresetClassName($className);

            if (! $normalizedClassName) {
                $summary['failed']++;
                $summary['errors'][] = "Line {$line}: class '{$className}' must be PG1 or PG2.";
                continue;
            }

            $class = $assignedClassModels->first(fn (AssessmentClass $class) => strcasecmp($class->name, $normalizedClassName) === 0);

            if (! $class) {
                $summary['failed']++;
                $summary['errors'][] = "Line {$line}: class '{$normalizedClassName}' is not assigned to this admin for {$targetSchoolName}.";
                continue;
            }

            $student = AssessmentStudent::create([
                'teacher_id' => $this->teacherOwnerId(),
                'assessment_school_id' => $targetSchool->id,
                'assessment_class_id' => $class->id,
                'student_name' => $studentName,
                'location' => $targetSchool->name,
                'class_name' => $class->name,
                'date_create_student' => now()->toDateString(),
            ]);

            $this->ensureStudentSemesters($student);
            $summary['success']++;
        }

        return back()->with('studentImportSummary', $summary);
    }

    public function edit(AssessmentStudent $student): View
    {
        $this->ensureRoleCanAccessStudent($student);
        $this->ensureStudentSemesters($student);
        $student->refresh()->load(['responses', 'semesters']);

        $routePrefix = $this->currentRoleRoutePrefix();

        return view('assessment.form', [
            'student' => $student,
            'modules' => $this->assessmentModules(),
            'responses' => $this->activeResponsesMap($student),
            'semesters' => $student->semesters->keyBy('sem_number'),
            'summary' => $this->calculateStudentSummary($student),
            'lockState' => $this->semesterLockState($student),
            'mode' => 'edit',
            'routePrefix' => $routePrefix,
            'backDashboardUrl' => $this->studentListBackUrlForStudent($student),
            'isSuperAdmin' => in_array($this->currentRole(), ['system-admin', 'super-admin'], true),
            'isPrincipal' => $this->currentRole() === 'principal',
            'isTeacher' => $this->currentRole() === 'teacher',
            'canEditScores' => $this->currentRoleCanModify(),
            'roleLabel' => $this->currentRoleLabel(),
            'teacherClass' => $this->teacherAssignedClass(),
            'teacherSchool' => $this->teacherAssignedSchool(),
            'teacherAssignedSchools' => $this->teacherAssignedSchools(),
            'teacherAssignedClasses' => $this->teacherAssignedClasses(),
            'availableSchools' => $this->currentRole() === 'teacher' ? $this->teacherAssignedSchoolModels() : AssessmentSchool::orderBy('name')->get(),
            'availableClasses' => $this->currentRole() === 'teacher' ? $this->teacherAssignedClassModels() : AssessmentClass::with('school')->orderBy('name')->get(),
        ]);
    }

    public function updateStudent(Request $request, AssessmentStudent $student): RedirectResponse
    {
        $this->ensureRoleCanAccessStudent($student);
        $this->ensureCurrentRoleCanModifyStudent();
        $validated = $this->forceTeacherAssignedSchoolClass($request->validate($this->studentValidationRules()));
        $student->update($this->normaliseStudentSchoolClass($validated));

        return redirect()->route($this->currentRoleRoutePrefix().'.edit', $student)->with('success', 'Student details updated.');
    }

    public function saveSemester(Request $request, AssessmentStudent $student): JsonResponse
    {
        $this->ensureRoleCanAccessStudent($student);
        $this->ensureCurrentRoleCanModifyStudent();

        $validated = $request->validate([
            'sem_number' => ['required', 'integer', 'between:1,4'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $semNumber = (int) $validated['sem_number'];
        $semester = $this->semesterFor($student, $semNumber);

        if (!$this->canEditSemester($student, $semNumber, $semester)) {
            return response()->json(['message' => 'Click Edit first before saving this semester duration.'], 423);
        }

        $semester->update([
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
        ]);

        return response()->json([
            'message' => 'Semester duration saved.',
            'lock_state' => $this->semesterLockState($student->fresh(['semesters'])),
        ]);
    }

    public function editSemester(Request $request, AssessmentStudent $student): JsonResponse
    {
        $this->ensureRoleCanAccessStudent($student);
        $this->ensureCurrentRoleCanModifyStudent();

        $validated = $request->validate([
            'sem_number' => ['required', 'integer', 'between:1,4'],
        ]);

        $semester = $this->semesterFor($student, (int) $validated['sem_number']);
        $semester->update([
            'manual_edit_enabled' => true,
            'last_unlocked_at' => now(),
        ]);

        return response()->json([
            'message' => 'Semester ready for editing.',
            'lock_state' => $this->semesterLockState($student->fresh(['semesters'])),
        ]);
    }

    public function submitSemester(Request $request, AssessmentStudent $student): JsonResponse
    {
        $this->ensureRoleCanAccessStudent($student);
        $this->ensureCurrentRoleCanModifyStudent();

        $validated = $request->validate([
            'sem_number' => ['required', 'integer', 'between:1,4'],
            'responses' => ['nullable', 'array'],
            'responses.*.module_key' => ['required', 'string', 'max:100'],
            'responses.*.item_key' => ['required', 'string', 'max:100'],
            'responses.*.answer' => ['required', 'in:yes,no'],
            'teacher_comment' => ['nullable', 'string'],
        ]);

        $semNumber = (int) $validated['sem_number'];
        $semester = $this->semesterFor($student, $semNumber);

        if (!$this->canEditSemester($student, $semNumber, $semester)) {
            return response()->json(['message' => 'Click Edit first before submitting this semester.'], 423);
        }

        if (!$semester->start_date || !$semester->end_date) {
            return response()->json(['message' => 'Fill in and save the semester duration first before submitting this semester.'], 422);
        }

        AssessmentResponse::where('assessment_student_id', $student->id)
            ->where('sem_number', $semNumber)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        foreach (($validated['responses'] ?? []) as $response) {
            AssessmentResponse::create([
                'assessment_student_id' => $student->id,
                'sem_number' => $semNumber,
                'module_key' => $response['module_key'],
                'item_key' => $response['item_key'],
                'answer' => $response['answer'],
                'is_active' => true,
                'answered_at' => now(),
            ]);
        }

        $semester->update([
            'teacher_comment' => $validated['teacher_comment'] ?? null,
            'manual_edit_enabled' => false,
            'last_unlocked_at' => null,
        ]);

        $student->refresh()->load(['responses', 'semesters']);

        return response()->json([
            'message' => 'Semester submitted successfully.',
            'summary' => $this->calculateStudentSummary($student),
            'lock_state' => $this->semesterLockState($student),
        ]);
    }

    public function saveReportFields(Request $request, AssessmentStudent $student): JsonResponse
    {
        $this->ensureRoleCanAccessStudent($student);
        $this->ensureCurrentRoleCanModifyStudent();

        $validated = $request->validate([
            'parent_name_2y' => ['nullable', 'string', 'max:255'],
            'parent_date_2y' => ['nullable', 'date'],
            'parent_name_3y' => ['nullable', 'string', 'max:255'],
            'parent_date_3y' => ['nullable', 'date'],
            'teacher_comment_1' => ['nullable', 'string', 'max:500'],
            'teacher_comment_2' => ['nullable', 'string', 'max:500'],
            'teacher_comment_3' => ['nullable', 'string', 'max:500'],
            'teacher_comment_4' => ['nullable', 'string', 'max:500'],
        ]);

        $student->update(collect($validated)->only([
            'parent_name_2y',
            'parent_date_2y',
            'parent_name_3y',
            'parent_date_3y',
        ])->all());

        for ($sem = 1; $sem <= 4; $sem++) {
            $this->semesterFor($student, $sem)->update([
                'teacher_comment' => $validated['teacher_comment_'.$sem] ?? null,
            ]);
        }

        return response()->json(['message' => 'Report fields saved.']);
    }

    private function ensureCurrentRoleCanImportStudents(): void
    {
        abort_if($this->currentRole() !== 'teacher', 403, 'Only Admin role can bulk import students.');
    }

    private function studentImportCsvRows(Request $request): array
    {
        $file = $request->file('student_file');
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            abort(422, 'Unable to read uploaded CSV file.');
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            abort(422, 'CSV file is empty.');
        }

        $header = collect($header)
            ->map(fn ($value) => strtolower(trim((string) $value)))
            ->values();

        $requiredHeaders = collect(['student name', 'class']);
        $missingHeaders = $requiredHeaders->diff($header);

        if ($missingHeaders->isNotEmpty()) {
            fclose($handle);
            abort(422, 'CSV header must be exactly: student name, class.');
        }

        $rows = [];
        while (($data = fgetcsv($handle)) !== false) {
            if (collect($data)->every(fn ($value) => trim((string) $value) === '')) {
                continue;
            }

            $rows[] = $header->combine(array_slice(array_pad($data, $header->count(), null), 0, $header->count()))->all();
        }

        fclose($handle);

        return $rows;
    }

    private function studentValidationRules(): array
    {
        return [
            'student_name' => ['required', 'string', 'max:255'],
            'assessment_school_id' => ['nullable', 'exists:assessment_schools,id'],
            'assessment_class_id' => ['nullable', 'exists:assessment_classes,id'],
            'location' => ['nullable', 'string', 'max:255'],
            'date_create_student' => ['nullable', 'date'],
            'class_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function normaliseStudentSchoolClass(array $validated): array
    {
        if (! empty($validated['assessment_school_id'])) {
            $school = AssessmentSchool::find($validated['assessment_school_id']);
            if ($school) {
                $validated['location'] = $school->name;
            }
        }

        if (! empty($validated['assessment_class_id'])) {
            $class = AssessmentClass::with('school')->find($validated['assessment_class_id']);
            if ($class) {
                $validated['class_name'] = $class->name;
                $validated['assessment_school_id'] = $class->assessment_school_id;
                $validated['location'] = $class->school?->name ?: ($validated['location'] ?? null);
            }
        }

        return $validated;
    }

    private function ensureRoleCanAccessStudent(AssessmentStudent $student): void
    {
        $role = $this->currentRole();

        if (in_array($role, ['system-admin', 'super-admin'], true)) {
            return;
        }

        if (in_array($role, ['principal', 'admin'], true)) {
            $principalSchools = $this->principalAssignedSchools();

            abort_if(
                $principalSchools->isEmpty()
                || ! $principalSchools->contains($this->schoolLabel($student->location)),
                403
            );

            return;
        }

        $teacherSchools = $this->teacherAssignedSchools();
        $teacherClasses = $this->teacherAssignedClasses();
        $teacherIds = $this->teacherOwnerIds();

        abort_if(
            $teacherSchools->isNotEmpty()
            && ! $teacherSchools->contains($this->schoolLabel($student->location)),
            403
        );

        $teacherClassModels = $this->teacherAssignedClassModels();
        abort_if(
            $teacherClassModels->isNotEmpty()
            && ! $teacherClassModels->pluck('id')->contains((int) $student->assessment_class_id)
            && ! $teacherClassModels->pluck('name')->contains(trim((string) $student->class_name)),
            403
        );

        abort_if(
            $teacherClassModels->isEmpty()
            && $teacherClasses->isNotEmpty()
            && ! $teacherClasses->contains(trim((string) $student->class_name)),
            403
        );

        if ($this->assessmentStudentHasColumn('teacher_id') && $teacherIds->isNotEmpty()) {
            abort_if(! $teacherIds->contains((string) $student->teacher_id), 403);
        }
    }

    private function ensureCurrentRoleCanModifyStudent(): void
    {
        abort_if(! $this->currentRoleCanModify(), 403, 'Only Admin role can edit assessment scores and report fields.');
    }

    private function currentRoleCanModify(): bool
    {
        return $this->roleCanModify($this->currentRole());
    }

    private function roleCanModify(string $role): bool
    {
        return $role === 'teacher';
    }

    private function currentRole(): string
    {
        if (request()->routeIs('system-admin.assessment.*') || request()->routeIs('super-admin.assessment.*')) {
            return 'system-admin';
        }

        if (request()->routeIs('admin.assessment.*')) {
            return 'admin';
        }

        if (request()->routeIs('principal.assessment.*')) {
            return 'principal';
        }

        return 'teacher';
    }

    private function currentRoleRoutePrefix(): string
    {
        return $this->roleRoutePrefix($this->currentRole());
    }

    private function currentRoleLabel(): string
    {
        return match ($this->currentRole()) {
            'system-admin' => 'Master Admin',
            'super-admin' => 'Master Admin',
            'admin' => 'Super Admin',
            'principal' => 'Super Admin',
            default => 'Admin',
        };
    }

    private function roleRoutePrefix(string $role): string
    {
        return match ($role) {
            'system-admin' => 'system-admin.assessment',
            'super-admin' => 'system-admin.assessment',
            'admin' => 'admin.assessment',
            'principal' => 'principal.assessment',
            default => 'assessment',
        };
    }

    private function roleDashboardUrl(string $role): string
    {
        return match ($role) {
            'system-admin' => route('system-admin.assessment.dashboard'),
            'super-admin' => route('system-admin.assessment.dashboard'),
            'admin' => route('admin.assessment.dashboard'),
            'principal' => route('principal.assessment.dashboard'),
            default => route('assessment.dashboard'),
        };
    }

    private function studentListBackUrlForStudent(AssessmentStudent $student): string
    {
        $role = $this->currentRole();

        if ($role === 'teacher') {
            return route('assessment.dashboard');
        }

        $schoolName = $student->school?->name ?: $student->location;
        $schoolName = trim((string) $schoolName);

        if ($schoolName === '') {
            return $this->roleDashboardUrl($role);
        }

        return $this->studentListRoute($role, $this->schoolKey($schoolName));
    }

    private function studentListRoute(string $role, ?string $selectedSchoolKey = null): string
    {
        if (in_array($role, ['system-admin', 'super-admin'], true)) {
            return $selectedSchoolKey
                ? route('system-admin.assessment.school', $selectedSchoolKey)
                : route('system-admin.assessment.dashboard');
        }

        if ($role === 'admin') {
            return $selectedSchoolKey
                ? route('admin.assessment.school', $selectedSchoolKey)
                : route('admin.assessment.dashboard');
        }

        if ($role === 'principal') {
            return $selectedSchoolKey
                ? route('principal.assessment.school', $selectedSchoolKey)
                : route('principal.assessment.dashboard');
        }

        return route('assessment.dashboard');
    }


    private function availableClassesForStudentList(string $role, ?string $selectedSchool = null, ?string $filterSchool = null): Collection
    {
        $schoolNames = $this->studentListSchoolScope($role, $selectedSchool, $filterSchool);

        $query = AssessmentClass::with('school')
            ->whereIn('name', AssessmentSchool::presetClassNames())
            ->whereHas('teachers', fn ($q) => $q->whereIn('role', ['admin', 'teacher'])->where('status', 'active'))
            ->orderBy('name');

        if ($schoolNames->isNotEmpty()) {
            $query->whereHas('school', fn ($q) => $q->whereIn('name', $schoolNames->all()));
        }

        return $query->get()
            ->pluck('name')
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }

    private function teacherFilterSchools(string $role, ?string $selectedSchool = null, ?string $filterSchool = null): Collection
    {
        return $this->studentListSchoolScope($role, $selectedSchool, $filterSchool);
    }

    private function studentListSchoolScope(string $role, ?string $selectedSchool = null, ?string $filterSchool = null): Collection
    {
        if (filled($selectedSchool)) {
            return collect([$this->schoolLabel($selectedSchool)]);
        }

        if (filled($filterSchool)) {
            return collect([$this->schoolLabel($filterSchool)]);
        }

        if (in_array($role, ['principal', 'admin'], true)) {
            return $this->principalAssignedSchools();
        }

        return collect();
    }

    private function teachersForSchools(Collection $schoolNames): Collection
    {
        $query = AssessmentStaff::assessmentAdmin()->where('status', 'active')->with('schools')->orderBy('name');

        if ($schoolNames->isNotEmpty()) {
            $query->whereHas('schools', fn ($q) => $q->whereIn('name', $schoolNames->all()));
        }

        return $query->get()
            ->unique('id')
            ->values();
    }

    private function studentsForRoleQuery(string $role)
    {
        $query = AssessmentStudent::query();

        if (in_array($role, ['principal', 'admin'], true)) {
            return $this->applySchoolCollectionScope($query, $this->principalAssignedSchools());
        }

        if ($role === 'teacher') {
            $teacherClasses = $this->teacherAssignedClasses();
            $teacherSchools = $this->teacherAssignedSchools();

            $teacherClassModels = $this->teacherAssignedClassModels();
            if ($teacherClassModels->isNotEmpty()) {
                $classIds = $teacherClassModels->pluck('id')->all();
                $classNames = $teacherClassModels->pluck('name')->unique()->values()->all();
                $query->where(function ($classQuery) use ($classIds, $classNames) {
                    $classQuery->whereIn('assessment_class_id', $classIds)
                        ->orWhereIn('class_name', $classNames);
                });
            } elseif ($teacherClasses->isNotEmpty()) {
                $query->whereIn('class_name', $teacherClasses->all());
            }

            if ($teacherSchools->isNotEmpty()) {
                $query = $this->applySchoolCollectionScope($query, $teacherSchools);
            }

            return $query;
        }

        return $query;
    }

    private function applySchoolScope($query, string $schoolName)
    {
        return $this->applySchoolCollectionScope($query, collect([$schoolName]));
    }

    private function applySchoolCollectionScope($query, $schools)
    {
        $schools = collect($schools)
            ->map(fn ($school) => $this->schoolLabel((string) $school))
            ->filter()
            ->unique()
            ->values();

        if ($schools->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($inner) use ($schools) {
            $normalSchools = $schools->reject(fn ($school) => $school === 'Unassigned School')->values();

            if ($normalSchools->isNotEmpty()) {
                $inner->whereIn('location', $normalSchools->all());
            }

            if ($schools->contains('Unassigned School')) {
                $method = $normalSchools->isNotEmpty() ? 'orWhere' : 'where';
                $inner->{$method}(fn ($q) => $q->whereNull('location')->orWhere('location', ''));
            }
        });
    }

    private function principalAssignedSchools(): Collection
    {
        $fromUser = $this->valuesFromCurrentUser([
            'assigned_schools',
            'assigned_school',
            'school_names',
            'schools',
            'school_name',
            'school',
            'location',
            'locations',
            'assigned_locations',
            'kindergarten_name',
            'kindergartenname',
            'kindergarten_names',
            'branch_name',
            'branch_names',
            'centre_name',
            'center_name',
        ]);

        if ($fromUser->isNotEmpty()) {
            return $fromUser;
        }

        $fromStaff = $this->assignedSchoolsFromAssessmentStaff(['super_admin', 'operator', 'principal']);
        if ($fromStaff->isNotEmpty()) {
            return $fromStaff;
        }

        return $this->valuesFromCsv((string) env('ASSESSMENT_DUMMY_PRINCIPAL_SCHOOLS', ''));
    }

    private function teacherAssignedSchools(): Collection
    {
        $fromUser = $this->valuesFromCurrentUser([
            'assigned_schools',
            'assigned_school',
            'school_names',
            'schools',
            'school_name',
            'school',
            'location',
            'locations',
            'assigned_locations',
            'kindergarten_name',
            'kindergartenname',
            'branch_name',
            'centre_name',
            'center_name',
        ]);

        if ($fromUser->isNotEmpty()) {
            return $fromUser;
        }

        $fromStaff = $this->assignedSchoolsFromAssessmentStaff(['admin', 'teacher']);
        if ($fromStaff->isNotEmpty()) {
            return $fromStaff;
        }

        $fromEnv = $this->valuesFromCsv((string) env('ASSESSMENT_DUMMY_TEACHER_SCHOOL', ''));

        return $fromEnv->isNotEmpty()
            ? $fromEnv
            : collect([self::DUMMY_TEACHER_SCHOOL]);
    }

    private function assignedSchoolsFromAssessmentStaff(array $roles): Collection
    {
        $email = $this->currentUserEmail();
        if (! $email || ! class_exists(AssessmentStaff::class)) {
            return collect();
        }

        try {
            $staff = AssessmentStaff::where('email', $email)->whereIn('role', $roles)->with('schools')->first();
            return $staff ? $staff->schools->pluck('name')->filter()->unique()->values() : collect();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    private function assignedClassesFromAssessmentStaff(): Collection
    {
        $email = $this->currentUserEmail();
        if (! $email || ! class_exists(AssessmentStaff::class)) {
            return collect();
        }

        try {
            $staff = AssessmentStaff::where('email', $email)->whereIn('role', ['admin', 'teacher'])->with('classes')->first();
            return $staff ? $staff->classes->pluck('name')->filter()->unique()->values() : collect();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    private function currentUserEmail(): ?string
    {
        $user = $this->currentUser();
        return $user?->email ?: request('email') ?: request('teacher_email') ?: request('admin_email') ?: request('operator_email') ?: request('principal_email');
    }

    private function teacherAssignedSchool(): string
    {
        return $this->teacherAssignedSchools()->first() ?: self::DUMMY_TEACHER_SCHOOL;
    }

    private function teacherAssignedClasses(): Collection
    {
        $fromUser = $this->valuesFromCurrentUser([
            'assigned_classes',
            'assigned_class',
            'class_names',
            'classes',
            'class_name',
            'class',
            'room_name',
            'classroom',
            'assigned_class_name',
        ]);

        if ($fromUser->isNotEmpty()) {
            return $fromUser
                ->map(fn ($name) => AssessmentSchool::normalizePresetClassName($name) ?: $name)
                ->filter()
                ->unique()
                ->values();
        }

        $email = $this->currentUserEmail();
        if ($email) {
            try {
                $staff = AssessmentStaff::where('email', $email)->whereIn('role', ['admin', 'teacher'])->with('classes')->first();
                if ($staff) {
                    return $staff->classes->pluck('name')
                        ->map(fn ($name) => AssessmentSchool::normalizePresetClassName($name))
                        ->filter()
                        ->unique()
                        ->values();
                }
            } catch (\Throwable $e) {
            }
        }

        $fromEnv = $this->valuesFromCsv((string) env('ASSESSMENT_DUMMY_TEACHER_CLASSES', ''));

        return $fromEnv->isNotEmpty()
            ? $fromEnv->map(fn ($name) => AssessmentSchool::normalizePresetClassName($name) ?: $name)->filter()->unique()->values()
            : collect([self::DUMMY_TEACHER_CLASS]);
    }

    private function teacherAssignedClass(): string
    {
        return $this->teacherAssignedClasses()->first() ?: self::DUMMY_TEACHER_CLASS;
    }

    private function teacherOwnerIds(): Collection
    {
        $fromUser = $this->valuesFromCurrentUser([
            'id',
            'teacher_id',
            'user_id',
            'staff_id',
            'employee_id',
        ])->map(fn ($value) => (string) $value);

        if ($fromUser->isNotEmpty()) {
            return $fromUser;
        }

        $email = $this->currentUserEmail();
        if ($email) {
            try {
                $staff = AssessmentStaff::where('email', $email)->whereIn('role', ['admin', 'teacher'])->first();
                if ($staff) {
                    return collect([(string) $staff->id]);
                }
            } catch (\Throwable $e) {
            }
        }

        $fallbackId = trim((string) env('ASSESSMENT_DUMMY_TEACHER_ID', '1'));

        return $fallbackId !== '' ? collect([$fallbackId]) : collect();
    }

    private function teacherOwnerId(): ?string
    {
        return $this->teacherOwnerIds()->first();
    }

    private function valuesFromCurrentUser(array $keys): Collection
    {
        $user = $this->currentUser();

        if (! $user) {
            return collect();
        }

        return collect($keys)
            ->flatMap(fn (string $key) => $this->normalisePossibleValues(data_get($user, $key)))
            ->map(fn ($value) => trim((string) $value))
            ->filter(fn ($value) => $value !== '')
            ->unique()
            ->values();
    }

    private function normalisePossibleValues($value): Collection
    {
        if ($value instanceof Collection) {
            return $value->flatMap(fn ($item) => $this->normalisePossibleValues($item));
        }

        if (is_array($value)) {
            return collect($value)->flatMap(fn ($item) => $this->normalisePossibleValues($item));
        }

        if (is_object($value)) {
            return collect([
                data_get($value, 'name'),
                data_get($value, 'school_name'),
                data_get($value, 'class_name'),
                data_get($value, 'location'),
                data_get($value, 'kindergarten_name'),
                data_get($value, 'kindergartenname'),
                data_get($value, 'branch_name'),
            ])->filter();
        }

        if (is_string($value) && str_contains($value, ',')) {
            return $this->valuesFromCsv($value);
        }

        return filled($value) ? collect([$value]) : collect();
    }

    private function valuesFromCsv(string $value): Collection
    {
        return collect(explode(',', $value))
            ->map(fn ($item) => trim($item))
            ->filter(fn ($item) => $item !== '')
            ->unique()
            ->values();
    }

    private function currentUser()
    {
        try {
            return function_exists('auth') && auth()->check() ? auth()->user() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function assessmentStudentHasColumn(string $column): bool
    {
        static $columns = null;

        if ($columns === null) {
            try {
                $table = (new AssessmentStudent())->getTable();
                $columns = collect(Schema::getColumnListing($table));
            } catch (\Throwable $e) {
                $columns = collect();
            }
        }

        return $columns->contains($column);
    }

    private function schoolLabel(?string $location): string
    {
        $location = trim((string) $location);
        return $location !== '' ? $location : 'Unassigned School';
    }

    private function schoolKey(string $schoolName): string
    {
        return md5($schoolName);
    }

    private function schoolNameFromKey(string $schoolKey, string $role = 'super-admin'): ?string
    {
        $schools = in_array($role, ['principal', 'admin'], true)
            ? $this->principalAssignedSchools()
            : AssessmentSchool::orderBy('name')->pluck('name');

        return collect($schools)->first(fn (string $schoolName) => hash_equals($this->schoolKey($schoolName), $schoolKey));
    }

    private function buildSchoolCardsForSchools($schools): Collection
    {
        return collect($schools)
            ->map(fn ($school) => $this->schoolLabel((string) $school))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->map(function (string $schoolName) {
                $students = $this->applySchoolScope(AssessmentStudent::query(), $schoolName)->get();

                return [
                    'name' => $schoolName,
                    'key' => $this->schoolKey($schoolName),
                    'student_count' => $students->count(),
                    'teacher_count' => AssessmentStaff::assessmentAdmin()
                        ->whereHas('schools', fn ($q) => $q->where('name', $schoolName))
                        ->distinct('assessment_staff.id')
                        ->count('assessment_staff.id'),
                    'class_count' => AssessmentClass::query()
                        ->whereIn('name', AssessmentSchool::presetClassNames())
                        ->whereHas('school', fn ($q) => $q->where('name', $schoolName))
                        ->count() ?: $students->pluck('class_name')->filter()->unique()->count(),
                    'latest_update' => optional($students->max('updated_at'))->format('d M Y'),
                ];
            });
    }

    private function teacherAssignedSchoolModels(): Collection
    {
        $schools = $this->teacherAssignedSchools();

        return AssessmentSchool::whereIn('name', $schools->all())->orderBy('name')->get();
    }

    private function teacherAssignedClassModels(): Collection
    {
        $classNames = $this->teacherAssignedClasses();
        $schoolNames = $this->teacherAssignedSchools();

        return AssessmentClass::with('school')
            ->whereIn('name', AssessmentSchool::presetClassNames())
            ->whereIn('name', $classNames->all())
            ->whereHas('school', fn ($q) => $q->whereIn('name', $schoolNames->all()))
            ->orderBy('name')
            ->get();
    }

    private function teacherAssignedClassesForSchool(?string $schoolName): Collection
    {
        $classes = $this->teacherAssignedClassModels();

        if (filled($schoolName)) {
            $classes = $classes->filter(fn (AssessmentClass $class) => $class->school?->name === $schoolName);
        }

        return $classes->pluck('name')->filter()->unique()->sort()->values();
    }

    private function forceTeacherAssignedSchoolClass(array $validated): array
    {
        $schoolModels = $this->teacherAssignedSchoolModels();
        $classModels = $this->teacherAssignedClassModels();

        if ($schoolModels->count() === 1) {
            $validated['assessment_school_id'] = $schoolModels->first()->id;
        }

        if ($classModels->count() === 1) {
            $validated['assessment_class_id'] = $classModels->first()->id;
        }

        if (! empty($validated['assessment_school_id'])) {
            abort_unless($schoolModels->pluck('id')->contains((int) $validated['assessment_school_id']), 403);
        }

        if (! empty($validated['assessment_class_id'])) {
            $selectedClass = $classModels->firstWhere('id', (int) $validated['assessment_class_id']);
            abort_unless($selectedClass, 403);
            $validated['assessment_school_id'] = $selectedClass->assessment_school_id;
        }

        return $validated;
    }

    private function buildSchoolCards($students)
    {
        return collect($students)
            ->groupBy(fn (AssessmentStudent $student) => $this->schoolLabel($student->location))
            ->map(function ($schoolStudents, string $schoolName) {
                return [
                    'name' => $schoolName,
                    'key' => $this->schoolKey($schoolName),
                    'student_count' => $schoolStudents->count(),
                    'class_count' => $schoolStudents->pluck('class_name')->filter()->unique()->count(),
                    'latest_update' => optional($schoolStudents->max('updated_at'))->format('d M Y'),
                ];
            })
            ->sortBy('name')
            ->values();
    }

    private function ensureStudentSemesters(AssessmentStudent $student): void
    {
        for ($sem = 1; $sem <= 4; $sem++) {
            $this->semesterFor($student, $sem);
        }
    }

    private function semesterFor(AssessmentStudent $student, int $semNumber): AssessmentSemester
    {
        return AssessmentSemester::firstOrCreate([
            'assessment_student_id' => $student->id,
            'sem_number' => $semNumber,
        ]);
    }

    private function canEditSemester(AssessmentStudent $student, int $semNumber, ?AssessmentSemester $semester = null): bool
    {
        $semester ??= $student->semesters()->where('sem_number', $semNumber)->first();
        return (bool) $semester?->manual_edit_enabled;
    }

    private function semesterLockState(AssessmentStudent $student): array
    {
        $student->loadMissing('semesters');
        $states = [];

        for ($sem = 1; $sem <= 4; $sem++) {
            $semester = $student->semesters->firstWhere('sem_number', $sem);
            $states[$sem] = [
                'editable' => (bool) ($semester?->manual_edit_enabled),
                'manual_edit_enabled' => (bool) ($semester?->manual_edit_enabled),
                'start_date' => optional($semester?->start_date)->format('Y-m-d'),
                'end_date' => optional($semester?->end_date)->format('Y-m-d'),
                'duration_saved' => filled($semester?->start_date) && filled($semester?->end_date),
                'teacher_comment' => $semester?->teacher_comment,
            ];
        }

        return $states;
    }

    private function activeResponsesMap(AssessmentStudent $student)
    {
        return $student->responses
            ->where('is_active', true)
            ->mapWithKeys(fn ($response) => [
                $response->sem_number.'.'.$response->module_key.'.'.$response->item_key => $response->answer,
            ]);
    }

    private function calculateStudentSummary(AssessmentStudent $student): array
    {
        $modules = $this->assessmentModules();
        $responses = $this->activeResponsesMap($student);
        $summary = [];

        for ($sem = 1; $sem <= 4; $sem++) {
            $moduleScores = [];
            foreach ($modules as $moduleKey => $module) {
                $total = 0;
                $yes = 0;

                foreach ($module['items'] as $itemKey => $label) {
                    $assessmentText = is_array($label) ? ($label[$sem] ?? '') : $label;

                    if (!$this->isAssessableItem($assessmentText)) {
                        continue;
                    }

                    $total++;

                    if ($responses->get($sem.'.'.$moduleKey.'.'.$itemKey) === 'yes') {
                        $yes++;
                    }
                }

                $moduleScores[$moduleKey] = [
                    'name' => $module['name'] ?? $module['title'] ?? ('Module '.str_replace('module_', '', (string) $moduleKey)),
                    'yes' => $yes,
                    'total' => $total,
                    'percentage' => $total ? round(($yes / $total) * 100, 2) : 0,
                ];
            }

            $average = count($moduleScores) ? round(collect($moduleScores)->avg('percentage'), 2) : 0;
            $summary[$sem] = [
                'modules' => $moduleScores,
                'overall_percentage' => $average,
            ];
        }

        return $summary;
    }


    private function moduleAssessableTotal(array $module, int $sem): int
    {
        $total = 0;

        foreach ($module['items'] as $label) {
            $assessmentText = is_array($label) ? ($label[$sem] ?? '') : $label;

            if ($this->isAssessableItem($assessmentText)) {
                $total++;
            }
        }

        return $total;
    }

    private function isAssessableItem(?string $assessmentText): bool
    {
        $value = trim((string) $assessmentText);
        $normalised = strtoupper(str_replace([' ', '.', '-'], '', $value));

        return $value !== '' && !in_array($normalised, ['NA', 'N/A'], true);
    }

    private function blankSummary(): array
    {
        $summary = [];
        for ($sem = 1; $sem <= 4; $sem++) {
            $summary[$sem] = ['modules' => [], 'overall_percentage' => 0];
        }
        return $summary;
    }

    private function assessmentModules(): array
    {

        return [
            'module_1' => [
                'name' => 'Module 1: Language Development (Reading Readiness, Speaking, Listening)',
                'items' => [
                    'item_1' => [
                        1 => 'Explore physical features of books (chews, touches, mouth, etc.).',
                        2 => 'Have a favourite and look through it as though they are reading.',
                        3 => 'Request favourite book to be read repeatedly.',
                        4 => 'Hold the book right side up and turn the pages from front to back.',
                    ],
                    'item_2' => [
                        1 => 'Able to follow 2-step instructions, like "Pick up the ball" or "Give it to me please".',
                        2 => 'Able to know their own name and understand the idea of "Mine".',
                        3 => 'Able to play with language (voice act with toys, rhyming & singing).',
                        4 => 'Imitates sounds and follows simple rhythms.',
                    ],
                    'item_3' => [
                        1 => 'Know and identify at least two body parts when asked.',
                        2 => 'Follow directions such as "Please go wash your hands".',
                        3 => 'Respond with understanding to action words "Let\'s put the baby in bed".',
                        4 => 'Answer simple questions using sentences.',
                    ],
                    'item_4' => [
                        1 => 'Able to make animal sounds like “Moo” or say the same sounds repeatedly.',
                        2 => 'Able to make sentences with 2-3 words, i.e. "Mummy", "car".',
                        3 => 'Able to use 3-word and more in sentences.',
                        4 => 'Create dialogue in pretend play, "Hi bird, this is a big tree".',
                    ],
                    'item_5' => [
                        1 => 'Communicate nonverbally with adults and other children.',
                        2 => 'Communicate needs and interest to get responses from others for comfort, warmth, nourishment and satisfaction.',
                        3 => 'Communicate verbally, ranging from single words to simple complete sentences.',
                        4 => 'Ask questions to achieve more information, "What\'s that?", "Why?"',
                    ],
                ],
            ],
            'module_2' => [
                'name' => 'Module 2: Cognitive (EarlyNumeracy) (Early Science)',
                'items' => [
                    'item_1' => [
                        1 => 'Match shapes and sizes with their empty slot.',
                        2 => 'Using objects to their purpose.',
                        3 => 'Using objects not to their purpose for play pretend.',
                        4 => 'Begin to create shapes with different materials.',
                    ],
                    'item_2' => [
                        1 => 'Stack blocks to make a tall structure (tower).',
                        2 => 'Able to stack a tower of blocks, starting from largest to smallest.',
                        3 => 'Build taller and more stable towers, and stack objects in a straight line.',
                        4 => 'Construct meaningful and functional constructs from building block games.',
                    ],
                    'item_3' => [
                        1 => 'Able to show "one" and "two" using their fingers.',
                        2 => 'Know some number words without understanding the meaning "Pick two sweets".',
                        3 => 'String a few missing numbers together',
                        4 => 'Able to recite numbers 1-10 correctly.',
                    ],
                    'item_4' => [
                        1 => 'Identify themselves when looking at pictures and in the mirror.',
                        2 => 'Know and identify many body parts when asked.',
                        3 => 'Understand what how to work an object by either pushing or pulling it',
                        4 => 'Understand what is happening and start asking WH-questions (curious).',
                    ],
                    'item_5' => [
                        1 => 'Able to trace a moving object with their eyes.',
                        2 => 'Able to differentiate short and long distances.',
                        3 => 'Able to differentiate taste, texture, smell, etc..',
                        4 => 'Able to differentiate rainy or sunny days, day-time or night-time.',
                    ],
                ],
            ],
            'module_3' => [
                'name' => 'Module 3: Physical Development (Gross Motor Skill) (Fine Motor Skill) (Pre Writing)',
                'items' => [
                    'item_1' => [
                        1 => 'Run, squat and climb on furniture.',
                        2 => 'Climbs up and down the slide by themselves.',
                        3 => 'Climb the stairs while holding the handrail',
                        4 => 'Climb up and down the stairs without holding the handrail.',
                    ],
                    'item_2' => [
                        1 => 'Able to catch a ball while sitting with his hands.',
                        2 => 'Able to catch the ball and keep it to their chest',
                        3 => 'Able to catch a ball with the arms outstretched.',
                        4 => 'Able to catch a ball with one hand.',
                    ],
                    'item_3' => [
                        1 => 'Jump in one place with both feet.',
                        2 => 'Jump in one place with 1 foot.',
                        3 => 'Can jump with one leg through a track (Hopscotch)',
                        4 => 'Answer simple questions using sentences.',
                    ],
                    'item_4' => [
                        1 => 'Able to hold an object and pick it up without falling.',
                        2 => 'Able to hold and drink from their own cup.',
                        3 => 'Able to pick up small objects using one thumb and one finger.',
                        4 => 'Using the non-dominant hand to assist and stabilise objects.',
                    ],
                    'item_5' => [
                        1 => 'Make scribbles on paper using jumbo crayons or pencils.',
                        2 => 'Able to trace lines using jumbo crayons or pencils.',
                        3 => 'Drawing shapes by tracing other pictures.',
                        4 => 'Use scissors to cut lines or simple shapes.',
                    ],
                ],
            ],
            'module_4' => [
                'name' => 'Module 4: Socio Emotion (Behaviour Management)',
                'items' => [
                    'item_1' => [
                        1 => 'Start to feel fear, shyness, and jealousy.',
                        2 => 'Express themselves  by laughing or crying.',
                        3 => 'Show love and affection to other people.',
                        4 => 'Become more aware of other people\'s feelings.',
                    ],
                    'item_2' => [
                        1 => 'Able to make a friend, but prefer to play alone.',
                        2 => 'Observe children play.',
                        3 => 'Play with other children.',
                        4 => 'Associate with friends that they want to always play with.',
                    ],
                    'item_3' => [
                        1 => 'Develop preferences towards certain toys and objects.',
                        2 => 'Feeling possessive towards certain objects and toys.',
                        3 => 'Be able to swap toys and objects for a different one that is similar.',
                        4 => 'Understand the basics of sharing and turn-taking with other children.',
                    ],
                    'item_4' => [
                        1 => 'Imitate the behaviours of others.',
                        2 => 'Feel shy when with strangers, especially adults.',
                        3 => 'Feel concern for others.',
                        4 => 'Able to be separate from parents easily.',
                    ],
                ],
            ],
            'module_5' => [
                'name' => 'Module 5: Self Help / Adaptive Development',
                'items' => [
                    'item_1' => [
                        1 => 'Reach and put food in their mouth.',
                        2 => 'Reach and put food in their mouth with their right hand only.',
                        3 => 'Bring a spoon to their mouth.',
                        4 => 'Eat without assistance.',
                    ],
                    'item_2' => [
                        1 => 'Tolerate during nappy change.',
                        2 => 'Using the toilet with assistance.',
                        3 => 'Have day-time bowel control.',
                        4 => 'Stay dry during the day and night time.',
                    ],
                    'item_3' => [
                        1 => 'Can take off shoes and socks by themselves.',
                        2 => 'Able to unbutton their shirt.',
                        3 => 'Can dress and undress by themselves (but may need help with buttons, laces or accessories other clothes).',
                        4 => 'Can dress and undress by themselves without help.',
                    ],
                    'item_4' => [
                        1 => 'Know where familiar items are stored.',
                        2 => 'Able to recognise and identify their belongings',
                        3 => 'Able to prepare and clean up their belongings when asked.',
                        4 => 'Able to manage their belongings without help.',
                    ],
                    'item_5' => [
                        1 => 'Wash a few body parts with assistance.',
                        2 => 'Complete hand washing routine.',
                        3 => 'Can brush their teeth but may need to ensure cleanliness.',
                        4 => 'Able to wash themselves with supervision.',
                    ],
                ],
            ],
            'module_6' => [
                'name' => 'Module 6: Placeholder Assessment Module',
                'items' => [
                    'item_1' => [
                        1 => 'Sing the du\'a along with other children.',
                        2 => 'Recite the du\'a along with other children',
                        3 => 'Recite du\'a before eating with help.',
                        4 => 'Recite du\'a before eating with confidence',
                    ],
                    'item_2' => [
                        1 => 'Able to recite one kalimah (Subhanallah).',
                        2 => 'Able to recite two or more kalimah.',
                        3 => 'Able to give "Assalamualaikum" to other people.',
                        4 => 'Able to give and answer Salam.',
                    ],
                    'item_3' => [
                        1 => 'Need to be reminded to drink water every time.',
                        2 => 'Able to grab their own bottle and drink themselves.',
                        3 => 'Able to sit when drinking without being asked.',
                        4 => 'Answer simple questions using sentences.',
                    ],
                    'item_4' => [
                        1 => 'N/A',
                        2 => 'Able to squat when urinating (sunnah) with assistance.',
                        3 => 'N/A',
                        4 => 'Able to squat down when urinating (sunnah) independently.',
                    ],
                    'item_5' => [
                        1 => 'N/A',
                        2 => 'Able to shake hands with others when asked.',
                        3 => 'N/A',
                        4 => 'Able to shake hands with others without having to be asked to.',
                    ],
                ],
            ],
        ];
    }
}
