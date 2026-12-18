<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpecEdital extends Model
{
    protected $table = 'opec_editais';

    public const COLUMN_WIDTHS_CM = [
        1 => 5.71,
        2 => 12.52,
        3 => 19.31,
        4 => 26.10,
    ];

    protected $fillable = [
        'title', 'client_name', 'run_dates', 'status', 'source_type',
        'cols', 'height_cm', 'dpi', 'config', 'artwork_path',
        'created_by', 'updated_by',
    ];

    protected $appends = ['artwork_url', 'width_cm', 'size_label'];

    protected function casts(): array
    {
        return [
            'cols' => 'integer',
            'height_cm' => 'float',
            'dpi' => 'integer',
            'config' => 'array',
        ];
    }

    public function getArtworkUrlAttribute(): ?string
    {
        if (! $this->artwork_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->artwork_path, '/'));
    }

    public function getWidthCmAttribute(): float
    {
        return self::COLUMN_WIDTHS_CM[$this->cols] ?? 12.52;
    }

    public function getSizeLabelAttribute(): string
    {
        $h = rtrim(rtrim(number_format((float) $this->height_cm, 2, ',', ''), '0'), ',');

        return "{$this->cols}x{$h} cm";
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
