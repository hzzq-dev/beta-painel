<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $fillable = [
                'name',
        'registration_number',
        'avatar_path',
        'email',
        'cpf',
        'rg',
        'birth_date',
        'phone',
        'personal_email',
        'address',
        'city',
        'state',
        'emergency_contact_name',
        'emergency_contact_phone',
        'password',
        'role',
        'manager_id',
        'company_id',
        'vehicle_id',
                'job_title',
        'department',
        'work_team',
        'work_schedule_type',
        'work_hours',
        'daily_hours',
        'weekly_hours',
        'monthly_hours',
        'contract_type',
        'admission_date',
        'termination_date',
        'employment_status',
        'hr_notes',
        'require_team_goal',
        'can_access_commercial',
        'can_access_planning',
        'can_access_crm',
        'can_access_finance',
        'can_access_hr',
        'use_custom_permissions',
        'custom_permissions',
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
            'birth_date' => 'date',
            'admission_date' => 'date',
            'termination_date' => 'date',
            'require_team_goal' => 'boolean',
            'can_access_commercial' => 'boolean',
            'can_access_planning' => 'boolean',
            'can_access_crm' => 'boolean',
            'can_access_finance' => 'boolean',
            'can_access_hr' => 'boolean',
            'use_custom_permissions' => 'boolean',
            'custom_permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (blank($user->password)) {
                $user->password = Str::random(32);
            }
            if (blank($user->employment_status)) {
                $user->employment_status = 'active';
            }
        });

        static::saving(function (self $user): void {
            if ($user->employment_status === 'terminated') {
                $user->is_active = false;
            }
        });
    }

    public static function contractTypeOptions(): array
    {
        return [
            'clt' => 'CLT',
            'pj' => 'PJ',
            'estagio' => 'Estágio',
            'temporario' => 'Temporário / Freelancer',
            'diretoria' => 'Sócio / Diretoria',
        ];
    }

    public static function employmentStatusOptions(): array
    {
        return [
            'active' => 'Ativo',
            'vacation' => 'Em Férias',
            'leave' => 'Afastado',
            'terminated' => 'Desligado',
        ];
    }

    public function cachedAccessProfile(): ?array
    {
        return AccessProfile::findCachedBySlug($this->role);
    }

    public function profileLabel(): string
    {
        $p = $this->cachedAccessProfile();
        if ($p) {
            return (string) $p['name'];
        }

        return match ($this->role) {
            'admin', 'super_admin' => 'Super Admin',
            'hr_admin' => 'RH / Gestão de Pessoas',
            'commercial_admin' => 'Admin Comercial',
            'planning_admin' => 'Admin Planejamento',
            'manager' => 'Gerência Comercial',
            'planner' => 'Analista de Planejamento',
            'collaborator' => 'Colaborador',
            default => (string) ($this->role ?: 'Executivo'),
        };
    }

    public function profileBadgeColor(): string
    {
        $p = $this->cachedAccessProfile();

        return $p ? (string) ($p['badge_color'] ?: 'info') : 'info';
    }

    public function isSuperAdmin(): bool
    {
        if (in_array($this->role, ['admin', 'super_admin'], true)) {
            return true;
        }

        $p = $this->cachedAccessProfile();

        return (bool) ($p && ! empty($p['is_super_admin']));
    }

    public function isAdmin(): bool
    {
        return $this->isSuperAdmin();
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->use_custom_permissions) {
            $custom = is_array($this->custom_permissions) ? $this->custom_permissions : [];

            return AccessProfile::arrayHasPermission($custom, $permission);
        }

        $p = $this->cachedAccessProfile();
        if ($p !== null) {
            if (! ($p['is_active'] ?? true)) {
                return false;
            }

            return AccessProfile::arrayHasPermission($p['permissions'] ?? [], $permission);
        }

        return false;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasPermission('admin_panel');
    }

    public function canAccessAdminPanel(): bool
    {
        return $this->hasPermission('admin_panel');
    }

    public function isCommercialAdmin(): bool
    {
        return $this->role === 'commercial_admin';
    }

    public function isPlanningAdmin(): bool
    {
        return $this->role === 'planning_admin';
    }

    public function isHrAdmin(): bool
    {
        return $this->role === 'hr_admin';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager' || $this->hasPermission('manager_scope');
    }

    public function isAdminOrManager(): bool
    {
        return $this->isSuperAdmin() || $this->hasPermission('manager_scope');
    }

    public function canAccessCommercial(): bool
    {
        return $this->hasPermission('portal_pi');
    }

    public function canAccessPlanning(): bool
    {
        return $this->hasPermission('portal_planning');
    }

    public function canAccessAllocations(): bool
    {
        return $this->hasPermission('portal_allocations');
    }

    public function canAccessCrm(): bool
    {
        return $this->hasPermission('portal_crm');
    }

    public function canAccessOpec(): bool
    {
        return $this->hasPermission('portal_opec');
    }

    public function canAccessFinance(): bool
    {
        return $this->hasPermission('portal_finance');
    }

    public function canAccessHr(): bool
    {
        return $this->hasPermission('admin_hr');
    }

    public function defaultHomeUrl(): string
    {
        if (ModuleSetting::isEnabled('module_pi') && $this->canAccessCommercial()) {
            return route('portal.orders.index');
        }
        if (ModuleSetting::isEnabled('module_allocations') && $this->canAccessAllocations()) {
            return route('portal.allocations.index');
        }
        if (ModuleSetting::isEnabled('module_planning') && $this->canAccessPlanning()) {
            return route('portal.planning.index');
        }
        if (ModuleSetting::isEnabled('module_crm') && $this->canAccessCrm()) {
            return route('portal.crm.index');
        }
        if (ModuleSetting::isEnabled('module_opec') && $this->canAccessOpec()) {
            return route('portal.opec.index');
        }
        if ($this->canAccessAdminPanel()) {
            return url('/admin');
        }

        return route('portal.orders.index');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(UserDocument::class, 'user_id')->latest('id');
    }

    public function generateVacationPeriods(?int $untilYear = null): int
    {
        if (! $this->admission_date) {
            return 0;
        }

        $targetYear = $untilYear ?? (int) now()->year;
        $admission = $this->admission_date->copy();
        $created = 0;

        for ($startYear = (int) $admission->year; $startYear <= $targetYear; $startYear++) {
            $offset = $startYear - (int) $admission->year;
            $label = $startYear . '/' . ($startYear + 1);

            $exists = $this->leaves()
                ->where('leave_type', 'ferias')
                ->where('acquisition_label', $label)
                ->exists();

            if ($exists) {
                continue;
            }

            $acqStart = $admission->copy()->addYears($offset);
            $dueDate = $admission->copy()->addYears($offset + 1)->subDay();
            $limitDate = $dueDate->copy()->addMonthsNoOverflow(11);

            $this->leaves()->create([
                'company_id' => $this->company_id,
                'leave_type' => 'ferias',
                'status' => 'open',
                'start_date' => null,
                'end_date' => null,
                'days_count' => 0,
                'acquisition_label' => $label,
                'acquisition_start' => $acqStart->toDateString(),
                'acquisition_end' => $dueDate->toDateString(),
                'acquisition_due_date' => $dueDate->toDateString(),
                'acquisition_limit_date' => $limitDate->toDateString(),
                'payment_status' => 'EM ABERTO',
                'sell_days' => 0,
            ]);
            $created++;
        }

        return $created;
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(EmployeeLeave::class, 'user_id')->latest('start_date');
    }
}
