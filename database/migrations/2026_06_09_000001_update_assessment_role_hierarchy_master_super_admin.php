<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
                DB::statement("ALTER TABLE users MODIFY role ENUM('master_admin','superadmin','system_admin','super_admin','admin','operator','principal','teacher') NULL");
            }

            if (Schema::hasTable('assessment_staff') && Schema::hasColumn('assessment_staff', 'role')) {
                DB::statement("ALTER TABLE assessment_staff MODIFY role ENUM('master_admin','system_admin','super_admin','admin','operator','teacher') NOT NULL");
            }
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            DB::table('users')->whereIn('role', ['admin', 'operator', 'principal'])->update(['role' => 'super_admin']);
            DB::table('users')->where('role', 'teacher')->update(['role' => 'admin']);
            DB::table('users')->whereIn('role', ['system_admin', 'superadmin'])->update(['role' => 'master_admin']);
        }

        if (Schema::hasTable('assessment_staff') && Schema::hasColumn('assessment_staff', 'role')) {
            DB::table('assessment_staff')->whereIn('role', ['admin', 'operator', 'principal'])->update(['role' => 'super_admin']);
            DB::table('assessment_staff')->where('role', 'teacher')->update(['role' => 'admin']);
            DB::table('assessment_staff')->where('role', 'system_admin')->update(['role' => 'master_admin']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            DB::table('users')->where('role', 'master_admin')->update(['role' => 'system_admin']);
            DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
            DB::table('users')->where('role', 'admin')->update(['role' => 'teacher']);
        }

        if (Schema::hasTable('assessment_staff') && Schema::hasColumn('assessment_staff', 'role')) {
            DB::table('assessment_staff')->where('role', 'master_admin')->update(['role' => 'system_admin']);
            DB::table('assessment_staff')->where('role', 'super_admin')->update(['role' => 'admin']);
            DB::table('assessment_staff')->where('role', 'admin')->update(['role' => 'teacher']);
        }

        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
                DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin','system_admin','admin','operator','principal','teacher') NULL");
            }

            if (Schema::hasTable('assessment_staff') && Schema::hasColumn('assessment_staff', 'role')) {
                DB::statement("ALTER TABLE assessment_staff MODIFY role ENUM('system_admin','admin','operator','teacher') NOT NULL");
            }
        }
    }
};
