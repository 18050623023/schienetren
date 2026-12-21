<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class TenantPwaController extends Controller
{
    /**
     * Web App Manifest dinamis per tenant untuk instalasi pintasan panel karyawan (/admin).
     */
    public function manifest(): JsonResponse
    {
        $brandName = $this->resolveBrandName();
        $shortName = Str::limit($brandName, 12, '');
        $themeColor = tenant_primary_color() ?? '#f59e0b';
        $version = $this->resolveIconVersion();

        $icon192 = route('tenant.pwa.icon', ['size' => 192]).'?v='.$version;
        $icon512 = route('tenant.pwa.icon', ['size' => 512]).'?v='.$version;

        return response()
            ->json([
                'id' => '/admin',
                'name' => $brandName,
                'short_name' => $shortName !== '' ? $shortName : 'Staff',
                'description' => __('Staff Panel & Attendance for :brand', ['brand' => $brandName]),
                'start_url' => '/admin',
                'scope' => '/admin',
                'display' => 'standalone',
                'orientation' => 'portrait-primary',
                'background_color' => '#09090b',
                'theme_color' => $themeColor,
                'icons' => [
                    [
                        'src' => $icon192,
                        'sizes' => '192x192',
                        'type' => 'image/png',
                        'purpose' => 'any maskable',
                    ],
                    [
                        'src' => $icon512,
                        'sizes' => '512x512',
                        'type' => 'image/png',
                        'purpose' => 'any maskable',
                    ],
                ],
            ], 200, [
                'Content-Type' => 'application/manifest+json; charset=UTF-8',
                'Cache-Control' => 'public, max-age=3600',
            ]);
    }

    /**
     * Hasilkan ikon PNG kotak (192x192 atau 512x512) untuk PWA manifest & Apple Touch Icon.
     * Memakai brand_logo tenant (dipad di safe-zone maskable) atau fallback tile warna tema + inisial.
     */
    public function icon(int $size): Response
    {
        abort_unless(in_array($size, [192, 512], true), 404);

        $pngBinary = $this->renderLogoIconPng($size) ?? $this->renderFallbackIconPng($size);

        return response($pngBinary, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function resolveBrandName(): string
    {
        $fromSetting = trim((string) settingTenant('brand_name', ''));
        if ($fromSetting !== '') {
            return $fromSetting;
        }

        $fromTenant = trim((string) (tenancy()->tenant?->business_name ?? ''));

        return $fromTenant !== '' ? $fromTenant : 'Schienetren';
    }

    private function resolveIconVersion(): string
    {
        $logo = trim((string) settingTenant('brand_logo', ''));
        if ($logo !== '' && ! str_starts_with($logo, 'http://') && ! str_starts_with($logo, 'https://')) {
            try {
                $disk = Storage::disk('public');
                if ($disk->exists($logo)) {
                    return (string) $disk->lastModified($logo);
                }
            } catch (Throwable) {
                // Abaikan jika gagal membaca mtime storage
            }
        }

        return substr(sha1($this->resolveBrandName().'|'.(tenant_primary_color() ?? '#f59e0b')), 0, 10);
    }

    /**
     * Render brand_logo tenant ke kanvas PNG kotak dengan margin aman agar tidak terpotong maskable icon Android.
     */
    private function renderLogoIconPng(int $size): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $logo = trim((string) settingTenant('brand_logo', ''));
        if ($logo === '' || str_starts_with($logo, 'http://') || str_starts_with($logo, 'https://')) {
            return null;
        }

        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($logo)) {
                return null;
            }

            $raw = $disk->get($logo);
            if (! is_string($raw) || $raw === '') {
                return null;
            }

            $source = @imagecreatefromstring($raw);
            if ($source === false) {
                return null;
            }

            $srcW = imagesx($source);
            $srcH = imagesy($source);
            if ($srcW <= 0 || $srcH <= 0) {
                imagedestroy($source);

                return null;
            }

            $canvas = imagecreatetruecolor($size, $size);
            imagealphablending($canvas, true);
            imagesavealpha($canvas, true);

            // Latar putih bersih agar logo terang/gelap maupun transparan tetap kontras di home screen
            $bg = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $bg);

            // Safe zone 72% agar ikon aman saat dipotong lingkaran/squircle oleh Android Adaptive Icon
            $maxBox = (int) round($size * 0.72);
            $scale = min($maxBox / $srcW, $maxBox / $srcH);
            $dstW = max(1, (int) round($srcW * $scale));
            $dstH = max(1, (int) round($srcH * $scale));
            $dstX = (int) round(($size - $dstW) / 2);
            $dstY = (int) round(($size - $dstH) / 2);

            imagecopyresampled($canvas, $source, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);

            ob_start();
            imagepng($canvas, null, 6);
            $binary = ob_get_clean();

            imagedestroy($source);
            imagedestroy($canvas);

            return is_string($binary) && $binary !== '' ? $binary : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Fallback ikon PNG kotak berbasis warna tema tenant jika brand_logo belum diunggah atau tidak didukung GD.
     */
    private function renderFallbackIconPng(int $size): string
    {
        $hex = ltrim((string) (tenant_primary_color() ?? '#f59e0b'), '#');
        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            $hex = 'f59e0b';
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $canvas = imagecreatetruecolor($size, $size);
        $bg = imagecolorallocate($canvas, $r, $g, $b);
        imagefill($canvas, 0, 0, $bg);

        // Pilih warna aksen kontras (gelap di latar terang, putih di latar gelap)
        $luminance = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
        $fg = $luminance > 150
            ? imagecolorallocate($canvas, 15, 23, 42)
            : imagecolorallocate($canvas, 255, 255, 255);

        // Bingkai geometris ringkas di tengah ikon (terlihat rapi meski tanpa file font TTF)
        $margin = (int) round($size * 0.24);
        $thickness = max(4, (int) round($size * 0.05));
        imagesetthickness($canvas, $thickness);
        imagerectangle($canvas, $margin, $margin, $size - $margin, $size - $margin, $fg);

        $inner = (int) round($size * 0.39);
        imagefilledrectangle($canvas, $inner, $inner, $size - $inner, $size - $inner, $fg);

        ob_start();
        imagepng($canvas, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($canvas);

        return $binary;
    }
}
