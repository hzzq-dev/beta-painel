<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class VehicleGroup extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $group): void {
            $group->name = trim((string) $group->name);

            $needsSlug = ! $group->exists;
            if ($group->isDirty('name')) {
                $needsSlug = true;
            }
            if (blank($group->slug)) {
                $needsSlug = true;
            }

            if ($needsSlug) {
                $base = Str::slug($group->name) ?: 'grupo';
                $slug = $base;
                $i = 2;

                while (
                    self::where('slug', $slug)
                        ->when($group->exists, fn ($q) => $q->where('id', '!=', $group->id))
                        ->exists()
                ) {
                    $slug = $base . '-' . $i;
                    $i++;
                }

                $group->slug = $slug;
            }
        });

        static::updated(function (self $group): void {
            if ($group->wasChanged('name')) {
                $oldName = (string) $group->getOriginal('name');
                if ($oldName !== '') {
                    Vehicle::where('group_name', $oldName)->update(['group_name' => $group->name]);
                    CommercialFormat::where('scope_type', 'grupo')
                        ->where('scope_group', $oldName)
                        ->update(['scope_group' => $group->name]);
                }
            }
        });
    }

    public static function activeOptions(): array
    {
        return self::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'name')
            ->all();
    }
}
