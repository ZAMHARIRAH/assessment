<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assessment_staff')) {
            return;
        }

        if (! Schema::hasColumn('assessment_staff', 'password')) {
            Schema::table('assessment_staff', function (Blueprint $table) {
                $table->string('password')->nullable()->after('email');
            });
        }

        if (Schema::hasColumn('assessment_staff', 'role')) {
            DB::table('assessment_staff')->where('role', 'principal')->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('assessment_staff') || ! Schema::hasColumn('assessment_staff', 'password')) {
            return;
        }

        Schema::table('assessment_staff', function (Blueprint $table) {
            $table->dropColumn('password');
        });
    }
};
