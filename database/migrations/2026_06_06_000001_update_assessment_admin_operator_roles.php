<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assessment_staff') && Schema::hasColumn('assessment_staff', 'role')) {
            DB::table('assessment_staff')->where('role', 'principal')->update(['role' => 'admin']);

            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE assessment_staff MODIFY role ENUM('system_admin','admin','operator','teacher') NOT NULL");
            }
        }

    }

    public function down(): void
    {
        if (Schema::hasTable('assessment_staff') && Schema::hasColumn('assessment_staff', 'role')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE assessment_staff MODIFY role ENUM('system_admin','admin','principal','operator','teacher') NOT NULL");
            }
        }

    }
};
