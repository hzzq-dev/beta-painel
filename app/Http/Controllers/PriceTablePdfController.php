<?php

namespace App\Http\Controllers;

use App\Models\PriceTable;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PriceTablePdfController extends Controller
{
    public function show(PriceTable $priceTable): Response
    {
        $user = auth()->user();
        abort_unless($user && method_exists($user, 'canAccessPlanning') && $user->canAccessPlanning(), 403);

        $priceTable->load(['vehicle', 'entries', 'conversions']);

        $logoDataUri = $this->resolveLogoDataUri($priceTable->vehicle?->logo_path);

        $html = view('planning.price-table-print', [
            'table' => $priceTable,
            'logoDataUri' => $logoDataUri,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    private function resolveLogoDataUri(?string $logoPath): ?string
    {
        if (blank($logoPath)) {
            return null;
        }

        $candidates = [
            public_path('storage/' . ltrim($logoPath, '/')),
            storage_path('app/public/' . ltrim($logoPath, '/')),
            public_path(ltrim($logoPath, '/')),
        ];

        if (Storage::disk('public')->exists($logoPath)) {
            $candidates[] = Storage::disk('public')->path($logoPath);
        }

        foreach ($candidates as $file) {
            if (is_file($file) && is_readable($file)) {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'svg' => 'image/svg+xml',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif',
                    default => 'image/png',
                };

                return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file));
            }
        }

        return null;
    }
}