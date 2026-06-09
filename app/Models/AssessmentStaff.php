<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentStaff extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'role', 'phone', 'status', 'password'];

    protected $hidden = ['password'];

    public function schools()
    {
        return $this->belongsToMany(AssessmentSchool::class, 'assessment_staff_school')->withTimestamps();
    }

    public function classes()
    {
        return $this->belongsToMany(AssessmentClass::class, 'assessment_class_teacher')->withTimestamps();
    }

    public function scopeAdminOperator($query)
    {
        return $query->whereIn('role', ['super_admin', 'operator', 'principal']);
    }

    public function scopeSuperAdmin($query)
    {
        return $query->whereIn('role', ['super_admin', 'operator', 'principal']);
    }

    public function scopeTeacher($query)
    {
        return $query->whereIn('role', ['admin', 'teacher']);
    }

    public function scopeAssessmentAdmin($query)
    {
        return $query->whereIn('role', ['admin', 'teacher']);
    }
}
