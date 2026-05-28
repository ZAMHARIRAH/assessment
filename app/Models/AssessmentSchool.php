<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentSchool extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'address'];

    public function staff()
    {
        return $this->belongsToMany(AssessmentStaff::class, 'assessment_staff_school')->withTimestamps();
    }

    public function classes()
    {
        return $this->hasMany(AssessmentClass::class);
    }

    public function students()
    {
        return $this->hasMany(AssessmentStudent::class, 'assessment_school_id');
    }
}
