<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentStaff extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'role', 'phone', 'status'];

    public function schools()
    {
        return $this->belongsToMany(AssessmentSchool::class, 'assessment_staff_school')->withTimestamps();
    }

    public function classes()
    {
        return $this->belongsToMany(AssessmentClass::class, 'assessment_class_teacher')->withTimestamps();
    }

    public function scopePrincipalOperator($query)
    {
        return $query->whereIn('role', ['principal', 'operator']);
    }

    public function scopeTeacher($query)
    {
        return $query->where('role', 'teacher');
    }
}
