<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'assessment_student_id',
        'sem_number',
        'module_key',
        'item_key',
        'answer',
        'is_active',
        'answered_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'answered_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(AssessmentStudent::class, 'assessment_student_id');
    }
}
