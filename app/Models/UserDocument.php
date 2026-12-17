<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDocument extends Model
{
    protected $fillable = [
        'user_id',
        'category',
        'title',
        'file_path',
        'issue_date',
        'expires_at',
        'notes',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expires_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $doc): void {
            if (! $doc->uploaded_by && auth()->check()) {
                $doc->uploaded_by = auth()->id();
            }
        });
    }

    public static function categoryOptions(): array
    {
        return [
            'contrato' => 'Contrato (CLT / PJ / Estágio)',
            'admissao' => 'Documentos de Admissão',
            'identificacao' => 'RG / CPF / CNH',
            'aso' => 'ASO / Exame Ocupacional',
            'aditivo' => 'Aditivo / Alteração Contratual',
            'ferias' => 'Aviso / Recibo de Férias',
            'atestado' => 'Atestado Médico / Licença',
            'rescisao' => 'Termo de Rescisão / Desligamento',
            'outros' => 'Outros Documentos',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
