<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentClass extends Model
{
    use HasFactory;

    protected $fillable = ['assessment_school_id', 'name', 'description'];

    public function school()
    {
        return $this->belongsTo(AssessmentSchool::class, 'assessment_school_id');
    }

    public function teachers()
    {
        return $this->belongsToMany(AssessmentStaff::class, 'assessment_class_teacher')->withTimestamps();
    }

    public function students()
    {
        return $this->hasMany(AssessmentStudent::class, 'assessment_class_id');
    }
}
