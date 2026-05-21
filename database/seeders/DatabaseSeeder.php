<?php

namespace Database\Seeders;

use App\Models\AssessmentStudent;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        AssessmentStudent::firstOrCreate(
            ['student_name' => 'Demo Student', 'teacher_id' => 1],
            ['location' => 'Kidzori Main Branch', 'date_create_student' => now()->toDateString(), 'class_name' => '2 Years', 'remarks' => 'Demo data only.']
        );
    }
}
