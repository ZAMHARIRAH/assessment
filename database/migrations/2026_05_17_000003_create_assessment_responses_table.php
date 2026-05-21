<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_student_id')->constrained('assessment_students')->cascadeOnDelete();
            $table->unsignedTinyInteger('sem_number');
            $table->string('module_key');
            $table->string('item_key');
            $table->enum('answer', ['yes', 'no']);
            $table->boolean('is_active')->default(true);
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
            $table->index(['assessment_student_id', 'sem_number', 'module_key', 'item_key'], 'response_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_responses');
    }
};
