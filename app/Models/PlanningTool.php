<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PlanningTool extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'subtitle',
        'badge_text',
        'tool_type',
        'external_url',
        'open_in_new_tab',
        'iframe_height',
        'file_path',
        'body',
        'cards',
        'allowed_roles',
        'sort_order',
        'is_default',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'open_in_new_tab' => 'boolean',
            'iframe_height' => 'integer',
            'cards' => 'array',
            'allowed_roles' => 'array',
            'sort_order' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $tool): void {
            if (! $tool->created_by && auth()->check()) {
                $tool->created_by = auth()->id();
            }
            $tool->slug = static::makeUniqueSlug((string) ($tool->slug ?: $tool->title));
        });

        static::updating(function (self $tool): void {
            if ($tool->isDirty('slug') && filled($tool->slug)) {
                $tool->slug = static::makeUniqueSlug((string) $tool->slug, (int) $tool->id);
            }
        });
    }

    public static function makeUniqueSlug(string $raw, ?int $ignoreId = null): string
    {
        $reserved = ['propostas', 'hub', 'estudio'];
        $base = Str::slug($raw, '-');
        if ($base === '' || in_array($base, $reserved, true)) {
            $base = 'opcao';
        }
        $base = substr($base, 0, 72);
        $candidate = $base;
        $i = 2;

        while (
            in_array($candidate, $reserved, true)
            || static::query()
                ->where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = substr($base, 0, 68) . '-' . $i;
            $i++;
        }

        return $candidate;
    }

    public static function toolTypeOptions(): array
    {
        return [
            'links_grid' => 'Painel de Cards / Biblioteca (Links e Arquivos)',
            'page' => 'Página Interna (Texto / HTML / Orientações)',
            'file' => 'Arquivo / Mídia Kit (PDF, PPTX, Excel, Imagem)',
            'embed' => 'Incorporado / iframe (Power BI, Forms, Canva, Slides)',
            'link' => 'Link Externo (Abre URL)',
        ];
    }

    public static function safeUrl(?string $url): ?string
    {
        $u = trim((string) $url);
        if ($u === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $u)) {
            return $u;
        }
        if (str_starts_with($u, '/') && ! str_starts_with($u, '//')) {
            return $u;
        }

        return null;
    }

    public static function safeFileUrl(mixed $raw): ?string
    {
        if (is_array($raw)) {
            $raw = reset($raw) ?: null;
        }
        $path = ltrim(trim((string) $raw), '/');
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        return asset('storage/' . $path);
    }

    public function fileExtension(): string
    {
        $raw = is_array($this->file_path) ? (reset($this->file_path) ?: '') : (string) ($this->file_path ?? '');

        return strtolower(pathinfo($raw, PATHINFO_EXTENSION));
    }

    public function safeBodyHtml(): string
    {
        $html = (string) ($this->body ?? '');
        if (trim($html) === '') {
            return '';
        }
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html) ?? $html;
        $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;

        return $html;
    }

    public function normalizedCards(): array
    {
        $raw = is_array($this->cards) ? $this->cards : [];
        $out = [];

        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $out[] = [
                'title' => $title,
                'badge' => trim((string) ($item['badge'] ?? '')),
                'description' => trim((string) ($item['description'] ?? '')),
                'button_label' => trim((string) ($item['button_label'] ?? '')) ?: 'Abrir',
                'url' => static::safeUrl($item['url'] ?? null),
                'file_url' => static::safeFileUrl($item['file_path'] ?? null),
                'new_tab' => array_key_exists('new_tab', $item) ? (bool) $item['new_tab'] : true,
            ];
        }

        return $out;
    }

    public function isVisibleFor(?User $user): bool
    {
        if (! $this->is_active || ! $user) {
            return false;
        }
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }
        $roles = is_array($this->allowed_roles) ? array_values(array_filter($this->allowed_roles)) : [];
        if ($roles === []) {
            return true;
        }
        $userRole = $user->role === 'admin' ? 'super_admin' : (string) $user->role;

        return in_array($userRole, $roles, true);
    }

    public static function visibleForUser(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        return static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->filter(fn (self $tool) => $tool->isVisibleFor($user))
            ->values();
    }

    public function href(): string
    {
        if ($this->tool_type === 'link') {
            $ext = static::safeUrl($this->external_url);
            if ($ext) {
                return $ext;
            }
        }

        return route('portal.planning.index', ['opcao' => $this->slug]);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
