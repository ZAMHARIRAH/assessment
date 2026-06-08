<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_schools', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('assessment_staff', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->enum('role', ['system_admin', 'admin', 'operator', 'teacher'])->index();
            $table->string('phone')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('assessment_staff_school', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_staff_id')->constrained('assessment_staff')->cascadeOnDelete();
            $table->foreignId('assessment_school_id')->constrained('assessment_schools')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['assessment_staff_id', 'assessment_school_id'], 'assessment_staff_school_unique');
        });

        Schema::create('assessment_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_school_id')->constrained('assessment_schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();
            $table->unique(['assessment_school_id', 'name'], 'assessment_school_class_unique');
        });

        Schema::create('assessment_class_teacher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_class_id')->constrained('assessment_classes')->cascadeOnDelete();
            $table->foreignId('assessment_staff_id')->constrained('assessment_staff')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['assessment_class_id', 'assessment_staff_id'], 'assessment_class_teacher_unique');
        });

        Schema::table('assessment_students', function (Blueprint $table) {
            if (! Schema::hasColumn('assessment_students', 'assessment_school_id')) {
                $table->foreignId('assessment_school_id')->nullable()->after('teacher_id')->constrained('assessment_schools')->nullOnDelete();
            }
            if (! Schema::hasColumn('assessment_students', 'assessment_class_id')) {
                $table->foreignId('assessment_class_id')->nullable()->after('assessment_school_id')->constrained('assessment_classes')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessment_students', function (Blueprint $table) {
            if (Schema::hasColumn('assessment_students', 'assessment_class_id')) {
                $table->dropConstrainedForeignId('assessment_class_id');
            }
            if (Schema::hasColumn('assessment_students', 'assessment_school_id')) {
                $table->dropConstrainedForeignId('assessment_school_id');
            }
        });

        Schema::dropIfExists('assessment_class_teacher');
        Schema::dropIfExists('assessment_classes');
        Schema::dropIfExists('assessment_staff_school');
        Schema::dropIfExists('assessment_staff');
        Schema::dropIfExists('assessment_schools');
    }
};
