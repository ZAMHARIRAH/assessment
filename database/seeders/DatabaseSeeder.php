<?php

namespace Database\Seeders;

use App\Models\AssessmentClass;
use App\Models\AssessmentSchool;
use App\Models\AssessmentStaff;
use App\Models\AssessmentStudent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('assessment_schools')) {
            $this->seedSchoolsFromCsv();
            $this->ensurePresetClassesForAllSchools();
            $this->seedPrincipalOperatorsFromCsv();
            $this->seedTeachersFromCsv();
        }

        AssessmentStudent::firstOrCreate(
            ['student_name' => 'Demo Student', 'teacher_id' => 1],
            ['location' => 'Kidzori Main Branch', 'date_create_student' => now()->toDateString(), 'class_name' => '2 Years', 'remarks' => 'Demo data only.']
        );
    }

    private function seedSchoolsFromCsv(): void
    {
        foreach ($this->csvRows(database_path('seeders/imports/assessment_schools.csv')) as $row) {
            $name = trim($row['name'] ?? '');
            if ($name === '') {
                continue;
            }

            AssessmentSchool::updateOrCreate(
                ['name' => $name],
                ['address' => trim($row['address'] ?? '') ?: null]
            );
        }
    }

    private function seedPrincipalOperatorsFromCsv(): void
    {
        foreach ($this->csvRows(database_path('seeders/imports/assessment_principal_operators.csv')) as $row) {
            $email = trim($row['email'] ?? '');
            $name = trim($row['name'] ?? '');
            $role = trim($row['role'] ?? 'super_admin');

            if (in_array($role, ['admin', 'operator', 'principal'], true)) {
                $role = 'super_admin';
            }

            if ($email === '' || $name === '' || ! in_array($role, ['super_admin'], true)) {
                continue;
            }

            $staff = AssessmentStaff::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => $role,
                    'phone' => trim($row['phone'] ?? '') ?: null,
                    'status' => trim($row['status'] ?? 'active') ?: 'active',
                ]
            );

            $staff->schools()->sync($this->schoolIdsFromNames($row['schools'] ?? ''));
        }
    }

    private function seedTeachersFromCsv(): void
    {
        foreach ($this->csvRows(database_path('seeders/imports/assessment_teachers.csv')) as $row) {
            $email = trim($row['email'] ?? '');
            $name = trim($row['name'] ?? '');

            if ($email === '' || $name === '') {
                continue;
            }

            $staff = AssessmentStaff::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => 'admin',
                    'phone' => trim($row['phone'] ?? '') ?: null,
                    'status' => trim($row['status'] ?? 'active') ?: 'active',
                ]
            );

            $schoolIds = $this->schoolIdsFromNames($row['schools'] ?? '');
            $staff->schools()->sync($schoolIds);
            $staff->classes()->sync($this->classIdsFromNames($schoolIds, $row['classes'] ?? ''));

        }
    }


    private function ensurePresetClassesForAllSchools(): void
    {
        AssessmentSchool::orderBy('name')->get()->each->ensureDefaultClasses();
    }

    private function classIdsFromNames(array $schoolIds, string $value): array
    {
        $classNames = $this->splitList($value);
        if (empty($classNames)) {
            return [];
        }

        return AssessmentClass::whereIn('assessment_school_id', $schoolIds)
            ->whereIn('name', $classNames)
            ->pluck('id')
            ->all();
    }

    private function schoolIdsFromNames(string $value): array
    {
        return collect($this->splitList($value))
            ->map(fn (string $name) => AssessmentSchool::firstOrCreate(['name' => $name], ['address' => null])->id)
            ->all();
    }

    private function splitList(string $value): array
    {
        return collect(explode('|', $value))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function csvRows(string $path): array
    {
        if (! file_exists($path)) {
            return [];
        }

        $handle = fopen($path, 'r');
        if (! $handle) {
            return [];
        }

        $headers = fgetcsv($handle) ?: [];
        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            $row = [];
            foreach ($headers as $index => $header) {
                $row[trim((string) $header, "\xEF\xBB\xBF \t\n\r\0\x0B")] = $data[$index] ?? null;
            }
            $rows[] = $row;
        }

        fclose($handle);
        return $rows;
    }
}
