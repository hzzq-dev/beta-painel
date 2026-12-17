<?php

namespace App\Services;

use App\Models\ModuleSetting;
use Throwable;

class PwaAssetBuilder
{
    public static function rebuild(): void
    {
        $brandName = trim((string) ModuleSetting::getValue('portal_brand_name', 'Rede Pampa')) ?: 'Rede Pampa';
        $brandSub  = trim((string) ModuleSetting::getValue('portal_brand_subtitle', 'Portal Comercial'));
        $appName   = trim((string) ModuleSetting::getValue('pwa_app_name', '')) ?: trim($brandName . ($brandSub ? ' — ' . $brandSub : ''));
        $shortName = trim((string) ModuleSetting::getValue('pwa_short_name', '')) ?: $brandName;
        $themeHex  = self::normalizeHex((string) ModuleSetting::getValue('pwa_theme_color', '#0f172a'), '#0f172a');
        $bgChoice  = trim((string) ModuleSetting::getValue('pwa_icon_bg_color', 'auto'));
        $startUrl  = trim((string) ModuleSetting::getValue('pwa_start_url', '/'));
        if (! str_starts_with($startUrl, '/')) {
            $startUrl = '/';
        }

        $logoFile = self::resolveLogoFile();
        $src = self::loadImage($logoFile);
        $bgRgb = self::resolveBgRgb($bgChoice, $src);

        $dir = public_path('pwa');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $sizes = [
            ['file' => $dir . '/favicon-32.png',        'size' => 32,  'pad' => 0.08],
            ['file' => $dir . '/apple-touch-icon.png',  'size' => 180, 'pad' => 0.14],
            ['file' => $dir . '/icon-192.png',          'size' => 192, 'pad' => 0.14],
            ['file' => $dir . '/icon-512.png',          'size' => 512, 'pad' => 0.14],
            ['file' => $dir . '/icon-maskable-512.png', 'size' => 512, 'pad' => 0.22],
        ];

        foreach ($sizes as $cfg) {
            $s = $cfg['size'];
            $img = imagecreatetruecolor($s, $s);
            imagesavealpha($img, true);
            imagealphablending($img, true);
            $bg = imagecolorallocate($img, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
            imagefilledrectangle($img, 0, 0, $s, $s, $bg);

            if ($src) {
                $sw = max(1, imagesx($src));
                $sh = max(1, imagesy($src));
                $max = $s * (1 - 2 * $cfg['pad']);
                $ratio = min($max / $sw, $max / $sh);
                $dw = max(1, (int) round($sw * $ratio));
                $dh = max(1, (int) round($sh * $ratio));
                $dx = (int) round(($s - $dw) / 2);
                $dy = (int) round(($s - $dh) / 2);
                imagecopyresampled($img, $src, $dx, $dy, 0, 0, $dw, $dh, $sw, $sh);
            }

            imagepng($img, $cfg['file'], 6);
            imagedestroy($img);
        }
        if ($src) {
            imagedestroy($src);
        }

        $v = time();
        $manifest = [
            'id' => '/',
            'name' => $appName,
            'short_name' => mb_substr($shortName, 0, 32),
            'description' => 'Portal Comercial, Planejamento, Precificação, Gestão de Rateio e CRM.',
            'start_url' => $startUrl,
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => $themeHex,
            'theme_color' => $themeHex,
            'lang' => 'pt-BR',
            'icons' => [
                ['src' => "/pwa/icon-192.png?v={$v}", 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => "/pwa/icon-512.png?v={$v}", 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => "/pwa/icon-maskable-512.png?v={$v}", 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => 'Precificação (Excel)', 'short_name' => 'Precificação', 'url' => '/planejamento/precificacao', 'icons' => [['src' => "/pwa/icon-192.png?v={$v}", 'sizes' => '192x192']]],
                ['name' => 'Planejamento', 'short_name' => 'Planejamento', 'url' => '/planejamento', 'icons' => [['src' => "/pwa/icon-192.png?v={$v}", 'sizes' => '192x192']]],
                ['name' => 'Gestão de Rateio', 'short_name' => 'Rateio', 'url' => '/rateios', 'icons' => [['src' => "/pwa/icon-192.png?v={$v}", 'sizes' => '192x192']]],
                ['name' => 'Painel Admin', 'short_name' => 'Admin', 'url' => '/admin', 'icons' => [['src' => "/pwa/icon-192.png?v={$v}", 'sizes' => '192x192']]],
            ],
        ];

        file_put_contents(
            public_path('manifest.json'),
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
        );
    }

    private static function resolveLogoFile(): ?string
    {
        foreach (['pwa_icon_path', 'portal_logo_path'] as $key) {
            $rel = trim((string) ModuleSetting::getValue($key, ''));
            if ($rel !== '') {
                $full = storage_path('app/public/' . ltrim($rel, '/'));
                if (is_file($full)) {
                    return $full;
                }
            }
        }
        $found = glob(storage_path('app/public/branding/*.{png,PNG,jpg,JPG,jpeg,JPEG,webp,WEBP}'), GLOB_BRACE);

        return ! empty($found) ? $found[0] : null;
    }

    private static function loadImage(?string $file)
    {
        if (! $file || ! is_file($file)) {
            return false;
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($ext === 'svg' && class_exists(\Imagick::class)) {
            try {
                $im = new \Imagick();
                $im->setBackgroundColor(new \ImagickPixel('transparent'));
                $im->readImage($file);
                $im->setImageFormat('png32');
                $im->thumbnailImage(512, 512, true);
                $blob = $im->getImageBlob();
                $im->clear();
                $im->destroy();

                return @imagecreatefromstring($blob);
            } catch (Throwable) {
                return false;
            }
        }

        return @imagecreatefromstring((string) file_get_contents($file));
    }

    private static function resolveBgRgb(string $choice, $src): array
    {
        if (preg_match('/^#([0-9a-f]{6})$/i', $choice, $m)) {
            return [hexdec(substr($m[1], 0, 2)), hexdec(substr($m[1], 2, 2)), hexdec(substr($m[1], 4, 2))];
        }
        if ($src) {
            $w = imagesx($src);
            $h = imagesy($src);
            $lum = 0.0;
            $cnt = 0;
            for ($x = 0; $x < $w; $x += max(1, (int) floor($w / 40))) {
                for ($y = 0; $y < $h; $y += max(1, (int) floor($h / 40))) {
                    $rgba = imagecolorat($src, $x, $y);
                    if ((($rgba >> 24) & 0x7F) < 90) {
                        $lum += 0.299 * (($rgba >> 16) & 0xFF) + 0.587 * (($rgba >> 8) & 0xFF) + 0.114 * ($rgba & 0xFF);
                        $cnt++;
                    }
                }
            }
            if ($cnt > 0 && ($lum / $cnt) < 125) {
                return [255, 255, 255];
            }
        }

        return [15, 23, 42];
    }

    private static function normalizeHex(string $raw, string $fallback): string
    {
        $raw = trim($raw);
        if (preg_match('/^#[0-9a-f]{6}$/i', $raw)) {
            return strtolower($raw);
        }

        return $fallback;
    }
}
