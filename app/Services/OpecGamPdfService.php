<?php

namespace App\Services;

use App\Models\ModuleSetting;
use App\Models\OpecGamReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OpecGamPdfService
{
    public function buildPdf(OpecGamReport $report)
    {
        $report->loadMissing(['vehicle', 'insertionOrder.client', 'insertionOrder.agency', 'creator']);

        $logoDataUri = $this->resolveLogoDataUri($report);
        $screenshots = $this->resolveScreenshotsForPdf($report->screenshots ?? []);
        $dailyChartDataUri = $this->buildDailySvgDataUri($report->daily_breakdown ?? []);

        return Pdf::loadView('portal.opec-gam-pdf', [
            'report' => $report,
            'logoDataUri' => $logoDataUri,
            'screenshots' => $screenshots,
            'dailyChartDataUri' => $dailyChartDataUri,
            'brandName' => ModuleSetting::getValue('portal_brand_name', 'Rede Pampa'),
        ])->setPaper('a4', 'portrait');
    }

    public function output(OpecGamReport $report): string
    {
        return $this->buildPdf($report)->output();
    }

    public function filename(OpecGamReport $report): string
    {
        $slug = Str::slug($report->campaign_name ?: $report->title ?: 'relatorio');
        $slug = Str::limit($slug, 48, '');

        return 'Checking_GAM_' . $report->id . ($slug !== '' ? '_' . $slug : '') . '.pdf';
    }

    private function resolveLogoDataUri(OpecGamReport $report): ?string
    {
        $candidates = [];

        if ($report->vehicle?->logo_path) {
            $candidates[] = storage_path('app/public/' . ltrim((string) $report->vehicle->logo_path, '/'));
        }

        $portalLogo = ModuleSetting::getValue('portal_logo_path');
        if (filled($portalLogo)) {
            $candidates[] = storage_path('app/public/' . ltrim((string) $portalLogo, '/'));
        }

        foreach (['images/portal-logo.png', 'images/portal-logo.jpg', 'images/portal-logo.webp', 'images/portal-logo.svg'] as $rel) {
            $candidates[] = public_path($rel);
        }

        foreach ($candidates as $fullPath) {
            if ($fullPath && is_file($fullPath)) {
                $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'svg' => 'image/svg+xml',
                    'png' => 'image/png',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    default => mime_content_type($fullPath) ?: 'image/png',
                };

                return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullPath));
            }
        }

        return null;
    }

    private function resolveScreenshotsForPdf(array $shots): array
    {
        $resolved = [];
        foreach ($shots as $shot) {
            $relPath = ltrim((string) ($shot['path'] ?? ''), '/');
            if ($relPath === '' || ! Storage::disk('public')->exists($relPath)) {
                continue;
            }

            $fullPath = Storage::disk('public')->path($relPath);
            if (! is_file($fullPath)) {
                continue;
            }

            $mime = mime_content_type($fullPath) ?: 'image/jpeg';
            $resolved[] = [
                'caption' => trim((string) ($shot['caption'] ?? '')),
                'data_uri' => 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullPath)),
            ];
        }

        return $resolved;
    }

    private function buildDailySvgDataUri(array $daily): ?string
    {
        if (count($daily) === 0) {
            return null;
        }

        $w = 720;
        $h = 190;
        $padL = 48;
        $padR = 14;
        $padT = 22;
        $padB = 34;
        $plotW = $w - $padL - $padR;
        $plotH = $h - $padT - $padB;

        $maxImp = 1;
        foreach ($daily as $row) {
            $imp = (int) ($row['impressions'] ?? 0);
            if ($imp > $maxImp) {
                $maxImp = $imp;
            }
        }

        $count = count($daily);
        $step = $plotW / max(1, $count);
        $barW = max(4, min(32, $step * 0.66));
        $labelEvery = $count > 16 ? (int) ceil($count / 12) : 1;

        $gridSvg = '';
        for ($i = 0; $i <= 3; $i++) {
            $ratio = $i / 3;
            $y = round($padT + $plotH - ($plotH * $ratio), 1);
            $val = (int) round($maxImp * $ratio);
            $valLbl = $this->shortNumber($val);
            $gridSvg .= "<line x1=\"{$padL}\" y1=\"{$y}\" x2=\"" . ($w - $padR) . "\" y2=\"{$y}\" stroke=\"#e2e8f0\" stroke-width=\"1\" />";
            $gridSvg .= "<text x=\"" . ($padL - 6) . "\" y=\"" . ($y + 3) . "\" text-anchor=\"end\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"9\" fill=\"#64748b\">{$valLbl}</text>";
        }

        $barsSvg = '';
        foreach ($daily as $idx => $row) {
            $imp = (int) ($row['impressions'] ?? 0);
            $barH = max(1, ($imp / $maxImp) * $plotH);
            $x = round($padL + ($idx * $step) + (($step - $barW) / 2), 1);
            $y = round($padT + $plotH - $barH, 1);

            $barsSvg .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"" . round($barW, 1) . "\" height=\"" . round($barH, 1) . "\" rx=\"2\" fill=\"#2563eb\" />";

            $dateStr = (string) ($row['date'] ?? '');
            $lbl = preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $dateStr, $m) ? "{$m[2]}/{$m[1]}" : $dateStr;
            if ($idx % $labelEvery === 0 || $idx === $count - 1) {
                $tx = round($x + ($barW / 2), 1);
                $barsSvg .= "<text x=\"{$tx}\" y=\"" . ($h - 12) . "\" text-anchor=\"middle\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"8.5\" fill=\"#475569\">{$lbl}</text>";
            }
        }

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$w}\" height=\"{$h}\" viewBox=\"0 0 {$w} {$h}\">"
            . "<rect width=\"{$w}\" height=\"{$h}\" fill=\"#ffffff\" />"
            . $gridSvg
            . $barsSvg
            . "</svg>";

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private function shortNumber(int $num): string
    {
        if ($num >= 1000000) {
            return number_format($num / 1000000, 1, ',', '.') . 'M';
        }
        if ($num >= 1000) {
            return number_format($num / 1000, 1, ',', '.') . 'k';
        }

        return (string) $num;
    }
}
