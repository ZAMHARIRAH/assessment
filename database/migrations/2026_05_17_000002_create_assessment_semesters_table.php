<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_student_id')->constrained('assessment_students')->cascadeOnDelete();
            $table->unsignedTinyInteger('sem_number');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('manual_edit_enabled')->default(false);
            $table->timestamp('last_unlocked_at')->nullable();
            $table->timestamps();
            $table->unique(['assessment_student_id', 'sem_number'], 'student_sem_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_semesters');
    }
};
