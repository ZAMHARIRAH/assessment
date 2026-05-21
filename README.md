# Kidzori Assessment System

Laravel starter system for teacher student assessment records.

## Included

- Teacher dashboard
- Add student form
- Edit assessment form
- 5 dummy assessment modules
- 5 assessment rows per module
- Semester 1 to Semester 4 columns
- Yes / No tick button per semester
- Auto-save endpoint for assessment answers
- Semester duration setting
- Lock / unlock semester logic
- Score and percentage summary
- Clean white-purple educational layout
- MySQL migrations for phpMyAdmin / XAMPP

## Setup in PowerShell

Run these commands in your preferred project folder:

```powershell
cd C:\xampp\htdocs
```

Extract this zip file into:

```text
C:\xampp\htdocs\kidzori-assessment-system
```

Then run:

```powershell
cd C:\xampp\htdocs\kidzori-assessment-system
composer install
copy .env.example .env
php artisan key:generate
```

Create database in phpMyAdmin:

```text
kidzori_assessment
```

Check `.env` database settings:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kidzori_assessment
DB_USERNAME=root
DB_PASSWORD=
```

Then migrate:

```powershell
php artisan migrate --seed
php artisan serve
```

Open:

```text
http://127.0.0.1:8000
```

## Main pages

```text
/teacher/assessment
/teacher/assessment/create
/teacher/assessment/{student}/edit
```

## Important files

```text
routes/web.php
app/Http/Controllers/AssessmentController.php
app/Models/AssessmentStudent.php
app/Models/AssessmentSemester.php
app/Models/AssessmentResponse.php
database/migrations/2026_05_17_000001_create_assessment_students_table.php
database/migrations/2026_05_17_000002_create_assessment_semesters_table.php
database/migrations/2026_05_17_000003_create_assessment_responses_table.php
resources/views/layouts/app.blade.php
resources/views/assessment/dashboard.blade.php
resources/views/assessment/form.blade.php
public/css/assessment.css
public/js/assessment.js
```

## Current limitation

This is a starter system without login/auth. It uses fixed `teacher_id = 1` inside `AssessmentController`. Later you can connect it to real teacher login using Laravel Breeze, Jetstream, or existing auth.
