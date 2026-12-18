<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpecCalhau extends Model
{
    protected $table = 'opec_calhaus';

    protected $fillable = [
        'name', 'file_path', 'cols', 'height_cm',
        'width_px', 'height_px', 'aspect_ratio', 'is_active', 'created_by',
    ];

    protected $appends = ['file_url', 'width_cm', 'size_label'];

    protected function casts(): array
    {
        return [
            'cols' => 'integer',
            'height_cm' => 'float',
            'width_px' => 'integer',
            'height_px' => 'integer',
            'aspect_ratio' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function getFileUrlAttribute(): string
    {
        return asset('storage/' . ltrim($this->file_path, '/'));
    }

    public function getWidthCmAttribute(): float
    {
        return OpecEdital::COLUMN_WIDTHS_CM[$this->cols] ?? 12.52;
    }

    public function getSizeLabelAttribute(): string
    {
        if ($this->height_cm) {
            $h = rtrim(rtrim(number_format((float) $this->height_cm, 2, ',', ''), '0'), ',');

            return "{$this->cols}x{$h} cm";
        }

        return "{$this->cols} col";
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
