<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Volunteer extends Model
{
    use HasFactory;

    protected $primaryKey = 'volunteer_id';
    protected $fillable = [
    'user_id', 'first_name', 'last_name', 
    'age',              // NEW
    'phone',            // NEW
    'address',
    'date_of_birth', 'bio', 'profile_image', 
    'skills',           // NEW
    'interests',        // NEW
    'location',         // NEW
    'availability',     // NEW
    'total_hours', 'events_completed'
    ];

    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function registrations() {
        return $this->hasMany(EventRegistration::class, 'volunteer_id');
    }

    public function skills() {
        return $this->belongsToMany(Skill::class, 'volunteer_skills', 'volunteer_id', 'skill_id')
                    ->withPivot('proficiency_level')
                    ->withTimestamps();
    }

    public function getFullNameAttribute(): string
    {
        $name = trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
        return $name !== '' ? $name : 'Volunteer';
    }

    /**
     * Profile completeness breakdown across core volunteer fields.
     */
    public function profileCompletion(): array
    {
        $checks = [
            'Profile photo' => filled($this->profile_image),
            'Phone number' => filled($this->phone),
            'Location' => filled($this->location),
            'Skills' => filled($this->getRawOriginal('skills')),
            'Interests' => filled($this->interests),
            'Availability' => filled($this->availability),
        ];

        $completed = count(array_filter($checks));
        $total = count($checks);
        $missing = array_keys(array_filter($checks, fn ($done) => !$done));

        return [
            'percent' => (int) round(($completed / $total) * 100),
            'completed' => $completed,
            'total' => $total,
            'missing' => $missing,
        ];
    }
}
