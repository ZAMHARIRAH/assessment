<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentSemester extends Model
{
    use HasFactory;

    protected $fillable = [
        'assessment_student_id',
        'sem_number',
        'start_date',
        'end_date',
        'manual_edit_enabled',
        'last_unlocked_at',
        'teacher_comment',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'manual_edit_enabled' => 'boolean',
        'last_unlocked_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(AssessmentStudent::class, 'assessment_student_id');
    }
}
