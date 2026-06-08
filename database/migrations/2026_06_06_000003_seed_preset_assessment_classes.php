<?php

use App\Models\AssessmentSchool;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assessment_schools') || ! Schema::hasTable('assessment_classes')) {
            return;
        }

        AssessmentSchool::orderBy('name')->get()->each->ensureDefaultClasses();
    }

    public function down(): void
    {
        // Preset classes are intentionally not deleted on rollback to avoid removing assigned teacher/student data.
    }
};
