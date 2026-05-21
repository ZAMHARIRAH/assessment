<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_students', function (Blueprint $table) {
            if (!Schema::hasColumn('assessment_students', 'location')) {
                $table->string('location')->nullable()->after('student_name');
            }

            if (!Schema::hasColumn('assessment_students', 'date_create_student')) {
                $table->date('date_create_student')->nullable()->after('location');
            }
        });

        $hasOldClass = Schema::hasColumn('assessment_students', 'class_name');
        $hasOldDob = Schema::hasColumn('assessment_students', 'date_of_birth');
        $hasOldAge = Schema::hasColumn('assessment_students', 'age');

        if ($hasOldClass) {
            DB::table('assessment_students')
                ->whereNull('location')
                ->update(['location' => DB::raw('class_name')]);
        }

        if ($hasOldDob) {
            DB::table('assessment_students')
                ->whereNull('date_create_student')
                ->update(['date_create_student' => DB::raw('date_of_birth')]);
        }

        if ($hasOldAge && $hasOldClass) {
            DB::table('assessment_students')
                ->whereNotNull('age')
                ->update(['class_name' => DB::raw('age')]);
        }
    }

    public function down(): void
    {
        Schema::table('assessment_students', function (Blueprint $table) {
            if (Schema::hasColumn('assessment_students', 'location')) {
                $table->dropColumn('location');
            }

            if (Schema::hasColumn('assessment_students', 'date_create_student')) {
                $table->dropColumn('date_create_student');
            }
        });
    }
};
