<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\AssessmentResponse;
use App\Models\AssessmentSemester;
use App\Models\AssessmentStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    private const TEACHER_ID = 1;

    public function dashboard(Request $request): View
    {
        $user = $request->user();

        $filters = [
            'student_name' => trim((string) $request->query('student_name', '')),
            'location' => trim((string) $request->query('location', '')),
            'class_name' => trim((string) $request->query('class_name', '')),
        ];

        $baseQuery = AssessmentStudent::where('teacher_id', $user->id);

        $locations = (clone $baseQuery)
            ->whereNotNull('location')
            ->where('location', '!=', '')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');

        $classes = (clone $baseQuery)
            ->whereNotNull('class_name')
            ->where('class_name', '!=', '')
            ->distinct()
            ->orderBy('class_name')
            ->pluck('class_name');

        $students = AssessmentStudent::with(['responses', 'semesters'])
            ->where('teacher_id', $user->id)
            ->when($filters['student_name'] !== '', fn ($query) => $query->where('student_name', 'like', '%'.$filters['student_name'].'%'))
            ->when($filters['location'] !== '', fn ($query) => $query->where('location', $filters['location']))
            ->when($filters['class_name'] !== '', fn ($query) => $query->where('class_name', $filters['class_name']))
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
            'user' => $user,
        ]);
    }

    public function create(): View
    {
        $user = auth()->user();

        abort_if(!$user, 403, 'Unauthenticated user.');

        return view('assessment.form', [
            'student' => new AssessmentStudent([
                'teacher_id' => $user->id,
                'teacher_dblink_id' => $user->dblink_id,
                ]),
            'modules' => $this->assessmentModules(),
            'responses' => collect(),
            'semesters' => collect(),
            'summary' => $this->blankSummary(),
            'lockState' => [],
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate($this->studentValidationRules());

        $student = AssessmentStudent::create($validated + [
            'teacher_id' => $user->id,
            'teacher_dblink_id' => $user->dblink_id,
            ]);
        $this->ensureStudentSemesters($student);

        return redirect()->route('assessment.edit', $student);
    }

    public function edit(AssessmentStudent $student): View
    {
        $this->ensureTeacherStudent($student);
        $this->ensureStudentSemesters($student);
        $student->refresh()->load(['responses', 'semesters']);

        return view('assessment.form', [
            'student' => $student,
            'modules' => $this->assessmentModules(),
            'responses' => $this->activeResponsesMap($student),
            'semesters' => $student->semesters->keyBy('sem_number'),
            'summary' => $this->calculateStudentSummary($student),
            'lockState' => $this->semesterLockState($student),
            'mode' => 'edit',
        ]);
    }

    public function updateStudent(Request $request, AssessmentStudent $student): RedirectResponse
    {
        $this->ensureTeacherStudent($student);
        $student->update($request->validate($this->studentValidationRules()));

        return redirect()->route('assessment.edit', $student)->with('success', 'Student details updated.');
    }

    public function saveSemester(Request $request, AssessmentStudent $student): JsonResponse
    {
        $this->ensureTeacherStudent($student);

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
        $this->ensureTeacherStudent($student);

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
        $this->ensureTeacherStudent($student);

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
        $this->ensureTeacherStudent($student);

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

    private function studentValidationRules(): array
    {
        return [
            'student_name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'date_create_student' => ['nullable', 'date'],
            'class_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function ensureTeacherStudent(AssessmentStudent $student): void
    {
        abort_if($student->teacher_id !== (int) auth()->id(), 403);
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
                        3 => 'Able to differentiate taste, texture, smell, etc.',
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
                        3 => 'Can stand on one leg for a while.',
                        4 => 'Can jump with one leg through a track (Hopscotch)',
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
                'name' => 'Module 6: Islamic Practice (Adab & Akhlaq)',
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
                        4 => 'Able to sit when drinking without being asked.',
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
