<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Team extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'name',
        'slug',
        'logo_url',
        'primary_color',
        'secondary_color',
        'plan',
        'max_users',
        'max_documents_per_month',
        'settings',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_users' => 'integer',
            'max_documents_per_month' => 'integer',
            'settings' => 'array',
        ];
    }

    /**
     * Get the users that belong to the team.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'team_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get the owner of the team.
     */
    public function owner()
    {
        return $this->belongsToMany(User::class, 'team_user')
            ->wherePivot('role', 'owner')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get the admins of the team.
     */
    public function admins()
    {
        return $this->belongsToMany(User::class, 'team_user')
            ->wherePivot('role', 'admin')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get the members of the team.
     */
    public function members()
    {
        return $this->belongsToMany(User::class, 'team_user')
            ->wherePivot('role', 'member')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Scope a query to only include teams with a specific plan.
     */
    public function scopePlan($query, string $plan)
    {
        return $query->where('plan', $plan);
    }

    /**
     * Scope a query to only include free plan teams.
     */
    public function scopeFree($query)
    {
        return $query->where('plan', 'free');
    }

    /**
     * Scope a query to only include basic plan teams.
     */
    public function scopeBasic($query)
    {
        return $query->where('plan', 'basic');
    }

    /**
     * Scope a query to only include professional plan teams.
     */
    public function scopeProfessional($query)
    {
        return $query->where('plan', 'professional');
    }

    /**
     * Scope a query to only include enterprise plan teams.
     */
    public function scopeEnterprise($query)
    {
        return $query->where('plan', 'enterprise');
    }

    /**
     * Check if the team has a specific user.
     */
    public function hasUser(User $user): bool
    {
        return $this->users()->where('user_id', $user->id)->exists();
    }

    /**
     * Check if a user is the owner of the team.
     */
    public function isOwner(User $user): bool
    {
        return $this->users()
            ->wherePivot('user_id', $user->id)
            ->wherePivot('role', 'owner')
            ->exists();
    }

    /**
     * Check if a user is an admin of the team.
     */
    public function isAdmin(User $user): bool
    {
        return $this->users()
            ->wherePivot('user_id', $user->id)
            ->whereIn('team_user.role', ['owner', 'admin'])
            ->exists();
    }

    /**
     * Check if the team is on a specific plan.
     */
    public function isOnPlan(string $plan): bool
    {
        return $this->plan === $plan;
    }

    /**
     * Add a user to the team.
     */
    public function addUser(User $user, string $role = 'member'): void
    {
        $this->users()->attach($user->id, ['role' => $role]);
    }

    /**
     * Remove a user from the team.
     */
    public function removeUser(User $user): void
    {
        $this->users()->detach($user->id);
    }

    /**
     * Update a user's role in the team.
     */
    public function updateUserRole(User $user, string $role): void
    {
        $this->users()->updateExistingPivot($user->id, ['role' => $role]);
    }
}
