<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeLeave extends Model
{
    protected $fillable = [
        'user_id',
        'company_id',
        'leave_type',
        'status',
        'start_date',
        'end_date',
        'days_count',
        'acquisition_label',
        'acquisition_start',
        'acquisition_end',
        'acquisition_due_date',
        'acquisition_limit_date',
        'payment_status',
        'sell_days',
        'attachment_path',
        'notes',
        'approved_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'acquisition_start' => 'date',
            'acquisition_end' => 'date',
            'acquisition_due_date' => 'date',
            'acquisition_limit_date' => 'date',
            'days_count' => 'integer',
            'sell_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $leave): void {
            if (! $leave->company_id && $leave->user_id) {
                $leave->company_id = User::whereKey($leave->user_id)->value('company_id');
            }

            if ($leave->start_date && $leave->end_date && $leave->end_date->greaterThanOrEqualTo($leave->start_date)) {
                $leave->days_count = (int) $leave->start_date->diffInDays($leave->end_date) + 1;
            } elseif (! $leave->start_date && ! $leave->end_date) {
                $leave->days_count = 0;
            } else {
                $leave->days_count = max(0, (int) ($leave->days_count ?? 0));
            }

            if (blank($leave->acquisition_label) && $leave->acquisition_start) {
                $y1 = (int) $leave->acquisition_start->year;
                $leave->acquisition_label = $y1 . '/' . ($y1 + 1);
            }

            if (blank($leave->payment_status) && $leave->leave_type === 'ferias') {
                $leave->payment_status = 'EM ABERTO';
            }

            if (! $leave->created_by && auth()->check()) {
                $leave->created_by = auth()->id();
            }

            if ($leave->status === 'approved' && ! $leave->approved_by && auth()->check()) {
                $leave->approved_by = auth()->id();
            }
        });
    }

    public static function leaveTypeOptions(): array
    {
        return [
            'ferias' => 'Férias',
            'folga' => 'Folga / Banco de Horas',
            'atestado' => 'Atestado Médico',
            'licenca_medica' => 'Licença Médica / INSS',
            'licenca_maternidade_paternidade' => 'Licença Maternidade / Paternidade',
            'licenca_casamento_luto' => 'Licença Gala / Luto',
            'falta_justificada' => 'Falta Justificada',
            'falta_injustificada' => 'Falta Injustificada',
            'outro' => 'Outra Ausência',
        ];
    }

    public static function statusOptions(): array
    {
        return [
            'open' => 'Em Aberto (A Programar)',
            'requested' => 'Solicitado',
            'approved' => 'Aprovado / Programado',
            'in_progress' => 'Em Gozo / Em Andamento',
            'completed' => 'Concluído',
            'cancelled' => 'Cancelado',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
