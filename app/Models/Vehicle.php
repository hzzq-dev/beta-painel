<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Vehicle extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'sigla',
        'media_type',
        'media_channels',
        'group_name',
        'company_name',
        'cnpj',
        'logo_path',
        'logo_mode',
        'email',
        'website_url',
        'pptx_bg_color',
        'pptx_accent_color',
        'pptx_text_color',
        'pptx_dark_theme',
        'pptx_bg_image_path',
        'pptx_cover_image_path',
        'institutional_headline',
        'institutional_text',
        'audience_summary',
        'audience_source',
        'social_metrics',
        'coverage_summary',
        'phone',
        'address',
        'zip_code',
        'city',
        'state',
        'is_active',
        'target_basis',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'pptx_dark_theme' => 'boolean',
            'media_channels' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $vehicle): void {
            if (blank($vehicle->sigla) && filled($vehicle->name)) {
                $vehicle->sigla = strtoupper($vehicle->name);
            }

            if (blank($vehicle->logo_mode)) {
                $vehicle->logo_mode = 'imagem';
            }

            $needsSlug = ! $vehicle->exists
                || $vehicle->isDirty('name')
                || blank($vehicle->slug)
                || str_contains((string) $vehicle->slug, '-copia');

            if ($needsSlug && filled($vehicle->name)) {
                $base = Str::slug((string) $vehicle->name) ?: 'veiculo';
                $slug = $base;
                $i = 2;

                while (
                    self::where('slug', $slug)
                        ->when($vehicle->exists, fn ($q) => $q->where('id', '!=', $vehicle->id))
                        ->exists()
                ) {
                    $slug = $base . '-' . $i;
                    $i++;
                }

                $vehicle->slug = $slug;
            }
        });
    }

    public function commercialFormats(): HasMany
    {
        return $this->hasMany(CommercialFormat::class);
    }

    public function insertionOrders(): HasMany
    {
        return $this->hasMany(InsertionOrder::class);
    }

    public function planProducts(): HasMany
    {
        return $this->hasMany(PlanProduct::class);
    }

    public function activeMediaChannels(): array
    {
        $channels = is_array($this->media_channels) ? $this->media_channels : [];
        $channels = array_values(array_unique(array_filter(array_map(
            fn ($v) => trim((string) $v),
            $channels
        ))));

        if ($channels === []) {
            foreach ([$this->media_type, $this->group_name] as $fallback) {
                $val = trim((string) $fallback);
                if ($val !== '' and ! in_array($val, $channels, true)) {
                    $channels[] = $val;
                }
            }
        }

        return $channels;
    }

    public function supportsDigitalChannel(): bool
    {
        foreach ($this->activeMediaChannels() as $ch) {
            $low = mb_strtolower($ch);
            if ($low === 'digital' or str_contains($low, 'digital') or str_contains($low, 'web') or str_contains($low, 'site')) {
                return true;
            }
        }

        return false;
    }
}