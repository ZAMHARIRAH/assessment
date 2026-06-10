<?php

use App\Models\AssessmentSchool;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assessment_schools') || ! Schema::hasTable('assessment_classes')) {
            return;
        }

        AssessmentSchool::orderBy('id')->get()->each(function (AssessmentSchool $school) {
            $school->ensureDefaultClasses();

            $targetClassIds = collect(AssessmentSchool::presetClassNames())
                ->mapWithKeys(function (string $className) use ($school) {
                    $class = $school->classes()->firstOrCreate(
                        ['name' => $className],
                        ['description' => 'Preset class']
                    );

                    return [$className => $class->id];
                });

            $school->classes()->whereNotIn('name', AssessmentSchool::presetClassNames())->get()->each(function ($oldClass) use ($school, $targetClassIds) {
                $targetName = AssessmentSchool::normalizePresetClassName($oldClass->name);

                if (! $targetName || ! $targetClassIds->has($targetName)) {
                    return;
                }

                $targetClassId = (int) $targetClassIds->get($targetName);

                if (Schema::hasTable('assessment_students')) {
                    DB::table('assessment_students')
                        ->where('assessment_class_id', $oldClass->id)
                        ->update([
                            'assessment_class_id' => $targetClassId,
                            'class_name' => $targetName,
                        ]);

                    DB::table('assessment_students')
                        ->where('assessment_school_id', $school->id)
                        ->where('class_name', $oldClass->name)
                        ->update([
                            'assessment_class_id' => $targetClassId,
                            'class_name' => $targetName,
                        ]);
                }

                if (Schema::hasTable('assessment_class_teacher')) {
                    DB::table('assessment_class_teacher')
                        ->where('assessment_class_id', $oldClass->id)
                        ->pluck('assessment_staff_id')
                        ->each(function ($staffId) use ($targetClassId) {
                            DB::table('assessment_class_teacher')->updateOrInsert(
                                [
                                    'assessment_class_id' => $targetClassId,
                                    'assessment_staff_id' => $staffId,
                                ],
                                [
                                    'updated_at' => now(),
                                    'created_at' => now(),
                                ]
                            );
                        });

                    DB::table('assessment_class_teacher')
                        ->where('assessment_class_id', $oldClass->id)
                        ->delete();
                }

                DB::table('assessment_classes')->where('id', $oldClass->id)->delete();
            });
        });
    }

    public function down(): void
    {
        // PG1/PG2 preset conversion is not reversed to avoid breaking assigned student/admin data.
    }
};
