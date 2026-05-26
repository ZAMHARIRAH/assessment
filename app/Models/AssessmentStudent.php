<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'teacher_dblink_id',
        'student_name',
        'location',
        'date_create_student',
        'class_name',
        'remarks',
        'parent_name_2y',
        'parent_date_2y',
        'parent_name_3y',
        'parent_date_3y',
    ];

    protected $casts = [
        'date_create_student' => 'date',
        'parent_date_2y' => 'date',
        'parent_date_3y' => 'date',
    ];

    public function semesters()
    {
        return $this->hasMany(AssessmentSemester::class);
    }

    public function responses()
    {
        return $this->hasMany(AssessmentResponse::class);
    }
}
