@extends('layouts.app')

@section('content')
    @php
        $routePrefix = $routePrefix ?? 'assessment';
        $backDashboardUrl = $backDashboardUrl ?? route('assessment.dashboard');
        $isSuperAdmin = $isSuperAdmin ?? false;
        $isPrincipal = $isPrincipal ?? false;
        $isTeacher = $isTeacher ?? !($isSuperAdmin || $isPrincipal);
        $roleLabel = $roleLabel ?? ($isSuperAdmin ? 'System Admin' : ($isPrincipal ? 'Principal' : 'Teacher'));
        $canEditScores = $canEditScores ?? $isTeacher;
        $teacherClass = $teacherClass ?? null;
        $teacherSchool = $teacherSchool ?? null;
        $teacherAssignedSchools = collect($teacherAssignedSchools ?? []);
        $teacherAssignedClasses = collect($teacherAssignedClasses ?? []);
        $availableSchools = collect($availableSchools ?? []);
        $availableClasses = collect($availableClasses ?? []);
    @endphp

    <section class="assessment-brand-header">
        <img src="{{ asset('images/PCP Assessment Header.jpeg') }}?v={{ file_exists(public_path('images/PCP Assessment Header.jpeg')) ? filemtime(public_path('images/PCP Assessment Header.jpeg')) : time() }}" alt="Creative Play Curriculum Yearly Assessment">
        <div class="assessment-brand-actions">
            <a class="btn ghost" href="{{ $backDashboardUrl }}">Back {{ $roleLabel }}</a>
        </div>
    </section>

    @if ($mode === 'create')
        <section class="panel student-panel">
            <form method="POST" action="{{ route('assessment.store') }}" class="student-form">
                @csrf

                <div class="form-grid">
                    <label>
                        <span>Student Name</span>
                        <input type="text" name="student_name" value="{{ old('student_name', $student->student_name) }}" required>
                    </label>
                    <label>
                        <span>School</span>
                        @if ($availableSchools->count() > 1)
                            <select name="assessment_school_id" id="studentSchoolSelect" required>
                                <option value="">Select assigned school</option>
                                @foreach ($availableSchools as $school)
                                    <option value="{{ $school->id }}" @selected((string) old('assessment_school_id', $student->assessment_school_id) === (string) $school->id)>{{ $school->name }}</option>
                                @endforeach
                            </select>
                        @elseif ($availableSchools->count() === 1)
                            <input type="text" value="{{ $availableSchools->first()->name }}" readonly>
                            <input type="hidden" name="assessment_school_id" value="{{ $availableSchools->first()->id }}">
                        @else
                            <input type="text" name="location" value="{{ old('location', $teacherSchool ?: $student->location) }}" readonly>
                        @endif
                        <small class="muted">School list follows this teacher assigned school.</small>
                    </label>
                    <label>
                        <span>Date Create Student</span>
                        <input type="date" name="date_create_student" value="{{ old('date_create_student', optional($student->date_create_student)->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
                    </label>
                    <label>
                        <span>Class</span>
                        @if ($availableClasses->count() > 1)
                            <select name="assessment_class_id" id="studentClassSelect" required>
                                <option value="">Select assigned class</option>
                                @foreach ($availableClasses as $class)
                                    <option value="{{ $class->id }}" data-school-id="{{ $class->assessment_school_id }}" @selected((string) old('assessment_class_id', $student->assessment_class_id) === (string) $class->id)>{{ $class->school?->name }} — {{ $class->name }}</option>
                                @endforeach
                            </select>
                        @elseif ($availableClasses->count() === 1)
                            <input type="text" value="{{ $availableClasses->first()->school?->name }} — {{ $availableClasses->first()->name }}" readonly>
                            <input type="hidden" name="assessment_class_id" value="{{ $availableClasses->first()->id }}">
                        @else
                            <input type="text" value="No class assigned yet" readonly>
                            <small class="muted">Principal / Operator must assign class before normal use.</small>
                        @endif
                        <small class="muted">Class list follows this teacher assigned class.</small>
                    </label>
                </div>
                <div class="form-actions print-hide">
                    <button class="btn primary" type="submit">Create Student & Continue</button>
                </div>
            </form>
        </section>

        @if ($availableClasses->count() > 1 && $availableSchools->count() > 1)
            <script>
                (function () {
                    const schoolSelect = document.getElementById('studentSchoolSelect');
                    const classSelect = document.getElementById('studentClassSelect');
                    if (!schoolSelect || !classSelect) return;

                    function syncClassOptions() {
                        const selectedSchool = schoolSelect.value;
                        Array.from(classSelect.options).forEach(function (option) {
                            if (!option.value) return;
                            option.hidden = selectedSchool && option.dataset.schoolId !== selectedSchool;
                        });

                        const selectedOption = classSelect.options[classSelect.selectedIndex];
                        if (selectedOption && selectedOption.hidden) {
                            classSelect.value = '';
                        }
                    }

                    schoolSelect.addEventListener('change', syncClassOptions);
                    syncClassOptions();
                })();
            </script>
        @endif
    @endif

    @if ($mode === 'edit')
        <section class="panel student-static-panel">
            <div class="student-static-head">
                <p class="eyebrow">Student Details</p>
            </div>
            <div class="student-static-grid">
                <div class="student-static-item">
                    <span>Student Name</span>
                    <strong>{{ $student->student_name ?: '-' }}</strong>
                </div>
                <div class="student-static-item">
                    <span>School</span>
                    <strong>{{ $student->location ?: '-' }}</strong>
                </div>
                <div class="student-static-item">
                    <span>Date Create Student</span>
                    <strong>{{ optional($student->date_create_student)->format('d/m/Y') ?: '-' }}</strong>
                </div>
                <div class="student-static-item">
                    <span>Class</span>
                    <strong>{{ $student->class_name ?: '-' }}</strong>
                </div>
            </div>
        </section>

        

        <div id="toast" class="toast" hidden></div>

        <section class="sem-toolbar panel print-hide">
            <h2>Semester Duration</h2>
            <div class="sem-grid">
                @for ($sem = 1; $sem <= 4; $sem++)
                    @php
                        $semData = $semesters->get($sem);
                        $displaySemLabel = $sem === 3 ? 'Sem 1' : ($sem === 4 ? 'Sem 2' : 'Sem '.$sem);
                    @endphp
                    <div class="sem-card" data-sem-card="{{ $sem }}">
                        <div class="sem-card-head">
                            <strong>{{ $displaySemLabel }}</strong>
                            <div class="sem-card-buttons">
                                @if ($canEditScores)
                                    <button type="button" class="btn small ghost edit-sem-btn" data-edit-sem="{{ $sem }}">Edit</button>
                                @endif
                                <button type="button" class="btn small primary print-sem-btn" data-print-sem="{{ $sem }}">Print {{ $displaySemLabel }}</button>
                            </div>
                        </div>
                        <div class="date-row">
                            <label>From <input type="date" data-sem-start="{{ $sem }}" value="{{ optional($semData?->start_date)->format('Y-m-d') }}" @disabled(! $canEditScores)></label>
                            <label>Until <input type="date" data-sem-end="{{ $sem }}" value="{{ optional($semData?->end_date)->format('Y-m-d') }}" @disabled(! $canEditScores)></label>
                        </div>
                        @if ($canEditScores)
                            <div class="sem-actions">
                                <button type="button" class="btn small ghost save-sem" data-save-sem="{{ $sem }}">Save Duration</button>
                            </div>
                        @endif
                        <span class="lock-badge" data-lock-badge="{{ $sem }}">Checking...</span>
                    </div>
                @endfor
            </div>
        </section>

        <section class="panel print-duration-panel print-only">
            <div class="print-duration-head">
                <h2>Semester Duration</h2>
            </div>
            <div class="print-duration-grid">
                @for ($sem = 1; $sem <= 4; $sem++)
                    @php
                        $semData = $semesters->get($sem);
                        $printDurationLabel = match($sem) {
                            1 => '2 Years Old (Sem 1)',
                            2 => '2 Years Old (Sem 2)',
                            3 => '3 Years Old (Sem 1)',
                            4 => '3 Years Old (Sem 2)',
                        };
                    @endphp
                    <div class="print-duration-item" data-duration-sem="{{ $sem }}">
                        <div class="print-duration-title">{{ $printDurationLabel }}</div>
                        <div class="print-duration-row"><span>From</span><strong>{{ optional($semData?->start_date)->format('d/m/Y') ?: '-' }}</strong></div>
                        <div class="print-duration-row"><span>Until</span><strong>{{ optional($semData?->end_date)->format('d/m/Y') ?: '-' }}</strong></div>
                    </div>
                @endfor
            </div>
        </section>

        @php
            $semesterLabels = [
                1 => '2 Years Old (Sem 1)',
                2 => '2 Years Old (Sem 2)',
                3 => '3 Years Old (Sem 1)',
                4 => '3 Years Old (Sem 2)',
            ];
        @endphp

        @foreach ($modules as $moduleKey => $module)
            <section class="module-card panel" data-module="{{ $moduleKey }}">
                <div class="module-title-row">
                    <div>
                        <p class="eyebrow">Assessment Module</p>
                        <h2>{{ $module['name'] ?? $module['title'] ?? ('Module '.str_replace('module_', '', (string) $moduleKey)) }}</h2>
                    </div>
                </div>

                <div class="assessment-table-wrap">
                    <table class="assessment-table assessment-table-wide">
                        <thead>
                            <tr>
                                @for ($sem = 1; $sem <= 4; $sem++)
                                    <th class="assessment-col sem-assessment-head" data-sem-col="{{ $sem }}">{{ $semesterLabels[$sem] }}</th>
                                    <th class="answer-col" data-sem-col="{{ $sem }}">Yes</th>
                                    <th class="answer-col" data-sem-col="{{ $sem }}">No</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($module['items'] as $itemKey => $labelsBySem)
                                <tr>
                                    @for ($sem = 1; $sem <= 4; $sem++)
                                        @php
                                            $current = $responses->get($sem.'.'.$moduleKey.'.'.$itemKey);
                                            $assessmentText = is_array($labelsBySem) ? ($labelsBySem[$sem] ?? '') : $labelsBySem;
                                            $normalisedAssessmentText = strtoupper(str_replace([' ', '.', '-'], '', trim((string) $assessmentText)));
                                            $isAssessable = trim((string) $assessmentText) !== '' && !in_array($normalisedAssessmentText, ['NA', 'N/A'], true);
                                        @endphp
                                        <td class="assessment-text sem-assessment-text {{ $isAssessable ? '' : 'not-assessed-text' }}" data-sem-col="{{ $sem }}">{{ $assessmentText }}</td>
                                        <td class="answer-cell {{ $isAssessable ? '' : 'not-assessed-cell' }}" data-sem-col="{{ $sem }}">
                                            @if ($isAssessable)
                                                <button type="button" class="check-box {{ $current === 'yes' ? 'selected' : '' }}" data-answer="yes" data-sem="{{ $sem }}" data-module="{{ $moduleKey }}" data-item="{{ $itemKey }}" @disabled(! $canEditScores)>{{ $current === 'yes' ? '✓' : '' }}</button>
                                            @else
                                                <span class="not-assessed-mark">—</span>
                                            @endif
                                        </td>
                                        <td class="answer-cell {{ $isAssessable ? '' : 'not-assessed-cell' }}" data-sem-col="{{ $sem }}">
                                            @if ($isAssessable)
                                                <button type="button" class="check-box {{ $current === 'no' ? 'selected no' : '' }}" data-answer="no" data-sem="{{ $sem }}" data-module="{{ $moduleKey }}" data-item="{{ $itemKey }}" @disabled(! $canEditScores)>{{ $current === 'no' ? '✓' : '' }}</button>
                                            @else
                                                <span class="not-assessed-mark">—</span>
                                            @endif
                                        </td>
                                    @endfor
                                </tr>
                            @endforeach
                        </tbody>
                        @if ($loop->last && $canEditScores)
                            <tfoot class="print-hide">
                                <tr class="submit-assessment-row">
                                    <td colspan="12" class="submit-assessment-cell">
                                        <button type="button" class="btn primary submit-all-assessment" id="submitAllAssessmentBtn">Submit Assessment</button>
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </section>
        @endforeach

        <section class="panel score-panel">
            <div class="panel-header">
                <div>
                    <h2>Percentage & Score Summary</h2>
                </div>
            </div>

            @php
                $ageSummaryRows = [
                    ['label' => '2 Years', 'sem_1' => 1, 'sem_2' => 2],
                    ['label' => '3 Years', 'sem_1' => 3, 'sem_2' => 4],
                ];
            @endphp

            <div class="table-wrap">
                <table class="score-table result-summary-table" id="scoreTable">
                    <colgroup>
                        <col class="summary-module-col">
                        <col class="summary-age-col">
                        <col class="summary-score-col summary-sem1-col">
                        <col class="summary-score-col summary-sem1-col">
                        <col class="summary-score-col summary-sem1-col">
                        <col class="summary-score-col summary-sem2-col">
                        <col class="summary-score-col summary-sem2-col">
                        <col class="summary-score-col summary-sem2-col">
                    </colgroup>
                    <thead>
                        <tr>
                            <th rowspan="2" colspan="2" class="result-title-col">Assessment Result</th>
                            <th colspan="3" class="score-sem-head score-sem-1-head" data-score-sem-col="1">SEM 1</th>
                            <th colspan="3" class="score-sem-head score-sem-2-head" data-score-sem-col="2">SEM 2</th>
                        </tr>
                        <tr>
                            <th data-score-sem-col="1">Total sub element achieved</th>
                            <th data-score-sem-col="1">Total sub element assessed</th>
                            <th class="percentage-sem-1" data-score-sem-col="1">Percentage achievement</th>
                            <th data-score-sem-col="2">Total sub element achieved</th>
                            <th data-score-sem-col="2">Total sub element assessed</th>
                            <th class="percentage-sem-2" data-score-sem-col="2">Percentage achievement</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modules as $moduleKey => $module)
                            @foreach ($ageSummaryRows as $ageIndex => $ageRow)
                                <tr data-score-age="{{ $ageRow['label'] === '2 Years' ? '2' : '3' }}">
                                    @if ($ageIndex === 0)
                                        <td class="module-result-name screen-module-result-name" rowspan="{{ count($ageSummaryRows) }}">{{ $module['name'] ?? $module['title'] ?? ('Module '.str_replace('module_', '', (string) $moduleKey)) }}</td>
                                    @endif
                                    <td class="age-result-cell" data-print-module="{{ $module['name'] ?? $module['title'] ?? ('Module '.str_replace('module_', '', (string) $moduleKey)) }}"><strong>{{ $ageRow['label'] }}</strong></td>

                                    @php
                                        $sem1AssessableTotal = collect($module['items'])->filter(function ($labelsBySem) use ($ageRow) {
                                            $assessmentText = is_array($labelsBySem) ? ($labelsBySem[$ageRow['sem_1']] ?? '') : $labelsBySem;
                                            $normalisedAssessmentText = strtoupper(str_replace([' ', '.', '-'], '', trim((string) $assessmentText)));
                                            return trim((string) $assessmentText) !== '' && !in_array($normalisedAssessmentText, ['NA', 'N/A'], true);
                                        })->count();
                                        $scoreSem1 = $summary[$ageRow['sem_1']]['modules'][$moduleKey] ?? ['yes' => 0, 'total' => $sem1AssessableTotal, 'percentage' => 0];
                                    @endphp
                                    <td data-score-sem-col="1" data-score-achieved="{{ $ageRow['sem_1'] }}-{{ $moduleKey }}">{{ $scoreSem1['yes'] }}</td>
                                    <td data-score-sem-col="1" data-score-assessed="{{ $ageRow['sem_1'] }}-{{ $moduleKey }}">{{ $scoreSem1['total'] }}</td>
                                    <td class="percentage-sem-1" data-score-sem-col="1" data-score-percentage="{{ $ageRow['sem_1'] }}-{{ $moduleKey }}">{{ number_format($scoreSem1['percentage'], 0) }}%</td>

                                    @php
                                        $sem2AssessableTotal = collect($module['items'])->filter(function ($labelsBySem) use ($ageRow) {
                                            $assessmentText = is_array($labelsBySem) ? ($labelsBySem[$ageRow['sem_2']] ?? '') : $labelsBySem;
                                            $normalisedAssessmentText = strtoupper(str_replace([' ', '.', '-'], '', trim((string) $assessmentText)));
                                            return trim((string) $assessmentText) !== '' && !in_array($normalisedAssessmentText, ['NA', 'N/A'], true);
                                        })->count();
                                        $scoreSem2 = $summary[$ageRow['sem_2']]['modules'][$moduleKey] ?? ['yes' => 0, 'total' => $sem2AssessableTotal, 'percentage' => 0];
                                    @endphp
                                    <td data-score-sem-col="2" data-score-achieved="{{ $ageRow['sem_2'] }}-{{ $moduleKey }}">{{ $scoreSem2['yes'] }}</td>
                                    <td data-score-sem-col="2" data-score-assessed="{{ $ageRow['sem_2'] }}-{{ $moduleKey }}">{{ $scoreSem2['total'] }}</td>
                                    <td class="percentage-sem-2" data-score-sem-col="2" data-score-percentage="{{ $ageRow['sem_2'] }}-{{ $moduleKey }}">{{ number_format($scoreSem2['percentage'], 0) }}%</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>

                <table class="score-table print-result-summary-table" aria-hidden="true">
                    <colgroup>
                        <col class="print-summary-module-col">
                        <col class="print-summary-score-col">
                        <col class="print-summary-score-col">
                        <col class="print-summary-score-col">
                        <col class="print-summary-score-col">
                        <col class="print-summary-score-col">
                        <col class="print-summary-score-col">
                    </colgroup>
                    <thead>
                        <tr>
                            <th rowspan="2" class="result-title-col">Assessment Result</th>
                            <th colspan="3" class="score-sem-head score-sem-1-head" data-score-sem-col="1">SEM 1</th>
                            <th colspan="3" class="score-sem-head score-sem-2-head" data-score-sem-col="2">SEM 2</th>
                        </tr>
                        <tr>
                            <th data-score-sem-col="1">Total sub element achieved</th>
                            <th data-score-sem-col="1">Total sub element assessed</th>
                            <th class="percentage-sem-1" data-score-sem-col="1">Percentage achievement</th>
                            <th data-score-sem-col="2">Total sub element achieved</th>
                            <th data-score-sem-col="2">Total sub element assessed</th>
                            <th class="percentage-sem-2" data-score-sem-col="2">Percentage achievement</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ageSummaryRows as $ageRow)
                            @foreach ($modules as $moduleKey => $module)
                                <tr data-print-score-age="{{ $ageRow['label'] === '2 Years' ? '2' : '3' }}">
                                    <td class="module-result-name">{{ $module['name'] ?? $module['title'] ?? ('Module '.str_replace('module_', '', (string) $moduleKey)) }}</td>

                                    @php
                                        $printSem1AssessableTotal = collect($module['items'])->filter(function ($labelsBySem) use ($ageRow) {
                                            $assessmentText = is_array($labelsBySem) ? ($labelsBySem[$ageRow['sem_1']] ?? '') : $labelsBySem;
                                            $normalisedAssessmentText = strtoupper(str_replace([' ', '.', '-'], '', trim((string) $assessmentText)));
                                            return trim((string) $assessmentText) !== '' && !in_array($normalisedAssessmentText, ['NA', 'N/A'], true);
                                        })->count();
                                        $printScoreSem1 = $summary[$ageRow['sem_1']]['modules'][$moduleKey] ?? ['yes' => 0, 'total' => $printSem1AssessableTotal, 'percentage' => 0];
                                    @endphp
                                    <td data-score-sem-col="1" data-score-achieved="{{ $ageRow['sem_1'] }}-{{ $moduleKey }}">{{ $printScoreSem1['yes'] }}</td>
                                    <td data-score-sem-col="1" data-score-assessed="{{ $ageRow['sem_1'] }}-{{ $moduleKey }}">{{ $printScoreSem1['total'] }}</td>
                                    <td class="percentage-sem-1" data-score-sem-col="1" data-score-percentage="{{ $ageRow['sem_1'] }}-{{ $moduleKey }}">{{ number_format($printScoreSem1['percentage'], 0) }}%</td>

                                    @php
                                        $printSem2AssessableTotal = collect($module['items'])->filter(function ($labelsBySem) use ($ageRow) {
                                            $assessmentText = is_array($labelsBySem) ? ($labelsBySem[$ageRow['sem_2']] ?? '') : $labelsBySem;
                                            $normalisedAssessmentText = strtoupper(str_replace([' ', '.', '-'], '', trim((string) $assessmentText)));
                                            return trim((string) $assessmentText) !== '' && !in_array($normalisedAssessmentText, ['NA', 'N/A'], true);
                                        })->count();
                                        $printScoreSem2 = $summary[$ageRow['sem_2']]['modules'][$moduleKey] ?? ['yes' => 0, 'total' => $printSem2AssessableTotal, 'percentage' => 0];
                                    @endphp
                                    <td data-score-sem-col="2" data-score-achieved="{{ $ageRow['sem_2'] }}-{{ $moduleKey }}">{{ $printScoreSem2['yes'] }}</td>
                                    <td data-score-sem-col="2" data-score-assessed="{{ $ageRow['sem_2'] }}-{{ $moduleKey }}">{{ $printScoreSem2['total'] }}</td>
                                    <td class="percentage-sem-2" data-score-sem-col="2" data-score-percentage="{{ $ageRow['sem_2'] }}-{{ $moduleKey }}">{{ number_format($printScoreSem2['percentage'], 0) }}%</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel report-notes-panel">
            <div class="report-notes-grid report-notes-grid-sem">
                @foreach ([
                    ['sem' => 1, 'label' => 'Sem 1 (2 years)', 'parentName' => 'parent_name_2y', 'parentDate' => 'parent_date_2y'],
                    ['sem' => 2, 'label' => 'Sem 2 (2 years)', 'parentName' => 'parent_name_2y', 'parentDate' => 'parent_date_2y'],
                    ['sem' => 3, 'label' => 'Sem 1 (3 years)', 'parentName' => 'parent_name_3y', 'parentDate' => 'parent_date_3y'],
                    ['sem' => 4, 'label' => 'Sem 2 (3 years)', 'parentName' => 'parent_name_3y', 'parentDate' => 'parent_date_3y'],
                ] as $commentBlock)
                    @php $semData = $semesters->get($commentBlock['sem']); @endphp
                    <div class="report-note-block" data-comment-sem="{{ $commentBlock['sem'] }}">
                        <h3>Teacher's Comment</h3>
                        <label class="comment-row">
                            <span>{{ $commentBlock['label'] }}:</span>
                            <textarea rows="2" class="remark-field" data-teacher-comment="{{ $commentBlock['sem'] }}" data-report-comment="teacher_comment_{{ $commentBlock['sem'] }}" placeholder="Teacher's comment" @readonly(! $canEditScores)>{{ $semData?->teacher_comment }}</textarea>
                            <div class="print-only remark-print-value" data-print-comment="teacher_comment_{{ $commentBlock['sem'] }}">{{ $semData?->teacher_comment }}</div>
                        </label>

                        <div class="parent-signature-space">Parents,</div>
                        <label class="signature-line">
                            <span>Name:</span>
                            <input type="text" data-report-field="{{ $commentBlock['parentName'] }}" value="{{ $student->{$commentBlock['parentName']} }}" @readonly(! $canEditScores)>
                        </label>
                        <label class="signature-line">
                            <span>Date:</span>
                            <input type="text" inputmode="numeric" placeholder="DD/MM/YYYY" data-report-date-field="{{ $commentBlock['parentDate'] }}" data-report-field="{{ $commentBlock['parentDate'] }}" value="{{ optional($student->{$commentBlock['parentDate']})->format('d/m/Y') }}" @readonly(! $canEditScores)>
                        </label>
                    </div>
                @endforeach
            </div>
            @if ($canEditScores)
                <div class="form-actions print-hide">
                    <button type="button" class="btn ghost" id="saveReportFieldsBtn">Save Report Fields</button>
                </div>
            @endif
        </section>
    @endif

    <footer class="assessment-brand-footer">
        <img src="{{ asset('images/PCP Assessment Footer.jpeg') }}?v={{ file_exists(public_path('images/PCP Assessment Footer.jpeg')) ? filemtime(public_path('images/PCP Assessment Footer.jpeg')) : time() }}" alt="Little Caliphs Playschool social links">
    </footer>
@endsection

@push('scripts')
@if ($mode === 'edit')
<script>
    window.assessmentConfig = {
        saveSemesterUrl: @json($canEditScores ? route($routePrefix.'.save-semester', $student) : null),
        editSemesterUrl: @json($canEditScores ? route($routePrefix.'.edit-semester', $student) : null),
        submitSemesterUrl: @json($canEditScores ? route($routePrefix.'.submit-semester', $student) : null),
        saveReportFieldsUrl: @json($canEditScores ? route($routePrefix.'.save-report-fields', $student) : null),
        csrf: @json(csrf_token()),
        initialLockState: @json($lockState),
        canEditScores: @json($canEditScores)
    };
</script>
<script src="{{ asset('js/assessment.js') }}"></script>
@endif
@endpush
