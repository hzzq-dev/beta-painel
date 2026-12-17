<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'manager_id',
        'require_team_goal',
        'can_access_commercial',
        'can_access_planning',
        'can_access_crm',
        'can_access_finance',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'require_team_goal' => 'boolean',
            'can_access_commercial' => 'boolean',
            'can_access_planning' => 'boolean',
            'can_access_crm' => 'boolean',
            'can_access_finance' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && in_array($this->role, [
            'admin',
            'super_admin',
            'commercial_admin',
            'planning_admin',
            'manager',
        ], true);
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }

    public function isAdmin(): bool
    {
        return $this->isSuperAdmin();
    }

    public function isCommercialAdmin(): bool
    {
        return $this->role === 'commercial_admin';
    }

    public function isPlanningAdmin(): bool
    {
        return $this->role === 'planning_admin';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isAdminOrManager(): bool
    {
        return in_array($this->role, [
            'admin',
            'super_admin',
            'commercial_admin',
            'planning_admin',
            'manager',
        ], true);
    }

    public function canAccessCommercial(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->isSuperAdmin() || $this->isCommercialAdmin()) {
            return true;
        }

        return (bool) ($this->can_access_commercial ?? in_array($this->role, ['manager', 'executive'], true));
    }

    public function canAccessPlanning(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->isSuperAdmin() || $this->isPlanningAdmin() || $this->role === 'planner') {
            return true;
        }

        return (bool) ($this->can_access_planning ?? false);
    }

    public function canAccessCrm(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->isSuperAdmin() || $this->isCommercialAdmin()) {
            return true;
        }

        return (bool) ($this->can_access_crm ?? in_array($this->role, ['manager', 'executive'], true));
    }

    public function canAccessFinance(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->isSuperAdmin() || $this->isCommercialAdmin()) {
            return true;
        }

        return (bool) ($this->can_access_finance ?? in_array($this->role, ['manager', 'executive'], true));
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }
}