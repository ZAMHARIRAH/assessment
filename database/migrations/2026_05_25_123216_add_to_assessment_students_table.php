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
            $table->unsignedBigInteger('teacher_dblink_id')->nullable()->after('teacher_id');
            $table->foreign('teacher_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_students', function (Blueprint $table) {
            $table->dropColumn('teacher_dblink_id');
            $table->dropForeign(['teacher_id']);
        });
    }
};
