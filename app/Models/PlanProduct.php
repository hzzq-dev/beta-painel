<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PlanProduct extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'vehicle_id',
        'name',
        'slug',
        'category',
        'determination',
        'frequency_schedule',
        'hosts_cast',
        'youtube_live_info',
        'editorial_synopsis',
        'pricing_mode',
        'base_table_price',
        'net_talent_fee',
        'quotas_available',
        'quota_notes',
        'allow_partial_selection',
        'default_observations',
        'ready_slides',
        'pptx_template_path',
        'region_scope',
        'valid_from',
        'valid_until',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_table_price' => 'decimal:2',
            'net_talent_fee' => 'decimal:2',
            'quotas_available' => 'integer',
            'allow_partial_selection' => 'boolean',
            'ready_slides' => 'array',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $product): void {
            if (blank($product->slug) && filled($product->name)) {
                $base = Str::slug((string) $product->name) ?: 'produto';
                $slug = $base;
                $i = 2;
                while (
                    self::withTrashed()
                        ->where('slug', $slug)
                        ->when($product->exists, fn ($q) => $q->where('id', '!=', $product->id))
                        ->exists()
                ) {
                    $slug = $base . '-' . $i;
                    $i++;
                }
                $product->slug = $slug;
            }
        });
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanProductItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(PlanProductModifier::class)->orderBy('sort_order')->orderBy('id');
    }

    public static function categoryOptions(): array
    {
        return [
            'patrocinio' => 'Patrocínio de Programa / Quadro',
            'blitz_acao' => 'Blitz / Ação Promocional',
            'jornada_esportiva' => 'Jornadas Esportivas / Eventos',
            'projeto_especial' => 'Projeto Especial / Caderno / Série',
            'combo' => 'Combo / Multi-Programa',
            'midia_avulsa' => 'Mídia Avulsa / Tabela Flexível',
        ];
    }

    public static function pricingModeOptions(): array
    {
        return [
            'monthly' => 'Investimento Mensal',
            'per_action' => 'Investimento por Ação / Inserção',
            'project' => 'Investimento Fechado (Projeto / Temporada)',
            'quote_based' => 'Por Cota / Programa Selecionado',
            'open_quote' => 'Negociado na Proposta (Mídia Avulsa)',
        ];
    }

    public function duplicateWithRelations(): self
    {
        $source = static::query()->find($this->getKey()) ?? $this;

        $except = ['slug', 'deleted_at'];
        foreach (array_keys($source->getAttributes()) as $attr) {
            if (str_ends_with($attr, '_count') || str_ends_with($attr, '_exists')) {
                $except[] = $attr;
            }
        }

        $copy = $source->replicate(array_values(array_unique($except)));
        $copy->name = $source->name . ' (Cópia)';
        $copy->slug = null;
        $copy->save();

        foreach ($source->items as $item) {
            $itemCopy = $item->replicate();
            $itemCopy->plan_product_id = $copy->id;
            $itemCopy->save();
        }

        foreach ($source->modifiers as $mod) {
            $modCopy = $mod->replicate();
            $modCopy->plan_product_id = $copy->id;
            $modCopy->save();
        }

        return $copy;
    }
}