<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assessment_students', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_students', 'teacher_dblink_id')) {
                $table->unsignedBigInteger('teacher_dblink_id')->nullable()->after('teacher_id');
            }

            // Standalone assessment uses assessment_staff, not users.
            // Do not add a users foreign key because this database may not have a users table yet.
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_students', function (Blueprint $table) {
            if (Schema::hasColumn('assessment_students', 'teacher_dblink_id')) {
                $table->dropColumn('teacher_dblink_id');
            }
        });
    }
};
