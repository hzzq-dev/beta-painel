<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanPautaItem extends Model
{
    use SoftDeletes;

    protected $table = 'plan_pauta_items';

    protected $fillable = [
        'client_id',
        'client_name',
        'category_id',
        'category_label',
        'status_id',
        'requested_date',
        'due_date',
        'due_time',
        'vehicle_ids',
        'vehicle_text',
        'requester_user_id',
        'requester_name',
        'requesters',
        'details',
        'assignee_user_id',
        'assignee_name',
        'assignees',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'due_date' => 'date',
            'vehicle_ids' => 'array',
            'requesters' => 'array',
            'assignees' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PlanPautaCategory::class, 'category_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(PlanPautaStatus::class, 'status_id');
    }

    public function requesterUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function assigneeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_user_id');
    }
}
