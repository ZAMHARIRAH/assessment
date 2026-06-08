<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentSchool extends Model
{
    use HasFactory;

    public const DEFAULT_CLASS_NAMES = ['PG2-1', 'PG2-2', 'P3-1', 'PG3-2'];

    protected $fillable = ['name', 'address'];

    public static function presetClassNames(): array
    {
        return self::DEFAULT_CLASS_NAMES;
    }

    protected static function booted(): void
    {
        static::created(function (AssessmentSchool $school) {
            $school->ensureDefaultClasses();
        });
    }

    public function ensureDefaultClasses(): void
    {
        foreach (self::DEFAULT_CLASS_NAMES as $className) {
            $this->classes()->firstOrCreate(
                ['name' => $className],
                ['description' => 'Preset class']
            );
        }
    }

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
