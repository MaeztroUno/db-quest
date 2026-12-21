<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'suc_name',
        'xp',
        'level',
        'streak_days',
        'login_count',
        'last_played_at',
        'last_active_at',
        'avatar_badge',
        'title',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_played_at' => 'datetime',
            'last_active_at' => 'datetime',
            'password' => 'hashed',
            'xp' => 'integer',
            'level' => 'integer',
            'streak_days' => 'integer',
            'login_count' => 'integer',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isInstructor(): bool
    {
        return $this->role === 'instructor' || $this->role === 'super_admin';
    }

    public function attempts()
    {
        return $this->hasMany(MissionAttempt::class);
    }

    public function sections()
    {
        return $this->hasMany(Section::class, 'instructor_id');
    }

    public function sectionMemberships()
    {
        return $this->hasMany(SectionMembership::class);
    }

    public function achievements()
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements')
            ->withPivot('unlocked_at')
            ->withTimestamps();
    }

    /**
     * @return list<int>
     */
    public function completedMissionIds(): array
    {
        return $this->attempts()
            ->where('is_passed', true)
            ->distinct()
            ->pluck('mission_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function awardXp(int $amount): void
    {
        if ($amount <= 0) {
            return;
        }

        $this->xp += $amount;
        $this->level = max(1, (int) floor($this->xp / 250) + 1);
        $this->title = match (true) {
            $this->level >= 10 => 'Grand Schema Architect',
            $this->level >= 7 => 'Senior DBA Commander',
            $this->level >= 5 => 'Query Tactician',
            $this->level >= 3 => 'Relational Engineer',
            default => 'Apprentice Querier',
        };
        $this->last_played_at = now();
        $this->save();
    }
}
