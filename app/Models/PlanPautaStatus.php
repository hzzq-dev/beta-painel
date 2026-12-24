<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PlanPautaStatus extends Model
{
    protected $table = 'plan_pauta_statuses';

    protected $fillable = [
        'name',
        'slug',
        'color',
        'sort_order',
        'is_done',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_done' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $m) {
            if (blank($m->slug) && filled($m->name)) {
                $base = Str::slug($m->name) ?: 'status';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->when($m->exists, fn ($q) => $q->whereKeyNot($m->id))->exists()) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }
                $m->slug = $slug;
            }
            if (blank($m->color)) {
                $m->color = '#eab308';
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanPautaItem::class, 'status_id');
    }
}
