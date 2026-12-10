<?php

namespace App\Http\Controllers;

use App\Models\InsertionOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortalExternalDocumentController extends Controller
{
    public function show(Request $request, InsertionOrder $insertionOrder): BinaryFileResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        if (! $user->isAdminOrManager() and (int) $insertionOrder->executive_id !== (int) $user->id) {
            abort(403);
        }

        $relPath = trim((string) ($insertionOrder->external_document_path ?? ''));
        if ($relPath === '') {
            abort(404, 'Esta PI externa não possui arquivo anexado.');
        }

        $fullPath = null;
        if (Storage::disk('public')->exists($relPath)) {
            $fullPath = Storage::disk('public')->path($relPath);
        } elseif (Storage::disk('local')->exists($relPath)) {
            $fullPath = Storage::disk('local')->path($relPath);
        } else {
            $fallback = storage_path('app/public/' . ltrim($relPath, '/'));
            if (is_file($fallback)) {
                $fullPath = $fallback;
            }
        }

        if (! $fullPath or ! is_file($fullPath)) {
            abort(404, 'O arquivo anexado da PI não foi encontrado no servidor.');
        }

        $ext = pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'pdf';
        $safePi = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $insertionOrder->pi_number);
        $mime = mime_content_type($fullPath) ?: 'application/pdf';

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="PI-' . $safePi . '.' . $ext . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
