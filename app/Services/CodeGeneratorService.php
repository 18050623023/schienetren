<?php

declare(strict_types=1);

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Cache;

/**
 * Service terpusat untuk generate QR Code (dan siap diperluas ke Barcode 1D untuk stiker produk/SKU/SN).
 */
class CodeGeneratorService
{
    /**
     * Generate inline SVG QR Code dari payload string.
     * Menggunakan modul dark berwarna gelap eksplisit agar tetap mudah dipindai pada wadah terang
     * baik saat halaman berada di Dark Mode maupun Light Mode.
     */
    public function qrSvg(
        string $payload,
        int $eccLevel = EccLevel::M,
        ?string $ariaLabel = null,
        string $darkColor = '#090C07',
        int $quietzoneSize = 2,
        string $cssClass = 'h-full w-full',
    ): string {
        $payload = trim($payload);
        if ($payload === '') {
            return '';
        }

        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => $eccLevel,
            'addQuietzone' => $quietzoneSize > 0,
            'quietzoneSize' => max(0, $quietzoneSize),
            'connectPaths' => true,
            'drawLightModules' => false,
            'svgAddXmlHeader' => false,
            'svgUseFillAttributes' => true,
            'cssClass' => $cssClass,
            'moduleValues' => [
                QRMatrix::M_DATA_DARK => $darkColor,
            ],
        ]);

        $svg = trim((new QRCode($options))->render($payload));

        if ($ariaLabel !== null && $ariaLabel !== '') {
            $safeLabel = htmlspecialchars($ariaLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $svg = preg_replace(
                '/^<svg\b/',
                '<svg role="img" aria-label="'.$safeLabel.'"',
                $svg,
                1
            ) ?? $svg;
        }

        return $svg;
    }

    /**
     * Generate dan cache inline SVG QR Code secara permanen sampai cache key berubah/dihapus.
     */
    public function cachedQrSvg(
        string $cacheKey,
        string $payload,
        int $eccLevel = EccLevel::M,
        ?string $ariaLabel = null,
        string $darkColor = '#090C07',
        int $quietzoneSize = 2,
        string $cssClass = 'h-full w-full',
    ): string {
        $payload = trim($payload);
        if ($payload === '') {
            return '';
        }

        // Pakai Cache::store() agar melewati wrapper tagging CacheTenancyBootstrapper (tidak didukung driver database/file)
        return (string) Cache::store()->rememberForever(
            $cacheKey,
            fn (): string => $this->qrSvg($payload, $eccLevel, $ariaLabel, $darkColor, $quietzoneSize, $cssClass)
        );
    }
}
