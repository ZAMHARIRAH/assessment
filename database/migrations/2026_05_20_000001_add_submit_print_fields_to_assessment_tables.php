<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_semesters', function (Blueprint $table) {
            if (!Schema::hasColumn('assessment_semesters', 'teacher_comment')) {
                $table->text('teacher_comment')->nullable()->after('last_unlocked_at');
            }
        });

        Schema::table('assessment_students', function (Blueprint $table) {
            if (!Schema::hasColumn('assessment_students', 'parent_name_2y')) {
                $table->string('parent_name_2y')->nullable()->after('remarks');
            }
            if (!Schema::hasColumn('assessment_students', 'parent_date_2y')) {
                $table->date('parent_date_2y')->nullable()->after('parent_name_2y');
            }
            if (!Schema::hasColumn('assessment_students', 'parent_name_3y')) {
                $table->string('parent_name_3y')->nullable()->after('parent_date_2y');
            }
            if (!Schema::hasColumn('assessment_students', 'parent_date_3y')) {
                $table->date('parent_date_3y')->nullable()->after('parent_name_3y');
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessment_semesters', function (Blueprint $table) {
            if (Schema::hasColumn('assessment_semesters', 'teacher_comment')) {
                $table->dropColumn('teacher_comment');
            }
        });

        Schema::table('assessment_students', function (Blueprint $table) {
            foreach (['parent_name_2y', 'parent_date_2y', 'parent_name_3y', 'parent_date_3y'] as $column) {
                if (Schema::hasColumn('assessment_students', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
