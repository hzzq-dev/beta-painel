<?php

namespace App\Http\Controllers;

use App\Models\ModuleSetting;
use App\Models\OpecCalhau;
use App\Models\OpecEdital;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalOpecController extends Controller
{
    private function authorizeOpec(?User $user): void
    {
        abort_unless($user && method_exists($user, 'canAccessOpec') && $user->canAccessOpec(), 403);
        if (ModuleSetting::isEnabled('block_hidden_module_routes', true)) {
            abort_unless(ModuleSetting::isEnabled('module_opec', true), 403);
        }
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOpec($user);

        if (ModuleSetting::isEnabled('portal_opec_editais', true)) {
            return redirect()->route('portal.opec.editais');
        }

        if (ModuleSetting::isEnabled('portal_opec_gam', true)) {
            return redirect()->route('portal.opec.gam');
        }

        return view('portal.opec-hub', [
            'user' => $user,
            'activeSection' => 'hub',
        ]);
    }

    public function editais(Request $request): View
    {
        $user = $request->user();
        $this->authorizeOpec($user);

        if (ModuleSetting::isEnabled('block_hidden_module_routes', true)) {
            abort_unless(ModuleSetting::isEnabled('portal_opec_editais', true), 403);
        }

        $tab = $request->query('aba', 'gerador');
        if (! in_array($tab, ['gerador', 'lista', 'montador', 'calhaus'], true)) {
            $tab = 'gerador';
        }

        return view('portal.opec-editais', [
            'user' => $user,
            'activeSection' => $tab,
            'initialTab' => $tab,
            'initialEditalId' => $request->query('edital'),
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $this->authorizeOpec($request->user());

        $editais = OpecEdital::orderByDesc('updated_at')->limit(300)->get();
        $calhaus = OpecCalhau::orderBy('cols')->orderBy('height_cm')->orderBy('name')->get();

        return response()->json([
            'columnWidths' => OpecEdital::COLUMN_WIDTHS_CM,
            'editais' => $editais,
            'calhaus' => $calhaus,
        ]);
    }

    public function saveEdital(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeOpec($user);

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'run_dates' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:rascunho,pronto,publicado'],
            'source_type' => ['nullable', 'in:generator,upload'],
            'cols' => ['required', 'integer', 'in:1,2,3,4'],
            'height_cm' => ['required', 'numeric', 'min:1', 'max:36'],
            'dpi' => ['nullable', 'integer', 'in:150,300'],
            'config' => ['nullable'],
            'artwork_data_url' => ['nullable', 'string'],
            'artwork_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:20480'],
        ]);

        if (! empty($data['id'])) {
            $edital = OpecEdital::findOrFail((int) $data['id']);
        } else {
            $edital = new OpecEdital();
            $edital->created_by = $user->id;
        }

        $config = $data['config'] ?? $edital->config;
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            $config = is_array($decoded) ? $decoded : null;
        }

        $sourceType = $data['source_type'] ?? ($request->hasFile('artwork_file') ? 'upload' : ($edital->source_type ?: 'generator'));
        $cols = (int) $data['cols'];
        $heightCm = round(min(36.0, max(1.0, (float) $data['height_cm'])), 2);
        $oldPath = $edital->artwork_path;
        $newPath = $oldPath;

        if ($request->hasFile('artwork_file')) {
            $file = $request->file('artwork_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'edital_' . now()->format('Ymd_His') . '_' . Str::random(8) . '.' . $ext;
            $newPath = $file->storeAs('opec/editais', $filename, 'public');

            if ($request->boolean('auto_height_from_image')) {
                $info = @getimagesize(Storage::disk('public')->path($newPath));
                if ($info && $info[0] > 0 && $info[1] > 0) {
                    $colW = OpecEdital::COLUMN_WIDTHS_CM[$cols] ?? 12.52;
                    $heightCm = round(min(36.0, max(1.0, $colW * ($info[1] / $info[0]))), 2);
                }
            }
        } elseif (! empty($data['artwork_data_url']) && preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/s', $data['artwork_data_url'], $m)) {
            $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
            $bin = base64_decode($m[2], true);
            if ($bin !== false && strlen($bin) > 100) {
                $filename = 'edital_' . now()->format('Ymd_His') . '_' . Str::random(8) . '.' . $ext;
                $rel = 'opec/editais/' . $filename;
                Storage::disk('public')->put($rel, $bin);
                $newPath = $rel;
            }
        }

        if ($oldPath && $newPath !== $oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $edital->fill([
            'title' => trim($data['title']),
            'client_name' => isset($data['client_name']) ? trim((string) $data['client_name']) : null,
            'run_dates' => isset($data['run_dates']) ? trim((string) $data['run_dates']) : null,
            'status' => $data['status'] ?? ($edital->status ?: 'rascunho'),
            'source_type' => $sourceType,
            'cols' => $cols,
            'height_cm' => $heightCm,
            'dpi' => (int) ($data['dpi'] ?? ($edital->dpi ?: 300)),
            'config' => $config,
            'artwork_path' => $newPath,
            'updated_by' => $user->id,
        ]);
        $edital->save();

        return response()->json(['edital' => $edital->fresh()]);
    }

    public function duplicateEdital(Request $request, OpecEdital $opecEdital): JsonResponse
    {
        $user = $request->user();
        $this->authorizeOpec($user);

        $copy = $opecEdital->replicate();
        $copy->title = mb_substr($opecEdital->title . ' (Cópia)', 0, 255);
        $copy->status = 'rascunho';
        $copy->created_by = $user->id;
        $copy->updated_by = $user->id;

        if ($opecEdital->artwork_path && Storage::disk('public')->exists($opecEdital->artwork_path)) {
            $ext = pathinfo($opecEdital->artwork_path, PATHINFO_EXTENSION) ?: 'png';
            $newPath = 'opec/editais/edital_' . now()->format('Ymd_His') . '_' . Str::random(8) . '.' . $ext;
            Storage::disk('public')->copy($opecEdital->artwork_path, $newPath);
            $copy->artwork_path = $newPath;
        }
        $copy->save();

        return response()->json(['edital' => $copy->fresh()]);
    }

    public function destroyEdital(Request $request, OpecEdital $opecEdital): JsonResponse
    {
        $this->authorizeOpec($request->user());

        if ($opecEdital->artwork_path && Storage::disk('public')->exists($opecEdital->artwork_path)) {
            Storage::disk('public')->delete($opecEdital->artwork_path);
        }
        $opecEdital->delete();

        return response()->json(['ok' => true]);
    }

    public function uploadCalhaus(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeOpec($user);

        $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:20480'],
            'cols' => ['nullable', 'in:auto,1,2,3,4'],
            'height_cm' => ['nullable', 'numeric', 'min:1', 'max:36'],
        ]);

        $forcedCols = $request->input('cols');
        $forcedHeight = $request->filled('height_cm') ? (float) $request->input('height_cm') : null;
        $created = [];

        foreach ($request->file('files', []) as $file) {
            $origName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'calhau_' . now()->format('Ymd_His') . '_' . Str::random(8) . '.' . $ext;
            $path = $file->storeAs('opec/calhaus', $filename, 'public');

            $info = @getimagesize(Storage::disk('public')->path($path));
            $wPx = $info ? (int) $info[0] : 0;
            $hPx = $info ? (int) $info[1] : 0;
            $aspect = ($wPx > 0 && $hPx > 0) ? round($wPx / $hPx, 4) : 1.0;

            [$detCols, $detHeight] = $this->detectCalhauSize($origName, $wPx, $hPx, $aspect);

            $cols = in_array((string) $forcedCols, ['1', '2', '3', '4'], true) ? (int) $forcedCols : $detCols;
            $colW = OpecEdital::COLUMN_WIDTHS_CM[$cols] ?? 12.52;
            $heightCm = $forcedHeight ?? $detHeight ?? ($aspect > 0 ? round(min(36.0, max(1.0, $colW / $aspect)), 2) : 5.0);

            $calhau = OpecCalhau::create([
                'name' => mb_substr(trim(str_replace(['_', '-'], ' ', $origName)) ?: 'Calhau', 0, 255),
                'file_path' => $path,
                'cols' => $cols,
                'height_cm' => round(min(36.0, max(1.0, $heightCm)), 2),
                'width_px' => $wPx,
                'height_px' => $hPx,
                'aspect_ratio' => $aspect,
                'is_active' => true,
                'created_by' => $user->id,
            ]);
            $created[] = $calhau->fresh();
        }

        return response()->json(['calhaus' => $created]);
    }

    public function updateCalhau(Request $request, OpecCalhau $opecCalhau): JsonResponse
    {
        $this->authorizeOpec($request->user());

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'cols' => ['sometimes', 'required', 'integer', 'in:1,2,3,4'],
            'height_cm' => ['nullable', 'numeric', 'min:1', 'max:36'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['name'])) {
            $opecCalhau->name = trim($data['name']);
        }
        if (isset($data['cols'])) {
            $opecCalhau->cols = (int) $data['cols'];
        }
        if (array_key_exists('height_cm', $data)) {
            $opecCalhau->height_cm = $data['height_cm'] !== null
                ? round(min(36.0, max(1.0, (float) $data['height_cm'])), 2)
                : ($opecCalhau->aspect_ratio > 0
                    ? round(min(36.0, max(1.0, (OpecEdital::COLUMN_WIDTHS_CM[$opecCalhau->cols] ?? 12.52) / $opecCalhau->aspect_ratio)), 2)
                    : $opecCalhau->height_cm);
        }
        if (isset($data['is_active'])) {
            $opecCalhau->is_active = (bool) $data['is_active'];
        }
        $opecCalhau->save();

        return response()->json(['calhau' => $opecCalhau->fresh()]);
    }

    public function destroyCalhau(Request $request, OpecCalhau $opecCalhau): JsonResponse
    {
        $this->authorizeOpec($request->user());

        if ($opecCalhau->file_path && Storage::disk('public')->exists($opecCalhau->file_path)) {
            Storage::disk('public')->delete($opecCalhau->file_path);
        }
        $opecCalhau->delete();

        return response()->json(['ok' => true]);
    }

    private function detectCalhauSize(string $filename, int $wPx, int $hPx, float $aspect): array
    {
        // Tenta detectar padrão no nome do arquivo, ex: "2x5", "2col_10cm", "3x8,5"
        if (preg_match('/\b([1-4])\s*[xX×]\s*(\d+(?:[.,]\d+)?)\b/', $filename, $m)) {
            $c = (int) $m[1];
            $h = (float) str_replace(',', '.', $m[2]);
            if ($h >= 1.0 && $h <= 36.0) {
                return [$c, round($h, 2)];
            }
        }
        if (preg_match('/\b([1-4])\s*col/i', $filename, $m)) {
            $c = (int) $m[1];
            $wCm = OpecEdital::COLUMN_WIDTHS_CM[$c] ?? 12.52;

            return [$c, $aspect > 0 ? round(min(36.0, max(1.0, $wCm / $aspect)), 2) : 5.0];
        }

        // Caso não esteja no nome, estima pelas medidas em 300 DPI ou 150 DPI
        $bestCols = 2;
        if ($wPx > 0) {
            $bestDiff = PHP_FLOAT_MAX;
            foreach ([300, 150] as $dpi) {
                $wCm = ($wPx / $dpi) * 2.54;
                foreach (OpecEdital::COLUMN_WIDTHS_CM as $c => $targetW) {
                    $diff = abs($wCm - $targetW) / $targetW;
                    if ($diff < $bestDiff) {
                        $bestDiff = $diff;
                        $bestCols = $c;
                    }
                }
            }
        }
        $colW = OpecEdital::COLUMN_WIDTHS_CM[$bestCols] ?? 12.52;
        $estH = $aspect > 0 ? round(min(36.0, max(1.0, $colW / $aspect)), 2) : 5.0;

        return [$bestCols, $estH];
    }
}
